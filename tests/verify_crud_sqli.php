<?php
declare(strict_types=1);

/**
 * สคริปต์ทดสอบ CRUD และ SQL Injection (' OR '1'='1)
 * รันได้ทั้งผ่าน CLI (php tests/verify_crud_sqli.php) หรือเบราว์เซอร์
 */

require_once __DIR__ . '/../includes/data.php';

$isCli = PHP_SAPI === 'cli';
if (!$isCli) {
    header('Content-Type: text/plain; charset=utf-8');
}

function assertTrue(bool $cond, string $label): void
{
    echo ($cond ? '[PASS] ' : '[FAIL] ') . $label . PHP_EOL;
    if (!$cond) {
        exit(1);
    }
}

echo "=== ใบงานที่ 5.1: ทดสอบ CRUD และ SQL Injection ===" . PHP_EOL;

// 1. ทดสอบ Read
$allProducts = getProducts();
assertTrue(count($allProducts) >= 6, 'Read: พบข้อมูลสินค้าตัวอย่างอย่างน้อย 6 รายการ (พบ ' . count($allProducts) . ')');

// 2. ทดสอบ SQL Injection ด้วย ' OR '1'='1
$sqliPayload = "' OR '1'='1";
$sqliResult = getProducts($sqliPayload);
assertTrue(count($sqliResult) === 0, "SQLi Test: ค้นหาด้วย \"' OR '1'='1\" ต้องไม่คืนข้อมูลทั้งหมด (พบ " . count($sqliResult) . ")");

// 3. ทดสอบ Create
$testSku = 'TEST-' . time();
$newId = createProduct([
    'category_id' => 1,
    'sku'         => $testSku,
    'name'        => 'สินค้าทดสอบ CRUD',
    'description' => 'สร้างโดยสคริปต์ทดสอบ',
    'price'       => 199.50,
    'stock'       => 10,
    'image_url'   => '',
    'status'      => 'active',
]);
assertTrue($newId > 0, 'Create: เพิ่มสินค้าทดสอบสำเร็จ (ID=' . $newId . ')');

// 4. ทดสอบ Read Single & Update
$created = getProductById($newId);
assertTrue($created !== null && $created['sku'] === $testSku, 'Read Single: ดึงข้อมูลสินค้าที่สร้างใหม่ได้ถูกต้อง');

$updated = updateProduct($newId, [
    'category_id' => 1,
    'sku'         => $testSku,
    'name'        => 'สินค้าทดสอบ CRUD (แก้ไขแล้ว)',
    'description' => 'อัปเดตสำเร็จ',
    'price'       => 299.00,
    'stock'       => 5,
    'image_url'   => '',
    'status'      => 'inactive',
]);
$afterUpdate = getProductById($newId);
assertTrue($updated && $afterUpdate['name'] === 'สินค้าทดสอบ CRUD (แก้ไขแล้ว)', 'Update: แก้ไขข้อมูลสินค้าสำเร็จ');

// 5. ทดสอบ Delete
$deleted = deleteProduct($newId);
$afterDelete = getProductById($newId);
assertTrue($deleted && $afterDelete === null, 'Delete: ลบสินค้าทดสอบสำเร็จ');

echo "=== ทดสอบผ่านครบทุกขั้นตอน ===" . PHP_EOL;
