<?php
use App\Services\Commercial\Campaigns;
use App\Services\Contact\PublicForm;
use App\Services\Security\Csrf;
use App\Services\Security\SpamGuard;
?>
<input type="hidden" name="csrf_token" value="<?= PublicForm::escape($csrfToken ?? Csrf::token()) ?>">
<?= SpamGuard::hiddenFields() ?>
<?php
$campaignPath = rtrim((string)parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH), '/');
if (in_array($campaignPath, ['/contatti','/en/contact','/appuntamenti','/en/appointments','/teleassistenza','/en/remote-support'], true)):
    foreach (Campaigns::utm(Campaigns::fromUtm($_GET)) as $campaignKey => $campaignValue): ?>
<input type="hidden" name="<?= PublicForm::escape($campaignKey) ?>" value="<?= PublicForm::escape($campaignValue) ?>">
<?php endforeach; endif ?>
