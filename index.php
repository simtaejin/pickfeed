<?php
declare(strict_types=1);

require_once __DIR__ . '/config/database.php';

$uriPath = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? '/';
$slug = trim($uriPath, '/');

$pdo = getDB();

// 루트('/') 접속 시 전체 채널 허브 노출
if ($slug === '') {
    $stmt = $pdo->query("SELECT * FROM channels WHERE is_active = 1 ORDER BY id ASC");
    $channels = $stmt->fetchAll();
    require __DIR__ . '/views/hub.php';
    exit;
}

// 슬러그(/special, /hotdeal, /gift)로 채널 조회
$stmt = $pdo->prepare("SELECT * FROM channels WHERE slug = :slug AND is_active = 1 LIMIT 1");
$stmt->execute(['slug' => $slug]);
$channel = $stmt->fetch();

if (!$channel) {
    http_response_code(404);
    echo "<!DOCTYPE html><html lang='ko'><head><meta charset='utf-8'><meta name='viewport' content='width=device-width,initial-scale=1'><title>404 Not Found</title></head><body style='font-family:sans-serif;text-align:center;padding:60px 20px;'><h2>존재하지 않는 피드입니다.</h2><p><a href='/'>메인으로 이동</a></p></body></html>";
    exit;
}

// URL 파라미터(?item=15)로 특정 상품 강조 요청이 들어왔는지 확인
$focusItemId = filter_input(INPUT_GET, 'item', FILTER_VALIDATE_INT) ?: 0;

// 해당 채널의 활성 상품 목록 조회 (지정된 item 최우선 -> 상단 고정 -> 정렬순서 -> 최신순)
$itemStmt = $pdo->prepare("
    SELECT * FROM feed_items 
    WHERE channel_id = :channel_id AND is_active = 1 
    ORDER BY (id = :focus_id) DESC, is_pinned DESC, sort_order ASC, id DESC
");
$itemStmt->execute([
    'channel_id' => $channel['id'],
    'focus_id'   => $focusItemId,
]);
$items = $itemStmt->fetchAll();

require __DIR__ . '/views/feed.php';