<?php
// routine_public.php
require_once __DIR__ . '/config.php'; // $pdo만 필요(로그인 X)

$token = $_GET['t'] ?? '';
if (!preg_match('/^[a-f0-9]{32}$/i', $token)) {
  http_response_code(400);
  exit('invalid token');
}

$stmt = $pdo->prepare("
  SELECT r.*, u.name, u.username
  FROM routines r
  JOIN users u ON r.user_id = u.id
  WHERE r.share_token = ?
");
$stmt->execute([$token]);
$r = $stmt->fetch();
if (!$r) {
  http_response_code(404);
  exit('not found');
}

$labels = [1=>'꿈 가꾸기',2=>'미팅 참석',3=>'콘텐츠 학습',4=>'암웨이 마트 애용하기',5=>'사업설명',6=>'사업 설장하기',7=>'자기 브랜드 만들기'];
$title = "{$r['name']}님의 {$r['date']} 7루틴";
$desc  = trim(($r['monthly_goal'] ? "이달의 목표: {$r['monthly_goal']}\n" : '') . ($r['daily_goal'] ? "오늘 계획: {$r['daily_goal']}" : ''));
$desc  = mb_substr($desc, 0, 200);
?>
<!DOCTYPE html>
<html lang="ko">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />
<title><?= htmlspecialchars($title) ?></title>
<meta property="og:title" content="<?= htmlspecialchars($title) ?>">
<meta property="og:description" content="<?= htmlspecialchars($desc) ?>">
<meta property="og:type" content="article">
<meta property="og:url" content="<?= htmlspecialchars(((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS']!=='off')?'https':'http').'://'.$_SERVER['HTTP_HOST'].$_SERVER['REQUEST_URI']) ?>">
<script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100">
  <main class="container mx-auto p-4 sm:p-6 lg:p-8 max-w-3xl">
    <div class="bg-white rounded-xl shadow p-6 sm:p-8">
      <h1 class="text-2xl font-bold mb-1"><?= htmlspecialchars($title) ?></h1>
      <p class="text-gray-500 mb-6">공유 링크를 통해 열람 중입니다.</p>

      <div class="space-y-4">
        <?php for ($i=1; $i<=7; $i++): $f="routine_{$i}"; ?>
          <div class="p-4 bg-gray-50 rounded border">
            <p class="font-semibold"><?= $i ?>루틴 - <?= htmlspecialchars($labels[$i]) ?></p>
            <p class="text-gray-700 whitespace-pre-wrap mt-1"><?= nl2br(htmlspecialchars($r[$f] ?: '내용 없음')) ?></p>
          </div>
        <?php endfor; ?>

        <div class="p-4 bg-yellow-50 rounded border border-yellow-200">
          <p class="font-semibold text-yellow-800">이달의 목표</p>
          <p class="text-yellow-800 whitespace-pre-wrap mt-1"><?= nl2br(htmlspecialchars($r['monthly_goal'] ?: '내용 없음')) ?></p>
        </div>
        <div class="p-4 bg-green-50 rounded border border-green-200">
          <p class="font-semibold text-green-800">오늘의 목표와 계획</p>
          <p class="text-green-800 whitespace-pre-wrap mt-1"><?= nl2br(htmlspecialchars($r['daily_goal'] ?: '내용 없음')) ?></p>
        </div>
      </div>
    </div>
  </main>
</body>
</html>