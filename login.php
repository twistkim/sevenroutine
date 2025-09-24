<?php
// login.php
require_once __DIR__ . '/init.php';

if (!empty($_SESSION['user'])) {
  header('Location: dashboard.php');
  exit;
}

$errors = [];
$username = $_POST['username'] ?? '';
$password = $_POST['password'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  // CSRF 검사
  if (!check_csrf($_POST['csrf'] ?? '')) {
    $errors[] = '잘못된 요청입니다. (CSRF)';
  }

  if ($username === '') $errors[] = '아이디를 입력하세요.';
  if ($password === '') $errors[] = '비밀번호를 입력하세요.';

  if (!$errors) {
    $stmt = $pdo->prepare("SELECT id, username, password, name, is_admin FROM users WHERE username = ?");
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password'])) {
      $errors[] = '아이디 또는 비밀번호가 올바르지 않습니다.';
    } else {
      // 로그인 성공 → 세션 저장
      $_SESSION['user'] = [
        'id'       => (int)$user['id'],
        'username' => $user['username'],
        'name'     => $user['name'],
        'is_admin' => (int)$user['is_admin'],
      ];
      // (선택) 마지막 로그인 기록
      try {
        $pdo->prepare("UPDATE users SET updated_at = NOW() WHERE id = ?")->execute([$user['id']]);
      } catch (Throwable $e) {}
      // 이동
      header('Location: dashboard.php');
      exit;
    }
  }
}
?>
<!DOCTYPE html>
<html lang="ko">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>로그인 - 7-Routine Planner</title>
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
        <h2 class="text-2xl font-bold text-center text-gray-800 mb-6">로그인</h2>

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

        <form class="space-y-4" method="post" action="login.php" novalidate>
          <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrf_token()) ?>">

          <div>
            <label for="login-id" class="block text-sm font-medium text-gray-700 mb-1">아이디</label>
            <input
              id="login-id" name="username" type="text" required
              value="<?= htmlspecialchars($username) ?>"
              placeholder="아이디를 입력하세요"
              class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 transition-shadow"
            />
          </div>

          <div>
            <label for="login-password" class="block text-sm font-medium text-gray-700 mb-1">비밀번호</label>
            <input
              id="login-password" name="password" type="password" required
              placeholder="비밀번호를 입력하세요"
              class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 transition-shadow"
            />
          </div>

          <div class="pt-2">
            <button type="submit" class="w-full font-bold py-3 px-4 rounded-lg focus:outline-none focus:ring-2 focus:ring-offset-2 transition-transform transform hover:scale-105 disabled:opacity-50 disabled:cursor-not-allowed bg-blue-600 text-white hover:bg-blue-700 focus:ring-blue-500">
              로그인
            </button>
          </div>
        </form>

        <div class="mt-6 text-center">
          <a href="signup.php" class="text-sm text-blue-600 hover:underline">계정이 없으신가요? 회원가입</a>
        </div>
      </div>
    </div>
  </div>
</body>
</html>