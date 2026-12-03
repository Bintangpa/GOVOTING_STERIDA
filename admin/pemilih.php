<?php
declare(strict_types=1);

require_once __DIR__ . '/../koneksi.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/pagination.php';

$admin = require_admin();
$electionStatus = get_election_status($pdo);

$buildReturnPath = static function (string $base, string $rawQuery): string {
    parse_str($rawQuery, $parsed);
    unset($parsed['edit']);
    $filtered = array_filter($parsed, static fn($v) => $v !== '' && $v !== null);
    return empty($filtered) ? $base : $base . '?' . http_build_query($filtered);
};

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf('admin/pemilih.php');
    $action      = (string) ($_POST['action'] ?? '');
    $returnQuery = (string) ($_POST['return_query'] ?? '');
    $redirectTo  = $buildReturnPath('admin/pemilih.php', $returnQuery);

    if ($action === 'save') {
        $id      = (int) ($_POST['id'] ?? 0);
        $nama    = trim((string) ($_POST['nama'] ?? ''));
        $kelas   = trim((string) ($_POST['kelas'] ?? ''));
        $token   = normalize_token((string) ($_POST['token'] ?? ''));
        $rfidUid = normalize_rfid_uid((string) ($_POST['rfid_uid'] ?? ''));

        if ($nama === '' || $kelas === '') {
            set_flash('error', 'Nama dan kelas siswa wajib diisi.');
            redirect($id > 0 ? 'admin/pemilih.php?edit=' . $id : $redirectTo);
        }

        if ($token === '') {
            $token = generate_unique_voter_token($pdo);
        }

        $dupToken = $pdo->prepare('SELECT id FROM voters WHERE token = ? AND id != ? LIMIT 1');
        $dupToken->execute([$token, $id]);
        if ($dupToken->fetch()) {
            set_flash('error', 'Token "' . $token . '" sudah digunakan oleh pemilih lain.');
            redirect($id > 0 ? 'admin/pemilih.php?edit=' . $id : $redirectTo);
        }

        if ($rfidUid !== null) {
            $dupRfid = $pdo->prepare('SELECT id FROM voters WHERE rfid_uid = ? AND id != ? LIMIT 1');
            $dupRfid->execute([$rfidUid, $id]);
            if ($dupRfid->fetch()) {
                set_flash('error', 'UID RFID "' . $rfidUid . '" sudah terdaftar pada siswa lain.');
                redirect($id > 0 ? 'admin/pemilih.php?edit=' . $id : $redirectTo);
            }
        }

        if ($id > 0) {
            $stmt = $pdo->prepare('UPDATE voters SET nama = ?, kelas = ?, token = ?, rfid_uid = ? WHERE id = ?');
            $stmt->execute([$nama, $kelas, $token, $rfidUid, $id]);
            set_flash('success', 'Data pemilih "' . $nama . '" berhasil diperbarui.');
        } else {
            $stmt = $pdo->prepare('INSERT INTO voters (nama, kelas, token, rfid_uid, status_memilih) VALUES (?, ?, ?, ?, 0)');
            $stmt->execute([$nama, $kelas, $token, $rfidUid]);
            set_flash('success', 'Pemilih "' . $nama . '" berhasil ditambahkan dengan token ' . $token . '.');
        }
        redirect($redirectTo);
    }

    if ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0) {
            $check = $pdo->prepare('SELECT status_memilih FROM voters WHERE id = ? LIMIT 1');
            $check->execute([$id]);
            $row = $check->fetch();
            if ($row && (int) $row['status_memilih'] === 1) {
                set_flash('error', 'Pemilih yang sudah memberikan suara tidak dapat dihapus.');
                redirect($redirectTo);
            }

            $del = $pdo->prepare('DELETE FROM voters WHERE id = ? AND status_memilih = 0');
            $del->execute([$id]);
            set_flash('success', 'Data pemilih berhasil dihapus.');
        }
        redirect($redirectTo);
    }
}

$editVoter = null;
if (isset($_GET['edit'])) {
    $editId = (int) $_GET['edit'];
    $stmt = $pdo->prepare('SELECT id, nama, kelas, token, rfid_uid, status_memilih FROM voters WHERE id = ? LIMIT 1');
    $stmt->execute([$editId]);
    $editVoter = $stmt->fetch() ?: null;
}

$classList    = fetch_voter_classes($pdo);
$search       = trim((string) ($_GET['q'] ?? ''));
$filterKelas  = trim((string) ($_GET['kelas'] ?? ''));
$statusFilter = (string) ($_GET['status'] ?? 'all');
$currentPage  = max(1, (int) ($_GET['page'] ?? 1));

$voterResult = fetch_filtered_voters_page($pdo, $search, $filterKelas, $statusFilter, 10, $currentPage, 'kelas ASC, nama ASC', true);
$voters      = $voterResult['rows'];
$pagination  = $voterResult['pagination'];

$currentQueryString = http_build_query(array_filter([
    'q'      => $search,
    'kelas'  => $filterKelas,
    'status' => $statusFilter !== 'all' ? $statusFilter : '',
    'page'   => $pagination['page'] > 1 ? $pagination['page'] : '',
], static fn($v) => $v !== '' && $v !== null));

$suggestedToken = generate_unique_voter_token($pdo);

$isAdminLayout = true;
$adminUsername = $admin['username'];
$activeMenu    = 'pemilih';
$pageTitle     = 'Manajemen Pemilih';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="min-h-[calc(100vh-4rem)] lg:pl-64">
  <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>

  <main class="flex-1 p-4 sm:p-6 lg:p-8 max-w-7xl mx-auto w-full">
    <?php require __DIR__ . '/../includes/flash.php'; ?>

    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-6">
      <div>
        <h1 class="text-2xl font-extrabold text-[#00041c]">Manajemen Pemilih</h1>
        <p class="text-sm text-slate-500">Kelola data siswa, token unik, UID RFID, dan pantau status hak pilih.</p>
      </div>
      <div class="flex flex-wrap gap-2">
        <button type="button" onclick="openAddVoterModal()" class="px-4 py-2 rounded-full text-xs font-semibold bg-[#0045d5] hover:bg-[#001b7f] text-white shadow-sm transition">
          + Tambah Pemilih
        </button>
        <a href="<?= e(base_url('admin/buat_token.php')) ?>" class="px-4 py-2 rounded-full text-xs font-semibold bg-white border border-slate-200 hover:border-[#0045d5] text-[#00041c]">
          Generate Token Massal
        </a>
        <a href="<?= e(base_url('admin/daftar_rfid.php')) ?>" class="px-4 py-2 rounded-full text-xs font-semibold bg-white border border-slate-200 hover:border-[#0045d5] text-[#00041c]">
          Registrasi RFID
        </a>
      </div>
    </div>

    <!-- Tabel Pemilih Lebar Penuh -->
    <section class="bg-white border border-slate-200/80 rounded-2xl p-6 shadow-sm">
      <form method="GET" action="" class="grid grid-cols-1 sm:grid-cols-12 gap-2.5 mb-5">
        <div class="sm:col-span-5">
          <input type="text" name="q" value="<?= e($search) ?>" placeholder="Cari nama, kelas, token, atau UID..."
                 class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-[#0045d5] outline-none">
        </div>
        <div class="sm:col-span-3">
          <select name="kelas" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white focus:border-[#0045d5] outline-none">
            <option value="">Semua Kelas</option>
            <?php foreach ($classList as $cls): ?>
              <option value="<?= e($cls) ?>" <?= $filterKelas === $cls ? 'selected' : '' ?>><?= e($cls) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="sm:col-span-2">
          <select name="status" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white focus:border-[#0045d5] outline-none">
            <option value="all" <?= $statusFilter === 'all' ? 'selected' : '' ?>>Semua Status</option>
            <option value="0" <?= $statusFilter === '0' ? 'selected' : '' ?>>Belum Memilih</option>
            <option value="1" <?= $statusFilter === '1' ? 'selected' : '' ?>>Sudah Memilih</option>
          </select>
        </div>
        <div class="sm:col-span-2 flex gap-1.5">
          <button type="submit" class="flex-1 px-4 py-2 rounded-full bg-[#001b7f] hover:bg-[#00041c] text-white text-xs font-semibold">
            Cari
          </button>
        </div>
      </form>

      <div class="overflow-x-auto">
        <table class="w-full text-sm text-left">
          <thead>
            <tr class="border-b border-slate-200 text-xs uppercase text-slate-500">
              <th class="py-2.5 pr-3">No</th>
              <th class="py-2.5 px-3">Nama &amp; Kelas</th>
              <th class="py-2.5 px-3">Token</th>
              <th class="py-2.5 px-3">UID RFID</th>
              <th class="py-2.5 px-3">Status</th>
              <th class="py-2.5 pl-3 text-right">Aksi</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100">
            <?php if (empty($voters)): ?>
              <tr>
                <td colspan="6" class="py-10 text-center text-slate-400">Tidak ada data pemilih yang cocok.</td>
              </tr>
            <?php else: ?>
              <?php foreach ($voters as $idx => $v): ?>
                <?php
                  $voterPayload = json_encode([
                      'id'             => (int) $v['id'],
                      'nama'           => (string) $v['nama'],
                      'kelas'          => (string) $v['kelas'],
                      'token'          => (string) $v['token'],
                      'rfid_uid'       => (string) ($v['rfid_uid'] ?? ''),
                      'status_memilih' => (int) $v['status_memilih'],
                  ], JSON_UNESCAPED_UNICODE);
                ?>
                <tr class="hover:bg-[#f8fbff]">
                  <td class="py-3 pr-3 text-slate-500"><?= $pagination['offset'] + $idx + 1 ?></td>
                  <td class="py-3 px-3">
                    <div class="font-semibold text-[#00041c]"><?= e($v['nama']) ?></div>
                    <div class="text-xs text-slate-500"><?= e($v['kelas']) ?></div>
                  </td>
                  <td class="py-3 px-3 font-mono text-xs font-semibold text-[#0045d5]"><?= e($v['token']) ?></td>
                  <td class="py-3 px-3 font-mono text-xs text-slate-600">
                    <?= $v['rfid_uid'] ? e($v['rfid_uid']) : '<span class="text-slate-300">-</span>' ?>
                  </td>
                  <td class="py-3 px-3">
                    <?php if ((int) $v['status_memilih'] === 1): ?>
                      <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-semibold bg-[#eef7ff] text-[#0045d5] border border-[#9dd5fa]">Sudah Memilih</span>
                    <?php else: ?>
                      <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-semibold bg-slate-100 text-slate-600">Belum Memilih</span>
                    <?php endif; ?>
                  </td>
                  <td class="py-3 pl-3 text-right">
                    <div class="inline-flex items-center gap-1.5">
                      <button type="button"
                              data-voter="<?= e($voterPayload) ?>"
                              onclick="openEditVoterModal(JSON.parse(this.dataset.voter))"
                              class="px-3 py-1 rounded-full text-xs font-semibold bg-[#eef7ff] hover:bg-[#d8ecff] text-[#0045d5] transition">
                        Edit
                      </button>
                      <?php if ((int) $v['status_memilih'] === 0): ?>
                        <form method="POST" action="" onsubmit="return confirm('Hapus pemilih <?= e($v['nama']) ?>?')">
                          <?= csrf_field() ?>
                          <input type="hidden" name="action" value="delete">
                          <input type="hidden" name="id" value="<?= (int) $v['id'] ?>">
                          <input type="hidden" name="return_query" value="<?= e($currentQueryString) ?>">
                          <button type="submit" class="px-2.5 py-1 rounded-full text-xs font-semibold bg-rose-50 hover:bg-rose-100 text-rose-700 transition">
                            Hapus
                          </button>
                        </form>
                      <?php endif; ?>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>

      <?php render_pagination($pagination, [
          'q'      => $search,
          'kelas'  => $filterKelas,
          'status' => $statusFilter !== 'all' ? $statusFilter : '',
      ]); ?>
    </section>
  </main>
</div>

<!-- Pop-Up Modal Tambah / Edit Data Pemilih -->
<div id="editVoterModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-[#00041c]/55 backdrop-blur-sm p-4" onclick="if (event.target === this) closeVoterModal()">
  <div class="bg-white rounded-3xl max-w-lg w-full p-6 sm:p-7 shadow-2xl border border-slate-200 relative">
    <div class="flex items-start justify-between gap-4 pb-4 border-b border-slate-100">
      <div>
        <span id="voterModalBadge" class="inline-block px-3 py-1 rounded-full text-[11px] font-bold bg-[#eef7ff] text-[#0045d5] border border-[#9dd5fa]">
          Tambah Data Pemilih
        </span>
        <h3 id="editVoterHeading" class="mt-2 text-xl font-extrabold text-[#00041c]">Tambah Pemilih Baru</h3>
        <p id="voterModalSub" class="mt-1 text-xs text-slate-500">
          Isi identitas siswa, kode token unik, dan UID kartu RFID (opsional).
        </p>
      </div>
      <button type="button" onclick="closeVoterModal()" class="w-8 h-8 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-600 flex items-center justify-center text-lg leading-none" aria-label="Tutup">
        &times;
      </button>
    </div>

    <div id="editVoterStatusBox" class="mt-4 hidden rounded-2xl bg-[#f8fbff] border border-[#dce8f8] px-4 py-2.5 items-center justify-between text-xs">
      <span class="font-semibold text-slate-600">Status Hak Pilih Saat Ini:</span>
      <span id="editVoterStatusBadge" class="px-2.5 py-0.5 rounded-full font-bold"></span>
    </div>

    <form method="POST" action="" class="mt-5 space-y-4">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="save">
      <input type="hidden" name="id" id="editVoterId" value="0">
      <input type="hidden" name="return_query" value="<?= e($currentQueryString) ?>">

      <div>
        <label for="editVoterNama" class="block text-xs font-semibold text-[#00041c] mb-1">Nama Lengkap Siswa</label>
        <input type="text" id="editVoterNama" name="nama" required maxlength="100"
               placeholder="Contoh: Ahmad"
               class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-[#0045d5] focus:ring-2 focus:ring-[#9dd5fa] outline-none">
      </div>

      <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
        <div>
          <label for="editVoterKelas" class="block text-xs font-semibold text-[#00041c] mb-1">Kelas</label>
          <input type="text" id="editVoterKelas" name="kelas" required maxlength="30"
                 placeholder="Contoh: XII RPL 1"
                 class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-[#0045d5] focus:ring-2 focus:ring-[#9dd5fa] outline-none">
        </div>
        <div>
          <label for="editVoterToken" class="block text-xs font-semibold text-[#00041c] mb-1">Token Unik</label>
          <input type="text" id="editVoterToken" name="token" maxlength="50"
                 class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm font-mono uppercase focus:border-[#0045d5] focus:ring-2 focus:ring-[#9dd5fa] outline-none">
          <p class="mt-1 text-[11px] text-slate-400">Kosongkan untuk acak otomatis.</p>
        </div>
      </div>

      <div>
        <label for="editVoterRfid" class="block text-xs font-semibold text-[#00041c] mb-1">UID RFID (Opsional)</label>
        <input type="text" id="editVoterRfid" name="rfid_uid" maxlength="100" data-rfid-input="true"
               placeholder="Kosongkan jika hanya pakai token"
               class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm font-mono uppercase focus:border-[#0045d5] focus:ring-2 focus:ring-[#9dd5fa] outline-none">
      </div>

      <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2.5">
        <button type="button" onclick="closeVoterModal()" class="px-5 py-2.5 rounded-full bg-slate-100 hover:bg-slate-200 text-[#00041c] text-sm font-semibold transition">
          Batal
        </button>
        <button type="submit" id="voterModalSubmitBtn" class="px-6 py-2.5 rounded-full bg-[#0045d5] hover:bg-[#001b7f] text-white text-sm font-semibold shadow-sm transition">
          Tambah Pemilih
        </button>
      </div>
    </form>
  </div>
</div>

<script>
const SUGGESTED_TOKEN = <?= json_encode($suggestedToken) ?>;

function openAddVoterModal() {
  document.getElementById('voterModalBadge').textContent = 'Tambah Data Pemilih';
  document.getElementById('editVoterHeading').textContent = 'Tambah Pemilih Baru';
  document.getElementById('voterModalSub').textContent = 'Isi nama lengkap, kelas, kode token unik, dan UID RFID (opsional) untuk mendaftarkan siswa baru.';
  document.getElementById('voterModalSubmitBtn').textContent = 'Tambah Pemilih';

  const statusBox = document.getElementById('editVoterStatusBox');
  statusBox.classList.add('hidden');
  statusBox.classList.remove('flex');

  document.getElementById('editVoterId').value = 0;
  document.getElementById('editVoterNama').value = '';
  document.getElementById('editVoterKelas').value = '';
  document.getElementById('editVoterToken').value = SUGGESTED_TOKEN;
  document.getElementById('editVoterRfid').value = '';

  const modal = document.getElementById('editVoterModal');
  modal.classList.remove('hidden');
  modal.classList.add('flex');
  document.getElementById('editVoterNama').focus();
}

function openEditVoterModal(voter) {
  document.getElementById('voterModalBadge').textContent = 'Edit Keterangan Pemilih';
  document.getElementById('editVoterHeading').textContent = voter.nama || 'Perbarui Data Siswa';
  document.getElementById('voterModalSub').textContent = 'Ubah nama, kelas, kode token unik, atau UID kartu RFID. Kosongkan UID RFID apabila siswa hanya menggunakan token.';
  document.getElementById('voterModalSubmitBtn').textContent = 'Simpan Perubahan';

  const statusBox = document.getElementById('editVoterStatusBox');
  statusBox.classList.remove('hidden');
  statusBox.classList.add('flex');

  document.getElementById('editVoterId').value = voter.id || 0;
  document.getElementById('editVoterNama').value = voter.nama || '';
  document.getElementById('editVoterKelas').value = voter.kelas || '';
  document.getElementById('editVoterToken').value = voter.token || '';
  document.getElementById('editVoterRfid').value = voter.rfid_uid || '';

  const badge = document.getElementById('editVoterStatusBadge');
  if (Number(voter.status_memilih) === 1) {
    badge.textContent = 'Sudah Memilih';
    badge.className = 'px-2.5 py-0.5 rounded-full font-bold bg-[#eef7ff] text-[#0045d5] border border-[#9dd5fa]';
  } else {
    badge.textContent = 'Belum Memilih';
    badge.className = 'px-2.5 py-0.5 rounded-full font-bold bg-slate-100 text-slate-600';
  }

  const modal = document.getElementById('editVoterModal');
  modal.classList.remove('hidden');
  modal.classList.add('flex');
  document.getElementById('editVoterNama').focus();
}

function closeVoterModal() {
  const modal = document.getElementById('editVoterModal');
  modal.classList.add('hidden');
  modal.classList.remove('flex');
}

document.addEventListener('keydown', (e) => {
  if (e.key === 'Escape') {
    closeVoterModal();
  }
});

<?php if ($editVoter): ?>
document.addEventListener('DOMContentLoaded', () => {
  openEditVoterModal(<?= json_encode([
      'id'             => (int) $editVoter['id'],
      'nama'           => (string) $editVoter['nama'],
      'kelas'          => (string) $editVoter['kelas'],
      'token'          => (string) $editVoter['token'],
      'rfid_uid'       => (string) ($editVoter['rfid_uid'] ?? ''),
      'status_memilih' => (int) $editVoter['status_memilih'],
  ], JSON_UNESCAPED_UNICODE) ?>);
});
<?php endif; ?>
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
