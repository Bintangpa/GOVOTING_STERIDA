<?php
declare(strict_types=1);

require_once __DIR__ . '/koneksi.php';
require_once __DIR__ . '/includes/auth.php';

if (is_admin_logged_in()) {
    redirect('admin/dashboard.php');
}

$error = '';
$usernameInput = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf('login_admin.php');

    $usernameInput = trim((string) ($_POST['username'] ?? ''));
    $passwordInput = (string) ($_POST['password'] ?? '');

    if ($usernameInput === '' || $passwordInput === '') {
        $error = 'Username dan password wajib diisi.';
    } else {
        $stmt = $pdo->prepare('SELECT id, username, password FROM admins WHERE username = ? LIMIT 1');
        $stmt->execute([$usernameInput]);
        $admin = $stmt->fetch();

        if ($admin && password_verify($passwordInput, $admin['password'])) {
            login_admin_session($admin);
            set_flash('success', 'Selamat datang kembali, ' . $admin['username'] . '.');
            redirect('admin/dashboard.php');
        } else {
            $error = 'Username atau password salah.';
        }
    }
}

$electionStatus = get_election_status($pdo);
$pageTitle = 'Login Administrator';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<main class="max-w-md mx-auto px-4 py-12">
  <?php require __DIR__ . '/includes/flash.php'; ?>

  <div class="bg-white border border-slate-200/80 rounded-3xl p-7 sm:p-8 shadow-sm">
    <div class="mb-6">
      <div class="flex items-center gap-3 mb-3">
        <img src="<?= e(base_url(APP_FAVICON)) ?>" alt="Logo <?= e(APP_BRAND) ?>" class="w-11 h-11 object-contain shrink-0">
        <span class="inline-block px-3 py-1 rounded-full text-xs font-semibold bg-[#eef7ff] text-[#0045d5] border border-[#9dd5fa]">Portal Panitia</span>
      </div>
      <h1 class="text-2xl font-extrabold text-[#00041c]">Login Administrator</h1>
      <p class="mt-1 text-sm text-slate-500">Kelola kandidat, data pemilih, token, RFID, dan quick count.</p>
    </div>

    <?php if ($error !== ''): ?>
      <div class="mb-5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700 font-medium">
        <?= e($error) ?>
      </div>
    <?php endif; ?>

    <form method="POST" action="" class="space-y-4">
      <?= csrf_field() ?>
      <div>
        <label for="username" class="block text-sm font-semibold text-[#00041c] mb-1.5">Username</label>
        <input type="text" id="username" name="username" value="<?= e($usernameInput) ?>" required autofocus
               class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm focus:border-[#0045d5] focus:ring-2 focus:ring-[#9dd5fa] outline-none"
               placeholder="Masukkan username admin">
      </div>

      <div>
        <label for="password" class="block text-sm font-semibold text-[#00041c] mb-1.5">Password</label>
        <input type="password" id="password" name="password" required
               class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm focus:border-[#0045d5] focus:ring-2 focus:ring-[#9dd5fa] outline-none"
               placeholder="Masukkan password">
      </div>

      <button type="submit" class="w-full py-2.5 px-4 rounded-full bg-[#0045d5] hover:bg-[#001b7f] text-white font-semibold text-sm shadow-sm transition">
        Masuk ke Dashboard
      </button>
    </form>

    <div class="mt-6 pt-5 border-t border-slate-100 text-center">
      <a href="<?= e(base_url('index.php')) ?>" class="text-xs font-semibold text-slate-500 hover:text-[#0045d5]">
        Kembali ke Portal Pemilihan
      </a>
    </div>
  </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
