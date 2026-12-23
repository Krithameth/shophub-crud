<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/data.php';

$pageTitle = 'หน้าร้านสินค้า (ใบงาน 3.1) - ShopHub';

$search = trim((string) ($_GET['q'] ?? ''));
$categoryId = isset($_GET['category']) && $_GET['category'] !== '' ? (int) $_GET['category'] : null;

$categories = getAllCategories();
$products = getProducts($search, $categoryId, 'active');

require __DIR__ . '/includes/header.php';
?>

<div class="page-header">
  <div>
    <h1>รายการสินค้าทั้งหมด</h1>
    <p>หน้าแสดงผลจากใบงานที่ 3.1 — ดึงข้อมูลจากฐานข้อมูล <code>shophub_db</code> ด้วย Prepared Statement</p>
  </div>
  <a href="order.php" class="btn btn-primary">+ สั่งซื้อสินค้า</a>
</div>

<form method="GET" action="index.php" class="card filter-bar">
  <div style="flex: 2; min-width: 220px;">
    <input type="text" name="q" value="<?= h($search) ?>" placeholder="ค้นหาชื่อสินค้า, SKU หรือรายละเอียด...">
  </div>
  <div style="flex: 1; min-width: 180px;">
    <select name="category">
      <option value="">-- ทุกหมวดหมู่ --</option>
      <?php foreach ($categories as $cat): ?>
        <option value="<?= (int) $cat['id'] ?>" <?= $categoryId === (int) $cat['id'] ? 'selected' : '' ?>>
          <?= h($cat['name']) ?>
        </option>
      <?php endforeach; ?>
    </select>
  </div>
  <button type="submit" class="btn btn-primary">ค้นหา / กรอง</button>
  <?php if ($search !== '' || $categoryId !== null): ?>
    <a href="index.php" class="btn btn-secondary">ล้างตัวกรอง</a>
  <?php endif; ?>
</form>

<?php if (empty($products)): ?>
  <div class="card" style="text-align: center; padding: 40px 20px;">
    <h3>ไม่พบสินค้าที่ตรงกับเงื่อนไข</h3>
    <p style="color: var(--text-muted);">ลองเปลี่ยนคำค้นหาหรือเลือกหมวดหมู่ใหม่อีกครั้ง</p>
  </div>
<?php else: ?>
  <div class="grid-products">
    <?php foreach ($products as $product): ?>
      <?php
        $img = trim((string) ($product['image_url'] ?? ''));
        if ($img === '') {
            $img = 'https://placehold.co/600x400/e2e8f0/475569?text=No+Image';
        }
      ?>
      <article class="product-card">
        <img src="<?= h($img) ?>" alt="<?= h($product['name']) ?>">
        <div class="product-body">
          <div class="product-meta">
            <span class="badge badge-info"><?= h($product['category_name']) ?></span>
            <span style="color: var(--text-muted);">SKU: <?= h($product['sku']) ?></span>
          </div>
          <h2 class="product-title"><?= h($product['name']) ?></h2>
          <p class="product-desc"><?= h($product['description'] ?: 'ไม่มีรายละเอียดเพิ่มเติม') ?></p>
          <div class="product-footer">
            <div>
              <div class="price">฿<?= number_format((float) $product['price'], 2) ?></div>
              <small style="color: var(--text-muted);">คงเหลือ <?= (int) $product['stock'] ?> ชิ้น</small>
            </div>
            <div style="display: flex; gap: 6px;">
              <a href="product.php?id=<?= (int) $product['id'] ?>" class="btn btn-secondary btn-sm">รายละเอียด</a>
              <a href="order.php?product_id=<?= (int) $product['id'] ?>" class="btn btn-primary btn-sm">สั่งซื้อ</a>
            </div>
          </div>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
