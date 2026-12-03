<?php
declare(strict_types=1);

require_once __DIR__ . '/../koneksi.php';
require_once __DIR__ . '/../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('pemilih/kandidat.php');
}

require_valid_csrf('pemilih/kandidat.php');

if (empty($_SESSION['voter_id'])) {
    set_flash('error', 'Sesi pemilih tidak ditemukan. Silakan login kembali.');
    redirect('login_pemilih.php');
}

$voterId     = (int) $_SESSION['voter_id'];
$candidateId = (int) ($_POST['candidate_id'] ?? 0);

if ($candidateId <= 0) {
    set_flash('error', 'Kandidat yang dipilih tidak valid.');
    redirect('pemilih/kandidat.php');
}

try {
    $pdo->beginTransaction();

    // Kunci baris status pemilihan agar konsisten selama transaksi
    $statusStmt = $pdo->query('SELECT status_pemilihan FROM settings ORDER BY id ASC LIMIT 1 FOR UPDATE');
    $currentStatus = $statusStmt->fetchColumn();
    if ($currentStatus !== 'dibuka') {
        $pdo->rollBack();
        clear_voter_session();
        set_flash('error', 'Pemilihan sudah ditutup. Suara tidak dapat disimpan.');
        redirect('index.php');
    }

    // Kunci baris pemilih untuk mencegah race condition dari dua request paralel
    $voterStmt = $pdo->prepare('SELECT id, nama, status_memilih FROM voters WHERE id = ? LIMIT 1 FOR UPDATE');
    $voterStmt->execute([$voterId]);
    $voter = $voterStmt->fetch();

    if (!$voter) {
        $pdo->rollBack();
        clear_voter_session();
        set_flash('error', 'Data pemilih tidak ditemukan.');
        redirect('login_pemilih.php');
    }

    if ((int) $voter['status_memilih'] !== 0) {
        $pdo->rollBack();
        clear_voter_session();
        set_flash('error', 'Anda sudah menggunakan hak pilih.');
        redirect('login_pemilih.php');
    }

    // Pastikan kandidat terdaftar
    $candStmt = $pdo->prepare('SELECT id FROM candidates WHERE id = ? LIMIT 1');
    $candStmt->execute([$candidateId]);
    if (!$candStmt->fetch()) {
        $pdo->rollBack();
        set_flash('error', 'Kandidat tidak ditemukan.');
        redirect('pemilih/kandidat.php');
    }

    // Simpan suara — dilindungi UNIQUE(voter_id) di level database
    $insertVote = $pdo->prepare('INSERT INTO votes (voter_id, candidate_id, created_at) VALUES (?, ?, NOW())');
    $insertVote->execute([$voterId, $candidateId]);

    // Ubah status pemilih secara atomik dalam transaksi yang sama
    $updateVoter = $pdo->prepare('UPDATE voters SET status_memilih = 1 WHERE id = ? AND status_memilih = 0');
    $updateVoter->execute([$voterId]);
    if ($updateVoter->rowCount() !== 1) {
        throw new RuntimeException('Gagal mengunci status pemilih.');
    }

    $pdo->commit();

    clear_voter_session();
    session_regenerate_id(true);
    $_SESSION['just_voted'] = (string) $voter['nama'];
    redirect('pemilih/kandidat.php?selesai=1');
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    // Kode SQLSTATE 23000 (Integrity constraint violation / duplicate voter_id)
    if ((string) $e->getCode() === '23000') {
        clear_voter_session();
        set_flash('error', 'Anda sudah menggunakan hak pilih. Suara ganda ditolak oleh database.');
        redirect('login_pemilih.php');
    }

    set_flash('error', 'Terjadi kesalahan saat menyimpan suara. Silakan coba lagi.');
    redirect('pemilih/kandidat.php');
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    set_flash('error', 'Proses voting gagal diselesaikan. Silakan hubungi panitia.');
    redirect('pemilih/kandidat.php');
}
