<?php
declare(strict_types=1);

require_once __DIR__ . '/../koneksi.php';
require_once __DIR__ . '/../includes/auth.php';

$admin = require_admin();
$electionStatus = get_election_status($pdo);

$isAdminLayout = true;
$adminUsername = $admin['username'];
$activeMenu    = 'hasil';
$useChartJs    = ($electionStatus === 'ditutup');
$pageTitle     = 'Quick Count Hasil Pemilihan';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="min-h-[calc(100vh-4rem)] lg:pl-64">
  <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>

  <main class="flex-1 p-4 sm:p-6 lg:p-8 max-w-6xl mx-auto w-full">
    <?php require __DIR__ . '/../includes/flash.php'; ?>

    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-6 no-print">
      <div>
        <h1 class="text-2xl font-extrabold text-[#00041c]">Quick Count Pemilihan</h1>
        <p class="text-sm text-slate-500">Rekapitulasi perolehan suara resmi berdasarkan tabel votes.</p>
      </div>
      <?php if ($electionStatus === 'ditutup'): ?>
        <button type="button" onclick="window.print()" class="px-4 py-2 rounded-full bg-white border border-slate-200 hover:border-[#0045d5] text-xs font-semibold text-[#00041c]">
          Cetak Hasil Pemilihan
        </button>
      <?php endif; ?>
    </div>

    <?php if ($electionStatus !== 'ditutup'): ?>
      <!-- Hasil terkunci selama pemilihan berlangsung -->
      <section class="bg-white border border-slate-200/80 rounded-3xl p-8 sm:p-12 text-center shadow-sm">
        <div class="mx-auto w-16 h-16 rounded-2xl bg-[#eef7ff] border border-[#9dd5fa] text-[#0045d5] flex items-center justify-center mb-5">
          <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
          </svg>
        </div>
        <h2 class="text-xl font-bold text-[#00041c]">Quick Count Belum Dapat Diakses</h2>
        <p class="mt-2 max-w-md mx-auto text-sm text-slate-600">
          Sesuai ketentuan pemilihan, hasil perolehan suara hanya dapat dilihat oleh administrator setelah status pemilihan <strong>Ditutup</strong>.
        </p>
        <a href="<?= e(base_url('admin/pengaturan.php')) ?>" class="mt-6 inline-flex px-6 py-2.5 rounded-full bg-[#0045d5] hover:bg-[#001b7f] text-white text-sm font-semibold transition">
          Buka Pengaturan Pemilihan
        </a>
      </section>
    <?php else: ?>
      <?php
        $results = $pdo->query(
            'SELECT c.id, c.nomor_urut, c.nama, c.kelas, c.foto, COUNT(v.id) AS total_suara
             FROM candidates c
             LEFT JOIN votes v ON v.candidate_id = c.id
             GROUP BY c.id, c.nomor_urut, c.nama, c.kelas, c.foto
             ORDER BY total_suara DESC, c.nomor_urut ASC'
        )->fetchAll();

        $totalVotes  = 0;
        $maxVotes    = 0;
        foreach ($results as $r) {
            $cnt = (int) $r['total_suara'];
            $totalVotes += $cnt;
            if ($cnt > $maxVotes) {
                $maxVotes = $cnt;
            }
        }

        $winners = [];
        if ($maxVotes > 0) {
            foreach ($results as $r) {
                if ((int) $r['total_suara'] === $maxVotes) {
                    $winners[] = $r;
                }
            }
        }

        $chartLabels = [];
        $chartValues = [];
        foreach ($results as $r) {
            $chartLabels[] = 'No. ' . (int) $r['nomor_urut'] . ' ' . $r['nama'];
            $chartValues[] = (int) $r['total_suara'];
        }
      ?>

      <?php if (!empty($winners)): ?>
        <section class="mb-6 rounded-3xl bg-blue-band text-white p-6 sm:p-7 shadow-sm">
          <span class="inline-block px-3 py-1 rounded-full text-xs font-semibold bg-white/20 text-[#9dd5fa]">
            <?= count($winners) > 1 ? 'Perolehan Suara Tertinggi (Seri)' : 'Kandidat Peraih Suara Terbanyak' ?>
          </span>
          <div class="mt-3 flex flex-wrap items-center gap-5">
            <?php foreach ($winners as $w): ?>
              <?php $wPct = $totalVotes > 0 ? round(((int) $w['total_suara'] / $totalVotes) * 100, 1) : 0; ?>
              <div class="flex items-center gap-4 bg-[#00041c]/35 border border-white/15 rounded-2xl px-4 py-3">
                <img src="<?= e(candidate_photo_url($w['foto'])) ?>" alt="<?= e($w['nama']) ?>"
                     class="w-14 h-14 rounded-xl object-cover border border-white/30 bg-white">
                <div>
                  <div class="text-xs text-[#9dd5fa]">Nomor Urut <?= (int) $w['nomor_urut'] ?> &bull; <?= e($w['kelas']) ?></div>
                  <div class="text-lg font-extrabold"><?= e($w['nama']) ?></div>
                  <div class="text-sm font-semibold text-white">
                    <?= (int) $w['total_suara'] ?> Suara (<?= number_format($wPct, 1) ?>%)
                  </div>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        </section>
      <?php endif; ?>

      <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <section class="lg:col-span-7 bg-white border border-slate-200/80 rounded-2xl p-6 shadow-sm">
          <div class="flex items-center justify-between mb-4">
            <h2 class="text-base font-bold text-[#00041c]">Perolehan Suara Kandidat</h2>
            <span class="text-xs font-semibold text-slate-500">Total Suara Sah: <?= $totalVotes ?></span>
          </div>

          <?php if (empty($results)): ?>
            <p class="py-10 text-center text-sm text-slate-400">Belum ada kandidat terdaftar.</p>
          <?php else: ?>
            <div class="space-y-4">
              <?php foreach ($results as $r): ?>
                <?php
                  $votes = (int) $r['total_suara'];
                  $pct   = $totalVotes > 0 ? round(($votes / $totalVotes) * 100, 1) : 0;
                  $isTop = $maxVotes > 0 && $votes === $maxVotes;
                ?>
                <div class="rounded-2xl border <?= $isTop ? 'border-[#0045d5] bg-[#eef7ff]/70' : 'border-slate-200' ?> p-4">
                  <div class="flex items-center gap-4">
                    <img src="<?= e(candidate_photo_url($r['foto'])) ?>" alt="<?= e($r['nama']) ?>"
                         class="w-14 h-14 rounded-xl object-cover border border-slate-200 shrink-0">
                    <div class="flex-1 min-w-0">
                      <div class="flex items-center justify-between gap-2">
                        <div>
                          <span class="text-xs font-bold text-[#0045d5]">No. Urut <?= (int) $r['nomor_urut'] ?></span>
                          <h3 class="font-bold text-[#00041c] truncate"><?= e($r['nama']) ?></h3>
                          <span class="text-xs text-slate-500"><?= e($r['kelas']) ?></span>
                        </div>
                        <div class="text-right shrink-0">
                          <div class="text-lg font-extrabold text-[#00041c]"><?= $votes ?> suara</div>
                          <div class="text-xs font-semibold text-[#0045d5]"><?= number_format($pct, 1) ?>%</div>
                        </div>
                      </div>
                      <div class="mt-2.5 w-full bg-slate-100 rounded-full h-2.5 overflow-hidden">
                        <div class="h-2.5 rounded-full <?= $isTop ? 'bg-[#0045d5]' : 'bg-[#349dff]' ?>" style="width: <?= $pct ?>%"></div>
                      </div>
                    </div>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </section>

        <section class="lg:col-span-5 bg-white border border-slate-200/80 rounded-2xl p-6 shadow-sm">
          <h2 class="text-base font-bold text-[#00041c] mb-1">Grafik Hasil Pemilihan</h2>
          <p class="text-xs text-slate-500 mb-4">Visualisasi jumlah suara masing-masing kandidat.</p>

          <div class="relative h-72 flex items-center justify-center">
            <canvas id="quickCountChart"></canvas>
            <div id="quickCountFallback" class="hidden w-full space-y-3">
              <?php foreach ($results as $r): ?>
                <?php $pct = $totalVotes > 0 ? round(((int) $r['total_suara'] / $totalVotes) * 100, 1) : 0; ?>
                <div>
                  <div class="flex justify-between text-xs font-semibold mb-1">
                    <span>No. <?= (int) $r['nomor_urut'] ?> <?= e($r['nama']) ?></span>
                    <span><?= (int) $r['total_suara'] ?> (<?= number_format($pct, 1) ?>%)</span>
                  </div>
                  <div class="h-3 bg-slate-100 rounded-full overflow-hidden">
                    <div class="h-3 bg-[#0045d5] rounded-full" style="width: <?= $pct ?>%"></div>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>
          </div>
        </section>
      </div>
    <?php endif; ?>
  </main>
</div>

<?php if ($electionStatus === 'ditutup'): ?>
<script>
document.addEventListener('DOMContentLoaded', () => {
  window.EvotingCharts.renderBarOrDoughnut('quickCountChart', 'quickCountFallback', {
    type: 'bar',
    data: {
      labels: <?= json_encode($chartLabels, JSON_UNESCAPED_UNICODE) ?>,
      datasets: [{
        label: 'Jumlah Suara',
        data: <?= json_encode($chartValues) ?>,
        backgroundColor: ['#0045d5', '#349dff', '#001b7f', '#9dd5fa', '#00041c'],
        borderRadius: 8
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: {
        legend: { display: false }
      },
      scales: {
        y: {
          beginAtZero: true,
          ticks: { precision: 0 }
        }
      }
    }
  });
});
</script>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
