<?php
declare(strict_types=1);

/**
 * Menghitung metadata pagination (default 10 data per halaman).
 */
function get_pagination_meta(int $totalRows, int $perPage = 10, int $requestedPage = 1): array
{
    $perPage    = max(1, $perPage);
    $totalPages = max(1, (int) ceil($totalRows / $perPage));
    $page       = max(1, min($totalPages, $requestedPage));
    $offset     = ($page - 1) * $perPage;
    $from       = $totalRows > 0 ? $offset + 1 : 0;
    $to         = $totalRows > 0 ? min($totalRows, $offset + $perPage) : 0;

    return [
        'total_rows'  => $totalRows,
        'per_page'    => $perPage,
        'total_pages' => $totalPages,
        'page'        => $page,
        'offset'      => $offset,
        'from'        => $from,
        'to'          => $to,
    ];
}

/**
 * Mengambil daftar kelas unik dari tabel voters untuk dropdown filter.
 */
function fetch_voter_classes(PDO $pdo): array
{
    return $pdo->query('SELECT DISTINCT kelas FROM voters ORDER BY kelas ASC')->fetchAll(PDO::FETCH_COLUMN);
}

/**
 * Mengambil data pemilih terfilter (pencarian nama/kelas/token/UID, kelas, status) dengan pagination.
 */
function fetch_filtered_voters_page(
    PDO $pdo,
    string $search = '',
    string $kelas = '',
    string $status = 'all',
    int $perPage = 10,
    int $requestedPage = 1,
    string $orderBy = 'kelas ASC, nama ASC',
    bool $includeTokenAndRfidInSearch = false
): array {
    $whereClauses = ['1=1'];
    $params       = [];

    if ($search !== '') {
        $like = '%' . $search . '%';
        if ($includeTokenAndRfidInSearch) {
            $whereClauses[] = '(nama LIKE ? OR kelas LIKE ? OR token LIKE ? OR rfid_uid LIKE ?)';
            array_push($params, $like, $like, $like, $like);
        } else {
            $whereClauses[] = '(nama LIKE ? OR kelas LIKE ?)';
            array_push($params, $like, $like);
        }
    }

    if ($kelas !== '') {
        $whereClauses[] = 'kelas = ?';
        $params[] = $kelas;
    }

    if ($status === '0' || $status === '1') {
        $whereClauses[] = 'status_memilih = ?';
        $params[] = (int) $status;
    }

    $whereSql = implode(' AND ', $whereClauses);

    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM voters WHERE {$whereSql}");
    $countStmt->execute($params);
    $totalRows = (int) $countStmt->fetchColumn();

    $meta = get_pagination_meta($totalRows, $perPage, $requestedPage);

    $listStmt = $pdo->prepare(
        "SELECT id, nama, kelas, token, rfid_uid, status_memilih
         FROM voters
         WHERE {$whereSql}
         ORDER BY {$orderBy}
         LIMIT ? OFFSET ?"
    );
    foreach ($params as $idx => $val) {
        $listStmt->bindValue($idx + 1, $val);
    }
    $listStmt->bindValue(count($params) + 1, $meta['per_page'], PDO::PARAM_INT);
    $listStmt->bindValue(count($params) + 2, $meta['offset'], PDO::PARAM_INT);
    $listStmt->execute();

    return [
        'rows'       => $listStmt->fetchAll(),
        'pagination' => $meta,
    ];
}

/**
 * Merender tombol navigasi pagination bergaya biru-putih yang mempertahankan filter GET.
 */
function render_pagination(array $meta, array $queryParams = [], string $anchor = ''): void
{
    $totalRows  = (int) ($meta['total_rows'] ?? 0);
    $totalPages = (int) ($meta['total_pages'] ?? 1);
    $page       = (int) ($meta['page'] ?? 1);
    $from       = (int) ($meta['from'] ?? 0);
    $to         = (int) ($meta['to'] ?? 0);

    if ($totalRows === 0) {
        return;
    }

    $buildUrl = static function (int $targetPage) use ($queryParams, $anchor): string {
        $params = array_filter($queryParams, static fn($v) => $v !== '' && $v !== null);
        $params['page'] = $targetPage;
        return '?' . http_build_query($params) . $anchor;
    };

    $startPage = max(1, $page - 2);
    $endPage   = min($totalPages, $page + 2);
    if ($endPage - $startPage < 4) {
        if ($startPage === 1) {
            $endPage = min($totalPages, $startPage + 4);
        } elseif ($endPage === $totalPages) {
            $startPage = max(1, $endPage - 4);
        }
    }
    ?>
    <div class="mt-5 pt-4 border-t border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3 no-print">
      <p class="text-xs text-slate-500">
        Menampilkan <strong class="text-[#00041c]"><?= $from ?>&ndash;<?= $to ?></strong> dari <strong class="text-[#00041c]"><?= $totalRows ?></strong> data
      </p>

      <?php if ($totalPages > 1): ?>
        <nav class="flex flex-wrap items-center gap-1.5" aria-label="Pagination">
          <?php if ($page > 1): ?>
            <a href="<?= e($buildUrl($page - 1)) ?>" class="px-3 py-1.5 rounded-full text-xs font-semibold bg-white border border-slate-200 hover:border-[#0045d5] text-[#00041c] transition">
              Sebelumnya
            </a>
          <?php else: ?>
            <span class="px-3 py-1.5 rounded-full text-xs font-semibold bg-slate-50 border border-slate-100 text-slate-300 cursor-not-allowed">
              Sebelumnya
            </span>
          <?php endif; ?>

          <?php if ($startPage > 1): ?>
            <a href="<?= e($buildUrl(1)) ?>" class="w-8 h-8 rounded-full text-xs font-semibold flex items-center justify-center bg-white border border-slate-200 hover:border-[#0045d5] text-[#00041c]">1</a>
            <?php if ($startPage > 2): ?>
              <span class="px-1 text-xs text-slate-400">...</span>
            <?php endif; ?>
          <?php endif; ?>

          <?php for ($p = $startPage; $p <= $endPage; $p++): ?>
            <?php if ($p === $page): ?>
              <span class="w-8 h-8 rounded-full text-xs font-bold flex items-center justify-center bg-[#0045d5] text-white shadow-sm"><?= $p ?></span>
            <?php else: ?>
              <a href="<?= e($buildUrl($p)) ?>" class="w-8 h-8 rounded-full text-xs font-semibold flex items-center justify-center bg-white border border-slate-200 hover:border-[#0045d5] text-[#00041c] transition"><?= $p ?></a>
            <?php endif; ?>
          <?php endfor; ?>

          <?php if ($endPage < $totalPages): ?>
            <?php if ($endPage < $totalPages - 1): ?>
              <span class="px-1 text-xs text-slate-400">...</span>
            <?php endif; ?>
            <a href="<?= e($buildUrl($totalPages)) ?>" class="w-8 h-8 rounded-full text-xs font-semibold flex items-center justify-center bg-white border border-slate-200 hover:border-[#0045d5] text-[#00041c]"><?= $totalPages ?></a>
          <?php endif; ?>

          <?php if ($page < $totalPages): ?>
            <a href="<?= e($buildUrl($page + 1)) ?>" class="px-3 py-1.5 rounded-full text-xs font-semibold bg-white border border-slate-200 hover:border-[#0045d5] text-[#00041c] transition">
              Berikutnya
            </a>
          <?php else: ?>
            <span class="px-3 py-1.5 rounded-full text-xs font-semibold bg-slate-50 border border-slate-100 text-slate-300 cursor-not-allowed">
              Berikutnya
            </span>
          <?php endif; ?>
        </nav>
      <?php endif; ?>
    </div>
    <?php
}
