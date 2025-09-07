<?php
session_start();
require 'db_connect.php';

// Pastikan hanya staf yang bisa mengakses
if (!isset($_SESSION["user_id"]) || $_SESSION['role'] === 'pasien') {
    header("location: login.html");
    exit;
}

// Ambil ID pasien dari URL, defaultnya 0 jika tidak ada
$pasien_id = isset($_GET['pasien_id']) ? (int)$_GET['pasien_id'] : 0;

// ID 0 atau kurang dari 0 dianggap tidak valid
if ($pasien_id <= 0) {
    die("ID Pasien tidak valid atau tidak diberikan.");
}

// Ambil semua data pasien dari database berdasarkan ID
$stmt = $conn->prepare("SELECT p.*, u.email FROM pasien p JOIN users u ON p.user_id = u.id WHERE p.id = ?");
$stmt->bind_param("i", $pasien_id);
$stmt->execute();
$pasien = $stmt->get_result()->fetch_assoc();
$stmt->close();


if (!$pasien) {
    // Anda bisa membuat halaman error yang lebih baik
    die("ERROR: Data pasien dengan ID " . htmlspecialchars($pasien_id) . " tidak ditemukan.");
}

$user_role = $_SESSION['role'];
$user_id = $_SESSION['user_id']; // Diperlukan untuk sidebar
$nama_user = ''; // Variabel kosong untuk nama di navbar

// Ambil nama user untuk ditampilkan di navbar
$stmt_user_navbar = $conn->prepare("SELECT nama_lengkap FROM staf_profil WHERE user_id = ?");
$stmt_user_navbar->bind_param("i", $user_id);
$stmt_user_navbar->execute();
$result_user_navbar = $stmt_user_navbar->get_result();
if ($row_user_navbar = $result_user_navbar->fetch_assoc()) {
    $nama_user = $row_user_navbar['nama_lengkap'];
} else {
    $nama_user = $_SESSION['username'];
}
$stmt_user_navbar->close();

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Pasien - <?php echo htmlspecialchars($pasien['nama_lengkap']); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="css/style-dashboard.css">
</head>
<body>
    <div class="d-flex" id="wrapper">
        <?php include 'sidebar.php'; ?>
        <div id="page-content-wrapper">
            <nav class="navbar navbar-expand-lg navbar-light bg-light border-bottom">
                <button class="btn btn-primary" id="menu-toggle"><i class="fas fa-bars"></i></button>
                <div class="collapse navbar-collapse" id="navbarSupportedContent">
                    <ul class="navbar-nav ms-auto mt-2 mt-lg-0">
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                <i class="fas fa-user-circle me-2"></i>
                                <?php echo htmlspecialchars($nama_user); ?>
                            </a>
                            <div class="dropdown-menu dropdown-menu-end" aria-labelledby="navbarDropdown">
                                <a class="dropdown-item" href="#" data-bs-toggle="modal" data-bs-target="#editProfileModal">Edit Profil</a>
                                <div class="dropdown-divider"></div>
                                <a class="dropdown-item logout-trigger" href="logout.php">Logout</a>
                            </div>
                        </li>
                    </ul>
                </div>
            </nav>

            <div class="container-fluid p-4">
                <h1 class="mt-4 mb-4">Detail Pasien: <?php echo htmlspecialchars($pasien['nama_lengkap']); ?></h1>

                <div class="card shadow mb-4">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0">Informasi Pasien</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <p><strong>ID Pasien:</strong> <?php echo htmlspecialchars($pasien['id']); ?></p>
                                <p><strong>Nama Lengkap:</strong> <?php echo htmlspecialchars($pasien['nama_lengkap']); ?></p>
                                <p><strong>Email:</strong> <?php echo htmlspecialchars($pasien['email']); ?></p>
                                <p><strong>Nomor Telepon:</strong> <?php echo htmlspecialchars($pasien['nomor_telepon'] ?: '-'); ?></p>
                            </div>
                            <div class="col-md-6">
                                <p><strong>Umur:</strong> <?php echo htmlspecialchars($pasien['umur']); ?> Tahun</p>
                                <p><strong>Pekerjaan:</strong> <?php echo htmlspecialchars($pasien['pekerjaan'] ?: '-'); ?></p>
                                <p><strong>Alergi:</strong> <?php echo htmlspecialchars($pasien['alergi'] ?: '-'); ?></p>
                                <p><strong>Terdaftar Sejak:</strong> <?php echo (new DateTime($pasien['tanggal_mulai_berobat']))->format('d F Y'); ?></p>
                            </div>
                            <div class="col-12 mt-3">
                                <p><strong>Alamat:</strong></p>
                                <p><?php echo nl2br(htmlspecialchars($pasien['tempat_tinggal'])); ?></p>
                            </div>
                        </div>
                    </div>
                    <div class="card-footer">
                        <a href="rekam-medis.php?pasien_id=<?php echo $pasien['id']; ?>" class="btn btn-success">
                            <i class="fas fa-notes-medical me-2"></i>Lihat Riwayat Rekam Medis
                        </a>
                        <button type="button" class="btn btn-danger ms-2" onclick="konfirmasiHapusPasien(<?php echo $pasien['user_id']; ?>, '<?php echo htmlspecialchars($pasien['nama_lengkap'], ENT_QUOTES); ?>')">
                            <i class="fas fa-trash-alt me-2"></i>Hapus Pasien
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php
    // Ambil data staf untuk modal edit profil
    $staf_nama_lengkap = '';
    $staf_nomor_telepon = '';
    $stmt_staf = $conn->prepare("SELECT nama_lengkap, nomor_telepon FROM staf_profil WHERE user_id = ?");
    $stmt_staf->bind_param("i", $user_id);
    $stmt_staf->execute();
    $result_staf = $stmt_staf->get_result();
    if ($row_staf = $result_staf->fetch_assoc()) {
        $staf_nama_lengkap = $row_staf['nama_lengkap'];
        $staf_nomor_telepon = $row_staf['nomor_telepon'];
    }
    $stmt_staf->close();
    ?>
    <div class="modal fade" id="editProfileModal" tabindex="-1" aria-labelledby="editProfileModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="editProfileModalLabel">Edit Profil Staf</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="formEditStaf">
                    <div class="modal-body">
                        <input type="hidden" name="user_id" value="<?php echo htmlspecialchars($user_id); ?>">
                        <div class="mb-3">
                            <label for="namaLengkap" class="form-label">Nama Lengkap</label>
                            <input type="text" class="form-control" id="namaLengkap" name="nama_lengkap" value="<?php echo htmlspecialchars($staf_nama_lengkap); ?>" required>
                        </div>
                        <div class="mb-3">
                            <label for="nomorTelepon" class="form-label">Nomor Telepon</label>
                            <input type="text" class="form-control" id="nomorTelepon" name="nomor_telepon" value="<?php echo htmlspecialchars($staf_nomor_telepon); ?>" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>


    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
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


            var sidebarToggle = document.getElementById('menu-toggle');
            if (sidebarToggle) {
                sidebarToggle.addEventListener('click', function(e) {
                    e.preventDefault();
                    document.getElementById('wrapper').classList.toggle('toggled');
                });
            }

             // Fungsi konfirmasi hapus pasien
            window.konfirmasiHapusPasien = function(userId, namaLengkap) {
                if (confirm(`Anda yakin ingin menghapus pasien ${namaLengkap}? Semua data terkait (janji temu, rekam medis) akan ikut terhapus.`)) {
                    window.location.href = `hapus_pasien.php?user_id=${userId}`;
                }
            };

            // --- Skrip untuk modal edit profil staf ---
            const formEditStaf = document.getElementById('formEditStaf');
            if(formEditStaf) {
                formEditStaf.addEventListener('submit', function(e) {
                    e.preventDefault();
                    const formData = new FormData(this);
                    fetch('api_edit_profil.php?role=staf', {
                        method: 'POST',
                        body: formData
                    })
                    .then(response => response.json())
                    .then(data => {
                        alert(data.message);
                        if(data.success) {
                            window.location.reload();
                        }
                    });
                });
            }
        });
    </script>
</body>
</html>