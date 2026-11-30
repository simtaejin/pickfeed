<?php
declare(strict_types=1);

require_once __DIR__ . '/config/database.php';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id) {
    header('Location: /', true, 302);
    exit;
}

$pdo = getDB();

$stmt = $pdo->prepare("SELECT target_url FROM feed_items WHERE id = :id AND is_active = 1 LIMIT 1");
$stmt->execute(['id' => $id]);
$item = $stmt->fetch();

if (!$item) {
    header('Location: /', true, 302);
    exit;
}

// 클릭 수 1 증가 (봇 필터링이 필요하면 User-Agent 체크 추가 가능)
$updateStmt = $pdo->prepare("UPDATE feed_items SET click_count = click_count + 1 WHERE id = :id");
$updateStmt->execute(['id' => $id]);

header('Location: ' . $item['target_url'], true, 302);
exit;