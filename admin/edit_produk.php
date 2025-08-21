<?php
include '../config/db.php';

// Inisialisasi variabel untuk menyimpan data produk
$produk = null;

// Tangani proses update (jika formulir disubmit)
if (isset($_POST['update'])) {
    // Ambil data dari formulir
    $id = $_POST['id'];
    $nama = $_POST['nama'];
    $kategori = $_POST['kategori'];
    $harga = $_POST['harga'];
    $stok = $_POST['stok'];

    // Validasi sederhana
    if (!empty($nama) && !empty($kategori) && is_numeric($harga) && is_numeric($stok)) {
        // Lakukan update ke database
        $stmt = $pdo->prepare("UPDATE produk SET nama=?, kategori=?, harga=?, stok=? WHERE id=?");
        $stmt->execute([$nama, $kategori, $harga, $stok, $id]);
        
        // Redirect kembali ke halaman inventory setelah berhasil
        header('Location: inventory.php');
        exit();
    } else {
        echo "<script>alert('Mohon isi semua data dengan benar.');</script>";
    }
}

// Tangani permintaan edit (jika ada id di URL)
if (isset($_GET['id'])) {
    $id_edit = intval($_GET['id']);
    
    // Ambil data produk dari database berdasarkan ID
    $stmt = $pdo->prepare("SELECT * FROM produk WHERE id = ?");
    $stmt->execute([$id_edit]);
    $produk = $stmt->fetch(PDO::FETCH_ASSOC);

    // Jika produk tidak ditemukan, kembali ke halaman inventory
    if (!$produk) {
        header('Location: inventory.php');
        exit();
    }
} else {
    // Jika tidak ada ID di URL, kembali ke halaman inventory
    header('Location: inventory.php');
    exit();
}

include __DIR__ . '/../includes/header.php';
?>

<style>
    /* Styling khusus untuk halaman edit */
    .container {
        max-width: 600px;
        margin: 50px auto;
        padding: 30px;
        background-color: #ffffff;
        border-radius: 12px;
        box-shadow: 0 10px 30px rgba(0,0,0,0.15);
        animation: fadeIn 1s ease-in-out;
    }
    h1 {
        text-align: center;
        color: #34495e;
        border-bottom: 2px solid #3498db;
        padding-bottom: 10px;
        margin-bottom: 25px;
    }
    form {
        display: flex;
        flex-direction: column;
        gap: 15px;
    }
    form input {
        padding: 12px;
        border: 1px solid #ddd;
        border-radius: 8px;
        font-size: 1rem;
    }
    form input:focus {
        border-color: #3498db;
        box-shadow: 0 0 8px rgba(52, 152, 219, 0.3);
        outline: none;
    }
    form button {
        padding: 12px;
        border: none;
        border-radius: 8px;
        background-color: #27ae60;
        color: white;
        font-size: 1rem;
        cursor: pointer;
        transition: all 0.3s ease;
    }
    form button:hover {
        background-color: #229954;
        transform: scale(1.02);
    }
</style>

<div class="container">
    <h1>Edit Produk: <?= htmlspecialchars($produk['nama']) ?></h1>
    
    <form method="post">
        <input type="hidden" name="id" value="<?= $produk['id'] ?>">
        
        <input type="text" name="nama" value="<?= htmlspecialchars($produk['nama']) ?>" required>
        <input type="text" name="kategori" value="<?= htmlspecialchars($produk['kategori']) ?>" required>
        <input type="number" step="0.01" name="harga" value="<?= $produk['harga'] ?>" required>
        <input type="number" name="stok" value="<?= $produk['stok'] ?>" required>
        <button type="submit" name="update">Simpan Perubahan</button>
    </form>
</div>

<?php
include __DIR__ . '/../includes/footer.php';
?>