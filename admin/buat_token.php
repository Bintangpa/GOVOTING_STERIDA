<?php
declare(strict_types=1);

require_once __DIR__ . '/../koneksi.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/pagination.php';

$admin = require_admin();
$electionStatus = get_election_status($pdo);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf('admin/buat_token.php');
    $action = (string) ($_POST['action'] ?? '');
    $prefix = (string) ($_POST['prefix'] ?? 'EV');

    if ($action === 'regenerate_one') {
        $voterId = (int) ($_POST['voter_id'] ?? 0);
        if ($voterId > 0) {
            $check = $pdo->prepare('SELECT nama, status_memilih FROM voters WHERE id = ? LIMIT 1');
            $check->execute([$voterId]);
            $voter = $check->fetch();

            if (!$voter) {
                set_flash('error', 'Pemilih tidak ditemukan.');
            } elseif ((int) $voter['status_memilih'] === 1) {
                set_flash('error', 'Token tidak dapat diubah karena siswa sudah memilih.');
            } else {
                $newToken = generate_unique_voter_token($pdo, $prefix);
                $upd = $pdo->prepare('UPDATE voters SET token = ? WHERE id = ? AND status_memilih = 0');
                $upd->execute([$newToken, $voterId]);
                set_flash('success', 'Token baru untuk ' . $voter['nama'] . ': ' . $newToken);
            }
        }
        redirect('admin/buat_token.php');
    }

    if ($action === 'regenerate_all_unvoted') {
        $rows = $pdo->query('SELECT id FROM voters WHERE status_memilih = 0')->fetchAll();
        $upd = $pdo->prepare('UPDATE voters SET token = ? WHERE id = ? AND status_memilih = 0');
        $count = 0;

        foreach ($rows as $r) {
            $newToken = generate_unique_voter_token($pdo, $prefix);
            $upd->execute([$newToken, (int) $r['id']]);
            $count++;
        }

        set_flash('success', 'Berhasil memperbarui token unik untuk ' . $count . ' pemilih yang belum memilih.');
        redirect('admin/buat_token.php');
    }
}

$classList   = fetch_voter_classes($pdo);
$search      = trim((string) ($_GET['q'] ?? ''));
$filterKelas = trim((string) ($_GET['kelas'] ?? ''));
$currentPage = max(1, (int) ($_GET['page'] ?? 1));

$voterResult = fetch_filtered_voters_page($pdo, $search, $filterKelas, 'all', 10, $currentPage);
$voters      = $voterResult['rows'];
$pagination  = $voterResult['pagination'];

$isAdminLayout = true;
$adminUsername = $admin['username'];
$activeMenu    = 'buat_token';
$pageTitle     = 'Generate Token Pemilih';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="min-h-[calc(100vh-4rem)] lg:pl-64">
  <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>

  <main class="flex-1 p-4 sm:p-6 lg:p-8 max-w-6xl mx-auto w-full">
    <?php require __DIR__ . '/../includes/flash.php'; ?>

    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-6 no-print">
      <div>
        <h1 class="text-2xl font-extrabold text-[#00041c]">Generate Token Pemilih</h1>
        <p class="text-sm text-slate-500">Buat atau perbarui kode token unik untuk siswa yang belum memilih.</p>
      </div>
      <button type="button" onclick="window.print()" class="px-4 py-2 rounded-full bg-white border border-slate-200 hover:border-[#0045d5] text-xs font-semibold text-[#00041c]">
        Cetak Daftar Token
      </button>
    </div>

    <section class="bg-white border border-slate-200/80 rounded-2xl p-5 shadow-sm mb-6 no-print">
      <form method="POST" action="" class="flex flex-col sm:flex-row sm:items-end gap-4"
            onsubmit="return confirm('Perbarui token untuk SEMUA siswa yang belum memilih? Token lama mereka tidak akan berlaku lagi.')">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="regenerate_all_unvoted">
        <div>
          <label class="block text-xs font-semibold text-[#00041c] mb-1">Prefix Token</label>
          <input type="text" name="prefix" value="EV" maxlength="6"
                 class="w-36 rounded-xl border border-slate-300 px-3 py-2 text-sm font-mono uppercase focus:border-[#0045d5] outline-none">
        </div>
        <button type="submit" class="px-6 py-2.5 rounded-full bg-[#0045d5] hover:bg-[#001b7f] text-white text-sm font-semibold shadow-sm transition">
          Generate Ulang Semua Token (Belum Memilih)
        </button>
      </form>
    </section>

    <section class="bg-white border border-slate-200/80 rounded-2xl p-6 shadow-sm">
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4">
        <h2 class="text-base font-bold text-[#00041c]">Daftar Kartu Token Pemilih</h2>
        <form method="GET" action="" class="flex flex-wrap gap-2 no-print">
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
              <th class="py-2.5 pr-3">No</th>
              <th class="py-2.5 px-3">Nama Siswa</th>
              <th class="py-2.5 px-3">Kelas</th>
              <th class="py-2.5 px-3">Token Unik</th>
              <th class="py-2.5 px-3">Status</th>
              <th class="py-2.5 pl-3 text-right no-print">Aksi</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100">
            <?php if (empty($voters)): ?>
              <tr>
                <td colspan="6" class="py-10 text-center text-slate-400">Belum ada data siswa yang cocok.</td>
              </tr>
            <?php else: ?>
              <?php foreach ($voters as $idx => $v): ?>
                <tr>
                  <td class="py-3 pr-3 text-slate-500"><?= $pagination['offset'] + $idx + 1 ?></td>
                  <td class="py-3 px-3 font-semibold text-[#00041c]"><?= e($v['nama']) ?></td>
                  <td class="py-3 px-3 text-slate-600"><?= e($v['kelas']) ?></td>
                  <td class="py-3 px-3">
                    <span class="inline-block px-3 py-1 rounded-full bg-[#eef7ff] border border-[#9dd5fa] text-[#0045d5] font-mono text-xs font-bold tracking-wider">
                      <?= e($v['token']) ?>
                    </span>
                  </td>
                  <td class="py-3 px-3">
                    <?php if ((int) $v['status_memilih'] === 1): ?>
                      <span class="text-xs font-semibold text-[#0045d5]">Sudah Memilih</span>
                    <?php else: ?>
                      <span class="text-xs font-semibold text-slate-500">Belum Memilih</span>
                    <?php endif; ?>
                  </td>
                  <td class="py-3 pl-3 text-right no-print">
                    <?php if ((int) $v['status_memilih'] === 0): ?>
                      <form method="POST" action="" class="inline">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="regenerate_one">
                        <input type="hidden" name="voter_id" value="<?= (int) $v['id'] ?>">
                        <input type="hidden" name="prefix" value="EV">
                        <button type="submit" class="px-3.5 py-1.5 rounded-full text-xs font-semibold bg-[#eef7ff] hover:bg-[#d8ecff] text-[#0045d5]">
                          Acak Ulang
                        </button>
                      </form>
                    <?php else: ?>
                      <span class="text-xs text-slate-400">Terkunci</span>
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
  </main>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
