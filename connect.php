<?php
$host = "localhost";       // หรือ 127.0.0.1
$user = "root";            // ปกติ XAMPP ใช้ root
$password = "";            // ถ้ายังไม่ได้ตั้งรหัสผ่าน ให้เว้นว่าง
$database = "login_system"; // ใส่ชื่อฐานข้อมูลของคุณ

$conn = new mysqli($host, $user, $password, $database);

// เช็คการเชื่อมต่อ
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
?>