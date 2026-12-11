<?php
/**
 * ROOTIFY - AI-Inspired Rule-Based Hair Diagnostic Engine (13 Questions)
 * Transparent scoring rubric: 0-3 points per question (Max: 39 points)
 * Risk Tiers:
 *   - Low Risk:      0 - 13 points (0% - 33%)
 *   - Moderate Risk: 14 - 25 points (36% - 64%)
 *   - High Risk:     26 - 39 points (67% - 100%)
 */

declare(strict_types=1);

require_once __DIR__ . '/config.php';

function getDiagnosticQuestions(): array
{
    return [
        [
            'number' => 1,
            'topic'  => 'Family history of hair loss',
            'question' => 'Do you have a family history of hair thinning or pattern baldness?',
            'options' => [
                ['key' => 'none',       'label' => 'No known family history',                  'points' => 0],
                ['key' => 'extended',   'label' => 'Extended relatives only (aunt/uncle)',      'points' => 1],
                ['key' => 'one_side',   'label' => 'One parent or grandparent',                 'points' => 2],
                ['key' => 'both_sides', 'label' => 'Both maternal and paternal sides',          'points' => 3],
            ],
        ],
        [
            'number' => 2,
            'topic'  => 'Duration of hair fall',
            'question' => 'How long have you been experiencing noticeable hair fall or thinning?',
            'options' => [
                ['key' => 'less_3_months', 'label' => 'Less than 3 months (recent onset)',      'points' => 0],
                ['key' => '3_6_months',    'label' => '3 to 6 months',                          'points' => 1],
                ['key' => '6_12_months',   'label' => '6 to 12 months',                         'points' => 2],
                ['key' => 'over_1_year',   'label' => 'More than 1 year',                       'points' => 3],
            ],
        ],
        [
            'number' => 3,
            'topic'  => 'Hair fall severity',
            'question' => 'How would you describe your daily hair shedding severity?',
            'options' => [
                ['key' => 'minimal',  'label' => 'Minimal (< 30 strands/day)',                   'points' => 0],
                ['key' => 'mild',     'label' => 'Mild (30-50 strands/day)',                     'points' => 1],
                ['key' => 'moderate', 'label' => 'Noticeable shedding (50-100+ strands/day)',    'points' => 2],
                ['key' => 'severe',   'label' => 'Heavy shedding with visible scalp/widening part', 'points' => 3],
            ],
        ],
        [
            'number' => 4,
            'topic'  => 'Sleep duration',
            'question' => 'What is your average nightly sleep duration?',
            'options' => [
                ['key' => '7_8_hours',   'label' => '7-8 hours of restful sleep',               'points' => 0],
                ['key' => '6_7_hours',   'label' => '6-7 hours per night',                      'points' => 1],
                ['key' => '5_6_hours',   'label' => '5-6 hours per night',                      'points' => 2],
                ['key' => 'under_5_hrs', 'label' => 'Under 5 hours or severely disrupted sleep', 'points' => 3],
            ],
        ],
        [
            'number' => 5,
            'topic'  => 'Stress level',
            'question' => 'How would you rate your daily mental or physical stress level?',
            'options' => [
                ['key' => 'low',      'label' => 'Low / well-managed',                          'points' => 0],
                ['key' => 'moderate', 'label' => 'Moderate occasional stress',                  'points' => 1],
                ['key' => 'high',     'label' => 'Frequently stressed',                         'points' => 2],
                ['key' => 'chronic',  'label' => 'Chronic high stress or burnout',              'points' => 3],
            ],
        ],
        [
            'number' => 6,
            'topic'  => 'Daily diet quality',
            'question' => 'How balanced is your daily diet (protein, iron, zinc, vitamins)?',
            'options' => [
                ['key' => 'balanced',  'label' => 'Well-balanced with daily protein & greens',  'points' => 0],
                ['key' => 'average',   'label' => 'Moderately balanced',                        'points' => 1],
                ['key' => 'low_protein','label' => 'Irregular meals or low protein intake',     'points' => 2],
                ['key' => 'poor',      'label' => 'Mostly processed/fast food or restrictive diet', 'points' => 3],
            ],
        ],
        [
            'number' => 7,
            'topic'  => 'Water consumption',
            'question' => 'How much water do you consume on a typical day?',
            'options' => [
                ['key' => 'over_2_5_l', 'label' => 'More than 2.5 liters/day',                  'points' => 0],
                ['key' => '1_2_liters', 'label' => '1 to 2 liters/day',                         'points' => 1],
                ['key' => '0_5_1_l',    'label' => '0.5 to 1 liter/day',                        'points' => 2],
                ['key' => 'under_0_5_l','label' => 'Less than 0.5 liter/day',                   'points' => 3],
            ],
        ],
        [
            'number' => 8,
            'topic'  => 'Scalp condition',
            'question' => 'What best describes your scalp condition?',
            'options' => [
                ['key' => 'normal',      'label' => 'Balanced and comfortable',                 'points' => 0],
                ['key' => 'combination', 'label' => 'Oily T-zone / mixed scalp',                'points' => 1],
                ['key' => 'excess_oil',  'label' => 'Very oily or greasy within 24 hours',      'points' => 2],
                ['key' => 'inflamed',    'label' => 'Extremely dry, tight, tender, or inflamed','points' => 3],
            ],
        ],
        [
            'number' => 9,
            'topic'  => 'Dandruff or itching',
            'question' => 'Do you experience dandruff, flaking, or scalp itching?',
            'options' => [
                ['key' => 'none',     'label' => 'None',                                        'points' => 0],
                ['key' => 'mild',     'label' => 'Occasional mild flakes or itch',              'points' => 1],
                ['key' => 'moderate', 'label' => 'Regular visible dandruff or itching',         'points' => 2],
                ['key' => 'severe',   'label' => 'Persistent thick scales, redness, or soreness','points' => 3],
            ],
        ],
        [
            'number' => 10,
            'topic'  => 'Recent illness or major lifestyle changes',
            'question' => 'Have you had a high fever, surgery, rapid weight loss, or major life event in the past 6 months?',
            'options' => [
                ['key' => 'none',     'label' => 'None in past 6 months',                       'points' => 0],
                ['key' => 'minor',    'label' => 'Minor travel/schedule shift',                 'points' => 1],
                ['key' => 'illness',  'label' => 'Acute viral fever, infection, or weight shift','points' => 2],
                ['key' => 'major',    'label' => 'Major surgery, hospitalization, or severe event','points' => 3],
            ],
        ],
        [
            'number' => 11,
            'topic'  => 'Hair treatment history',
            'question' => 'What hair treatments or chemical/heat styling have you used regularly?',
            'options' => [
                ['key' => 'none',       'label' => 'None / gentle natural care only',           'points' => 0],
                ['key' => 'otc_serums', 'label' => 'Over-the-counter serums/oils',              'points' => 1],
                ['key' => 'heat_dye',   'label' => 'Frequent heat styling or hair coloring',    'points' => 2],
                ['key' => 'chemical',   'label' => 'Repeated bleaching, straightening, or unsupervised meds', 'points' => 3],
            ],
        ],
        [
            'number' => 12,
            'topic'  => 'Hair washing frequency',
            'question' => 'How frequently do you wash your scalp and hair?',
            'options' => [
                ['key' => '3_4_week', 'label' => '3-4 times per week (balanced hygiene)',       'points' => 0],
                ['key' => '2_3_week', 'label' => '2-3 times per week',                          'points' => 1],
                ['key' => 'daily',    'label' => 'Daily harsh shampooing',                      'points' => 2],
                ['key' => 'rarely',   'label' => 'Less than once a week (buildup prone)',       'points' => 3],
            ],
        ],
        [
            'number' => 13,
            'topic'  => 'Physical activity level',
            'question' => 'How active is your weekly physical exercise routine?',
            'options' => [
                ['key' => 'regular',   'label' => '4+ days/week moderate exercise',             'points' => 0],
                ['key' => 'moderate',  'label' => '3 days/week exercise',                       'points' => 1],
                ['key' => 'light',     'label' => '1-2 days per week',                          'points' => 2],
                ['key' => 'sedentary', 'label' => 'Sedentary lifestyle (little to no exercise)','points' => 3],
            ],
        ],
    ];
}

function evaluateDiagnosticAnswers(array $submittedAnswers): array
{
    $questions = getDiagnosticQuestions();
    $questionMap = [];
    foreach ($questions as $q) {
        $questionMap[$q['number']] = $q;
    }

    if (count($submittedAnswers) !== 13) {
        throw new InvalidArgumentException('All 13 diagnostic questions must be answered.');
    }

    $normalized = [];
    $seenNumbers = [];
    $totalScore = 0;
    $maxScore = 39;
    $topDrivers = [];

    foreach ($submittedAnswers as $ans) {
        $qNum = (int)($ans['question_number'] ?? 0);
        $selectedOption = trim((string)($ans['selected_option'] ?? ''));

        if (!isset($questionMap[$qNum])) {
            throw new InvalidArgumentException("Invalid question number: {$qNum}");
        }
        if (isset($seenNumbers[$qNum])) {
            throw new InvalidArgumentException("Duplicate answer for question {$qNum}");
        }
        $seenNumbers[$qNum] = true;

        $q = $questionMap[$qNum];
        $matchedOption = null;
        foreach ($q['options'] as $opt) {
            if ($opt['key'] === $selectedOption) {
                $matchedOption = $opt;
                break;
            }
        }

        if ($matchedOption === null) {
            throw new InvalidArgumentException("Invalid option '{$selectedOption}' for question {$qNum}");
        }

        $points = (int)$matchedOption['points'];
        $totalScore += $points;

        if ($points >= 2) {
            $topDrivers[] = $q['topic'];
        }

        $normalized[] = [
            'question_number' => $qNum,
            'question_text'   => $q['topic'],
            'selected_option' => $matchedOption['key'],
            'option_label'    => $matchedOption['label'],
            'score_points'    => $points,
        ];
    }

    usort($normalized, static fn(array $a, array $b): int => $a['question_number'] <=> $b['question_number']);

    if ($totalScore <= 13) {
        $riskTier = 'Low';
        $recommendations = 'Maintain balanced nutrition, adequate hydration, 7-8 hours of sleep, and gentle scalp hygiene. Capture baseline 4-angle photos every 4-6 weeks to monitor wellness.';
    } elseif ($totalScore <= 25) {
        $riskTier = 'Moderate';
        $recommendations = 'Address modifiable lifestyle triggers (stress, sleep, protein intake), maintain 4-angle scalp photo tracking every 2-4 weeks, and consider booking a verified dermatologist consultation.';
    } else {
        $riskTier = 'High';
        $recommendations = 'We strongly recommend scheduling an evaluation with a qualified dermatologist via the Appointment Marketplace. Upload 4-angle clinical scalp images so your doctor can review objective progress.';
    }

    $driverText = !empty($topDrivers)
        ? 'Primary contributing factors identified: ' . implode(', ', array_slice($topDrivers, 0, 5)) . '.'
        : 'No high-severity risk drivers were flagged across the 13 wellness factors.';

    $explanation = sprintf(
        'Your assessment indicates a %s hair risk tier with a transparent rule-based score of %d out of %d (%d%%). %s',
        $riskTier,
        $totalScore,
        $maxScore,
        (int)round(($totalScore / $maxScore) * 100),
        $driverText
    );

    return [
        'total_score'     => $totalScore,
        'max_score'       => $maxScore,
        'risk_tier'       => $riskTier,
        'explanation'     => $explanation,
        'recommendations' => $recommendations,
        'disclaimer'      => CLINICAL_DISCLAIMER,
        'top_drivers'     => $topDrivers,
        'answers'         => $normalized,
    ];
}
