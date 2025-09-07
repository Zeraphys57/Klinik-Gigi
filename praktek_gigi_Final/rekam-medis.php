<?php
session_start();
require 'db_connect.php';

$pasien_id_dari_url = null;
if (isset($_GET['pasien_id']) && is_numeric($_GET['pasien_id'])) {
    $pasien_id_dari_url = intval($_GET['pasien_id']);
}

if (!isset($_SESSION["user_id"]) || $_SESSION['role'] === 'pasien') {
    header("location: login.html");
    exit;
}
$user_role = $_SESSION['role'];
$user_id = $_SESSION['user_id'];
$nama_user = ''; // Variabel kosong untuk nama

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
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rekam Medis Pasien - Klinik Gigi</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="css/style-dashboard.css">
    <style>
        .tooth { width: 30px; height: 30px; border: 1px solid #ccc; display: inline-flex; justify-content: center; align-items: center; margin: 2px; cursor: pointer; border-radius: 5px; font-size: 0.8em; transition: all 0.2s; }
        .tooth.selected { background-color: #007bff; color: white; border-color: #007bff; }
        .tooth.problematic { background-color: #dc3545; color: white; border-color: #dc3545; }
        .tooth:hover:not(.problematic) { background-color: #e2e6ea; }
        .dental-quadrant { display: flex; flex-wrap: wrap; justify-content: center; margin-bottom: 10px; }
        .quadrant-title { width: 100%; text-align: center; font-weight: bold; margin-bottom: 5px; color: #555; }
        .dental-chart-row { display: flex; justify-content: center; margin-bottom: 10px; }
    </style>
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
                            <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown">
                                <i class="fas fa-user-circle me-2"></i><?php echo htmlspecialchars($nama_user); ?>
                            </a>
                            <div class="dropdown-menu dropdown-menu-end" aria-labelledby="navbarDropdown">
                                <a class="dropdown-item logout-trigger" href="logout.php">Logout</a>
                            </div>
                        </li>
                    </ul>
                </div>
            </nav>

            <div class="container-fluid p-4">
                <h1 class="mt-4 mb-4">Rekam Medis Pasien</h1>
                <div class="card shadow mb-4">
                    <div class="card-header bg-primary text-white"><h5 class="mb-0">Pencarian Pasien</h5></div>
                    <div class="card-body">
                        <div class="input-group mb-3">
                            <input type="text" id="searchInput" class="form-control" placeholder="Cari pasien berdasarkan ID atau Nama...">
                            <button class="btn btn-primary" type="button" id="searchButton"><i class="fas fa-search me-2"></i>Cari</button>
                        </div>
                        <div id="patientSearchResults" class="list-group"></div>
                    </div>
                </div>

                <div class="card shadow mb-4">
                    <div class="card-header bg-info text-white"><h5 class="mb-0">Detail Pasien Terpilih</h5></div>
                    <div class="card-body" id="selectedPatientDetails"><p class="text-muted">Pilih pasien dari hasil pencarian di atas.</p></div>
                </div>

                <div class="card shadow">
                    <div class="card-header bg-success txt-white d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">Riwayat Rekam Medis</h5>
                        <!-- <button class="btn btn-light btn-sm" data-bs-toggle="modal" data-bs-target="#rekamMedisModal" id="addRekamMedisBtn"><i class="fas fa-plus me-2"></i>Tambah Rekam Medis</button> -->
                        <button class="btn btn-light btn-sm" id="addRekamMedisBtn"><i class="fas fa-plus me-2"></i>Tambah Rekam Medis</button>
                    </div>
                    <div class="card-body">
                        <div id="medicalRecordsList"><p class="text-muted text-center">Riwayat akan dimuat setelah pasien dipilih.</p></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="modal fade" id="rekamMedisModal" tabindex="-1" aria-labelledby="rekamMedisModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="rekamMedisModalLabel">Tambah Rekam Medis</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="formRekamMedis" enctype="multipart/form-data">
                    <input type="hidden" id="rmId" name="id">
                    <input type="hidden" id="rmPasienId" name="pasien_id">
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="tanggalBerobat" class="form-label">Tanggal Berobat</label>
                                <input type="date" class="form-control" id="tanggalBerobat" name="tanggal_berobat" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="dokterRMId" class="form-label">Dokter yang Menangani</label>
                                <select class="form-select" id="dokterRMId" name="dokter_id" required>
                                    <option value="">-- Pilih Dokter --</option>
                                </select>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="keluhan" class="form-label">Keluhan</label>
                            <textarea class="form-control" id="keluhan" name="keluhan" rows="3" required></textarea>
                        </div>
                        <div class="mb-3">
                            <label for="diagnosa" class="form-label">Diagnosa</label>
                            <textarea class="form-control" id="diagnosa" name="diagnosa" rows="3" required></textarea>
                        </div>
                        <div class="mb-3">
                            <label for="pengobatan" class="form-label">Pengobatan</label>
                            <textarea class="form-control" id="pengobatan" name="pengobatan" rows="3" required></textarea>
                        </div>
                        <div class="mb-3">
                            <label for="resepObat" class="form-label">Resep Obat</label>
                            <textarea class="form-control" id="resepObat" name="resep_obat" rows="3"></textarea>
                        </div>
                        <div id="foto-preview-container" class="mb-3 d-none">
                            <label class="form-label">Foto Saat Ini:</label>
                            <div>
                                <a id="foto-preview-link" href="" target="_blank">
                                    <img id="foto-preview-img" src="" alt="Foto Rekam Medis" class="img-fluid rounded" style="max-height: 200px;">
                                </a>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="foto" class="form-label">Upload Foto</label>
                            <input class="form-control" type="file" id="foto" name="foto" accept="image/png, image/jpeg">
                        </div>


                        <h6 class="mt-4">Peta Gigi</h6>
                        <div id="dental-chart-container" class="border p-3 rounded mb-3 red">
                            </div>
                        <p class="mt-2 mb-0"><small>Klik gigi untuk menandai. Gigi yang pernah bermasalah berwarna merah.</small></p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary">Simpan Rekam Medis</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    document.addEventListener('DOMContentLoaded', function() {

        console.log("--- PROSES DEBUG DIMULAI ---");
            const idPasienDariPHP = <?php echo json_encode($pasien_id_dari_url); ?>;
            console.log("ID Pasien yang diterima dari URL:", idPasienDariPHP);
            if (!idPasienDariPHP) {
                console.log("KESIMPULAN: Tidak ada ID yang diterima, skrip tidak akan memuat data otomatis.");
        }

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

        // Toggle sidebar
        var sidebarToggle = document.getElementById('menu-toggle');
        if (sidebarToggle) {
            sidebarToggle.addEventListener('click', function(e) {
                e.preventDefault();
                document.getElementById('wrapper').classList.toggle('toggled');
            });
        }

        const API_URL = 'api_rekam_medis.php';
        let pasienSaatIni = null;

        const searchInput = document.getElementById('searchInput');
        const searchButton = document.getElementById('searchButton');
        const patientSearchResults = document.getElementById('patientSearchResults');
        const selectedPatientDetails = document.getElementById('selectedPatientDetails');
        const medicalRecordsList = document.getElementById('medicalRecordsList');
        const addRekamMedisBtn = document.getElementById('addRekamMedisBtn');
        const rekamMedisModal = new bootstrap.Modal(document.getElementById('rekamMedisModal'));
        const formRekamMedis = document.getElementById('formRekamMedis');
        const dokterRMSelect = document.getElementById('dokterRMId');
        const dentalChartContainer = document.getElementById('dental-chart-container');
            dentalChartContainer.addEventListener('click', e => {
                const tooth = e.target;
                if (tooth.classList.contains('tooth')) {
                    tooth.classList.toggle('selected');
                }
            });
        const rekamMedisModalEl = document.getElementById('rekamMedisModal');
        addRekamMedisBtn.addEventListener('click', function() {
            if (!pasienSaatIni) {
                alert('Silakan pilih pasien terlebih dahulu.');
                return;
            }
            resetFormRekamMedis(); // 1. Form di-reset menjadi kosong DI SINI.
            rekamMedisModal.show(); // 2. Baru modal yang sudah kosong itu ditampilkan.
        });

        const pasienIdDariUrl = <?php echo json_encode($pasien_id_dari_url); ?>;
            if (pasienIdDariUrl) {
                // Menggunakan action=get_pasien_detail untuk mengambil data spesifik berdasarkan ID
                fetch(`${API_URL}?action=get_pasien_detail&pasien_id=${pasienIdDariUrl}`)
                    .then(response => response.json())
                    .then(result => {
                        // Respon dari API ini adalah objek {success: true, data: {...}}
                        if (result.success && result.data) {
                            // Panggil fungsi pilihPasien dengan data pasien yang benar
                            pilihPasien(result.data);
                        } else {
                            console.error('Gagal memuat data:', result.message);
                            alert('Gagal memuat data: Pasien dengan ID yang diberikan tidak ditemukan.');
                        }
                    })
                    .catch(error => {
                        console.error('Error fetching patient details:', error);
                    });
            }
//============================================================================================================================================

        function generateDentalChart() {
            const quadrants = {
                'Atas Kanan (10)': [18, 17, 16, 15, 14, 13, 12, 11],
                'Atas Kiri (20)': [21, 22, 23, 24, 25, 26, 27, 28],
                'Bawah Kiri (30)': [31, 32, 33, 34, 35, 36, 37, 38],
                'Bawah Kanan (40)': [48, 47, 46, 45, 44, 43, 42, 41]
            };
            let html = '';
            for (const title in quadrants) {
                html += `<div class="dental-chart-row"><div class="dental-quadrant"><div class="quadrant-title">${title}</div>`;
                quadrants[title].forEach(toothNum => {
                    html += `
                        <div class="d-inline-block text-center">
                            <label for="tooth-${toothNum}" class="tooth" data-tooth-num="${toothNum}">${toothNum}</label>
                            <input type="checkbox" name="gigi_bermasalah[]" value="${toothNum}" id="tooth-${toothNum}" class="d-none tooth-checkbox">
                        </div>`;
                });
                html += `</div></div>`;
            }
            dentalChartContainer.innerHTML = html;
        }

        function muatDokter() {
            fetch(`${API_URL}?action=get_doctors`)
                .then(response => response.json())
                .then(data => {
                    dokterRMSelect.innerHTML = '<option value="">-- Pilih Dokter --</option>';
                    // API ini dari file asli tidak mengembalikan 'success', langsung array
                    data.forEach(dokter => {
                        const option = document.createElement('option');
                        option.value = dokter.id;
                        option.textContent = dokter.nama_lengkap;
                        dokterRMSelect.appendChild(option);
                    });
                })
                .catch(error => console.error('Error loading doctors:', error));
        }

        function loadProblematicTeeth(pasienId) {
            fetch(`${API_URL}?action=get_all_problematic_teeth&pasien_id=${pasienId}`)
            .then(response => response.json())
            .then(data => {
                // Bersihkan semua tanda dan popover lama terlebih dahulu
                document.querySelectorAll('.tooth').forEach(gigi => {
                    gigi.classList.remove('problematic');
                    const popover = bootstrap.Popover.getInstance(gigi);
                    if (popover) {
                        popover.dispose();
                    }
                    // Hapus atribut bootstrap secara manual
                    gigi.removeAttribute('data-bs-toggle');
                    gigi.removeAttribute('data-bs-trigger');
                    gigi.removeAttribute('data-bs-title');
                    gigi.removeAttribute('data-bs-content');
                });

                // Jika ada data gigi, proses dan tambahkan popover
                if (data.success && Object.keys(data.teeth).length > 0) {
                    for (const toothNum in data.teeth) {
                        const toothElement = document.querySelector(`.tooth[data-tooth-num="${toothNum}"]`);
                        if (toothElement) {
                            toothElement.classList.add('problematic');

                            // Tambahkan atribut yang dibutuhkan oleh Bootstrap Popover
                            toothElement.setAttribute('data-bs-toggle', 'popover');
                            toothElement.setAttribute('data-bs-trigger', 'hover');
                            toothElement.setAttribute('data-bs-title', `Riwayat Gigi #${toothNum}`);
                            toothElement.setAttribute('data-bs-content', data.teeth[toothNum]);
                        }
                    }
                }

                // Inisialisasi (aktifkan) semua popover yang baru ditambahkan
                const popoverTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="popover"]'));
                popoverTriggerList.map(function (popoverTriggerEl) {
                    return new bootstrap.Popover(popoverTriggerEl);
                });
            })
            .catch(error => console.error('Error loading problematic teeth:', error));
        }

        function cariPasien() {
            const query = searchInput.value;
            if (query.length < 2) return;
            fetch(`${API_URL}?action=search_pasien&query=${query}`)
                .then(response => response.json())
                .then(data => {
                    patientSearchResults.innerHTML = '';
                    if (data.length > 0) {
                        data.forEach(pasien => {
                            const a = document.createElement('a');
                            a.href = "#";
                            a.classList.add('list-group-item', 'list-group-item-action');
                            a.innerHTML = `<strong>${pasien.nama_lengkap}</strong> (ID: ${pasien.id})`;
                            a.addEventListener('click', e => {
                                e.preventDefault();
                                pilihPasien(pasien);
                            });
                            patientSearchResults.appendChild(a);
                        });
                    } else {
                        patientSearchResults.innerHTML = '<div class="list-group-item">Tidak ada pasien ditemukan.</div>';
                    }
                });
        }
        searchButton.addEventListener('click', cariPasien);
        searchInput.addEventListener('keyup', (e) => { if(e.key === "Enter") cariPasien(); });

        function pilihPasien(pasien) {
            pasienSaatIni = pasien;
            selectedPatientDetails.innerHTML = `<p><strong>ID Pasien:</strong> ${pasien.id}</p><p><strong>Nama:</strong> ${pasien.nama_lengkap}</p>`;
            document.getElementById('rmPasienId').value = pasien.id;
            loadMedicalRecords(pasien.id);

             loadProblematicTeeth(pasien.id);
        }

        function loadMedicalRecords(pasienId) {
            fetch(`${API_URL}?action=get_records&pasien_id=${pasienId}`)
                .then(res => res.json())
                .then(data => {
                    medicalRecordsList.innerHTML = '';
                    if (data.success && data.records.length > 0) {
                        // Ambil role user yang sedang login dari PHP
                        const userRole = "<?php echo $user_role; ?>"; 

                        data.records.forEach(record => {
                            const card = document.createElement('div');
                            card.className = 'card mb-2';

                            let actionButtons = '';
                            // Tampilkan tombol hanya untuk dokter atau suster
                            if (userRole === 'dokter' || userRole === 'suster') {
                                actionButtons = `
                                    <div class="ms-auto">
                                        <button class="btn btn-sm btn-outline-primary me-2 btn-edit-record" data-id="${record.id}" title="Edit riwayat ini">
                                            <i class="fas fa-pencil-alt"></i>
                                        </button>
                                        <button class="btn btn-sm btn-outline-danger btn-delete-record" data-id="${record.id}" title="Hapus riwayat ini">
                                            <i class="fas fa-trash-alt"></i>
                                        </button>
                                    </div>
                                `;
                            }
                            
                            let fotoHtml = ''; 
                                if (record.foto_path) {
                                    fotoHtml = `
                                        <div class="mt-3">
                                            <p><strong>Foto:</strong></p>
                                            <a href="uploads/${record.foto_path}" target="_blank">
                                                <img src="uploads/${record.foto_path}" alt="Foto Rekam Medis" class="img-fluid rounded" style="max-height: 200px;">
                                            </a>
                                        </div>
                                    `;
                                }

                            card.innerHTML = `
                                <div class="card-header d-flex justify-content-between align-items-center py-2">
                                    <strong class="text-primary">Tanggal: ${new Date(record.tanggal_berobat).toLocaleDateString('id-ID', {dateStyle: 'long'})}</strong>
                                    ${actionButtons}
                                </div>
                                <div class="card-body">
                                    <p><strong>Keluhan:</strong> ${record.keluhan || '-'}</p>
                                    <p><strong>Diagnosa:</strong> ${record.diagnosa || '-'}</p>
                                    <p><strong>Pengobatan:</strong> ${record.pengobatan || '-'}</p>
                                    <p><strong>Resep Obat:</strong> ${record.resep_obat || '-'}</p>
                                    <p><strong>Gigi Bermasalah:</strong> ${record.gigi_bermasalah || '-'}</p>
                                    <p class="mt-2 mb-0 fst-italic small text-muted">Ditangani oleh: Dr. ${record.nama_dokter || 'N/A'}</p>
                                </div>`;
                            medicalRecordsList.appendChild(card);
                        });
                    } else {
                        medicalRecordsList.innerHTML = '<p class="text-center text-muted">Belum ada riwayat rekam medis.</p>';
                    }
                });
        }

        function resetFormRekamMedis() {
            //  Mengosongkan semua kolom input (Keluhan, Diagnosa, dll)
            formRekamMedis.reset();
            
            document.getElementById('rmId').value = ''; 
            document.getElementById('rekamMedisModalLabel').textContent = 'Tambah Rekam Medis';

            //  Mengembalikan ID pasien yang sedang dipilih
            if (pasienSaatIni) {
                document.getElementById('rmPasienId').value = pasienSaatIni.id;
            }

            //  Menghapus semua tanda pada peta gigi (baik biru maupun merah)
            document.querySelectorAll('.tooth').forEach(gigi => {
                gigi.classList.remove('selected'); //problematic jangan dihapus !!!!!!!!!!!!!!!!!!!!!! 
            });

            //  Memastikan semua checkbox gigi tidak tercentang
            document.querySelectorAll('.tooth-checkbox').forEach(cb => cb.checked = false);
            }

            addRekamMedisBtn.addEventListener('click', function() {
                if (!pasienSaatIni) {
                    alert('Silakan pilih pasien terlebih dahulu.');
                    return;
                }
                resetFormRekamMedis();
                rekamMedisModal.show(); 
            });

        medicalRecordsList.addEventListener('click', function(e) {
            const deleteButton = e.target.closest('.btn-delete-record');
            const editButton = e.target.closest('.btn-edit-record');

            // Blok untuk Tombol Edit
            if (editButton) {
                e.preventDefault();
                const recordId = editButton.dataset.id;

                fetch(`${API_URL}?action=get_record_detail&id=${recordId}`)
                    .then(response => response.json())
                    .then(result => {
                        if (result.success) {
                            const record = result.data;

                            // Isi form modal dengan data yang didapat
                            document.getElementById('rekamMedisModalLabel').textContent = 'Edit Rekam Medis';
                            document.getElementById('rmId').value = record.id;
                            document.getElementById('rmPasienId').value = record.pasien_id;
                            document.getElementById('tanggalBerobat').value = record.tanggal_berobat;
                            document.getElementById('dokterRMId').value = record.dokter_id;
                            document.getElementById('keluhan').value = record.keluhan;
                            document.getElementById('diagnosa').value = record.diagnosa;
                            document.getElementById('pengobatan').value = record.pengobatan;
                            document.getElementById('resepObat').value = record.resep_obat;
                            
                                    const fotoPreviewContainer = document.getElementById('foto-preview-container');
                                    const fotoPreviewImg = document.getElementById('foto-preview-img');
                                    const fotoPreviewLink = document.getElementById('foto-preview-link');

                                            if (record.foto_path) {
                                                const fotoUrl = `uploads/${record.foto_path}`;
                                                fotoPreviewImg.src = fotoUrl;
                                                fotoPreviewLink.href = fotoUrl;
                                                fotoPreviewContainer.classList.remove('d-none'); 
                                            } else {
                                                fotoPreviewContainer.classList.add('d-none');
                                            }

                            document.querySelectorAll('.tooth.selected').forEach(gigi => gigi.classList.remove('selected'));
                            
                            if (record.gigi_bermasalah) {
                                const problematicTeeth = record.gigi_bermasalah.split(',');
                                problematicTeeth.forEach(toothNum => {
                                    const toothElement = document.querySelector(`.tooth[data-tooth-num="${toothNum}"]`);
                                    if (toothElement) {
                                        toothElement.classList.add('selected');
                                    }
                                });
                            }
                            rekamMedisModal.show();
                        } else {
                            alert('Gagal memuat data: ' + result.message);
                        }
                    })
                    .catch(error => console.error('Error fetching record details:', error));
            } // <- Kurung kurawal penutup untuk if (editButton)

            // Blok untuk Tombol Hapus
            if (deleteButton) {
                e.preventDefault();
                const recordId = deleteButton.dataset.id;
                
                if (confirm('Apakah Anda yakin ingin menghapus riwayat rekam medis ini secara permanen?')) {
                    const formData = new FormData();
                    formData.append('id', recordId);

                    fetch(`${API_URL}?action=delete_record`, {
                        method: 'POST',
                        body: formData
                    })
                    .then(response => response.json())
                    .then(result => {
                        alert(result.message);
                        if (result.success) {
                            loadMedicalRecords(pasienSaatIni.id);
                        }
                    })
                    .catch(error => {
                        console.error('Error deleting record:', error);
                        alert('Terjadi kesalahan saat mencoba menghapus data.');
                    });
                }
            } // <- Kurung kurawal penutup untuk if (deleteButton)

        });
        
        formRekamMedis.addEventListener('submit', function(e) {
            e.preventDefault();

            // Kosongkan dulu semua checkbox untuk pastikan data bersih anzai
            document.querySelectorAll('.tooth-checkbox').forEach(cb => cb.checked = false);

            // Centang checkbox untuk SEMUA gigi yang ditandai ( lama atau baru sama aja wkwk)
            document.querySelectorAll('.tooth.selected').forEach(label => {
                const toothNum = label.dataset.toothNum;
                document.getElementById(`tooth-${toothNum}`).checked = true;
            });

            const finalFormData = new FormData(this);
            const action = 'add_record'; 

            fetch(`${API_URL}?action=${action}`, {
                method: 'POST',
                body: finalFormData
            })
            .then(response => response.json())
            .then(result => {
                alert(result.message);
                if (result.success) {
                    rekamMedisModal.hide();
                    loadMedicalRecords(pasienSaatIni.id); // reload daftar riwayat
                    loadProblematicTeeth(pasienSaatIni.id); 
                }
            })
            .catch(error => {
                console.error('Error submitting medical record:', error);
                alert('Terjadi kesalahan saat menyimpan rekam medis.');
            });
        });

        generateDentalChart();
        muatDokter();
    });
    </script>
</body>
</html>