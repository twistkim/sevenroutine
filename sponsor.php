<?php
// sponsor.php
require_once __DIR__ . '/auth.php';
require_login();
$user = current_user();

require_once __DIR__ . '/init.php'; // session, csrf, $pdo

$errors = [];
$success = null;
$fatalMsg = null;

/** 현재 스폰서 목록 조회 (다대다: user_sponsors 기준) */
function get_current_sponsors(PDO $pdo, int $userId): array {
  $sql = "SELECT s.id, s.username, s.name
          FROM user_sponsors us
          JOIN users s ON us.sponsor_id = s.id
          WHERE us.user_id = ?
          ORDER BY s.name, s.username";
  $stmt = $pdo->prepare($sql);
  $stmt->execute([$userId]);
  return $stmt->fetchAll() ?: [];
}

try {
  $currentSponsors = get_current_sponsors($pdo, $user['id']);

  if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF
    if (!check_csrf($_POST['csrf'] ?? '')) {
      $errors[] = '잘못된 요청입니다. (CSRF)';
    }

    $sponsorUsername = trim($_POST['sponsor_username'] ?? '');

    if ($sponsorUsername === '') {
      $errors[] = '스폰서 아이디를 입력하세요.';
    } else {
      // 자기 자신 금지
      if (strcasecmp($sponsorUsername, $user['username']) === 0) {
        $errors[] = '자기 자신을 스폰서로 등록할 수 없습니다.';
      }
    }

    // 아이디 존재 확인 + 관계 추가
    if (!$errors) {
      $stmt = $pdo->prepare("SELECT id, username, name FROM users WHERE username = ?");
      $stmt->execute([$sponsorUsername]);
      $sponsor = $stmt->fetch();
      if (!$sponsor) {
        $errors[] = '존재하지 않는 스폰서 아이디입니다.';
      } else {
        // 이미 등록되어 있는지 확인
        $chk = $pdo->prepare("SELECT 1 FROM user_sponsors WHERE user_id = ? AND sponsor_id = ?");
        $chk->execute([$user['id'], $sponsor['id']]);
        if ($chk->fetch()) {
          $errors[] = "이미 등록된 스폰서입니다. ({$sponsor['name']} - {$sponsor['username']})";
        } else {
          // 등록 (다대다 관계)
          $ins = $pdo->prepare("INSERT INTO user_sponsors (user_id, sponsor_id, created_at) VALUES (?, ?, NOW())");
          $ins->execute([$user['id'], $sponsor['id']]);

          // 성공 메시지 + 새로고침 (중복 제출 방지)
          flash('success', "스폰서({$sponsor['name']} - {$sponsor['username']})가 성공적으로 등록되었습니다.");
          header('Location: sponsor.php');
          exit;
        }
      }
    }

    // 에러가 있으면 최신 스폰서 목록을 다시 가져옴
    $currentSponsors = get_current_sponsors($pdo, $user['id']);
  }
} catch (Throwable $e) {
  // DB/스키마 문제로 500이 나지 않도록 방어
  $fatalMsg = $e->getMessage();
  $currentSponsors = [];
}

$success = flash('success');
?>
<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>스폰서 등록 - 7-Routine Planner</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100">
    <!-- Header -->
    <header class="bg-white shadow-md">
        <div class="container mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center py-4">
                <a href="dashboard.php" class="text-2xl font-bold text-blue-600 cursor-pointer">
                    7-Routine Planner
                </a>
                <div class="flex items-center space-x-4">
                    <span class="text-gray-700 hidden sm:block">
                        환영합니다, <span class="font-semibold"><?= htmlspecialchars($user['name']) ?></span>님
                    </span>
                    <a href="logout.php"
                       class="px-4 py-2 text-sm font-medium text-white bg-red-500 rounded-lg hover:bg-red-600 focus:outline-none focus:ring-2 focus:ring-red-500 focus:ring-offset-2">
                        로그아웃
                    </a>
                </div>
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <main class="container mx-auto p-4 sm:p-6 lg:p-8">
        <div class="bg-white rounded-xl shadow-lg p-6 sm:p-8 max-w-lg mx-auto">
            <h2 class="text-3xl font-bold text-gray-800 mb-4">스폰서 등록하기</h2>

            <?php if ($success): ?>
              <div class="mb-6 p-3 rounded bg-green-50 border border-green-200 text-green-700 text-sm">
                <?= htmlspecialchars($success) ?>
              </div>
            <?php endif; ?>

            <?php if ($errors): ?>
              <div class="mb-6 p-3 rounded bg-red-50 border border-red-200">
                <?php foreach ($errors as $e): ?>
                  <p class="text-red-600 text-sm">• <?= htmlspecialchars($e) ?></p>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>

            <!-- Current Sponsors Info -->
            <div class="bg-blue-100 border-l-4 border-blue-500 text-blue-700 p-4 rounded-md">
                <p class="font-bold">현재 등록된 스폰서</p>
                <?php if ($fatalMsg): ?>
                  <p class="text-red-700 mt-1">스폰서 정보를 불러오지 못했습니다: <?= htmlspecialchars($fatalMsg) ?></p>
                <?php else: ?>
                  <?php if (!empty($currentSponsors)): ?>
                    <ul class="mt-2 list-disc list-inside space-y-1">
                      <?php foreach ($currentSponsors as $sp): ?>
                        <li><?= htmlspecialchars($sp['name']) ?> (<?= htmlspecialchars($sp['username']) ?>)</li>
                      <?php endforeach; ?>
                    </ul>
                  <?php else: ?>
                    <p class="text-gray-700">아직 등록된 스폰서가 없습니다.</p>
                  <?php endif; ?>
                <?php endif; ?>
            </div>

            <!-- Change Sponsor -->
            <form class="mt-8" method="post" action="sponsor.php" novalidate>
                <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrf_token()) ?>">
                <label for="sponsorId" class="block text-lg font-semibold text-gray-700 mb-2">
                    스폰서 변경하기
                </label>
                <div class="flex flex-col sm:flex-row gap-2">
                    <input
                        id="sponsorId" name="sponsor_username" type="text"
                        placeholder="스폰서 아이디"
                        class="flex-grow w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 transition-shadow"
                        required
                    />
                    <button
                        class="sm:w-auto w-full font-bold py-3 px-4 rounded-lg focus:outline-none focus:ring-2 focus:ring-offset-2 transition-transform transform hover:scale-105 disabled:opacity-50 disabled:cursor-not-allowed bg-blue-600 text-white hover:bg-blue-700 focus:ring-blue-500">
                        등록
                    </button>
                </div>
                <p class="text-xs text-gray-500 mt-2">
                  * 스폰서 아이디는 기존에 가입되어 있는 사용자 아이디여야 합니다.<br>
                  * 여러 명의 스폰서를 등록할 수 있습니다.
                </p>
            </form>

            <!-- (선택) 스폰서 해제 기능이 필요하다면 주석 해제 -->
            <!--
            <form class="mt-4" method="post" action="sponsor_unset.php">
              <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrf_token()) ?>">
              <button class="text-sm text-gray-600 hover:underline">스폰서 해제</button>
            </form>
            -->
        </div>
    </main>
</body>
</html>