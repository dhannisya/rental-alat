<?php
require_once __DIR__ . '/../includes/init.php';

$alatId = (int)($_GET['id'] ?? 0);
if ($alatId <= 0) {
    set_flash('danger', 'ID alat tidak valid.');
    redirect('pages/katalog.php');
}

$stmt = $pdo->prepare("
    SELECT a.*, k.nama AS nama_kategori, k.slug AS slug_kategori 
    FROM alat a 
    JOIN kategori k ON a.kategori_id = k.id 
    WHERE a.id = ? 
    LIMIT 1
");
$stmt->execute([$alatId]);
$alat = $stmt->fetch();

if (!$alat) {
    set_flash('danger', 'Alat outdoor tidak ditemukan.');
    redirect('pages/katalog.php');
}

$sisaStok = ($alat['status'] === 'maintenance')
    ? 0
    : hitung_sisa_stok((int)$alat['stok'], hitung_stok_terpakai($pdo, (int)$alat['id']));
$imgSrc = strpos($alat['gambar'], 'http') === 0 ? $alat['gambar'] : asset($alat['gambar']);
$ulasanAlatMap = ulasan_ringkasan_alat($pdo);
$ratingAlat = $ulasanAlatMap[(int)$alat['id']] ?? null;
$ulasanAlatList = ulasan_untuk_alat($pdo, (int)$alat['id'], 12);

$pageTitle = $alat['nama'] . ' — Detail Alat — RimbaRent';
$activeNav = 'katalog';
require_once __DIR__ . '/../includes/header.php';
?>

<main id="main">

  <!-- ================= HEADER HALAMAN ================= -->
  <section class="page-hero">
    <div class="container">
      <nav class="breadcrumb" aria-label="Breadcrumb">
        <a href="<?= url('index.php') ?>">Home</a>
        <span aria-hidden="true">/</span>
        <a href="<?= url('pages/katalog.php') ?>">Katalog</a>
        <span aria-hidden="true">/</span>
        <span aria-current="page"><?= e($alat['nama']) ?></span>
      </nav>
    </div>
  </section>

  <!-- ================= DETAIL ================= -->
  <section class="section section--paper" aria-labelledby="tool-title">
    <div class="container">
      <div class="detail-layout">

        <!-- KIRI: Foto -->
        <div class="detail-gallery detail-media-first">
          <figure class="detail-figure" aria-label="Foto <?= e($alat['nama']) ?>">
            <img data-detail-image src="<?= e($imgSrc) ?>" alt="<?= e($alat['nama']) ?>" onerror="this.style.display='none'">
          </figure>

          <div class="detail-thumbs" role="group" aria-label="Galeri foto alat">
            <button class="detail-thumb is-active" type="button" data-thumb="<?= e($imgSrc) ?>" aria-label="Foto utama">
              <img src="<?= e($imgSrc) ?>" alt="Foto utama <?= e($alat['nama']) ?>">
            </button>
          </div>
        </div>

        <!-- KANAN: Informasi -->
        <div>
          <?php if ($alat['status'] === 'maintenance'): ?>
            <span class="badge badge--maint"><span class="badge__dot"></span>Sedang Dalam Perawatan (Maintenance)</span>
          <?php elseif ($sisaStok > 0): ?>
            <span class="badge badge--ok"><span class="badge__dot"></span>Tersedia (Sisa <?= $sisaStok ?> unit)</span>
          <?php else: ?>
            <span class="badge badge--busy"><span class="badge__dot"></span>Sedang Disewa</span>
          <?php endif; ?>

          <h1 class="detail-title" id="tool-title" style="margin-top:var(--sp-3);"><?= e($alat['nama']) ?></h1>
          <p class="text-muted">Kode: <strong><?= e($alat['kode']) ?></strong> · Kategori: <strong><?= e($alat['nama_kategori']) ?></strong></p>
          <?php if ($ratingAlat): ?>
            <div class="rating-inline" style="margin-top:var(--sp-2);">
              <?= render_bintang($ratingAlat['rata_rata'], 16) ?>
              <strong><?= number_format($ratingAlat['rata_rata'], 1) ?></strong>
              <span>(<?= $ratingAlat['total'] ?> ulasan penyewa)</span>
            </div>
          <?php endif; ?>

          <div class="detail-price-row mt-6">
            <p class="price"><?= rupiah($alat['harga_per_hari']) ?> <small>/ hari</small></p>
            <span class="badge badge--ok"><span class="badge__dot"></span>Kondisi: <?= e($alat['kondisi']) ?></span>
          </div>

          <p style="margin-top:var(--sp-4);line-height:1.7;"><?= nl2br(e($alat['deskripsi'])) ?></p>

          <!-- Spesifikasi -->
          <table class="spec-table mt-6">
            <caption>Spesifikasi Teknis</caption>
            <tbody>
              <tr><th scope="row">Kode Alat</th><td><?= e($alat['kode']) ?></td></tr>
              <tr><th scope="row">Kategori</th><td><?= e($alat['nama_kategori']) ?></td></tr>
              <tr><th scope="row">Kondisi Alat</th><td><?= e($alat['kondisi']) ?></td></tr>
              <tr><th scope="row">Kapasitas</th><td><?= e($alat['kapasitas'] ?: '—') ?></td></tr>
              <tr><th scope="row">Berat Total</th><td><?= e($alat['berat'] ?: '—') ?></td></tr>
              <tr><th scope="row">Total Stok Toko</th><td><?= (int)$alat['stok'] ?> unit</td></tr>
              <tr><th scope="row">Stok Tersedia</th><td><strong><?= $sisaStok ?> unit</strong></td></tr>
            </tbody>
          </table>

          <div class="detail-actions" style="margin-top:var(--sp-6);display:flex;gap:var(--sp-3);flex-wrap:wrap;">
            <?php if ($alat['status'] === 'maintenance'): ?>
              <button class="btn btn--ghost btn--lg" disabled>Alat Sedang Maintenance</button>
            <?php elseif ($sisaStok > 0): ?>
              <a class="btn btn--primary btn--lg" href="<?= url('actions/daftar-sewa-aksi.php?alat_id=' . $alat['id'] . '&aksi=tambah&redirect=' . urlencode(url('pages/rental.php'))) ?>">
                Sewa Sekarang
                <svg class="btn__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
              </a>
              <a class="btn btn--ghost btn--lg" href="<?= url('actions/daftar-sewa-aksi.php?alat_id=' . $alat['id'] . '&aksi=tambah') ?>">
                + Masukkan ke Daftar Sewa
              </a>
            <?php else: ?>
              <button class="btn btn--ghost btn--lg" disabled>Sedang Disewa (Tersedia: 0)</button>
            <?php endif; ?>
            <a class="btn btn--ghost btn--lg" href="<?= url('pages/katalog.php') ?>">Kembali ke Katalog</a>
          </div>
        </div>

      </div>
    </div>
  </section>

  <!-- ================= ULASAN PENYEWA ================= -->
  <section class="section section--cream" aria-labelledby="ulasan-alat-title">
    <div class="container">
      <div class="section-head">
        <span class="eyebrow">Kepuasan Pelanggan</span>
        <h2 id="ulasan-alat-title">Ulasan penyewa untuk alat ini</h2>
        <?php if ($ratingAlat): ?>
          <p class="lead">Rata-rata <strong><?= number_format($ratingAlat['rata_rata'], 1) ?>/5</strong> dari <?= $ratingAlat['total'] ?> ulasan penyewa yang sudah menyelesaikan sewa.</p>
        <?php else: ?>
          <p class="lead">Belum ada ulasan untuk alat ini. Selesaikan penyewaan untuk menjadi yang pertama memberi ulasan.</p>
        <?php endif; ?>
      </div>

      <?php if (!empty($ulasanAlatList)): ?>
        <div class="reviews-grid">
          <?php foreach ($ulasanAlatList as $ul): ?>
            <article class="review-card">
              <div class="review-card__top">
                <div>
                  <div class="review-card__author"><?= e($ul['nama_penyewa']) ?></div>
                  <div class="review-card__meta"><?= format_tanggal($ul['created_at']) ?> · <?= e($ul['kode_sewa']) ?></div>
                </div>
                <?= render_bintang((float)$ul['rating'], 15) ?>
              </div>
              <p class="review-card__body"><?= nl2br(e($ul['komentar'])) ?></p>
            </article>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </section>

</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
