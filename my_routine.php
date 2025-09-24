<?php
// my_routine.php
require_once __DIR__ . '/auth.php';
require_login();
$user = current_user();

require_once __DIR__ . '/init.php'; // $pdo, csrf

function is_valid_date($s) {
  $d = DateTime::createFromFormat('Y-m-d', $s);
  return $d && $d->format('Y-m-d') === $s;
}

$today = (new DateTime('now'))->format('Y-m-d');
$date = $_GET['date'] ?? $today;
if (!is_valid_date($date)) $date = $today;

// 내 루틴 가져오기
$stmt = $pdo->prepare("SELECT * FROM routines WHERE user_id = ? AND date = ?");
$stmt->execute([$user['id'], $date]);
$routine = $stmt->fetch();

// 공유 링크 (있을 수도, 없을 수도)
$shareUrl = null;
if ($routine && !empty($routine['share_token'])) {
  $shareUrl = sprintf('%s://%s/routine_public.php?t=%s',
    (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http',
    $_SERVER['HTTP_HOST'],
    $routine['share_token']
  );
}
$labels = [1=>'꿈 가꾸기',2=>'미팅 참석',3=>'콘텐츠 학습',4=>'암웨이 마트 애용하기',5=>'사업설명',6=>'사업 설장하기',7=>'자기 브랜드 만들기'];
?>
<!DOCTYPE html>
<html lang="ko">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>내 루틴 보기 - 7-Routine Planner</title>
  <script src="https://cdn.tailwindcss.com"></script>

  <!-- Kakao SDK (카카오 공유 버튼 쓰려면 도메인 화이트리스트와 앱 키 필요) -->
  <script src="https://t1.kakaocdn.net/kakao_js_sdk/2.7.2/kakao.min.js" crossorigin="anonymous"></script>
  <script>
    // TODO: 실제 자바스크립트 키로 교체하고, 카카오 개발자 콘솔에 도메인 등록
    Kakao.init('YOUR_KAKAO_JAVASCRIPT_KEY');
  </script>
</head>
<body class="bg-gray-100">
<header class="bg-white shadow-md">
  <div class="container mx-auto px-4 sm:px-6 lg:px-8">
    <div class="flex justify-between items-center py-4">
      <a href="dashboard.php" class="text-2xl font-bold text-blue-600">7-Routine Planner</a>
      <div class="flex items-center gap-3">
        <span class="hidden sm:inline text-gray-700">안녕하세요, <b><?= htmlspecialchars($user['name']) ?></b>님</span>
        <a href="logout.php" class="px-4 py-2 text-sm text-white bg-red-500 rounded-lg hover:bg-red-600">로그아웃</a>
      </div>
    </div>
  </div>
</header>

<main class="container mx-auto p-4 sm:p-6 lg:p-8 max-w-4xl">
  <div class="bg-white rounded-xl shadow p-6 sm:p-8">
    <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4 mb-6">
      <div>
        <h1 class="text-2xl font-bold text-gray-800">내 루틴 보기</h1>
        <p class="text-gray-500">날짜를 선택해 내 기록을 확인하세요.</p>
      </div>
      <div>
        <label class="block text-sm text-gray-600 mb-1">날짜</label>
        <input id="dateInput" type="date" value="<?= htmlspecialchars($date) ?>"
               class="px-3 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500"/>
      </div>
    </div>

    <?php if (!$routine): ?>
      <div class="text-center py-16 bg-gray-50 rounded border">
        <p class="text-gray-600"><?= htmlspecialchars($date) ?>에 작성한 루틴이 없습니다.</p>
        <a href="routine_new.php?date=<?= urlencode($date) ?>" class="mt-3 inline-block text-blue-600 underline">지금 작성하기</a>
      </div>
    <?php else: ?>
      <div class="flex flex-wrap gap-2 mb-4">
        <a href="routine_new.php?date=<?= urlencode($date) ?>"
           class="px-4 py-2 text-sm bg-blue-600 text-white rounded hover:bg-blue-700">편집하기</a>

        <!-- 공유 토글: 켜기/끄기 -->
        <?php if ($shareUrl): ?>
          <button id="shareOffBtn" class="px-4 py-2 text-sm bg-gray-200 rounded hover:bg-gray-300"
                  data-date="<?= htmlspecialchars($date) ?>">공유 끄기</button>
          <button id="copyBtn" class="px-4 py-2 text-sm bg-emerald-600 text-white rounded hover:bg-emerald-700"
                  data-url="<?= htmlspecialchars($shareUrl) ?>">공유 링크 복사</button>
          <button id="kakaoBtn" class="px-4 py-2 text-sm bg-yellow-400 rounded hover:bg-yellow-500 text-black"
                  data-url="<?= htmlspecialchars($shareUrl) ?>">카카오톡 공유</button>
        <?php else: ?>
          <button id="shareOnBtn" class="px-4 py-2 text-sm bg-indigo-600 text-white rounded hover:bg-indigo-700"
                  data-date="<?= htmlspecialchars($date) ?>">공유 켜기</button>
        <?php endif; ?>
      </div>

      <?php if ($shareUrl): ?>
        <div class="mb-4 p-3 bg-blue-50 border border-blue-200 rounded text-blue-800 text-sm">
          현재 공유 링크: <a class="underline break-all" href="<?= htmlspecialchars($shareUrl) ?>" target="_blank"><?= htmlspecialchars($shareUrl) ?></a>
        </div>
      <?php endif; ?>

      <h2 class="text-xl font-semibold mb-3"><?= htmlspecialchars($date) ?> 루틴</h2>
      <div class="space-y-4">
        <?php for ($i=1; $i<=7; $i++): $f="routine_{$i}"; ?>
          <div class="p-4 bg-gray-50 rounded border">
            <p class="font-semibold"><?= $i ?>루틴 - <?= htmlspecialchars($labels[$i]) ?></p>
            <p class="text-gray-700 whitespace-pre-wrap mt-1"><?= nl2br(htmlspecialchars($routine[$f] ?: '내용 없음')) ?></p>
          </div>
        <?php endfor; ?>

        <div class="p-4 bg-yellow-50 rounded border border-yellow-200">
          <p class="font-semibold text-yellow-800">이달의 목표</p>
          <p class="text-yellow-800 whitespace-pre-wrap mt-1"><?= nl2br(htmlspecialchars($routine['monthly_goal'] ?: '내용 없음')) ?></p>
        </div>
        <div class="p-4 bg-green-50 rounded border border-green-200">
          <p class="font-semibold text-green-800">오늘의 목표와 계획</p>
          <p class="text-green-800 whitespace-pre-wrap mt-1"><?= nl2br(htmlspecialchars($routine['daily_goal'] ?: '내용 없음')) ?></p>
        </div>
      </div>
    <?php endif; ?>
  </div>
</main>

<script>
  // 날짜 변경 시 재요청
  document.getElementById('dateInput').addEventListener('change', e => {
    const url = new URL(location.href);
    url.searchParams.set('date', e.target.value);
    location.href = url.toString();
  });

  // 공유 켜기
  const shareOnBtn = document.getElementById('shareOnBtn');
  if (shareOnBtn) shareOnBtn.onclick = async () => {
    const date = shareOnBtn.dataset.date;
    const res = await fetch('share_toggle.php', {
      method: 'POST',
      headers: {'Content-Type': 'application/x-www-form-urlencoded'},
      body: 'action=on&date=' + encodeURIComponent(date)
    });
    location.reload();
  };

  // 공유 끄기
  const shareOffBtn = document.getElementById('shareOffBtn');
  if (shareOffBtn) shareOffBtn.onclick = async () => {
    const date = shareOffBtn.dataset.date;
    await fetch('share_toggle.php', {
      method: 'POST',
      headers: {'Content-Type': 'application/x-www-form-urlencoded'},
      body: 'action=off&date=' + encodeURIComponent(date)
    });
    location.reload();
  };

  // 링크 복사
  const copyBtn = document.getElementById('copyBtn');
  if (copyBtn) copyBtn.onclick = async () => {
    await navigator.clipboard.writeText(copyBtn.dataset.url);
    alert('공유 링크가 복사되었습니다.');
  };

  // 카카오 공유
  const kakaoBtn = document.getElementById('kakaoBtn');
  if (kakaoBtn) kakaoBtn.onclick = () => {
    const shareUrl = kakaoBtn.dataset.url;
    Kakao.Share.sendDefault({
      objectType: 'feed',
      content: {
        title: '내 7루틴 공유',
        description: '<?= htmlspecialchars($user['name']) ?>님의 <?= htmlspecialchars($date) ?> 루틴',
        imageUrl: shareUrl, // 이미지가 없으면 썸네일 생략 가능 (도메인 화이트리스트 필요)
        link: {
          mobileWebUrl: shareUrl,
          webUrl: shareUrl
        }
      },
      buttons: [
        { title: '보기', link: { mobileWebUrl: shareUrl, webUrl: shareUrl } }
      ]
    });
  };
</script>
</body>
</html>