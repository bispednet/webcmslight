<?php
/**
 * @var string $label
 * @var string $name
 * @var string|null $current
 * @var string|null $uploadName
 * @var string|null $helper
 * @var string|null $accept
 */

$current = $current ?? '';
$uploadName = $uploadName ?? ($name . '_upload');
$accept = $accept ?? '.png,.jpg,.jpeg,.webp,.svg,.ico';

$normalize = static function (string $value): string {
    $trim = trim($value);
    if ($trim === '') {
        return '';
    }
    if (str_starts_with($trim, 'http://') || str_starts_with($trim, 'https://')) {
        return $trim;
    }
    return '/' . ltrim($trim, '/');
};

$previewUrl = $normalize($current);
$mediaId = htmlspecialchars('media-' . $name, ENT_QUOTES, 'UTF-8');
$mediaLabel = htmlspecialchars($label, ENT_QUOTES, 'UTF-8');
?>

<div class="space-y-3" role="group" aria-label="<?= $mediaLabel ?>" data-media-input>
    <div class="flex items-center justify-between">
        <label class="text-sm font-semibold text-acc" for="<?= $mediaId ?>-file"><?= $mediaLabel ?></label>
        <a
            href="<?= htmlspecialchars($previewUrl !== '' ? $previewUrl : '#', ENT_QUOTES, 'UTF-8') ?>"
            target="_blank"
            rel="noopener"
            class="text-xs <?= $previewUrl !== '' ? 'text-cy hover:underline' : 'text-muted pointer-events-none' ?>"
            data-media-link
            <?= $previewUrl === '' ? 'aria-disabled="true"' : '' ?>
        ><?= $previewUrl !== '' ? 'Apri file' : 'Nessun file' ?></a>
    </div>
    <div class="media-input__preview bg-bg2 border border-stroke rounded-lg flex items-center justify-center overflow-hidden">
        <img
            src="<?= htmlspecialchars($previewUrl !== '' ? $previewUrl : '', ENT_QUOTES, 'UTF-8') ?>"
            alt="Anteprima · <?= $mediaLabel ?>"
            class="max-h-full max-w-full object-contain <?= $previewUrl === '' ? 'hidden' : '' ?>"
            data-media-preview
        >
        <span class="text-xs text-muted <?= $previewUrl !== '' ? 'hidden' : '' ?>" data-media-placeholder>Anteprima non disponibile</span>
    </div>
    <div class="space-y-2">
        <div class="text-sm text-muted flex flex-col gap-2">
            <label for="<?= $mediaId ?>-url">URL del file</label>
            <div class="media-input__url-row flex items-center gap-2">
                <input type="text" id="<?= $mediaId ?>-url"
                       name="<?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?>"
                       value="<?= htmlspecialchars($current, ENT_QUOTES, 'UTF-8') ?>"
                       class="bg-bg2 border border-stroke rounded-md px-3 py-2 text-acc focus:border-cy focus:outline-none media-input__url-field flex-1"
                       readonly
                       data-media-url>
                <button type="button" class="media-input__copy btn-outline flex-shrink-0" data-media-copy>Copia URL</button>
            </div>
        </div>
    </div>
    <div class="flex flex-wrap items-center gap-2 text-sm text-muted media-input__actions">
        <input type="file" id="<?= $mediaId ?>-file"
               name="<?= htmlspecialchars($uploadName, ENT_QUOTES, 'UTF-8') ?>"
               accept="<?= htmlspecialchars($accept, ENT_QUOTES, 'UTF-8') ?>"
               class="hidden"
               data-media-file>
        <button type="button" class="media-input__button btn-outline" data-media-upload>Carica immagine</button>
        <button type="button" class="media-input__button secondary btn-outline" data-media-select>Scegli dalla mediateca</button>
        <span class="text-xs text-cy hidden" data-media-upload-label>Al salvataggio il nuovo file sostituirà quello attuale.</span>
    </div>
    <?php if (!empty($helper)): ?>
        <p class="text-xs text-muted"><?= htmlspecialchars($helper, ENT_QUOTES, 'UTF-8') ?></p>
    <?php endif; ?>
</div>
