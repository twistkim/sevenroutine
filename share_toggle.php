<?php
// share_toggle.php
require_once __DIR__ . '/auth.php';
require_login();
$user = current_user();

require_once __DIR__ . '/init.php'; // $pdo

function is_valid_date($s){
  $d = DateTime::createFromFormat('Y-m-d', $s);
  return $d && $d->format('Y-m-d') === $s;
}

$action = $_POST['action'] ?? '';
$date   = $_POST['date'] ?? '';

if (!in_array($action, ['on','off'], true) || !is_valid_date($date)) {
  http_response_code(400);
  exit('bad request');
}

$stmt = $pdo->prepare("SELECT id, share_token FROM routines WHERE user_id = ? AND date = ?");
$stmt->execute([$user['id'], $date]);
$row = $stmt->fetch();

if (!$row) {
  http_response_code(404);
  exit('no routine');
}

if ($action === 'on') {
  if (empty($row['share_token'])) {
    $token = bin2hex(random_bytes(16)); // 32자 토큰
    $u = $pdo->prepare("UPDATE routines SET share_token = ?, share_created_at = NOW() WHERE id = ?");
    $u->execute([$token, $row['id']]);
  }
  echo 'ok';
  exit;
}

if ($action === 'off') {
  $u = $pdo->prepare("UPDATE routines SET share_token = NULL, share_created_at = NULL WHERE id = ?");
  $u->execute([$row['id']]);
  echo 'ok';
  exit;
}