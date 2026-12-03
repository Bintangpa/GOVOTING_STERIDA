<?php
declare(strict_types=1);

require_once __DIR__ . '/session.php';

/**
 * Normalisasi kode token pemilih (trim + huruf kapital).
 */
function normalize_token(string $token): string
{
    return strtoupper(trim($token));
}

/**
 * Normalisasi UID RFID (trim + huruf kapital). Mengembalikan null jika kosong.
 */
function normalize_rfid_uid(?string $uid): ?string
{
    $clean = strtoupper(trim((string) ($uid ?? '')));
    return $clean === '' ? null : $clean;
}

/**
 * Mengambil status pemilihan saat ini ('dibuka' atau 'ditutup').
 */
function get_election_status(PDO $pdo): string
{
    $stmt = $pdo->query('SELECT status_pemilihan FROM settings ORDER BY id ASC LIMIT 1');
    $status = $stmt->fetchColumn();
    return $status === 'dibuka' ? 'dibuka' : 'ditutup';
}

/**
 * Mengecek apakah admin sudah login.
 */
function is_admin_logged_in(): bool
{
    return !empty($_SESSION['admin_id']) && !empty($_SESSION['admin_username']);
}

/**
 * Memastikan halaman hanya diakses oleh administrator yang terautentikasi.
 */
function require_admin(): array
{
    if (!is_admin_logged_in()) {
        set_flash('error', 'Silakan login sebagai administrator terlebih dahulu.');
        redirect('login_admin.php');
    }

    return [
        'id'       => (int) $_SESSION['admin_id'],
        'username' => (string) $_SESSION['admin_username'],
    ];
}

/**
 * Melakukan login admin dan regenerasi session ID.
 */
function login_admin_session(array $admin): void
{
    session_regenerate_id(true);
    unset($_SESSION['voter_id'], $_SESSION['voter_login_method']);
    $_SESSION['admin_id'] = (int) $admin['id'];
    $_SESSION['admin_username'] = (string) $admin['username'];
}

/**
 * Menghapus session pemilih.
 */
function clear_voter_session(): void
{
    unset($_SESSION['voter_id'], $_SESSION['voter_login_method']);
}

/**
 * Melakukan login pemilih dan regenerasi session ID.
 */
function login_voter_session(int $voterId, string $method): void
{
    session_regenerate_id(true);
    unset($_SESSION['admin_id'], $_SESSION['admin_username']);
    $_SESSION['voter_id'] = $voterId;
    $_SESSION['voter_login_method'] = $method;
}

/**
 * Memastikan pemilih terautentikasi dan mengambil data pemilih terbaru dari database.
 */
function require_voter(PDO $pdo, bool $mustBeEligible = true): array
{
    if (empty($_SESSION['voter_id'])) {
        set_flash('error', 'Silakan login terlebih dahulu menggunakan Token atau RFID.');
        redirect('login_pemilih.php');
    }

    $stmt = $pdo->prepare('SELECT id, nama, kelas, token, status_memilih FROM voters WHERE id = ? LIMIT 1');
    $stmt->execute([(int) $_SESSION['voter_id']]);
    $voter = $stmt->fetch();

    if (!$voter) {
        clear_voter_session();
        set_flash('error', 'Data pemilih tidak ditemukan.');
        redirect('login_pemilih.php');
    }

    if ($mustBeEligible && (int) $voter['status_memilih'] === 1) {
        clear_voter_session();
        set_flash('error', 'Anda sudah menggunakan hak pilih.');
        redirect('login_pemilih.php');
    }

    return $voter;
}

/**
 * Mengembalikan URL gambar kandidat yang aman untuk ditampilkan.
 */
function candidate_photo_url(?string $foto): string
{
    $clean = trim((string) ($foto ?? ''));
    if ($clean !== '') {
        $relative = 'uploads/kandidat/' . basename($clean);
        $fullPath = __DIR__ . '/../' . $relative;
        if (is_file($fullPath)) {
            return base_url($relative);
        }
    }
    return base_url('assets/img/default-avatar.svg');
}

/**
 * Mengunggah foto kandidat dengan validasi tipe MIME, ekstensi, dan ukuran (maks 2 MB).
 */
function handle_candidate_photo_upload(array $file, ?string $oldFile = null): array
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return ['ok' => true, 'filename' => $oldFile];
    }

    if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'error' => 'Gagal mengunggah foto kandidat.'];
    }

    $maxBytes = 2 * 1024 * 1024;
    if (($file['size'] ?? 0) > $maxBytes) {
        return ['ok' => false, 'error' => 'Ukuran foto maksimal 2 MB.'];
    }

    $tmpName = (string) ($file['tmp_name'] ?? '');
    if ($tmpName === '' || !is_uploaded_file($tmpName)) {
        return ['ok' => false, 'error' => 'File unggahan tidak valid.'];
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($tmpName);
    $allowedMimes = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];

    if (!isset($allowedMimes[$mime])) {
        return ['ok' => false, 'error' => 'Format foto harus JPG, PNG, atau WEBP.'];
    }

    $uploadDir = __DIR__ . '/../uploads/kandidat';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    $newFilename = 'kandidat_' . bin2hex(random_bytes(8)) . '.' . $allowedMimes[$mime];
    $destination = $uploadDir . '/' . $newFilename;

    if (!move_uploaded_file($tmpName, $destination)) {
        return ['ok' => false, 'error' => 'Gagal menyimpan file foto kandidat.'];
    }

    if ($oldFile !== null && $oldFile !== '') {
        $oldPath = $uploadDir . '/' . basename($oldFile);
        if (is_file($oldPath)) {
            @unlink($oldPath);
        }
    }

    return ['ok' => true, 'filename' => $newFilename];
}

/**
 * Menghasilkan token unik acak yang belum terdaftar di tabel voters.
 */
function generate_unique_voter_token(PDO $pdo, string $prefix = 'EV', int $randomLength = 6): string
{
    $cleanPrefix = preg_replace('/[^A-Z0-9]/', '', strtoupper($prefix)) ?: 'EV';
    $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $maxIdx = strlen($alphabet) - 1;
    $checkStmt = $pdo->prepare('SELECT 1 FROM voters WHERE token = ? LIMIT 1');

    for ($attempt = 0; $attempt < 30; $attempt++) {
        $suffix = '';
        for ($i = 0; $i < $randomLength; $i++) {
            $suffix .= $alphabet[random_int(0, $maxIdx)];
        }
        $candidate = $cleanPrefix . $suffix;
        $checkStmt->execute([$candidate]);
        if (!$checkStmt->fetchColumn()) {
            return $candidate;
        }
    }

    return $cleanPrefix . strtoupper(bin2hex(random_bytes(4)));
}
