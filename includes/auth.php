<?php
/**
 * Authentication helpers
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']) && isset($_SESSION['role']);
}

function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: ' . APP_URL . '/index.php');
        exit;
    }
}

function requireAdmin() {
    requireLogin();
    if ($_SESSION['role'] !== 'admin') {
        header('Location: ' . APP_URL . '/officer/dashboard.php');
        exit;
    }
}

function requireOfficer() {
    requireLogin();
    if ($_SESSION['role'] !== 'officer') {
        header('Location: ' . APP_URL . '/admin/dashboard.php');
        exit;
    }
}

function currentUser() {
    return [
        'id' => $_SESSION['user_id'] ?? null,
        'username' => $_SESSION['username'] ?? null,
        'full_name' => $_SESSION['full_name'] ?? null,
        'role' => $_SESSION['role'] ?? null,
    ];
}
function requireApplicant() {
    requireLogin();
    if ($_SESSION['role'] !== 'applicant') {
        header('Location: ' . APP_URL . '/index.php');
        exit;
    }
}
