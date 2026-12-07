<?php

require_once __DIR__ . '/components/user_auth.php';
require_once __DIR__ . '/components/google_auth.php';

session_start();

$currentUserId = (int) ($_SESSION['user_id'] ?? 0);
$link = userInput('mode') === 'link';
$returnPage = $link && $currentUserId ? 'update_user.php' : 'user_login.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !validUserFormToken($_POST['csrf'] ?? null)
    || ($link && !$currentUserId) || (!$link && $currentUserId)) {
    finishGoogleFlow($returnPage, 'Please start Google sign-in again.');
}

$config = googleConfig();
if ($config === null) {
    finishGoogleFlow($returnPage, 'Google sign-in is unavailable.');
}

$state = bin2hex(random_bytes(32));
$nonce = bin2hex(random_bytes(32));
$verifier = bin2hex(random_bytes(32));
$challenge = rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '=');
$_SESSION['google_flow'] = [
    'state' => $state,
    'nonce' => $nonce,
    'verifier' => $verifier,
    'user_id' => $currentUserId,
    'expires' => time() + 600,
];

$client = googleClient($config);
$client->setState($state);
header('Location: ' . $client->createAuthUrl(null, [
    'nonce' => $nonce,
    'code_challenge' => $challenge,
    'code_challenge_method' => 'S256',
]));
exit;
