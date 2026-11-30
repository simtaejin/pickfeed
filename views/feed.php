<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title><?= htmlspecialchars($channel['title_ko']) ?> (<?= htmlspecialchars($channel['title_en']) ?>) - pickfeed</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @import url('https://cdn.jsdelivr.net/gh/orioncactus/pretendard/dist/web/static/pretendard.css');
        body { font-family: 'Pretendard', -apple-system, BlinkMacSystemFont, sans-serif; background-color: #F4F5F7; }
    </style>
</head>
<body class="text-gray-900 antialiased">

<div class="max-w-[480px] mx-auto min-h-screen bg-white shadow-sm flex flex-col">

    <!-- 상단 프로필 헤더 -->
    <header class="px-5 pt-8 pb-5 text-center border-b border-gray-100">
        <?php
            $profileMap = [
                'special' => ['/uploads/profiles/special.png', '/uploads/profiles/special.jpg'],
                'hotdeal' => ['/uploads/profiles/hotdeal.png', '/uploads/profiles/hotdeal.jpg'],
                'gift'    => ['/uploads/profiles/gift.png', '/uploads/profiles/gift.jpg'],
            ];
            $profileImg = '';
            foreach ($profileMap[$channel['slug']] ?? [] as $candidate) {
                if (is_file(__DIR__ . '/..' . $candidate)) {
                    $profileImg = $candidate;
                    break;
                }
            }
        ?>
        <?php if ($profileImg !== ''): ?>
            <img src="<?= htmlspecialchars($profileImg) ?>" alt="<?= htmlspecialchars($channel['title_ko']) ?>"
                 class="w-20 h-20 mx-auto mb-3 rounded-full object-cover shadow-sm ring-2 ring-gray-100">
        <?php else: ?>
            <div class="w-16 h-16 mx-auto mb-3 rounded-full flex items-center justify-center text-white text-2xl font-bold shadow-sm"
                 style="background-color: <?= htmlspecialchars($channel['theme_color']) ?>;">
                <?= mb_substr($channel['title_en'], 0, 1) ?>
            </div>
        <?php endif; ?>

        <h1 class="text-xl font-extrabold tracking-tight text-gray-900">
            <?= htmlspecialchars($channel['title_ko']) ?>
        </h1>
        <p class="text-xs font-medium text-gray-400 mt-0.5">
            <?= htmlspecialchars($channel['handle']) ?> · <?= htmlspecialchars($channel['title_en']) ?>
        </p>
        <?php if (!empty($channel['description'])): ?>
            <p class="text-sm text-gray-600 mt-2.5 break-keep">
                <?= htmlspecialchars($channel['description']) ?>
            </p>
        <?php endif; ?>
    </header>

    <!-- 대가성 문구 고지 배너 (다크 배너 강조형) -->
    <?php if (!empty($channel['notice_text'])): ?>
        <div class="bg-gray-900 px-4 py-3 text-xs font-semibold text-white text-center leading-relaxed break-keep">
            <?= htmlspecialchars($channel['notice_text']) ?>
        </div>
    <?php endif; ?>

    <!-- 실시간 상품 검색바 -->
    <div class="px-4 pt-4 pb-2 sticky top-0 bg-white/95 backdrop-blur-sm z-10">
        <div class="relative">
            <input type="text" id="searchInput" placeholder="상품명 또는 키워드로 빠르게 찾기..."
                   class="w-full pl-10 pr-4 py-2.5 bg-gray-100 border border-transparent focus:border-gray-300 focus:bg-white rounded-xl text-sm outline-none transition">
            <svg class="w-4 h-4 text-gray-400 absolute left-3.5 top-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
            </svg>
        </div>
    </div>

    <!-- 상품 리스트 영역 -->
    <main class="px-4 py-3 flex-1 space-y-3" id="feedList">
        <?php if (empty($items)): ?>
            <div class="text-center py-16 text-sm text-gray-400">
                등록된 추천 상품이 없습니다.
            </div>
        <?php else: ?>
            <?php foreach ($items as $item): ?>
                <?php
                    $isFocused = (isset($focusItemId) && $focusItemId > 0 && (int)$item['id'] === $focusItemId);
                    $searchData = mb_strtolower($item['title'] . ' ' . ($item['keywords'] ?? '') . ' ' . ($item['badge'] ?? ''));
                ?>
                <a href="/go.php?id=<?= (int)$item['id'] ?>" target="_blank" rel="noopener noreferrer"
                   data-search="<?= htmlspecialchars($searchData) ?>"
                   style="<?= $isFocused ? 'border-color: ' . htmlspecialchars($channel['theme_color']) . ';' : '' ?>"
                   class="feed-card block p-3.5 rounded-2xl border <?= $isFocused ? 'border-2 bg-amber-50/30 shadow-md' : ($item['is_pinned'] ? 'border-gray-300 bg-gray-50/60 shadow-xs' : 'border-gray-100 bg-white') ?> hover:border-gray-300 active:scale-[0.99] transition">

                    <?php if ($isFocused): ?>
                        <div class="flex items-center justify-between mb-2 pb-1.5 border-b border-gray-100">
                            <span class="text-[11px] font-extrabold flex items-center gap-1" style="color: <?= htmlspecialchars($channel['theme_color']) ?>;">
                                👇 방금 보고 오신 추천 상품
                            </span>
                            <span class="text-[10px] font-semibold px-2 py-0.5 rounded-full text-white" style="background-color: <?= htmlspecialchars($channel['theme_color']) ?>;">
                                최저가 확인 →
                            </span>
                        </div>
                    <?php endif; ?>

                    <div class="flex items-center gap-3.5">
                        <!-- 상품 썸네일 -->
                        <?php if (!empty($item['thumbnail_url'])): ?>
                            <div class="w-20 h-20 rounded-xl bg-gray-100 overflow-hidden shrink-0 border border-gray-100">
                                <img src="<?= htmlspecialchars($item['thumbnail_url']) ?>" alt="" class="w-full h-full object-cover" loading="lazy">
                            </div>
                        <?php endif; ?>

                        <!-- 상품 정보 -->
                        <div class="flex-1 min-w-0">
                            <?php if ($item['is_pinned'] || !empty($item['badge'])): ?>
                                <div class="flex items-center gap-1.5 mb-1.5">
                                    <?php if ($item['is_pinned']): ?>
                                        <span class="px-1.5 py-0.5 text-[10px] font-bold rounded text-white"
                                              style="background-color: <?= htmlspecialchars($channel['theme_color']) ?>;">PICK</span>
                                    <?php endif; ?>
                                    <?php if (!empty($item['badge'])): ?>
                                        <span class="px-1.5 py-0.5 text-[10px] font-semibold rounded text-gray-700"
                                              style="background-color: <?= htmlspecialchars($channel['badge_bg']) ?>;">
                                            <?= htmlspecialchars($item['badge']) ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>

                            <h2 class="text-[15px] font-semibold text-gray-900 leading-snug line-clamp-2 break-keep">
                                <?= htmlspecialchars($item['title']) ?>
                            </h2>
                        </div>

                        <!-- 화살표 아이콘 -->
                        <div class="text-gray-300 shrink-0 pr-0.5">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                            </svg>
                        </div>
                    </div>
                </a>
            <?php endforeach; ?>
        <?php endif; ?>

        <div id="emptySearch" class="hidden text-center py-12 text-sm text-gray-400">
            검색어와 일치하는 상품이 없습니다.
        </div>
    </main>

    <!-- 하단 푸터 -->
    <footer class="py-6 text-center text-xs text-gray-400 border-t border-gray-100 mt-6">
        <a href="/" class="hover:text-gray-600 font-medium">pickfeed</a> · All curated feeds
    </footer>
</div>

<script>
    const searchInput = document.getElementById('searchInput');
    const cards = document.querySelectorAll('.feed-card');
    const emptyMsg = document.getElementById('emptySearch');

    searchInput?.addEventListener('input', (e) => {
        const keyword = e.target.value.trim().toLowerCase();
        let visibleCount = 0;

        cards.forEach(card => {
            const text = card.getAttribute('data-search') || '';
            if (text.includes(keyword)) {
                card.classList.remove('hidden');
                visibleCount++;
            } else {
                card.classList.add('hidden');
            }
        });

        if (cards.length > 0) {
            emptyMsg.classList.toggle('hidden', visibleCount > 0);
        }
    });
</script>
</body>
</html>