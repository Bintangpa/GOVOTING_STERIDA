<?php
declare(strict_types=1);

require_once __DIR__ . '/../koneksi.php';
require_once __DIR__ . '/../includes/auth.php';

$admin = require_admin();
$electionStatus = get_election_status($pdo);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf('admin/kandidat.php');
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'save') {
        $id        = (int) ($_POST['id'] ?? 0);
        $nomorUrut = (int) ($_POST['nomor_urut'] ?? 0);
        $nama      = trim((string) ($_POST['nama'] ?? ''));
        $kelas     = trim((string) ($_POST['kelas'] ?? ''));
        $visi      = trim((string) ($_POST['visi'] ?? ''));
        $misi      = trim((string) ($_POST['misi'] ?? ''));

        if ($nomorUrut <= 0 || $nama === '' || $kelas === '' || $visi === '' || $misi === '') {
            set_flash('error', 'Nomor urut (> 0), nama, kelas, visi, dan misi wajib diisi.');
            redirect($id > 0 ? 'admin/kandidat.php?edit=' . $id : 'admin/kandidat.php');
        }

        $dupStmt = $pdo->prepare('SELECT id FROM candidates WHERE nomor_urut = ? AND id != ? LIMIT 1');
        $dupStmt->execute([$nomorUrut, $id]);
        if ($dupStmt->fetch()) {
            set_flash('error', 'Nomor urut ' . $nomorUrut . ' sudah digunakan oleh kandidat lain.');
            redirect($id > 0 ? 'admin/kandidat.php?edit=' . $id : 'admin/kandidat.php');
        }

        $oldPhoto = null;
        if ($id > 0) {
            $oldStmt = $pdo->prepare('SELECT foto FROM candidates WHERE id = ? LIMIT 1');
            $oldStmt->execute([$id]);
            $row = $oldStmt->fetch();
            if (!$row) {
                set_flash('error', 'Kandidat tidak ditemukan.');
                redirect('admin/kandidat.php');
            }
            $oldPhoto = $row['foto'];
        }

        $upload = handle_candidate_photo_upload($_FILES['foto'] ?? [], $oldPhoto);
        if (!$upload['ok']) {
            set_flash('error', $upload['error']);
            redirect($id > 0 ? 'admin/kandidat.php?edit=' . $id : 'admin/kandidat.php');
        }

        if ($id > 0) {
            $stmt = $pdo->prepare(
                'UPDATE candidates SET nomor_urut = ?, nama = ?, kelas = ?, foto = ?, visi = ?, misi = ? WHERE id = ?'
            );
            $stmt->execute([$nomorUrut, $nama, $kelas, $upload['filename'], $visi, $misi, $id]);
            set_flash('success', 'Data kandidat nomor ' . $nomorUrut . ' berhasil diperbarui.');
        } else {
            $stmt = $pdo->prepare(
                'INSERT INTO candidates (nomor_urut, nama, kelas, foto, visi, misi) VALUES (?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([$nomorUrut, $nama, $kelas, $upload['filename'], $visi, $misi]);
            set_flash('success', 'Kandidat baru berhasil ditambahkan.');
        }

        redirect('admin/kandidat.php');
    }

    if ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0) {
            $voteCheck = $pdo->prepare('SELECT COUNT(*) FROM votes WHERE candidate_id = ?');
            $voteCheck->execute([$id]);
            if ((int) $voteCheck->fetchColumn() > 0) {
                set_flash('error', 'Kandidat tidak dapat dihapus karena sudah memiliki suara masuk.');
                redirect('admin/kandidat.php');
            }

            $oldStmt = $pdo->prepare('SELECT foto FROM candidates WHERE id = ? LIMIT 1');
            $oldStmt->execute([$id]);
            $oldRow = $oldStmt->fetch();

            $delStmt = $pdo->prepare('DELETE FROM candidates WHERE id = ?');
            $delStmt->execute([$id]);

            if ($oldRow && !empty($oldRow['foto'])) {
                $path = __DIR__ . '/../uploads/kandidat/' . basename((string) $oldRow['foto']);
                if (is_file($path)) {
                    @unlink($path);
                }
            }
            set_flash('success', 'Data kandidat berhasil dihapus.');
        }
        redirect('admin/kandidat.php');
    }
}

$editCandidate = null;
if (isset($_GET['edit'])) {
    $editId = (int) $_GET['edit'];
    $stmt = $pdo->prepare('SELECT * FROM candidates WHERE id = ? LIMIT 1');
    $stmt->execute([$editId]);
    $editCandidate = $stmt->fetch() ?: null;
}

$candidates = $pdo->query('SELECT * FROM candidates ORDER BY nomor_urut ASC')->fetchAll();
$nextNumber = 1;
foreach ($candidates as $c) {
    if ((int) $c['nomor_urut'] >= $nextNumber) {
        $nextNumber = (int) $c['nomor_urut'] + 1;
    }
}

$isAdminLayout = true;
$adminUsername = $admin['username'];
$activeMenu    = 'kandidat';
$pageTitle     = 'Manajemen Kandidat';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="min-h-[calc(100vh-4rem)] lg:pl-64">
  <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>

  <main class="flex-1 p-4 sm:p-6 lg:p-8 max-w-7xl mx-auto w-full">
    <?php require __DIR__ . '/../includes/flash.php'; ?>

    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-6">
      <div>
        <h1 class="text-2xl font-extrabold text-[#00041c]">Manajemen Kandidat</h1>
        <p class="text-sm text-slate-500">Tambah, ubah, dan kelola daftar calon ketua organisasi (minimal 3 kandidat).</p>
      </div>
      <span class="inline-flex items-center px-3.5 py-1 rounded-full text-xs font-semibold <?= count($candidates) >= 3 ? 'bg-[#eef7ff] text-[#0045d5] border border-[#9dd5fa]' : 'bg-amber-50 text-amber-700 border border-amber-200' ?>">
        Total Kandidat: <?= count($candidates) ?> / Min. 3
      </span>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
      <!-- Form Tambah Kandidat Baru -->
      <section class="lg:col-span-4 bg-white border border-slate-200/80 rounded-2xl p-6 shadow-sm h-fit">
        <div class="mb-4">
          <h2 class="text-base font-bold text-[#00041c]">Tambah Kandidat Baru</h2>
          <p class="text-xs text-slate-500 mt-0.5">Klik tombol Edit pada kartu kandidat untuk mengubah datanya.</p>
        </div>

        <form method="POST" action="" enctype="multipart/form-data" class="space-y-4">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="save">
          <input type="hidden" name="id" value="0">

          <div class="grid grid-cols-3 gap-3">
            <div>
              <label class="block text-xs font-semibold text-[#00041c] mb-1">No. Urut</label>
              <input type="number" name="nomor_urut" min="1" required
                     value="<?= $nextNumber ?>"
                     class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-[#0045d5] outline-none">
            </div>
            <div class="col-span-2">
              <label class="block text-xs font-semibold text-[#00041c] mb-1">Kelas</label>
              <input type="text" name="kelas" required maxlength="30"
                     placeholder="XII RPL 1"
                     class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-[#0045d5] outline-none">
            </div>
          </div>

          <div>
            <label class="block text-xs font-semibold text-[#00041c] mb-1">Nama Lengkap Kandidat</label>
            <input type="text" name="nama" required maxlength="100"
                   placeholder="Nama kandidat"
                   class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-[#0045d5] outline-none">
          </div>

          <div>
            <label class="block text-xs font-semibold text-[#00041c] mb-1">Foto Kandidat (JPG/PNG/WEBP, maks 2MB)</label>
            <input type="file" name="foto" accept="image/jpeg,image/png,image/webp"
                   class="w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-3 file:rounded-full file:border-0 file:text-xs file:font-semibold file:bg-[#eef7ff] file:text-[#0045d5] hover:file:bg-[#d8ecff]">
          </div>

          <div>
            <label class="block text-xs font-semibold text-[#00041c] mb-1">Visi</label>
            <textarea name="visi" rows="3" required placeholder="Tuliskan visi kandidat..."
                      class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-[#0045d5] outline-none"></textarea>
          </div>

          <div>
            <label class="block text-xs font-semibold text-[#00041c] mb-1">Misi</label>
            <textarea name="misi" rows="4" required placeholder="Tuliskan misi kandidat (pisahkan per baris)..."
                      class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-[#0045d5] outline-none"></textarea>
          </div>

          <button type="submit" class="w-full py-2.5 px-4 rounded-full bg-[#0045d5] hover:bg-[#001b7f] text-white text-sm font-semibold transition shadow-sm">
            Tambah Kandidat
          </button>
        </form>
      </section>

      <!-- Daftar Kandidat -->
      <section class="lg:col-span-8 space-y-4">
        <?php if (empty($candidates)): ?>
          <div class="bg-white border border-slate-200/80 rounded-2xl p-10 text-center text-sm text-slate-400">
            Belum ada kandidat terdaftar. Gunakan formulir di samping untuk menambahkan kandidat.
          </div>
        <?php else: ?>
          <?php foreach ($candidates as $cand): ?>
            <?php
              $candPayload = json_encode([
                  'id'         => (int) $cand['id'],
                  'nomor_urut' => (int) $cand['nomor_urut'],
                  'nama'       => (string) $cand['nama'],
                  'kelas'      => (string) $cand['kelas'],
                  'foto_url'   => candidate_photo_url($cand['foto']),
                  'visi'       => (string) ($cand['visi'] ?? ''),
                  'misi'       => (string) ($cand['misi'] ?? ''),
              ], JSON_UNESCAPED_UNICODE);
            ?>
            <article class="bg-white border border-slate-200/80 rounded-2xl p-5 shadow-sm flex flex-col sm:flex-row gap-5">
              <div class="shrink-0 relative">
                <img src="<?= e(candidate_photo_url($cand['foto'])) ?>" alt="<?= e($cand['nama']) ?>"
                     class="w-28 h-28 rounded-2xl object-cover border border-slate-200 bg-slate-100">
                <span class="absolute -top-2 -left-2 w-8 h-8 rounded-xl bg-[#0045d5] text-white font-bold text-sm flex items-center justify-center shadow">
                  <?= (int) $cand['nomor_urut'] ?>
                </span>
              </div>

              <div class="flex-1 min-w-0">
                <div class="flex flex-wrap items-start justify-between gap-2">
                  <div>
                    <h3 class="text-lg font-bold text-[#00041c]"><?= e($cand['nama']) ?></h3>
                    <span class="text-xs font-semibold text-[#0045d5] bg-[#eef7ff] px-2.5 py-0.5 rounded-full"><?= e($cand['kelas']) ?></span>
                  </div>
                  <div class="flex items-center gap-2">
                    <button type="button"
                            data-cand="<?= e($candPayload) ?>"
                            onclick="openEditCandidateModal(JSON.parse(this.dataset.cand))"
                            class="px-3.5 py-1.5 rounded-full text-xs font-semibold bg-[#eef7ff] hover:bg-[#d8ecff] text-[#0045d5] transition">
                      Edit
                    </button>
                    <form method="POST" action="" onsubmit="return confirm('Hapus kandidat <?= e($cand['nama']) ?>?')">
                      <?= csrf_field() ?>
                      <input type="hidden" name="action" value="delete">
                      <input type="hidden" name="id" value="<?= (int) $cand['id'] ?>">
                      <button type="submit" class="px-3.5 py-1.5 rounded-full text-xs font-semibold bg-rose-50 hover:bg-rose-100 text-rose-700 transition">
                        Hapus
                      </button>
                    </form>
                  </div>
                </div>

                <div class="mt-3 grid grid-cols-1 md:grid-cols-2 gap-3 text-xs text-slate-600">
                  <div class="bg-[#f8fbff] border border-[#dce8f8] rounded-xl p-3">
                    <span class="font-bold text-[#001b7f] block mb-1">Visi</span>
                    <p class="whitespace-pre-line"><?= e($cand['visi']) ?></p>
                  </div>
                  <div class="bg-[#f8fbff] border border-[#dce8f8] rounded-xl p-3">
                    <span class="font-bold text-[#001b7f] block mb-1">Misi</span>
                    <p class="whitespace-pre-line"><?= e($cand['misi']) ?></p>
                  </div>
                </div>
              </div>
            </article>
          <?php endforeach; ?>
        <?php endif; ?>
      </section>
    </div>
  </main>
</div>

<!-- Pop-Up Modal Edit Data Kandidat -->
<div id="editCandidateModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-[#00041c]/55 backdrop-blur-sm p-4 overflow-y-auto" onclick="if (event.target === this) closeEditCandidateModal()">
  <div class="bg-white rounded-3xl max-w-xl w-full p-6 sm:p-7 shadow-2xl border border-slate-200 my-auto">
    <div class="flex items-start justify-between gap-4 pb-4 border-b border-slate-100">
      <div class="flex items-center gap-3.5">
        <img id="editCandPhotoPreview" src="" alt="Foto Kandidat" class="w-14 h-14 rounded-2xl object-cover border border-slate-200 bg-slate-100 shrink-0">
        <div>
          <span class="inline-block px-3 py-0.5 rounded-full text-[11px] font-bold bg-[#eef7ff] text-[#0045d5] border border-[#9dd5fa]">
            Edit Keterangan Kandidat
          </span>
          <h3 id="editCandHeading" class="mt-1 text-lg font-extrabold text-[#00041c]">Perbarui Kandidat</h3>
        </div>
      </div>
      <button type="button" onclick="closeEditCandidateModal()" class="w-8 h-8 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-600 flex items-center justify-center text-lg leading-none" aria-label="Tutup">
        &times;
      </button>
    </div>

    <form method="POST" action="" enctype="multipart/form-data" class="mt-5 space-y-4">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="save">
      <input type="hidden" name="id" id="editCandId" value="0">

      <div class="grid grid-cols-3 gap-3">
        <div>
          <label for="editCandNomor" class="block text-xs font-semibold text-[#00041c] mb-1">No. Urut</label>
          <input type="number" id="editCandNomor" name="nomor_urut" min="1" required
                 class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-[#0045d5] outline-none">
        </div>
        <div class="col-span-2">
          <label for="editCandKelas" class="block text-xs font-semibold text-[#00041c] mb-1">Kelas</label>
          <input type="text" id="editCandKelas" name="kelas" required maxlength="30"
                 class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-[#0045d5] outline-none">
        </div>
      </div>

      <div>
        <label for="editCandNama" class="block text-xs font-semibold text-[#00041c] mb-1">Nama Lengkap Kandidat</label>
        <input type="text" id="editCandNama" name="nama" required maxlength="100"
               class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-[#0045d5] outline-none">
      </div>

      <div>
        <label class="block text-xs font-semibold text-[#00041c] mb-1">Ganti Foto (Opsional, JPG/PNG/WEBP maks 2MB)</label>
        <input type="file" name="foto" accept="image/jpeg,image/png,image/webp"
               class="w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-3 file:rounded-full file:border-0 file:text-xs file:font-semibold file:bg-[#eef7ff] file:text-[#0045d5] hover:file:bg-[#d8ecff]">
        <p class="mt-1 text-[11px] text-slate-400">Biarkan kosong apabila foto tidak diganti.</p>
      </div>

      <div>
        <label for="editCandVisi" class="block text-xs font-semibold text-[#00041c] mb-1">Visi</label>
        <textarea id="editCandVisi" name="visi" rows="3" required
                  class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-[#0045d5] outline-none"></textarea>
      </div>

      <div>
        <label for="editCandMisi" class="block text-xs font-semibold text-[#00041c] mb-1">Misi</label>
        <textarea id="editCandMisi" name="misi" rows="4" required
                  class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-[#0045d5] outline-none"></textarea>
      </div>

      <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2.5">
        <button type="button" onclick="closeEditCandidateModal()" class="px-5 py-2.5 rounded-full bg-slate-100 hover:bg-slate-200 text-[#00041c] text-sm font-semibold transition">
          Batal
        </button>
        <button type="submit" class="px-6 py-2.5 rounded-full bg-[#0045d5] hover:bg-[#001b7f] text-white text-sm font-semibold shadow-sm transition">
          Simpan Perubahan
        </button>
      </div>
    </form>
  </div>
</div>

<script>
function openEditCandidateModal(cand) {
  document.getElementById('editCandId').value = cand.id || 0;
  document.getElementById('editCandNomor').value = cand.nomor_urut || 1;
  document.getElementById('editCandKelas').value = cand.kelas || '';
  document.getElementById('editCandNama').value = cand.nama || '';
  document.getElementById('editCandVisi').value = cand.visi || '';
  document.getElementById('editCandMisi').value = cand.misi || '';
  document.getElementById('editCandPhotoPreview').src = cand.foto_url || '';
  document.getElementById('editCandHeading').textContent = 'Kandidat No. ' + (cand.nomor_urut || '') + ' — ' + (cand.nama || '');

  const modal = document.getElementById('editCandidateModal');
  modal.classList.remove('hidden');
  modal.classList.add('flex');
  document.getElementById('editCandNama').focus();
}

function closeEditCandidateModal() {
  const modal = document.getElementById('editCandidateModal');
  modal.classList.add('hidden');
  modal.classList.remove('flex');
}

document.addEventListener('keydown', (e) => {
  if (e.key === 'Escape') {
    closeEditCandidateModal();
  }
});

<?php if ($editCandidate): ?>
document.addEventListener('DOMContentLoaded', () => {
  openEditCandidateModal(<?= json_encode([
      'id'         => (int) $editCandidate['id'],
      'nomor_urut' => (int) $editCandidate['nomor_urut'],
      'nama'       => (string) $editCandidate['nama'],
      'kelas'      => (string) $editCandidate['kelas'],
      'foto_url'   => candidate_photo_url($editCandidate['foto']),
      'visi'       => (string) ($editCandidate['visi'] ?? ''),
      'misi'       => (string) ($editCandidate['misi'] ?? ''),
  ], JSON_UNESCAPED_UNICODE) ?>);
});
<?php endif; ?>
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
