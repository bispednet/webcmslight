<?php
use App\Core\View;

/** @var array $partner */
/** @var array $errors */
/** @var string $formAction */
/** @var string $submitLabel */
/** @var string $csrfToken */
?>

<section class="max-w-4xl space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-semibold text-acc"><?= htmlspecialchars($title ?? $submitLabel, ENT_QUOTES, 'UTF-8') ?></h1>
            <p class="text-sm text-muted">Inserisci i dati e i loghi del partner.</p>
        </div>
        <a href="/admin/partners" class="text-sm text-muted hover:text-acc transition">Torna all’elenco</a>
    </div>

    <?php if ($errors): ?>
        <div role="alert" class="card border-red-500/40 bg-red-500/10 text-red-100 text-sm space-y-2">
            <p class="font-semibold">Controlla i campi indicati</p>
            <ul class="list-disc list-inside space-y-1 marker:text-red-300">
                <?php foreach ($errors as $error): ?>
                    <li><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="post" action="<?= htmlspecialchars($formAction, ENT_QUOTES, 'UTF-8') ?>" class="space-y-6" enctype="multipart/form-data">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">

        <label class="text-sm text-muted flex flex-col gap-2">
            <span>Nome</span>
            <input type="text" name="name" required
                   value="<?= htmlspecialchars($partner['name'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                   class="bg-bg2 border border-stroke rounded-md px-3 py-2 text-acc focus:border-cy focus:outline-none">
        </label>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <?php View::renderPartial('admin/partials/media-input', [
                    'label' => 'Immagine della scheda',
                    'name' => 'logo_url',
                    'uploadName' => 'logo_upload',
                    'current' => $partner['logo_url'] ?? '',
                    'helper' => 'Preferisci un logo nitido su fondo trasparente.',
                ]); ?>
            </div>
            <div>
                <?php View::renderPartial('admin/partials/media-input', [
                    'label' => 'Logo del partner',
                    'name' => 'badge_logo_url',
                    'uploadName' => 'badge_logo_upload',
                    'current' => $partner['badge_logo_url'] ?? '',
                    'helper' => 'Usa una versione monocromatica o trasparente.',
                ]); ?>
            </div>
        </div>

        <label class="text-sm text-muted flex flex-col gap-2">
            <span>Indirizzo del sito</span>
            <input type="url" name="url" required
                   value="<?= htmlspecialchars($partner['url'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                   class="bg-bg2 border border-stroke rounded-md px-3 py-2 text-acc focus:border-cy focus:outline-none">
        </label>

        <label class="text-sm text-muted flex flex-col gap-2">
            <span>Descrizione breve</span>
            <textarea name="summary" rows="4" required
                      class="bg-bg2 border border-stroke rounded-md px-3 py-2 text-acc focus:border-cy focus:outline-none"><?= htmlspecialchars($partner['summary'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
        </label>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <label class="text-sm text-muted flex flex-col gap-2">
                <span>Stato</span>
                <select name="status" class="bg-bg2 border border-stroke rounded-md px-3 py-2 text-acc focus:border-cy focus:outline-none">
                    <?php foreach (['Active', 'In Discussion'] as $status): ?>
                        <option value="<?= htmlspecialchars($status, ENT_QUOTES, 'UTF-8') ?>"
                            <?= (($partner['status'] ?? 'Active') === $status) ? 'selected' : '' ?>>
                            <?= htmlspecialchars(['Active' => 'Attivo', 'In Discussion' => 'In trattativa'][$status] ?? $status, ENT_QUOTES, 'UTF-8') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label class="text-sm text-muted flex flex-col gap-2">
                <span>Ordine in evidenza</span>
                <input type="number" name="featured_order" min="0"
                       value="<?= htmlspecialchars((string)($partner['featured_order'] ?? 0), ENT_QUOTES, 'UTF-8') ?>"
                       class="bg-bg2 border border-stroke rounded-md px-3 py-2 text-acc focus:border-cy focus:outline-none">
            </label>
        </div>

        <div class="flex items-center gap-3 pt-4">
            <button type="submit" class="bg-pri text-white px-5 py-2 rounded-md text-sm font-medium hover:bg-red-500/80 transition">
                <?= htmlspecialchars($submitLabel, ENT_QUOTES, 'UTF-8') ?>
            </button>
            <a href="/admin/partners" class="text-sm text-muted hover:text-acc transition">Annulla</a>
        </div>
    </form>
</section>
