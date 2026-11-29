<?php

declare(strict_types=1);
?>
<section class="home-story-section" data-home-story aria-label="Cerita Papua Future Project">
    <div class="home-story-stage">
        <video
            class="home-story-video"
            data-home-story-video
            muted
            loop
            playsinline
            preload="none"
            poster="<?= e(asset('img/about/profilsingkat.png')) ?>"
            aria-hidden="true"
        >
            <source data-src="<?= e(asset('videos/pfp-story.webm')) ?>" type="video/webm">
            <source data-src="<?= e(asset('videos/pfp-story.mp4')) ?>" type="video/mp4">
        </video>
        <div class="home-story-shade" aria-hidden="true"></div>

        <div class="home-story-content">
            <p class="home-story-kicker">Tumbuh bersama anak dan komunitas Papua</p>
            <p class="home-story-fallback">
                Setiap anak memiliki potensi. Kesempatan membuat potensi itu tumbuh.
                Bersama anak dan komunitas Papua Barat, kita membuka jalan menuju masa depan yang lebih baik.
            </p>
            <p class="home-story-sr-only">
                Setiap anak memiliki potensi. Kesempatan membuat potensi itu tumbuh.
                Bersama anak dan komunitas Papua Barat, kita membuka jalan menuju masa depan yang lebih baik.
            </p>
            <div class="home-story-lines" data-home-story-lines aria-hidden="true" hidden>
                <h2
                    class="home-story-line is-active"
                    data-home-story-line
                    data-home-story-text="Setiap anak memiliki potensi."
                    data-home-story-highlight="potensi."
                ><span data-home-story-before></span><span class="home-story-highlight" data-home-story-highlight-text></span></h2>
                <h2
                    class="home-story-line"
                    data-home-story-line
                    data-home-story-text="Kesempatan membuat potensi itu tumbuh."
                    data-home-story-highlight="tumbuh."
                ><span data-home-story-before></span><span class="home-story-highlight" data-home-story-highlight-text></span></h2>
                <h2
                    class="home-story-line"
                    data-home-story-line
                    data-home-story-text="Bersama anak dan komunitas Papua Barat, kita membuka jalan menuju masa depan yang lebih baik."
                    data-home-story-highlight="masa depan yang lebih baik."
                ><span data-home-story-before></span><span class="home-story-highlight" data-home-story-highlight-text></span></h2>
            </div>
        </div>
    </div>

</section>
