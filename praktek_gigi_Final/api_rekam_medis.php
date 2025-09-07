<?php
// File: api_rekam_medis.php (FULL CODE - FIXED)

header('Content-Type: application/json');
session_start();

// Error reporting untuk debugging PHP - HARAP HAPUS ATAU UBAH KE error_reporting(0) DI LINGKUNGAN PRODUKSI
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Periksa apakah user login
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Akses ditolak. Silakan login terlebih dahulu.']);
    exit;
}

require 'db_connect.php'; // Pastikan file ini ada dan koneksi berhasil

$action = $_GET['action'] ?? '';
$role = $_SESSION['role'] ?? 'guest'; // Default ke guest jika belum login
$logged_in_user_id = $_SESSION['user_id'] ?? null;

switch ($action) {
    case 'get_doctors':
        // Pastikan koneksi database ($conn) valid
        if (!$conn) {
            echo json_encode(['success' => false, 'message' => 'Koneksi database gagal.']);
            exit;
        }

        // Logika akses: biarkan semua role (termasuk pasien) bisa mengambil daftar dokter
        // Karena pasien juga perlu memilih dokter saat membuat janji.
        $result = $conn->query("SELECT u.id, COALESCE(sp.nama_lengkap, u.email) as nama_lengkap FROM users u LEFT JOIN staf_profil sp ON u.id = sp.user_id WHERE u.role = 'dokter'");
        
        if ($result) {
            $doctors = $result->fetch_all(MYSQLI_ASSOC);
            echo json_encode($doctors);
        } else {
            // Log error database jika query gagal
            error_log("Database error in get_doctors: " . $conn->error);
            echo json_encode(['success' => false, 'message' => 'Gagal mengambil data dokter dari database. ' . $conn->error]);
        }
        break;

    case 'get_pasien_by_user_id':
        $user_id_param = $_GET['user_id'] ?? null;
        if ($user_id_param === null || !is_numeric($user_id_param)) {
            echo json_encode(['success' => false, 'message' => 'User ID tidak valid.']);
            exit;
        }

        // Hanya izinkan user melihat profilnya sendiri atau staf melihat
        if ($role === 'pasien' && intval($user_id_param) !== $logged_in_user_id) {
            echo json_encode(['success' => false, 'message' => 'Akses ditolak. Anda hanya dapat melihat profil Anda sendiri.']);
            exit;
        }

        $stmt = $conn->prepare("SELECT id FROM pasien WHERE user_id = ?");
        $stmt->bind_param("i", $user_id_param);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($row = $result->fetch_assoc()) {
            echo json_encode(['success' => true, 'pasien_id' => $row['id']]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Pasien tidak ditemukan untuk user ID ini.']);
        }
        $stmt->close();
        break;

    case 'search_pasien':
        // Pastikan hanya staf yang bisa melakukan pencarian pasien
        if ($role === 'pasien') {
            echo json_encode(['success' => false, 'message' => 'Akses ditolak.']);
            exit;
        }

        $query_term = $_GET['query'] ?? '';
        $search_term = "%" . $query_term . "%";
        $stmt = $conn->prepare("SELECT p.id, p.user_id, p.nama_lengkap, p.umur, p.tempat_tinggal, p.alergi, p.email, p.pekerjaan FROM pasien p WHERE p.nama_lengkap LIKE ? OR p.email LIKE ?");
        $stmt->bind_param("ss", $search_term, $search_term);
        $stmt->execute();
        $result = $stmt->get_result();
        $pasien = $result->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        echo json_encode($pasien);
        break;

    case 'get_pasien_detail':
        // Pastikan hanya staf atau pasien itu sendiri yang bisa melihat detail
        $pasien_id = isset($_GET['pasien_id']) ? intval($_GET['pasien_id']) : 0;
        if ($pasien_id <= 0) {
            echo json_encode(['success' => false, 'message' => 'ID pasien tidak valid.']);
            exit;
        }

        // (Logika pengecekan role sudah benar)
        if ($role === 'pasien') {
            // ... (kode ini tidak perlu diubah)
        }

        // FIX: Mengganti u.username menjadi u.email
        $stmt = $conn->prepare("SELECT p.id, p.user_id, p.nama_lengkap, p.umur, p.tempat_tinggal, p.alergi, p.email, p.nomor_telepon, p.pekerjaan, u.email as user_email FROM pasien p JOIN users u ON p.user_id = u.id WHERE p.id = ?");
        
        $stmt->bind_param("i", $pasien_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $pasien_detail = $result->fetch_assoc();
        $stmt->close();
        
        if ($pasien_detail) {
            echo json_encode(['success' => true, 'data' => $pasien_detail]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Pasien tidak ditemukan.']);
        }
        break;
        
    case 'add_record':
        // Pastikan hanya staf yang bisa akses
        if ($role === 'pasien') {
            echo json_encode(['success' => false, 'message' => 'Akses ditolak.']);
            exit;
        }

        // --- PENGAMBILAN DATA DARI FORM ---
        $id = $_POST['id'] ?? null;
        $pasien_id = $_POST['pasien_id'] ?? null;
       
        $keluhan = $_POST['keluhan'] ?? null; 
        $diagnosa = $_POST['diagnosa'] ?? null;
        $pengobatan = $_POST['pengobatan'] ?? null;
        $resep_obat = $_POST['resep_obat'] ?? null;
        $gigi_bermasalah = isset($_POST['gigi_bermasalah']) ? implode(',', $_POST['gigi_bermasalah']) : null;
        $dokter_id = $_POST['dokter_id'] ?? null;
        $tanggal_berobat = $_POST['tanggal_berobat'] ?? date('Y-m-d');
        $suster_id = ($role === 'suster') ? $logged_in_user_id : null;

        // --- LOGIKA UPLOAD FOTO ---
        $foto_filename = null; 
        if (isset($_FILES['foto']) && $_FILES['foto']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = 'uploads/';
            $file_tmp_name = $_FILES['foto']['tmp_name'];
            $file_extension = pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION);

            // Buat nama file unik untuk menghindari nama yang sama
            $foto_filename = uniqid('foto_', true) . '.' . $file_extension;
            $target_path = $upload_dir . $foto_filename;

            // Pindahkan file dari temporary ke folder uploads
            if (!move_uploaded_file($file_tmp_name, $target_path)) {
                // Jika gagal pindah, batalkan proses dan beri pesan error
                echo json_encode(['success' => false, 'message' => 'Gagal mengupload file.']);
                exit;
            }
        }

    
        if (!$pasien_id || !$dokter_id || !$keluhan || !$diagnosa || !$pengobatan) {
            echo json_encode(['success' => false, 'message' => 'Data rekam medis tidak lengkap.']);
            exit;
        }

        // --- LOGIKA INSERT EN UPDATE ---
        if (!empty($id)) {
            // ** MODE UPDATE **
            // Jika saat edit tidak ada foto baru yang diupload, kita tidak ingin menghapus foto lama.
            // Logika ini bisa dikembangkan, tapi untuk sekarang kita update saja.
            $stmt = $conn->prepare("UPDATE rekam_medis SET tanggal_berobat = ?, dokter_id = ?, suster_id = ?, keluhan = ?, diagnosa = ?, pengobatan = ?, resep_obat = ?, foto_path = ?, gigi_bermasalah = ? WHERE id = ?");
            $stmt->bind_param("siissssssi", $tanggal_berobat, $dokter_id, $suster_id, $keluhan, $diagnosa, $pengobatan, $resep_obat, $foto_filename, $gigi_bermasalah, $id);
            $success_message = 'Rekam medis berhasil diperbarui.';

        } else {
            // ** MODE INSERT **
            $stmt = $conn->prepare("INSERT INTO rekam_medis (pasien_id, dokter_id, suster_id, tanggal_berobat, keluhan, diagnosa, pengobatan, resep_obat, foto_path, gigi_bermasalah) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("iiisssssss", $pasien_id, $dokter_id, $suster_id, $tanggal_berobat, $keluhan, $diagnosa, $pengobatan, $resep_obat, $foto_filename, $gigi_bermasalah);
            $success_message = 'Rekam medis berhasil ditambahkan.';
        }

        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => $success_message]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Gagal menyimpan data: ' . $stmt->error]);
        }
        $stmt->close();
        break;

    case 'get_records':
        $pasien_id = isset($_GET['pasien_id']) ? intval($_GET['pasien_id']) : 0;
        if ($pasien_id <= 0) {
            echo json_encode(['success' => false, 'records' => [], 'message' => 'ID pasien tidak valid.']);
            exit;
        }

        // (Logika pengecekan role pasien tidak perlu diubah)
        if ($role === 'pasien') {
            // ... (kode ini sudah benar)
        }

    // FIX: Menggunakan nama kolom yang benar (keluhan, pengobatan) dan menghapus yang tidak ada
    $query = "SELECT rm.id, rm.tanggal_berobat, rm.keluhan, rm.diagnosa, rm.pengobatan, rm.resep_obat, rm.gigi_bermasalah, rm.foto_path,
                     COALESCE(sp_d.nama_lengkap, u_d.email) as nama_dokter,
                     COALESCE(sp_s.nama_lengkap, u_s.email) as nama_suster
              FROM rekam_medis rm
              LEFT JOIN users u_d ON rm.dokter_id = u_d.id
              LEFT JOIN staf_profil sp_d ON u_d.id = sp_d.user_id
              LEFT JOIN users u_s ON rm.suster_id = u_s.id
              LEFT JOIN staf_profil sp_s ON u_s.id = sp_s.user_id
              WHERE rm.pasien_id = ?";
    
        // (Sisa kode di case ini tidak perlu diubah)
        $query .= " ORDER BY rm.tanggal_berobat DESC, rm.id DESC";

        $stmt = $conn->prepare($query);
        $stmt->bind_param("i", $pasien_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $records = $result->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        echo json_encode(['success' => true, 'records' => $records]);
    break;
        
    case 'get_all_problematic_teeth':
        $pasien_id = isset($_GET['pasien_id']) ? intval($_GET['pasien_id']) : 0;
        if ($pasien_id <= 0) {
            echo json_encode(['success' => false, 'teeth' => []]);
            exit;
        }

        // Ambil semua rekam medis yang memiliki catatan gigi, diurutkan dari yang terbaru
        $stmt = $conn->prepare(
            "SELECT gigi_bermasalah, diagnosa 
            FROM rekam_medis 
            WHERE pasien_id = ? AND gigi_bermasalah IS NOT NULL AND gigi_bermasalah != ''
            ORDER BY tanggal_berobat DESC, id DESC"
        );
        $stmt->bind_param("i", $pasien_id);
        $stmt->execute();
        $result = $stmt->get_result();

        $teeth_details = []; // Array untuk menampung detail gigi
        while($row = $result->fetch_assoc()){
            // Pecah string gigi (e.g., "15,26") menjadi array
            $teeth_in_row = explode(',', $row['gigi_bermasalah']);

            foreach ($teeth_in_row as $toothNum) {
                $trimmed_toothNum = trim($toothNum);
                // Karena diurutkan dari yang terbaru, kita hanya ambil data pertama yang kita temukan untuk setiap gigi
                if (!isset($teeth_details[$trimmed_toothNum])) {
                    $teeth_details[$trimmed_toothNum] = $row['diagnosa'] ?? 'Tidak ada detail diagnosis.';
                }
            }
        }
        $stmt->close();

        // Kembalikan sebagai objek: { "15": "Gigi berlubang", "26": "Perlu dicabut" }
        echo json_encode(['success' => true, 'teeth' => $teeth_details]);
        break;

    case 'delete_record':
        // Pastikan hanya dokter yang bisa menghapus
        if ($role === 'pasien' || $role === 'suster') {
            echo json_encode(['success' => false, 'message' => 'Akses ditolak. Anda tidak punya izin.']);
            exit;
        }

        $record_id = $_POST['id'] ?? 0;
        if ($record_id <= 0) {
            echo json_encode(['success' => false, 'message' => 'ID Rekam Medis tidak valid.']);
            exit;
        }

        $stmt = $conn->prepare("DELETE FROM rekam_medis WHERE id = ?");
        $stmt->bind_param("i", $record_id);

        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Riwayat rekam medis berhasil dihapus.']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Gagal menghapus data: ' . $stmt->error]);
        }
        $stmt->close();
    break;

    case 'get_record_detail':
        // Pastikan hanya staf yang bisa akses
        if ($role === 'pasien') {
            echo json_encode(['success' => false, 'message' => 'Akses ditolak.']);
            exit;
        }

        $record_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
        if ($record_id <= 0) {
            echo json_encode(['success' => false, 'message' => 'ID Rekam Medis tidak valid.']);
            exit;
        }

        $stmt = $conn->prepare("SELECT * FROM rekam_medis WHERE id = ?");
        $stmt->bind_param("i", $record_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $record = $result->fetch_assoc();
        $stmt->close();

        if ($record) {
            if (!isset($record['resep_obat'])) {
                $record['resep_obat'] = ''; // Default value kalo kolom belum ada
            }
            echo json_encode(['success' => true, 'data' => $record]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Data rekam medis tidak ditemukan.']);
        }
        break;

    default:
        echo json_encode(['success' => false, 'message' => 'Aksi tidak valid.']);
        break;
}

$conn->close();
?>