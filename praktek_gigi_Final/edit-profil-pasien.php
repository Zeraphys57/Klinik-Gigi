<?php
session_start();
require 'db_connect.php';

if (!isset($_SESSION["user_id"]) || $_SESSION['role'] !== 'pasien') {
    header("location: login.html");
    exit;
}

$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['role']; // Perlu untuk sidebar
$nama_user = ''; // Variabel kosong untuk nama

// Ambil data pasien saat ini
$stmt = $conn->prepare("SELECT * FROM pasien WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$pasien = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Ambil nama user untuk ditampilkan di navbar (dari tabel pasien)
if ($pasien) {
    $nama_user = $pasien['nama_lengkap'];
} else {
    $nama_user = $_SESSION['username']; // Fallback jika tidak ditemukan di tabel pasien
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Profil Pasien</title>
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
                                <a class="dropdown-item" href="edit-profil-pasien.php">Edit Profil</a>
                                <div class="dropdown-divider"></div>
                                <a class="dropdown-item logout-trigger" href="logout.php">Logout</a>
                            </div>
                        </li>
                    </ul>
                </div>
            </nav>

            <div class="container-fluid p-4">
                <h1 class="mt-4 mb-4">Edit Profil Pasien</h1>

                <div class="card shadow">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0">Informasi Pribadi</h5>
                    </div>
                    <div class="card-body">
                        <?php if ($pasien): ?>
                        <form id="formEditPasien">
                            <input type="hidden" name="user_id" value="<?php echo htmlspecialchars($user_id); ?>">
                            <div class="mb-3">
                                <label class="form-label">Nama Lengkap</label>
                                <input type="text" class="form-control" name="nama_lengkap" value="<?php echo htmlspecialchars($pasien['nama_lengkap']); ?>" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Email</label>
                                <input type="email" class="form-control" name="email" value="<?php echo htmlspecialchars($pasien['email']); ?>" required>
                            </div>
                            <!-- <div class="mb-3">
                                <label class="form-label">Nomor Telepon</label>
                                <input type="text" class="form-control" name="nomor_telepon" value="<?php echo htmlspecialchars($pasien['nomor_telepon']); ?>">
                            </div> -->
                            <div class="mb-3">
                                <label class="form-label">Umur</label>
                                <input type="number" class="form-control" name="umur" value="<?php echo htmlspecialchars($pasien['umur']); ?>" required min="1">
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Pekerjaan</label>
                                <input type="text" class="form-control" name="pekerjaan" value="<?php echo htmlspecialchars($pasien['pekerjaan']); ?>">
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Alamat</label>
                                <textarea class="form-control" name="tempat_tinggal" rows="3"><?php echo htmlspecialchars($pasien['tempat_tinggal']); ?></textarea>
                            </div>
                             <div class="mb-3">
                                <label class="form-label">Alergi</label>
                                <input type="text" class="form-control" name="alergi" value="<?php echo htmlspecialchars($pasien['alergi']); ?>">
                            </div>
                            <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                             <a href="dashboard.php" class="btn btn-secondary">Batal</a>
                        </form>
                        <?php else: ?>
                            <div class="alert alert-danger" role="alert">
                                Data profil pasien tidak ditemukan.
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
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
        });

        document.getElementById('formEditPasien').addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            fetch('api_edit_profil.php?role=pasien', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                alert(data.message);
                if(data.success) {
                    window.location.href = 'dashboard.php';
                }
            });
        });
    </script>
</body>
</html>