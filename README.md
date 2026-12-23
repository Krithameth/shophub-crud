# ใบงานที่ 5.1: พัฒนาเว็บแอปพลิเคชันที่ติดต่อฐานข้อมูล (CRUD)

ระบบร้านค้าและจัดการข้อมูลสินค้าออนไลน์ (**ShopHub CRUD**) พัฒนาด้วย **PHP (PDO Prepared Statements)** และ **MySQL (3NF)**

## 1. การออกแบบฐานข้อมูล (3NF)

ฐานข้อมูลชื่อ `shophub_db` ประกอบด้วย **4 ตาราง** และมีความสัมพันธ์แบบ Foreign Key ดังนี้:

1. **`categories`** — หมวดหมู่สินค้า (`id`, `name`, `description`, `created_at`)
2. **`products`** — ข้อมูลหลักของสินค้า (`id`, `category_id` FK, `sku`, `name`, `description`, `price`, `stock`, `image_url`, `status`, `created_at`, `updated_at`)
3. **`customers`** — ข้อมูลลูกค้า (`id`, `full_name`, `email`, `phone`, `address`, `created_at`)
4. **`orders`** — คำสั่งซื้อ (`id`, `customer_id` FK, `product_id` FK, `quantity`, `total_price`, `note`, `status`, `created_at`)

### ความสัมพันธ์ (ER Diagram)
```mermaid
erDiagram
    categories ||--o{ products : "has many (category_id)"
    customers ||--o{ orders : "places (customer_id)"
    products ||--o{ orders : "ordered in (product_id)"
```

### การตรวจสอบ 3NF
- **1NF**: ทุกคอลัมน์เก็บค่าเดี่ยว (Atomic) ไม่มีข้อมูลซ้ำซ้อนในช่องเดียว
- **2NF**: ทุกตารางมี Primary Key (`id`) และไม่มีคอลัมน์ใดขึ้นกับเพียงบางส่วนของ Key
- **3NF**: แยกข้อมูลหมวดหมู่ไปที่ `categories` และข้อมูลลูกค้าไปที่ `customers` ไม่มีการขึ้นต่อกันแบบ Transitive Dependency

---

## 2. โครงสร้างไฟล์

- `schema.sql` — คำสั่งสร้างฐานข้อมูลและตารางทั้งหมด 4 ตาราง
- `data.sql` — ข้อมูลตัวอย่างตารางละ 6 แถว (>= 5 แถว)
- `includes/db.php` — ฟังก์ชันเชื่อมต่อ PDO (`ATTR_EMULATE_PREPARES => false`) และ `h()` ป้องกัน XSS
- `includes/data.php` — ฟังก์ชัน CRUD ครบ (Create, Read, Update, Delete) และคำสั่งซื้อแบบ Transaction
- `index.php` — หน้าแสดงสินค้าจากฐานข้อมูล (ปรับจากใบงาน 3.1) + ค้นหา/กรอง
- `product.php` — หน้ารายละเอียดสินค้า
- `order.php` — หน้าฟอร์มสั่งซื้อสินค้า (ปรับจากใบงาน 4.1) บันทึกลงฐานข้อมูลจริง
- `admin.php` — หน้าผู้ดูแลระบบ (แสดง, ค้นหา/กรอง, เพิ่ม, แก้ไข, ลบสินค้า)
- `tests/verify_crud_sqli.php` — สคริปต์ทดสอบ CRUD และ SQL Injection (`' OR '1'='1`)

---

## 3. วิธีติดตั้งและใช้งาน (XAMPP + phpMyAdmin)

1. เปิด **XAMPP Control Panel** แล้วกด Start **Apache** และ **MySQL**
2. เปิด `http://localhost/phpmyadmin`
3. นำเข้าไฟล์ตามลำดับ:
   - Import `schema.sql` (สร้างฐานข้อมูล `shophub_db` และ 4 ตาราง)
   - Import `data.sql` (เพิ่มข้อมูลตัวอย่างตารางละ 6 แถว)
4. เปิดใช้งานเว็บแอปพลิเคชัน:
   - หน้าร้าน (3.1): `http://localhost/shop_crud/index.php`
   - ฟอร์มสั่งซื้อ (4.1): `http://localhost/shop_crud/order.php`
   - หน้าผู้ดูแล CRUD (5.1): `http://localhost/shop_crud/admin.php`

---

## 4. การทดสอบความปลอดภัย (Prepared Statement & SQL Injection)

- ทุกคำสั่ง SQL ที่รับค่าจากผู้ใช้ใน `includes/data.php` ใช้ `PDO::prepare()` + `execute()` และปิด `PDO::ATTR_EMULATE_PREPARES => false`
- ทดสอบพิมพ์ `' OR '1'='1` ลงในช่องค้นหาของ `index.php` และ `admin.php` ระบบจะมองเป็นข้อความธรรมดาและคืนค่า `0` รายการ (ไม่แสดงข้อมูลทั้งหมดหลุดออกมาและไม่เกิด SQL Error)

---

## 5. แนวทางการแบ่งงานกลุ่ม 3-4 คน และ Git Commit

| สมาชิก | หน้าที่รับผิดชอบ | ตัวอย่าง Commit Message |
| :--- | :--- | :--- |
| คนที่ 1 | ออกแบบฐานข้อมูล `schema.sql`, `data.sql` | `feat(db): add 3NF schema.sql and sample data.sql` |
| คนที่ 2 | เชื่อมต่อ DB และฟังก์ชัน CRUD (`includes/db.php`, `includes/data.php`) | `feat(core): implement PDO db.php and CRUD data.php` |
| คนที่ 3 | หน้าแสดงผลและฟอร์ม 3.1/4.1 (`index.php`, `product.php`, `order.php`) | `feat(public): connect catalog and order form to database` |
| คนที่ 4 | หน้าผู้ดูแล CRUD และทดสอบ SQLi (`admin.php`, `tests/`) | `feat(admin): add admin CRUD page and SQLi verification` |
