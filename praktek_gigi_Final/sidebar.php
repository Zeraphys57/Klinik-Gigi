<?php
// sidebar.php
// File ini akan di-include di setiap halaman yang memerlukan sidebar

// Pastikan $user_role dan $user_id sudah didefinisikan sebelum meng-include file ini
// Biasanya ini dilakukan di bagian atas setiap file PHP yang membutuhkan sesi.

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
    // Jika ada menu khusus dokter/suster lainnya, tambahkan di sini
    // Contoh:
    // if ($user_role === 'dokter') {
    //     $menuItems[] = ['url' => 'laporan_dokter.php', 'icon' => 'fa-chart-line', 'text' => 'Laporan Dokter'];
    // }
}
?>

<div class="bg-dark border-right" id="sidebar-wrapper">
    <div class="sidebar-heading text-white text-center py-4 fs-4">Klinik Gigi</div>
    <div class="list-group list-group-flush">
        <?php foreach ($menuItems as $item): ?>
            <a href="<?php echo $item['url']; ?>" class="list-group-item list-group-item-action bg-dark text-white <?php echo ($currentPage === basename($item['url'])) ? 'active' : ''; ?>">
                <i class="fas <?php echo $item['icon']; ?> me-2"></i><?php echo $item['text']; ?>
            </a>
        <?php endforeach; ?>
        <a href="logout.php" class="list-group-item list-group-item-action bg-dark text-white logout-trigger">
            <i class="fas fa-sign-out-alt me-2"></i>Logout
        </a>
    </div>
</div>