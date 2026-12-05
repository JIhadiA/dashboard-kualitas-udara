<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: login.php');
        exit;
    }
}

function requireAdmin() {
    requireLogin();
    if (($_SESSION['role'] ?? '') !== 'admin') {
        header('Location: dashboard.php');
        exit;
    }
}

function currentUser() {
    return [
        'id'       => $_SESSION['user_id']  ?? null,
        'username' => $_SESSION['username'] ?? '',
        'nama'     => $_SESSION['nama']     ?? '',
        'role'     => $_SESSION['role']     ?? '',
    ];
}

function isAdmin() {
    return ($_SESSION['role'] ?? '') === 'admin';
}