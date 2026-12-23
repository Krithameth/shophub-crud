<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/data.php';

$pageTitle = 'ผู้ดูแลระบบ CRUD (ใบงาน 5.1) - ShopHub';

$errors = [];
$successMessage = '';

// จัดการ Flash message ผ่าน query string หลัง Redirect (PRG pattern)
if (isset($_GET['msg'])) {
    $msgMap = [
        'created' => 'เพิ่มสินค้าใหม่เรียบร้อยแล้ว',
        'updated' => 'อัปเดตข้อมูลสินค้าเรียบร้อยแล้ว',
        'deleted' => 'ลบข้อมูลสินค้าเรียบร้อยแล้ว',
    ];
    if (isset($msgMap[$_GET['msg']])) {
        $successMessage = $msgMap[$_GET['msg']];
    }
}

// จัดการ POST: Create / Update / Delete
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'delete') {
        $deleteId = (int) ($_POST['id'] ?? 0);
        if ($deleteId > 0) {
            try {
                if (deleteProduct($deleteId)) {
                    header('Location: admin.php?msg=deleted');
                    exit;
                }
                $errors[] = 'ไม่พบสินค้าที่ต้องการลบ';
            } catch (PDOException $e) {
                // กรณีติด Foreign Key (สินค้ามีประวัติคำสั่งซื้ออยู่ใน orders)
                if ((string) $e->getCode() === '23000') {
                    $errors[] = 'ไม่สามารถลบสินค้านี้ได้ เนื่องจากมีคำสั่งซื้อผูกอยู่ (แนะนำให้แก้ไขสถานะเป็น "ปิดการขาย" แทน)';
                } else {
                    $errors[] = 'เกิดข้อผิดพลาดในการลบข้อมูล: ' . $e->getMessage();
                }
            }
        }
    } elseif ($action === 'create' || $action === 'update') {
        $editId      = (int) ($_POST['id'] ?? 0);
        $categoryId  = (int) ($_POST['category_id'] ?? 0);
        $sku         = trim((string) ($_POST['sku'] ?? ''));
        $name        = trim((string) ($_POST['name'] ?? ''));
        $description = trim((string) ($_POST['description'] ?? ''));
        $price       = (float) ($_POST['price'] ?? 0);
        $stock       = (int) ($_POST['stock'] ?? 0);
        $imageUrl    = trim((string) ($_POST['image_url'] ?? ''));
        $status      = (string) ($_POST['status'] ?? 'active');

        if ($categoryId <= 0) {
            $errors[] = 'กรุณาเลือกหมวดหมู่สินค้า';
        }
        if ($sku === '') {
            $errors[] = 'กรุณากรอกรหัสสินค้า (SKU)';
        }
        if ($name === '') {
            $errors[] = 'กรุณากรอกชื่อสินค้า';
        }
        if ($price < 0) {
            $errors[] = 'ราคาสินค้าต้องไม่ติดลบ';
        }
        if ($stock < 0) {
            $errors[] = 'จำนวนสต็อกต้องไม่ติดลบ';
        }

        if (empty($errors)) {
            $payload = [
                'category_id' => $categoryId,
                'sku'         => $sku,
                'name'        => $name,
                'description' => $description,
                'price'       => $price,
                'stock'       => $stock,
                'image_url'   => $imageUrl,
                'status'      => $status,
            ];

            try {
                if ($action === 'create') {
                    createProduct($payload);
                    header('Location: admin.php?msg=created');
                    exit;
                } else {
                    updateProduct($editId, $payload);
                    header('Location: admin.php?msg=updated');
                    exit;
                }
            } catch (PDOException $e) {
                if ((string) $e->getCode() === '23000') {
                    $errors[] = 'รหัสสินค้า (SKU) นี้มีอยู่ในระบบแล้ว กรุณาใช้รหัสอื่น';
                } else {
                    $errors[] = 'เกิดข้อผิดพลาดในการบันทึกข้อมูล: ' . $e->getMessage();
                }
            }
        }
    }
}

// โหมดแก้ไข (โหลดข้อมูลเดิมเข้าฟอร์ม)
$editingProduct = null;
if (isset($_GET['edit'])) {
    $editId = (int) $_GET['edit'];
    if ($editId > 0) {
        $editingProduct = getProductById($editId);
    }
}

// ค้นหา / กรองข้อมูล
$search     = trim((string) ($_GET['q'] ?? ''));
$filterCat  = isset($_GET['category']) && $_GET['category'] !== '' ? (int) $_GET['category'] : null;
$filterStat = isset($_GET['status']) && $_GET['status'] !== '' ? (string) $_GET['status'] : null;

$categories = getAllCategories();
$products   = getProducts($search, $filterCat, $filterStat);
$stats      = getProductStats();

require __DIR__ . '/includes/header.php';
?>

<div class="page-header">
  <div>
    <h1>จัดการข้อมูลสินค้า (Admin CRUD)</h1>
    <p>ใบงานที่ 5.1 — แสดง ค้นหา/กรอง เพิ่ม แก้ไข และลบข้อมูลหลักด้วย Prepared Statements</p>
  </div>
  <a href="index.php" class="btn btn-secondary">ดูหน้าเว็บไซต์จริง</a>
</div>

<div class="stats-grid">
  <div class="stat-card">
    <div class="stat-label">สินค้าทั้งหมด</div>
    <div class="stat-value"><?= $stats['total_products'] ?></div>
  </div>
  <div class="stat-card">
    <div class="stat-label">พร้อมจำหน่าย</div>
    <div class="stat-value" style="color: var(--success);"><?= $stats['active_products'] ?></div>
  </div>
  <div class="stat-card">
    <div class="stat-label">สินค้าใกล้หมด (&le; 5)</div>
    <div class="stat-value" style="color: var(--warning);"><?= $stats['low_stock_products'] ?></div>
  </div>
  <div class="stat-card">
    <div class="stat-label">สต็อกรวม (ชิ้น)</div>
    <div class="stat-value" style="color: var(--primary);"><?= number_format($stats['total_stock']) ?></div>
  </div>
</div>

<?php if ($successMessage !== ''): ?>
  <div class="alert alert-success"><?= h($successMessage) ?></div>
<?php endif; ?>

<?php if (!empty($errors)): ?>
  <div class="alert alert-danger">
    <strong>ไม่สามารถดำเนินการได้:</strong>
    <ul style="margin: 6px 0 0 18px;">
      <?php foreach ($errors as $err): ?>
        <li><?= h($err) ?></li>
      <?php endforeach; ?>
    </ul>
  </div>
<?php endif; ?>

<!-- ฟอร์ม เพิ่ม / แก้ไข ข้อมูลสินค้า -->
<div class="card" style="margin-bottom: 24px;">
  <h2 style="margin-top: 0;">
    <?= $editingProduct ? 'แก้ไขข้อมูลสินค้า #' . (int) $editingProduct['id'] : '+ เพิ่มสินค้าใหม่' ?>
  </h2>
  <form method="POST" action="admin.php" class="form-grid">
    <input type="hidden" name="action" value="<?= $editingProduct ? 'update' : 'create' ?>">
    <?php if ($editingProduct): ?>
      <input type="hidden" name="id" value="<?= (int) $editingProduct['id'] ?>">
    <?php endif; ?>

    <div class="form-group">
      <label for="sku">รหัสสินค้า (SKU) *</label>
      <input type="text" id="sku" name="sku" value="<?= h($editingProduct['sku'] ?? ($_POST['sku'] ?? '')) ?>" placeholder="เช่น IT-003" required>
    </div>

    <div class="form-group">
      <label for="name">ชื่อสินค้า *</label>
      <input type="text" id="name" name="name" value="<?= h($editingProduct['name'] ?? ($_POST['name'] ?? '')) ?>" placeholder="เช่น หูฟังไร้สาย ANC" required>
    </div>

    <div class="form-group">
      <label for="category_id">หมวดหมู่ *</label>
      <?php $selectedCat = (int) ($editingProduct['category_id'] ?? ($_POST['category_id'] ?? 0)); ?>
      <select id="category_id" name="category_id" required>
        <option value="">-- เลือกหมวดหมู่ --</option>
        <?php foreach ($categories as $cat): ?>
          <option value="<?= (int) $cat['id'] ?>" <?= $selectedCat === (int) $cat['id'] ? 'selected' : '' ?>>
            <?= h($cat['name']) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>

    <div class="form-group">
      <label for="price">ราคา (บาท) *</label>
      <input type="number" id="price" name="price" step="0.01" min="0" value="<?= h((string) ($editingProduct['price'] ?? ($_POST['price'] ?? '0.00'))) ?>" required>
    </div>

    <div class="form-group">
      <label for="stock">จำนวนสต็อก *</label>
      <input type="number" id="stock" name="stock" min="0" value="<?= h((string) ($editingProduct['stock'] ?? ($_POST['stock'] ?? '0'))) ?>" required>
    </div>

    <div class="form-group">
      <label for="status">สถานะ *</label>
      <?php $selectedStatus = (string) ($editingProduct['status'] ?? ($_POST['status'] ?? 'active')); ?>
      <select id="status" name="status" required>
        <option value="active" <?= $selectedStatus === 'active' ? 'selected' : '' ?>>พร้อมจำหน่าย (active)</option>
        <option value="inactive" <?= $selectedStatus === 'inactive' ? 'selected' : '' ?>>ปิดการขาย (inactive)</option>
      </select>
    </div>

    <div class="form-group full">
      <label for="image_url">ลิงก์รูปภาพ (Image URL)</label>
      <input type="url" id="image_url" name="image_url" value="<?= h($editingProduct['image_url'] ?? ($_POST['image_url'] ?? '')) ?>" placeholder="https://placehold.co/600x400">
    </div>

    <div class="form-group full">
      <label for="description">รายละเอียดสินค้า</label>
      <textarea id="description" name="description" rows="2" placeholder="ระบุรายละเอียดสินค้า..."><?= h($editingProduct['description'] ?? ($_POST['description'] ?? '')) ?></textarea>
    </div>

    <div class="form-group full" style="flex-direction: row; gap: 10px;">
      <button type="submit" class="btn btn-primary">
        <?= $editingProduct ? 'บันทึกการแก้ไข' : 'เพิ่มสินค้า' ?>
      </button>
      <?php if ($editingProduct): ?>
        <a href="admin.php" class="btn btn-secondary">ยกเลิกการแก้ไข</a>
      <?php endif; ?>
    </div>
  </form>
</div>

<!-- ค้นหาและกรอง -->
<form method="GET" action="admin.php" class="card filter-bar">
  <div style="flex: 2; min-width: 220px;">
    <input type="text" name="q" value="<?= h($search) ?>" placeholder="ค้นหาชื่อสินค้า, SKU, รายละเอียด (ทดสอบ ' OR '1'='1 ได้)...">
  </div>
  <div style="flex: 1; min-width: 170px;">
    <select name="category">
      <option value="">-- ทุกหมวดหมู่ --</option>
      <?php foreach ($categories as $cat): ?>
        <option value="<?= (int) $cat['id'] ?>" <?= $filterCat === (int) $cat['id'] ? 'selected' : '' ?>>
          <?= h($cat['name']) ?>
        </option>
      <?php endforeach; ?>
    </select>
  </div>
  <div style="flex: 1; min-width: 150px;">
    <select name="status">
      <option value="">-- ทุกสถานะ --</option>
      <option value="active" <?= $filterStat === 'active' ? 'selected' : '' ?>>active</option>
      <option value="inactive" <?= $filterStat === 'inactive' ? 'selected' : '' ?>>inactive</option>
    </select>
  </div>
  <button type="submit" class="btn btn-primary">ค้นหา / กรอง</button>
  <?php if ($search !== '' || $filterCat !== null || $filterStat !== null): ?>
    <a href="admin.php" class="btn btn-secondary">ล้างตัวกรอง</a>
  <?php endif; ?>
</form>

<!-- ตารางข้อมูลสินค้า -->
<div class="card">
  <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px;">
    <h2 style="margin: 0;">รายการสินค้า (<?= count($products) ?> รายการ)</h2>
  </div>

  <?php if (empty($products)): ?>
    <p style="color: var(--text-muted); text-align: center; padding: 24px 0;">
      ไม่พบข้อมูลสินค้าตามเงื่อนไขที่ค้นหา
    </p>
  <?php else: ?>
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>ID</th>
            <th>SKU</th>
            <th>ชื่อสินค้า</th>
            <th>หมวดหมู่</th>
            <th>ราคา</th>
            <th>สต็อก</th>
            <th>สถานะ</th>
            <th>จัดการ</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($products as $p): ?>
            <tr>
              <td>#<?= (int) $p['id'] ?></td>
              <td><code><?= h($p['sku']) ?></code></td>
              <td>
                <strong><?= h($p['name']) ?></strong>
                <?php if (!empty($p['description'])): ?>
                  <br><small style="color: var(--text-muted);"><?= h(mb_strimwidth((string) $p['description'], 0, 60, '...')) ?></small>
                <?php endif; ?>
              </td>
              <td><span class="badge badge-info"><?= h($p['category_name']) ?></span></td>
              <td>฿<?= number_format((float) $p['price'], 2) ?></td>
              <td>
                <span class="badge <?= (int) $p['stock'] > 5 ? 'badge-success' : 'badge-warning' ?>">
                  <?= (int) $p['stock'] ?>
                </span>
              </td>
              <td>
                <span class="badge <?= $p['status'] === 'active' ? 'badge-success' : 'badge-danger' ?>">
                  <?= h($p['status']) ?>
                </span>
              </td>
              <td>
                <div class="actions-cell">
                  <a href="admin.php?edit=<?= (int) $p['id'] ?>" class="btn btn-warning btn-sm">แก้ไข</a>
                  <form method="POST" action="admin.php" onsubmit="return confirm('ยืนยันการลบสินค้า <?= h($p['name']) ?> ?');">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                    <button type="submit" class="btn btn-danger btn-sm">ลบ</button>
                  </form>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
