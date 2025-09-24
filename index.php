<?php
// index.php
require_once __DIR__ . '/auth.php';  // 여기서 session_start 포함

if (!empty($_SESSION['user'])) {
    header('Location: dashboard.php');
} else {
    header('Location: login.php');
}
exit;