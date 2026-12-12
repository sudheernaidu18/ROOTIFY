<?php
/**
 * ROOTIFY - Service & Database Health Check Endpoint
 * GET /BACKEND/api/health.php
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/helpers.php';
require_once __DIR__ . '/../config/database.php';

setupApiHeaders();
requireMethod('GET');

try {
    $pdo = Database::getConnection();
    $pdo->query('SELECT 1');

    jsonSuccess('ROOTIFY backend healthy', [
        'service'   => APP_NAME,
        'status'    => 'ok',
        'db'        => 'connected',
        'timestamp' => date('c'),
    ]);
} catch (Throwable $e) {
    error_log('[ROOTIFY HEALTH ERROR] ' . $e->getMessage());
    jsonError('Database unavailable', 503);
}
