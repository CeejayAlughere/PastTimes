<?php

function googleConfig(): ?array
{
    $file = getenv('PASTTIMES_GOOGLE_CONFIG') ?: dirname(__DIR__, 3) . '/pasttimes-google-config.php';
    if (!is_file($file) || !is_file(__DIR__ . '/../vendor/autoload.php')) {
        return null;
    }

    $config = require $file;
    foreach (['client_id', 'client_secret', 'redirect_uri'] as $key) {
        if (empty($config[$key]) || !is_string($config[$key])) {
            return null;
        }
    }

    return $config;
}

function googleClient(array $config): Google\Client
{
    require_once __DIR__ . '/../vendor/autoload.php';

    $client = new Google\Client();
    $client->setClientId($config['client_id']);
    $client->setClientSecret($config['client_secret']);
    $client->setRedirectUri($config['redirect_uri']);
    $client->setScopes(['openid', 'email', 'profile']);
    $client->setPrompt('select_account');

    return $client;
}

function finishGoogleFlow(string $page, string $message): never
{
    $_SESSION['google_message'] = $message;
    header('Location: ' . $page);
    exit;
}
