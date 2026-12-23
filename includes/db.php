<?php
declare(strict_types=1);

/**
 * ไฟล์เชื่อมต่อฐานข้อมูลด้วย PDO (Prepared Statement Ready)
 * ใบงานที่ 5.1 พัฒนาเว็บแอปพลิเคชันที่ติดต่อฐานข้อมูล (CRUD)
 */

define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'shophub_db');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

/**
 * คืนค่า PDO instance แบบ Singleton
 */
function getDB(): PDO
{
    static $pdo = null;

    if ($pdo === null) {
        $dsn = sprintf(
            'mysql:host=%s;dbname=%s;charset=%s',
            DB_HOST,
            DB_NAME,
            DB_CHARSET
        );

        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            // ปิด emulate prepares เพื่อบังคับใช้ Real Prepared Statements ใน MySQL
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];

        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            error_log('Database connection failed: ' . $e->getMessage());
            http_response_code(500);
            exit('ไม่สามารถเชื่อมต่อฐานข้อมูลได้ กรุณาตรวจสอบว่าเปิด MySQL ใน XAMPP และนำเข้าฐานข้อมูล shophub_db แล้ว');
        }
    }

    return $pdo;
}

/**
 * ป้องกัน XSS เมื่อแสดงผลข้อมูลใน HTML
 */
function h(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
