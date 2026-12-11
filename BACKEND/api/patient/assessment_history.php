<?php
/**
 * ROOTIFY - Patient Hair Assessment History
 * GET /BACKEND/api/patient/assessment_history.php
 */

declare(strict_types=1);

require_once __DIR__ . '/../../config/auth_middleware.php';

setupApiHeaders();
requireMethod('GET');

try {
    $pdo = Database::getConnection();
    $user = requireRole($pdo, 'patient');
    $patientId = (int)$user['id'];
    $assessmentId = isset($_GET['assessment_id']) ? (int)$_GET['assessment_id'] : 0;

    if ($assessmentId > 0) {
        $stmt = $pdo->prepare(
            'SELECT * FROM hair_assessments WHERE id = :id AND patient_id = :pid LIMIT 1'
        );
        $stmt->execute([':id' => $assessmentId, ':pid' => $patientId]);
        $assessment = $stmt->fetch();
        if (!$assessment) {
            jsonError('Assessment not found.', 404);
        }

        $ansStmt = $pdo->prepare(
            'SELECT question_number, question_text, selected_option, option_label, score_points
             FROM assessment_answers WHERE assessment_id = :aid ORDER BY question_number ASC'
        );
        $ansStmt->execute([':aid' => $assessmentId]);
        $assessment['answers'] = $ansStmt->fetchAll();

        jsonSuccess('Assessment details loaded.', ['assessment' => $assessment]);
    }

    $stmt = $pdo->prepare(
        'SELECT id, total_score, max_score, risk_tier, explanation, recommendations, disclaimer, assessed_at
         FROM hair_assessments
         WHERE patient_id = :pid
         ORDER BY assessed_at DESC, id DESC'
    );
    $stmt->execute([':pid' => $patientId]);
    $assessments = $stmt->fetchAll();

    // Attach answers to the latest assessment or all if small
    if (!empty($assessments)) {
        $ansStmt = $pdo->prepare(
            'SELECT assessment_id, question_number, question_text, selected_option, option_label, score_points
             FROM assessment_answers
             WHERE assessment_id = :aid
             ORDER BY question_number ASC'
        );
        foreach ($assessments as &$a) {
            $ansStmt->execute([':aid' => $a['id']]);
            $a['answers'] = $ansStmt->fetchAll();
        }
        unset($a);
    }

    jsonSuccess('Assessment history loaded.', [
        'total_count' => count($assessments),
        'assessments' => $assessments,
    ]);
} catch (Throwable $e) {
    handleApiException($e);
}
