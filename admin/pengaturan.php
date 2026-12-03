<?php
declare(strict_types=1);

require_once __DIR__ . '/../koneksi.php';
require_once __DIR__ . '/../includes/auth.php';

$admin = require_admin();
$totalCandidates = (int) $pdo->query('SELECT COUNT(*) FROM candidates')->fetchColumn();
$totalVoters     = (int) $pdo->query('SELECT COUNT(*) FROM voters')->fetchColumn();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf('admin/pengaturan.php');
    $newStatus = ($_POST['status_pemilihan'] ?? '') === 'dibuka' ? 'dibuka' : 'ditutup';

    if ($newStatus === 'dibuka' && $totalCandidates < 3) {
        set_flash('error', 'Pemilihan tidak dapat dibuka sebelum terdapat minimal 3 kandidat.');
        redirect('admin/pengaturan.php');
    }

    $exists = (int) $pdo->query('SELECT COUNT(*) FROM settings')->fetchColumn();
    if ($exists === 0) {
        $stmt = $pdo->prepare('INSERT INTO settings (id, status_pemilihan) VALUES (1, ?)');
        $stmt->execute([$newStatus]);
    } else {
        $stmt = $pdo->prepare('UPDATE settings SET status_pemilihan = ? ORDER BY id ASC LIMIT 1');
        $stmt->execute([$newStatus]);
    }

    set_flash(
        'success',
        $newStatus === 'dibuka'
            ? 'Pemilihan resmi DIBUKA. Siswa kini dapat login dan memberikan suara.'
            : 'Pemilihan resmi DITUTUP. Quick Count kini dapat diakses oleh administrator.'
    );
    redirect('admin/pengaturan.php');
}

$electionStatus = get_election_status($pdo);

$isAdminLayout = true;
$adminUsername = $admin['username'];
$activeMenu    = 'pengaturan';
$pageTitle     = 'Pengaturan Status Pemilihan';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="min-h-[calc(100vh-4rem)] lg:pl-64">
  <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>

  <main class="flex-1 p-4 sm:p-6 lg:p-8 max-w-4xl mx-auto w-full">
    <?php require __DIR__ . '/../includes/flash.php'; ?>

    <div class="mb-6">
      <h1 class="text-2xl font-extrabold text-[#00041c]">Pengaturan Pemilihan</h1>
      <p class="text-sm text-slate-500">Kontrol pembukaan dan penutupan sesi pemungutan suara.</p>
    </div>

    <div class="bg-white border border-slate-200/80 rounded-3xl p-6 sm:p-8 shadow-sm">
      <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-6 border-b border-slate-100">
        <div>
          <span class="text-xs font-semibold uppercase tracking-wider text-slate-400">Status Saat Ini</span>
          <div class="mt-1 flex items-center gap-2.5">
            <span class="w-3 h-3 rounded-full <?= $electionStatus === 'dibuka' ? 'bg-emerald-500' : 'bg-[#0045d5]' ?>"></span>
            <span class="text-2xl font-extrabold <?= $electionStatus === 'dibuka' ? 'text-emerald-600' : 'text-[#001b7f]' ?>">
              <?= $electionStatus === 'dibuka' ? 'PEMILIHAN DIBUKA' : 'PEMILIHAN DITUTUP' ?>
            </span>
          </div>
        </div>

        <form method="POST" action="">
          <?= csrf_field() ?>
          <?php if ($electionStatus === 'dibuka'): ?>
            <input type="hidden" name="status_pemilihan" value="ditutup">
            <button type="submit"
                    onclick="return confirm('Tutup pemilihan sekarang? Pemilih tidak akan bisa mengirim suara dan hasil Quick Count akan terbuka.')"
                    class="px-6 py-3 rounded-full bg-[#001b7f] hover:bg-[#00041c] text-white text-sm font-semibold shadow-sm transition">
              Tutup Pemilihan
            </button>
          <?php else: ?>
            <input type="hidden" name="status_pemilihan" value="dibuka">
            <button type="submit"
                    onclick="return confirm('Buka pemilihan sekarang? Pemilih dapat mulai login dan memilih kandidat.')"
                    class="px-6 py-3 rounded-full bg-[#0045d5] hover:bg-[#001b7f] text-white text-sm font-semibold shadow-sm transition">
              Buka Pemilihan
            </button>
          <?php endif; ?>
        </form>
      </div>

      <div class="mt-6 grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
        <div class="rounded-2xl bg-[#f8fbff] border border-[#dce8f8] p-4">
          <div class="flex items-center justify-between">
            <span class="font-semibold text-[#00041c]">Kesiapan Kandidat</span>
            <span class="text-xs font-bold px-2.5 py-0.5 rounded-full <?= $totalCandidates >= 3 ? 'bg-[#eef7ff] text-[#0045d5] border border-[#9dd5fa]' : 'bg-amber-100 text-amber-700' ?>">
              <?= $totalCandidates >= 3 ? 'Siap' : 'Belum Memenuhi' ?>
            </span>
          </div>
          <p class="mt-1 text-xs text-slate-500">Tersedia <?= $totalCandidates ?> kandidat (minimal 3 kandidat).</p>
        </div>

        <div class="rounded-2xl bg-[#f8fbff] border border-[#dce8f8] p-4">
          <div class="flex items-center justify-between">
            <span class="font-semibold text-[#00041c]">Data Pemilih</span>
            <span class="text-xs font-bold px-2.5 py-0.5 rounded-full <?= $totalVoters > 0 ? 'bg-[#eef7ff] text-[#0045d5] border border-[#9dd5fa]' : 'bg-amber-100 text-amber-700' ?>">
              <?= $totalVoters ?> Siswa
            </span>
          </div>
          <p class="mt-1 text-xs text-slate-500">Siap menggunakan Token maupun kartu RFID.</p>
        </div>
      </div>

      <div class="mt-6 rounded-2xl bg-[#eef7ff] border border-[#9dd5fa] p-4 text-xs text-[#001b7f] space-y-1">
        <p><strong>Aturan Akses:</strong></p>
        <p>&bull; Saat status <strong>Dibuka</strong>: Pemilih dapat masuk bilik suara dan halaman Quick Count admin terkunci.</p>
        <p>&bull; Saat status <strong>Ditutup</strong>: Pemungutan suara ditolak di server dan halaman Quick Count admin dapat diakses.</p>
      </div>
    </div>
  </main>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
