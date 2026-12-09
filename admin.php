<?php
declare(strict_types=1);
session_start();

require_once __DIR__ . '/config/database.php';

// ==========================================
// 1. 관리자 비밀번호 설정 (운영 시 꼭 변경하세요)
// ==========================================
$ADMIN_PASSWORD = 'change_me_1234!';

// CSRF 토큰 생성
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// 로그아웃 처리
if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: /admin.php');
    exit;
}

// 로그인 처리
$loginError = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'login') {
    $inputPw = $_POST['password'] ?? '';
    if (hash_equals($ADMIN_PASSWORD, $inputPw)) {
        $_SESSION['is_admin'] = true;
        header('Location: /admin.php');
        exit;
    } else {
        $loginError = '비밀번호가 일치하지 않습니다.';
    }
}

// ==========================================
// 2. 비로그인 시 로그인 화면 출력
// ==========================================
if (empty($_SESSION['is_admin'])): ?>
<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>pickfeed Admin - 로그인</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 min-h-screen flex items-center justify-center px-4">
    <div class="max-w-sm w-full bg-white p-7 rounded-2xl shadow-sm border border-gray-200">
        <h1 class="text-xl font-black text-center text-gray-900">pickfeed Admin</h1>
        <p class="text-xs text-center text-gray-400 mt-1 mb-6">관리자 비밀번호를 입력하세요</p>
        <?php if ($loginError): ?>
            <div class="mb-4 p-3 rounded-xl bg-red-50 text-red-600 text-xs font-medium text-center">
                <?= htmlspecialchars($loginError) ?>
            </div>
        <?php endif; ?>
        <form method="POST" class="space-y-3">
            <input type="hidden" name="action" value="login">
            <input type="password" name="password" placeholder="비밀번호" required autofocus value="<?=$ADMIN_PASSWORD?>"
                   class="w-full px-4 py-3 rounded-xl border border-gray-200 text-sm focus:outline-none focus:border-gray-900">
            <button type="submit" class="w-full py-3 rounded-xl bg-gray-900 text-white text-sm font-bold hover:bg-gray-800 transition">
                로그인
            </button>
        </form>
    </div>
</body>
</html>
<?php exit; endif;

// ==========================================
// 이미지 업로드 & 자동 리사이징(WebP) 헬퍼 함수
// ==========================================
function handleThumbnailUpload(array $file): ?string {
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('파일 업로드 중 오류가 발생했습니다. (코드: ' . $file['error'] . ')');
    }
    if ($file['size'] > 10 * 1024 * 1024) {
        throw new RuntimeException('원본 이미지는 10MB 이하만 업로드 가능합니다.');
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);

    $uploadDir = __DIR__ . '/uploads/thumbnails';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    // PHP GD 확장이 활성화된 경우 400x400 이하 WebP로 자동 압축 최적화
    if (function_exists('imagecreatetruecolor') && function_exists('imagewebp')) {
        $srcImg = match ($mime) {
            'image/jpeg' => @imagecreatefromjpeg($file['tmp_name']),
            'image/png'  => @imagecreatefrompng($file['tmp_name']),
            'image/webp' => @imagecreatefromwebp($file['tmp_name']),
            'image/gif'  => @imagecreatefromgif($file['tmp_name']),
            default      => throw new RuntimeException('JPG, PNG, WEBP, GIF 파일만 업로드할 수 있습니다.'),
        };

        if (!$srcImg) {
            throw new RuntimeException('유효하지 않은 이미지 파일입니다.');
        }

        $origW = imagesx($srcImg);
        $origH = imagesy($srcImg);
        $maxSize = 400;

        if ($origW > $maxSize || $origH > $maxSize) {
            $ratio = min($maxSize / $origW, $maxSize / $origH);
            $newW = (int)round($origW * $ratio);
            $newH = (int)round($origH * $ratio);
        } else {
            $newW = $origW;
            $newH = $origH;
        }

        $dstImg = imagecreatetruecolor($newW, $newH);
        $white = imagecolorallocate($dstImg, 255, 255, 255);
        imagefill($dstImg, 0, 0, $white);
        imagecopyresampled($dstImg, $srcImg, 0, 0, 0, 0, $newW, $newH, $origW, $origH);

        $filename = date('Ymd_His_') . bin2hex(random_bytes(4)) . '.webp';
        $destPath = $uploadDir . '/' . $filename;
        imagewebp($dstImg, $destPath, 82);

        imagedestroy($srcImg);
        imagedestroy($dstImg);

        return '/uploads/thumbnails/' . $filename;
    }

    // GD 미설치 환경 대비 일반 저장 폴백
    $allowedMimes = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
        'image/gif'  => 'gif',
    ];
    if (!isset($allowedMimes[$mime])) {
        throw new RuntimeException('JPG, PNG, WEBP, GIF 파일만 업로드할 수 있습니다.');
    }

    $filename = date('Ymd_His_') . bin2hex(random_bytes(4)) . '.' . $allowedMimes[$mime];
    $destPath = $uploadDir . '/' . $filename;

    if (!move_uploaded_file($file['tmp_name'], $destPath)) {
        throw new RuntimeException('이미지 파일을 서버에 저장하지 못했습니다.');
    }

    return '/uploads/thumbnails/' . $filename;
}

function deleteLocalThumbnail(?string $url): void {
    if (!$url || !str_starts_with($url, '/uploads/thumbnails/')) {
        return;
    }
    $fullPath = __DIR__ . $url;
    if (is_file($fullPath)) {
        @unlink($fullPath);
    }
}

// ==========================================
// 3. 관리자 CRUD 액션 처리
// ==========================================
$pdo = getDB();
$flashMsg = $_SESSION['flash'] ?? '';
$flashType = $_SESSION['flash_type'] ?? 'success';
unset($_SESSION['flash'], $_SESSION['flash_type']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'], $token)) {
        die('Invalid CSRF Token');
    }

    $action = $_POST['action'] ?? '';
    $redirectChannel = $_POST['current_channel'] ?? 'all';

    try {
        if ($action === 'save') {
            $id           = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
            $channelId    = filter_input(INPUT_POST, 'channel_id', FILTER_VALIDATE_INT);
            $badge        = trim($_POST['badge'] ?? '');
            $title        = trim($_POST['title'] ?? '');
            $targetUrl    = trim($_POST['target_url'] ?? '');
            $keywords     = trim($_POST['keywords'] ?? '');
            $sortOrder    = (int)($_POST['sort_order'] ?? 0);
            $isPinned     = isset($_POST['is_pinned']) ? 1 : 0;
            $isActive     = isset($_POST['is_active']) ? 1 : 0;
            $removeThumb  = isset($_POST['remove_thumbnail']);

            if ($channelId && $title !== '' && $targetUrl !== '') {
                $uploadedPath = handleThumbnailUpload($_FILES['thumbnail_file'] ?? []);

                if ($id) {
                    $oldStmt = $pdo->prepare("SELECT thumbnail_url FROM feed_items WHERE id = :id");
                    $oldStmt->execute(['id' => $id]);
                    $oldThumb = $oldStmt->fetchColumn() ?: null;

                    $finalThumb = $oldThumb;
                    if ($uploadedPath !== null) {
                        deleteLocalThumbnail($oldThumb);
                        $finalThumb = $uploadedPath;
                    } elseif ($removeThumb) {
                        deleteLocalThumbnail($oldThumb);
                        $finalThumb = null;
                    }

                    $stmt = $pdo->prepare("
                        UPDATE feed_items 
                        SET channel_id = :channel_id, badge = :badge, title = :title, 
                            thumbnail_url = :thumbnail_url, target_url = :target_url, 
                            keywords = :keywords, sort_order = :sort_order, 
                            is_pinned = :is_pinned, is_active = :is_active
                        WHERE id = :id
                    ");
                    $stmt->execute([
                        'channel_id'    => $channelId,
                        'badge'         => $badge !== '' ? $badge : null,
                        'title'         => $title,
                        'thumbnail_url' => $finalThumb,
                        'target_url'    => $targetUrl,
                        'keywords'      => $keywords !== '' ? $keywords : null,
                        'sort_order'    => $sortOrder,
                        'is_pinned'     => $isPinned,
                        'is_active'     => $isActive,
                        'id'            => $id,
                    ]);
                    $_SESSION['flash'] = '상품 정보가 수정되었습니다.';
                } else {
                    $stmt = $pdo->prepare("
                        INSERT INTO feed_items 
                        (channel_id, badge, title, thumbnail_url, target_url, keywords, sort_order, is_pinned, is_active)
                        VALUES (:channel_id, :badge, :title, :thumbnail_url, :target_url, :keywords, :sort_order, :is_pinned, :is_active)
                    ");
                    $stmt->execute([
                        'channel_id'    => $channelId,
                        'badge'         => $badge !== '' ? $badge : null,
                        'title'         => $title,
                        'thumbnail_url' => $uploadedPath,
                        'target_url'    => $targetUrl,
                        'keywords'      => $keywords !== '' ? $keywords : null,
                        'sort_order'    => $sortOrder,
                        'is_pinned'     => $isPinned,
                        'is_active'     => $isActive,
                    ]);
                    $_SESSION['flash'] = '새 상품이 등록되었습니다.';
                }
            }
        } elseif ($action === 'toggle_pin') {
            $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
            if ($id) {
                $pdo->prepare("UPDATE feed_items SET is_pinned = 1 - is_pinned WHERE id = :id")->execute(['id' => $id]);
            }
        } elseif ($action === 'toggle_active') {
            $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
            if ($id) {
                $pdo->prepare("UPDATE feed_items SET is_active = 1 - is_active WHERE id = :id")->execute(['id' => $id]);
            }
        } elseif ($action === 'delete') {
            $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
            if ($id) {
                $oldStmt = $pdo->prepare("SELECT thumbnail_url FROM feed_items WHERE id = :id");
                $oldStmt->execute(['id' => $id]);
                $oldThumb = $oldStmt->fetchColumn() ?: null;

                $pdo->prepare("DELETE FROM feed_items WHERE id = :id")->execute(['id' => $id]);
                deleteLocalThumbnail($oldThumb);
                $_SESSION['flash'] = '상품이 삭제되었습니다.';
            }
        }
    } catch (Throwable $e) {
        $_SESSION['flash'] = $e->getMessage();
        $_SESSION['flash_type'] = 'error';
    }

    header('Location: /admin.php?channel=' . urlencode($redirectChannel));
    exit;
}

// ==========================================
// 4. 데이터 조회 (채널, 수정 대상, 목록, 통계)
// ==========================================
$channels = $pdo->query("SELECT * FROM channels ORDER BY id ASC")->fetchAll();
$selectedChannel = $_GET['channel'] ?? 'all';

$editItem = null;
if (isset($_GET['edit'])) {
    $editId = filter_input(INPUT_GET, 'edit', FILTER_VALIDATE_INT);
    if ($editId) {
        $stmt = $pdo->prepare("SELECT * FROM feed_items WHERE id = :id");
        $stmt->execute(['id' => $editId]);
        $editItem = $stmt->fetch();
    }
}

$whereSql = '';
$params = [];
if ($selectedChannel !== 'all') {
    $whereSql = 'WHERE c.slug = :slug';
    $params['slug'] = $selectedChannel;
}

$sql = "
    SELECT f.*, c.title_ko AS channel_name, c.slug AS channel_slug, c.theme_color
    FROM feed_items f
    JOIN channels c ON f.channel_id = c.id
    {$whereSql}
    ORDER BY f.is_active DESC, f.is_pinned DESC, f.sort_order ASC, f.id DESC
";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$items = $stmt->fetchAll();

$totalClicks = array_sum(array_column($items, 'click_count'));
?>
<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>pickfeed Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @import url('https://cdn.jsdelivr.net/gh/orioncactus/pretendard/dist/web/static/pretendard.css');
        body { font-family: 'Pretendard', sans-serif; }
    </style>
</head>
<body class="bg-gray-50 text-gray-900 pb-20">

<!-- 상단 네비게이션 -->
<header class="bg-white border-b border-gray-200 sticky top-0 z-20">
    <div class="max-w-3xl mx-auto px-4 h-14 flex items-center justify-between">
        <div class="flex items-center gap-3">
            <a href="/admin.php" class="font-black text-lg tracking-tight">pickfeed <span class="text-xs font-semibold px-2 py-0.5 bg-gray-100 rounded-md text-gray-600">ADMIN</span></a>
        </div>
        <div class="flex items-center gap-3 text-xs font-medium">
            <a href="/" target="_blank" class="text-gray-600 hover:text-gray-900">사이트 보기 ↗</a>
            <a href="/admin.php?logout=1" class="text-red-500 hover:text-red-700">로그아웃</a>
        </div>
    </div>
</header>

<main class="max-w-3xl mx-auto px-4 pt-6 space-y-6">

    <?php if ($flashMsg): ?>
        <div class="p-3.5 rounded-xl <?= $flashType === 'error' ? 'bg-red-600' : 'bg-gray-900' ?> text-white text-xs font-medium flex justify-between items-center">
            <span><?= htmlspecialchars($flashMsg) ?></span>
            <button onclick="this.parentElement.remove()" class="text-white/70 hover:text-white">✕</button>
        </div>
    <?php endif; ?>

    <!-- 상품 등록 / 수정 폼 -->
    <section class="bg-white p-5 rounded-2xl border <?= $editItem ? 'border-blue-500 ring-2 ring-blue-100' : 'border-gray-200' ?> shadow-2xs">
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-base font-bold">
                <?= $editItem ? '✏️ 상품 수정 (#' . (int)$editItem['id'] . ')' : '➕ 새 제휴 상품 등록' ?>
            </h2>
            <?php if ($editItem): ?>
                <a href="/admin.php?channel=<?= htmlspecialchars($selectedChannel) ?>" class="text-xs text-gray-500 underline">수정 취소</a>
            <?php endif; ?>
        </div>

        <form method="POST" enctype="multipart/form-data" class="space-y-3.5">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="current_channel" value="<?= htmlspecialchars($selectedChannel) ?>">
            <?php if ($editItem): ?>
                <input type="hidden" name="id" value="<?= (int)$editItem['id'] ?>">
            <?php endif; ?>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">채널 선택 *</label>
                    <select name="channel_id" required class="w-full px-3 py-2.5 rounded-xl border border-gray-200 text-sm bg-white">
                        <?php foreach ($channels as $ch): ?>
                            <?php
                                $isSelected = $editItem
                                    ? ((int)$editItem['channel_id'] === (int)$ch['id'])
                                    : ($selectedChannel === $ch['slug']);
                            ?>
                            <option value="<?= (int)$ch['id'] ?>" <?= $isSelected ? 'selected' : '' ?>>
                                <?= htmlspecialchars($ch['title_ko']) ?> (/<?= htmlspecialchars($ch['slug']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">강조 뱃지 (선택)</label>
                    <input type="text" name="badge" placeholder="예: 역대급특가, 로켓배송, 오늘마감"
                           value="<?= htmlspecialchars($editItem['badge'] ?? '') ?>"
                           class="w-full px-3 py-2.5 rounded-xl border border-gray-200 text-sm">
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-gray-600 mb-1">상품명 *</label>
                <input type="text" name="title" required placeholder="피드에 노출될 상품 제목을 입력하세요"
                       value="<?= htmlspecialchars($editItem['title'] ?? '') ?>"
                       class="w-full px-3 py-2.5 rounded-xl border border-gray-200 text-sm">
            </div>

            <div>
                <label class="block text-xs font-semibold text-gray-600 mb-1">제휴 링크 URL *</label>
                <input type="url" name="target_url" required placeholder="https://link.coupang.com/..."
                       value="<?= htmlspecialchars($editItem['target_url'] ?? '') ?>"
                       class="w-full px-3 py-2.5 rounded-xl border border-gray-200 text-sm">
            </div>

            <!-- 썸네일 이미지 파일 업로드 & 미리보기 -->
            <div>
                <label class="block text-xs font-semibold text-gray-600 mb-1">썸네일 이미지 (자동 400px WebP 압축)</label>
                <div class="flex items-center gap-3.5 p-3 rounded-xl border border-dashed border-gray-300 bg-gray-50/70">
                    <div id="previewBox" class="w-16 h-16 rounded-xl bg-white border border-gray-200 overflow-hidden shrink-0 flex items-center justify-center">
                        <?php if (!empty($editItem['thumbnail_url'])): ?>
                            <img id="previewImg" src="<?= htmlspecialchars($editItem['thumbnail_url']) ?>" alt="" class="w-full h-full object-cover">
                        <?php else: ?>
                            <img id="previewImg" src="" alt="" class="w-full h-full object-cover hidden">
                            <span id="previewPlaceholder" class="text-[11px] text-gray-400">미리보기</span>
                        <?php endif; ?>
                    </div>
                    <div class="flex-1 min-w-0">
                        <input type="file" name="thumbnail_file" id="thumbnailInput" accept="image/jpeg,image/png,image/webp,image/gif"
                               class="block w-full text-xs text-gray-600 file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-gray-900 file:text-white hover:file:bg-gray-700 cursor-pointer">
                        <?php if (!empty($editItem['thumbnail_url'])): ?>
                            <label class="inline-flex items-center gap-1.5 mt-2 text-xs text-red-500 cursor-pointer">
                                <input type="checkbox" name="remove_thumbnail" value="1" class="rounded">
                                <span>기존 이미지 삭제</span>
                            </label>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">검색용 추가 키워드</label>
                    <input type="text" name="keywords" placeholder="예: 자취템 집들이 20대선물"
                           value="<?= htmlspecialchars($editItem['keywords'] ?? '') ?>"
                           class="w-full px-3 py-2.5 rounded-xl border border-gray-200 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">정렬 순서 (작을수록 위)</label>
                    <input type="number" name="sort_order" value="<?= (int)($editItem['sort_order'] ?? 0) ?>"
                           class="w-full px-3 py-2.5 rounded-xl border border-gray-200 text-sm">
                </div>
            </div>

            <div class="flex items-center gap-6 pt-1">
                <label class="inline-flex items-center gap-2 text-sm font-medium cursor-pointer">
                    <input type="checkbox" name="is_pinned" value="1" <?= !empty($editItem['is_pinned']) ? 'checked' : '' ?> class="w-4 h-4 rounded">
                    <span>상단 고정 (PICK)</span>
                </label>
                <label class="inline-flex items-center gap-2 text-sm font-medium cursor-pointer">
                    <input type="checkbox" name="is_active" value="1" <?= (!$editItem || !empty($editItem['is_active'])) ? 'checked' : '' ?> class="w-4 h-4 rounded">
                    <span>즉시 노출</span>
                </label>
            </div>

            <button type="submit" class="w-full py-3 rounded-xl bg-gray-900 text-white text-sm font-bold hover:bg-gray-800 transition">
                <?= $editItem ? '수정 내용 저장하기' : '상품 등록하기' ?>
            </button>
        </form>
    </section>

    <!-- 채널 필터 탭 & 통계 요약 -->
    <section class="space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-1.5 overflow-x-auto pb-1">
                <a href="/admin.php?channel=all"
                   class="px-3.5 py-1.5 rounded-full text-xs font-bold transition <?= $selectedChannel === 'all' ? 'bg-gray-900 text-white' : 'bg-white text-gray-600 border border-gray-200' ?>">
                    전체
                </a>
                <?php foreach ($channels as $ch): ?>
                    <a href="/admin.php?channel=<?= htmlspecialchars($ch['slug']) ?>"
                       class="px-3.5 py-1.5 rounded-full text-xs font-bold transition <?= $selectedChannel === $ch['slug'] ? 'bg-gray-900 text-white' : 'bg-white text-gray-600 border border-gray-200' ?>">
                        <?= htmlspecialchars($ch['title_ko']) ?>
                    </a>
                <?php endforeach; ?>
            </div>

            <div class="text-xs text-gray-500 font-medium">
                등록 <strong class="text-gray-900"><?= count($items) ?></strong>개 · 누적 클릭 <strong class="text-blue-600"><?= number_format($totalClicks) ?></strong>회
            </div>
        </div>

        <!-- 등록된 상품 리스트 -->
        <div class="space-y-2.5">
            <?php if (empty($items)): ?>
                <div class="bg-white p-10 rounded-2xl border border-gray-200 text-center text-sm text-gray-400">
                    등록된 상품이 없습니다.
                </div>
            <?php else: ?>
                <?php foreach ($items as $item): ?>
                    <div class="bg-white p-3.5 rounded-2xl border <?= $item['is_active'] ? 'border-gray-200' : 'border-gray-200 opacity-50 bg-gray-100' ?> flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div class="flex items-center gap-3 min-w-0">
                            <img src="<?= htmlspecialchars($item['thumbnail_url'] ?: 'https://placehold.co/100x100?text=No+Img') ?>"
                                 alt="" class="w-14 h-14 rounded-xl object-cover bg-gray-100 shrink-0 border border-gray-100">
                            <div class="min-w-0">
                                <div class="flex items-center gap-1.5 mb-1 flex-wrap">
                                    <span class="px-1.5 py-0.5 text-[10px] font-bold rounded text-white"
                                          style="background-color: <?= htmlspecialchars($item['theme_color']) ?>;">
                                        <?= htmlspecialchars($item['channel_name']) ?>
                                    </span>
                                    <?php if ($item['is_pinned']): ?>
                                        <span class="px-1.5 py-0.5 text-[10px] font-bold rounded bg-amber-100 text-amber-800">PICK</span>
                                    <?php endif; ?>
                                    <?php if (!empty($item['badge'])): ?>
                                        <span class="px-1.5 py-0.5 text-[10px] font-medium rounded bg-gray-100 text-gray-600">
                                            <?= htmlspecialchars($item['badge']) ?>
                                        </span>
                                    <?php endif; ?>
                                    <?php if (!$item['is_active']): ?>
                                        <span class="px-1.5 py-0.5 text-[10px] font-bold rounded bg-gray-600 text-white">숨김</span>
                                    <?php endif; ?>
                                </div>
                                <p class="text-sm font-semibold text-gray-900 truncate"><?= htmlspecialchars($item['title']) ?></p>
                                <p class="text-[11px] text-gray-400 mt-0.5">
                                    클릭 <strong class="text-gray-700"><?= number_format((int)$item['click_count']) ?></strong>회 · 순서 <?= (int)$item['sort_order'] ?>
                                </p>
                            </div>
                        </div>

                        <!-- 빠른 제어 버튼 -->
                        <div class="flex items-center gap-1.5 shrink-0 self-end sm:self-center flex-wrap justify-end">
                            <button type="button"
                                    onclick="copyShareUrl('/<?= htmlspecialchars($item['channel_slug']) ?>?item=<?= (int)$item['id'] ?>', this)"
                                    class="px-2.5 py-1.5 rounded-lg text-xs font-semibold border border-gray-900 bg-gray-900 text-white hover:bg-gray-700 transition">
                                링크복사
                            </button>

                            <form method="POST" class="inline">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
                                <input type="hidden" name="current_channel" value="<?= htmlspecialchars($selectedChannel) ?>">
                                <input type="hidden" name="action" value="toggle_pin">
                                <input type="hidden" name="id" value="<?= (int)$item['id'] ?>">
                                <button type="submit" class="px-2.5 py-1.5 rounded-lg text-xs font-medium border <?= $item['is_pinned'] ? 'bg-amber-50 border-amber-300 text-amber-700' : 'border-gray-200 text-gray-600 hover:bg-gray-50' ?>">
                                    PICK
                                </button>
                            </form>

                            <form method="POST" class="inline">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
                                <input type="hidden" name="current_channel" value="<?= htmlspecialchars($selectedChannel) ?>">
                                <input type="hidden" name="action" value="toggle_active">
                                <input type="hidden" name="id" value="<?= (int)$item['id'] ?>">
                                <button type="submit" class="px-2.5 py-1.5 rounded-lg text-xs font-medium border border-gray-200 text-gray-600 hover:bg-gray-50">
                                    <?= $item['is_active'] ? '숨기기' : '보이기' ?>
                                </button>
                            </form>

                            <a href="/admin.php?channel=<?= htmlspecialchars($selectedChannel) ?>&edit=<?= (int)$item['id'] ?>"
                               class="px-2.5 py-1.5 rounded-lg text-xs font-medium border border-gray-200 text-blue-600 hover:bg-blue-50">
                                수정
                            </a>

                            <form method="POST" class="inline" onsubmit="return confirm('정말 삭제하시겠습니까?');">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
                                <input type="hidden" name="current_channel" value="<?= htmlspecialchars($selectedChannel) ?>">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= (int)$item['id'] ?>">
                                <button type="submit" class="px-2.5 py-1.5 rounded-lg text-xs font-medium border border-gray-200 text-red-500 hover:bg-red-50">
                                    삭제
                                </button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </section>
</main>

<script>
    // 파일 선택 시 즉시 썸네일 미리보기
    document.getElementById('thumbnailInput')?.addEventListener('change', (e) => {
        const file = e.target.files?.[0];
        const img = document.getElementById('previewImg');
        const placeholder = document.getElementById('previewPlaceholder');

        if (file) {
            const reader = new FileReader();
            reader.onload = (ev) => {
                img.src = ev.target.result;
                img.classList.remove('hidden');
                if (placeholder) placeholder.classList.add('hidden');
            };
            reader.readAsDataURL(file);
        }
    });

    // SNS 홍보용 강조 링크(?item=ID) 원클릭 복사 (HTTP 및 HTTPS 모두 지원)
    function copyShareUrl(path, btn) {
        const fullUrl = window.location.origin + path;

        const onSuccess = () => {
            const origText = btn.textContent;
            btn.textContent = '복사됨 ✓';
            btn.classList.remove('bg-gray-900', 'border-gray-900');
            btn.classList.add('bg-emerald-600', 'border-emerald-600');
            setTimeout(() => {
                btn.textContent = origText;
                btn.classList.remove('bg-emerald-600', 'border-emerald-600');
                btn.classList.add('bg-gray-900', 'border-gray-900');
            }, 1500);
        };

        // HTTPS 환경이면 Clipboard API 사용
        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(fullUrl).then(onSuccess).catch(() => fallbackCopy(fullUrl, onSuccess));
        } else {
            // HTTP 로컬 환경(pickfeed.test)용 폴백 복사
            fallbackCopy(fullUrl, onSuccess);
        }
    }

    function fallbackCopy(text, onSuccess) {
        const textarea = document.createElement('textarea');
        textarea.value = text;
        textarea.style.position = 'fixed';
        textarea.style.opacity = '0';
        document.body.appendChild(textarea);
        textarea.focus();
        textarea.select();
        try {
            document.execCommand('copy');
            onSuccess();
        } catch (err) {
            prompt('아래 주소를 직접 복사하세요:', text);
        }
        document.body.removeChild(textarea);
    }
</script>
</body>
</html>