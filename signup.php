<?php
ob_start(); // 헤더 전 출력 방지
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/php_error.log');
error_reporting(E_ALL);

require_once __DIR__ . '/init.php'; // session_start 포함 (반드시 상단)

$errors = [];
$name = $_POST['name'] ?? '';
$username = $_POST['username'] ?? '';
$password = $_POST['password'] ?? '';
$confirm = $_POST['confirm'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  // CSRF
  if (!check_csrf($_POST['csrf'] ?? '')) {
    $errors[] = '잘못된 요청입니다. (CSRF)';
  }

  // 필수값
  if ($name === '')     $errors[] = '이름을 입력하세요.';
  if ($username === '') $errors[] = '아이디를 입력하세요.';
  if ($password === '') $errors[] = '비밀번호를 입력하세요.';
  if ($confirm === '')  $errors[] = '비밀번호 확인을 입력하세요.';

  // 형식 검증
  if ($username && !valid_username($username)) {
    $errors[] = '아이디는 영문/숫자/밑줄 3~20자만 가능합니다.';
  }
  if ($password && !valid_password($password)) {
    $errors[] = '비밀번호는 6자 이상이어야 합니다.';
  }
  if ($password && $confirm && $password !== $confirm) {
    $errors[] = '비밀번호가 일치하지 않습니다.';
  }

  // 중복검사
  if (!$errors) {
    $stmt = $pdo->prepare("SELECT 1 FROM users WHERE username = ?");
    $stmt->execute([$username]);
    if ($stmt->fetch()) {
      $errors[] = '이미 존재하는 아이디입니다.';
    }
  }

  // 통과 → 저장
  if (!$errors) {
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("
      INSERT INTO users (username, password, name, is_admin, created_at, updated_at)
      VALUES (?, ?, ?, 0, NOW(), NOW())
    ");
    $stmt->execute([$username, $hash, $name]);

    // 저장 검증(선택): 방금 가입한 사용자 존재 확인 및 자동 로그인
    $check = $pdo->prepare("SELECT id, username, name, is_admin FROM users WHERE username = ?");
    $check->execute([$username]);
    if ($row = $check->fetch()) {
      // 자동 로그인 세션 설정
      $_SESSION['user'] = [
        'id'       => (int)$row['id'],
        'username' => $row['username'],
        'name'     => $row['name'],
        'is_admin' => (int)$row['is_admin'],
      ];
      flash('success', '회원가입이 완료되었습니다. 환영합니다!');
      header('Location: dashboard.php');
      exit;
    } else {
      $errors[] = '저장 확인 중 오류가 발생했습니다. 다시 시도해주세요.';
    }
  }
}

// 화면 출력
?>
<!DOCTYPE html>
<html lang="ko">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>회원가입 - 7-Routine Planner</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body>
  <div class="min-h-screen flex items-center justify-center bg-gradient-to-br from-blue-500 to-indigo-600 p-4">
    <div class="w-full max-w-md">
      <div class="text-center mb-8">
        <h1 class="text-4xl font-bold text-white">7-Routine Planner</h1>
        <p class="text-blue-100 mt-2">당신의 성공적인 하루를 계획하고 실천하세요.</p>
      </div>

      <div class="bg-white rounded-xl shadow-lg p-6 sm:p-8">
        <h2 class="text-2xl font-bold text-center text-gray-800 mb-6">회원가입</h2>

        <?php if ($msg = flash('success')): ?>
          <p class="mb-4 text-green-600 text-sm"><?= htmlspecialchars($msg) ?></p>
        <?php endif; ?>

        <?php if ($errors): ?>
          <div class="mb-4 p-3 rounded bg-red-50 border border-red-200">
            <?php foreach ($errors as $e): ?>
              <p class="text-red-600 text-sm">• <?= htmlspecialchars($e) ?></p>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>

        <form class="space-y-4" method="post" action="signup.php" novalidate>
          <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrf_token()) ?>">

          <div>
            <label for="signup-name" class="block text-sm font-medium text-gray-700 mb-1">이름</label>
            <input
              id="signup-name" name="name" type="text" required
              value="<?= htmlspecialchars($name) ?>"
              placeholder="이름을 입력하세요"
              class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 transition-shadow"
            />
          </div>

          <div>
            <label for="signup-id" class="block text-sm font-medium text-gray-700 mb-1">아이디</label>
            <input
              id="signup-id" name="username" type="text" required
              value="<?= htmlspecialchars($username) ?>"
              placeholder="사용할 아이디를 입력하세요"
              class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 transition-shadow"
            />
            <p class="text-xs text-gray-500 mt-1">영문/숫자/밑줄 3~20자</p>
          </div>

          <div>
            <label for="signup-password" class="block text-sm font-medium text-gray-700 mb-1">비밀번호</label>
            <input
              id="signup-password" name="password" type="password" required
              placeholder="비밀번호 (6자 이상)"
              class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 transition-shadow"
            />
          </div>

          <div>
            <label for="signup-confirm-password" class="block text-sm font-medium text-gray-700 mb-1">비밀번호 확인</label>
            <input
              id="signup-confirm-password" name="confirm" type="password" required
              placeholder="비밀번호를 다시 입력하세요"
              class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 transition-shadow"
            />
          </div>

          <div class="pt-2">
            <button type="submit" class="w-full font-bold py-3 px-4 rounded-lg focus:outline-none focus:ring-2 focus:ring-offset-2 transition-transform transform hover:scale-105 disabled:opacity-50 disabled:cursor-not-allowed bg-blue-600 text-white hover:bg-blue-700 focus:ring-blue-500">
              회원가입
            </button>
          </div>
        </form>

        <div class="mt-6 text-center">
          <a href="login.php" class="text-sm text-blue-600 hover:underline">이미 계정이 있으신가요? 로그인</a>
        </div>
      </div>
    </div>
  </div>
</body>
</html>