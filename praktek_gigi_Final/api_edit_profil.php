<?php
session_start();
require 'db_connect.php';
header('Content-Type: application/json');

if (!isset($_SESSION["user_id"])) {
    echo json_encode(['success' => false, 'message' => 'Akses ditolak.']);
    exit;
}

$role = $_GET['role'] ?? '';
$user_id = $_POST['user_id'] ?? 0;

// Keamanan: Pastikan user hanya bisa mengedit profilnya sendiri, kecuali jika admin (belum ada)
if ($user_id != $_SESSION['user_id']) {
     echo json_encode(['success' => false, 'message' => 'Anda tidak memiliki izin untuk mengedit profil ini.']);
    exit;
}

if ($role === 'staf') {
    $nama_lengkap = $_POST['nama_lengkap'];
    $nomor_telepon = $_POST['nomor_telepon'];
    
    $stmt = $conn->prepare("UPDATE staf_profil SET nama_lengkap = ?, nomor_telepon = ? WHERE user_id = ?");
    $stmt->bind_param("ssi", $nama_lengkap, $nomor_telepon, $user_id);

    if($stmt->execute()){
        echo json_encode(['success' => true, 'message' => 'Profil staf berhasil diperbarui.']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Gagal memperbarui profil.']);
    }
    $stmt->close();

} elseif ($role === 'pasien') {
    $nama_lengkap = $_POST['nama_lengkap'];
    $email = $_POST['email'];
    // $nomor_telepon = $_POST['nomor_telepon'];
    $umur = $_POST['umur'];
    $pekerjaan = $_POST['pekerjaan'];
    $alamat = $_POST['tempat_tinggal'];
    $alergi = $_POST['alergi'];

    // Update tabel pasien
    $stmt_pasien = $conn->prepare("UPDATE pasien SET nama_lengkap=?, email=?, umur=?, pekerjaan=?, tempat_tinggal=?, alergi=? WHERE user_id=?");
    $stmt_pasien->bind_param("ssisssi", $nama_lengkap, $email, $umur, $pekerjaan, $alamat, $alergi, $user_id);
    $stmt_pasien->execute();
    
    // Update juga email di tabel users
    $stmt_user = $conn->prepare("UPDATE users SET email=? WHERE id=?");
    $stmt_user->bind_param("si", $email, $user_id);
    $stmt_user->execute();

    echo json_encode(['success' => true, 'message' => 'Profil pasien berhasil diperbarui.']);
    
    $stmt_pasien->close();
    $stmt_user->close();
}

$conn->close();
?>
