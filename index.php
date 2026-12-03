<?php
declare(strict_types=1);

require_once __DIR__ . '/koneksi.php';
require_once __DIR__ . '/includes/auth.php';

$electionStatus  = get_election_status($pdo);
$totalCandidates = (int) $pdo->query('SELECT COUNT(*) FROM candidates')->fetchColumn();
$totalVoters     = (int) $pdo->query('SELECT COUNT(*) FROM voters')->fetchColumn();
$totalVoted      = (int) $pdo->query('SELECT COUNT(*) FROM voters WHERE status_memilih = 1')->fetchColumn();
$partisipasi     = $totalVoters > 0 ? round(($totalVoted / $totalVoters) * 100, 1) : 0.0;

$pageTitle = SCHOOL_NAME . ' — ' . ELECTION_TITLE;
$bodyClass = 'bg-white text-[#00041c] min-h-screen antialiased';
require_once __DIR__ . '/includes/header.php';
?>

<!-- Wrapper Hero + Navbar Menyatu dengan Ambient Blue Glow -->
<div class="bg-hero-glow">
  <!-- Navbar Minimalis Transparan Saat Scroll -->
  <header id="mainNavbar" class="fixed top-0 inset-x-0 z-30 bg-transparent transition-all duration-300">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 h-16 sm:h-20 flex items-center <?= !empty($_SESSION['voter_id']) ? 'justify-between' : 'justify-center' ?> gap-4">
      <nav class="flex items-center gap-5 sm:gap-8 text-xs sm:text-sm font-medium text-slate-700 overflow-x-auto">
        <a href="#status" class="hover:text-[#0045d5] whitespace-nowrap transition">Status Pemilihan</a>
        <a href="#tentang" class="hover:text-[#0045d5] whitespace-nowrap transition">Tentang Aplikasi</a>
        <a href="#alur" class="hover:text-[#0045d5] whitespace-nowrap transition">Alur Memilih</a>
        <a href="#metode" class="hover:text-[#0045d5] whitespace-nowrap transition">Metode Login</a>
      </nav>

      <?php if (!empty($_SESSION['voter_id'])): ?>
        <div class="flex items-center gap-2.5 shrink-0">
          <a href="<?= e(base_url('pemilih/kandidat.php')) ?>" class="px-4 py-2 rounded-full bg-[#eef7ff] text-[#001b7f] text-xs sm:text-sm font-semibold transition hover:bg-[#d8ecff]">
            Bilik Suara
          </a>
        </div>
      <?php endif; ?>
    </div>
  </header>

  <!-- Hero Putih Simpel & Elegan dengan Logo GoVoting Sterida -->
  <section class="pt-28 pb-16 sm:pt-32 sm:pb-20">
    <div class="max-w-5xl mx-auto px-4 sm:px-6 text-center">
      <?php require __DIR__ . '/includes/flash.php'; ?>

      <!-- Logo Identitas Aplikasi GoVoting Sterida Diperbesar -->
      <div class="mb-7 flex justify-center">
        <img src="<?= e(base_url(APP_LOGO)) ?>" alt="Logo <?= e(APP_BRAND) ?> Sterida"
             class="h-24 sm:h-32 md:h-36 w-auto object-contain">
      </div>

      <!-- Keterangan Sekolah & Status Pemilihan (Tanpa Logo Sekolah) -->
      <div class="inline-flex items-center gap-2.5 px-4 py-1.5 rounded-full bg-white/90 border border-[#9dd5fa] text-xs font-semibold text-[#001b7f] shadow-sm mb-6">
        <span class="w-2 h-2 rounded-full <?= $electionStatus === 'dibuka' ? 'bg-emerald-500 animate-pulse' : 'bg-[#0045d5]' ?>"></span>
        <span><?= e(SCHOOL_NAME) ?> &bull; <?= e(ELECTION_PERIOD) ?></span>
        <span class="px-2.5 py-0.5 rounded-full text-[11px] <?= $electionStatus === 'dibuka' ? 'bg-emerald-50 text-emerald-700' : 'bg-[#eef7ff] text-[#0045d5]' ?>">
          <?= $electionStatus === 'dibuka' ? 'Dibuka' : 'Ditutup' ?>
        </span>
      </div>

      <h1 class="text-3xl sm:text-5xl font-extrabold tracking-tight leading-[1.15] text-[#00041c]">
        <?= e(ELECTION_TITLE) ?>
        <span class="block text-[#0045d5] mt-1"><?= e(SCHOOL_NAME) ?></span>
      </h1>

      <p class="mt-5 max-w-2xl mx-auto text-sm sm:text-base text-slate-600 leading-relaxed">
        <?= e(APP_NAME) ?> berbasis Web dan Kartu RFID untuk siswa <strong><?= e(SCHOOL_NAME) ?></strong>.
        Pemungutan suara lebih tertib, transparan, akurat, dan menjamin satu siswa hanya memberikan satu suara.
      </p>

      <div class="mt-8 flex flex-wrap items-center justify-center gap-3">
        <a href="<?= e(base_url('login_pemilih.php')) ?>"
           class="inline-flex items-center justify-center px-7 py-3 rounded-full bg-[#0045d5] hover:bg-[#001b7f] text-white text-sm font-semibold shadow-md shadow-blue-600/20 transition">
          Mulai Memilih (Token)
        </a>
        <a href="<?= e(base_url('login_rfid.php')) ?>"
           class="inline-flex items-center justify-center px-7 py-3 rounded-full bg-white/90 hover:bg-[#eef7ff] text-[#001b7f] border border-[#9dd5fa] text-sm font-semibold shadow-sm transition">
          Login Kartu RFID
        </a>
      </div>

      <?php if ($electionStatus !== 'dibuka'): ?>
        <p class="mt-5 inline-block px-4 py-1.5 rounded-full bg-white/90 border border-[#9dd5fa] text-xs font-medium text-[#001b7f]">
          Status saat ini: <strong>Pemilihan Ditutup</strong>. Pemilih dapat masuk setelah panitia membuka sesi voting.
        </p>
      <?php endif; ?>
    </div>
  </section>
</div>

<!-- Banner Keterangan Pemilihan Saat Ini -->
<section id="status" class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 pb-14">
  <div class="bg-blue-band rounded-3xl p-6 sm:p-8 lg:p-10 text-white shadow-xl shadow-blue-900/15">
    <!-- Baris Atas: Logo Sekolah Besar + Keterangan Pemilihan -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-6 pb-7 border-b border-white/15">
      <div class="flex flex-col sm:flex-row sm:items-center gap-5">
        <div class="w-24 h-24 sm:w-28 sm:h-28 rounded-2xl bg-white p-2.5 shadow-lg flex items-center justify-center shrink-0">
          <img src="<?= e(base_url(SCHOOL_LOGO)) ?>" alt="Logo <?= e(SCHOOL_NAME) ?>" class="w-full h-full object-contain">
        </div>
        <div>
          <span class="inline-block text-xs font-bold uppercase tracking-wider text-[#9dd5fa]">Keterangan Pemilihan</span>
          <h2 class="mt-1 text-xl sm:text-2xl font-extrabold tracking-tight leading-snug"><?= e(SCHOOL_NAME) ?></h2>
          <p class="mt-1.5 max-w-xl text-xs sm:text-sm text-blue-100 leading-relaxed">
            Statistik langsung dari database pemilihan. Satu identitas siswa berlaku untuk metode login Token maupun kartu RFID.
          </p>
        </div>
      </div>

      <div class="shrink-0">
        <span class="inline-flex items-center gap-2 px-4 py-2 rounded-full text-xs font-bold bg-white text-[#001b7f] shadow-sm">
          <span class="w-2.5 h-2.5 rounded-full <?= $electionStatus === 'dibuka' ? 'bg-emerald-500 animate-pulse' : 'bg-[#0045d5]' ?>"></span>
          <?= $electionStatus === 'dibuka' ? 'Pemilihan Sedang Dibuka' : 'Pemilihan Ditutup' ?>
        </span>
      </div>
    </div>

    <!-- Baris Bawah: 4 Kartu Statistik Simetris -->
    <div class="mt-7 grid grid-cols-2 lg:grid-cols-4 gap-4">
      <div class="rounded-2xl bg-[#00041c]/30 backdrop-blur border border-white/15 p-4 sm:p-5">
        <div class="text-xs text-[#9dd5fa] font-semibold">Status Sesi</div>
        <div class="mt-1.5 text-xl sm:text-2xl font-extrabold">
          <?= $electionStatus === 'dibuka' ? 'Dibuka' : 'Ditutup' ?>
        </div>
        <div class="mt-1 text-[11px] text-blue-100">Kontrol panitia</div>
      </div>

      <div class="rounded-2xl bg-[#00041c]/30 backdrop-blur border border-white/15 p-4 sm:p-5">
        <div class="text-xs text-[#9dd5fa] font-semibold">Kandidat Ketua</div>
        <div class="mt-1.5 text-2xl sm:text-3xl font-extrabold"><?= $totalCandidates ?></div>
        <div class="mt-1 text-[11px] text-blue-100">Calon terdaftar</div>
      </div>

      <div class="rounded-2xl bg-[#00041c]/30 backdrop-blur border border-white/15 p-4 sm:p-5">
        <div class="text-xs text-[#9dd5fa] font-semibold">Pemilih Terdaftar</div>
        <div class="mt-1.5 text-2xl sm:text-3xl font-extrabold"><?= $totalVoters ?></div>
        <div class="mt-1 text-[11px] text-blue-100">Siswa (Token &amp; RFID)</div>
      </div>

      <div class="rounded-2xl bg-[#00041c]/30 backdrop-blur border border-white/15 p-4 sm:p-5">
        <div class="text-xs text-[#9dd5fa] font-semibold">Partisipasi Suara</div>
        <div class="mt-1.5 text-2xl sm:text-3xl font-extrabold"><?= number_format($partisipasi, 0) ?>%</div>
        <div class="mt-2 w-full bg-white/20 rounded-full h-1.5 overflow-hidden">
          <div class="bg-[#9dd5fa] h-1.5 rounded-full" style="width: <?= min(100, $partisipasi) ?>%"></div>
        </div>
        <div class="mt-1.5 text-[11px] text-blue-100"><?= $totalVoted ?> suara masuk</div>
      </div>
    </div>
  </div>
</section>

<!-- Tentang Aplikasi -->
<section id="tentang" class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-12 sm:py-16">
  <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 items-start">
    <div class="lg:col-span-5">
      <span class="text-xs font-bold uppercase tracking-wider text-[#0045d5]">Tentang Aplikasi</span>
      <h2 class="mt-2 text-3xl font-extrabold text-[#00041c] tracking-tight leading-tight">
        Pemilihan Digital yang Simpel &amp; Terpercaya
      </h2>
      <p class="mt-3 text-sm sm:text-base text-slate-600 leading-relaxed">
        Aplikasi E-Voting <strong><?= e(SCHOOL_NAME) ?></strong> menggantikan penghitungan manual dengan alur digital
        yang rapi mulai dari manajemen kandidat, verifikasi pemilih, hingga Quick Count resmi.
      </p>
      <a href="#metode" class="mt-6 inline-flex items-center gap-2 text-sm font-semibold text-[#0045d5] hover:text-[#001b7f]">
        Pilih metode masuk pemilih
      </a>
    </div>

    <div class="lg:col-span-7 divide-y divide-slate-200 border-t border-b border-slate-200">
      <div class="py-5 flex items-start gap-4">
        <span class="w-11 h-11 rounded-2xl bg-[#eef7ff] border border-[#9dd5fa] text-[#0045d5] font-extrabold text-sm flex items-center justify-center shrink-0">
          ID
        </span>
        <div>
          <h3 class="font-bold text-[#00041c]">Integrasi Token Unik &amp; Kartu RFID</h3>
          <p class="mt-1 text-sm text-slate-600">
            Siswa dapat login memakai kode token atau menempelkan kartu RFID ke reader USB. Keduanya terhubung ke akun pemilih yang sama.
          </p>
        </div>
      </div>

      <div class="py-5 flex items-start gap-4">
        <span class="w-11 h-11 rounded-2xl bg-[#eef7ff] border border-[#9dd5fa] text-[#0045d5] font-extrabold text-sm flex items-center justify-center shrink-0">
          1x
        </span>
        <div>
          <h3 class="font-bold text-[#00041c]">Pencegahan Double Voting Berlapis</h3>
          <p class="mt-1 text-sm text-slate-600">
            Menggunakan database transaction dan constraint UNIQUE pada tabel suara agar siswa tidak dapat memberikan suara kedua.
          </p>
        </div>
      </div>

      <div class="py-5 flex items-start gap-4">
        <span class="w-11 h-11 rounded-2xl bg-[#eef7ff] border border-[#9dd5fa] text-[#0045d5] font-extrabold text-sm flex items-center justify-center shrink-0">
          QC
        </span>
        <div>
          <h3 class="font-bold text-[#00041c]">Dashboard Partisipasi &amp; Quick Count</h3>
          <p class="mt-1 text-sm text-slate-600">
            Panitia memantau persentase suara masuk secara real-time, sementara hasil akhir hanya terbuka setelah pemilihan ditutup.
          </p>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- Alur 3 Langkah -->
<section id="alur" class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-10 sm:py-14">
  <div class="text-center max-w-xl mx-auto mb-9">
    <span class="text-xs font-bold uppercase tracking-wider text-[#0045d5]">Alur Pemilihan</span>
    <h2 class="mt-2 text-2xl sm:text-3xl font-extrabold text-[#00041c]">Tiga Langkah Memberikan Suara</h2>
  </div>

  <div class="rounded-3xl overflow-hidden shadow-lg shadow-blue-900/15 border border-[#0045d5]/20">
    <div class="bg-[#248df7] text-white px-6 sm:px-8 py-5 flex flex-col sm:flex-row sm:items-center gap-2 sm:gap-6">
      <span class="text-xs font-extrabold tracking-widest text-white/90 w-10">01</span>
      <div class="font-bold text-base text-white">Autentikasi Token atau Kartu RFID</div>
      <div class="text-xs sm:text-sm sm:ml-auto text-white/95">Identitas &amp; hak pilih diperiksa otomatis</div>
    </div>

    <div class="bg-[#0045d5] text-white px-6 sm:px-8 py-5 flex flex-col sm:flex-row sm:items-center gap-2 sm:gap-6">
      <span class="text-xs font-extrabold tracking-widest text-white/90 w-10">02</span>
      <div class="font-bold text-base text-white">Pilih Kandidat di Bilik Suara Digital</div>
      <div class="text-xs sm:text-sm sm:ml-auto text-white/95">Baca visi-misi lalu konfirmasi pilihan</div>
    </div>

    <div class="bg-[#001b7f] text-white px-6 sm:px-8 py-7 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
      <div class="flex flex-col sm:flex-row sm:items-center gap-2 sm:gap-6">
        <span class="text-xs font-extrabold tracking-widest text-white/90 w-10">03</span>
        <div>
          <div class="font-bold text-lg text-white">Suara Tersimpan &amp; Hak Pilih Terkunci</div>
          <p class="mt-1 text-xs sm:text-sm text-white/90 max-w-xl">
            Satu suara dicatat ke database, status siswa berubah menjadi Sudah Memilih, dan akun tidak dapat digunakan ulang.
          </p>
        </div>
      </div>
      <span class="shrink-0 px-4 py-2 rounded-full bg-white/15 border border-white/30 text-white text-xs font-bold w-fit">
        1 Siswa = 1 Suara
      </span>
    </div>
  </div>
</section>

<!-- Pilihan Masuk Pemilih -->
<section id="metode" class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
  <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
    <a href="<?= e(base_url('login_pemilih.php')) ?>" class="group block rounded-3xl border border-slate-200 hover:border-[#0045d5] hover:shadow-md bg-white p-7 transition">
      <div class="flex items-center justify-between">
        <span class="w-12 h-12 rounded-2xl bg-[#0045d5] text-white flex items-center justify-center font-bold text-lg">#</span>
        <span class="text-xs font-semibold text-[#0045d5] transition">Masuk Sekarang</span>
      </div>
      <h3 class="mt-5 text-xl font-bold text-[#00041c]">Login Menggunakan Token</h3>
      <p class="mt-1.5 text-sm text-slate-600">Masukkan kode token unik siswa yang dibagikan oleh panitia pemilihan.</p>
    </a>

    <a href="<?= e(base_url('login_rfid.php')) ?>" class="group block rounded-3xl border border-slate-200 hover:border-[#0045d5] hover:shadow-md bg-white p-7 transition">
      <div class="flex items-center justify-between">
        <span class="w-12 h-12 rounded-2xl bg-[#001b7f] text-white flex items-center justify-center font-bold text-sm">RFID</span>
        <span class="text-xs font-semibold text-[#0045d5] transition">Scan Kartu</span>
      </div>
      <h3 class="mt-5 text-xl font-bold text-[#00041c]">Login Menggunakan Kartu RFID</h3>
      <p class="mt-1.5 text-sm text-slate-600">Tempelkan kartu RFID ke reader USB atau input UID kartu untuk pengujian.</p>
    </a>
  </div>
</section>

<!-- Footer Biru Royal Elegan -->
<footer class="bg-blue-band text-white mt-8">
  <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
    <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-6">
      <div class="flex items-center gap-4">
        <div class="flex items-center gap-2.5 shrink-0">
          <img src="<?= e(base_url(APP_FAVICON)) ?>" alt="Logo <?= e(APP_BRAND) ?>" class="w-14 h-14 rounded-2xl bg-white/15 p-1 object-contain border border-white/25 shadow-sm">
          <img src="<?= e(base_url(SCHOOL_LOGO)) ?>" alt="Logo <?= e(SCHOOL_NAME) ?>" class="w-14 h-14 rounded-2xl bg-white p-1.5 object-contain shadow-sm">
        </div>
        <div>
          <div class="text-lg font-extrabold tracking-tight"><?= e(SCHOOL_NAME) ?> &bull; Govoting sterida <span class="text-xs font-bold px-2.5 py-0.5 rounded-full bg-white/15 border border-white/25 text-[#9dd5fa] align-middle ml-1">Versi 1.0</span></div>
          <p class="mt-1 text-xs text-blue-100"><?= e(APP_NAME) ?> &mdash; <?= e(ELECTION_PERIOD) ?></p>
        </div>
      </div>

      <div class="flex flex-wrap items-center gap-3">
        <a href="<?= e(base_url('login_pemilih.php')) ?>" class="px-5 py-2.5 rounded-full bg-white text-[#001b7f] text-xs font-bold hover:bg-[#9dd5fa] transition">
          Masuk Pemilih
        </a>
        <a href="<?= e(base_url('login_admin.php')) ?>" class="px-5 py-2.5 rounded-full bg-[#00041c]/40 border border-white/25 text-white text-xs font-bold hover:bg-[#00041c]/70 transition">
          Portal Admin
        </a>
      </div>
    </div>

    <div class="mt-7 pt-5 border-t border-white/15 flex flex-col sm:flex-row items-center justify-between gap-2 text-xs text-blue-100">
      <span class="font-semibold tracking-wide text-white">ASAS XII RPL 1 SAKTI BINTANG PAMUNGKAS (29)</span>
      <span>Govoting sterida Versi 1.0</span>
    </div>
  </div>
</footer>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
