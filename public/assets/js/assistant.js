(() => {
  const root = document.querySelector('[data-assistant]');
  if (!root) return;

  const panel = root.querySelector('[data-assistant-panel]');
  const toggle = root.querySelector('[data-assistant-toggle]');
  const close = root.querySelector('[data-assistant-close]');
  const form = root.querySelector('[data-assistant-form]');
  const input = form?.querySelector('textarea[name="message"]');
  const send = form?.querySelector('[data-assistant-send]');
  const messages = root.querySelector('[data-assistant-messages]');
  const welcome = root.querySelector('[data-assistant-welcome]');
  if (!panel || !toggle || !form || !input || !send || !messages) return;
  const conversationStorageKey = 'pfp-assistant-conversation-v1';
  let conversation = [];

  const containsPersonalData = (text) => /\b[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,}\b/iu.test(text)
    || /(?<!\d)(?:\+?62|0)[\s().-]*\d(?:[\s().-]*\d){7,13}(?!\d)/u.test(text)
    || /(?<!\d)\d{16}(?!\d)/u.test(text);
  const saveConversation = () => {
    try {
      if (conversation.length) sessionStorage.setItem(conversationStorageKey, JSON.stringify(conversation.slice(-6)));
      else sessionStorage.removeItem(conversationStorageKey);
    } catch { /* Conversation context is optional when browser storage is unavailable. */ }
  };

  const renderInlineMarkdown = (text, parent) => {
    const tokenPattern = /(\*\*[^*]+\*\*|__[^_]+__|`[^`]+`|\*[^*]+\*|\[[^\]]+\]\(https?:\/\/[^)\s]+\))/g;
    let cursor = 0;

    for (const match of text.matchAll(tokenPattern)) {
      const token = match[0];
      const start = match.index ?? cursor;
      if (start > cursor) parent.append(document.createTextNode(text.slice(cursor, start)));

      if (token.startsWith('**') || token.startsWith('__')) {
        const strong = document.createElement('strong');
        strong.textContent = token.slice(2, -2);
        parent.append(strong);
      } else if (token.startsWith('`')) {
        const code = document.createElement('code');
        code.textContent = token.slice(1, -1);
        parent.append(code);
      } else if (token.startsWith('*')) {
        const emphasis = document.createElement('em');
        emphasis.textContent = token.slice(1, -1);
        parent.append(emphasis);
      } else {
        const linkMatch = token.match(/^\[([^\]]+)\]\((https?:\/\/[^)\s]+)\)$/);
        let safeUrl = '';
        if (linkMatch) {
          try {
            const parsedUrl = new URL(linkMatch[2]);
            if (parsedUrl.protocol === 'https:' || parsedUrl.protocol === 'http:') safeUrl = parsedUrl.href;
          } catch { /* Leave malformed links as plain text. */ }
        }
        if (linkMatch && safeUrl) {
          const link = document.createElement('a');
          link.href = safeUrl;
          link.target = '_blank';
          link.rel = 'noopener noreferrer';
          link.textContent = linkMatch[1];
          parent.append(link);
        } else {
          parent.append(document.createTextNode(token));
        }
      }
      cursor = start + token.length;
    }

    if (cursor < text.length) parent.append(document.createTextNode(text.slice(cursor)));
  };

  const renderMarkdown = (text, container) => {
    const lines = String(text).replace(/\r\n?/g, '\n').split('\n');
    let paragraphLines = [];
    let list = null;
    const flushParagraph = () => {
      if (!paragraphLines.length) return;
      const paragraph = document.createElement('p');
      renderInlineMarkdown(paragraphLines.join(' '), paragraph);
      container.append(paragraph);
      paragraphLines = [];
    };
    const flushList = () => {
      if (!list) return;
      container.append(list.element);
      list = null;
    };

    lines.forEach((rawLine) => {
      const line = rawLine.trim();
      if (!line) {
        flushParagraph();
        flushList();
        return;
      }

      const headingMatch = line.match(/^(#{1,3})\s+(.+)$/);
      if (headingMatch) {
        flushParagraph();
        flushList();
        const heading = document.createElement(`h${headingMatch[1].length + 2}`);
        renderInlineMarkdown(headingMatch[2], heading);
        container.append(heading);
        return;
      }

      const unorderedMatch = line.match(/^(?:[-*+]|•|–|—)\s+(.+)$/);
      const orderedMatch = line.match(/^\d+[.)]\s+(.+)$/);
      const markerMatch = unorderedMatch || orderedMatch;
      if (markerMatch) {
        flushParagraph();
        const listType = unorderedMatch ? 'ul' : 'ol';
        if (list && list.type !== listType) flushList();
        if (!list) list = { type: listType, element: document.createElement(listType) };
        const item = document.createElement('li');
        renderInlineMarkdown(markerMatch[1], item);
        list.element.append(item);
        return;
      }

      if (list) {
        const lastItem = list.element.lastElementChild;
        if (lastItem) {
          lastItem.append(document.createTextNode(' '));
          renderInlineMarkdown(line, lastItem);
        }
        return;
      }

      paragraphLines.push(line);
    });

    flushParagraph();
    flushList();
  };

  const openPanel = () => {
    panel.hidden = false;
    toggle.setAttribute('aria-expanded', 'true');
    input.focus();
  };
  const closePanel = () => {
    panel.hidden = true;
    toggle.setAttribute('aria-expanded', 'false');
    toggle.focus();
  };
  const addMessage = (text, role, isError = false) => {
    const supportsMarkdown = role === 'assistant' && !isError;
    const bubble = document.createElement(supportsMarkdown ? 'div' : 'p');
    bubble.className = `pfp-assistant-message is-${role}${isError ? ' is-error' : ''}`;
    if (supportsMarkdown) renderMarkdown(text, bubble);
    else bubble.textContent = text;
    messages.append(bubble);
    messages.scrollTop = messages.scrollHeight;
    return bubble;
  };

  try {
    const savedConversation = JSON.parse(sessionStorage.getItem(conversationStorageKey) || '[]');
    if (Array.isArray(savedConversation)) {
      conversation = savedConversation
        .filter((message) => message && ['user', 'assistant'].includes(message.role)
          && typeof message.content === 'string' && !containsPersonalData(message.content))
        .slice(-6)
        .map((message) => ({ role: message.role, content: message.content.slice(0, 600) }));
      if (conversation.length) {
        welcome?.remove();
        conversation.forEach((message) => addMessage(message.content, message.role));
        saveConversation();
      }
    }
  } catch { /* Start with an empty chat if stored conversation data is unavailable. */ }
  const addSources = (sources) => {
    if (!Array.isArray(sources) || sources.length === 0) return;
    const row = document.createElement('div');
    row.className = 'pfp-assistant-sources';
    sources.slice(0, 3).forEach((source) => {
      if (!source || typeof source.title !== 'string') return;
      const url = typeof source.url === 'string' ? source.url : '';
      let safeUrl = '';
      if (url) {
        try {
          const parsed = new URL(url, window.location.origin);
          if (parsed.protocol === 'https:' || parsed.origin === window.location.origin) safeUrl = parsed.href;
        } catch { /* Display the citation as plain text when no safe link is available. */ }
      }
      const citation = safeUrl ? document.createElement('a') : document.createElement('span');
      citation.textContent = source.title;
      if (safeUrl) {
        citation.href = safeUrl;
        citation.target = '_blank';
        citation.rel = 'noopener noreferrer';
      }
      row.append(citation);
    });
    if (row.childElementCount) messages.append(row);
    messages.scrollTop = messages.scrollHeight;
  };

  toggle.addEventListener('click', () => panel.hidden ? openPanel() : closePanel());
  close?.addEventListener('click', closePanel);
  document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && !panel.hidden) closePanel();
  });
  input.addEventListener('input', () => {
    input.style.height = 'auto';
    input.style.height = `${Math.min(input.scrollHeight, 110)}px`;
  });
  input.addEventListener('keydown', (event) => {
    if (event.key === 'Enter' && !event.shiftKey && !event.isComposing) {
      event.preventDefault();
      form.requestSubmit(send);
    }
  });

  form.addEventListener('submit', async (event) => {
    event.preventDefault();
    const message = input.value.trim();
    if (!message || send.disabled) return;

    // Capture the form while the textarea still contains the question.
    const requestBody = new URLSearchParams(new FormData(form));
    requestBody.set('active_page', document.body.dataset.page || '');
    requestBody.set('active_path', window.location.pathname || '');
    requestBody.set('active_title', (document.querySelector('main h1')?.textContent || '').trim().slice(0, 180));
    requestBody.set('history', JSON.stringify(conversation
      .filter((item) => !containsPersonalData(item.content))
      .slice(-6)
      .map((item) => ({ role: item.role, content: item.content.slice(0, 600) }))));
    const rememberThisTurn = !containsPersonalData(message);
    if (rememberThisTurn) {
      conversation.push({ role: 'user', content: message.slice(0, 600) });
      conversation = conversation.slice(-6);
      saveConversation();
    }
    welcome?.remove();
    addMessage(message, 'user');
    input.value = '';
    input.style.height = '44px';
    send.disabled = true;
    const pending = addMessage(document.documentElement.lang === 'en' ? 'Thinking…' : 'Sedang menyiapkan jawaban…', 'assistant');

    try {
      const response = await fetch(form.action, {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8', 'Accept': 'application/json' },
        body: requestBody,
      });
      const payload = await response.json();
      pending.remove();
      if (!response.ok || typeof payload.answer !== 'string') {
        addMessage(payload.error || (document.documentElement.lang === 'en' ? 'The assistant is unavailable right now. Please try again later.' : 'Asisten sedang tidak tersedia. Coba lagi beberapa saat lagi.'), 'assistant', true);
      } else {
        addMessage(payload.answer, 'assistant');
        if (rememberThisTurn && !containsPersonalData(payload.answer)) {
          conversation.push({ role: 'assistant', content: payload.answer.slice(0, 600) });
          conversation = conversation.slice(-6);
          saveConversation();
        }
        addSources(payload.sources);
      }
    } catch {
      pending.remove();
      addMessage(document.documentElement.lang === 'en' ? 'Connection failed. Please try again in a moment.' : 'Koneksi gagal. Coba lagi sebentar lagi.', 'assistant', true);
    } finally {
      send.disabled = false;
      input.focus();
    }
  });
})();
