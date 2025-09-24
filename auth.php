<?php
// auth.php
require_once __DIR__ . '/init.php';

function require_login() {
  if (empty($_SESSION['user'])) {
    flash('success', '로그인이 필요합니다.');
    header('Location: login.php');
    exit;
  }
}

function current_user() {
  return $_SESSION['user'] ?? null;
}

function is_admin() {
  return !empty($_SESSION['user']) && !empty($_SESSION['user']['is_admin']);
}