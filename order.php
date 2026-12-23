<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/data.php';

$pageTitle = 'ฟอร์มสั่งซื้อสินค้า (ใบงาน 4.1) - ShopHub';

$products = getProducts('', null, 'active');
$selectedProductId = isset($_GET['product_id']) ? (int) $_GET['product_id'] : 0;

$errors = [];
$successMessage = '';

$form = [
    'product_id' => $selectedProductId,
    'quantity'   => 1,
    'full_name'  => '',
    'email'      => '',
    'phone'      => '',
    'address'    => '',



    'note'       => '',
];

if ($_SERVER['REQUEST_ME
THOD'] === 'POST') {
    $form['product_id'] = (int) ($_POST['product_id'] ?? 0);
    $form['quantity']   = (int) ($_POST['quantity'] ?? 1);
    $form['full_name']  = trim((string) ($_POST['full_name'] ?? ''));
    $form['email']      = trim((string) ($_POST['email'] ?? ''));
    $form['phone']      = trim((string) ($_POST['phone'] ?? ''));
    $form['address']    = trim((string) ($_POST['address'] ?? ''));
    $form['note']       = trim((string) ($_POST['note'] ?? ''));

    if ($form['product_id'] <= 0) {
        $errors[] = 'กรุณาเลือกสินค้าที่ต้องการสั่งซื้อ';
    }
    if ($form['quantity'] <= 0) {
        $errors[] = 'จำนวนสินค้าต้องมากกว่าหรือเท่ากับ 1';
    }
    if ($form['full_name'] === '') {
        $errors[] = 'กรุณากรอกชื่อ-นามสกุล';
    }
    if (!filter_var($form['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'กรุณากรอกอีเมลให้ถูกต้อง';
    }
    if ($form['phone'] === '') {
        $errors[] = 'กรุณากรอกเบอร์โทรศัพท์';
    }
    if ($form['address'] === '') {
        $errors[] = 'กรุณากรอกที่อยู่จัดส่ง';
    }

    if (empty($errors)) {
        try {
            $orderId = createOrderWithCustomer(
                [
                    'full_name' => $form['full_name'],
                    'email'     => $form['email'],
                    'phone'     => $form['phone'],
                    'address'   => $form['address'],
                ],
                $form['product_id'],
                $form['quantity'],
                $form['note']
            );

            $successMessage = 'บันทึกคำสั่งซื้อหมายเลข #' . $orderId . ' ลงฐานข้อมูลเรียบร้อยแล้ว!';
            $products = getProducts('', null, 'active'); // รีเฟรชสต็อกล่าสุด
            $form['quantity'] = 1;
            $form['note'] = '';
        } catch (Throwable $e) {
            $errors[] = $e->getMessage();
        }
    }
}

$recentOrders = getRecentOrders(6);

require __DIR__ . '/includes/header.php';
?>

<div class="page-header">
  <div>
    <h1>ฟอร์มสั่งซื้อสินค้า</h1>
    <p>หน้าฟอร์มจากใบงานที่ 4.1 — บันทึกข้อมูลลูกค้าและคำสั่งซื้อลงตาราง <code>customers</code> และ <code>orders</code></p>
  </div>
  <a href="index.php" class="btn btn-secondary">ดูรายการสินค้า</a>
</div>

<?php if ($successMessage !== ''): ?>
  <div class="alert alert-success"><?= h($successMessage) ?></div>
<?php endif; ?>

<?php if (!empty($errors)): ?>
  <div class="alert alert-danger">
    <strong>พบข้อผิดพลาด:</strong>
    <ul style="margin: 6px 0 0 18px;">
      <?php foreach ($errors as $err): ?>
        <li><?= h($err) ?></li>
      <?php endforeach; ?>
    </ul>
  </div>
<?php endif; ?>

<div class="card" style="margin-bottom: 28px;">
  <h2 style="margin-top: 0;">กรอกข้อมูลการสั่งซื้อ</h2>
  <form method="POST" action="order.php" class="form-grid">
    <div class="form-group">
      <label for="product_id">เลือกสินค้า *</label>
      <select id="product_id" name="product_id" required>
        <option value="">-- เลือกสินค้า --</option>
        <?php foreach ($products as $p): ?>
          <option value="<?= (int) $p['id'] ?>" <?= $form['product_id'] === (int) $p['id'] ? 'selected' : '' ?>>
            [<?= h($p['sku']) ?>] <?= h($p['name']) ?> (฿<?= number_format((float) $p['price'], 2) ?> | เหลือ <?= (int) $p['stock'] ?>)
          </option>
        <?php endforeach; ?>
      </select>
    </div>

    <div class="form-group">
      <label for="quantity">จำนวน (ชิ้น) *</label>
      <input type="number" id="quantity" name="quantity" min="1" value="<?= (int) $form['quantity'] ?>" required>
    </div>

    <div class="form-group">
      <label for="full_name">ชื่อ-นามสกุล *</label>
      <input type="text" id="full_name" name="full_name" value="<?= h($form['full_name']) ?>" placeholder="เช่น สมชาย ใจดี" required>
    </div>

    <div class="form-group">
      <label for="email">อีเมล *</label>
      <input type="email" id="email" name="email" value="<?= h($form['email']) ?>" placeholder="name@example.com" required>
    </div>

    <div class="form-group">
      <label for="phone">เบอร์โทรศัพท์ *</label>
      <input type="text" id="phone" name="phone" value="<?= h($form['phone']) ?>" placeholder="081-234-5678" required>
    </div>

    <div class="form-group">
      <label for="note">หมายเหตุเพิ่มเติม</label>
      <input type="text" id="note" name="note" value="<?= h($form['note']) ?>" placeholder="เช่น ส่งช่วงบ่าย / ห่อของขวัญ">
    </div>

    <div class="form-group full">
      <label for="address">ที่อยู่สำหรับจัดส่ง *</label>
      <textarea id="address" name="address" rows="3" placeholder="บ้านเลขที่ ถนน ตำบล/แขวง อำเภอ/เขต จังหวัด รหัสไปรษณีย์" required><?= h($form['address']) ?></textarea>
    </div>

    <div class="form-group full" style="flex-direction: row; gap: 10px;">
      <button type="submit" class="btn btn-primary">ยืนยันการสั่งซื้อ</button>
      <button type="reset" class="btn btn-secondary">ล้างข้อมูล</button>
    </div>
  </form>
</div>

<div class="card">
  <h2 style="margin-top: 0;">คำสั่งซื้อล่าสุดในฐานข้อมูล</h2>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>#ID</th>
          <th>ลูกค้า</th>
          <th>สินค้า</th>
          <th>จำนวน</th>
          <th>ยอดรวม</th>
          <th>สถานะ</th>
          <th>วันที่สั่งซื้อ</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($recentOrders as $order): ?>
          <tr>
            <td>#<?= (int) $order['id'] ?></td>
            <td>
              <strong><?= h($order['customer_name']) ?></strong><br>
              <small style="color: var(--text-muted);"><?= h($order['customer_email']) ?></small>
            </td>
            <td><?= h($order['product_name']) ?> <small>(<?= h($order['product_sku']) ?>)</small></td>
            <td><?= (int) $order['quantity'] ?></td>
            <td>฿<?= number_format((float) $order['total_price'], 2) ?></td>
            <td><span class="badge badge-info"><?= h($order['status']) ?></span></td>
            <td><?= h($order['created_at']) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
