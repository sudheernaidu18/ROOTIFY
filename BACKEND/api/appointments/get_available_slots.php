<?php
/**
 * ROOTIFY - Get Available Appointment Slots
 * GET /BACKEND/api/appointments/get_available_slots.php?doctor_id=...
 */

declare(strict_types=1);

require_once __DIR__ . '/../../config/helpers.php';

setupApiHeaders();
requireMethod('GET');

try {
    $pdo = Database::getConnection();
    $doctorId = isset($_GET['doctor_id']) ? (int)$_GET['doctor_id'] : 0;
    $dateFilter = cleanString($_GET['date'] ?? '');

    $sql = "SELECT da.id, da.doctor_id, da.slot_date, da.start_time, da.end_time, da.is_booked, da.slot_notes,
                   u.full_name AS doctor_name, dp.specialization, dp.clinic_name, dp.consultation_fee
            FROM doctor_availability da
            INNER JOIN users u ON u.id = da.doctor_id
            INNER JOIN doctor_profiles dp ON dp.user_id = da.doctor_id
            WHERE da.is_booked = 0
              AND da.slot_date >= CURDATE()
              AND dp.verification_status = 'approved'";

    $params = [];
    if ($doctorId > 0) {
        $sql .= ' AND da.doctor_id = :doc_id';
        $params[':doc_id'] = $doctorId;
    }
    if ($dateFilter !== '' && validateDateString($dateFilter)) {
        $sql .= ' AND da.slot_date = :sdate';
        $params[':sdate'] = $dateFilter;
    }

    $sql .= ' ORDER BY da.slot_date ASC, da.start_time ASC';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $slots = $stmt->fetchAll();

    foreach ($slots as &$s) {
        $s['id'] = (int)$s['id'];
        $s['doctor_id'] = (int)$s['doctor_id'];
        $s['is_booked'] = (int)$s['is_booked'];
        $s['consultation_fee'] = (float)$s['consultation_fee'];
    }
    unset($s);

    jsonSuccess('Available appointment slots loaded.', [
        'total_count' => count($slots),
        'slots'       => $slots,
    ]);
} catch (Throwable $e) {
    handleApiException($e);
}
