<?php
/**
 * ROOTIFY - Shared Treatment Compliance & Streak Calculator
 */

declare(strict_types=1);

function computePatientTreatmentMetrics(PDO $pdo, int $patientId, ?string $month = null, ?int $treatmentFilterId = null): array
{
    $targetMonth = $month && preg_match('/^\d{4}-\d{2}$/', $month) ? $month : date('Y-m');
    $monthStart = $targetMonth . '-01';
    $monthLastDay = date('Y-m-t', strtotime($monthStart));
    $today = date('Y-m-d');
    $periodEnd = ($targetMonth === date('Y-m')) ? $today : $monthLastDay;

    $sql = 'SELECT * FROM treatments WHERE patient_id = :pid AND is_active = 1';
    $params = [':pid' => $patientId];
    if ($treatmentFilterId !== null && $treatmentFilterId > 0) {
        $sql .= ' AND id = :tid';
        $params[':tid'] = $treatmentFilterId;
    }
    $sql .= ' ORDER BY created_at DESC';

    $tStmt = $pdo->prepare($sql);
    $tStmt->execute($params);
    $treatments = $tStmt->fetchAll();

    $logSql = 'SELECT treatment_id, log_date, status, completed_at, notes
               FROM treatment_logs
               WHERE patient_id = :pid AND log_date BETWEEN :start AND :end';
    $logParams = [
        ':pid'   => $patientId,
        ':start' => $monthStart,
        ':end'   => $monthLastDay,
    ];
    if ($treatmentFilterId !== null && $treatmentFilterId > 0) {
        $logSql .= ' AND treatment_id = :tid';
        $logParams[':tid'] = $treatmentFilterId;
    }
    $lStmt = $pdo->prepare($logSql);
    $lStmt->execute($logParams);
    $logs = $lStmt->fetchAll();

    $logsByTreatmentDate = [];
    $logsByDate = [];
    foreach ($logs as $log) {
        $logsByTreatmentDate[$log['treatment_id']][$log['log_date']] = $log;
        $logsByDate[$log['log_date']][] = $log;
    }

    $totalScheduledDays = 0;
    $totalCompletedDays = 0;
    $perTreatment = [];

    foreach ($treatments as $t) {
        $tStart = $t['start_date'];
        $tEnd = $t['end_date'] ?: $periodEnd;

        $effStart = max($monthStart, $tStart);
        $effEnd = min($periodEnd, $tEnd);

        $scheduledDays = 0;
        $completedDays = 0;

        if ($effStart <= $effEnd && $targetMonth <= date('Y-m')) {
            $d1 = new DateTimeImmutable($effStart);
            $d2 = new DateTimeImmutable($effEnd);
            $scheduledDays = (int)$d1->diff($d2)->days + 1;

            $cursor = $d1;
            while ($cursor <= $d2) {
                $ds = $cursor->format('Y-m-d');
                if (($logsByTreatmentDate[$t['id']][$ds]['status'] ?? '') === 'completed') {
                    $completedDays++;
                }
                $cursor = $cursor->modify('+1 day');
            }
        }

        $totalScheduledDays += $scheduledDays;
        $totalCompletedDays += $completedDays;

        $todayStatus = $logsByTreatmentDate[$t['id']][$today]['status'] ?? 'pending';

        $perTreatment[] = [
            'id'                => (int)$t['id'],
            'treatment_name'    => $t['treatment_name'],
            'prescribed_by'     => $t['prescribed_by'],
            'frequency_per_day' => (int)$t['frequency_per_day'],
            'schedule_time'     => $t['schedule_time'],
            'start_date'        => $t['start_date'],
            'end_date'          => $t['end_date'],
            'instructions'      => $t['instructions'],
            'scheduled_days'    => $scheduledDays,
            'completed_days'    => $completedDays,
            'compliance_pct'    => $scheduledDays > 0 ? round(($completedDays / $scheduledDays) * 100, 1) : 0.0,
            'today_status'      => $todayStatus,
        ];
    }

    $compliancePercentage = $totalScheduledDays > 0
        ? round(($totalCompletedDays / $totalScheduledDays) * 100, 1)
        : 0.0;

    // Build calendar days array for the full targetMonth
    $daysInMonth = (int)date('t', strtotime($monthStart));
    $calendarDays = [];
    for ($day = 1; $day <= $daysInMonth; $day++) {
        $dateStr = sprintf('%s-%02d', $targetMonth, $day);
        $dayLogs = $logsByDate[$dateStr] ?? [];
        $completedCount = 0;
        $missedCount = 0;
        foreach ($dayLogs as $dl) {
            if ($dl['status'] === 'completed') {
                $completedCount++;
            } elseif ($dl['status'] === 'missed') {
                $missedCount++;
            }
        }

        // Determine if at least one treatment was scheduled on this date
        $hasScheduled = false;
        foreach ($treatments as $t) {
            $tEnd = $t['end_date'] ?: '9999-12-31';
            if ($dateStr >= $t['start_date'] && $dateStr <= $tEnd) {
                $hasScheduled = true;
                break;
            }
        }

        if ($completedCount > 0) {
            $dayStatus = 'completed';
        } elseif ($missedCount > 0 || ($hasScheduled && $dateStr < $today)) {
            $dayStatus = 'missed';
        } elseif ($hasScheduled && $dateStr >= $today) {
            $dayStatus = 'scheduled';
        } else {
            $dayStatus = 'none';
        }

        $calendarDays[] = [
            'date'            => $dateStr,
            'day'             => $day,
            'status'          => $dayStatus,
            'completed_count' => $completedCount,
            'missed_count'    => $missedCount,
        ];
    }

    // Weekly progress breakdown (Weeks 1..4/5)
    $weeklyProgress = [];
    $weekBuckets = [
        ['label' => 'Week 1 (1-7)',   'start' => 1,  'end' => 7],
        ['label' => 'Week 2 (8-14)',  'start' => 8,  'end' => 14],
        ['label' => 'Week 3 (15-21)', 'start' => 15, 'end' => 21],
        ['label' => 'Week 4 (22-' . $daysInMonth . ')', 'start' => 22, 'end' => $daysInMonth],
    ];
    foreach ($weekBuckets as $bucket) {
        $wCompleted = 0;
        $wScheduled = 0;
        foreach ($calendarDays as $cd) {
            if ($cd['day'] >= $bucket['start'] && $cd['day'] <= $bucket['end'] && $cd['date'] <= $periodEnd) {
                if ($cd['status'] === 'completed') {
                    $wCompleted++;
                    $wScheduled++;
                } elseif ($cd['status'] === 'missed' || $cd['status'] === 'scheduled') {
                    $wScheduled++;
                }
            }
        }
        $weeklyProgress[] = [
            'label'          => $bucket['label'],
            'completed_days' => $wCompleted,
            'scheduled_days' => $wScheduled,
            'compliance_pct' => $wScheduled > 0 ? round(($wCompleted / $wScheduled) * 100, 1) : 0.0,
        ];
    }

    // Daily streak calculation (consecutive completed days across recent 90 days)
    $streakStmt = $pdo->prepare(
        "SELECT DISTINCT log_date FROM treatment_logs
         WHERE patient_id = :pid AND status = 'completed' AND log_date <= :today
         ORDER BY log_date DESC LIMIT 90"
    );
    $streakStmt->execute([':pid' => $patientId, ':today' => $today]);
    $completedDates = $streakStmt->fetchAll(PDO::FETCH_COLUMN);
    $completedSet = array_flip($completedDates);

    $streak = 0;
    $checkDate = new DateTimeImmutable($today);
    if (!isset($completedSet[$checkDate->format('Y-m-d')])) {
        // Allow streak to continue from yesterday if today hasn't been logged yet
        $checkDate = $checkDate->modify('-1 day');
    }
    while (isset($completedSet[$checkDate->format('Y-m-d')])) {
        $streak++;
        $checkDate = $checkDate->modify('-1 day');
    }

    return [
        'month'                  => $targetMonth,
        'scheduled_days'         => $totalScheduledDays,
        'completed_days'         => $totalCompletedDays,
        'missed_days'            => max(0, $totalScheduledDays - $totalCompletedDays),
        'compliance_percentage'  => $compliancePercentage,
        'daily_streak'           => $streak,
        'treatments'             => $perTreatment,
        'calendar_days'          => $calendarDays,
        'weekly_progress'        => $weeklyProgress,
    ];
}
