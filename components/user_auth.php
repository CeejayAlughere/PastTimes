<?php

function userPasswordMatches(string $password, ?string $hash): bool
{
    if ($password === '' || $hash === null) {
        return false;
    }

    // Accept passwords created before the password_hash migration.
    if (preg_match('/\A[0-9a-f]{40}\z/', $hash)) {
        return hash_equals($hash, sha1($password));
    }

    return password_verify($password, $hash);
}

function userFormToken(): string
{
    return $_SESSION['user_form_token'] ??= bin2hex(random_bytes(32));
}

function validUserFormToken(mixed $token): bool
{
    return is_string($token) && isset($_SESSION['user_form_token'])
        && hash_equals($_SESSION['user_form_token'], $token);
}

function signInUser(int $id): void
{
    session_regenerate_id(true);
    unset($_SESSION['user_form_token'], $_SESSION['google_flow']);
    $_SESSION['user_id'] = $id;
}

function userInput(string $key): string
{
    return is_string($_POST[$key] ?? null) ? $_POST[$key] : '';
}

function userNameIsValid(string $name): bool
{
    return preg_match('/\A.{1,20}\z/us', $name) === 1;
}

function userEmailIsValid(string $email): bool
{
    return strlen($email) <= 254 && filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

function duplicateUserField(PDOException $error): bool
{
    return (int) ($error->errorInfo[1] ?? 0) === 1062;
}

function userHtml(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function userNewPasswordIsValid(string $password): bool
{
    return strlen($password) <= 72 && !str_contains($password, "\0")
        && preg_match('/\A.{1,20}\z/us', $password) === 1;
}
