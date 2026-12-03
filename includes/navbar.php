<?php
declare(strict_types=1);

/**
 * Navbar atas minimalis untuk panel Admin maupun tampilan Pemilih (tanpa logo/judul di navbar).
 */
$isAdminLayout = $isAdminLayout ?? false;
$electionStatus = $electionStatus ?? 'ditutup';
$navbarTheme = $navbarTheme ?? 'light';
$isSkyTheme = ($navbarTheme === 'sky');
?>
<header class="sticky top-0 z-30 backdrop-blur-lg no-print <?= $isSkyTheme ? 'bg-[#001b7f]/25 text-white' : 'bg-white/75 border-b border-slate-200/50' ?> <?= $isAdminLayout ? 'lg:pl-64' : '' ?>">
  <div class="px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-4">
    <div class="flex items-center gap-3">
      <?php if ($isAdminLayout): ?>
        <button id="mobileSidebarToggle" type="button" class="lg:hidden inline-flex items-center justify-center p-2 rounded-xl text-[#00041c] hover:bg-[#eef7ff]" aria-label="Buka menu">
          <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
          </svg>
        </button>
      <?php else: ?>
        <a href="<?= e(base_url('index.php')) ?>" class="text-xs font-semibold transition <?= $isSkyTheme ? 'text-white/90 hover:text-white' : 'text-slate-600 hover:text-[#0045d5]' ?>">
          Beranda
        </a>
      <?php endif; ?>
    </div>

    <div class="flex items-center gap-3">
      <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold <?= $isSkyTheme ? 'bg-white/15 text-white border border-white/25' : ($electionStatus === 'dibuka' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-[#eef7ff] text-[#001b7f] border border-[#9dd5fa]') ?>">
        <span class="w-2 h-2 rounded-full <?= $electionStatus === 'dibuka' ? 'bg-emerald-400 animate-pulse' : 'bg-[#0045d5]' ?>"></span>
        Pemilihan <?= $electionStatus === 'dibuka' ? 'Dibuka' : 'Ditutup' ?>
      </span>

      <?php if ($isAdminLayout): ?>
        <div class="hidden sm:flex items-center gap-2 pl-3 border-l border-slate-200">
          <span class="text-xs text-slate-500">Admin:</span>
          <span class="text-sm font-semibold text-[#00041c]"><?= e($adminUsername ?? 'Admin') ?></span>
        </div>
        <a href="<?= e(base_url('logout.php?role=admin')) ?>" class="inline-flex items-center px-3.5 py-1.5 rounded-full text-xs font-semibold bg-slate-100 hover:bg-[#001b7f] text-[#00041c] hover:text-white transition">
          Keluar
        </a>
      <?php elseif (!empty($_SESSION['voter_id'])): ?>
        <a href="<?= e(base_url('logout.php?role=pemilih')) ?>" class="inline-flex items-center px-3.5 py-1.5 rounded-full text-xs font-semibold transition <?= $isSkyTheme ? 'bg-white text-[#001b7f] hover:bg-[#9dd5fa]' : 'bg-slate-100 hover:bg-[#001b7f] text-[#00041c] hover:text-white' ?>">
          Logout
        </a>
      <?php else: ?>
        <a href="<?= e(base_url('login_admin.php')) ?>" class="inline-flex items-center px-4 py-1.5 rounded-full text-xs font-semibold bg-[#0045d5] hover:bg-[#001b7f] text-white transition">
          Portal Admin
        </a>
      <?php endif; ?>
    </div>
  </div>
</header>
