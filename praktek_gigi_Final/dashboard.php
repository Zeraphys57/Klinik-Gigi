<?php
session_start();
require 'db_connect.php';

if (!isset($_SESSION["user_id"])) {
    header("location: login.html");
    exit;
}

$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['role'];
$nama_user = ''; 

// Ambil nama user untuk ditampilkan di navbar
if ($user_role === 'pasien') {
    $stmt = $conn->prepare("SELECT nama_lengkap FROM pasien WHERE user_id = ?");
} else { // Untuk suster dan dokter
    $stmt = $conn->prepare("SELECT nama_lengkap FROM staf_profil WHERE user_id = ?");
}
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
if ($row = $result->fetch_assoc()) {
    $nama_user = $row['nama_lengkap'];
} else {
    $nama_user = $_SESSION['username'];
}
$stmt->close();

// Data Statistik untuk Staf (tetap sama)
$total_pasien = 0;
$total_janji_hari_ini = 0;
$total_rekam_medis = 0;
if ($user_role !== 'pasien') {
    $total_pasien = $conn->query("SELECT COUNT(*) as c FROM pasien")->fetch_assoc()['c'];
    $total_janji_hari_ini_stmt = $conn->prepare("SELECT COUNT(*) as c FROM janji_temu WHERE tanggal_janji = CURDATE() AND status IN ('Dijadwalkan', 'Menunggu Konfirmasi')");
    $total_janji_hari_ini_stmt->execute();
    $total_janji_hari_ini = $total_janji_hari_ini_stmt->get_result()->fetch_assoc()['c'];
    $total_janji_hari_ini_stmt->close();
    $total_rekam_medis = $conn->query("SELECT COUNT(*) as c FROM rekam_medis")->fetch_assoc()['c'];
}

// --- BARU: Riwayat Kunjungan Pasien (hanya untuk role pasien) ---
$riwayat_janji_temu = [];
if ($user_role === 'pasien') {
    // Dapatkan pasien_id dari user_id
    $pasien_id = null;
    $stmt_pasien = $conn->prepare("SELECT id FROM pasien WHERE user_id = ?");
    $stmt_pasien->bind_param("i", $user_id);
    $stmt_pasien->execute();
    $result_pasien = $stmt_pasien->get_result();
    if ($row_pasien = $result_pasien->fetch_assoc()) {
        $pasien_id = $row_pasien['id'];
    }
    $stmt_pasien->close();

    if ($pasien_id) {
        $query_riwayat = "
            SELECT 
                jt.tanggal_janji, 
                jt.jam_janji, 
                jt.keluhan_awal, 
                jt.status,
                u.email as nama_dokter 
            FROM janji_temu jt
            JOIN users u ON jt.dokter_id = u.id
            WHERE jt.pasien_id = ? 
            ORDER BY jt.tanggal_janji DESC, jt.jam_janji DESC
            LIMIT 5"; // Ambil 5 baris terakhir

        $stmt_riwayat = $conn->prepare($query_riwayat);
        $stmt_riwayat->bind_param("i", $pasien_id);
        $stmt_riwayat->execute();
        $result_riwayat = $stmt_riwayat->get_result();
        while($row_riwayat = $result_riwayat->fetch_assoc()) {
            $riwayat_janji_temu[] = $row_riwayat;
        }
        $stmt_riwayat->close();
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Klinik Gigi</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        body {
            overflow-x: hidden;
            background-color: #f8f9fa;
        }
        #wrapper {
            display: flex;
        }
        /* Sidebar selalu terlihat, tidak ada margin negatif */
        #sidebar-wrapper {
            min-height: 100vh;
            width: 15rem; /* Lebar tetap */
            background-color: #343a40; /* Background sidebar hitam gelap */
            transition: none; /* Hapus transisi jika tidak ada toggle */
            flex-shrink: 0; /* Pastikan sidebar tidak mengecil */
        }
        #sidebar-wrapper .sidebar-heading {
            padding: 0.875rem 1.25rem;
            font-size: 1.2rem;
            color: #fff; /* Pastikan teks heading putih */
            border-bottom: 1px solid rgba(255,255,255,.1); /* Garis bawah tipis untuk heading */
        }
        #sidebar-wrapper .list-group {
            width: 15rem;
        }
        #page-content-wrapper {
            min-width: calc(100vw - 15rem); /* Sesuaikan lebar konten dengan sidebar */
            width: 100%;
            padding-left: 0; /* Pastikan tidak ada padding kiri tambahan */
        }
        
        /* --- Styling untuk Sidebar Menu Items --- */
        #sidebar-wrapper .list-group-item {
            border: none; /* Hapus border antar item */
            border-radius: 0; /* Hapus border-radius */
            color: #f8f9fa; /* Warna teks putih keabu-abuan */
            background-color: #343a40; /* Warna background gelap */
            padding: 1rem 1.5rem; /* Padding yang konsisten */
            transition: background-color 0.2s ease, color 0.2s ease; /* Transisi hover */
            font-size: 1.1em; /* Ukuran font sedikit lebih besar */
        }
        #sidebar-wrapper .list-group-item:hover {
            background-color: #495057; /* Warna lebih terang saat hover */
            color: #fff;
        }
        #sidebar-wrapper .list-group-item.active {
            background-color: #007bff; /* Warna aktif biru */
            color: #fff;
            font-weight: bold; /* Teks aktif lebih tebal */
        }
        #sidebar-wrapper .list-group-item i {
            margin-right: 0.75rem; /* Jarak ikon dengan teks */
            width: 1.25rem; /* Lebar tetap untuk ikon agar rata */
            text-align: center;
        }

        /* --- Styling untuk Navbar --- */
        .navbar {
            background-color: #fff;
            border-bottom: 1px solid #dee2e6;
            padding: 0.5rem 1rem; /* Sesuaikan padding navbar */
            box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075); /* Sedikit shadow */
        }
        .navbar-brand {
            color: #343a40;
            font-weight: bold;
            padding-left: 1rem; /* Padding agar tidak terlalu mepet kiri */
        }
        /* Untuk dropdown nama user */
        .nav-item.dropdown .nav-link {
            color: #343a40 !important;
            font-weight: bold;
        }
        .dropdown-menu {
            border: none;
            box-shadow: 0 0.5rem 1rem rgba(0,0,0,.15);
        }
        .dropdown-item {
            color: #343a40;
        }
        .dropdown-item:hover {
            background-color: #f8f9fa;
            color: #007bff;
        }
        
        /* Statistik Cards */
        .statistic-card {
            background-color: #fff;
            border-radius: 0.5rem;
            box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
            padding: 1.5rem;
            text-align: center;
            margin-bottom: 1.5rem;
        }
        .statistic-card .icon {
            font-size: 2.5rem;
            color: #007bff;
            margin-bottom: 0.5rem;
        }
        .statistic-card .value {
            font-size: 2rem;
            font-weight: bold;
            color: #343a40;
        }
        .statistic-card .label {
            font-size: 1rem;
            color: #6c757d;
        }

        .riwayat-scrollable {
            max-height: 400px; 
            overflow-y: auto;
        }
    </style>
</head>
<body>
    <div class="d-flex" id="wrapper">
        <?php include 'sidebar.php'; ?>

        <div id="page-content-wrapper">
            <nav class="navbar navbar-expand-lg navbar-light bg-light border-bottom">
                <div class="collapse navbar-collapse" id="navbarSupportedContent">
                    <ul class="navbar-nav ms-auto mt-2 mt-lg-0">
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                                <?php echo htmlspecialchars($nama_user); ?>
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="navbarDropdown">
                                <li><a class="dropdown-item logout-trigger" href="logout.php">Logout</a></li>
                            </ul>
                        </li>
                    </ul>
                </div>
            </nav>

            <div class="container-fluid py-4">
                <h1 class="mb-4">Dashboard <?php echo ucfirst($user_role); ?></h1>

                <?php if ($user_role !== 'pasien'): ?>
                <div class="row">
                    <div class="col-lg-4 col-md-6">
                        <div class="statistic-card">
                            <div class="icon"><i class="fas fa-users"></i></div>
                            <div class="value"><?php echo $total_pasien; ?></div>
                            <div class="label">Total Pasien</div>
                        </div>
                    </div>
                    <div class="col-lg-4 col-md-6">
                        <div class="statistic-card">
                            <div class="icon"><i class="fas fa-calendar-check"></i></div>
                            <div class="value"><?php echo $total_janji_hari_ini; ?></div>
                            <div class="label">Janji Temu Hari Ini</div>
                        </div>
                    </div>
                    <div class="col-lg-4 col-md-6">
                        <div class="statistic-card">
                            <div class="icon"><i class="fas fa-notes-medical"></i></div>
                            <div class="value"><?php echo $total_rekam_medis; ?></div>
                            <div class="label">Rekam Medis Tercatat</div>
                        </div>
                    </div>
                </div>

                <div class="card mb-4">
                    <div class="card-header">
                        Cari Pasien (Untuk Rekam Medis)
                    </div>
                    <div class="card-body">
                        <div class="input-group mb-3">
                            <input type="text" id="searchInput" class="form-control" placeholder="Cari pasien berdasarkan nama..." aria-label="Cari pasien">
                            <button class="btn btn-outline-secondary" type="button" id="searchButton"><i class="fas fa-search"></i></button>
                        </div>
                        <div class="table-responsive riwayat-scrollable">
                            <table class="table table-striped table-hover">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Nama Lengkap</th>
                                        <th>Umur</th>
                                        <th>Tempat Tinggal</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody id="pasienListBody">
                                    <tr><td colspan="5" class="text-center">Silakan cari pasien.</td></tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <?php if ($user_role === 'pasien'): ?>
                <div class="card mb-4">
                    <div class="card-header">
                        Riwayat Kunjungan Terakhir Anda
                    </div>
                    <div class="card-body">
                        <?php if (!empty($riwayat_janji_temu)): ?>
                        <div class="table-responsive riwayat-scrollable">
                            <table class="table table-striped table-hover">
                                <thead>
                                    <tr>
                                        <th>Tanggal Kunjungan</th>
                                        <th>Jam</th>
                                        <th>Dokter</th>
                                        <th>Keluhan Awal</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($riwayat_janji_temu as $janji): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars(date('d F Y', strtotime($janji['tanggal_janji']))); ?></td>
                                        <td><?php echo htmlspecialchars($janji['jam_janji'] ?? 'Belum Dijadwalkan'); ?></td>
                                        <td><?php echo htmlspecialchars($janji['nama_dokter'] ?? 'N/A'); ?></td>
                                        <td><?php echo htmlspecialchars($janji['keluhan_awal']); ?></td>
                                        <td>
                                            <span class="badge 
                                                <?php
                                                    switch ($janji['status']) {
                                                        case 'Dijadwalkan': echo 'bg-primary'; break;
                                                        case 'Menunggu Konfirmasi': echo 'bg-warning text-dark'; break;
                                                        case 'Selesai': echo 'bg-success'; break;
                                                        case 'Dibatalkan': echo 'bg-secondary'; break;
                                                        default: echo 'bg-info'; break;
                                                    }
                                                ?>">
                                                <?php echo htmlspecialchars($janji['status']); ?>
                                            </span>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php else: ?>
                        <p class="text-center">Anda belum memiliki riwayat kunjungan.</p>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endif; ?>

            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const semuaTombolLogout = document.querySelectorAll('.logout-trigger');
                semuaTombolLogout.forEach(function(tombol) {
                    tombol.addEventListener('click', function(event) {
                        // 1. Mencegah link langsung berjalan
                        event.preventDefault();
                        
                        // 2. Tampilkan kotak konfirmasi
                        if (confirm('Apakah Anda yakin ingin keluar?')) {
                            // 3. Jika user klik "OK", arahkan ke halaman logout
                            window.location.href = this.href;
                        }
                    });
                });
        const userRole = "<?php echo $user_role; ?>";

        // JavaScript untuk fungsionalitas pencarian pasien (Hanya untuk staf)
        <?php if ($user_role !== 'pasien'): ?>
            const searchInput = document.getElementById('searchInput');
            const searchButton = document.getElementById('searchButton');
            const pasienListBody = document.getElementById('pasienListBody');
            const API_URL_REKAM_MEDIS = 'api_rekam_medis.php'; // Pastikan ini sudah didefinisikan
            

            function fetchPasien(query = '') {
                fetch(`${API_URL_REKAM_MEDIS}?action=search_pasien&query=${query}`)
                    .then(response => response.json())
                    .then(data => {
                        pasienListBody.innerHTML = ''; 
                        if (data.length > 0) {
                            data.forEach(pasien => {
                                const row = `
                                <tr>
                                    <td>${pasien.id}</td>
                                    <td>${pasien.nama_lengkap}</td>
                                    <td>${pasien.umur}</td>
                                    <td>${pasien.tempat_tinggal}</td>
                                    <td>
                                        <a href="rekam-medis.php?pasien_id=${pasien.id}" class="btn btn-sm btn-primary"><i class="fas fa-notes-medical me-1"></i>Rekam Medis</a>
                                    </td>
                                </tr>`;
                                pasienListBody.innerHTML += row;
                            });
                        } else {
                            pasienListBody.innerHTML = '<tr><td colspan="5" class="text-center">Pasien tidak ditemukan.</td></tr>';
                        }
                    })
                    .catch(error => {
                        console.error('Error searching pasien:', error);
                        pasienListBody.innerHTML = '<tr><td colspan="5" class="text-center text-danger">Terjadi kesalahan saat mencari pasien.</td></tr>';
                    });
            }
            searchInput.addEventListener('input', () => fetchPasien(searchInput.value)); // Gunakan 'input' agar real-time search
            searchButton.addEventListener('click', () => fetchPasien(searchInput.value));
            // Panggil sekali saat dimuat untuk menampilkan semua pasien awal (jika diinginkan)
            // fetchPasien(''); 
        <?php endif; ?>
    });
    </script>
</body>
</html>