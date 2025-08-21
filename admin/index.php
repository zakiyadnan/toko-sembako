<?php
include '../config/db.php';
$total_produk = $pdo->query("SELECT COUNT(*) FROM produk")->fetchColumn();
$total_transaksi = $pdo->query("SELECT COUNT(*) FROM transaksi")->fetchColumn();
$stok_habis = $pdo->query("SELECT COUNT(*) FROM produk WHERE stok=0")->fetchColumn();
?>
<!DOCTYPE html>
<html>
<head>
    <title>Dashboard Admin</title>
</head>
<body>
<h1>Dashboard</h1>
<ul>
    <li>Total Produk: <?= $total_produk ?></li>
    <li>Total Transaksi: <?= $total_transaksi ?></li>
    <li>Produk Stok Habis: <?= $stok_habis ?></li>
</ul>
</body>
</html>
