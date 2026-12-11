<?php
/**
 * ROOTIFY - 13-Question AI Hair Diagnostic Engine Endpoint
 * GET  /BACKEND/api/patient/submit_assessment.php -> Returns the 13 questions schema
 * POST /BACKEND/api/patient/submit_assessment.php -> Evaluates & saves assessment
 */

declare(strict_types=1);

require_once __DIR__ . '/../../config/auth_middleware.php';
require_once __DIR__ . '/../../config/diagnostic_engine.php';

setupApiHeaders();
$method = requireMethod(['GET', 'POST']);

try {
    if ($method === 'GET') {
        jsonSuccess('13-question diagnostic rubric loaded.', [
            'disclaimer' => CLINICAL_DISCLAIMER,
            'max_score'  => 39,
            'tiers'      => [
                ['tier' => 'Low',      'range' => '0 - 13'],
                ['tier' => 'Moderate', 'range' => '14 - 25'],
                ['tier' => 'High',     'range' => '26 - 39'],
            ],
            'questions'  => getDiagnosticQuestions(),
        ]);
    }

    $pdo = Database::getConnection();
    $user = requireRole($pdo, 'patient');
    $patientId = (int)$user['id'];
    $input = getJsonInput();

    $answers = $input['answers'] ?? null;
    if (!is_array($answers)) {
        jsonError('Request must contain an answers array of all 13 questions.', 422);
    }

    try {
        $result = evaluateDiagnosticAnswers($answers);
    } catch (InvalidArgumentException $e) {
        jsonError($e->getMessage(), 422);
    }

    $pdo->beginTransaction();

    $aStmt = $pdo->prepare(
        'INSERT INTO hair_assessments
         (patient_id, total_score, max_score, risk_tier, explanation, recommendations, disclaimer, assessed_at)
         VALUES (:pid, :score, :max_score, :tier, :explanation, :recommendations, :disclaimer, NOW())'
    );
    $aStmt->execute([
        ':pid'             => $patientId,
        ':score'           => $result['total_score'],
        ':max_score'       => $result['max_score'],
        ':tier'            => $result['risk_tier'],
        ':explanation'     => $result['explanation'],
        ':recommendations' => $result['recommendations'],
        ':disclaimer'      => $result['disclaimer'],
    ]);
    $assessmentId = (int)$pdo->lastInsertId();

    $ansStmt = $pdo->prepare(
        'INSERT INTO assessment_answers
         (assessment_id, question_number, question_text, selected_option, option_label, score_points)
         VALUES (:aid, :qnum, :qtext, :opt, :label, :pts)'
    );
    foreach ($result['answers'] as $row) {
        $ansStmt->execute([
            ':aid'   => $assessmentId,
            ':qnum'  => $row['question_number'],
            ':qtext' => $row['question_text'],
            ':opt'   => $row['selected_option'],
            ':label' => $row['option_label'],
            ':pts'   => $row['score_points'],
        ]);
    }

    createNotification(
        $pdo,
        $patientId,
        'Hair Risk Assessment Completed',
        sprintf(
            'Your latest diagnostic score is %d/%d (%s Risk). Consult a dermatologist for clinical evaluation.',
            $result['total_score'],
            $result['max_score'],
            $result['risk_tier']
        ),
        'assessment',
        $assessmentId
    );

    $pdo->commit();

    jsonSuccess('Hair diagnostic assessment saved.', [
        'assessment_id'   => $assessmentId,
        'total_score'     => $result['total_score'],
        'max_score'       => $result['max_score'],
        'risk_tier'       => $result['risk_tier'],
        'explanation'     => $result['explanation'],
        'recommendations' => $result['recommendations'],
        'disclaimer'      => $result['disclaimer'],
        'top_drivers'     => $result['top_drivers'],
        'answers'         => $result['answers'],
        'assessed_at'     => date('Y-m-d H:i:s'),
    ], 201);
} catch (Throwable $e) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    handleApiException($e);
}
