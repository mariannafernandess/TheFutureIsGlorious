<?php

require_once __DIR__ . '/config.php';

function startSession(): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
}

function csrfToken(): string
{
    startSession();

    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function verifyCsrf(): void
{
    startSession();
    $token = $_POST['csrf_token'] ?? '';

    if (!hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
        http_response_code(419);
        exit('Invalid request.');
    }
}

function currentUser(): ?array
{
    startSession();
    return $_SESSION['user'] ?? null;
}

function requireLogin(): void
{
    if (!currentUser()) {
        header('Location: login.php');
        exit;
    }
}

function redirect(string $url): never
{
    header('Location: ' . $url);
    exit;
}

function h(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function currentProfileImage(): ?string
{
    startSession();

    if (!empty($_SESSION['user']['profile_image'])) {
        return $_SESSION['user']['profile_image'];
    }

    $user = currentUser();
    if (!$user) {
        return null;
    }

    $stmt = databaseConnection()->prepare(
        'SELECT profile_image FROM users WHERE id = ?'
    );
    $stmt->execute([$user['id']]);
    $profileImage = $stmt->fetchColumn();

    if ($profileImage) {
        $_SESSION['user']['profile_image'] = $profileImage;
    }

    return $profileImage ?: null;
}

function avatarMarkup(string $name, string $className = 'profile-avatar'): string
{
    $profileImage = currentProfileImage();

    if ($profileImage) {
        return '<span class="' . h($className) . ' profile-avatar-image"'
            . ' style="background-image:url(\'../' . h($profileImage) . '\')"></span>';
    }

    return '<span class="' . h($className) . '">' . h(substr($name, 0, 1)) . '</span>';
}
