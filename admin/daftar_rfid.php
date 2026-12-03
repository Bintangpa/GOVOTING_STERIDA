<?php
declare(strict_types=1);

require_once __DIR__ . '/../koneksi.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/pagination.php';

$admin = require_admin();
$electionStatus = get_election_status($pdo);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf('admin/daftar_rfid.php');
    $action  = (string) ($_POST['action'] ?? '');
    $voterId = (int) ($_POST['voter_id'] ?? 0);

    if ($voterId <= 0) {
        set_flash('error', 'Pilih siswa terlebih dahulu.');
        redirect('admin/daftar_rfid.php');
    }

    if ($action === 'bind') {
        $rfidUid = normalize_rfid_uid((string) ($_POST['rfid_uid'] ?? ''));
        if ($rfidUid === null) {
            set_flash('error', 'UID kartu RFID wajib diisi atau di-scan.');
            redirect('admin/daftar_rfid.php?voter_id=' . $voterId);
        }

        $dup = $pdo->prepare('SELECT nama FROM voters WHERE rfid_uid = ? AND id != ? LIMIT 1');
        $dup->execute([$rfidUid, $voterId]);
        $owner = $dup->fetch();
        if ($owner) {
            set_flash('error', 'UID RFID "' . $rfidUid . '" sudah digunakan oleh ' . $owner['nama'] . '.');
            redirect('admin/daftar_rfid.php?voter_id=' . $voterId);
        }

        $upd = $pdo->prepare('UPDATE voters SET rfid_uid = ? WHERE id = ?');
        $upd->execute([$rfidUid, $voterId]);
        set_flash('success', 'UID RFID ' . $rfidUid . ' berhasil didaftarkan.');
        redirect('admin/daftar_rfid.php');
    }

    if ($action === 'unbind') {
        $upd = $pdo->prepare('UPDATE voters SET rfid_uid = NULL WHERE id = ?');
        $upd->execute([$voterId]);
        set_flash('success', 'UID RFID berhasil dilepas dari data siswa.');
        redirect('admin/daftar_rfid.php');
    }
}

$selectedVoterId = (int) ($_GET['voter_id'] ?? 0);
$allVotersForSelect = $pdo->query(
    'SELECT id, nama, kelas, rfid_uid
     FROM voters
     ORDER BY (rfid_uid IS NOT NULL) ASC, kelas ASC, nama ASC'
)->fetchAll();

$classList   = fetch_voter_classes($pdo);
$search      = trim((string) ($_GET['q'] ?? ''));
$filterKelas = trim((string) ($_GET['kelas'] ?? ''));
$currentPage = max(1, (int) ($_GET['page'] ?? 1));

$voterResult = fetch_filtered_voters_page(
    $pdo,
    $search,
    $filterKelas,
    'all',
    10,
    $currentPage,
    '(rfid_uid IS NOT NULL) ASC, kelas ASC, nama ASC',
    true
);
$voters     = $voterResult['rows'];
$pagination = $voterResult['pagination'];

$isAdminLayout = true;
$adminUsername = $admin['username'];
$activeMenu    = 'daftar_rfid';
$pageTitle     = 'Registrasi UID RFID';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="min-h-[calc(100vh-4rem)] lg:pl-64">
  <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>

  <main class="flex-1 p-4 sm:p-6 lg:p-8 max-w-6xl mx-auto w-full">
    <?php require __DIR__ . '/../includes/flash.php'; ?>

    <div class="mb-6">
      <h1 class="text-2xl font-extrabold text-[#00041c]">Registrasi Kartu RFID</h1>
      <p class="text-sm text-slate-500">Hubungkan kartu RFID siswa ke akun pemilih. Satu UID hanya dapat dimiliki satu siswa.</p>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
      <section class="lg:col-span-5 bg-white border border-slate-200/80 rounded-2xl p-6 shadow-sm h-fit">
        <h2 class="text-base font-bold text-[#00041c] mb-4">Daftarkan UID Baru</h2>
        <form method="POST" action="" class="space-y-4">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="bind">

          <div>
            <label for="voter_id" class="block text-xs font-semibold text-[#00041c] mb-1">Pilih Siswa</label>
            <select id="voter_id" name="voter_id" required
                    class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm bg-white focus:border-[#0045d5] outline-none">
              <option value="">-- Pilih Siswa --</option>
              <?php foreach ($allVotersForSelect as $v): ?>
                <option value="<?= (int) $v['id'] ?>" <?= $selectedVoterId === (int) $v['id'] ? 'selected' : '' ?>>
                  <?= e($v['nama']) ?> (<?= e($v['kelas']) ?>) <?= $v['rfid_uid'] ? '— [Sudah ada RFID]' : '— [Belum ada RFID]' ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div>
            <label for="rfid_uid" class="block text-xs font-semibold text-[#00041c] mb-1">Scan / Ketik UID RFID</label>
            <input type="text" id="rfid_uid" name="rfid_uid" required autocomplete="off" data-rfid-input="true"
                   placeholder="Tempel kartu ke reader atau ketik UID"
                   class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm font-mono uppercase tracking-wider focus:border-[#0045d5] outline-none">
            <p class="mt-1 text-[11px] text-slate-400">Contoh UID simulasi: A1B2C3D4</p>
          </div>

          <button type="submit" class="w-full py-2.5 px-4 rounded-full bg-[#0045d5] hover:bg-[#001b7f] text-white text-sm font-semibold shadow-sm transition">
            Simpan UID RFID
          </button>
        </form>
      </section>

      <section class="lg:col-span-7 bg-white border border-slate-200/80 rounded-2xl p-6 shadow-sm">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4">
          <h2 class="text-base font-bold text-[#00041c]">Status Kartu RFID Siswa</h2>
          <form method="GET" action="" class="flex flex-wrap gap-2">
            <input type="text" name="q" value="<?= e($search) ?>" placeholder="Cari nama atau kelas..."
                   class="rounded-xl border border-slate-300 px-3 py-1.5 text-xs focus:border-[#0045d5] outline-none">
            <select name="kelas" class="rounded-xl border border-slate-300 px-3 py-1.5 text-xs bg-white focus:border-[#0045d5] outline-none">
              <option value="">Semua Kelas</option>
              <?php foreach ($classList as $cls): ?>
                <option value="<?= e($cls) ?>" <?= $filterKelas === $cls ? 'selected' : '' ?>><?= e($cls) ?></option>
              <?php endforeach; ?>
            </select>
            <button type="submit" class="px-4 py-1.5 rounded-full bg-[#0045d5] hover:bg-[#001b7f] text-white text-xs font-semibold">Cari</button>
          </form>
        </div>
        <div class="overflow-x-auto">
          <table class="w-full text-sm text-left">
            <thead>
              <tr class="border-b border-slate-200 text-xs uppercase text-slate-500">
                <th class="py-2.5 pr-3">Nama &amp; Kelas</th>
                <th class="py-2.5 px-3">UID RFID</th>
                <th class="py-2.5 pl-3 text-right">Aksi</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
              <?php if (empty($voters)): ?>
                <tr>
                  <td colspan="3" class="py-10 text-center text-slate-400">Belum ada data pemilih.</td>
                </tr>
              <?php else: ?>
                <?php foreach ($voters as $v): ?>
                  <tr>
                    <td class="py-3 pr-3">
                      <div class="font-semibold text-[#00041c]"><?= e($v['nama']) ?></div>
                      <div class="text-xs text-slate-500"><?= e($v['kelas']) ?> &bull; Token: <span class="font-mono text-[#0045d5]"><?= e($v['token']) ?></span></div>
                    </td>
                    <td class="py-3 px-3">
                      <?php if ($v['rfid_uid']): ?>
                        <span class="inline-block px-3 py-1 rounded-full bg-[#eef7ff] border border-[#9dd5fa] text-[#0045d5] font-mono text-xs font-semibold">
                          <?= e($v['rfid_uid']) ?>
                        </span>
                      <?php else: ?>
                        <span class="text-xs text-slate-400">Belum terdaftar</span>
                      <?php endif; ?>
                    </td>
                    <td class="py-3 pl-3 text-right">
                      <?php if ($v['rfid_uid']): ?>
                        <form method="POST" action="" class="inline" onsubmit="return confirm('Lepas UID RFID dari <?= e($v['nama']) ?>?')">
                          <?= csrf_field() ?>
                          <input type="hidden" name="action" value="unbind">
                          <input type="hidden" name="voter_id" value="<?= (int) $v['id'] ?>">
                          <button type="submit" class="px-3 py-1 rounded-full text-xs font-semibold bg-rose-50 hover:bg-rose-100 text-rose-700">
                            Lepas
                          </button>
                        </form>
                      <?php else: ?>
                        <a href="<?= e(base_url('admin/daftar_rfid.php?voter_id=' . (int) $v['id'])) ?>"
                           class="px-3 py-1 rounded-full text-xs font-semibold bg-[#eef7ff] hover:bg-[#d8ecff] text-[#0045d5]">
                          Pilih
                        </a>
                      <?php endif; ?>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
        <?php render_pagination($pagination, [
            'q'     => $search,
            'kelas' => $filterKelas,
        ]); ?>
      </section>
    </div>
  </main>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
