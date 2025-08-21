<?php 
// Koneksi database
include __DIR__ . '/../config/db.php';

// Header
include __DIR__ . '/../includes/header.php';

// Ambil data produk
$produk = $pdo->query("SELECT * FROM produk")->fetchAll(PDO::FETCH_ASSOC);

// Fungsi menghitung estimasi 3 hari kerja tanpa Minggu
function hitungEstimasi($tanggal_awal, $jumlah_hari) {
    $tanggal = new DateTime($tanggal_awal);
    $hari_dihitung = 0;
    while ($hari_dihitung < $jumlah_hari) {
        $tanggal->modify('+1 day');
        // 0 = Minggu
        if ($tanggal->format('w') != 0) {
            $hari_dihitung++;
        }
    }
    return $tanggal->format('Y-m-d');
}

// Proses transaksi
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $produk_id    = $_POST['produk_id'];
    $qty          = intval($_POST['qty']);
    $tanggal_po   = $_POST['tanggal_beli'] ?? date('Y-m-d');

    // Ambil stok & harga
    $stmt = $pdo->prepare("SELECT stok, harga FROM produk WHERE id = ?");
    $stmt->execute([$produk_id]);
    $p = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($p) {
        $stok   = $p['stok'];
        $harga  = $p['harga'];
        $total  = $qty * $harga;
        $status = "Normal";
        $tanggal_estimasi = $tanggal_po;

        if ($stok >= $qty) { // Perbaikan: Cek apakah stok cukup untuk jumlah pembelian
            // Kurangi stok jika tersedia
            $new_stok = $stok - $qty;
            $update = $pdo->prepare("UPDATE produk SET stok = ? WHERE id = ?");
            $update->execute([$new_stok, $produk_id]);
        } else {
            // Pre-order: estimasi 3 hari kerja dari tanggal pembelian
            $status = "Pre-Order";
            $tanggal_estimasi = hitungEstimasi($tanggal_po, 3);
        }

        // Simpan transaksi
        $insert = $pdo->prepare("
            INSERT INTO transaksi (produk_id, qty, total, status, tanggal, tanggal_estimasi) 
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        $insert->execute([$produk_id, $qty, $total, $status, $tanggal_po, $tanggal_estimasi]);

        echo "<div class='alert alert-success'>Transaksi berhasil disimpan!</div>";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Penjualan</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">
    <style>
        /* --- Global Styles & Animations --- */
        body {
            font-family: 'Poppins', sans-serif;
            background-color: #e9f5ff;
            color: #333;
            margin: 0;
            padding: 0;
            line-height: 1.6;
            animation: fadeIn 1s ease-in-out;
        }

        .container {
            max-width: 1000px;
            margin: 40px auto;
            padding: 30px;
            background-color: #ffffff;
            border-radius: 12px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            transition: transform 0.3s ease;
        }

        .container:hover {
            transform: translateY(-5px);
        }

        /* --- Navigation --- */
        .nav-menu {
            margin-bottom: 30px;
            display: flex;
            gap: 15px;
            justify-content: center;
        }

        .nav-menu a {
            padding: 12px 25px;
            background-color: #3498db;
            color: white;
            text-decoration: none;
            border-radius: 8px;
            font-weight: 600;
            transition: all 0.3s ease;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }

        .nav-menu a:hover {
            background-color: #2980b9;
            transform: translateY(-3px);
            box-shadow: 0 6px 12px rgba(0,0,0,0.2);
        }

        /* --- Headings --- */
        h2, h3 {
            text-align: center;
            color: #2c3e50;
            margin-bottom: 25px;
            animation: slideInFromTop 0.8s ease-out forwards;
            opacity: 0;
        }

        h2 {
            border-bottom: 2px solid #3498db;
            padding-bottom: 10px;
            animation-delay: 0.2s;
        }

        h3 {
            animation-delay: 0.4s;
        }

        /* --- Form --- */
        form {
            display: flex;
            flex-direction: column;
            gap: 20px;
            max-width: 500px;
            margin: 0 auto 40px;
            padding: 25px;
            border: 1px solid #e0e0e0;
            border-radius: 10px;
            background-color: #f9f9f9;
            animation: formSlideIn 1s ease-out forwards;
            opacity: 0;
        }

        form label {
            font-weight: 600;
            color: #555;
            margin-bottom: -10px;
        }
        
        form select, form input[type="number"], form input[type="date"] {
            padding: 12px;
            border: 1px solid #ccc;
            border-radius: 8px;
            font-size: 1rem;
            transition: all 0.3s ease;
        }
        
        form select:focus, form input:focus {
            border-color: #3498db;
            box-shadow: 0 0 8px rgba(52, 152, 219, 0.3);
            outline: none;
        }

        form button {
            padding: 12px;
            background-color: #2ecc71;
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }

        form button:hover {
            background-color: #27ae60;
            transform: translateY(-2px);
            box-shadow: 0 6px 12px rgba(0,0,0,0.2);
        }

        /* --- Alerts --- */
        .alert {
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 8px;
            text-align: center;
            font-weight: 600;
            animation: fadeIn 0.5s ease;
        }

        .alert-success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        /* --- Table --- */
        table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            margin-top: 20px;
            animation: tableFadeIn 1.2s ease-out forwards;
            opacity: 0;
        }

        thead {
            background-color: #34495e;
            color: #ecf0f1;
        }

        th, td {
            padding: 15px;
            text-align: center;
            border-bottom: 1px solid #ecf0f1;
        }

        tbody tr:nth-child(even) {
            background-color: #f8f9fa;
        }

        tbody tr:hover {
            background-color: #e9ecef;
            transform: scale(1.01);
            transition: all 0.3s ease;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }

        /* --- Keyframe Animations --- */
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        @keyframes slideInFromTop {
            from { transform: translateY(-50px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }

        @keyframes formSlideIn {
            from { transform: translateX(-50px); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }

        @keyframes tableFadeIn {
            from { transform: translateY(20px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }
    </style>
</head>
<body>

<div class="container">
    
    <h2>Penjualan</h2>
    <form method="POST">
        <label>Pilih Produk</label>
        <select name="produk_id" required>
            <?php foreach ($produk as $row): ?>
                <option value="<?= $row['id'] ?>">
                    <?= htmlspecialchars($row['nama']) ?> (Stok: <?= $row['stok'] ?>)
                </option>
            <?php endforeach; ?>
        </select>

        <label>Jumlah</label>
        <input type="number" name="qty" min="1" required>

        <label>Tanggal Pembelian</label>
        <input type="date" name="tanggal_beli" value="<?= date('Y-m-d') ?>" required>

        <button type="submit">Proses Penjualan</button>
    </form>

    <h3>Riwayat Penjualan</h3>
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Produk</th>
                <th>Jumlah</th>
                <th>Total</th>
                <th>Status</th>
                <th>Tanggal Pembelian</th>
                <th>Tanggal Estimasi</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $riwayat = $pdo->query("SELECT t.*, p.nama 
                                   FROM transaksi t 
                                   JOIN produk p ON t.produk_id = p.id 
                                   ORDER BY t.id DESC")->fetchAll(PDO::FETCH_ASSOC);
            if (empty($riwayat)): ?>
                <tr>
                    <td colspan="7">Belum ada riwayat transaksi.</td>
                </tr>
            <?php else:
                foreach ($riwayat as $row):
            ?>
                <tr>
                    <td><?= $row['id'] ?></td>
                    <td><?= htmlspecialchars($row['nama']) ?></td>
                    <td><?= $row['qty'] ?></td>
                    <td>Rp<?= number_format($row['total'], 0, ',', '.') ?></td>
                    <td>
                        <?php
                        $status_color = '';
                        if ($row['status'] === 'Normal') {
                            $status_color = 'color: #28a745; font-weight: bold;';
                        } else {
                            $status_color = 'color: #ffc107; font-weight: bold;';
                        }
                        ?>
                        <span style="<?= $status_color ?>"><?= $row['status'] ?></span>
                    </td>
                    <td><?= $row['tanggal'] ?></td>
                    <td><?= $row['tanggal_estimasi'] ?? '-' ?></td>
                </tr>
            <?php endforeach;
            endif; ?>
        </tbody>
    </table>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>