<?php
session_start();
require 'connect.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = $_POST["username"];
    $password = $_POST["password"];

    $stmt = $conn->prepare("SELECT id, password FROM users WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows == 1) {
        $stmt->bind_result($id, $hashed_password);
        $stmt->fetch();

        if (password_verify($password, $hashed_password)) {
            $_SESSION["user_id"] = $id;
            header("Location: calendar.php"); // ไปหน้าแสดงปฏิทิน
        } else {
            echo "❌ รหัสผ่านไม่ถูกต้อง";
        }
    } else {
        echo "❌ ไม่พบชื่อผู้ใช้นี้";
    }
}
?>