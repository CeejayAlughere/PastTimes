<?php

require_once __DIR__ . '/components/user_auth.php';
require_once __DIR__ . '/components/google_auth.php';

header('Referrer-Policy: no-referrer');
header('Cache-Control: no-store');
session_start();

$flow = $_SESSION['google_flow'] ?? null;
$currentUserId = (int) ($_SESSION['user_id'] ?? 0);
$returnPage = $currentUserId ? 'update_user.php' : 'user_login.php';
$state = $_GET['state'] ?? null;
if (!$flow || !is_string($state) || !hash_equals($flow['state'], $state)) {
    finishGoogleFlow($returnPage, 'Please start Google sign-in again.');
}
unset($_SESSION['google_flow']);

if ($flow['expires'] < time() || $flow['user_id'] !== $currentUserId) {
    finishGoogleFlow($returnPage, 'Please start Google sign-in again.');
}
$code = $_GET['code'] ?? null;
if (isset($_GET['error']) || !is_string($code) || $code === '') {
    finishGoogleFlow($returnPage, 'Google sign-in was not completed.');
}

$config = googleConfig();
if ($config === null) {
    finishGoogleFlow($returnPage, 'Google sign-in is unavailable.');
}

try {
    $client = googleClient($config);
    $token = $client->fetchAccessTokenWithAuthCode($code, $flow['verifier']);
    $claims = isset($token['id_token']) ? $client->verifyIdToken($token['id_token']) : false;
} catch (Exception $error) {
    finishGoogleFlow($returnPage, 'Google sign-in failed. Please try again.');
}

if (!$claims
    || !is_string($claims['nonce'] ?? null) || !hash_equals($flow['nonce'], $claims['nonce'])
    || !is_string($claims['sub'] ?? null) || !preg_match('/\A[\x21-\x7e]{1,255}\z/', $claims['sub'])) {
    finishGoogleFlow($returnPage, 'Google could not verify this sign-in.');
}

require __DIR__ . '/components/connect.php';

try {
    $find = $conn->prepare('SELECT id FROM users WHERE google_subject = ?');
    $find->execute([$claims['sub']]);
    $linkedId = (int) $find->fetchColumn();

    if ($currentUserId) {
        if ($linkedId === $currentUserId) {
            finishGoogleFlow($returnPage, 'This Google account is already linked.');
        }
        if ($linkedId) {
            finishGoogleFlow($returnPage, 'This Google account is linked to another PastTimes account.');
        }
        $link = $conn->prepare('UPDATE users SET google_subject = ? WHERE id = ? AND google_subject IS NULL');
        $link->execute([$claims['sub'], $currentUserId]);
        finishGoogleFlow($returnPage, $link->rowCount() === 1
            ? 'Google account linked successfully.'
            : 'Your PastTimes account could not be linked. It may already have a Google account.');
    }

    if (!$linkedId) {
        $email = $claims['email'] ?? null;
        if (!in_array($claims['email_verified'] ?? false, [true, 'true'], true) || !is_string($email) || !userEmailIsValid($email)) {
            finishGoogleFlow($returnPage, 'A verified Google email is required to create a PastTimes account.');
        }

        $name = is_string($claims['name'] ?? null) ? trim($claims['name']) : '';
        preg_match('/\A.{1,20}/us', $name, $nameMatch);
        $insert = $conn->prepare('INSERT INTO users (name, email, google_subject) VALUES (?, ?, ?)');
        $insert->execute([$nameMatch[0] ?? 'PastTimes user', $email, $claims['sub']]);
        $linkedId = (int) $conn->lastInsertId();
    }
} catch (PDOException $error) {
    if (duplicateUserField($error)) {
        finishGoogleFlow($returnPage, $currentUserId
            ? 'This Google account is already linked.'
            : 'If you already have a PastTimes account, sign in with your password and link Google from Update Profile.');
    }
    error_log('PastTimes Google account database operation failed.');
    finishGoogleFlow($returnPage, 'Google sign-in is temporarily unavailable.');
}

signInUser($linkedId);
header('Location: home.php');
exit;
