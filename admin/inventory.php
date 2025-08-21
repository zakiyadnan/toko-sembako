<?php
include '../config/db.php'; // Pastikan path ini benar relatif terhadap file inventory.php

// Tambah produk
if (isset($_POST['tambah'])) {
    $stmt = $pdo->prepare("INSERT INTO produk (nama,kategori,harga,stok) VALUES (?,?,?,?)");
    $stmt->execute([$_POST['nama'], $_POST['kategori'], $_POST['harga'], $_POST['stok']]);
    header('Location: ' . $_SERVER['PHP_SELF']);
    exit();
}

// Hapus produk
if (isset($_GET['hapus'])) {
    $stmt = $pdo->prepare("DELETE FROM produk WHERE id=?");
    $stmt->execute([$_GET['hapus']]);
    header('Location: ' . $_SERVER['PHP_SELF']);
    exit();
}

// Ambil data produk
$produk = $pdo->query("SELECT * FROM produk ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);

// Filter tanggal
$start_date = $_GET['start_date'] ?? '';
$end_date   = $_GET['end_date'] ?? '';
$summary_data = [];

if ($start_date && $end_date) {
    $stmt = $pdo->prepare("
        SELECT 
            p.nama,
            SUM(CASE WHEN t.status LIKE 'Pre-Order%' THEN t.qty ELSE 0 END) AS pre_order,
            SUM(t.qty) AS total_kebutuhan,
            SUM(CASE WHEN t.status = 'Normal' THEN t.qty ELSE 0 END) AS penjualan
        FROM transaksi t
        JOIN produk p ON p.id = t.produk_id
        WHERE DATE(t.tanggal) BETWEEN ? AND ?
        GROUP BY p.nama
        ORDER BY p.nama
    ");
    $stmt->execute([$start_date, $end_date]);
    $summary_data = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Header
include __DIR__ . '/../includes/header.php';
?>

<!-- Material Icons -->
<link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">

<style>
.container {
    max-width: 1100px;
    margin: 0 auto;
    padding: 30px;
    background-color: #ffffff;
    border-radius: 12px;
    box-shadow: 0 10px 30px rgba(0,0,0,0.15);
    transition: transform 0.3s ease;
    animation: fadeIn 1s ease-in-out;
}
.container:hover { transform: translateY(-5px); }

h1, h3 {
    text-align: center;
    color: #2c3e50;
    margin-bottom: 25px;
    animation: slideInFromTop 0.8s ease-out forwards;
    opacity: 0;
}
h1 { border-bottom: 2px solid #3498db; padding-bottom: 10px; animation-delay: 0.2s; }
h3 { animation-delay: 0.4s; }

form { display: flex; flex-wrap: wrap; justify-content: center; gap: 15px; margin-bottom: 30px; animation: formSlideIn 1s ease-out forwards; opacity:0; }
form.add-product-form { animation-delay: 0.8s; }
form input, form button {
    padding: 12px;
    border: 1px solid #ddd;
    border-radius: 8px;
    font-size: 1rem;
    transition: all 0.3s ease;
}
form input:focus { border-color: #3498db; box-shadow: 0 0 8px rgba(52,152,219,0.3); outline:none; }
form button { background-color:#27ae60;color:white;border:none;cursor:pointer;font-weight:600;box-shadow:0 2px 4px rgba(0,0,0,0.1); }
form button:hover { background-color:#229954; transform: scale(1.05); box-shadow: 0 4px 8px rgba(0,0,0,0.2); }

table { width: 100%; border-collapse: separate; border-spacing:0; border-radius:12px; overflow:hidden; box-shadow:0 5px 20px rgba(0,0,0,0.1); margin-top:20px; animation: tableFadeIn 1.2s ease-out forwards; opacity:0; }
table.summary-table { animation-delay:1.2s; }
table.product-table { animation-delay:1.4s; }

thead { background-color:#34495e; color:#ecf0f1; }
th, td { padding:15px; text-align:center; border-bottom:1px solid #ecf0f1; }
tbody tr:nth-child(even) { background-color:#f8f9fa; }
tbody tr:hover { background-color:#e9ecef; transform: scale(1.01); box-shadow:0 2px 10px rgba(0,0,0,0.05); }

.empty-message { text-align:center; padding:20px; color:#6c757d; font-style:italic; animation: fadeIn 1s ease-in-out forwards; animation-delay:1.6s; opacity:0; }

/* Action Buttons - MEWAH */
td .action-buttons { display:flex; justify-content:center; gap:12px; }
td .action-buttons a {
    position: relative;
    display:flex; align-items:center; justify-content:center;
    width:44px; height:44px; border-radius:50%;
    color:white; font-size:20px; text-decoration:none;
    box-shadow:0 4px 12px rgba(0,0,0,0.15);
    transition: all 0.3s ease;
}

/* Tooltip */
td .action-buttons a::after {
    content: attr(title);
    position: absolute;
    bottom: 120%;
    left: 50%;
    transform: translateX(-50%);
    background: rgba(0,0,0,0.75);
    color: #fff;
    padding: 5px 10px;
    border-radius: 6px;
    white-space: nowrap;
    opacity: 0;
    pointer-events: none;
    transition: all 0.3s ease;
}
td .action-buttons a:hover::after {
    opacity: 1;
    bottom: 150%;
}

/* Edit Button */
td .action-buttons .edit-button { background: linear-gradient(135deg,#6fb1fc,#4364f7); }
td .action-buttons .edit-button:hover { transform: scale(1.2) rotate(-10deg); box-shadow:0 6px 15px rgba(0,0,0,0.25); color:#fff; }

/* Delete Button */
td .action-buttons .delete-button { background: linear-gradient(135deg,#fc6f6f,#f74343); }
td .action-buttons .delete-button:hover { transform: scale(1.2) rotate(10deg); box-shadow:0 6px 15px rgba(0,0,0,0.25); color:#fff; }

/* Animasi keyframes */
@keyframes fadeIn { from{opacity:0;} to{opacity:1;} }
@keyframes slideInFromTop { from{transform:translateY(-50px);opacity:0;} to{transform:translateY(0);opacity:1;} }
@keyframes formSlideIn { from{transform:translateX(-50px);opacity:0;} to{transform:translateX(0);opacity:1;} }
@keyframes tableFadeIn { from{transform:translateY(20px);opacity:0;} to{transform:translateY(0);opacity:1;} }

</style>

<div class="container">
    <h1>Manajemen Inventory</h1>

    <form method="post" class="add-product-form">
        <input type="text" name="nama" placeholder="Nama Produk" required>
        <input type="text" name="kategori" placeholder="Kategori" required>
        <input type="number" step="0.01" name="harga" placeholder="Harga" required>
        <input type="number" name="stok" placeholder="Stok" required>
        <button type="submit" name="tambah">Tambah Produk</button>
    </form>

    <?php if($start_date && $end_date): ?>
    <h3>Ringkasan Transaksi (<?= $start_date ?> s/d <?= $end_date ?>)</h3>
    <table class="summary-table">
        <thead>
            <tr>
                <th>Nama Produk</th>
                <th>Pre-Order</th>
                <th>Total Kebutuhan</th>
                <th>Penjualan</th>
            </tr>
        </thead>
        <tbody>
        <?php if(empty($summary_data)): ?>
            <tr><td colspan="4" class="empty-message">Tidak ada data transaksi pada periode ini.</td></tr>
        <?php else: foreach($summary_data as $row): ?>
            <tr>
                <td><?= htmlspecialchars($row['nama']) ?></td>
                <td><?= $row['pre_order'] ?? 0 ?></td>
                <td><?= $row['total_kebutuhan'] ?? 0 ?></td>
                <td><?= $row['penjualan'] ?? 0 ?></td>
            </tr>
        <?php endforeach; endif; ?>
        </tbody>
    </table>
    <?php endif; ?>

    <hr>

    <h3>Daftar Semua Produk</h3>
    <table class="product-table">
        <thead>
            <tr>
                <th>Nama</th>
                <th>Kategori</th>
                <th>Harga</th>
                <th>Stok</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
        <?php if(empty($produk)): ?>
            <tr><td colspan="5" class="empty-message">Tidak ada produk yang terdaftar. Silakan tambahkan produk baru.</td></tr>
        <?php else: foreach($produk as $p): ?>
            <tr>
                <td><?= htmlspecialchars($p['nama']) ?></td>
                <td><?= htmlspecialchars($p['kategori']) ?></td>
                <td><?= number_format($p['harga'],0,',','.') ?></td>
                <td><?= $p['stok'] ?></td>
                <td class="action-buttons">
                    <a href="edit_produk.php?id=<?= $p['id'] ?>" class="edit-button" title="Edit Produk">
                        <span class="material-icons">edit</span>
                    </a>
                    <a href="?hapus=<?= $p['id'] ?>" onclick="return confirm('Apakah Anda yakin ingin menghapus produk ini?')" class="delete-button" title="Hapus Produk">
                        <span class="material-icons">delete</span>
                    </a>
                </td>
            </tr>
        <?php endforeach; endif; ?>
        </tbody>
    </table>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
