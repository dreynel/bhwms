<?php
require_once __DIR__ . '/../includes/functions.php';
require_login();
redirect('admin/index.php');

define('PAGE_TITLE', 'ISO/IEC 25010 Quality Evaluation Engine');
define('ACTIVE_NAV', 'iso_evaluation');

$pdo = get_db_connection();

// Fetch evaluations
$stmt = $pdo->query("SELECT * FROM iso_evaluations ORDER BY created_at DESC");
$evaluations = $stmt->fetchAll();

$totalEvaluations = count($evaluations);

// Calculate averages
$avgFunctional = 0.0;
$avgPerformance = 0.0;
$avgCompatibility = 0.0;
$avgUsability = 0.0;
$avgReliability = 0.0;
$avgSecurity = 0.0;
$avgMaintainability = 0.0;
$avgPortability = 0.0;
$overallMean = 0.0;

if ($totalEvaluations > 0) {
    $avgFunctional = round(array_sum(array_column($evaluations, 'score_functional_suitability')) / $totalEvaluations, 2);
    $avgPerformance = round(array_sum(array_column($evaluations, 'score_performance_efficiency')) / $totalEvaluations, 2);
    $avgCompatibility = round(array_sum(array_column($evaluations, 'score_compatibility')) / $totalEvaluations, 2);
    $avgUsability = round(array_sum(array_column($evaluations, 'score_usability')) / $totalEvaluations, 2);
    $avgReliability = round(array_sum(array_column($evaluations, 'score_reliability')) / $totalEvaluations, 2);
    $avgSecurity = round(array_sum(array_column($evaluations, 'score_security')) / $totalEvaluations, 2);
    $avgMaintainability = round(array_sum(array_column($evaluations, 'score_maintainability')) / $totalEvaluations, 2);
    $avgPortability = round(array_sum(array_column($evaluations, 'score_portability')) / $totalEvaluations, 2);

    $overallMean = round(array_sum(array_column($evaluations, 'overall_mean')) / $totalEvaluations, 2);
}

$verbalInterpretation = get_iso_interpretation($overallMean);

include __DIR__ . '/../includes/header.php';
?>

<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="font-heading text-2xl font-black text-slate-900 dark:text-white">ISO/IEC 25010:2011 Software Quality Evaluation</h1>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Specific Objective 6: Quantitative Assessment Across 8 Software Quality Characteristics</p>
        </div>
        <div class="flex items-center space-x-2">
            <a href="<?= base_url('iso_evaluation/create.php') ?>" class="px-5 py-2.5 rounded-xl bg-purple-600 hover:bg-purple-500 text-white font-bold text-xs shadow-md shadow-purple-700/20 flex items-center space-x-2 transition">
                <i class="fa-solid fa-square-poll-vertical"></i>
                <span>Submit Evaluation Survey</span>
            </a>
            <button onclick="window.print()" class="no-print px-4 py-2.5 rounded-xl bg-slate-200 dark:bg-slate-800 text-slate-700 dark:text-slate-300 font-bold text-xs hover:bg-slate-300 transition">
                <i class="fa-solid fa-print"></i>
            </button>
        </div>
    </div>

    <!-- Overall Mean Score Hero Card -->
    <div class="relative overflow-hidden p-6 sm:p-8 rounded-3xl bg-gradient-to-r from-purple-900 via-indigo-900 to-slate-900 border border-purple-500/30 shadow-2xl text-white">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 items-center">
            <div class="md:col-span-2 space-y-2">
                <span class="inline-flex items-center space-x-1.5 px-3 py-1 rounded-full bg-purple-400/20 border border-purple-300/40 text-purple-200 text-xs font-black uppercase tracking-wider">
                    <i class="fa-solid fa-award text-amber-300 mr-1"></i> ISO/IEC 25010:2011 System Quality Benchmark
                </span>
                <h2 class="font-heading text-2xl sm:text-3xl font-black text-white">
                    Overall Software Quality Rating: <span class="text-amber-300"><?= number_format($overallMean, 2) ?> / 5.00</span>
                </h2>
                <p class="text-purple-200 text-sm font-semibold">
                    Verbal Interpretation: <strong class="text-emerald-400"><?= e($verbalInterpretation) ?></strong>
                </p>
                <p class="text-xs text-slate-300 pt-1">
                    Evaluated by IT experts, Rural Health Unit supervisors, and Barangay Health Workers based on the 8 standardized characteristics. Total Responses: <strong><?= $totalEvaluations ?></strong>
                </p>
            </div>
            <div class="text-center bg-white/10 backdrop-blur-md rounded-2xl p-6 border border-white/20">
                <span class="text-[10px] uppercase font-bold tracking-widest text-purple-200">Overall Grand Mean</span>
                <div class="font-heading font-black text-5xl text-amber-300 mt-1"><?= number_format($overallMean, 2) ?></div>
                <span class="text-xs font-bold text-emerald-300 mt-1 block"><?= e($verbalInterpretation) ?></span>
            </div>
        </div>
    </div>

    <!-- 8 ISO Characteristics Progress Metrics -->
    <div class="bg-white dark:bg-slate-900 rounded-3xl p-6 sm:p-8 border border-slate-200 dark:border-slate-800 shadow-xl space-y-5">
        <h3 class="font-heading font-black text-base text-slate-900 dark:text-white flex items-center">
            <i class="fa-solid fa-chart-simple text-purple-600 mr-2"></i> Breakdown Across 8 Standardized ISO Characteristics
        </h3>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs">
            <?php
            $metrics = [
                ['name' => '1. Functional Suitability', 'score' => $avgFunctional, 'desc' => 'Completeness, correctness, and appropriateness of BHW health monitoring.'],
                ['name' => '2. Performance Efficiency', 'score' => $avgPerformance, 'desc' => 'Response times, low bandwidth optimization, and fast check-in loading.'],
                ['name' => '3. Compatibility', 'score' => $avgCompatibility, 'desc' => 'Cross-browser execution, mobile phone responsiveness, and interoperability.'],
                ['name' => '4. Usability', 'score' => $avgUsability, 'desc' => 'Clean UI, learnability for non-technical BHWs, and error prevention.'],
                ['name' => '5. Reliability', 'score' => $avgReliability, 'desc' => 'Fault tolerance, error handling, and robust data persistence.'],
                ['name' => '6. Security', 'score' => $avgSecurity, 'desc' => 'Role-based access control, encrypted sessions, and protected health information.'],
                ['name' => '7. Maintainability', 'score' => $avgMaintainability, 'desc' => 'Modular OOP architecture, readable code, and straightforward hosting configuration.'],
                ['name' => '8. Portability', 'score' => $avgPortability, 'desc' => 'Platform independence, native LAMP/cPanel/Hostinger compatibility.'],
            ];
            ?>

            <?php foreach ($metrics as $m): ?>
                <?php $pct = ($m['score'] / 5.0) * 100; ?>
                <div class="p-4 rounded-2xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800/60 space-y-2">
                    <div class="flex items-center justify-between">
                        <span class="font-bold text-slate-900 dark:text-white"><?= e($m['name']) ?></span>
                        <span class="font-mono font-black text-sm text-purple-600 dark:text-purple-400"><?= number_format($m['score'], 2) ?></span>
                    </div>
                    <!-- Progress Bar -->
                    <div class="w-full h-2.5 rounded-full bg-slate-200 dark:bg-slate-800 overflow-hidden">
                        <div class="h-full bg-gradient-to-r from-purple-600 to-indigo-500 rounded-full" style="width: <?= $pct ?>%;"></div>
                    </div>
                    <p class="text-[10px] text-slate-500"><?= e($m['desc']) ?></p>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Evaluator Records Table -->
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-xl overflow-hidden">
        <div class="p-4 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between">
            <h3 class="font-heading font-black text-sm text-slate-900 dark:text-white">Survey Respondents & Qualitative Feedback</h3>
            <span class="text-xs font-bold text-slate-400"><?= count($evaluations) ?> evaluated forms</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-700 dark:text-slate-300">
                <thead class="bg-slate-50 dark:bg-slate-950 uppercase text-[10px] tracking-wider text-slate-500 border-b border-slate-200 dark:border-slate-800">
                    <tr>
                        <th class="py-3 px-4">Evaluator Name</th>
                        <th class="py-3 px-4">Role / Sector</th>
                        <th class="py-3 px-4">Organization</th>
                        <th class="py-3 px-4 text-center">Mean Score</th>
                        <th class="py-3 px-4">Verbal Interpretation</th>
                        <th class="py-3 px-4">Feedback / Observations</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800/60">
                    <?php if (empty($evaluations)): ?>
                        <tr>
                            <td colspan="6" class="text-center py-8 text-slate-400 italic">No evaluation records submitted yet.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($evaluations as $ev): ?>
                            <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/40">
                                <td class="py-3 px-4 font-bold text-slate-900 dark:text-white">
                                    <?= e($ev['evaluator_name']) ?>
                                </td>
                                <td class="py-3 px-4">
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-black uppercase bg-purple-100 dark:bg-purple-950 text-purple-700 dark:text-purple-300">
                                        <?= strtoupper(str_replace('_', ' ', e($ev['evaluator_role']))) ?>
                                    </span>
                                </td>
                                <td class="py-3 px-4 font-medium">
                                    <?= e($ev['organization']) ?>
                                </td>
                                <td class="py-3 px-4 text-center font-heading font-black text-sm text-purple-600 dark:text-purple-400">
                                    <?= number_format($ev['overall_mean'], 2) ?>
                                </td>
                                <td class="py-3 px-4 font-bold text-emerald-600 dark:text-emerald-400">
                                    <?= e($ev['verbal_interpretation']) ?>
                                </td>
                                <td class="py-3 px-4 text-slate-600 dark:text-slate-400">
                                    <p class="line-clamp-2"><?= e($ev['feedback_comments'] ?: 'Satisfies all healthcare workflow criteria.') ?></p>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>

