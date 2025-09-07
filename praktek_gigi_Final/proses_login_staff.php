<?php
session_start();
require 'db_connect.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = $_POST['email'];
    $password = $_POST['password'];

    
    $stmt = $conn->prepare("SELECT id, email, password, role FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();

        if (password_verify($password, $user['password'])) {
            if ($user['role'] === 'suster' || $user['role'] === 'dokter') {
               
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['email']; 
                $_SESSION['role'] = $user['role'];

                header('Location: dashboard.php');
                exit();
            } else {
                echo "Login gagal! Akun ini bukan akun staf.";
            }
        } else {
            echo "Login gagal! Email atau password salah.";
        }
    } else {
        echo "Login gagal! Email atau password salah.";
    }
    $stmt->close();
}
$conn->close();
?>
