<?php
$currentPage = basename($_SERVER['PHP_SELF'] ?? 'index.php');
$pageTitle = $pageTitle ?? 'ShopHub - ระบบร้านค้าและจัดการข้อมูล CRUD';
?>
<!DOCTYPE html>
<html lang="th">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= h($pageTitle) ?></title>
  <link rel="stylesheet" href="assets/style.css">
</head>
<body>
  <nav class="navbar">
    <div class="container navbar-inner">
      <a href="index.php" class="brand">Shop<span>Hub</span> CRUD</a>
      <div class="nav-links">
        <a href="index.php" class="<?= $currentPage === 'index.php' || $currentPage === 'product.php' ? 'active' : '' ?>">หน้าร้าน (3.1)</a>
        <a href="order.php" class="<?= $currentPage === 'order.php' ? 'active' : '' ?>">ฟอร์มสั่งซื้อ (4.1)</a>
        <a href="admin.php" class="<?= $currentPage === 'admin.php' ? 'active' : '' ?>">ผู้ดูแลระบบ CRUD (5.1)</a>
      </div>
    </div>
  </nav>
  <main class="container">
