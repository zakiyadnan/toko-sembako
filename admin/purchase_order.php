<?php
session_start();
require_once '../config/db.php';

// Fungsi untuk menghitung estimasi 3 hari tanpa Minggu
function hitungEstimasi($tanggal_awal, $jumlah_hari) {
    $tanggal = new DateTime($tanggal_awal);
    $hari_dihitung = 0;
    while ($hari_dihitung < $jumlah_hari) {
        $tanggal->modify('+1 day');
        if ($tanggal->format('w') != 0) { // 0 = Minggu
            $hari_dihitung++;
        }
    }
    return $tanggal->format('Y-m-d');
}

// Proses simpan PO baru
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['supplier_name'])) {
    $supplier_name = $_POST['supplier_name'];
    $product_name = $_POST['product_name'];
    $quantity = intval($_POST['quantity']);
    $price = floatval($_POST['price']);
    $order_date = !empty($_POST['order_date']) ? $_POST['order_date'] : date('Y-m-d');
    $status = "pending";

    // Hitung tanggal estimasi saat PO dibuat
    $tanggal_estimasi = hitungEstimasi($order_date, 3);

    // Insert the new PO into the purchase_order table
    $insert = $pdo->prepare("
        INSERT INTO purchase_order (supplier_name, product_name, quantity, price, order_date, tanggal_estimasi, status)
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ");
    $insert->execute([$supplier_name, $product_name, $quantity, $price, $order_date, $tanggal_estimasi, $status]);

    $_SESSION['success_message'] = "PO berhasil ditambahkan!";
    header('Location: purchase_order.php');
    exit();
}

// Proses Aksi (Approve atau Reject)
if (isset($_GET['action']) && isset($_GET['id'])) {
    $po_id = intval($_GET['id']);
    $action = $_GET['action'];
    $new_status = '';

    if ($action === 'approve') {
        $new_status = 'approved';
    } elseif ($action === 'reject') {
        $new_status = 'rejected';
    }

    if ($new_status) {
        $update = $pdo->prepare("UPDATE purchase_order SET status = ? WHERE id = ?");
        $update->execute([$new_status, $po_id]);
        $_SESSION['success_message'] = "Status PO ID {$po_id} berhasil diubah menjadi '{$new_status}'.";
    }

    header('Location: purchase_order.php');
    exit();
}

// Check for a success message from the session
$success_message = '';
if (isset($_SESSION['success_message'])) {
    $success_message = $_SESSION['success_message'];
    unset($_SESSION['success_message']);
}

// Ambil semua nama produk untuk form
$produk_list = $pdo->query("SELECT nama FROM produk ORDER BY nama ASC")->fetchAll(PDO::FETCH_ASSOC);

// Fetch all PO data for display
$stmt = $pdo->query("
    SELECT id, supplier_name, product_name, quantity, price, order_date, tanggal_estimasi, status
    FROM purchase_order
    ORDER BY order_date DESC
");
$po_list = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Header
include '../includes/header.php';
?>

<style>
    .container { max-width: 1200px; margin: 20px auto; padding: 20px; background: #fff; border-radius: 8px; box-shadow: 0 4px 8px rgba(0,0,0,0.1); }
    h2 { text-align: center; color: #e67e22; border-bottom: 2px solid #e67e22; padding-bottom: 10px; margin-bottom: 20px; }
    .alert-success { background: #d4edda; padding: 10px; margin-bottom: 10px; border: 1px solid #c3e6cb; color: #155724; border-radius: 4px; text-align: center; }
    form { margin-bottom: 20px; background: #f8f9fa; padding: 15px; border-radius: 6px; border: 1px solid #ddd; }
    form label { display: block; margin-top: 8px; }
    form input, form select { width: 100%; padding: 6px; margin-top: 3px; }
    form button[type="submit"] {
        margin-top: 10px; padding: 8px 15px; background: #e67e22;
        color: white; border: none; border-radius: 4px; cursor: pointer;
    }
    form button[type="submit"]:hover { background: #d66c1f; }
    table { width: 100%; border-collapse: collapse; }
    thead { background: #e67e22; color: white; }
    th, td { padding: 10px; border: 1px solid #ddd; text-align: center; }
    tbody tr:nth-child(even) { background: #f9f9f9; }
    .action-buttons a {
        padding: 5px 10px; border-radius: 4px; text-decoration: none; color: white; margin: 0 2px;
    }
    .approve-btn { background-color: #28a745; }
    .approve-btn:hover { background-color: #218838; }
    .reject-btn { background-color: #dc3545; }
    .reject-btn:hover { background-color: #c82333; }
</style>

<div class="container">
    <h2>Purchase Order (PO)</h2>

    <?php if ($success_message): ?>
        <div class="alert-success"><?= htmlspecialchars($success_message) ?></div>
    <?php endif; ?>

    <form method="POST">
        <label>Nama Supplier</label>
        <input type="text" name="supplier_name" required>
        
        <label>Nama Produk</label>
        <select name="product_name" required>
            <option value="">-- Pilih Produk --</option>
            <?php foreach ($produk_list as $produk): ?>
                <option value="<?= htmlspecialchars($produk['nama']) ?>"><?= htmlspecialchars($produk['nama']) ?></option>
            <?php endforeach; ?>
        </select>

        <label>Jumlah</label>
        <input type="number" name="quantity" min="1" required>

        <label>Harga Satuan</label>
        <input type="number" step="0.01" name="price" min="0" required>

        <label>Tanggal Order</label>
        <input type="date" name="order_date">

        <button type="submit">Tambah PO</button>
    </form>

    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Nama Supplier</th>
                <th>Nama Produk</th>
                <th>Jumlah</th>
                <th>Harga</th>
                <th>Tanggal Order</th>
                <th>Tanggal Estimasi</th>
                <th>Status</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($po_list)): ?>
                <tr>
                    <td colspan="9">Tidak ada data PO</td>
                </tr>
            <?php else: ?>
                <?php foreach ($po_list as $row): ?>
                    <tr>
                        <td><?= $row['id'] ?></td>
                        <td><?= htmlspecialchars($row['supplier_name']) ?></td>
                        <td><?= htmlspecialchars($row['product_name']) ?></td>
                        <td><?= $row['quantity'] ?></td>
                        <td><?= number_format($row['price'], 2, ',', '.') ?></td>
                        <td><?= $row['order_date'] ?></td>
                        <td><?= $row['tanggal_estimasi'] ?: '-' ?></td>
                        <td><?= htmlspecialchars($row['status']) ?></td>
                        <td class="action-buttons">
                            <?php if ($row['status'] === 'pending'): ?>
                                <a href="?action=approve&id=<?= $row['id'] ?>" class="approve-btn">Approve</a>
                                <a href="?action=reject&id=<?= $row['id'] ?>" class="reject-btn">Reject</a>
                            <?php else: ?>
                                -
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php include '../includes/footer.php'; ?>