<?php
// hapus_pasien.php
session_start();
require 'db_connect.php';

//Pastikan yang akses cuma dokter
if (!isset($_SESSION["user_id"]) || $_SESSION['role'] !== 'dokter') {
    die("Akses ditolak. Anda tidak memiliki izin untuk melakukan aksi ini.");
}

// Periksa user_id pasien ada dikirim lewat URL
if (isset($_GET['user_id']) && is_numeric($_GET['user_id'])) {
    $user_id_to_delete = $_GET['user_id'];

    // Hapus data dari tabel `users`
    // Karena kita pakai ON DELETE CASCADE di database
    // data di tabel 'pasien', 'staf_profil', 'rekam_medis', dan 'janji_temu' yang terkait akan terhapus secara otomatis

    $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
    $stmt->bind_param("i", $user_id_to_delete);

    if ($stmt->execute()) {
        // kalau berhasil balik ke dashboard
        header("location: dashboard.php?status=sukses_hapus");
        exit;
    } else {
        // kalo gagal
        header("location: dashboard.php?status=gagal_hapus");
        exit;
    }

    $stmt->close();
    $conn->close();
} else {
    // kalau ga nemu ID
    echo "ID Pasien tidak valid.";
    exit;
}
?>
