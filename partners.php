<?php
// partners.php
require_once __DIR__ . '/auth.php';
require_login();
$user = current_user();

require_once __DIR__ . '/init.php'; // $pdo, csrf, session

// 오늘 날짜 기본값
$today = (new DateTime('now'))->format('Y-m-d');

// 내 파트너 목록 조회 (내가 스폰서인 사용자들)
$partnerStmt = $pdo->prepare("
  SELECT u.id, u.username, u.name
  FROM user_sponsors us
  JOIN users u ON us.user_id = u.id
  WHERE us.sponsor_id = ?
  ORDER BY u.name, u.username
");
$partnerStmt->execute([$user['id']]);
$partners = $partnerStmt->fetchAll();

// 파라미터 (선택된 파트너/날짜)
$selectedUsername = $_GET['partner'] ?? ($partners[0]['username'] ?? null);
$selectedDate     = $_GET['date']    ?? $today;

// 유효한 날짜 형식인지 검사
function is_valid_date($s) {
  $d = DateTime::createFromFormat('Y-m-d', $s);
  return $d && $d->format('Y-m-d') === $s;
}
if (!is_valid_date($selectedDate)) {
  $selectedDate = $today;
}

// username으로 파트너 정보 가져오기
$selectedPartner = null;
if ($selectedUsername) {
  $getUser = $pdo->prepare("SELECT id, username, name FROM users WHERE username = ?");
  $getUser->execute([$selectedUsername]);
  $selectedPartner = $getUser->fetch();
}

// 접근 권한 확인: 내가 스폰서이거나, 내가 관리자
$hasPermission = false;
if ($selectedPartner) {
  if (is_admin()) {
    $hasPermission = true;
  } else {
    $chk = $pdo->prepare("SELECT 1 FROM user_sponsors WHERE user_id = ? AND sponsor_id = ?");
    $chk->execute([$selectedPartner['id'], $user['id']]);
    $hasPermission = (bool)$chk->fetch();
  }
}

// 선택된 파트너의 해당 날짜 루틴 조회
$routine = null;
if ($selectedPartner && $hasPermission) {
  $rStmt = $pdo->prepare("SELECT * FROM routines WHERE user_id = ? AND date = ?");
  $rStmt->execute([$selectedPartner['id'], $selectedDate]);
  $routine = $rStmt->fetch();
}

// 라벨
$labels = [
  1 => '꿈 가꾸기', 2 => '미팅 참석', 3 => '콘텐츠 학습',
  4 => '암웨이 마트 애용하기', 5 => '사업설명',
  6 => '사업 설장하기', 7 => '자기 브랜드 만들기'
];
?>
<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>파트너 루틴 확인 - 7-Routine Planner</title>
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
    <main class="container mx-auto p-4 sm:p-6 lg:px-8">
        <div class="bg-white rounded-xl shadow-lg p-6 sm:p-8 max-w-6xl mx-auto">
            <h2 class="text-3xl font-bold text-gray-800 mb-6 border-b pb-4">파트너 7루틴 확인하기</h2>

            <div class="grid md:grid-cols-12 gap-8">
                <!-- Partner List -->
                <div class="md:col-span-4 lg:col-span-3">
                    <h3 class="text-xl font-semibold text-gray-700 mb-3">파트너 목록</h3>

                    <?php if (!$partners): ?>
                      <p class="text-gray-500">아직 나를 스폰서로 등록한 파트너가 없습니다.</p>
                    <?php else: ?>
                      <ul class="space-y-2">
                        <?php foreach ($partners as $p): 
                          $active = ($p['username'] === $selectedUsername);
                          $link = 'partners.php?partner=' . urlencode($p['username']) . '&date=' . urlencode($selectedDate);
                        ?>
                          <li>
                            <a href="<?= htmlspecialchars($link) ?>"
                               class="block w-full text-left p-3 rounded-lg transition-colors <?= $active
                                 ? 'bg-blue-600 text-white shadow-md'
                                 : 'bg-gray-100 hover:bg-blue-100 text-gray-800' ?>">
                              <span class="font-bold"><?= htmlspecialchars($p['name']) ?></span>
                              <span class="block text-sm <?= $active ? 'text-blue-200' : 'text-gray-500' ?>">
                                <?= htmlspecialchars($p['username']) ?>
                              </span>
                            </a>
                          </li>
                        <?php endforeach; ?>
                      </ul>
                    <?php endif; ?>
                </div>

                <!-- Routine Details -->
                <div class="md:col-span-8 lg:col-span-9">
                    <?php if ($selectedPartner && $hasPermission): ?>
                      <div>
                          <div class="mb-6">
                              <label for="routine-date-select" class="block text-sm font-medium text-gray-700 mb-1">날짜 선택</label>
                              <input id="routine-date-select" type="date"
                                     value="<?= htmlspecialchars($selectedDate) ?>"
                                     class="w-full max-w-xs px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500" />
                          </div>

                          <?php if ($routine): ?>
                            <!-- Routine View -->
                            <div>
                                <h4 class="text-2xl font-bold text-gray-800 mb-4">
                                  <?= htmlspecialchars($selectedDate) ?> 루틴 — 
                                  <?= htmlspecialchars($selectedPartner['name']) ?> (<?= htmlspecialchars($selectedPartner['username']) ?>)
                                </h4>
                                <div class="space-y-4">
                                  <?php for ($i=1; $i<=7; $i++): $field = "routine_{$i}"; ?>
                                    <div class="p-4 bg-gray-50 rounded-lg border">
                                      <p class="font-semibold text-gray-700"><?= $i ?>루틴 - <?= htmlspecialchars($labels[$i]) ?></p>
                                      <p class="text-gray-600 whitespace-pre-wrap mt-1">
                                        <?= nl2br(htmlspecialchars($routine[$field] ?: '내용 없음')) ?>
                                      </p>
                                    </div>
                                  <?php endfor; ?>

                                  <div class="p-4 bg-yellow-50 rounded-lg border border-yellow-200">
                                    <p class="font-semibold text-yellow-800">이달의 목표</p>
                                    <p class="text-yellow-700 whitespace-pre-wrap mt-1">
                                      <?= nl2br(htmlspecialchars($routine['monthly_goal'] ?: '내용 없음')) ?>
                                    </p>
                                  </div>
                                  <div class="p-4 bg-green-50 rounded-lg border border-green-200">
                                    <p class="font-semibold text-green-800">오늘의 목표와 계획</p>
                                    <p class="text-green-700 whitespace-pre-wrap mt-1">
                                      <?= nl2br(htmlspecialchars($routine['daily_goal'] ?: '내용 없음')) ?>
                                    </p>
                                  </div>
                                </div>
                            </div>
                          <?php else: ?>
                            <!-- No Routine Data View -->
                            <div class="text-center py-16 bg-gray-50 rounded-lg border">
                                <p class="text-gray-500">
                                  <?= htmlspecialchars($selectedPartner['name']) ?>님의 선택된 날짜(<?= htmlspecialchars($selectedDate) ?>)에 작성된 루틴이 없습니다.
                                </p>
                            </div>
                          <?php endif; ?>
                      </div>
                    <?php elseif ($selectedPartner && !$hasPermission): ?>
                      <div class="text-center py-16 bg-red-50 rounded-lg border border-red-200">
                        <p class="text-red-600">이 파트너의 루틴을 볼 권한이 없습니다.</p>
                      </div>
                    <?php else: ?>
                      <div class="text-center py-16 bg-gray-50 rounded-lg border">
                        <p class="text-gray-500">왼쪽에서 파트너를 선택하세요.</p>
                      </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </main>

    <!-- 날짜 변경 시 파라미터로 재요청 -->
    <script>
      const dateInput = document.getElementById('routine-date-select');
      if (dateInput) {
        dateInput.addEventListener('change', () => {
          const d = dateInput.value;
          const url = new URL(window.location.href);
          url.searchParams.set('date', d);
          window.location.href = url.toString();
        });
      }
    </script>
</body>
</html>