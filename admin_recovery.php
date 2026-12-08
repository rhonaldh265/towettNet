<?php
declare(strict_types=1);

require_once __DIR__.'/app/db.php';

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');

$body = '';
$error = '';
$success = '';

if (empty($_SESSION['admin_reset_csrf'])) {
    $_SESSION['admin_reset_csrf'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $providedKey = (string)($_POST['reset_key'] ?? '');
    $password = (string)($_POST['password'] ?? '');
    $confirm = (string)($_POST['confirm_password'] ?? '');
    $csrf = (string)($_POST['csrf'] ?? '');
    $configuredKey = (string)envv('ADMIN_RESET_KEY', '');
    $adminEmail = strtolower(trim((string)envv('ADMIN_EMAIL', '')));

    if (!hash_equals((string)$_SESSION['admin_reset_csrf'], $csrf)) {
        $error = 'The form expired. Refresh this page and try again.';
    } elseif ($configuredKey === '' || !hash_equals($configuredKey, $providedKey)) {
        $error = 'Recovery details are invalid.';
    } elseif ($adminEmail === '' || !filter_var($adminEmail, FILTER_VALIDATE_EMAIL)) {
        $error = 'Administrator account is not configured correctly.';
    } elseif (strlen($password) < 12) {
        $error = 'Choose a password with at least 12 characters.';
    } elseif ($password !== $confirm) {
        $error = 'The passwords do not match.';
    } else {
        try {
            $db = db();
            $locks = $db->selectCollection('admin_recovery');
            $locks->updateOne(
                ['_id' => 'towettnet_admin_password_reset'],
                ['$setOnInsert' => ['used' => false]],
                ['upsert' => true]
            );

            $claim = $locks->findOneAndUpdate(
                ['_id' => 'towettnet_admin_password_reset', 'used' => ['$ne' => true]],
                ['$set' => ['used' => true, 'used_at' => new MongoDB\BSON\UTCDateTime()]],
                ['returnDocument' => MongoDB\Operation\FindOneAndUpdate::RETURN_DOCUMENT_AFTER]
            );

            if (!$claim) {
                $error = 'This recovery page has already been used. Remove it from the repository now.';
            } else {
                $users = $db->selectCollection('users');
                $result = $users->updateOne(
                    ['email' => $adminEmail],
                    [
                        '$set' => ['password' => password_hash($password, PASSWORD_DEFAULT)],
                        '$unset' => ['reset_token' => '', 'token_expiry' => '']
                    ]
                );

                if ($result->getMatchedCount() === 1) {
                    $success = 'Your existing administrator password has been updated. You can now log in.';
                    unset($_SESSION['admin_reset_csrf']);
                } else {
                    $error = 'The configured administrator account was not found. Contact support before retrying.';
                }
            }
        } catch (Throwable $e) {
            error_log('Admin recovery failed: '.$e->getMessage());
            $error = 'Recovery could not be completed. Check the Render logs.';
        }
    }
}

$body = '<h1>Administrator password recovery</h1>
<p>This page updates the existing administrator account only. It does not create or delete users.</p>';
if ($error !== '') {
    $body .= '<p style="color:#b42318">'.h($error).'</p>';
}
if ($success !== '') {
    $body .= '<p style="color:#087b54">'.h($success).'</p><p><a class="btn" href="/login.php">Go to administrator login</a></p>';
} else {
    $body .= '<form method="post" autocomplete="off">
        <label>Recovery key</label><br>
        <input type="password" name="reset_key" required autocomplete="off" style="width:100%">
        <label>New password (at least 12 characters)</label><br>
        <input type="password" name="password" minlength="12" required autocomplete="new-password" style="width:100%">
        <label>Confirm new password</label><br>
        <input type="password" name="confirm_password" minlength="12" required autocomplete="new-password" style="width:100%">
        <input type="hidden" name="csrf" value="'.h($_SESSION['admin_reset_csrf']).'">
        <button type="submit">Update administrator password</button>
    </form>';
}
page('Administrator password recovery | towettNet', $body);
