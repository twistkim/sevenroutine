<?php
// init.php
session_start();
require_once __DIR__ . '/config.php';

/** CSRF 토큰 생성/검증 */
function csrf_token() {
  if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
  }
  return $_SESSION['csrf_token'];
}
function check_csrf($token) {
  return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token ?? '');
}

/** 플래시 메시지 */
function flash($key, $msg = null) {
  if ($msg !== null) { $_SESSION['flash'][$key] = $msg; return; }
  if (!empty($_SESSION['flash'][$key])) {
    $m = $_SESSION['flash'][$key];
    unset($_SESSION['flash'][$key]);
    return $m;
  }
  return null;
}

/** 유효성 */
function valid_username($u) {
  // 영문/숫자/밑줄, 3~20자
  return (bool)preg_match('/^[A-Za-z0-9_]{3,20}$/', $u);
}
function valid_password($p) {
  return mb_strlen($p) >= 6;
}