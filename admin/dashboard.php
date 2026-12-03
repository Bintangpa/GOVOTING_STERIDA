<?php
declare(strict_types=1);

require_once __DIR__ . '/../koneksi.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/pagination.php';

$admin = require_admin();
$electionStatus = get_election_status($pdo);

// Statistik global
$totalPemilih   = (int) $pdo->query('SELECT COUNT(*) FROM voters')->fetchColumn();
$sudahMemilih   = (int) $pdo->query('SELECT COUNT(*) FROM voters WHERE status_memilih = 1')->fetchColumn();
$belumMemilih   = max(0, $totalPemilih - $sudahMemilih);
$totalSuara     = (int) $pdo->query('SELECT COUNT(*) FROM votes')->fetchColumn();
$totalKandidat  = (int) $pdo->query('SELECT COUNT(*) FROM candidates')->fetchColumn();
$partisipasi    = $totalPemilih > 0 ? round(($sudahMemilih / $totalPemilih) * 100, 1) : 0.0;

// Daftar kelas unik untuk filter dropdown
$classList = fetch_voter_classes($pdo);

// Parameter pencarian nama, kelas, status, dan pagination (10 baris per halaman)
$searchQuery  = trim((string) ($_GET['q'] ?? ''));
$filterKelas  = trim((string) ($_GET['kelas'] ?? ''));
$filterStatus = (string) ($_GET['status'] ?? 'all');
$currentPage  = max(1, (int) ($_GET['page'] ?? 1));

$voterResult = fetch_filtered_voters_page($pdo, $searchQuery, $filterKelas, $filterStatus, 10, $currentPage);
$votersPage  = $voterResult['rows'];
$pagination  = $voterResult['pagination'];

// Statistik partisipasi per kelas
$classStats = $pdo->query(
    'SELECT kelas,
            COUNT(*) AS total,
            SUM(CASE WHEN status_memilih = 1 THEN 1 ELSE 0 END) AS sudah
     FROM voters
     GROUP BY kelas
     ORDER BY kelas ASC'
)->fetchAll();

$isAdminLayout = true;
$adminUsername = $admin['username'];
$activeMenu    = 'dashboard';
$useChartJs    = true;
$pageTitle     = 'Dashboard Admin';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="min-h-[calc(100vh-4rem)] lg:pl-64">
  <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>

  <main class="flex-1 p-4 sm:p-6 lg:p-8 max-w-7xl mx-auto w-full">
    <?php require __DIR__ . '/../includes/flash.php'; ?>

    <!-- Header Sapaan + Search Cepat -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-6">
      <div>
        <h1 class="text-2xl sm:text-3xl font-extrabold text-[#00041c] tracking-tight">
          Selamat datang, <span class="text-[#0045d5]"><?= e($admin['username']) ?></span>
        </h1>
        <p class="text-sm text-slate-500 mt-0.5">
          Ringkasan pemilihan ketua organisasi <?= e(SCHOOL_NAME) ?>.
        </p>
      </div>

      <form method="GET" action="#daftar-pemilih" class="flex items-center gap-2 w-full md:w-auto">
        <div class="relative flex-1 md:w-72">
          <input type="text" name="q" value="<?= e($searchQuery) ?>"
                 placeholder="Cari nama atau kelas siswa..."
                 class="w-full rounded-full bg-white border border-slate-200 pl-4 pr-10 py-2.5 text-sm text-[#00041c] placeholder-slate-400 focus:border-[#0045d5] focus:ring-2 focus:ring-[#9dd5fa] outline-none shadow-sm">
          <button type="submit" aria-label="Cari" class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-[#0045d5]">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
            </svg>
          </button>
        </div>
      </form>
    </div>

    <?php if ($totalKandidat < 3): ?>
      <div class="mb-6 rounded-2xl border border-[#9dd5fa] bg-[#eef7ff] px-4 py-3 text-sm text-[#001b7f] flex items-center justify-between gap-3">
        <span><strong>Perhatian:</strong> Saat ini baru terdapat <strong><?= $totalKandidat ?></strong> kandidat. Minimal diperlukan <strong>3 kandidat</strong> sebelum pemilihan dibuka.</span>
        <a href="<?= e(base_url('admin/kandidat.php')) ?>" class="shrink-0 font-bold text-[#0045d5] underline">Tambah Kandidat</a>
      </div>
    <?php endif; ?>

    <!-- Grid Utama 2 Kolom (Kiri: Kartu Biru + Tabel Pemilih | Kanan: Grafik + Kelas + Quick Count) -->
    <div class="grid grid-cols-1 xl:grid-cols-12 gap-6 items-start">

      <!-- Kolom Kiri (8/12) -->
      <div class="xl:col-span-8 space-y-6">

        <!-- Kartu Utama Biru Gradient (Gaya Referensi) -->
        <section class="bg-blue-band rounded-3xl p-6 sm:p-7 text-white shadow-xl shadow-blue-900/15">
          <div class="grid grid-cols-1 md:grid-cols-12 gap-6 items-center">
            <div class="md:col-span-6">
              <span class="text-xs font-semibold uppercase tracking-wider text-[#9dd5fa]">Total Suara Masuk</span>
              <div class="mt-1 flex items-baseline gap-2.5">
                <span class="text-4xl sm:text-5xl font-extrabold tracking-tight"><?= $totalSuara ?></span>
                <span class="text-sm font-semibold text-[#9dd5fa]">dari <?= $totalPemilih ?> pemilih</span>
              </div>

              <div class="mt-4">
                <div class="flex items-center justify-between text-xs mb-1.5">
                  <span class="text-blue-100">Tingkat Partisipasi</span>
                  <span class="font-bold text-white"><?= number_format($partisipasi, 1) ?>%</span>
                </div>
                <div class="w-full bg-white/20 rounded-full h-2 overflow-hidden">
                  <div class="bg-white h-2 rounded-full" style="width: <?= min(100, $partisipasi) ?>%"></div>
                </div>
              </div>
            </div>

            <div class="md:col-span-6 grid grid-cols-2 gap-3">
              <div class="rounded-2xl bg-[#00041c]/30 backdrop-blur border border-white/15 p-3.5">
                <span class="text-[11px] font-medium text-[#9dd5fa]">Sudah Memilih</span>
                <div class="mt-1 text-2xl font-extrabold"><?= $sudahMemilih ?></div>
              </div>
              <div class="rounded-2xl bg-[#00041c]/30 backdrop-blur border border-white/15 p-3.5">
                <span class="text-[11px] font-medium text-[#9dd5fa]">Belum Memilih</span>
                <div class="mt-1 text-2xl font-extrabold"><?= $belumMemilih ?></div>
              </div>
              <div class="rounded-2xl bg-[#00041c]/30 backdrop-blur border border-white/15 p-3.5">
                <span class="text-[11px] font-medium text-[#9dd5fa]">Kandidat</span>
                <div class="mt-1 text-2xl font-extrabold"><?= $totalKandidat ?></div>
              </div>
              <div class="rounded-2xl bg-[#00041c]/30 backdrop-blur border border-white/15 p-3.5">
                <span class="text-[11px] font-medium text-[#9dd5fa]">Total Pemilih</span>
                <div class="mt-1 text-2xl font-extrabold"><?= $totalPemilih ?></div>
              </div>
            </div>
          </div>

          <!-- 4 Tombol Aksi Cepat di Dalam Kartu Biru -->
          <div class="mt-6 pt-5 border-t border-white/15 grid grid-cols-2 sm:grid-cols-4 gap-3">
            <a href="<?= e(base_url('admin/kandidat.php')) ?>" class="flex items-center justify-center gap-2 rounded-2xl bg-white/15 hover:bg-white/25 border border-white/20 px-3 py-2.5 text-xs font-semibold transition">
              <span>+ Kandidat</span>
            </a>
            <a href="<?= e(base_url('admin/pemilih.php')) ?>" class="flex items-center justify-center gap-2 rounded-2xl bg-white/15 hover:bg-white/25 border border-white/20 px-3 py-2.5 text-xs font-semibold transition">
              <span>Data Pemilih</span>
            </a>
            <a href="<?= e(base_url('admin/buat_token.php')) ?>" class="flex items-center justify-center gap-2 rounded-2xl bg-white/15 hover:bg-white/25 border border-white/20 px-3 py-2.5 text-xs font-semibold transition">
              <span>Buat Token</span>
            </a>
            <a href="<?= e(base_url('admin/daftar_rfid.php')) ?>" class="flex items-center justify-center gap-2 rounded-2xl bg-white/15 hover:bg-white/25 border border-white/20 px-3 py-2.5 text-xs font-semibold transition">
              <span>Daftar RFID</span>
            </a>
          </div>
        </section>

        <!-- Tabel Pemilih dengan Pencarian Nama, Kelas & Pagination (10 per halaman) -->
        <section id="daftar-pemilih" class="bg-white border border-slate-200/80 rounded-3xl p-6 shadow-sm">
          <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-5">
            <div>
              <h2 class="text-lg font-bold text-[#00041c]">Data Status Pemilih</h2>
              <p class="text-xs text-slate-500">Menampilkan maksimal 10 siswa per halaman dengan pencarian nama &amp; filter kelas.</p>
            </div>
            <a href="<?= e(base_url('admin/pemilih.php')) ?>" class="text-xs font-semibold text-[#0045d5] hover:underline shrink-0">
              Kelola Semua Pemilih
            </a>
          </div>

          <!-- Form Pencarian & Filter -->
          <form method="GET" action="#daftar-pemilih" class="grid grid-cols-1 sm:grid-cols-12 gap-2.5 mb-5">
            <div class="sm:col-span-5">
              <input type="text" name="q" value="<?= e($searchQuery) ?>"
                     placeholder="Cari nama atau kelas..."
                     class="w-full rounded-xl border border-slate-200 bg-[#f8fbff] px-3.5 py-2 text-sm text-[#00041c] focus:bg-white focus:border-[#0045d5] outline-none">
            </div>

            <div class="sm:col-span-3">
              <select name="kelas" class="w-full rounded-xl border border-slate-200 bg-[#f8fbff] px-3 py-2 text-sm text-[#00041c] focus:bg-white focus:border-[#0045d5] outline-none">
                <option value="">Semua Kelas</option>
                <?php foreach ($classList as $cls): ?>
                  <option value="<?= e($cls) ?>" <?= $filterKelas === $cls ? 'selected' : '' ?>><?= e($cls) ?></option>
                <?php endforeach; ?>
              </select>
            </div>

            <div class="sm:col-span-2">
              <select name="status" class="w-full rounded-xl border border-slate-200 bg-[#f8fbff] px-3 py-2 text-sm text-[#00041c] focus:bg-white focus:border-[#0045d5] outline-none">
                <option value="all" <?= $filterStatus === 'all' ? 'selected' : '' ?>>Semua Status</option>
                <option value="0" <?= $filterStatus === '0' ? 'selected' : '' ?>>Belum</option>
                <option value="1" <?= $filterStatus === '1' ? 'selected' : '' ?>>Sudah</option>
              </select>
            </div>

            <div class="sm:col-span-2 flex gap-2">
              <button type="submit" class="flex-1 rounded-xl bg-[#0045d5] hover:bg-[#001b7f] text-white text-xs font-semibold px-3 py-2 transition">
                Cari
              </button>
              <?php if ($searchQuery !== '' || $filterKelas !== '' || $filterStatus !== 'all'): ?>
                <a href="<?= e(base_url('admin/dashboard.php')) ?>" class="rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-600 text-xs font-semibold px-3 py-2 flex items-center justify-center">
                  Reset
                </a>
              <?php endif; ?>
            </div>
          </form>

          <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
              <thead>
                <tr class="border-b border-slate-200 text-xs uppercase text-slate-500">
                  <th class="py-2.5 pr-3">No</th>
                  <th class="py-2.5 px-3">Nama Siswa</th>
                  <th class="py-2.5 px-3">Kelas</th>
                  <th class="py-2.5 px-3">Token</th>
                  <th class="py-2.5 px-3">RFID</th>
                  <th class="py-2.5 pl-3 text-right">Status</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-slate-100">
                <?php if (empty($votersPage)): ?>
                  <tr>
                    <td colspan="6" class="py-10 text-center text-sm text-slate-400">
                      Tidak ada data pemilih yang cocok dengan pencarian Anda.
                    </td>
                  </tr>
                <?php else: ?>
                  <?php foreach ($votersPage as $idx => $v): ?>
                    <tr class="hover:bg-[#f8fbff] transition">
                      <td class="py-3 pr-3 text-xs text-slate-500 font-medium"><?= $pagination['offset'] + $idx + 1 ?></td>
                      <td class="py-3 px-3 font-semibold text-[#00041c]"><?= e($v['nama']) ?></td>
                      <td class="py-3 px-3">
                        <span class="inline-block px-2.5 py-0.5 rounded-full text-xs font-medium bg-slate-100 text-slate-700">
                          <?= e($v['kelas']) ?>
                        </span>
                      </td>
                      <td class="py-3 px-3 font-mono text-xs font-bold text-[#0045d5]"><?= e($v['token']) ?></td>
                      <td class="py-3 px-3">
                        <?php if ($v['rfid_uid']): ?>
                          <span class="inline-block px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-[#eef7ff] text-[#001b7f] border border-[#9dd5fa]">
                            Terdaftar
                          </span>
                        <?php else: ?>
                          <span class="text-xs text-slate-400">Belum</span>
                        <?php endif; ?>
                      </td>
                      <td class="py-3 pl-3 text-right">
                        <?php if ((int) $v['status_memilih'] === 1): ?>
                          <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                            Sudah Memilih
                          </span>
                        <?php else: ?>
                          <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-semibold bg-amber-50 text-amber-700 border border-amber-200">
                            Belum Memilih
                          </span>
                        <?php endif; ?>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                <?php endif; ?>
              </tbody>
            </table>
          </div>

          <?php render_pagination($pagination, [
              'q'      => $searchQuery,
              'kelas'  => $filterKelas,
              'status' => $filterStatus !== 'all' ? $filterStatus : '',
          ]); ?>
        </section>
      </div>

      <!-- Kolom Kanan (4/12) -->
      <div class="xl:col-span-4 space-y-6">

        <!-- Kartu Grafik Partisipasi -->
        <section class="bg-white border border-slate-200/80 rounded-3xl p-6 shadow-sm">
          <div class="flex items-center justify-between mb-1">
            <h2 class="text-base font-bold text-[#00041c]">Grafik Partisipasi</h2>
            <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-[#eef7ff] text-[#0045d5]">
              <?= number_format($partisipasi, 1) ?>%
            </span>
          </div>
          <p class="text-xs text-slate-500 mb-4">Proporsi pemilih yang telah menggunakan hak pilih.</p>

          <div class="relative h-56 flex items-center justify-center">
            <canvas id="participationChart"></canvas>
            <div id="participationFallback" class="hidden w-full space-y-4">
              <div>
                <div class="flex justify-between text-xs font-semibold mb-1">
                  <span class="text-[#0045d5]">Sudah Memilih</span>
                  <span><?= $sudahMemilih ?> (<?= number_format($partisipasi, 1) ?>%)</span>
                </div>
                <div class="h-3 bg-slate-100 rounded-full overflow-hidden">
                  <div class="h-3 bg-[#0045d5] rounded-full" style="width: <?= $partisipasi ?>%"></div>
                </div>
              </div>
              <div>
                <?php $belumPct = $totalPemilih > 0 ? round(($belumMemilih / $totalPemilih) * 100, 1) : 0; ?>
                <div class="flex justify-between text-xs font-semibold mb-1">
                  <span class="text-[#001b7f]">Belum Memilih</span>
                  <span><?= $belumMemilih ?> (<?= number_format($belumPct, 1) ?>%)</span>
                </div>
                <div class="h-3 bg-slate-100 rounded-full overflow-hidden">
                  <div class="h-3 bg-[#9dd5fa] rounded-full" style="width: <?= $belumPct ?>%"></div>
                </div>
              </div>
            </div>
          </div>
        </section>

        <!-- Kartu Rekap per Kelas -->
        <section class="bg-white border border-slate-200/80 rounded-3xl p-6 shadow-sm">
          <div class="flex items-center justify-between mb-4">
            <div>
              <h2 class="text-base font-bold text-[#00041c]">Rekap per Kelas</h2>
              <p class="text-xs text-slate-500">Klik kelas untuk memfilter tabel.</p>
            </div>
          </div>

          <?php if (empty($classStats)): ?>
            <p class="py-6 text-center text-xs text-slate-400">Belum ada data kelas.</p>
          <?php else: ?>
            <div class="space-y-3 max-h-72 overflow-y-auto pr-1">
              <?php foreach ($classStats as $row): ?>
                <?php
                  $cTotal = (int) $row['total'];
                  $cSudah = (int) $row['sudah'];
                  $cPct   = $cTotal > 0 ? round(($cSudah / $cTotal) * 100, 0) : 0;
                ?>
                <a href="?kelas=<?= e(urlencode((string) $row['kelas'])) ?>#daftar-pemilih"
                   class="block rounded-2xl bg-[#f8fbff] hover:bg-[#eef7ff] border border-[#dce8f8] px-4 py-3 transition">
                  <div class="flex items-center justify-between text-xs font-bold text-[#00041c]">
                    <span><?= e($row['kelas']) ?></span>
                    <span class="text-[#0045d5]"><?= $cSudah ?> / <?= $cTotal ?> (<?= $cPct ?>%)</span>
                  </div>
                  <div class="mt-2 h-1.5 w-full bg-white rounded-full overflow-hidden border border-[#dce8f8]">
                    <div class="h-full bg-[#0045d5] rounded-full" style="width: <?= $cPct ?>%"></div>
                  </div>
                </a>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </section>

        <!-- Kartu Aksi Quick Count & Status -->
        <section class="bg-white border-2 border-[#9dd5fa] rounded-3xl p-6 shadow-sm">
          <span class="text-[11px] font-bold uppercase tracking-wider text-[#0045d5]">Kontrol Pemilihan</span>
          <h3 class="mt-1 text-lg font-extrabold text-[#00041c]">
            <?= $electionStatus === 'dibuka' ? 'Pemungutan Suara Aktif' : 'Hasil Quick Count Siap' ?>
          </h3>
          <p class="mt-1.5 text-xs text-slate-600 leading-relaxed">
            <?= $electionStatus === 'dibuka'
              ? 'Tutup pemilihan apabila waktu pemungutan suara berakhir agar hasil Quick Count dapat dibuka.'
              : 'Pemilihan sedang ditutup. Anda dapat melihat rekap perolehan suara dan grafik pemenang.' ?>
          </p>
          <div class="mt-4 flex flex-wrap gap-2">
            <a href="<?= e(base_url('admin/pengaturan.php')) ?>" class="px-4 py-2 rounded-full bg-slate-100 hover:bg-slate-200 text-[#00041c] text-xs font-semibold transition">
              Atur Status
            </a>
            <a href="<?= e(base_url('admin/hasil.php')) ?>" class="px-5 py-2 rounded-full bg-[#0045d5] hover:bg-[#001b7f] text-white text-xs font-semibold shadow-sm transition">
              Buka Quick Count
            </a>
          </div>
        </section>

      </div>
    </div>
  </main>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
  window.EvotingCharts.renderBarOrDoughnut('participationChart', 'participationFallback', {
    type: 'doughnut',
    data: {
      labels: ['Sudah Memilih', 'Belum Memilih'],
      datasets: [{
        data: [<?= $sudahMemilih ?>, <?= $belumMemilih ?>],
        backgroundColor: ['#0045d5', '#9dd5fa'],
        borderWidth: 0
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: {
        legend: { position: 'bottom' }
      },
      cutout: '68%'
    }
  });
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
