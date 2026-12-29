<?php
require_once __DIR__ . '/../includes/init.php';

$adminNav = 'ulasan';
$adminTitle = 'Ulasan Pelanggan — RimbaRent Admin';
$adminPageHeader = 'Ulasan & Kepuasan Pelanggan';

$ratingFilter = (int)($_GET['rating'] ?? 0);
$global = ulasan_ringkasan_global($pdo);

$ulasanList = [];
$ratingCounts = [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];
$tabelSiap = true;

try {
    $countRows = $pdo->query("SELECT rating, COUNT(*) AS jml FROM ulasan GROUP BY rating")->fetchAll();
    foreach ($countRows as $cr) {
        $rVal = (int)$cr['rating'];
        if (isset($ratingCounts[$rVal])) {
            $ratingCounts[$rVal] = (int)$cr['jml'];
        }
    }

    $ringkasanSql = db_ringkasan_alat_sql($pdo);
    $sql = "
        SELECT ul.id, ul.penyewaan_id, ul.rating, ul.komentar, ul.created_at,
               u.nama AS nama_penyewa, u.email AS email_penyewa, u.no_wa,
               p.kode AS kode_sewa,
               {$ringkasanSql} AS ringkasan_alat
        FROM ulasan ul
        JOIN penyewaan p ON p.id = ul.penyewaan_id
        JOIN users u ON u.id = ul.user_id
        WHERE 1=1
    ";
    $params = [];
    if ($ratingFilter >= 1 && $ratingFilter <= 5) {
        $sql .= " AND ul.rating = ?";
        $params[] = $ratingFilter;
    }
    $sql .= " ORDER BY ul.id DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $ulasanList = $stmt->fetchAll();
} catch (PDOException $e) {
    $tabelSiap = false;
}

require_once __DIR__ . '/../includes/admin-header.php';
?>

<div class="stats-grid" style="grid-template-columns:repeat(auto-fit, minmax(220px, 1fr));">
  <div class="stat-box">
    <div class="stat-box__icon" style="background:var(--busy-bg);color:oklch(55% 0.16 75);">
      <svg viewBox="0 0 24 24" fill="currentColor" stroke="currentColor" stroke-width="1.5"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
    </div>
    <div>
      <div class="stat-box__val"><?= $global['total'] > 0 ? number_format($global['rata_rata'], 1) . ' / 5' : '—' ?></div>
      <div class="stat-box__lbl">Rata-rata Kepuasan</div>
    </div>
  </div>

  <div class="stat-box">
    <div class="stat-box__icon">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
    </div>
    <div>
      <div class="stat-box__val"><?= $global['total'] ?></div>
      <div class="stat-box__lbl">Total Ulasan Masuk</div>
    </div>
  </div>

  <div class="stat-box">
    <div class="stat-box__icon" style="background:var(--ok-bg);color:oklch(34% 0.11 148);">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 9V5a3 3 0 0 0-3-3l-4 9v11h11.28a2 2 0 0 0 2-1.7l1.38-9a2 2 0 0 0-2-2.3zM7 22H4a2 2 0 0 1-2-2v-7a2 2 0 0 1 2-2h3"/></svg>
    </div>
    <div>
      <div class="stat-box__val"><?= $ratingCounts[5] + $ratingCounts[4] ?></div>
      <div class="stat-box__lbl">Ulasan Puas (4–5 Bintang)</div>
    </div>
  </div>
</div>

<div class="admin-card">
  <div class="admin-card__head">
    <div>
      <h3 class="admin-card__title">Daftar Rating &amp; Komentar Penyewa</h3>
      <p class="text-muted" style="font-size:var(--fs-xs);margin:4px 0 0;">Menampilkan <?= count($ulasanList) ?> ulasan pelanggan.</p>
    </div>
  </div>

  <?php if (!$tabelSiap): ?>
    <p class="text-muted" style="padding:var(--sp-4) 0;">
      Tabel <code>ulasan</code> belum tersedia di database. Jalankan file migrasi <code>database/migrasi_ulasan.sql</code> (MySQL) atau <code>database/migrasi_ulasan_postgres.sql</code> (PostgreSQL/Supabase).
    </p>
  <?php else: ?>
    <div style="display:flex;flex-wrap:wrap;gap:4px;margin-bottom:var(--sp-4);">
      <a class="chip <?= $ratingFilter === 0 ? 'is-active' : '' ?>" href="<?= url('admin/ulasan.php') ?>">
        Semua (<?= array_sum($ratingCounts) ?>)
      </a>
      <?php for ($s = 5; $s >= 1; $s--): ?>
        <a class="chip <?= $ratingFilter === $s ? 'is-active' : '' ?>" href="<?= url('admin/ulasan.php?rating=' . $s) ?>">
          <?= $s ?> Bintang (<?= $ratingCounts[$s] ?>)
        </a>
      <?php endfor; ?>
    </div>

    <?php if (empty($ulasanList)): ?>
      <p class="text-muted" style="padding:var(--sp-6) 0;text-align:center;">Belum ada ulasan pelanggan untuk filter ini.</p>
    <?php else: ?>
      <div class="table-responsive">
        <table class="data-table">
          <thead>
            <tr>
              <th>Kode Sewa</th>
              <th>Penyewa</th>
              <th>Alat yang Disewa</th>
              <th>Rating</th>
              <th>Komentar</th>
              <th>Tanggal</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($ulasanList as $ul): ?>
              <tr>
                <td><strong><?= e($ul['kode_sewa']) ?></strong></td>
                <td>
                  <div><b><?= e($ul['nama_penyewa']) ?></b></div>
                  <small class="text-muted"><?= e($ul['no_wa']) ?></small>
                </td>
                <td style="max-width:220px;"><?= e($ul['ringkasan_alat'] ?: '—') ?></td>
                <td style="white-space:nowrap;">
                  <?= render_bintang((float)$ul['rating'], 14) ?>
                  <strong style="margin-left:4px;"><?= (int)$ul['rating'] ?>/5</strong>
                </td>
                <td style="max-width:340px;"><?= nl2br(e($ul['komentar'])) ?></td>
                <td style="white-space:nowrap;font-size:var(--fs-xs);color:var(--ink-muted);"><?= format_tanggal($ul['created_at']) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/admin-footer.php'; ?>
