<?php
declare(strict_types=1);

require_once __DIR__ . '/../koneksi.php';
require_once __DIR__ . '/../includes/auth.php';

$electionStatus = get_election_status($pdo);

// Halaman konfirmasi selesai setelah suara berhasil disimpan
if (isset($_GET['selesai']) && $_GET['selesai'] === '1' && !empty($_SESSION['just_voted'])) {
    $votedName = (string) $_SESSION['just_voted'];
    unset($_SESSION['just_voted']);
    clear_voter_session();

    $pageTitle = 'Suara Berhasil Disimpan';
    require_once __DIR__ . '/../includes/header.php';
    require_once __DIR__ . '/../includes/navbar.php';
    ?>
    <main class="max-w-lg mx-auto px-4 py-14">
      <div class="bg-white border border-slate-200/80 rounded-3xl p-8 text-center shadow-sm">
        <div class="mx-auto w-16 h-16 rounded-2xl bg-[#eef7ff] border border-[#9dd5fa] text-[#0045d5] flex items-center justify-center mb-5">
          <svg class="w-9 h-9" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M5 13l4 4L19 7"/>
          </svg>
        </div>
        <h1 class="text-2xl font-extrabold text-[#00041c]">Terima Kasih, <?= e($votedName) ?>!</h1>
        <p class="mt-2 text-sm text-slate-600 leading-relaxed">
          Suara Anda telah berhasil dicatat ke database. Status hak pilih Anda kini telah dikunci agar tidak dapat digunakan kembali.
        </p>
        <div class="mt-6 rounded-2xl bg-[#eef7ff] border border-[#9dd5fa] p-4 text-xs font-semibold text-[#001b7f]">
          Satu Siswa = Satu Akun = Satu Suara
        </div>
        <div class="mt-7 flex flex-col sm:flex-row gap-3 justify-center">
          <a href="<?= e(base_url('login_pemilih.php')) ?>" class="px-6 py-2.5 rounded-full bg-[#0045d5] hover:bg-[#001b7f] text-white text-sm font-semibold transition">
            Selesai &amp; Kembali ke Login
          </a>
          <a href="<?= e(base_url('index.php')) ?>" class="px-6 py-2.5 rounded-full bg-slate-100 hover:bg-slate-200 text-[#00041c] text-sm font-semibold transition">
            Beranda
          </a>
        </div>
      </div>
    </main>
    <?php
    require_once __DIR__ . '/../includes/footer.php';
    exit;
}

$voter = require_voter($pdo, true);

if ($electionStatus !== 'dibuka') {
    clear_voter_session();
    set_flash('error', 'Pemilihan sedang ditutup. Pemungutan suara tidak dapat dilakukan.');
    redirect('index.php');
}

$candidates = $pdo->query('SELECT id, nomor_urut, nama, kelas, foto, visi, misi FROM candidates ORDER BY nomor_urut ASC')->fetchAll();

$pageTitle = 'Bilik Suara Digital';
$bodyClass = 'ev-sky-page text-white min-h-screen antialiased';
$navbarTheme = 'sky';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<!-- Dekorasi awan bergerak di latar belakang -->
<div class="pointer-events-none fixed inset-0 overflow-hidden -z-0" aria-hidden="true">
  <span class="ev-cloud" style="top: 12%; left: -10%; width: 340px; height: 120px; animation-duration: 48s;"></span>
  <span class="ev-cloud" style="top: 58%; left: -20%; width: 420px; height: 140px; animation-duration: 64s; animation-delay: -20s;"></span>
  <span class="ev-cloud" style="top: 32%; left: -15%; width: 260px; height: 90px; animation-duration: 40s; animation-delay: -12s; opacity: .45;"></span>
  <span class="ev-cloud" style="top: 80%; left: -12%; width: 300px; height: 100px; animation-duration: 56s; animation-delay: -34s; opacity: .5;"></span>
</div>

<main class="relative z-10 max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 pt-8 pb-16 sm:pt-10">
  <?php require __DIR__ . '/../includes/flash.php'; ?>

  <!-- Judul bergaya poster -->
  <header class="text-center ev-fade-up">
    <p class="text-[11px] sm:text-xs font-bold uppercase tracking-[0.35em] text-white/85">
      <?= e(APP_BRAND) ?> &bull; <?= e(SCHOOL_NAME) ?>
    </p>
    <h1 class="mt-3 text-3xl sm:text-5xl md:text-6xl font-extrabold tracking-tight leading-tight text-white drop-shadow-[0_4px_18px_rgba(0,27,127,0.35)]">
      Calon Ketua Organisasi
    </h1>
    <p class="mt-4 inline-flex flex-wrap items-center justify-center gap-x-2 gap-y-1 px-4 py-2 rounded-full bg-white/15 border border-white/25 backdrop-blur text-xs sm:text-sm text-white">
      <span>Pemilih: <strong><?= e($voter['nama']) ?></strong> (<?= e($voter['kelas']) ?>)</span>
      <span class="opacity-60">&bull;</span>
      <span>Metode: <strong class="uppercase"><?= e($_SESSION['voter_login_method'] ?? 'token') ?></strong></span>
      <span class="opacity-60">&bull;</span>
      <span>Pilih <strong>1 kandidat</strong></span>
    </p>
  </header>

  <?php if (empty($candidates)): ?>
    <div class="mt-12 max-w-md mx-auto rounded-3xl bg-white/15 border border-white/25 backdrop-blur p-10 text-center text-sm">
      Belum ada kandidat yang tersedia. Silakan hubungi panitia pemilihan.
    </div>
  <?php else: ?>
    <div class="mt-10 sm:mt-14 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-8 sm:gap-10 justify-items-center">
      <?php foreach ($candidates as $i => $cand): ?>
        <?php
          $payload = json_encode([
              'id'    => (int) $cand['id'],
              'nomor' => (int) $cand['nomor_urut'],
              'nama'  => (string) $cand['nama'],
              'kelas' => (string) $cand['kelas'],
              'foto'  => candidate_photo_url($cand['foto']),
              'visi'  => (string) ($cand['visi'] ?? ''),
              'misi'  => (string) ($cand['misi'] ?? ''),
          ], JSON_UNESCAPED_UNICODE);
        ?>
        <article class="ev-candidate w-full max-w-[320px] ev-fade-up" style="animation-delay: <?= 150 + $i * 140 ?>ms;">
          <div class="ev-float" style="animation-delay: <?= $i * -1.6 ?>s;">
            <!-- Kartu foto dengan efek tilt, zoom & kilau -->
            <button type="button"
                    id="candidateCardBtn-<?= (int) $cand['id'] ?>"
                    class="ev-tilt ev-card-btn group relative block w-full aspect-[4/5] rounded-2xl overflow-hidden bg-gradient-to-b from-white via-[#eef7ff] to-[#9dd5fa]/50 border-2 border-white/80 shadow-[0_25px_50px_-15px_rgba(0,4,28,0.45)] focus:outline-none focus-visible:ring-4 focus-visible:ring-[#9dd5fa]"
                    data-candidate="<?= e($payload) ?>"
                    onclick="toggleCandidateVisiMisi(JSON.parse(this.dataset.candidate))"
                    aria-expanded="false"
                    aria-label="Lihat visi dan misi <?= e($cand['nama']) ?>">
              <img src="<?= e(candidate_photo_url($cand['foto'])) ?>" alt="<?= e($cand['nama']) ?>"
                   class="ev-photo absolute inset-0 w-full h-full object-cover object-top">
              <span class="ev-shine" aria-hidden="true"></span>
              <span class="absolute inset-x-0 bottom-0 h-1/3 bg-gradient-to-t from-[#001b7f]/65 to-transparent"></span>

              <span class="absolute top-4 left-4 w-11 h-11 rounded-2xl bg-[#0045d5] text-white text-lg font-extrabold flex items-center justify-center shadow-lg border border-white/30">
                <?= (int) $cand['nomor_urut'] ?>
              </span>
              <span class="absolute bottom-4 inset-x-0 mx-auto w-fit px-4 py-1.5 rounded-full bg-white text-[#001b7f] text-[11px] font-bold shadow opacity-0 translate-y-2 group-hover:opacity-100 group-hover:translate-y-0 transition duration-300">
                Lihat Visi &amp; Misi
              </span>
            </button>
          </div>

          <!-- Nama di bawah foto seperti referensi -->
          <div class="mt-5 text-center">
            <h2 class="text-lg sm:text-xl font-extrabold tracking-tight text-white drop-shadow-sm"><?= e($cand['nama']) ?></h2>
            <p class="text-xs font-semibold text-[#9dd5fa] mt-0.5"><?= e($cand['kelas']) ?></p>
            <button type="button"
                    data-candidate="<?= e($payload) ?>"
                    onclick="openVoteConfirm(JSON.parse(this.dataset.candidate))"
                    class="mt-4 inline-flex items-center justify-center px-7 py-2.5 rounded-full bg-white hover:bg-[#9dd5fa] text-[#001b7f] text-sm font-bold shadow-lg shadow-[#00041c]/20 transition duration-300 hover:-translate-y-0.5">
              Pilih No. <?= (int) $cand['nomor_urut'] ?>
            </button>
          </div>
        </article>
      <?php endforeach; ?>
    </div>

    <!-- Panel Visi & Misi Ekspansif (Fokus Teks + Ikon + Latar Terang Transparan) -->
    <section id="visiMisiDrawer" class="ev-drawer mt-10 sm:mt-12" aria-live="polite">
      <div class="ev-drawer-inner">
        <div id="visiMisiCard" class="bg-white/90 backdrop-blur-xl text-[#00041c] rounded-xl border border-white shadow-2xl shadow-[#001b7f]/25 p-5 sm:p-7">
          <div class="flex items-center justify-between gap-4 pb-4 border-b border-slate-200/80">
            <div class="flex items-center gap-2.5 min-w-0">
              <span id="drawerNomor" class="px-3 py-1 rounded-lg bg-[#0045d5] text-white text-xs font-extrabold shrink-0"></span>
              <span id="drawerNama" class="text-sm sm:text-base font-bold text-[#00041c] truncate"></span>
            </div>
            <button type="button" onclick="closeCandidateVisiMisi()" class="w-8 h-8 rounded-lg bg-slate-100 hover:bg-slate-200 border border-slate-200 text-[#00041c] flex items-center justify-center text-lg leading-none transition shrink-0" aria-label="Tutup">&times;</button>
          </div>

          <div class="mt-5 grid grid-cols-1 md:grid-cols-2 gap-4 sm:gap-5">
            <div id="drawerVisiBox" class="ev-reveal-up rounded-lg bg-[#eef7ff]/85 border border-[#9dd5fa]/70 p-5" style="animation-delay: 60ms;">
              <div class="flex items-center gap-3 mb-3">
                <span class="w-9 h-9 rounded-lg bg-[#0045d5] text-white flex items-center justify-center shrink-0 shadow-sm">
                  <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                  </svg>
                </span>
                <h3 class="text-sm font-extrabold uppercase tracking-wider text-[#001b7f]">Visi</h3>
              </div>
              <p id="drawerVisi" class="text-sm sm:text-base text-slate-700 leading-relaxed whitespace-pre-line"></p>
            </div>

            <div id="drawerMisiBox" class="ev-reveal-up rounded-lg bg-[#eef7ff]/85 border border-[#9dd5fa]/70 p-5" style="animation-delay: 160ms;">
              <div class="flex items-center gap-3 mb-3">
                <span class="w-9 h-9 rounded-lg bg-[#0045d5] text-white flex items-center justify-center shrink-0 shadow-sm">
                  <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
                  </svg>
                </span>
                <h3 class="text-sm font-extrabold uppercase tracking-wider text-[#001b7f]">Misi</h3>
              </div>
              <p id="drawerMisi" class="text-sm sm:text-base text-slate-700 leading-relaxed whitespace-pre-line"></p>
            </div>
          </div>
        </div>
      </div>
    </section>
  <?php endif; ?>
</main>

<!-- Modal Konfirmasi Pilihan -->
<div id="voteConfirmModal" class="fixed inset-0 z-[60] hidden items-center justify-center bg-[#00041c]/65 backdrop-blur-md p-4"
     onclick="if (event.target === this) closeVoteConfirm()">
  <div class="ev-zoom-in bg-white text-[#00041c] rounded-3xl max-w-md w-full p-6 sm:p-7 shadow-2xl border border-slate-200">
    <span class="inline-block px-3 py-1 rounded-full text-xs font-semibold bg-[#eef7ff] text-[#0045d5] border border-[#9dd5fa]">Konfirmasi Pilihan</span>
    <h3 class="mt-3 text-xl font-extrabold">Yakin dengan pilihan Anda?</h3>
    <p class="mt-2 text-sm text-slate-600">Anda akan memberikan satu-satunya hak suara Anda kepada:</p>

    <div class="mt-4 rounded-2xl bg-[#eef7ff] border border-[#9dd5fa] p-3 flex items-center gap-3.5">
      <img id="confirmPhoto" src="" alt="" class="w-14 h-14 rounded-xl object-cover object-top bg-white border border-[#9dd5fa] shrink-0">
      <div>
        <div id="confirmNumber" class="text-xs font-bold text-[#0045d5] uppercase"></div>
        <div id="confirmName" class="text-lg font-extrabold leading-tight"></div>
        <div id="confirmClass" class="text-xs text-[#001b7f]"></div>
      </div>
    </div>

    <p class="mt-3 text-xs text-rose-600 font-medium">
      Setelah dikonfirmasi, pilihan tidak dapat diubah dan akun/kartu RFID Anda akan terkunci.
    </p>

    <form method="POST" action="<?= e(base_url('pemilih/simpan_suara.php')) ?>" class="mt-6 flex items-center justify-end gap-3" onsubmit="document.getElementById('confirmSubmitBtn').disabled = true;">
      <?= csrf_field() ?>
      <input type="hidden" name="candidate_id" id="confirmCandidateId" value="">
      <button type="button" onclick="closeVoteConfirm()" class="px-5 py-2.5 rounded-full bg-slate-100 hover:bg-slate-200 text-[#00041c] text-sm font-semibold transition">
        Batal
      </button>
      <button type="submit" id="confirmSubmitBtn" class="px-6 py-2.5 rounded-full bg-[#0045d5] hover:bg-[#001b7f] disabled:opacity-60 text-white text-sm font-semibold shadow-sm transition">
        Ya, Simpan Suara Saya
      </button>
    </form>
  </div>
</div>

<script>
let activeCandidateId = null;

function restartAnim(el) {
  if (!el) return;
  el.style.animation = 'none';
  void el.offsetWidth;
  el.style.animation = '';
}

function toggleCandidateVisiMisi(c) {
  const drawer = document.getElementById('visiMisiDrawer');
  if (activeCandidateId === c.id && drawer.classList.contains('is-open')) {
    closeCandidateVisiMisi();
    return;
  }

  activeCandidateId = c.id;
  document.querySelectorAll('.ev-card-btn').forEach((btn) => {
    const isCurrent = btn.id === 'candidateCardBtn-' + c.id;
    btn.classList.toggle('ring-4', isCurrent);
    btn.classList.toggle('ring-white', isCurrent);
    btn.setAttribute('aria-expanded', isCurrent ? 'true' : 'false');
  });

  document.getElementById('drawerNomor').textContent = 'No. ' + c.nomor;
  document.getElementById('drawerNama').textContent = c.nama + ' (' + c.kelas + ')';
  document.getElementById('drawerVisi').textContent = c.visi || '-';
  document.getElementById('drawerMisi').textContent = c.misi || '-';

  restartAnim(document.getElementById('drawerVisiBox'));
  restartAnim(document.getElementById('drawerMisiBox'));

  drawer.classList.add('is-open');
  setTimeout(() => {
    drawer.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
  }, 120);
}

function closeCandidateVisiMisi() {
  activeCandidateId = null;
  document.getElementById('visiMisiDrawer').classList.remove('is-open');
  document.querySelectorAll('.ev-card-btn').forEach((btn) => {
    btn.classList.remove('ring-4', 'ring-white');
    btn.setAttribute('aria-expanded', 'false');
  });
}

function showModal(id) {
  const modal = document.getElementById(id);
  modal.classList.remove('hidden');
  modal.classList.add('flex');
  restartAnim(modal.querySelector('.ev-zoom-in'));
}

function hideModal(id) {
  const modal = document.getElementById(id);
  modal.classList.add('hidden');
  modal.classList.remove('flex');
}

function openVoteConfirm(c) {
  document.getElementById('confirmCandidateId').value = c.id;
  document.getElementById('confirmNumber').textContent = 'Kandidat Nomor Urut ' + c.nomor;
  document.getElementById('confirmName').textContent = c.nama;
  document.getElementById('confirmClass').textContent = c.kelas;
  document.getElementById('confirmPhoto').src = c.foto;
  showModal('voteConfirmModal');
}

function closeVoteConfirm() { hideModal('voteConfirmModal'); }

document.addEventListener('keydown', (e) => {
  if (e.key === 'Escape') { closeVoteConfirm(); closeCandidateVisiMisi(); }
});

// Efek tilt 3D mengikuti kursor pada kartu foto kandidat
const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
if (!reduceMotion) {
  document.querySelectorAll('.ev-tilt').forEach((card) => {
    card.addEventListener('mousemove', (e) => {
      const r = card.getBoundingClientRect();
      const x = (e.clientX - r.left) / r.width - 0.5;
      const y = (e.clientY - r.top) / r.height - 0.5;
      card.style.transform = `perspective(900px) rotateY(${x * 10}deg) rotateX(${y * -10}deg) scale(1.03)`;
    });
    card.addEventListener('mouseleave', () => { card.style.transform = ''; });
  });
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
