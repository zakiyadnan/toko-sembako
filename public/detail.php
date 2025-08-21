<?php
$page_title = 'Detail Produk';
require_once __DIR__ . '/../config/db.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$stmt = $pdo->prepare('SELECT * FROM produk WHERE id = ?');
$stmt->execute([$id]);
$p = $stmt->fetch();
if (!$p) { http_response_code(404); exit('Produk tidak ditemukan'); }

include __DIR__ . '/../includes/header.php';
?>
<div class="row g-4">
  <div class="col-md-5">
    <div class="card card-soft">
      <?php if (!empty($p['gambar'])): ?>
        <img src="<?= htmlspecialchars($p['gambar']) ?>" class="card-img-top" alt="<?= htmlspecialchars($p['nama']) ?>">
      <?php else: ?>
        <div class="p-5 text-center text-muted">Tidak ada gambar</div>
      <?php endif; ?>
    </div>
  </div>
  <div class="col-md-7">
    <div class="card card-soft p-4">
      <h2 class="h4 mb-1"><?= htmlspecialchars($p['nama']) ?></h2>
      <div class="text-muted">Kategori: <?= htmlspecialchars($p['kategori']) ?></div>
      <div class="fs-4 fw-bold mt-2">Rp <?= number_format($p['harga'],0,',','.') ?></div>
      <div class="small mt-1 <?= $p['stok']>0?'text-success':'text-danger' ?>">Stok: <?= (int)$p['stok'] ?></div>
      <hr>
      <form action="checkout.php" method="post" class="row g-2">
        <input type="hidden" name="produk_id" value="<?= (int)$p['id'] ?>">
        <div class="col-12 col-sm-6">
          <label class="form-label">Qty</label>
          <input type="number" name="qty" min="1" value="1" class="form-control" required>
        </div>
        <div class="col-12">
          <button type="submit" class="btn btn-primary">Beli Sekarang</button>
        </div>
      </form>
      <div class="small text-muted mt-3">Jika stok 0, pesanan tetap diproses sebagai <strong>Pre-Order</strong> dan estimasi tiba 3 hari.</div>
    </div>
  </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>