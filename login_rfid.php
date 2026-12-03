<?php
declare(strict_types=1);

require_once __DIR__ . '/koneksi.php';
require_once __DIR__ . '/includes/auth.php';

if (!empty($_SESSION['voter_id'])) {
    redirect('pemilih/kandidat.php');
}

$electionStatus = get_election_status($pdo);
$error = '';
$rfidInput = '';
$countdownSeconds = 5;

// Ambil sesi verifikasi RFID yang masih aktif (maks 2 menit)
$pendingVoter = $_SESSION['pending_rfid_voter'] ?? null;
if (is_array($pendingVoter) && (($pendingVoter['expires_at'] ?? 0) < time())) {
    unset($_SESSION['pending_rfid_voter']);
    $pendingVoter = null;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf('login_rfid.php');
    $step = (string) ($_POST['step'] ?? 'scan');

    if ($step === 'cancel') {
        unset($_SESSION['pending_rfid_voter']);
        $pendingVoter = null;
        set_flash('warning', 'Verifikasi kartu dibatalkan. Silakan tempelkan kartu RFID milik Anda.');
        redirect('login_rfid.php');
    } elseif ($step === 'confirm') {
        if (!is_array($pendingVoter) || empty($pendingVoter['id'])) {
            unset($_SESSION['pending_rfid_voter']);
            $pendingVoter = null;
            $error = 'Sesi verifikasi kartu kedaluwarsa. Silakan tempelkan kembali kartu RFID Anda.';
        } else {
            $stmt = $pdo->prepare('SELECT id, nama, kelas, status_memilih FROM voters WHERE id = ? LIMIT 1');
            $stmt->execute([(int) $pendingVoter['id']]);
            $voter = $stmt->fetch();

            unset($_SESSION['pending_rfid_voter']);
            $pendingVoter = null;

            if (!$voter) {
                $error = 'Data pemilih tidak ditemukan.';
            } elseif ((int) $voter['status_memilih'] === 1) {
                $error = 'Anda sudah menggunakan hak pilih.';
            } elseif ($electionStatus !== 'dibuka') {
                $error = 'Pemilihan saat ini sedang ditutup oleh administrator.';
            } else {
                login_voter_session((int) $voter['id'], 'rfid');
                set_flash('success', 'Kartu RFID terverifikasi. Selamat memilih, ' . $voter['nama'] . '.');
                redirect('pemilih/kandidat.php');
            }
        }
    } else {
        // Tahap 1: Baca UID kartu dan tampilkan identitas (nama & kelas) untuk divalidasi user
        $rfidInput = normalize_rfid_uid((string) ($_POST['rfid_uid'] ?? ''));

        if ($rfidInput === null) {
            $error = 'UID kartu RFID wajib diisi atau ditempelkan ke reader.';
        } else {
            $stmt = $pdo->prepare('SELECT id, nama, kelas, status_memilih FROM voters WHERE rfid_uid = ? LIMIT 1');
            $stmt->execute([$rfidInput]);
            $voter = $stmt->fetch();

            if (!$voter) {
                $error = 'UID RFID tidak terdaftar. Hubungi administrator untuk registrasi kartu.';
            } elseif ((int) $voter['status_memilih'] === 1) {
                $error = 'Anda sudah menggunakan hak pilih.';
            } elseif ($electionStatus !== 'dibuka') {
                $error = 'Pemilihan saat ini sedang ditutup oleh administrator.';
            } else {
                $pendingVoter = [
                    'id'         => (int) $voter['id'],
                    'nama'       => (string) $voter['nama'],
                    'kelas'      => (string) $voter['kelas'],
                    'expires_at' => time() + 120,
                ];
                $_SESSION['pending_rfid_voter'] = $pendingVoter;
            }
        }
    }
}

$pageTitle = 'Login Pemilih (RFID)';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<main class="max-w-md mx-auto px-4 py-12">
  <?php require __DIR__ . '/includes/flash.php'; ?>

  <div class="bg-white border border-slate-200/80 rounded-3xl p-7 sm:p-8 shadow-sm">
    <div class="grid grid-cols-2 gap-2 p-1 bg-[#eef7ff] rounded-full mb-6 text-xs font-semibold">
      <a href="<?= e(base_url('login_pemilih.php')) ?>" class="text-center py-2 rounded-full text-[#001b7f] hover:bg-white/70">
        Login Token
      </a>
      <a href="<?= e(base_url('login_rfid.php')) ?>" class="text-center py-2 rounded-full bg-[#0045d5] text-white shadow-sm">
        Login RFID
      </a>
    </div>

    <?php if (is_array($pendingVoter)): ?>
      <!-- Tahap 2: Tampilan Validasi Identitas Pemilik Kartu RFID -->
      <div class="text-center">
        <span class="inline-flex items-center gap-1.5 px-3.5 py-1 rounded-full text-xs font-bold bg-[#eef7ff] text-[#0045d5] border border-[#9dd5fa]">
          <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
          Kartu RFID Terdaftar
        </span>

        <h1 class="mt-4 text-xl font-extrabold text-[#00041c]">Validasi Identitas Pemilih</h1>
        <p class="mt-1 text-xs text-slate-500">
          Pastikan nama dan kelas di bawah ini benar milik Anda sebelum masuk ke bilik suara.
        </p>

        <div class="mt-5 rounded-2xl bg-blue-band text-white p-6 shadow-lg shadow-blue-900/15">
          <div class="text-[11px] font-bold uppercase tracking-wider text-[#9dd5fa]">Pemilik Kartu</div>
          <div class="mt-1.5 text-2xl font-extrabold tracking-tight leading-snug">
            <?= e($pendingVoter['nama']) ?>
          </div>
          <div class="mt-2 inline-block px-3.5 py-1 rounded-full bg-white/15 border border-white/25 text-xs font-semibold text-white">
            Kelas: <?= e($pendingVoter['kelas']) ?>
          </div>
        </div>

        <!-- Countdown & Progress Bar -->
        <div class="mt-5 rounded-2xl bg-[#f8fbff] border border-[#dce8f8] p-4">
          <p class="text-xs font-semibold text-[#001b7f]">
            Masuk otomatis ke bilik suara dalam <span id="rfidCountdownText" class="text-sm font-extrabold text-[#0045d5]"><?= $countdownSeconds ?></span> detik...
          </p>
          <div class="mt-2.5 w-full bg-slate-200/70 rounded-full h-2 overflow-hidden">
            <div id="rfidCountdownBar" class="bg-[#0045d5] h-2 rounded-full transition-all duration-1000 ease-linear" style="width: 100%"></div>
          </div>
        </div>

        <div class="mt-5 flex flex-col sm:flex-row gap-2.5">
          <form method="POST" action="" id="rfidCancelForm" class="sm:flex-1">
            <?= csrf_field() ?>
            <input type="hidden" name="step" value="cancel">
            <button type="submit" id="rfidCancelBtn"
                    class="w-full py-2.5 px-4 rounded-full bg-slate-100 hover:bg-rose-50 text-[#00041c] hover:text-rose-700 text-xs font-bold transition">
              Bukan Saya / Scan Ulang
            </button>
          </form>

          <form method="POST" action="" id="rfidConfirmForm" class="sm:flex-1">
            <?= csrf_field() ?>
            <input type="hidden" name="step" value="confirm">
            <button type="submit" id="rfidConfirmBtn"
                    class="w-full py-2.5 px-4 rounded-full bg-[#0045d5] hover:bg-[#001b7f] text-white text-xs font-bold shadow-sm transition">
              Benar, Masuk Sekarang
            </button>
          </form>
        </div>
      </div>

      <script>
      document.addEventListener('DOMContentLoaded', () => {
        const totalSeconds = <?= $countdownSeconds ?>;
        let remaining = totalSeconds;
        let cancelled = false;
        const textEl = document.getElementById('rfidCountdownText');
        const barEl  = document.getElementById('rfidCountdownBar');
        const formEl = document.getElementById('rfidConfirmForm');
        const cancelForm = document.getElementById('rfidCancelForm');

        const cancelBtn  = document.getElementById('rfidCancelBtn');
        const confirmBtn = document.getElementById('rfidConfirmBtn');

        if (cancelForm) {
          cancelForm.addEventListener('submit', () => { cancelled = true; });
        }
        if (formEl) {
          formEl.addEventListener('submit', () => {
            cancelled = true;
            if (confirmBtn) confirmBtn.disabled = true;
            if (cancelBtn) cancelBtn.disabled = true;
          });
        }

        // Mulai animasi bar menyusut secara halus
        requestAnimationFrame(() => {
          if (barEl) barEl.style.width = (((remaining - 1) / totalSeconds) * 100) + '%';
        });

        const timer = setInterval(() => {
          if (cancelled) {
            clearInterval(timer);
            return;
          }
          remaining -= 1;
          if (remaining <= 0) {
            clearInterval(timer);
            if (textEl) textEl.textContent = '0';
            if (barEl) barEl.style.width = '0%';
            if (formEl) formEl.submit();
            return;
          }
          if (textEl) textEl.textContent = String(remaining);
          if (barEl) barEl.style.width = (((remaining - 1) / totalSeconds) * 100) + '%';
        }, 1000);
      });
      </script>
    <?php else: ?>
      <!-- Tahap 1: Tempelkan / Masukkan UID Kartu RFID -->
      <div class="text-center mb-6">
        <div class="mx-auto w-16 h-16 rounded-2xl bg-[#eef7ff] border border-[#9dd5fa] text-[#0045d5] flex items-center justify-center rfid-pulse mb-4">
          <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/>
          </svg>
        </div>
        <h1 class="text-2xl font-extrabold text-[#00041c]">Tempelkan Kartu RFID</h1>
        <p class="mt-1 text-sm text-slate-500">Reader USB Keyboard-Wedge akan mengisi UID otomatis. Anda juga dapat mengetik UID untuk simulasi.</p>
      </div>

      <?php if ($electionStatus !== 'dibuka'): ?>
        <div class="mb-5 rounded-xl border border-[#9dd5fa] bg-[#eef7ff] px-4 py-3 text-xs text-[#001b7f] font-medium">
          Status pemilihan saat ini <strong>Ditutup</strong>. Anda belum dapat memberikan suara.
        </div>
      <?php endif; ?>

      <?php if ($error !== ''): ?>
        <div class="mb-5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700 font-medium">
          <?= e($error) ?>
        </div>
      <?php endif; ?>

      <form method="POST" action="" class="space-y-4">
        <?= csrf_field() ?>
        <input type="hidden" name="step" value="scan">
        <div>
          <label for="rfid_uid" class="block text-sm font-semibold text-[#00041c] mb-1.5">UID Kartu RFID</label>
          <input type="text" id="rfid_uid" name="rfid_uid" value="<?= e($rfidInput ?? '') ?>" required autofocus autocomplete="off"
                 data-rfid-input="true" data-keep-focus="true"
                 class="w-full rounded-xl border border-slate-300 px-4 py-3 text-base font-mono uppercase tracking-widest focus:border-[#0045d5] focus:ring-2 focus:ring-[#9dd5fa] outline-none text-center"
                 placeholder="Tempel kartu / ketik UID (mis. A1B2C3D4)">
        </div>

        <button type="submit" class="w-full py-3 px-4 rounded-full bg-[#0045d5] hover:bg-[#001b7f] text-white font-semibold text-sm shadow-sm transition">
          Cek Kartu RFID
        </button>
      </form>
    <?php endif; ?>

    <div class="mt-6 pt-5 border-t border-slate-100 flex items-center justify-between text-xs">
      <a href="<?= e(base_url('index.php')) ?>" class="text-slate-500 hover:text-[#0045d5]">Beranda</a>
      <a href="<?= e(base_url('login_pemilih.php')) ?>" class="text-[#0045d5] font-semibold hover:underline">Login dengan Token</a>
    </div>
  </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
