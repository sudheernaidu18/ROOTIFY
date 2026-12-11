<?php
/**
 * ROOTIFY - User Notifications Endpoint
 * GET  /BACKEND/api/notifications.php
 * POST /BACKEND/api/notifications.php (mark read)
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/auth_middleware.php';

setupApiHeaders();
$method = requireMethod(['GET', 'POST']);

try {
    $pdo = Database::getConnection();
    $user = authenticateUser($pdo);
    $userId = (int)$user['id'];

    if ($method === 'GET') {
        $stmt = $pdo->prepare(
            'SELECT id, title, message, type, is_read, related_id, created_at
             FROM notifications WHERE user_id = :uid
             ORDER BY created_at DESC LIMIT 30'
        );
        $stmt->execute([':uid' => $userId]);
        $items = $stmt->fetchAll();

        $unread = 0;
        foreach ($items as $item) {
            if ((int)$item['is_read'] === 0) {
                $unread++;
            }
        }

        jsonSuccess('Notifications loaded.', [
            'unread_count'  => $unread,
            'notifications' => $items,
        ]);
    }

    $input = getJsonInput();
    $notifId = isset($input['notification_id']) ? (int)$input['notification_id'] : 0;

    if ($notifId > 0) {
        $stmt = $pdo->prepare('UPDATE notifications SET is_read = 1 WHERE id = :id AND user_id = :uid');
        $stmt->execute([':id' => $notifId, ':uid' => $userId]);
    } else {
        $stmt = $pdo->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = :uid');
        $stmt->execute([':uid' => $userId]);
    }

    jsonSuccess('Notifications marked as read.');
} catch (Throwable $e) {
    handleApiException($e);
}
