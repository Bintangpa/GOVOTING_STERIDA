-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 03, 2026 at 07:02 AM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `evoting_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `admins`
--

CREATE TABLE `admins` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `admins`
--

INSERT INTO `admins` (`id`, `username`, `password`) VALUES
(1, 'admin', '$2y$10$Y3sNNwRXiiXDVBtYfrhfTuuwA5pFWGyuH6AbRhriHHmHhQNCd5aKe'),
(2, 'panitia', '$2y$10$XqAr0AXaIkf3G52W6YF3geI8kawAFeZ3OPQ/.vkUQQ/jurfrOtTYW');

-- --------------------------------------------------------

--
-- Table structure for table `candidates`
--

CREATE TABLE `candidates` (
  `id` int(11) NOT NULL,
  `nomor_urut` int(11) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `kelas` varchar(30) NOT NULL,
  `foto` varchar(255) DEFAULT NULL,
  `visi` text DEFAULT NULL,
  `misi` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `candidates`
--

INSERT INTO `candidates` (`id`, `nomor_urut`, `nama`, `kelas`, `foto`, `visi`, `misi`) VALUES
(3, 2, 'ADELLIO AXCELL', 'XII RPL 1', 'kandidat_711b18a31224c12f.jpg', 'Mewujudkan OSIS yang aktif, kreatif, dan inklusif sebagai wadah pengembangan potensi siswa yang berkarakter, berprestasi, dan peduli lingkungan.', '1.Menyelenggarakan program kerja yang melibatkan seluruh siswa, bukan hanya pengurus OSIS.\r\n2.Meningkatkan kegiatan keagamaan, sosial, dan kepedulian antarsesama.\r\n3.Mengembangkan bakat dan minat siswa melalui ekstrakurikuler, lomba, dan pentas seni.\r\n4.Membangun komunikasi yang terbuka antara siswa, guru, dan pihak sekolah melalui kotak aspirasi dan forum rutin.\r\n5.Menjaga kebersihan, ketertiban, dan kenyamanan lingkungan sekolah.\r\n6.Menciptakan budaya sekolah yang disiplin, saling menghargai, dan bebas dari perundungan (bullying)'),
(4, 3, 'AURORA DITRIA', 'XII RPL 1', 'kandidat_8cbad9682b2f7e55.jpg', 'Terwujudnya OSIS yang berintegritas, peduli, dan menjadi teladan dalam membentuk generasi berakhlak mulia.', '1.Menanamkan nilai kejujuran, tanggung jawab, dan disiplin melalui kegiatan yang nyata.\r\n2.Mengadakan bakti sosial, donor darah, dan penggalangan dana untuk yang membutuhkan.\r\n3.Menggalakkan gerakan sekolah bersih, hijau, dan bebas sampah plastik.\r\n4.Menjalin kerja sama dengan OSIS sekolah lain dan masyarakat sekitar.\r\n5.Meningkatkan semangat gotong royong dan toleransi antarsiswa.'),
(5, 1, 'MARVEL RIZKY', 'XII RPL 2', 'kandidat_e70569eb59b1df70.jpg', 'Menjadikan OSIS sebagai pelopor generasi muda yang inovatif, kolaboratif, dan melek teknologi.', '1.Mengoptimalkan media sosial OSIS (Instagram, TikTok, YouTube) sebagai sarana informasi dan promosi prestasi sekolah.\r\n2.Mengadakan kegiatan kreatif seperti lomba konten, workshop desain, dan festival seni.\r\n3.Membentuk tim jurnalistik dan dokumentasi siswa yang aktif.\r\n4.Mendorong kolaborasi antarkelas dan antar-ekstrakurikuler dalam setiap kegiatan.\r\n5.Menyediakan wadah aspirasi digital yang mudah diakses seluruh siswa.');

-- --------------------------------------------------------

--
-- Table structure for table `settings`
--

CREATE TABLE `settings` (
  `id` int(11) NOT NULL,
  `status_pemilihan` enum('dibuka','ditutup') NOT NULL DEFAULT 'ditutup'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `settings`
--

INSERT INTO `settings` (`id`, `status_pemilihan`) VALUES
(1, 'dibuka');

-- --------------------------------------------------------

--
-- Table structure for table `voters`
--

CREATE TABLE `voters` (
  `id` int(11) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `kelas` varchar(30) NOT NULL,
  `token` varchar(50) NOT NULL,
  `rfid_uid` varchar(100) DEFAULT NULL,
  `status_memilih` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `voters`
--

INSERT INTO `voters` (`id`, `nama`, `kelas`, `token`, `rfid_uid`, `status_memilih`) VALUES
(2, 'ADELLIO AXCELL ADITYA PRATAMA', 'XII RPL 1', 'EVLCFYKT', NULL, 1),
(3, 'ADITYA DEVINZA ANGGARA', 'XII RPL 1', 'EVMLZJGA', NULL, 0),
(4, 'AFGANSYAH BAGAS IRSHADI', 'XII RPL 1', 'EVP56P8S', NULL, 0),
(5, 'AGUS PUTRA MAHARDIKA', 'XII RPL 1', 'EVTMCZ6S', NULL, 1),
(6, 'AHMAD NUR ADZAN ADIYAKSA ALI', 'XII RPL 1', 'EV8TZBA2', NULL, 0),
(7, 'AHMAD RAMADAN DANI SETIAWAN', 'XII RPL 1', 'EVYTHMX2', NULL, 0),
(8, 'ARLY YULIA AZ ZAHRA', 'XII RPL 1', 'EVCYXKYA', NULL, 1),
(9, 'AURORA DITRIA AYU ZAHRA', 'XII RPL 1', 'EVBADSDB', NULL, 0),
(10, 'BIMA SURYA PUTRA ATMAJA', 'XII RPL 1', 'EVNDNQY6', NULL, 0),
(11, 'DAFIQ YUSRON HABIBI', 'XII RPL 1', 'EVAY63N5', NULL, 0),
(12, 'DESITA ALYA HARTIKANINGRUM', 'XII RPL 1', 'EVBMFJQS', NULL, 0),
(13, 'DEWI LATIFATUL ADKHA', 'XII RPL 2', 'EVQLZLFY', NULL, 0),
(14, 'EKA SETYA PURNAMA PUTRA', 'XII RPL 2', 'EV28SFWH', NULL, 1),
(15, 'FIFI AMELIA', 'XII RPL 2', 'EV7X8Y7B', NULL, 0),
(16, 'GITA OCTAVIA DWI RAHMAWATI', 'XII RPL 2', 'EV6PNZV7', NULL, 0),
(17, 'HAYULITA ADRY YURIMA', 'XII RPL 2', 'EVCAQXZG', NULL, 0),
(18, 'M.RANGGA DWI PRAMUDYA', 'XII RPL 2', 'EVBVMQ6C', NULL, 0),
(19, 'MARVEL RIZKY ADITYA', 'XII RPL 2', 'EV4UL4C3', NULL, 0),
(20, 'MIKAIL ISKANDAR BANYU BENING', 'XII RPL 2', 'EVAP6CTX', NULL, 0),
(21, 'MUHAMMAD AKBAR PERKASA', 'XII RPL 2', 'EVB2Q3J2', NULL, 0),
(22, 'MUHAMMAD ZUFAR AQIL ATALLAH', 'XII RPL 2', 'EVVPXJMW', NULL, 0),
(23, 'NAUFAL ARDIANSYAH', 'XII RPL 2', 'EVD2F66L', '0009464102', 0),
(24, 'NAUFAL MARTINO ADISTAMA', 'XII RPL 3', 'EV8KBWCE', NULL, 1),
(25, 'PUTRI PURWANTARI', 'XII RPL 3', 'EVGU4Y9N', NULL, 0),
(26, 'RAKA ARBILA RADITYA', 'XII RPL 3', 'EV9RUNGN', NULL, 0),
(27, 'RENI AULIA FAJARINA', 'XII RPL 3', 'EVATLYBR', NULL, 0),
(28, 'REYVAN JANUAR PRATAMA', 'XII RPL 3', 'EVJZ4PHH', '0009411569', 0),
(29, 'RISQY RAMADHANI PRATAMA', 'XII RPL 3', 'EV3BJC7U', NULL, 0),
(30, 'SAKTI BINTANG PAMUNGKAS', 'XII RPL 3', 'EVQ4E4J2', '0009393465', 1),
(31, 'SINGGIH WIBOWO ARDIANSYAH', 'XII RPL 3', 'EVTQBTAS', NULL, 0),
(32, 'TAUFIQ DWI MAULANA', 'XII RPL 3', 'EVCLM7JQ', NULL, 0),
(33, 'ZULFAN KHAFIDZUL ALFIANSYAH', 'XII RPL 3', 'EV86AQRQ', NULL, 0);

-- --------------------------------------------------------

--
-- Table structure for table `votes`
--

CREATE TABLE `votes` (
  `id` int(11) NOT NULL,
  `voter_id` int(11) NOT NULL,
  `candidate_id` int(11) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `votes`
--

INSERT INTO `votes` (`id`, `voter_id`, `candidate_id`, `created_at`) VALUES
(3, 2, 3, '2026-12-03 09:19:42'),
(4, 5, 4, '2026-12-03 10:57:12'),
(5, 8, 3, '2026-12-03 11:24:14'),
(6, 30, 5, '2026-12-03 11:44:19'),
(7, 24, 5, '2026-12-03 12:54:01'),
(8, 14, 4, '2026-12-03 12:56:13');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admins`
--
ALTER TABLE `admins`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- Indexes for table `candidates`
--
ALTER TABLE `candidates`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `nomor_urut` (`nomor_urut`);

--
-- Indexes for table `settings`
--
ALTER TABLE `settings`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `voters`
--
ALTER TABLE `voters`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `token` (`token`),
  ADD UNIQUE KEY `rfid_uid` (`rfid_uid`),
  ADD KEY `idx_voter_status` (`status_memilih`);

--
-- Indexes for table `votes`
--
ALTER TABLE `votes`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `voter_id` (`voter_id`),
  ADD KEY `idx_vote_candidate` (`candidate_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admins`
--
ALTER TABLE `admins`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `candidates`
--
ALTER TABLE `candidates`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `settings`
--
ALTER TABLE `settings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `voters`
--
ALTER TABLE `voters`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=34;

--
-- AUTO_INCREMENT for table `votes`
--
ALTER TABLE `votes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `votes`
--
ALTER TABLE `votes`
  ADD CONSTRAINT `fk_votes_candidate` FOREIGN KEY (`candidate_id`) REFERENCES `candidates` (`id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_votes_voter` FOREIGN KEY (`voter_id`) REFERENCES `voters` (`id`) ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
