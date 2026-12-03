<?php
declare(strict_types=1);

/**
 * Sidebar navigasi untuk halaman Administrator bergaya modern sesuai referensi.
 * Variabel opsional: string $activeMenu, string $adminUsername, string $electionStatus
 */
$activeMenu     = $activeMenu ?? 'dashboard';
$sidebarAdmin   = $adminUsername ?? ($_SESSION['admin_username'] ?? 'Admin');
$sidebarStatus  = $electionStatus ?? 'ditutup';

$menuItems = [
    [
        'key'   => 'dashboard',
        'label' => 'Dashboard',
        'href'  => 'admin/dashboard.php',
        'icon'  => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>',
    ],
    [
        'key'   => 'kandidat',
        'label' => 'Data Kandidat',
        'href'  => 'admin/kandidat.php',
        'icon'  => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>',
    ],
    [
        'key'   => 'pemilih',
        'label' => 'Data Pemilih',
        'href'  => 'admin/pemilih.php',
        'icon'  => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/>',
    ],
    [
        'key'   => 'buat_token',
        'label' => 'Generate Token',
        'href'  => 'admin/buat_token.php',
        'icon'  => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 5v2m0 4v2m0 4v2M5 5a2 2 0 00-2 2v3a2 2 0 110 4v3a2 2 0 002 2h14a2 2 0 002-2v-3a2 2 0 110-4V7a2 2 0 00-2-2H5z"/>',
    ],
    [
        'key'   => 'daftar_rfid',
        'label' => 'Registrasi RFID',
        'href'  => 'admin/daftar_rfid.php',
        'icon'  => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/>',
    ],
    [
        'key'   => 'pengaturan',
        'label' => 'Status Pemilihan',
        'href'  => 'admin/pengaturan.php',
        'icon'  => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>',
    ],
    [
        'key'   => 'hasil',
        'label' => 'Quick Count',
        'href'  => 'admin/hasil.php',
        'icon'  => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>',
    ],
];
?>
<div id="sidebarBackdrop" class="fixed inset-0 bg-[#00041c]/40 z-30 hidden lg:hidden no-print"></div>
<aside id="adminSidebar" class="fixed inset-y-0 left-0 z-40 w-64 bg-white border-r border-slate-200/80 transform -translate-x-full lg:translate-x-0 transition-transform duration-200 flex flex-col no-print">
  <!-- Profil Ringkas Admin -->
  <div class="p-5 border-b border-slate-100">
    <div class="flex items-center gap-3">
      <div class="w-11 h-11 rounded-2xl bg-[#eef7ff] border border-[#9dd5fa] p-1.5 flex items-center justify-center shrink-0">
        <img src="<?= e(base_url(defined('APP_FAVICON') ? APP_FAVICON : 'assets/img/favicon.png')) ?>" alt="GoVoting" class="w-full h-full object-contain">
      </div>
      <div class="min-w-0">
        <div class="text-sm font-extrabold text-[#00041c] truncate"><?= e($sidebarAdmin) ?></div>
        <div class="text-[11px] text-slate-500 truncate"><?= e(defined('SCHOOL_NAME') ? SCHOOL_NAME : 'SMK PGRI 2 PONOROGO') ?></div>
      </div>
    </div>
    <div class="mt-3 text-[11px] font-medium text-slate-400">
      <?= date('d M Y • H:i') ?> WIB
    </div>
  </div>

  <!-- Navigasi Utama -->
  <nav class="flex-1 p-3.5 space-y-1 overflow-y-auto">
    <?php foreach ($menuItems as $item): ?>
      <?php $isActive = $activeMenu === $item['key']; ?>
      <a href="<?= e(base_url($item['href'])) ?>"
         class="flex items-center justify-between px-3.5 py-2.5 rounded-xl text-sm transition <?= $isActive ? 'bg-[#eef7ff] text-[#0045d5] font-bold' : 'text-slate-600 font-medium hover:bg-slate-50 hover:text-[#00041c]' ?>">
        <span class="flex items-center gap-3">
          <svg class="w-4 h-4 shrink-0 <?= $isActive ? 'text-[#0045d5]' : 'text-slate-400' ?>" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <?= $item['icon'] ?>
          </svg>
          <span><?= e($item['label']) ?></span>
        </span>
        <?php if ($isActive): ?>
          <span class="w-1.5 h-1.5 rounded-full bg-[#0045d5]"></span>
        <?php endif; ?>
      </a>
    <?php endforeach; ?>
  </nav>

  <!-- Kartu Sorotan Status Pemilihan di Bawah Sidebar -->
  <div class="p-4 border-t border-slate-100 space-y-3">
    <a href="<?= e(base_url('admin/pengaturan.php')) ?>" class="block rounded-2xl bg-blue-band p-4 text-white shadow-sm hover:opacity-95 transition">
      <div class="flex items-center justify-between">
        <span class="text-[11px] font-bold uppercase tracking-wider text-[#9dd5fa]">Sesi Voting</span>
        <span class="w-2 h-2 rounded-full <?= $sidebarStatus === 'dibuka' ? 'bg-emerald-400 animate-pulse' : 'bg-white/70' ?>"></span>
      </div>
      <div class="mt-1 text-sm font-extrabold">
        <?= $sidebarStatus === 'dibuka' ? 'Pemilihan Dibuka' : 'Pemilihan Ditutup' ?>
      </div>
      <div class="mt-1 text-[11px] text-blue-100">Klik untuk atur status</div>
    </a>

    <a href="<?= e(base_url('index.php')) ?>" class="block text-center text-xs font-semibold text-[#0045d5] hover:text-[#001b7f] hover:underline py-1">
      Lihat Portal Pemilih
    </a>
  </div>
</aside>
