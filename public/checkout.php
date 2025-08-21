<?php
include '../config/db.php';

$id = $_POST['produk_id'];
$qty = $_POST['qty'];

// Cek stok
$stmt = $pdo->prepare("SELECT * FROM produk WHERE id=?");
$stmt->execute([$id]);
$produk = $stmt->fetch();

if ($produk['stok'] > 0) {
    // Kurangi stok
    $new_stok = $produk['stok'] - $qty;
    if ($new_stok < 0) $new_stok = 0;
    $pdo->prepare("UPDATE produk SET stok=? WHERE id=?")->execute([$new_stok, $id]);
    $status = "proses";
    $keterangan = "Pesanan akan segera diproses";
} else {
    // Preorder (stok habis)
    $status = "preorder";
    $keterangan = "Barang akan sampai 3 hari kemudian";
}

// Simpan transaksi
$total_harga = $produk['harga'] * $qty;
$pdo->prepare("INSERT INTO transaksi (produk_id,qty,total_harga,status,tanggal,keterangan) VALUES (?,?,?,?,?,?)")
    ->execute([$id, $qty, $total_harga, $status, date('Y-m-d'), $keterangan]);

echo "Pesanan berhasil! Status: $status";
