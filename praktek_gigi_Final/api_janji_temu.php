<?php
// File: api_janji_temu.php 
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;


require __DIR__ . '/vendor/autoload.php';

header('Content-Type: application/json');
session_start();
require 'db_connect.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Akses ditolak. Silakan login terlebih dahulu.']);
    exit;
}

$action = $_GET['action'] ?? '';
$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['role'];

// Fungsi untuk mengecek ketersediaan slot janji
function check_slot_availability($conn, $tanggal_janji, $dokter_id, $exclude_janji_id = null) {
    $day_of_week = date('N', strtotime($tanggal_janji)); // 1 (Mon) to 7 (Sun)
    $slot_limits = [
        1 => 5, // Senin
        2 => 5, // Selasa
        3 => 0, // Rabu - Tutup
        4 => 5, // Kamis
        5 => 7, // Jumat - Lebih banyak slot
        6 => 5, // Sabtu
        7 => 0, // Minggu - Tutup
    ];
    $limit = $slot_limits[$day_of_week] ?? 0;

    if ($limit === 0) {
        return ['available' => false, 'message' => 'Klinik tutup pada hari yang dipilih.'];
    }

    $query = "SELECT COUNT(*) as count FROM janji_temu WHERE tanggal_janji = ? AND dokter_id = ? AND status NOT IN ('Dibatalkan', 'Selesai')";
    if ($exclude_janji_id !== null) {
        $query .= " AND id != ?";
    }
    
    $stmt = $conn->prepare($query);
    if ($exclude_janji_id !== null) {
        $stmt->bind_param("sii", $tanggal_janji, $dokter_id, $exclude_janji_id);
    } else {
        $stmt->bind_param("si", $tanggal_janji, $dokter_id);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    $count = $result->fetch_assoc()['count'];
    $stmt->close();

    if ($count >= $limit) {
        return ['available' => false, 'message' => "Slot janji untuk dokter ini pada tanggal tersebut sudah penuh (Maksimal: $limit janji)."];
    }
    return ['available' => true, 'message' => 'Slot tersedia.'];
}


switch ($action) {
    case 'get_doctors':
        // Pastikan hanya user tertentu yang bisa akses ini, atau sesuaikan dengan kebutuhan
        if ($user_role === 'pasien' || $user_role === 'suster' || $user_role === 'dokter') {
            $result = $conn->query("SELECT u.id, COALESCE(sp.nama_lengkap, u.email) as nama_lengkap FROM users u LEFT JOIN staf_profil sp ON u.id = sp.user_id WHERE u.role = 'dokter'");
            $doctors = $result->fetch_all(MYSQLI_ASSOC);
            echo json_encode($doctors);
        } else {
            echo json_encode(['success' => false, 'message' => 'Akses tidak diizinkan.']);
        }
        break;

    case 'add_appointment':
        $input = json_decode(file_get_contents('php://input'), true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            echo json_encode(['success' => false, 'message' => 'Invalid JSON input: ' . json_last_error_msg()]);
            exit;
        }
        
        $pasien_id = $input['pasien_id'] ?? null; // Akan null jika bukan pasien yang login
        $dokter_id = $input['dokter_id'] ?? null;
        $tanggal_janji = $input['tanggal_janji'] ?? null;
        $keluhan_awal = $input['keluhan_awal'] ?? null;

        // Jika user adalah pasien, pasien_id adalah user_id-nya (diambil dari tabel pasien)
        if ($user_role === 'pasien') {
            $pasien_stmt = $conn->prepare("SELECT id FROM pasien WHERE user_id = ?");
            $pasien_stmt->bind_param("i", $user_id);
            $pasien_stmt->execute();
            $pasien_result = $pasien_stmt->get_result();
            if ($pasien_row = $pasien_result->fetch_assoc()) {
                $pasien_id = $pasien_row['id'];
            } else {
                echo json_encode(['success' => false, 'message' => 'Data pasien tidak ditemukan untuk user ini.']);
                exit;
            }
            $pasien_stmt->close();
        } else {
             // Jika bukan pasien (misal suster), pasien_id harus disediakan dari frontend
            if ($pasien_id === null) { // Ini akan terjadi jika form janji pasien digunakan oleh suster tanpa input pasien_id
                echo json_encode(['success' => false, 'message' => 'ID pasien diperlukan untuk membuat janji temu.']);
                exit;
            }
        }

        if (!$pasien_id || !$dokter_id || !$tanggal_janji || !$keluhan_awal) {
            echo json_encode(['success' => false, 'message' => 'Data tidak lengkap. Harap isi semua kolom yang diperlukan.']);
            exit;
        }

        // Cek ketersediaan slot
        $check = check_slot_availability($conn, $tanggal_janji, $dokter_id);
        if (!$check['available']) {
            echo json_encode(['success' => false, 'message' => $check['message']]);
            exit;
        }

        $status = 'Menunggu Konfirmasi';
        $stmt = $conn->prepare("INSERT INTO janji_temu (pasien_id, dokter_id, tanggal_janji, keluhan_awal, status) VALUES (?, ?, ?, ?, ?)");
        // Perbaikan bind_param: dokter_id adalah INT, bukan string
        $stmt->bind_param("iisss", $pasien_id, $dokter_id, $tanggal_janji, $keluhan_awal, $status);
        if ($stmt->execute()) {
            //AWAL KODE PENGIRIMAN EMAIL 

            // ambil data dokter dan pasien untuk isi email
            $nama_pasien_query = $conn->prepare("SELECT nama_lengkap FROM pasien WHERE id = ?");
            $nama_pasien_query->bind_param("i", $pasien_id);
            $nama_pasien_query->execute();
            $nama_pasien = $nama_pasien_query->get_result()->fetch_assoc()['nama_lengkap'] ?? 'Pasien';
            $nama_pasien_query->close();

            $dokter_info_query = $conn->prepare(
                "SELECT COALESCE(sp.nama_lengkap, u.email) as nama_dokter, u.email 
                FROM users u 
                LEFT JOIN staf_profil sp ON u.id = sp.user_id 
                WHERE u.id = ?"
            );
            $dokter_info_query->bind_param("i", $dokter_id);
            $dokter_info_query->execute();
            $dokter_info = $dokter_info_query->get_result()->fetch_assoc();
            $dokter_info_query->close();
            
            // data dokter ditemukan, kirim email
            if ($dokter_info) {
                $mail = new PHPMailer(true);
                try {
                    // setting Server
                    // $mail->SMTPDebug = 2; // Aktifkan kode ini kalo diminta buat debugging detail
                    $mail->isSMTP();
                    $mail->Host       = 'smtp.gmail.com';
                    $mail->SMTPAuth   = true;
                    $mail->Username   = 'willy131103@gmail.com'; // EMAIL GMAIL 
                    $mail->Password   = 'jsedtbsvmoqqoirw'; // APP PASSWORD //iienxvwpvjbyxmkg
                    $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
                    $mail->Port       = 465;

                    // Penerima
                    $mail->setFrom('emailanda@gmail.com', 'Klinik Gigi Tonny Wino'); // Email dan nama pengirim
                    $mail->addAddress($dokter_info['email'], $dokter_info['nama_dokter']); // Email dan nama dokter

                    // Konten Email
                    $mail->isHTML(true);
                    $mail->Subject = 'Notifikasi Janji Temu Baru';
                    $mail->Body    = "
                        <h3>Halo Dr. {$dokter_info['nama_dokter']},</h3>
                        <p>Anda memiliki permintaan janji temu baru yang perlu dikonfirmasi.</p>
                        <hr>
                        <p><strong>Nama Pasien:</strong> {$nama_pasien}</p>
                        <p><strong>Tanggal Janji:</strong> " . date('d F Y', strtotime($tanggal_janji)) . "</p>
                        <p><strong>Keluhan Awal:</strong> {$keluhan_awal}</p>
                        <hr>
                        <p>Silakan login ke sistem untuk mengkonfirmasi atau menjadwalkan ulang janji temu ini.</p>
                        <p>Terima kasih.</p>
                    ";
                    $mail->AltBody = "Halo Dr. {$dokter_info['nama_dokter']}, Anda memiliki permintaan janji temu baru dari {$nama_pasien} pada tanggal {$tanggal_janji} dengan keluhan: {$keluhan_awal}.";

                    $mail->send();
                    $email_status_message = ' dan notifikasi email telah terkirim.';

                } catch (Exception $e) {
                    // Jika email gagal terkirim, jangan hentikan proses, cukup catat pesannya
                    $email_status_message = " namun notifikasi email gagal dikirim. Error: {$mail->ErrorInfo}";
                }
            } else {
                $email_status_message = ' namun data dokter tidak ditemukan untuk pengiriman email.';
            }
            
            // AKHIR KODE PENGIRIMAN EMAIL 
            echo json_encode(['success' => true, 'message' => 'Janji temu berhasil diajukan dan menunggu konfirmasi.']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Gagal mengajukan janji temu: ' . $stmt->error]);
        }
        $stmt->close();
        break;

    case 'get_appointments':
        $start = $_GET['start'] ?? '';
        $end = $_GET['end'] ?? '';

        $query = "SELECT jt.id, jt.tanggal_janji, jt.status, jt.keluhan_awal,
                         p.nama_lengkap as nama_pasien,
                         COALESCE(sp_d.nama_lengkap, u_d.email) as nama_dokter,
                         jt.no_urut, jt.jam_janji
                  FROM janji_temu jt
                  JOIN pasien p ON jt.pasien_id = p.id
                  JOIN users u_d ON jt.dokter_id = u_d.id
                  LEFT JOIN staf_profil sp_d ON u_d.id = sp_d.user_id";
        
        $where_clauses = [];
        $params = [];
        $param_types = '';

        // Filter berdasarkan tanggal jika ada
        if (!empty($start) && !empty($end)) {
            $where_clauses[] = "jt.tanggal_janji BETWEEN ? AND ?";
            $params[] = $start;
            $params[] = $end;
            $param_types .= 'ss';
        }

        // Filter berdasarkan peran pengguna
        if ($user_role === 'pasien') {
            $pasien_id_q = $conn->prepare("SELECT id FROM pasien WHERE user_id = ?");
            $pasien_id_q->bind_param("i", $user_id);
            $pasien_id_q->execute();
            $pasien_res = $pasien_id_q->get_result();
            if ($row_pasien = $pasien_res->fetch_assoc()) {
                $pasien_id_for_query = $row_pasien['id'];
                $where_clauses[] = "jt.pasien_id = ?";
                $params[] = $pasien_id_for_query;
                $param_types .= 'i';
            } else {
                echo json_encode(['success' => false, 'message' => 'Data pasien tidak ditemukan untuk user ini.']);
                exit;
            }
            $pasien_id_q->close();
        } elseif ($user_role === 'dokter') {
            $where_clauses[] = "jt.dokter_id = ?";
            $params[] = $user_id;
            $param_types .= 'i';
        }
        
        if (!empty($where_clauses)) {
            $query .= " WHERE " . implode(" AND ", $where_clauses);
        }
        
        $query .= " ORDER BY jt.tanggal_janji ASC, jt.jam_janji ASC"; // Tambahkan order by
        
        $stmt = $conn->prepare($query);

        if (!empty($params)) {
            $stmt->bind_param($param_types, ...$params);
        }
        
        $stmt->execute();
        $result = $stmt->get_result();
        $events = [];
        while($row = $result->fetch_assoc()) {
            $color = '';
            switch ($row['status']) {
                case 'Dijadwalkan': $color = '#007bff'; break; // Biru
                case 'Menunggu Konfirmasi': $color = '#ffc107'; break; // Kuning
                case 'Selesai': $color = '#28a745'; break; // Hijau
                case 'Dibatalkan': $color = '#6c757d'; break; // Abu-abu
                default: $color = '#17a2b8'; break; // Info
            }

            $events[] = [
                'id' => $row['id'],
                'title' => $row['nama_pasien'] . ' - ' . $row['keluhan_awal'], // Menggunakan keluhan_awal
                'start' => $row['tanggal_janji'], // FullCalendar expects 'start' for date
                'backgroundColor' => $color,
                'borderColor' => $color,
                'extendedProps' => [
                    'status' => $row['status'],
                    'keluhan' => $row['keluhan_awal'],
                    'nama_pasien' => $row['nama_pasien'],
                    'nama_dokter' => $row['nama_dokter'],
                    'no_urut' => $row['no_urut'],
                    'jam_janji' => $row['jam_janji'] ? date('H:i', strtotime($row['jam_janji'])) : null // Format jam
                ]
            ];
        }
        echo json_encode($events);
        $stmt->close();
        break;


        case 'update_appointment_status':
            $input = json_decode(file_get_contents('php://input'), true);

            if (json_last_error() !== JSON_ERROR_NONE) {
                echo json_encode(['success' => false, 'message' => 'Invalid JSON input: ' . json_last_error_msg()]);
                exit;
            }

            $janji_id = $input['id'] ?? null;
            $status = $input['status'] ?? null;

                if (!$janji_id || !$status) {
                    echo json_encode(['success' => false, 'message' => 'Data tidak lengkap. ID atau Status diperlukan.']);
                    exit;
                }

            // kalau yang login adalah pasien, satu-satunya status yang boleh mereka atur adalah "Dibatalkan".
            if ($user_role === 'pasien' && $status !== 'Dibatalkan') {
                echo json_encode(['success' => false, 'message' => 'Pasien hanya diizinkan untuk membatalkan janji temu.']);
                exit;
            }

            $stmt = $conn->prepare("UPDATE janji_temu SET status = ? WHERE id = ?");
            $stmt->bind_param("si", $status, $janji_id);
                if ($stmt->execute()) {
                    echo json_encode(['success' => true, 'message' => 'Status janji temu berhasil diperbarui.']);
                } else {
                    echo json_encode(['success' => false, 'message' => 'Gagal memperbarui status janji temu: ' . $stmt->error]);
                }
            $stmt->close();
            break;

    case 'confirm_appointment':
        if ($user_role !== 'suster' && $user_role !== 'dokter') {
            echo json_encode(['success' => false, 'message' => 'Akses ditolak. Hanya suster atau dokter yang dapat mengkonfirmasi janji.']);
            exit;
        }
        $input = json_decode(file_get_contents('php://input'), true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            echo json_encode(['success' => false, 'message' => 'Invalid JSON input: ' . json_last_error_msg()]);
            exit;
        }

        $janji_id = $input['id'] ?? null;
        $no_urut = $input['no_urut'] ?? null;
        $jam_janji = $input['jam_janji'] ?? null;

        if (!$janji_id || $no_urut === null || $jam_janji === null) {
            echo json_encode(['success' => false, 'message' => 'Data konfirmasi tidak lengkap. ID, nomor urut, dan jam janji diperlukan.']);
            exit;
        }

        // Ambil tanggal janji dan dokter_id untuk validasi slot
        $stmt_check = $conn->prepare("SELECT tanggal_janji, dokter_id FROM janji_temu WHERE id = ?");
        $stmt_check->bind_param("i", $janji_id);
        $stmt_check->execute();
        $res_check = $stmt_check->get_result();
        if ($row_check = $res_check->fetch_assoc()) {
            $tanggal_janji_confirm = $row_check['tanggal_janji'];
            $dokter_id_confirm = $row_check['dokter_id'];
        } else {
            echo json_encode(['success' => false, 'message' => 'Janji temu tidak ditemukan.']);
            exit;
        }
        $stmt_check->close();

        // Cek ketersediaan slot sebelum mengkonfirmasi (eksklusifkan janji yang sedang diupdate)
        $check = check_slot_availability($conn, $tanggal_janji_confirm, $dokter_id_confirm, $janji_id);
        if (!$check['available']) {
             echo json_encode(['success' => false, 'message' => $check['message']]);
             exit;
        }

        $stmt = $conn->prepare("UPDATE janji_temu SET no_urut = ?, jam_janji = ?, status = 'Dijadwalkan' WHERE id = ?");
        $stmt->bind_param("isi", $no_urut, $jam_janji, $janji_id);
        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Janji temu berhasil dikonfirmasi dan dijadwalkan.']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Gagal mengkonfirmasi janji temu: ' . $stmt->error]);
        }
        $stmt->close();
        break;

    case 'delete_appointment':
        if ($user_role !== 'suster' && $user_role !== 'dokter') {
            echo json_encode(['success' => false, 'message' => 'Akses ditolak. Hanya suster atau dokter yang dapat menghapus janji.']);
            exit;
        }
        $janji_id = $_POST['id'] ?? null; // Menggunakan $_POST karena frontend mengirim FormData
        if (!$janji_id) {
            echo json_encode(['success' => false, 'message' => 'ID janji temu tidak ditemukan.']);
            exit;
        }
        $stmt = $conn->prepare("DELETE FROM janji_temu WHERE id = ?");
        $stmt->bind_param("i", $janji_id);
        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Janji temu berhasil dihapus.']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Gagal menghapus janji temu: ' . $stmt->error]);
        }
        $stmt->close();
        break;

    case 'get_pending_appointments':
        if ($user_role !== 'suster' && $user_role !== 'dokter') {
            echo json_encode(['success' => false, 'message' => 'Akses ditolak.']);
            exit;
        }

        $query = "SELECT jt.id, jt.dokter_id, jt.tanggal_janji, jt.keluhan_awal, p.nama_lengkap as nama_pasien,
                         COALESCE(sp_d.nama_lengkap, u_d.email) as nama_dokter
                  FROM janji_temu jt
                  JOIN pasien p ON jt.pasien_id = p.id
                  JOIN users u_d ON jt.dokter_id = u_d.id
                  LEFT JOIN staf_profil sp_d ON u_d.id = sp_d.user_id
                  WHERE jt.status = 'Menunggu Konfirmasi'
                  ORDER BY jt.tanggal_janji ASC";
        $result = $conn->query($query);
        if ($result) {
            $pending_appointments = $result->fetch_all(MYSQLI_ASSOC);
            echo json_encode(['success' => true, 'appointments' => $pending_appointments]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Gagal mengambil janji temu tertunda: ' . $conn->error]);
        }
        break;


    case 'get_next_queue_number':
        $tanggal = $_GET['tanggal'] ?? null;
        $dokter_id = $_GET['dokter_id'] ?? null;

            if (!$tanggal || !$dokter_id) {
                echo json_encode(['success' => false, 'message' => 'Tanggal atau ID Dokter tidak lengkap.']);
                exit;
            }

            // Query untuk mencari nomor urut tertinggi untuk dokter dan tanggal tersebut
        $stmt = $conn->prepare("SELECT MAX(no_urut) as max_urut FROM janji_temu WHERE tanggal_janji = ? AND dokter_id = ?");
        $stmt->bind_param("si", $tanggal, $dokter_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        $stmt->close();

            // kalau belum ada nomor urut, mulai dari 1. kalau dah ada tambah 1.
        $next_number = ($row['max_urut'] === null) ? 1 : $row['max_urut'] + 1;

            echo json_encode(['success' => true, 'next_number' => $next_number]);
        break;

    default:
        echo json_encode(['success' => false, 'message' => 'Aksi tidak valid.']);
        break;
}


$conn->close();
?>