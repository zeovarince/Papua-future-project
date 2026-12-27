<?php $assistantEnglish = ($language ?? 'id') === 'en'; ?>
<div class="pfp-assistant" data-assistant>
    <section class="pfp-assistant-panel" id="assistantPanel" data-assistant-panel aria-labelledby="assistantTitle" hidden>
        <header class="pfp-assistant-header">
            <div class="pfp-assistant-mark" aria-hidden="true"><img src="<?= asset('img/favicon.png') ?>" alt=""></div>
            <div>
                <h2 id="assistantTitle"><?= $assistantEnglish ? 'Ask PFP' : 'Tanya PFP' ?></h2>
                <p><?= $assistantEnglish ? 'Papua Future Project information assistant' : 'Asisten informasi Papua Future Project' ?></p>
            </div>
            <button class="pfp-assistant-close" type="button" data-assistant-close aria-label="<?= $assistantEnglish ? 'Close assistant' : 'Tutup asisten' ?>">×</button>
        </header>
        <p class="pfp-assistant-scope"><?= $assistantEnglish ? 'I answer only from public information about Papua Future Project and Papua available on this site.' : 'Aku hanya menjawab berdasarkan informasi publik tentang Papua Future Project dan wilayah Papua yang tersedia di situs ini.' ?></p>
        <div class="pfp-assistant-messages" data-assistant-messages aria-live="polite" aria-relevant="additions text">
            <p class="pfp-assistant-welcome" data-assistant-welcome><?= $assistantEnglish ? 'Hi! Ask about PFP programs, regions, team, volunteers, or activities.' : 'Hai! Tanyakan tentang program, wilayah, tim, relawan, atau kegiatan PFP.' ?></p>
        </div>
        <form class="pfp-assistant-form" data-assistant-form action="<?= url('/api/assistant') ?>" method="post">
            <?= csrf_field() ?>
            <label class="pfp-assistant-honeypot" aria-hidden="true">Website<input type="text" name="website" tabindex="-1" autocomplete="off"></label>
            <label class="pfp-assistant-sr-only" for="assistantMessage"><?= $assistantEnglish ? 'Write a question' : 'Tulis pertanyaan' ?></label>
            <textarea id="assistantMessage" name="message" rows="1" maxlength="1000" placeholder="<?= $assistantEnglish ? 'Write your question…' : 'Tulis pertanyaanmu…' ?>" required></textarea>
            <button type="submit" aria-label="<?= $assistantEnglish ? 'Send question' : 'Kirim pertanyaan' ?>" data-assistant-send>
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m4 4 17 8-17 8 3-8-3-8Zm3 8h14" /></svg>
            </button>
        </form>
        <p class="pfp-assistant-note"><?= $assistantEnglish ? 'AI answers may be inaccurate. Do not share personal or confidential information.' : 'Jawaban AI dapat keliru. Jangan kirim data pribadi atau rahasia.' ?></p>
    </section>
    <button class="pfp-assistant-launcher" type="button" data-assistant-toggle aria-expanded="false" aria-controls="assistantPanel">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 11.5a7.5 7.5 0 0 1-7.5 7.5H5l1.7-3.3A7.5 7.5 0 1 1 20 11.5Z"/><path d="M8.5 11.5h.01m4 0h.01m4 0h.01"/></svg>
        <span><?= $assistantEnglish ? 'Ask PFP' : 'Tanya PFP' ?></span>
    </button>
</div>
