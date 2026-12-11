<?php
/**
 * ROOTIFY - API Health Check
 * GET /BACKEND/api/health.php
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/helpers.php';

setupApiHeaders();
requireMethod('GET');

try {
    $pdo = Database::getConnection();
    $pdo->query('SELECT 1');
    jsonSuccess('ROOTIFY API & Database are healthy', [
        'app'       => APP_NAME,
        'tagline'   => APP_TAGLINE,
        'database'  => 'connected',
        'timestamp' => gmdate('c'),
    ]);
} catch (Throwable $e) {
    jsonError('Database connection failed. Check XAMPP MySQL and config/config.php.', 500);
}
