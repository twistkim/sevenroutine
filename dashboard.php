<?php
// dashboard.php
require_once __DIR__ . '/auth.php';
require_login();
$user = current_user();

require_once __DIR__ . '/config.php'; // $pdo 사용

// 간단 지표: 오늘 루틴 작성 여부, 내 파트너 수
$todayRoutine = null;
$partnerCount = 0;
$metricError  = null;

try {
    $today = (new DateTime('now'))->format('Y-m-d');

    // 오늘 루틴 존재?
    $stmt = $pdo->prepare("SELECT id FROM routines WHERE user_id = ? AND date = ?");
    $stmt->execute([$user['id'], $today]);
    $todayRoutine = $stmt->fetch();

    // 파트너 수 (다대다 관계: user_sponsors 기준)
    $stmt = $pdo->prepare("SELECT COUNT(*) AS cnt FROM user_sponsors WHERE sponsor_id = ?");
    $stmt->execute([$user['id']]);
    $partnerCount = (int)($stmt->fetch()['cnt'] ?? 0);
} catch (Throwable $e) {
    $metricError = $e->getMessage();
    // 실패해도 페이지는 계속 렌더링되도록 함
}
?>
<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>대시보드 - 7-Routine Planner</title>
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
        <div>
            <div class="mb-8">
                <h1 class="text-4xl font-bold text-gray-800">환영합니다, <?= htmlspecialchars($user['name']) ?>님!</h1>
                <p class="text-gray-600 mt-2">오늘도 성공적인 하루를 만들어보세요.</p>

                <!-- 간단 지표 -->
                <div class="mt-4 flex flex-wrap gap-3">
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-sm
                                 <?= $todayRoutine ? 'bg-green-100 text-green-700' : 'bg-yellow-100 text-yellow-700' ?>">
                        <?= $todayRoutine ? '오늘 루틴 작성 완료' : '오늘 루틴 미작성' ?>
                    </span>
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-sm bg-blue-100 text-blue-700">
                        파트너 <?= number_format($partnerCount) ?>명
                    </span>
                    <?php if (is_admin()): ?>
                        <span class="inline-flex items-center px-3 py-1 rounded-full text-sm bg-purple-100 text-purple-700">
                            관리자 계정
                        </span>
                    <?php endif; ?>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
                <!-- 내 루틴 보기 -->
                <a href="my_routine.php"
                   class="bg-white rounded-xl shadow-lg p-6 sm:p-8 cursor-pointer transition-transform transform hover:-translate-y-2 hover:shadow-2xl flex flex-col justify-between">
                    <div>
                        <h3 class="text-2xl font-bold text-gray-800">내 루틴 보기</h3>
                        <p class="text-gray-600 mt-2">날짜별로 내 7루틴을 확인하고 공유하세요.</p>
                    </div>
                    <div class="mt-6 text-right">
                        <span class="text-blue-600 font-semibold">이동하기 &rarr;</span>
                    </div>
                </a>
                <!-- 7루틴 작성하기 -->
                <a href="routine_new.php"
                   class="bg-white rounded-xl shadow-lg p-6 sm:p-8 cursor-pointer transition-transform transform hover:-translate-y-2 hover:shadow-2xl flex flex-col justify-between">
                    <div>
                        <h3 class="text-2xl font-bold text-gray-800">7루틴 작성하기</h3>
                        <p class="text-gray-600 mt-2">오늘의 7루틴을 작성하고 하루를 계획하세요.</p>
                    </div>
                    <div class="mt-6 text-right">
                        <span class="text-blue-600 font-semibold">이동하기 &rarr;</span>
                    </div>
                </a>

                <!-- 스폰서 등록하기 -->
                <a href="sponsor.php"
                   class="bg-white rounded-xl shadow-lg p-6 sm:p-8 cursor-pointer transition-transform transform hover:-translate-y-2 hover:shadow-2xl flex flex-col justify-between">
                    <div>
                        <h3 class="text-2xl font-bold text-gray-800">스폰서 등록하기</h3>
                        <p class="text-gray-600 mt-2">나의 스폰서를 등록하거나 변경합니다.</p>
                    </div>
                    <div class="mt-6 text-right">
                        <span class="text-blue-600 font-semibold">이동하기 &rarr;</span>
                    </div>
                </a>

                <!-- 파트너 7루틴 확인 -->
                <a href="partners.php"
                   class="bg-white rounded-xl shadow-lg p-6 sm:p-8 cursor-pointer transition-transform transform hover:-translate-y-2 hover:shadow-2xl flex flex-col justify-between">
                    <div>
                        <h3 class="text-2xl font-bold text-gray-800">파트너 7루틴 확인</h3>
                        <p class="text-gray-600 mt-2">나의 파트너들의 7루틴을 확인하고 응원해주세요.</p>
                    </div>
                    <div class="mt-6 text-right">
                        <span class="text-blue-600 font-semibold">이동하기 &rarr;</span>
                    </div>
                </a>

                <!-- 관리자 메뉴 (관리자만 노출) -->
                <?php if (is_admin()): ?>
                <a href="admin_users.php"
                   class="bg-white rounded-xl shadow-lg p-6 sm:p-8 cursor-pointer transition-transform transform hover:-translate-y-2 hover:shadow-2xl flex flex-col justify-between">
                    <div>
                        <h3 class="text-2xl font-bold text-gray-800">관리자: 사용자/루틴 관리</h3>
                        <p class="text-gray-600 mt-2">전체 데이터 조회/수정/삭제</p>
                    </div>
                    <div class="mt-6 text-right">
                        <span class="text-blue-600 font-semibold">이동하기 &rarr;</span>
                    </div>
                </a>
                <?php endif; ?>
            </div>
        </div>
    </main>
</body>
</html>