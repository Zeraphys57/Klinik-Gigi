<?php

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;


require __DIR__ . '/vendor/autoload.php';

require 'db_connect.php';


function kirimEmailPendaftaran($penerimaEmail, $penerimaNama) {
    $mail = new PHPMailer(true);
    try {
        
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'willy131103@gmail.com'; // GANTI DENGAN EMAIL GMAIL ANDA
        $mail->Password   = 'jsedtbsvmoqqoirw'; // GANTI DENGAN 16 KARAKTER APP PASSWORD ANDA
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
        $mail->Port       = 465;

        // Penerima
        $mail->setFrom('emailanda@gmail.com', 'Klinik Gigi Tonny Wino'); 
        $mail->addAddress($penerimaEmail, $penerimaNama);        

        
        $mail->isHTML(true);
        $mail->Subject = 'Pendaftaran Akun Berhasil!';
        $mail->Body    = "
            <h3>Halo {$penerimaNama},</h3>
            <p>Terima kasih telah mendaftar di Klinik Gigi Tonny Wino.</p>
            <p>Akun Anda telah berhasil dibuat. Silakan login menggunakan email dan kata sandi yang telah Anda daftarkan.</p>
            <br>
            <p>Salam Sehat,</p>
            <p>Tim Klinik Gigi Sehat</p>
        ";
        
        $mail->send();
        return true; 
    } catch (Exception $e) {
        
        error_log("Gagal kirim email pendaftaran: " . $mail->ErrorInfo);
        return false;
    }
}


// ini kode rahasia buat dokter ma suster
define('DOKTER_SECRET_CODE', 'dokter');
define('SUSTER_SECRET_CODE', 'suster');

// ambil data dari form
$nama_lengkap = $_POST['namaLengkap'] ?? '';
$email = $_POST['email'] ?? '';
$password = $_POST['password'] ?? '';
// $nomor_telepon = $_POST['nomorTelepon'] ?? '';
$kode_registrasi = $_POST['kode_registrasi'] ?? '';

// Data Pasien (bs jadi kosong)
$umur = $_POST['umur'] ?? '';
$pekerjaan = $_POST['pekerjaan'] ?? '';
$alamat = $_POST['alamat'] ?? '';
$alergi = $_POST['alergi'] ?? '';

// Tentukan role berdasarkan kode rahasia
$role = 'pasien';
if (!empty($kode_registrasi)) {
    if ($kode_registrasi === DOKTER_SECRET_CODE) $role = 'dokter';
    elseif ($kode_registrasi === SUSTER_SECRET_CODE) $role = 'suster';
}

// Validasi
if (empty($nama_lengkap) || empty($email) || empty($password)) {
    die("Error: Nama Lengkap, Email, dan Password wajib diisi.");
}
if ($role === 'pasien' && (empty($umur) || empty($alamat))) {
    die("Error: Sebagai pasien, Anda wajib mengisi Umur dan Alamat.");
}

// Proses Penyimpanan

// Simpan ke tabel 'users'
$hashed_password = password_hash($password, PASSWORD_DEFAULT);
$stmt_user = $conn->prepare("INSERT INTO users (email, password, role) VALUES (?, ?, ?)");
$stmt_user->bind_param("sss", $email, $hashed_password, $role);

if ($stmt_user->execute()) {
    $last_user_id = $conn->insert_id;

    if ($role === 'pasien') {
        // 2a. kalo pasien, simpan ke tabel 'pasien'
        $tgl_mulai = date('Y-m-d');
        $stmt_pasien = $conn->prepare(
            "INSERT INTO pasien (user_id, nama_lengkap, email, tanggal_mulai_berobat, umur, pekerjaan, tempat_tinggal, alergi) 
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
        );
        $stmt_pasien->bind_param("isssisss", $last_user_id, $nama_lengkap, $email, $tgl_mulai, $umur, $pekerjaan, $alamat, $alergi);
        
        if ($stmt_pasien->execute()) {
            kirimEmailPendaftaran($email, $nama_lengkap);
            echo "Pendaftaran sebagai Pasien berhasil! Silakan cek email anda dan lakukan login.";
        } else {
            $conn->query("DELETE FROM users WHERE id = $last_user_id");
            echo "Error: Gagal menyimpan detail pasien. " . $stmt_pasien->error;
        }
        $stmt_pasien->close();

    } else {
        //  kalo staf, simpan profilnya ke 'staf_profil' 
        $stmt_staf = $conn->prepare("INSERT INTO staf_profil (user_id, nama_lengkap) VALUES (?, ?)");
        $stmt_staf->bind_param("is", $last_user_id, $nama_lengkap);

        if ($stmt_staf->execute()) {
            kirimEmailPendaftaran($email, $nama_lengkap);
            echo "Pendaftaran sebagai Staf ($role) berhasil! Silakan cek email anda login melalui halaman login staf.";
        } else {
            $conn->query("DELETE FROM users WHERE id = $last_user_id");
            echo "Error: Gagal menyimpan profil staf. " . $stmt_staf->error;
        }
        $stmt_staf->close();
    }

} else {
    echo "Error: Gagal membuat akun pengguna. Kemungkinan email sudah terdaftar. " . $stmt_user->error;
}

$stmt_user->close();
$conn->close();
?>
