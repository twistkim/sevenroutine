<?php
// routine_new.php
require_once __DIR__ . '/auth.php';
require_login();
$user = current_user();

require_once __DIR__ . '/init.php'; // session, csrf, $pdo

$errors = [];
$success = null;

/** 날짜 결정: POST 우선, 없으면 GET, 없으면 오늘 */
function ymd($dt) { return (new DateTime($dt))->format('Y-m-d'); }
$today = ymd('now');
$dateParam = $_POST['date'] ?? $_GET['date'] ?? $today;

/** 날짜 유효성(YYYY-MM-DD) */
function is_valid_date($s) {
  $d = DateTime::createFromFormat('Y-m-d', $s);
  return $d && $d->format('Y-m-d') === $s;
}
if (!is_valid_date($dateParam)) {
  $dateParam = $today;
}

/** 기존 데이터 로드 */
function loadRoutine($pdo, $uid, $date) {
  $stmt = $pdo->prepare("SELECT * FROM routines WHERE user_id = ? AND date = ?");
  $stmt->execute([$uid, $date]);
  return $stmt->fetch() ?: null;
}

/** 기본 값 세팅 (GET 초기 로드 시) */
$data = loadRoutine($pdo, $user['id'], $dateParam) ?: [
  'monthly_goal' => '',
  'daily_goal'   => '',
  'routine_1' => '', 'routine_2' => '', 'routine_3' => '',
  'routine_4' => '', 'routine_5' => '', 'routine_6' => '', 'routine_7' => '',
];

/** POST 처리: 저장/수정 */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  // CSRF
  if (!check_csrf($_POST['csrf'] ?? '')) {
    $errors[] = '잘못된 요청입니다. (CSRF)';
  }

  // 입력값 수집/정리
  $dateInput     = trim($_POST['date'] ?? '');
  $monthly_goal  = trim($_POST['monthly_goal'] ?? '');
  $daily_goal    = trim($_POST['daily_goal'] ?? '');
  $routine_1     = trim($_POST['routine_1'] ?? '');
  $routine_2     = trim($_POST['routine_2'] ?? '');
  $routine_3     = trim($_POST['routine_3'] ?? '');
  $routine_4     = trim($_POST['routine_4'] ?? '');
  $routine_5     = trim($_POST['routine_5'] ?? '');
  $routine_6     = trim($_POST['routine_6'] ?? '');
  $routine_7     = trim($_POST['routine_7'] ?? '');

  if ($dateInput === '' || !is_valid_date($dateInput)) {
    $errors[] = '날짜를 올바르게 선택하세요.';
  }

  if (!$errors) {
    // INSERT ... ON DUPLICATE KEY UPDATE (user_id, date 유니크 조건 필요)
    $sql = "
      INSERT INTO routines
        (user_id, date, monthly_goal, daily_goal,
         routine_1, routine_2, routine_3, routine_4, routine_5, routine_6, routine_7,
         created_at, updated_at)
      VALUES
        (:uid, :date, :monthly_goal, :daily_goal,
         :r1, :r2, :r3, :r4, :r5, :r6, :r7,
         NOW(), NOW())
      ON DUPLICATE KEY UPDATE
        monthly_goal = VALUES(monthly_goal),
        daily_goal   = VALUES(daily_goal),
        routine_1    = VALUES(routine_1),
        routine_2    = VALUES(routine_2),
        routine_3    = VALUES(routine_3),
        routine_4    = VALUES(routine_4),
        routine_5    = VALUES(routine_5),
        routine_6    = VALUES(routine_6),
        routine_7    = VALUES(routine_7),
        updated_at   = NOW()
    ";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
      ':uid'          => $user['id'],
      ':date'         => $dateInput,
      ':monthly_goal' => $monthly_goal,
      ':daily_goal'   => $daily_goal,
      ':r1' => $routine_1, ':r2' => $routine_2, ':r3' => $routine_3,
      ':r4' => $routine_4, ':r5' => $routine_5, ':r6' => $routine_6, ':r7' => $routine_7,
    ]);

    // 저장 후 리다이렉트(새로고침 중복 제출 방지)
    flash('success', '저장되었습니다.');
    header('Location: routine_new.php?date=' . urlencode($dateInput));
    exit;
  }

  // 에러가 있으면 폼에 사용자가 방금 입력한 값 유지
  $data = [
    'monthly_goal' => $monthly_goal,
    'daily_goal'   => $daily_goal,
    'routine_1' => $routine_1, 'routine_2' => $routine_2, 'routine_3' => $routine_3,
    'routine_4' => $routine_4, 'routine_5' => $routine_5, 'routine_6' => $routine_6, 'routine_7' => $routine_7,
  ];
  $dateParam = $dateInput ?: $dateParam;
}

$success = flash('success');
?>
<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>7루틴 작성하기 - 7-Routine Planner</title>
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
        <div class="bg-white rounded-xl shadow-lg p-6 sm:p-8 max-w-4xl mx-auto">
            <h2 class="text-3xl font-bold text-gray-800 mb-8 border-b pb-4">7루틴 작성하기</h2>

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

            <form method="post" action="routine_new.php" class="space-y-8" novalidate>
                <input type="hidden" name="csrf" value="<?= htmlspecialchars(csrf_token()) ?>">

                <!-- Section 1: Date and Monthly Goal -->
                <div class="mb-8 p-6 bg-gray-50 rounded-lg">
                    <h3 class="text-2xl font-semibold text-gray-700 mb-4">Section 1: 목표 설정</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label for="routine-date" class="block text-lg font-semibold text-gray-700 mb-2">날짜</label>
                            <input
                                id="routine-date" name="date" type="date"
                                value="<?= htmlspecialchars($dateParam) ?>"
                                class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                            />
                            <p class="text-xs text-gray-500 mt-1">날짜를 바꾸면 해당 날짜의 기존 내용이 자동으로 불러와집니다.</p>
                        </div>
                        <div>
                            <label for="monthly-goal" class="block text-lg font-semibold text-gray-700 mb-2">이달의 목표</label>
                            <input
                                id="monthly-goal" name="monthly_goal" type="text"
                                value="<?= htmlspecialchars($data['monthly_goal']) ?>"
                                class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                                placeholder="이번 달 목표를 입력하세요..."
                            />
                        </div>
                    </div>
                </div>

                <!-- Section 2: 7 Routines -->
                <div class="mb-8 p-6 bg-blue-50 rounded-lg">
                    <h3 class="text-2xl font-semibold text-gray-700 mb-4">Section 2: 7루틴</h3>
                    <div class="space-y-6">
                        <?php
                        $labels = [
                          1 => '꿈 가꾸기', 2 => '미팅 참석', 3 => '콘텐츠 학습',
                          4 => '암웨이 마트 애용하기', 5 => '사업설명',
                          6 => '사업 설장하기', 7 => '자기 브랜드 만들기'
                        ];
                        for ($i=1; $i<=7; $i++):
                          $field = "routine_{$i}";
                        ?>
                          <div>
                              <label class="block text-lg font-semibold text-gray-700 mb-2"><?= $i ?>루틴 - <?= htmlspecialchars($labels[$i]) ?></label>
                              <textarea
                                name="<?= $field ?>" rows="5"
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 transition-shadow"
                                placeholder="내용을 입력하세요..."
                              ><?= htmlspecialchars($data[$field]) ?></textarea>
                          </div>
                        <?php endfor; ?>
                    </div>
                </div>

                <!-- Section 3: Daily Goal -->
                <div class="mb-8 p-6 bg-green-50 rounded-lg">
                    <h3 class="text-2xl font-semibold text-gray-700 mb-4">Section 3: 일일 계획</h3>
                    <div>
                        <label for="daily-goal" class="block text-lg font-semibold text-gray-700 mb-2">오늘의 목표와 계획</label>
                        <textarea
                          id="daily-goal" name="daily_goal" rows="4"
                          class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                          placeholder="오늘의 목표와 계획을 상세히 적어보세요..."
                        ><?= htmlspecialchars($data['daily_goal']) ?></textarea>
                    </div>
                </div>

                <div class="mt-8 text-center">
                    <button type="submit"
                            class="max-w-xs text-lg py-3 w-full font-bold px-4 rounded-lg focus:outline-none focus:ring-2 focus:ring-offset-2 transition-transform transform hover:scale-105 disabled:opacity-50 disabled:cursor-not-allowed bg-blue-600 text-white hover:bg-blue-700 focus:ring-blue-500">
                        작성 완료
                    </button>
                </div>
            </form>
        </div>
    </main>

    <!-- 날짜 변경 시 해당 날짜로 새로고침하여 기존 내용 불러오기 -->
    <script>
      const dateInput = document.getElementById('routine-date');
      dateInput.addEventListener('change', () => {
        const d = dateInput.value;
        if (d) {
          const url = new URL(window.location.href);
          url.searchParams.set('date', d);
          window.location.href = url.toString();
        }
      });
    </script>
</body>
</html>