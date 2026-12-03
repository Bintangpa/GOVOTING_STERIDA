<?php
declare(strict_types=1);

require_once __DIR__ . '/koneksi.php';
require_once __DIR__ . '/includes/auth.php';

if (!empty($_SESSION['voter_id'])) {
    redirect('pemilih/kandidat.php');
}

$electionStatus = get_election_status($pdo);
$error = '';
$tokenInput = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf('login_pemilih.php');

    $tokenInput = normalize_token((string) ($_POST['token'] ?? ''));

    if ($tokenInput === '') {
        $error = 'Kode token wajib diisi.';
    } else {
        $stmt = $pdo->prepare('SELECT id, nama, kelas, status_memilih FROM voters WHERE token = ? LIMIT 1');
        $stmt->execute([$tokenInput]);
        $voter = $stmt->fetch();

        if (!$voter) {
            $error = 'Token tidak terdaftar. Pastikan kode token Anda benar.';
        } elseif ((int) $voter['status_memilih'] === 1) {
            $error = 'Anda sudah menggunakan hak pilih.';
        } elseif ($electionStatus !== 'dibuka') {
            $error = 'Pemilihan saat ini sedang ditutup oleh administrator.';
        } else {
            login_voter_session((int) $voter['id'], 'token');
            set_flash('success', 'Autentikasi token berhasil. Selamat memilih, ' . $voter['nama'] . '.');
            redirect('pemilih/kandidat.php');
        }
    }
}

$pageTitle = 'Login Pemilih (Token)';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<main class="max-w-md mx-auto px-4 py-12">
  <?php require __DIR__ . '/includes/flash.php'; ?>

  <div class="bg-white border border-slate-200/80 rounded-3xl p-7 sm:p-8 shadow-sm">
    <div class="grid grid-cols-2 gap-2 p-1 bg-[#eef7ff] rounded-full mb-6 text-xs font-semibold">
      <a href="<?= e(base_url('login_pemilih.php')) ?>" class="text-center py-2 rounded-full bg-[#0045d5] text-white shadow-sm">
        Login Token
      </a>
      <a href="<?= e(base_url('login_rfid.php')) ?>" class="text-center py-2 rounded-full text-[#001b7f] hover:bg-white/70">
        Login RFID
      </a>
    </div>

    <div class="mb-6 flex items-center gap-3.5">
      <img src="<?= e(base_url(APP_FAVICON)) ?>" alt="Logo <?= e(APP_BRAND) ?>" class="w-12 h-12 object-contain shrink-0">
      <div>
        <h1 class="text-2xl font-extrabold text-[#00041c]">Login Pemilih (Token)</h1>
        <p class="mt-0.5 text-sm text-slate-500">Masukkan kode token unik siswa untuk masuk ke bilik suara.</p>
      </div>
    </div>

    <?php if ($electionStatus !== 'dibuka'): ?>
      <div class="mb-5 rounded-xl border border-[#9dd5fa] bg-[#eef7ff] px-4 py-3 text-xs text-[#001b7f] font-medium">
        Status pemilihan saat ini <strong>Ditutup</strong>. Anda belum dapat memberikan suara.
      </div>
    <?php endif; ?>

    <?php if ($error !== ''): ?>
      <div class="mb-5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700 font-medium">
        <?= e($error) ?>
      </div>
    <?php endif; ?>

    <form method="POST" action="" class="space-y-4">
      <?= csrf_field() ?>
      <div>
        <label for="token" class="block text-sm font-semibold text-[#00041c] mb-1.5">Kode Token Pemilih</label>
        <input type="text" id="token" name="token" value="<?= e($tokenInput) ?>" required autofocus autocomplete="off"
               class="w-full rounded-xl border border-slate-300 px-4 py-3 text-base font-mono uppercase tracking-widest focus:border-[#0045d5] focus:ring-2 focus:ring-[#9dd5fa] outline-none"
               placeholder="Contoh: EV001A">
      </div>

      <button type="submit" class="w-full py-3 px-4 rounded-full bg-[#0045d5] hover:bg-[#001b7f] text-white font-semibold text-sm shadow-sm transition">
        Masuk ke Bilik Suara
      </button>
    </form>

    <div class="mt-6 pt-5 border-t border-slate-100 flex items-center justify-between text-xs">
      <a href="<?= e(base_url('index.php')) ?>" class="text-slate-500 hover:text-[#0045d5]">Beranda</a>
      <a href="<?= e(base_url('login_rfid.php')) ?>" class="text-[#0045d5] font-semibold hover:underline">Gunakan Kartu RFID</a>
    </div>
  </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
