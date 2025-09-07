-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Jun 24, 2025 at 09:21 AM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.0.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `praktek_gigi`
--

-- --------------------------------------------------------

--
-- Table structure for table `janji_temu`
--

CREATE TABLE `janji_temu` (
  `id` int(11) NOT NULL,
  `pasien_id` int(11) NOT NULL,
  `dokter_id` int(11) NOT NULL,
  `suster_id` int(11) DEFAULT NULL,
  `tanggal_janji` date NOT NULL,
  `keluhan_awal` text DEFAULT NULL,
  `no_urut` int(11) DEFAULT NULL,
  `jam_janji` time DEFAULT NULL,
  `status` enum('Menunggu Konfirmasi','Dijadwalkan','Selesai','Dibatalkan') NOT NULL DEFAULT 'Menunggu Konfirmasi'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `janji_temu`
--

INSERT INTO `janji_temu` (`id`, `pasien_id`, `dokter_id`, `suster_id`, `tanggal_janji`, `keluhan_awal`, `no_urut`, `jam_janji`, `status`) VALUES
(2, 1, 5, 7, '2025-06-20', 'afafasf', NULL, NULL, 'Dijadwalkan'),
(4, 1, 5, NULL, '2025-06-27', 'sakit gigi', 2, '11:00:00', 'Dijadwalkan');

-- --------------------------------------------------------

--
-- Table structure for table `pasien`
--

CREATE TABLE `pasien` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `nama_lengkap` varchar(100) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `nomor_telepon` varchar(20) DEFAULT NULL,
  `tanggal_mulai_berobat` date NOT NULL,
  `umur` int(11) NOT NULL,
  `pekerjaan` varchar(100) DEFAULT NULL,
  `tempat_tinggal` text DEFAULT NULL,
  `alergi` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `pasien`
--

INSERT INTO `pasien` (`id`, `user_id`, `nama_lengkap`, `email`, `nomor_telepon`, `tanggal_mulai_berobat`, `umur`, `pekerjaan`, `tempat_tinggal`, `alergi`) VALUES
(1, 1, 'willy', 'Willy@gmail.com', '082148653864', '2025-06-13', 22, 'karyawan', 'Komplek palem hijau no d6', 'tidak ada'),
(2, 4, 'oriel', 'oriel@gmail.com', '089506971401', '2025-06-18', 22, 'karyawan', 'purnama', 'udang');

-- --------------------------------------------------------

--
-- Table structure for table `rekam_medis`
--

CREATE TABLE `rekam_medis` (
  `id` int(11) NOT NULL,
  `pasien_id` int(11) NOT NULL,
  `tanggal_berobat` date NOT NULL,
  `gigi_bermasalah` varchar(50) DEFAULT NULL,
  `keluhan` text DEFAULT NULL,
  `diagnosa` text DEFAULT NULL,
  `pengobatan` text DEFAULT NULL,
  `dokter_id` int(11) DEFAULT NULL,
  `suster_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `rekam_medis`
--

INSERT INTO `rekam_medis` (`id`, `pasien_id`, `tanggal_berobat`, `gigi_bermasalah`, `keluhan`, `diagnosa`, `pengobatan`, `dokter_id`, `suster_id`) VALUES
(1, 1, '2025-06-13', 'Kanan atas nomor 2', 'Ngilu saat minum es', 'Gigi berlubang', 'Tambal Gigi', 5, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `staf_profil`
--

CREATE TABLE `staf_profil` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `nama_lengkap` varchar(100) NOT NULL,
  `nomor_telepon` varchar(20) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `staf_profil`
--

INSERT INTO `staf_profil` (`id`, `user_id`, `nama_lengkap`, `nomor_telepon`) VALUES
(3, 5, 'Tonny Wino', '085348110557'),
(4, 6, 'Jessica Mathonie', '081251094059'),
(5, 7, 'suster1', '0821508664878'),
(6, 8, 'suster2', '085852249665'),
(7, 9, 'suster3', '085847755139');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('pasien','suster','dokter') NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `email`, `password`, `role`, `created_at`) VALUES
(1, 'Willy@gmail.com', '$2y$10$ulsLZOZc4CJ50DPJWK.5Pu7z6LdPEt2.9MLwe4a1Ypg9W0gs3TwlS', 'pasien', '2025-06-13 08:54:45'),
(4, 'oriel@gmail.com', '$2y$10$liIQ4rsY53RRjj3DKji/TO54VCFLboWhqqCbMubqpJSSBWf5vdBua', 'pasien', '2025-06-18 07:06:25'),
(5, 'tonny@gmail.com', '$2y$10$X5G4NK5Hrt5q1vuC3v2WieaveQXwLPoN9q0bh2CAMCQOZq7fvq8jS', 'dokter', '2025-06-19 02:43:18'),
(6, 'jessica@gmail.com', '$2y$10$X2EPfT9mNY9OogdQDsZ5ouOdv3xrGtvS6q1QTw6tSLrpHTFtj65Qq', 'dokter', '2025-06-19 02:44:22'),
(7, 'suster1@gmail.com', '$2y$10$nnVEHcyJ1ZfTw58boJbybeLkSOSDNnwlOHTLxfPKFZ0H2gg.n3xRa', 'suster', '2025-06-19 02:47:50'),
(8, 'suster2@gmail.com', '$2y$10$zvX7GnjehzKIcfJ/CkHHduXoQsc7VxXUTtscrJLQDpb9qhrqCP216', 'suster', '2025-06-19 02:48:18'),
(9, 'suster3@gmail.com', '$2y$10$IpBccdE0/GW4.zEP.yM/Euqy76bqkjRSRs5zHHejaIdV5OmS5XZv2', 'suster', '2025-06-19 02:48:45');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `janji_temu`
--
ALTER TABLE `janji_temu`
  ADD PRIMARY KEY (`id`),
  ADD KEY `pasien_id_janji` (`pasien_id`),
  ADD KEY `dokter_id_janji` (`dokter_id`),
  ADD KEY `suster_id_janji` (`suster_id`);

--
-- Indexes for table `pasien`
--
ALTER TABLE `pasien`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `rekam_medis`
--
ALTER TABLE `rekam_medis`
  ADD PRIMARY KEY (`id`),
  ADD KEY `pasien_id` (`pasien_id`),
  ADD KEY `dokter_id` (`dokter_id`),
  ADD KEY `suster_id` (`suster_id`);

--
-- Indexes for table `staf_profil`
--
ALTER TABLE `staf_profil`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `janji_temu`
--
ALTER TABLE `janji_temu`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `pasien`
--
ALTER TABLE `pasien`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `rekam_medis`
--
ALTER TABLE `rekam_medis`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `staf_profil`
--
ALTER TABLE `staf_profil`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `janji_temu`
--
ALTER TABLE `janji_temu`
  ADD CONSTRAINT `janji_temu_ibfk_1` FOREIGN KEY (`pasien_id`) REFERENCES `pasien` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `janji_temu_ibfk_2` FOREIGN KEY (`dokter_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `janji_temu_ibfk_3` FOREIGN KEY (`suster_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `pasien`
--
ALTER TABLE `pasien`
  ADD CONSTRAINT `pasien_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `rekam_medis`
--
ALTER TABLE `rekam_medis`
  ADD CONSTRAINT `rekam_medis_ibfk_1` FOREIGN KEY (`pasien_id`) REFERENCES `pasien` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `rekam_medis_ibfk_2` FOREIGN KEY (`dokter_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `rekam_medis_ibfk_3` FOREIGN KEY (`suster_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `staf_profil`
--
ALTER TABLE `staf_profil`
  ADD CONSTRAINT `staf_profil_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
