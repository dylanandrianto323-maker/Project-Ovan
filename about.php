<?php
declare(strict_types=1);
require_once __DIR__ . '/config/database.php';

render_header('About Us', 'about');
?>
<section class="about-hero">
    <p class="eyebrow"><span class="eyebrow-line"></span> HELMET.ID / OUR POINT OF VIEW</p>
    <h1>Purpose in every<br><em>turn.</em></h1>
    <p>Halaman ini akan menjadi tempat cerita resmi HELMET.ID. Informasi bisnis masih menunggu konfirmasi dari pemilik proyek.</p>
</section>
<section class="about-grid section">
    <div class="about-image"><?= product_visual('olive') ?><span class="about-image-note">HELMET.ID / STUDIO</span></div>
    <div class="about-copy">
        <p class="eyebrow">OUR STORY / CONTENT TO BE CONFIRMED</p>
        <h2>A brand with<br><em>a point of view.</em></h2>
        <p>Bagian ini adalah placeholder. Tambahkan cerita, visi, nilai, dan informasi HELMET.ID yang telah diverifikasi sebelum website dipublikasikan.</p>
        <p>Hindari mencantumkan klaim keselamatan, sertifikasi, alamat, atau riwayat perusahaan sebelum detailnya dikonfirmasi.</p>
    </div>
</section>
<section class="about-values">
    <div><span>01</span><h3>Form</h3><p>Jelaskan pendekatan desain produk berdasarkan informasi resmi.</p></div>
    <div><span>02</span><h3>Function</h3><p>Jelaskan fitur dan spesifikasi produk yang sudah diverifikasi.</p></div>
    <div><span>03</span><h3>Identity</h3><p>Ceritakan karakter merek dengan kata-kata yang disetujui tim.</p></div>
</section>
<?php render_footer(); ?>
