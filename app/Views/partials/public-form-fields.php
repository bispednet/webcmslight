<?php
use App\Services\Contact\PublicForm;
use App\Services\Security\Csrf;
use App\Services\Security\SpamGuard;
?>
<input type="hidden" name="csrf_token" value="<?= PublicForm::escape($csrfToken ?? Csrf::token()) ?>">
<?= SpamGuard::hiddenFields() ?>
