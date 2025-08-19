<?php
$host = 'localhost';
$user = 'root';
$password = '';
$database = 'login_system'; // ชื่อตรงกับฐานข้อมูลที่สร้าง

$conn = new mysqli($host, $user, $password, $database);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
?>