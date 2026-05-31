<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/settings_requests.php';

// Keep redirect targets inside the project.
function buyza_settings_redirect_target($candidate)
{
    $candidate = trim((string) $candidate);

    if ($candidate === '') {
        return 'index.php';
    }

    $parts = parse_url($candidate);

    if ($parts === false || isset($parts['scheme']) || isset($parts['host'])) {
        return 'index.php';
    }

    $path = $parts['path'] ?? 'index.php';
    $query = $parts['query'] ?? '';

    if ($path === '' || !preg_match('#^(/Buyza/|[A-Za-z0-9_./-]+$)#', $path)) {
        $path = 'index.php';
    }

    if ($query !== '' && !preg_match('/^[A-Za-z0-9_=&%.-]+$/', $query)) {
        $query = '';
    }

    return $path . ($query !== '' ? '?' . $query : '');
}

// Add the small notice key used by the settings sidebar.
function buyza_settings_redirect_with_notice($target, $notice)
{
    $separator = strpos($target, '?') !== false ? '&' : '?';

    return $target . $separator . 'settings_notice=' . urlencode($notice);
}

if (!$loggedIn || empty($user['user_id'])) {
    header('Location: login.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit();
}

$redirectTo = buyza_settings_redirect_target($_POST['redirect_to'] ?? 'index.php');
$requestType = trim($_POST['request_type'] ?? '');
$notice = buyza_submit_settings_request($conn, (int) $user['user_id'], $requestType);

header('Location: ' . buyza_settings_redirect_with_notice($redirectTo, $notice));
exit();
