(() => {
  const form = document.querySelector('[data-donation-form]');
  if (!form) return;

  const amountInput = form.querySelector('[data-donation-amount]');
  const customAmount = form.querySelector('[data-donation-custom]');
  const presetButtons = [...form.querySelectorAll('[data-donation-preset]')];
  const submitButton = form.querySelector('[data-donation-submit]');
  const status = form.querySelector('[data-donation-status]');
  const isEnglish = document.documentElement.lang === 'en';
  const messages = isEnglish ? {
    invalidAmount: 'Enter an amount between IDR 10,000 and IDR 100,000,000.',
    preparing: 'Preparing payment…',
    couldNotStart: 'Payment could not be started. Please try again.',
    invalidLink: 'The payment link could not be verified. Please contact the PFP team.',
    continue: 'Continue to payment',
  } : {
    invalidAmount: 'Masukkan nominal antara Rp10.000 dan Rp100.000.000.',
    preparing: 'Menyiapkan pembayaran…',
    couldNotStart: 'Pembayaran belum dapat dimulai. Silakan coba kembali.',
    invalidLink: 'Tautan pembayaran tidak dapat diverifikasi. Silakan hubungi tim PFP.',
    continue: 'Lanjut ke pembayaran',
  };

  const selectPreset = (button) => {
    amountInput.value = button.dataset.donationPreset;
    customAmount.value = '';
    presetButtons.forEach((preset) => {
      const selected = preset === button;
      preset.classList.toggle('is-selected', selected);
      preset.setAttribute('aria-pressed', String(selected));
    });
  };

  presetButtons.forEach((button) => button.addEventListener('click', () => selectPreset(button)));

  customAmount.addEventListener('input', () => {
    if (customAmount.value !== '') {
      amountInput.value = customAmount.value;
      presetButtons.forEach((preset) => {
        preset.classList.remove('is-selected');
        preset.setAttribute('aria-pressed', 'false');
      });
    } else if (presetButtons[0]) {
      selectPreset(presetButtons[0]);
    }
  });

  form.addEventListener('submit', async (event) => {
    event.preventDefault();
    status.textContent = '';
    status.classList.remove('is-success');

    const amount = Number(amountInput.value);
    if (!Number.isInteger(amount) || amount < 10000 || amount > 100000000) {
      status.textContent = messages.invalidAmount;
      if (customAmount.value !== '') customAmount.focus();
      return;
    }

    if (submitButton) {
      submitButton.disabled = true;
      submitButton.classList.add('is-loading');
      submitButton.querySelector('span:first-child').textContent = messages.preparing;
    }

    try {
      const response = await fetch(form.action, {
        method: 'POST',
        body: new FormData(form),
        credentials: 'same-origin',
        headers: { Accept: 'application/json' },
      });
      const result = await response.json();
      if (!response.ok || typeof result.redirect_url !== 'string') {
        throw new Error(result.error || messages.couldNotStart);
      }

      const checkoutUrl = new URL(result.redirect_url);
      if (checkoutUrl.protocol !== 'https:' || !['app.midtrans.com', 'app.sandbox.midtrans.com'].includes(checkoutUrl.hostname)) {
        throw new Error(messages.invalidLink);
      }
      window.location.assign(checkoutUrl.href);
    } catch (error) {
      status.textContent = error instanceof Error ? error.message : messages.couldNotStart;
      if (submitButton) {
        submitButton.disabled = false;
        submitButton.classList.remove('is-loading');
        submitButton.querySelector('span:first-child').textContent = messages.continue;
      }
    }
  });
})();
