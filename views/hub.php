<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>pickfeed - 큐레이션 쇼핑 피드 허브</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @import url('https://cdn.jsdelivr.net/gh/orioncactus/pretendard/dist/web/static/pretendard.css');
        body { font-family: 'Pretendard', -apple-system, BlinkMacSystemFont, sans-serif; background-color: #F4F5F7; }
    </style>
</head>
<body class="text-gray-900 antialiased">

<div class="max-w-[480px] mx-auto min-h-screen bg-white shadow-sm flex flex-col justify-between px-5 py-10">

    <div>
        <!-- 허브 상단 타이틀 -->
        <header class="text-center mb-8">
            <div class="inline-flex items-center justify-center px-3 py-1 rounded-full bg-gray-900 text-white text-[11px] font-bold tracking-wider uppercase mb-3">
                pickfeed
            </div>
            <h1 class="text-2xl font-black tracking-tight text-gray-900">
                오늘의 큐레이션 피드
            </h1>
            <p class="text-sm text-gray-500 mt-1.5 break-keep">
                원하시는 채널을 선택해 실시간 특가와 추천템을 확인하세요.
            </p>
        </header>

        <!-- 채널 카드 리스트 -->
        <main class="space-y-3.5">
            <?php
                $profileMap = [
                    'special' => ['/uploads/profiles/special.png', '/uploads/profiles/special.jpg'],
                    'hotdeal' => ['/uploads/profiles/hotdeal.png', '/uploads/profiles/hotdeal.jpg'],
                    'gift'    => ['/uploads/profiles/gift.png', '/uploads/profiles/gift.jpg'],
                ];
            ?>
            <?php foreach ($channels as $ch): ?>
                <?php
                    $profileImg = '';
                    foreach ($profileMap[$ch['slug']] ?? [] as $candidate) {
                        if (is_file(__DIR__ . '/..' . $candidate)) {
                            $profileImg = $candidate;
                            break;
                        }
                    }
                ?>
                <a href="/<?= htmlspecialchars($ch['slug']) ?>"
                   class="group flex items-center gap-4 p-4 rounded-2xl border border-gray-200 bg-white hover:border-gray-300 hover:shadow-sm active:scale-[0.99] transition">

                    <!-- 채널별 원형 프로필 로고 -->
                    <?php if ($profileImg !== ''): ?>
                        <img src="<?= htmlspecialchars($profileImg) ?>" alt="<?= htmlspecialchars($ch['title_ko']) ?>"
                             class="w-14 h-14 rounded-full object-cover shrink-0 shadow-2xs ring-2 ring-gray-100">
                    <?php else: ?>
                        <div class="w-14 h-14 rounded-full flex items-center justify-center text-white font-bold text-xl shrink-0 shadow-2xs"
                             style="background-color: <?= htmlspecialchars($ch['theme_color']) ?>;">
                            <?= mb_substr($ch['title_en'], 0, 1) ?>
                        </div>
                    <?php endif; ?>

                    <!-- 채널 정보 -->
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center gap-1.5">
                            <h2 class="text-base font-extrabold text-gray-900 truncate">
                                <?= htmlspecialchars($ch['title_ko']) ?>
                            </h2>
                            <span class="text-xs font-medium text-gray-400">
                                <?= htmlspecialchars($ch['title_en']) ?>
                            </span>
                        </div>
                        <p class="text-xs font-medium text-gray-400 mt-0.5">
                            <?= htmlspecialchars($ch['handle']) ?>
                        </p>
                        <?php if (!empty($ch['description'])): ?>
                            <p class="text-xs text-gray-600 mt-1.5 line-clamp-1 break-keep">
                                <?= htmlspecialchars($ch['description']) ?>
                            </p>
                        <?php endif; ?>
                    </div>

                    <!-- 화살표 아이콘 -->
                    <div class="text-gray-300 group-hover:text-gray-600 transition shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                        </svg>
                    </div>
                </a>
            <?php endforeach; ?>
        </main>
    </div>

    <!-- 하단 푸터 -->
    <footer class="pt-8 text-center text-xs text-gray-400">
        © <?= date('Y') ?> pickfeed · Curated Shopping Feeds
    </footer>
</div>

</body>
</html>