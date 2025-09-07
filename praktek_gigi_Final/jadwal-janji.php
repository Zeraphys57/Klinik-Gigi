<?php
session_start();

// // debug ===========================================================
// echo "Peran saya saat ini adalah: " . $_SESSION['role'];
// echo "<br>";
// echo "User ID saya adalah: " . $_SESSION['user_id'];
// exit; 
// // debug ===========================================================


if (!isset($_SESSION["user_id"])) {
    header("location: login.html");
    exit;
}
$user_role = $_SESSION['role'];
$user_id = $_SESSION['user_id'];
// Hanya ambil nama user, tidak perlu role di sini untuk display di header
$nama_user = $_SESSION['nama_user'] ?? $_SESSION['username']; 

// --- Menu Items (tetap sama seperti sebelumnya) ---
$currentPage = basename($_SERVER['PHP_SELF']);
$menuItems = [
    ['url' => 'dashboard.php', 'icon' => 'fa-tachometer-alt', 'text' => 'Dashboard'],
];

if ($user_role === 'pasien') {
    $menuItems[] = ['url' => 'jadwal-janji.php', 'icon' => 'fa-calendar-plus', 'text' => 'Buat Janji Temu'];
    $menuItems[] = ['url' => 'edit-profil-pasien.php', 'icon' => 'fa-user-edit', 'text' => 'Edit Profil'];
} else { // Dokter & Suster
    $menuItems[] = ['url' => 'jadwal-janji.php', 'icon' => 'fa-calendar-alt', 'text' => 'Jadwal Janji'];
    $menuItems[] = ['url' => 'rekam-medis.php', 'icon' => 'fa-notes-medical', 'text' => 'Rekam Medis'];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Jadwal Janji Temu - Klinik Gigi</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link href='https://cdn.jsdelivr.net/npm/fullcalendar@6.1.11/main.min.css' rel='stylesheet' />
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
            transition: none; /* Hapus transisi jika tidak ada toggle */
        }
        #sidebar-wrapper .sidebar-heading {
            padding: 0.875rem 1.25rem;
            font-size: 1.2rem;
            color: #fff; /* Pastikan teks heading putih */
        }
        #sidebar-wrapper .list-group {
            width: 15rem;
        }
        #page-content-wrapper {
            min-width: calc(100vw - 15rem); /* Sesuaikan lebar konten dengan sidebar */
            width: 100%;
        }
        /* Hapus media query toggled jika tidak ada toggle */
        /* @media (min-width: 768px) {
            #sidebar-wrapper { margin-left: 0; }
            #page-content-wrapper { min-width: 0; width: 100%; }
            #wrapper.toggled #sidebar-wrapper { margin-left: -15rem; }
        } */
        .list-group-item.active {
            background-color: #007bff;
            border-color: #007bff;
        }
        .navbar {
            background-color: #fff;
            border-bottom: 1px solid #dee2e6;
            padding: 0.5rem 1rem; /* Sesuaikan padding navbar */
        }
        .navbar-brand {
            color: #343a40;
            font-weight: bold;
        }
        .nav-link {
            color: #343a40 !important;
        }
        .modal-body .row {
            margin-bottom: 10px;
        }
        .fc-event {
            cursor: pointer;
        }
        .fc-event-title {
            white-space: normal;
        }
        .fc-event-main {
            padding: 5px;
        }
        .fc-event-time {
            display: block;
            font-weight: bold;
        }
        .fc .fc-toolbar-title {
            font-size: 1.5em;
        }
        .card {
            margin-bottom: 20px;
            box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
        }
        .btn-confirm-pending {
            background-color: #007bff;
            color: white;
            border: none;
            padding: 5px 10px;
            border-radius: 5px;
            cursor: pointer;
        }
        .btn-confirm-pending:hover {
            background-color: #0056b3;
        }

        /* --- Custom Styles for Day Marking --- */
        .hari-libur-spesial {
            background-color: #FFDDDD !important; /* Warna merah muda untuk latar belakang */
            border: 1px solid #FFCCCC !important; /* Border merah muda */
        }
        .hari-libur-spesial .fc-daygrid-day-number {
            color: #CC0000;
            font-weight: bold;
        }

        /* Styling untuk Sidebar: Menyesuaikan agar lebih rapi */
        #sidebar-wrapper .list-group-item {
            border: none; /* Hapus border antar item */
            border-radius: 0; /* Hapus border-radius */
            color: #f8f9fa; /* Warna teks putih */
            background-color: #343a40; /* Warna background gelap */
            padding: 1rem 1.5rem; /* Padding yang konsisten */
            transition: background-color 0.2s ease; /* Transisi hover */
        }
        #sidebar-wrapper .list-group-item:hover {
            background-color: #495057; /* Warna lebih terang saat hover */
            color: #fff;
        }
        #sidebar-wrapper .list-group-item.active {
            background-color: #007bff; /* Warna aktif biru */
            color: #fff;
        }
        #sidebar-wrapper .list-group-item i {
            margin-right: 0.75rem; /* Jarak ikon dengan teks */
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
                                <?php echo htmlspecialchars($nama_user); ?> </a>
                            <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="navbarDropdown">
                                <li><a class="dropdown-item logout-trigger" href="logout.php">Logout</a></li>
                            </ul>
                        </li>
                    </ul>
                </div>
            </nav>

            <div class="container-fluid py-4">
                <h1 class="mb-4">Jadwal Janji Temu</h1>

                <?php if ($user_role === 'pasien'): ?>
                <div class="card mb-4">
                    <div class="card-header">
                        Buat Janji Temu Baru
                    </div>
                    <div class="card-body">
                        <form id="formJanjiTemu">
                            <input type="hidden" id="pasien_id_form" name="pasien_id" value="">
                            <div class="mb-3">
                                <label for="dokter_id" class="form-label">Pilih Dokter</label>
                                <select class="form-select" id="dokter_id" name="dokter_id" required>
                                    <option value="">Pilih Dokter</option>
                                    </select>
                            </div>
                            <div class="mb-3">
                                <label for="tanggal_janji" class="form-label">Tanggal Janji</label>
                                <input type="date" class="form-control" id="tanggal_janji" name="tanggal_janji" required>
                            </div>
                            <div class="mb-3">
                                <label for="keluhan_awal" class="form-label">Keluhan Awal</label>
                                <textarea class="form-control" id="keluhan_awal" name="keluhan_awal" rows="3" required></textarea>
                            </div>
                            <button type="submit" class="btn btn-primary">Daftar Janji Temu</button>
                        </form>
                    </div>
                </div>
                <?php endif; ?>

                <?php if ($user_role !== 'pasien'): ?>
                <div class="card mb-4">
                    <div class="card-header">
                        Janji Temu Menunggu Konfirmasi
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-bordered table-striped">
                                <thead>
                                    <tr>
                                        <th>Pasien</th>
                                        <th>Dokter</th>
                                        <th>Tanggal Janji</th>
                                        <th>Keluhan</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody id="pendingAppointmentsTableBody">
                                    <tr><td colspan="5" class="text-center">Memuat janji temu...</td></tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <div class="card">
                    <div class="card-header">
                        Kalender Janji Temu
                    </div>
                    <div class="card-body">
                        <div id="calendar"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="appointmentDetailModal" tabindex="-1" aria-labelledby="appointmentDetailModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="appointmentDetailModalLabel">Detail Janji Temu</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p><strong>Pasien:</strong> <span id="detailNamaPasien"></span></p>
                    <p><strong>Dokter:</strong> <span id="detailNamaDokter"></span></p>
                    <p><strong>Tanggal:</strong> <span id="detailTanggal"></span></p>
                    <p><strong>Waktu:</strong> <span id="detailJam"></span></p>
                    <p><strong>No. Urut:</strong> <span id="detailNoUrut"></span></p>
                    <p><strong>Keluhan:</strong> <span id="detailKeluhan"></span></p>
                    <p><strong>Status:</strong> <span id="detailStatus"></span></p>
                    <div class="mt-3">
                        <?php if ($user_role !== 'pasien'): ?>
                            <button type="button" class="btn btn-warning me-2" id="btnEditStatus" data-bs-toggle="modal" data-bs-target="#editStatusModal">Edit Status</button>
                            <button type="button" class="btn btn-danger" id="btnDeleteAppointment">Hapus Janji</button>
                        <?php elseif ($user_role === 'pasien'): ?>
                            <button type="button" class="btn btn-warning me-2" id="btnBatalkanJanji">Batalkan Janji</button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="editStatusModal" tabindex="-1" aria-labelledby="editStatusModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="editStatusModalLabel">Edit Status Janji Temu</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="formEditStatus">
                    <div class="modal-body">
                        <input type="hidden" id="editJanjiId" name="janji_id">
                        <div class="mb-3">
                            <label for="newStatus" class="form-label">Status Baru</label>
                            <select class="form-select" id="newStatus" name="newStatus" required>
                                <option value="Dijadwalkan">Dijadwalkan</option>
                                <option value="Selesai">Selesai</option>
                                <option value="Dibatalkan">Dibatalkan</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                        <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="confirmAppointmentModal" tabindex="-1" aria-labelledby="confirmAppointmentModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="confirmAppointmentModalLabel">Konfirmasi Janji Temu</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="formKonfirmasi">
                    <div class="modal-body">
                        <input type="hidden" id="confirmJanjiId" name="janji_id">
                        <p>Konfirmasi janji temu untuk: <br>
                           <strong>Pasien:</strong> <span id="confirmNamaPasien"></span><br>
                           <strong>Tanggal:</strong> <span id="confirmTanggal"></span></p>
                        <div class="mb-3">
                            <label for="confirmNoUrut" class="form-label">Nomor Urut</label>
                            <input type="number" class="form-control" id="confirmNoUrut" name="no_urut" required min="1">
                        </div>
                        <div class="mb-3">
                            <label for="confirmJam" class="form-label">Jam Janji</label>
                            <input type="time" class="form-control" id="confirmJam" name="jam_janji" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                        <button type="submit" class="btn btn-primary">Konfirmasi</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src='https://cdn.jsdelivr.net/npm/fullcalendar@6.1.11/index.global.min.js'></script>
    <script>
    const API_URL_JANJI_TEMU = 'api_janji_temu.php';
    const API_URL_REKAM_MEDIS = 'api_rekam_medis.php';

    // Menu toggle dihapus, jadi baris ini juga dihapus
    // document.getElementById('menu-toggle').addEventListener('click', function () {
    //     document.getElementById('wrapper').classList.toggle('toggled');
    // });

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

        const appointmentDetailModal = new bootstrap.Modal(document.getElementById('appointmentDetailModal'));
        const editStatusModal = new bootstrap.Modal(document.getElementById('editStatusModal'));
        const confirmModal = new bootstrap.Modal(document.getElementById('confirmAppointmentModal'));

        const formJanjiTemu = document.getElementById('formJanjiTemu');
        const formEditStatus = document.getElementById('formEditStatus');
        const formKonfirmasi = document.getElementById('formKonfirmasi');
        const btnDeleteAppointment = document.getElementById('btnDeleteAppointment');
        const btnBatalkanJanji = document.getElementById('btnBatalkanJanji');

        const userRole = "<?php echo $user_role; ?>";
        const loggedInUserId = "<?php echo $user_id; ?>";
        let pasienIdForAppointment = null;
        const tanggalJanjiInput = document.getElementById('tanggal_janji');
            if (tanggalJanjiInput) {
                const hariIni = new Date();
                
                // Atur tanggal minimal (H-1, berarti paling cepat tu besoknya kan jadi pake tgl hari ini hrus e)
                const minDate = new Date();
                minDate.setDate(hariIni.getDate() );
                
                // Atur tanggal maksimal (7 hari dari sekarang berarti dr tgl hari ini tambah 7 je)
                const maxDate = new Date();
                maxDate.setDate(hariIni.getDate() + 7);

                // buat format dd mm yyyy
                const minDateString = minDate.toISOString().split('T')[0];
                const maxDateString = maxDate.toISOString().split('T')[0];

                //ini buat batas min max
                tanggalJanjiInput.setAttribute('min', minDateString);
                tanggalJanjiInput.setAttribute('max', maxDateString);
            }
        

        async function fetchPasienIdIfPatient() {
            if (userRole === 'pasien') {
                try {
                    console.log('Fetching pasien ID for logged in user:', loggedInUserId);
                    const response = await fetch(`${API_URL_REKAM_MEDIS}?action=get_pasien_by_user_id&user_id=${loggedInUserId}`);
                    if (!response.ok) {
                        const errorText = await response.text();
                        throw new Error(`HTTP error! status: ${response.status}, message: ${errorText}`);
                    }
                    const result = await response.json();
                    if (result.success && result.pasien_id) {
                        pasienIdForAppointment = result.pasien_id;
                        document.getElementById('pasien_id_form').value = pasienIdForAppointment;
                        console.log('Pasien ID for appointment (fetched):', pasienIdForAppointment);
                    } else {
                        console.error('Failed to get pasien ID for logged in patient:', result.message || 'Unknown error');
                        alert('Gagal mendapatkan ID pasien Anda. Silakan hubungi admin. Detail: ' + (result.message || ''));
                    }
                } catch (error) {
                    console.error('Error fetching pasien ID:', error);
                    alert('Terjadi kesalahan saat memuat ID pasien Anda. Silakan cek konsol.');
                }
            }
        }
        fetchPasienIdIfPatient();

        function loadDoctors() {
            console.log("Fetching doctors from:", `${API_URL_REKAM_MEDIS}?action=get_doctors`);

            fetch(`${API_URL_REKAM_MEDIS}?action=get_doctors`)
                .then(response => {
                    console.log("Response status for doctors:", response.status);
                    if (!response.ok) {
                        return response.text().then(text => {
                            throw new Error(`HTTP error! status: ${response.status}, message: ${text}`);
                        });
                    }
                    return response.json();
                })
                .then(doctors => {
                    console.log("Doctors data received:", doctors);

                    const doctorSelect = document.getElementById('dokter_id');
                    if (!doctorSelect) {
                        console.error("Elemen select dengan ID 'dokter_id' tidak ditemukan!");
                        return;
                    }

                    doctorSelect.innerHTML = '<option value="">Pilih Dokter</option>';

                    if (Array.isArray(doctors) && doctors.length > 0) {
                        doctors.forEach(doctor => {
                            const option = document.createElement('option');
                            if (doctor.id && doctor.nama_lengkap) {
                                option.value = doctor.id;
                                option.textContent = doctor.nama_lengkap;
                                doctorSelect.appendChild(option);
                            } else {
                                console.warn("Objek dokter tidak memiliki properti 'id' atau 'nama_lengkap':", doctor);
                            }
                        });
                    } else {
                        console.warn('Tidak ada data dokter ditemukan atau data kosong/tidak valid.');
                        const noDoctorOption = document.createElement('option');
                        noDoctorOption.value = '';
                        noDoctorOption.textContent = 'Tidak ada dokter tersedia';
                        noDoctorOption.disabled = true;
                        doctorSelect.appendChild(noDoctorOption);
                    }
                })
                .catch(error => {
                    console.error('Error fetching or processing doctors data:', error);
                    alert('Gagal memuat daftar dokter. Silakan coba lagi. Detail error di console.');
                    const doctorSelect = document.getElementById('dokter_id');
                    if (doctorSelect) {
                        doctorSelect.innerHTML = '<option value="">Gagal memuat dokter</option>';
                        doctorSelect.disabled = true;
                    }
                });
        }

        if (formJanjiTemu) {
            formJanjiTemu.addEventListener('submit', function(e) {
                e.preventDefault();

                const formData = new FormData(this);
                const data = {
                    dokter_id: formData.get('dokter_id'),
                    tanggal_janji: formData.get('tanggal_janji'),
                    keluhan_awal: formData.get('keluhan_awal')
                };

                if (userRole === 'pasien') {
                    data.pasien_id = pasienIdForAppointment;
                    if (!data.pasien_id) {
                        alert('Gagal mendapatkan ID pasien Anda. Tidak dapat membuat janji. Coba refresh halaman.');
                        return;
                    }
                }
                
                if (!data.dokter_id || !data.tanggal_janji || !data.keluhan_awal) {
                    alert('Harap lengkapi semua field yang diperlukan.');
                    return;
                }
                console.log('Sending appointment data:', data);

                fetch(`${API_URL_JANJI_TEMU}?action=add_appointment`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify(data)
                })
                .then(response => {
                    if (!response.ok) {
                        return response.text().then(text => { throw new Error(text) });
                    }
                    return response.json();
                })
                .then(result => {
                    alert(result.message);
                    if (result.success) {
                        formJanjiTemu.reset();
                        if (calendar) {
                            calendar.refetchEvents();
                        }
                        if (userRole !== 'pasien') {
                            loadPendingAppointments();
                        }
                    }
                })
                .catch(error => {
                    console.error('Error adding appointment:', error);
                    alert('Terjadi kesalahan saat mengajukan janji temu: ' + error.message);
                });
            });
        }

        let calendar;
        function initCalendar() {
            const calendarEl = document.getElementById('calendar');
            calendar = new FullCalendar.Calendar(calendarEl, {
                initialView: 'dayGridMonth',
                locale: 'id',
                headerToolbar: {
                    left: 'prev,next today',
                    center: 'title',
                    right: 'dayGridMonth,timeGridWeek,timeGridDay'
                },
                dayCellDidMount: function(info) {
                    const date = info.date;
                    const dayOfWeek = date.getDay(); // 0 = Minggu, 3 = Rabu

                    if (dayOfWeek === 0 || dayOfWeek === 3) {
                        info.el.classList.add('hari-libur-spesial');
                    }
                },
                events: function(fetchInfo, successCallback, failureCallback) {
                    fetch(`${API_URL_JANJI_TEMU}?action=get_appointments&start=${fetchInfo.startStr}&end=${fetchInfo.endStr}`)
                        .then(response => response.json())
                        .then(data => {
                            if (Array.isArray(data)) {
                                successCallback(data);
                            } else {
                                console.error('Expected array for events, got:', data);
                                successCallback([]);
                            }
                        })
                        .catch(error => {
                            console.error('Error fetching events:', error);
                            failureCallback(error);
                        });
                },
                eventClick: function(info) {
                    const event = info.event;
                    document.getElementById('detailNamaPasien').textContent = event.extendedProps.nama_pasien || 'N/A';
                    document.getElementById('detailNamaDokter').textContent = event.extendedProps.nama_dokter || 'N/A';
                    document.getElementById('detailTanggal').textContent = new Date(event.start).toLocaleDateString('id-ID', { dateStyle: 'full' });
                    document.getElementById('detailJam').textContent = event.extendedProps.jam_janji || 'Belum Dijadwalkan';
                    document.getElementById('detailNoUrut').textContent = event.extendedProps.no_urut || 'Belum Dijadwalkan';
                    document.getElementById('detailKeluhan').textContent = event.extendedProps.keluhan || 'Tidak ada';
                    document.getElementById('detailStatus').textContent = event.extendedProps.status || 'Tidak Diketahui';

                    document.getElementById('editJanjiId').value = event.id;
                    if (document.getElementById('btnDeleteAppointment')) {
                        document.getElementById('btnDeleteAppointment').dataset.janjiId = event.id;
                    }
                    if (document.getElementById('btnBatalkanJanji')) {
                        document.getElementById('btnBatalkanJanji').dataset.janjiId = event.id;
                    }

                    const newStatusSelect = document.getElementById('newStatus');
                    if (newStatusSelect) {
                        newStatusSelect.value = event.extendedProps.status;
                    }

                    appointmentDetailModal.show();
                }
            });
            calendar.render();
        }

        if (formEditStatus) {
            formEditStatus.addEventListener('submit', function(e) {
                e.preventDefault();
                const janjiId = document.getElementById('editJanjiId').value;
                const newStatus = document.getElementById('newStatus').value;

                fetch(`${API_URL_JANJI_TEMU}?action=update_appointment_status`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({ id: janjiId, status: newStatus })
                })
                .then(response => response.json())
                .then(result => {
                    alert(result.message);
                    if (result.success) {
                        editStatusModal.hide();
                        appointmentDetailModal.hide();
                        calendar.refetchEvents();
                        loadPendingAppointments();
                    }
                })
                .catch(error => {
                    console.error('Error updating appointment status:', error);
                    alert('Terjadi kesalahan saat memperbarui status janji temu.');
                });
            });
        }

        if (btnBatalkanJanji) {
            btnBatalkanJanji.addEventListener('click', function() {
                const janjiId = this.dataset.janjiId;
                if (confirm('Apakah Anda yakin ingin membatalkan janji temu ini?')) {
                    fetch(`${API_URL_JANJI_TEMU}?action=update_appointment_status`, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json'
                        },
                        body: JSON.stringify({ id: janjiId, status: 'Dibatalkan' })
                    })
                    .then(response => response.json())
                    .then(result => {
                        alert(result.message);
                        if (result.success) {
                            appointmentDetailModal.hide();
                            calendar.refetchEvents();
                        }
                    })
                    .catch(error => {
                        console.error('Error canceling appointment:', error);
                        alert('Terjadi kesalahan saat membatalkan janji temu.');
                    });
                }
            });
        }

        if (btnDeleteAppointment) {
            btnDeleteAppointment.addEventListener('click', function() {
                const janjiId = this.dataset.janjiId;
                if (confirm('Apakah Anda yakin ingin menghapus janji temu ini?')) {
                    const formData = new FormData();
                    formData.append('id', janjiId);
                    
                    fetch(`${API_URL_JANJI_TEMU}?action=delete_appointment`, {
                        method: 'POST',
                        body: formData
                    })
                    .then(response => response.json())
                    .then(result => {
                        alert(result.message);
                        if (result.success) {
                            appointmentDetailModal.hide();
                            calendar.refetchEvents();
                            loadPendingAppointments();
                        }
                    })
                    .catch(error => {
                        console.error('Error deleting appointment:', error);
                        alert('Terjadi kesalahan saat menghapus janji temu.');
                    });
                }
            });
        }

        function loadPendingAppointments() {
            if (userRole === 'pasien') return;

            fetch(`${API_URL_JANJI_TEMU}?action=get_pending_appointments`)
                .then(response => response.json())
                .then(result => {
                    const tableBody = document.getElementById('pendingAppointmentsTableBody');
                    if (!tableBody) {
                         console.warn("Elemen 'pendingAppointmentsTableBody' tidak ditemukan.");
                         return;
                    }
                    tableBody.innerHTML = '';
                    if (result.success && Array.isArray(result.appointments) && result.appointments.length > 0) {
                        result.appointments.forEach(appt => {
                            const row = `
                                <tr>
                                    <td>${appt.nama_pasien}</td>
                                    <td>${appt.nama_dokter}</td>
                                    <td>${new Date(appt.tanggal_janji).toLocaleDateString('id-ID')}</td>
                                    <td>${appt.keluhan_awal}</td>
                                    <td>
                                        <button class="btn btn-sm btn-primary btn-confirm-pending"
                                            data-id="${appt.id}"
                                            data-dokter-id="${appt.dokter_id}"
                                            data-nama="${appt.nama_pasien}"
                                            data-tanggal="${appt.tanggal_janji}">
                                            Konfirmasi
                                        </button>
                                    </td>
                                </tr>
                            `;
                            tableBody.innerHTML += row;
                        });
                        document.querySelectorAll('.btn-confirm-pending').forEach(button => {
                            button.removeEventListener('click', handleConfirmButtonClick);
                            button.addEventListener('click', handleConfirmButtonClick);
                        });
                    } else {
                        tableBody.innerHTML = '<tr><td colspan="5" class="text-center">Tidak ada janji temu menunggu konfirmasi.</td></tr>';
                    }
                })
                .catch(error => {
                    console.error('Error fetching pending appointments:', error);
                    const tableBody = document.getElementById('pendingAppointmentsTableBody');
                    if (tableBody) {
                        tableBody.innerHTML = '<tr><td colspan="5" class="text-center text-danger">Gagal memuat janji temu tertunda.</td></tr>';
                    }
                });
        }

        function handleConfirmButtonClick(event) {
            const btn = event.target;
            const janjiId = btn.dataset.id;
            const dokterId = btn.dataset.dokterId;
            const namaPasien = btn.dataset.nama;
            const tanggal = btn.dataset.tanggal;

            document.getElementById('confirmJanjiId').value = janjiId;
            document.getElementById('confirmNamaPasien').textContent = namaPasien;
            document.getElementById('confirmTanggal').textContent = new Date(tanggal).toLocaleDateString('id-ID', { dateStyle: 'full' });
            
            const jamInput = document.getElementById('confirmJam');
            const tanggalObj = new Date(tanggal);
            const hariDalamMinggu = tanggalObj.getDay(); // 0=Minggu, 1=Senin, 6=Sabtu

            let jamBuka = '';
            let jamTutup = '';

            
            switch (hariDalamMinggu) {
                case 1: // Senin
                case 2: // Selasa
                case 6: // Sabtu
                    jamBuka = '09:00';
                    jamTutup = '13:00';
                    break;
                case 5: // Jumat
                    jamBuka = '09:00';
                    jamTutup = '15:00';
                    break;
                default: // Rabu, Kamis, Minggu  tutup
                    jamInput.disabled = true; // Nonaktifkan input kalo hari libur
                    break;
            }

            // buat atribut min dan max 
            if (jamBuka && jamTutup) {
                jamInput.disabled = false;
                jamInput.setAttribute('min', jamBuka);
                jamInput.setAttribute('max', jamTutup);
            }
          

            // Ambil nomor urut otomatis 
            fetch(`${API_URL_JANJI_TEMU}?action=get_next_queue_number&tanggal=${tanggal}&dokter_id=${dokterId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const noUrutInput = document.getElementById('confirmNoUrut');
                        noUrutInput.value = data.next_number;
                        noUrutInput.readOnly = true;
                    } else {
                        alert('Gagal mengambil nomor urut: ' + data.message);
                    }
                })
                .catch(error => console.error('Error fetching queue number:', error));
            formKonfirmasi.reset(); 
            confirmModal.show();
        }

        if (formKonfirmasi) {
            formKonfirmasi.addEventListener('submit', function(e) {
                e.preventDefault();
                const data = {
                    id: document.getElementById('confirmJanjiId').value,
                    no_urut: document.getElementById('confirmNoUrut').value,
                    jam_janji: document.getElementById('confirmJam').value,
                };

                fetch(`${API_URL_JANJI_TEMU}?action=confirm_appointment`, {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify(data)
                })
                .then(response => {
                    if (!response.ok) {
                        return response.text().then(text => { throw new Error(text) });
                    }
                    return response.json();
                })
                .then(result => {
                    alert(result.message);
                    if(result.success) {
                        confirmModal.hide();
                        calendar.refetchEvents();
                        loadPendingAppointments();
                    }
                })
                .catch(error => {
                    console.error('Error confirming appointment:', error);
                    alert('Terjadi kesalahan saat mengkonfirmasi janji temu: ' + error.message);
                });
            });
        }
        
        initCalendar();
        loadDoctors();
        if (userRole !== 'pasien') {
            loadPendingAppointments();
        }
    });
    </script>
</body>
</html>