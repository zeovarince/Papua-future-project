<?php

declare(strict_types=1);

$partnerLogos = [
    ['file' => '01_Astra.png', 'name' => 'Astra'],
    ['file' => '02_SATU_Indonesia.png', 'name' => 'SATU Indonesia'],
    ['file' => '03_Kampung_Berseri_Astra.png', 'name' => 'Kampung Berseri Astra'],
    ['file' => '04_UNICEF.png', 'name' => 'UNICEF'],
    ['file' => '05_Provinsi_Papua_Barat.png', 'name' => 'Pemerintah Provinsi Papua Barat'],
    ['file' => '06_HAKLI.png', 'name' => 'HAKLI'],
    ['file' => '07_Indorelawan.png', 'name' => 'Indorelawan'],
    ['file' => '08_GKI_Tanah_Papua.png', 'name' => 'GKI Tanah Papua'],
    ['file' => '09_EcoNusa.png', 'name' => 'EcoNusa'],
    ['file' => '10_Kemenkes_RI.png', 'name' => 'Kementerian Kesehatan RI'],
    ['file' => '11_PLN_Peduli.png', 'name' => 'PLN Peduli'],
    ['file' => '12_PLN.png', 'name' => 'PLN'],
    ['file' => '13_FOLU_Net_Sink_2030.png', 'name' => 'FOLU Net Sink 2030'],
    ['file' => '14_KLHK.png', 'name' => 'Kementerian Lingkungan Hidup dan Kehutanan'],
    ['file' => '15_Kementerian_Keuangan.png', 'name' => 'Kementerian Keuangan RI'],
    ['file' => '16_Norway_Climate_Environment.png', 'name' => 'Norwegian Ministry of Climate and Environment'],
    ['file' => '17_FOLU-COLL.png', 'name' => 'FOLU Collaborative'],
    ['file' => '18_IEF.png', 'name' => 'IEF'],
    ['file' => '19_Norway_Foreign_Affairs.png', 'name' => 'Norwegian Ministry of Foreign Affairs'],
    ['file' => '20_Bendera_AS.png', 'name' => 'Amerika Serikat'],
    ['file' => '21_US_Department_of_State.png', 'name' => 'U.S. Department of State'],
    ['file' => '22_Lingkaran_CCIP.png', 'name' => 'Lingkaran CCIP'],
    ['file' => '23_NOVA.png', 'name' => 'NOVA'],
    ['file' => '24_Indika_Foundation.png', 'name' => 'Indika Foundation'],
    ['file' => '25_President_University.png', 'name' => 'President University'],
    ['file' => '26_STIH_Manokwari.png', 'name' => 'STIH Manokwari'],
    ['file' => '27_The_Asia_Foundation.png', 'name' => 'The Asia Foundation'],
    ['file' => '28_Our_ConservaSea.png', 'name' => 'Our ConservaSea'],
    ['file' => '29_Violaceus_Ravens.png', 'name' => 'Violaceus Ravens'],
    ['file' => '30_EcoDefender.png', 'name' => 'EcoDefender'],
    ['file' => '31_YAAPP.png', 'name' => 'YAAPP'],
    ['file' => '32_Logo_S_belum_dikenal.png', 'name' => 'Mitra lainnya'],
    ['file' => '33_Institut_Hijau_Indonesia.png', 'name' => 'Institut Hijau Indonesia'],
    ['file' => '34_Green_Leadership_Indonesia.png', 'name' => 'Green Leadership Indonesia'],
    ['file' => '35_GAMA.png', 'name' => 'GAMA'],
    ['file' => '36_KULA.png', 'name' => 'KULA'],
    ['file' => '37_WRI_Indonesia.png', 'name' => 'WRI Indonesia'],
    ['file' => '38_DPD_RI.png', 'name' => 'DPD RI'],
    ['file' => '39_PATTIRO.png', 'name' => 'PATTIRO'],
    ['file' => '40_Sa_Perempuan_Papua.png', 'name' => 'Sa Perempuan Papua'],
    ['file' => '41_Bentara_Papua.png', 'name' => 'Bentara Papua'],
];
?>
<?php if (($partnerLogoLayout ?? 'grid') === 'slider'): ?>
<div class="partners-marquee" role="region" aria-label="Mitra Papua Future Project">
    <div class="partners-marquee-track">
        <?php foreach ([false, true] as $isDuplicate): ?>
            <div class="partners-marquee-group" role="list"<?= $isDuplicate ? ' aria-hidden="true" inert' : '' ?>>
                <?php foreach ($partnerLogos as $partner): ?>
                    <div class="partner-card" role="listitem">
                        <img src="<?= e(asset('img/partners/satuan/' . $partner['file'])) ?>" alt="" width="180" height="72" loading="lazy" decoding="async">
                        <span><?= e($partner['name']) ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endforeach; ?>
    </div>
</div>
<?php else: ?>
<ul class="partner-logo-grid" aria-label="Mitra Papua Future Project">
    <?php foreach ($partnerLogos as $partner): ?>
        <li class="partner-logo-card">
            <img src="<?= e(asset('img/partners/satuan/' . $partner['file'])) ?>" alt="" loading="lazy" decoding="async">
            <span><?= e($partner['name']) ?></span>
        </li>
    <?php endforeach; ?>
</ul>
<?php endif; ?>
