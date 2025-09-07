<?php
// Mulai session untuk menyimpan status login
session_start();
require 'db_connect.php';

$email = $_POST['email'];
$password = $_POST['password'];

// Diubah dari 'username' menjadi 'email'
$stmt = $conn->prepare("SELECT id, email, password, role FROM users WHERE email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 1) {
    $user = $result->fetch_assoc();

    //disini buat lgoin jd esklusif pasien ============================
    if (password_verify($password, $user['password'])) {
        if ($user['role'] === 'pasien') {
            // kalo bener pasien gass
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['email']; 
            $_SESSION['role'] = $user['role'];

            header('Location: dashboard.php');
            exit();
        } else {
            // kalo bukan pasien dokter ato suster, tolak login
            echo "Login gagal! Akun ini bukan akun pasien. Silakan login melalui halaman login staf.";
            exit();
        }

    }

}

    // ini yang buat bisa login semua ============================

//     if (password_verify($password, $user['password'])) {
        
//         $_SESSION['user_id'] = $user['id'];
//         $_SESSION['username'] = $user['email']; 
//         $_SESSION['role'] = $user['role'];

//         header('Location: dashboard.php');
//         exit();
//     }
// }

echo "Login gagal! Email atau password salah.";
$stmt->close();
$conn->close();
?>
