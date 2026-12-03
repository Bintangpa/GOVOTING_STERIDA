<?php
declare(strict_types=1);

$flash = get_flash();
if ($flash):
    $isSuccess = ($flash['type'] ?? '') === 'success';
    $isWarn    = ($flash['type'] ?? '') === 'warning';
    $classes   = $isSuccess
        ? 'bg-emerald-50 border-emerald-200 text-emerald-800'
        : ($isWarn
            ? 'bg-amber-50 border-amber-200 text-amber-800'
            : 'bg-rose-50 border-rose-200 text-rose-800');
?>
  <div data-flash-autoclose="<?= $isSuccess ? 'true' : 'false' ?>" class="mb-5 rounded-xl border px-4 py-3 text-sm font-medium flex items-start justify-between gap-3 <?= $classes ?>" role="alert">
    <span><?= e($flash['message'] ?? '') ?></span>
    <button type="button" onclick="this.parentElement.remove()" class="text-current opacity-60 hover:opacity-100 leading-none text-lg">&times;</button>
  </div>
<?php endif; ?>
