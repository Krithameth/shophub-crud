<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/data.php';

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$product = $id > 0 ? getProductById($id) : null;

$pageTitle = $product ? ($product['name'] . ' - ShopHub') : 'ไม่พบสินค้า - ShopHub';
require __DIR__ . '/includes/header.php';
?>

<div style="margin-bottom: 16px;">
  <a href="index.php" class="btn btn-secondary btn-sm">&larr; กลับหน้ารายการสินค้า</a>
</div>

<?php if (!$product): ?>
  <div class="card" style="text-align: center; padding: 40px 20px;">
    <h2>ไม่พบข้อมูลสินค้า</h2>
    <p style="color: var(--text-muted);">สินค้าที่ระบุอาจถูกลบหรือไม่มีอยู่ในระบบ</p>
    <a href="index.php" class="btn btn-primary">กลับไปหน้าแรก</a>
  </div>
<?php else: ?>
  <?php
    $img = trim((string) ($product['image_url'] ?? ''));
    if ($img === '') {
        $img = 'https://placehold.co/600x400/e2e8f0/475569?text=No+Image';
    }
  ?>
  <div class="card detail-layout">
    <div>
      <img src="<?= h($img) ?>" alt="<?= h($product['name']) ?>" style="width: 100%; border-radius: 10px; object-fit: cover;">
    </div>
    <div>
      <div class="product-meta" style="margin-bottom: 12px;">
        <span class="badge badge-info"><?= h($product['category_name']) ?></span>
        <span class="badge <?= $product['status'] === 'active' ? 'badge-success' : 'badge-danger' ?>">
          <?= $product['status'] === 'active' ? 'พร้อมจำหน่าย' : 'ปิดการขาย' ?>
        </span>
      </div>
      <h1 style="margin: 0 0 8px;"><?= h($product['name']) ?></h1>
      <p style="color: var(--text-muted); margin: 0 0 16px;">รหัสสินค้า (SKU): <strong><?= h($product['sku']) ?></strong></p>

      <div class="price" style="font-size: 1.75rem; margin-bottom: 16px;">
        ฿<?= number_format((float) $product['price'], 2) ?>
      </div>

      <p style="margin-bottom: 20px;"><?= nl2br(h($product['description'] ?: 'ไม่มีรายละเอียดเพิ่มเติม')) ?></p>

      <p style="margin-bottom: 24px;">
        <strong>จำนวนคงเหลือ:</strong>
        <span class="badge <?= (int) $product['stock'] > 5 ? 'badge-success' : 'badge-warning' ?>">
          <?= (int) $product['stock'] ?> ชิ้น
        </span>
      </p>

      <?php if ($product['status'] === 'active' && (int) $product['stock'] > 0): ?>
        <a href="order.php?product_id=<?= (int) $product['id'] ?>" class="btn btn-primary">สั่งซื้อสินค้านี้</a>
      <?php else: ?>
        <span class="badge badge-danger">สินค้าหมดหรือไม่พร้อมจำหน่าย</span>
      <?php endif; ?>
    </div>
  </div>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
