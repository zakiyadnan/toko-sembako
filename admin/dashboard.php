<?php
session_start(); // Pastikan session dimulai jika Anda ingin menggunakan pesan sukses atau data session lainnya
require_once '../config/db.php';

// Ambil parameter filter tanggal
$start_date = $_GET['start_date'] ?? '';
$end_date = $_GET['end_date'] ?? '';

// Ambil ringkasan umum (tetap ditampilkan di kartu atas)
$total_produk = $pdo->query("SELECT COUNT(*) FROM produk")->fetchColumn();
$total_transaksi = $pdo->query("SELECT COUNT(*) FROM transaksi")->fetchColumn();
$total_penjualan_value = $pdo->query("SELECT COALESCE(SUM(total),0) FROM transaksi")->fetchColumn();
$stok_menipis = $pdo->query("SELECT COUNT(*) FROM produk WHERE stok <= 5")->fetchColumn();

// Query data detail per produk berdasarkan filter tanggal
if ($start_date && $end_date) {
    $stmt = $pdo->prepare("
        SELECT 
            p.id,
            p.nama,
            p.stok,
            COALESCE(SUM(CASE WHEN t.status LIKE 'Pre-Order%' THEN t.qty ELSE 0 END), 0) AS total_po,
            COALESCE(SUM(CASE WHEN t.status = 'Normal' THEN t.qty ELSE 0 END), 0) AS total_penjualan_periode
        FROM produk p
        LEFT JOIN transaksi t ON p.id = t.produk_id
        AND DATE(t.tanggal) BETWEEN ? AND ?
        GROUP BY p.id, p.nama, p.stok
        ORDER BY p.nama ASC
    ");
    $stmt->execute([$start_date, $end_date]);
} else {
    $stmt = $pdo->query("
        SELECT 
            p.id,
            p.nama,
            p.stok,
            COALESCE(SUM(CASE WHEN t.status LIKE 'Pre-Order%' THEN t.qty ELSE 0 END), 0) AS total_po,
            COALESCE(SUM(CASE WHEN t.status = 'Normal' THEN t.qty ELSE 0 END), 0) AS total_penjualan_periode
        FROM produk p
        LEFT JOIN transaksi t ON p.id = t.produk_id
        GROUP BY p.id, p.nama, p.stok
        ORDER BY p.nama ASC
    ");
}
$produk_detail = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Tambahkan perhitungan stok awal dan stok akhir ke dalam array
foreach ($produk_detail as &$row) {
    $total_keluar_periode = $row['total_po'] + $row['total_penjualan_periode'];
    $row['stok_akhir'] = $row['stok']; // Stok saat ini dari database
    
    // Perhitungan stok awal berdasarkan logika yang Anda berikan
    // Ini berarti "stok awal" di sini adalah stok akhir + produk yang keluar selama periode ini
    $row['stok_awal'] = $row['stok_akhir'] + $total_keluar_periode; 
}
unset($row); // Hapus referensi terakhir setelah loop

// Header
include '../includes/header.php';
?>

<style>
    /* Import Font Awesome untuk ikon */
    @import url('https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css');

    /* Global styles */
    body {
        font-family: 'Poppins', sans-serif;
        background-color: #f0f2f5;
        color: #333;
        margin: 0;
        padding: 0;
        line-height: 1.6;
        animation: pageFadeIn 1s ease-in-out;
    }

    /* Container */
    .container {
        max-width: 1200px;
        margin: 30px auto;
        padding: 30px;
        background-color: #ffffff;
        border-radius: 12px;
        box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        transform: translateY(0);
        transition: transform 0.5s ease-out;
    }
    .container:hover {
        transform: translateY(-5px);
    }

    /* Headings */
    h2 {
        text-align: center;
        color: #0056b3;
        font-weight: 600;
        border-bottom: 3px solid #007bff;
        padding-bottom: 12px;
        margin-bottom: 30px;
        letter-spacing: 1px;
        animation: slideInFromTop 0.8s ease-out forwards;
        opacity: 0;
    }
    
    /* Summary Cards */
    .summary-cards {
        display: flex;
        justify-content: space-around;
        flex-wrap: wrap;
        gap: 20px;
        margin-bottom: 40px;
        animation: cardsFadeIn 1.2s ease-out forwards;
        opacity: 0;
        animation-delay: 0.5s;
    }
    .card {
        background-color: #f8f9fa;
        border-radius: 10px;
        padding: 25px;
        flex: 1;
        min-width: 220px;
        max-width: 28%; /* Menyesuaikan lebar card */
        box-shadow: 0 4px 15px rgba(0,0,0,0.08);
        text-align: center;
        transition: all 0.3s ease;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
    }
    .card:hover {
        transform: translateY(-5px);
        box-shadow: 0 8px 20px rgba(0,0,0,0.15);
    }
    .card .icon {
        font-size: 2.5rem;
        margin-bottom: 15px;
        color: #007bff;
        transition: color 0.3s ease;
    }
    .card:hover .icon {
        color: #0056b3;
    }
    .card h4 {
        margin: 0 0 8px 0;
        color: #495057;
        font-size: 1.1rem;
    }
    .card p {
        font-size: 1.8rem;
        font-weight: 700;
        color: #2c3e50;
    }

    /* Specific card colors for visual appeal */
    .card.total-produk .icon { color: #28a745; }
    .card.total-produk:hover .icon { color: #218838; }
    .card.total-transaksi .icon { color: #ffc107; }
    .card.total-transaksi:hover .icon { color: #e0a800; }
    .card.total-penjualan .icon { color: #17a2b8; }
    .card.total-penjualan:hover .icon { color: #138496; }
    .card.stok-menipis .icon { color: #dc3545; }
    .card.stok-menipis:hover .icon { color: #c82333; }

    /* Filter Form */
    form.filter-form {
        display: flex;
        justify-content: center;
        align-items: center;
        margin-bottom: 30px;
        gap: 15px;
        animation: formSlideIn 0.8s ease-out forwards;
        opacity: 0;
        animation-delay: 1s;
    }
    form.filter-form label { font-weight: 600; color: #495057; }
    form.filter-form input[type="date"] {
        padding: 8px 12px; border: 1px solid #ced4da; border-radius: 6px;
        font-size: 1rem; transition: all 0.3s ease;
    }
    form.filter-form input[type="date"]:focus {
        border-color: #007bff; box-shadow: 0 0 5px rgba(0, 123, 255, 0.25); outline: none;
    }
    form.filter-form button {
        padding: 10px 25px; background: #007bff; color: white; border: none;
        border-radius: 6px; font-size: 1rem; font-weight: 600; cursor: pointer;
        transition: all 0.3s ease;
    }
    form.filter-form button:hover { background: #0056b3; transform: scale(1.05); }
    
    /* Table styles */
    table {
        width: 100%; border-collapse: separate; border-spacing: 0; border-radius: 12px;
        overflow: hidden; box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        animation: tableFadeIn 1.2s ease-out forwards;
        opacity: 0;
        animation-delay: 1.5s;
    }
    thead { background-color: #007bff; color: #ffffff; }
    th, td { padding: 15px 20px; text-align: center; border-bottom: 1px solid #dee2e6; }
    tbody tr { transition: all 0.3s ease; }
    tbody tr:nth-child(even) { background-color: #f8f9fa; }
    tbody tr:hover { background-color: #e2e6ea; transform: scale(1.02); box-shadow: 0 2px 10px rgba(0,0,0,0.1); }

    /* Specific table column styling (optional, based on previous request) */
    th:nth-child(2), td:nth-child(2) { background-color: #d4edda; color: #155724; }
    th:nth-child(3), td:nth-child(3) { background-color: #f8d7da; color: #721c24; }

    /* CSS Animations */
    @keyframes pageFadeIn { from { opacity: 0; } to { opacity: 1; } }
    @keyframes slideInFromTop { from { opacity: 0; transform: translateY(-50px); } to { opacity: 1; transform: translateY(0); } }
    @keyframes cardsFadeIn { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }
    @keyframes formSlideIn { from { opacity: 0; transform: translateY(-20px); } to { opacity: 1; transform: translateY(0); } }
    @keyframes tableFadeIn { from { opacity: 0; transform: translateY(30px); } to { opacity: 1; transform: translateY(0); } }
</style>

<div class="container">
    <h2>Dashboard Toko Sembako</h2>

    <div class="summary-cards">
        <div class="card total-produk">
            <div class="icon"><i class="fas fa-box"></i></div>
            <h4>Total Produk</h4>
            <p><?= $total_produk ?></p>
        </div>
        <div class="card total-transaksi">
            <div class="icon"><i class="fas fa-exchange-alt"></i></div>
            <h4>Total Transaksi</h4>
            <p><?= $total_transaksi ?></p>
        </div>
        <div class="card total-penjualan">
            <div class="icon"><i class="fas fa-money-bill-wave"></i></div>
            <h4>Total Penjualan (Rp)</h4>
            <p>Rp<?= number_format($total_penjualan_value, 0, ',', '.') ?></p>
        </div>
        <div class="card stok-menipis">
            <div class="icon"><i class="fas fa-exclamation-triangle"></i></div>
            <h4>Stok Menipis (<= 5)</h4>
            <p><?= $stok_menipis ?></p>
        </div>
    </div>

    <hr> <!-- Garis pemisah -->

    <h2 style="animation-delay: 1.2s;">Detail Stok & Transaksi per Produk</h2>

    <form method="get" class="filter-form">
        <label>Dari:</label>
        <input type="date" name="start_date" value="<?= htmlspecialchars($start_date) ?>" required>
        <label>Sampai:</label>
        <input type="date" name="end_date" value="<?= htmlspecialchars($end_date) ?>" required>
        <button type="submit">Filter</button>
    </form>

    <table>
        <thead>
            <tr>
                <th>Nama Barang</th>
                <th>Stok Awal</th>
                <th>Stok Akhir</th>
                <th>Produk Pre-Order</th>
                <th>Penjualan Normal</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($produk_detail)): ?>
                <tr>
                    <td colspan="5">Tidak ada data produk yang ditemukan.</td>
                </tr>
            <?php else: ?>
                <?php foreach ($produk_detail as $row): ?>
                    <tr>
                        <td><?= htmlspecialchars($row['nama']) ?></td>
                        <td><?= $row['stok_awal'] ?></td>
                        <td><?= $row['stok_akhir'] ?></td>
                        <td><?= $row['total_po'] ?></td>
                        <td><?= $row['total_penjualan_periode'] ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php include '../includes/footer.php'; ?>