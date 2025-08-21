<?php
$page_title = 'Belanja — Toko Sembako';
require_once __DIR__ . '/../config/db.php';
include __DIR__ . '/../includes/header.php';

$stmt = $pdo->query('SELECT * FROM produk ORDER BY id DESC');
$items = $stmt->fetchAll();
?>
<div class="d-flex align-items-center justify-content-between mb-3">
  <h1 class="h3 mb-0">Katalog Produk</h1>
</div>
<div class="row g-3">
<?php foreach ($items as $it): ?>
  <div class="col-12 col-sm-6 col-lg-4">
    <div class="card card-soft h-100">
      <?php if (!empty($it['gambar'])): ?>
        <img src="<?= htmlspecialchars($it['gambar']) ?>" class="card-img-top" alt="<?= htmlspecialchars($it['nama']) ?>">
      <?php endif; ?>
      <div class="card-body d-flex flex-column">
        <h5 class="card-title mb-1"><?= htmlspecialchars($it['nama']) ?></h5>
        <div class="text-muted">Kategori: <?= htmlspecialchars($it['kategori']) ?></div>
        <div class="mt-2 fw-semibold">Rp <?= number_format($it['harga'],0,',','.') ?></div>
        <div class="small mt-1 <?= $it['stok']>0?'text-success':'text-danger' ?>">Stok: <?= (int)$it['stok'] ?></div>
        <div class="mt-auto pt-3">
          <a href="detail.php?id=<?= (int)$it['id'] ?>" class="btn btn-primary w-100">Beli</a>
        </div>
      </div>
    </div>
  </div>
<?php endforeach; ?>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>