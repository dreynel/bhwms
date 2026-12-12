<?php
require_once __DIR__ . '/../includes/functions.php';
require_login();
redirect('admin/index.php');

$pdo = get_db_connection();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        die('Invalid CSRF token.');
    }

    $evaluatorName = trim($_POST['evaluator_name'] ?? '');
    $evaluatorRole = trim($_POST['evaluator_role'] ?? 'bhw');
    $organization = trim($_POST['organization'] ?? 'Barangay Health Center');
    
    $fScore = (float)($_POST['score_functional_suitability'] ?? 5.0);
    $pScore = (float)($_POST['score_performance_efficiency'] ?? 5.0);
    $cScore = (float)($_POST['score_compatibility'] ?? 5.0);
    $uScore = (float)($_POST['score_usability'] ?? 5.0);
    $rScore = (float)($_POST['score_reliability'] ?? 5.0);
    $sScore = (float)($_POST['score_security'] ?? 5.0);
    $mScore = (float)($_POST['score_maintainability'] ?? 5.0);
    $portScore = (float)($_POST['score_portability'] ?? 5.0);
    
    $feedback = trim($_POST['feedback_comments'] ?? '');

    if (empty($evaluatorName) || empty($organization)) {
        $error = 'Please provide your name and organization.';
    } else {
        $scores = [$fScore, $pScore, $cScore, $uScore, $rScore, $sScore, $mScore, $portScore];
        $mean = calculate_iso_mean($scores);
        $interpretation = get_iso_interpretation($mean);

        $stmt = $pdo->prepare("
            INSERT INTO iso_evaluations
            (evaluator_name, evaluator_role, organization, score_functional_suitability, score_performance_efficiency, score_compatibility, score_usability, score_reliability, score_security, score_maintainability, score_portability, overall_mean, verbal_interpretation, feedback_comments, created_at, updated_at)
            VALUES
            (:name, :role, :org, :f, :p, :c, :u, :r, :s, :m, :port, :mean, :interp, :comments, NOW(), NOW())
        ");
        $stmt->execute([
            'name' => $evaluatorName,
            'role' => $evaluatorRole,
            'org' => $organization,
            'f' => $fScore,
            'p' => $pScore,
            'c' => $cScore,
            'u' => $uScore,
            'r' => $rScore,
            's' => $sScore,
            'm' => $mScore,
            'port' => $portScore,
            'mean' => $mean,
            'interp' => $interpretation,
            'comments' => $feedback
        ]);

        set_flash('success', "ISO/IEC 25010 evaluation submitted! Overall rating: {$mean} ({$interpretation})");
        redirect('iso_evaluation/index.php');
    }
}

define('PAGE_TITLE', 'ISO/IEC 25010 Evaluation Form');
define('ACTIVE_NAV', 'iso_evaluation');

include __DIR__ . '/../includes/header.php';
?>

<div class="max-w-3xl mx-auto space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="font-heading text-2xl font-black text-slate-900 dark:text-white">ISO/IEC 25010:2011 Evaluation Form</h1>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Specific Objective 6: Standardized Software Product Quality Instrument (5-Point Likert Scale)</p>
        </div>
        <a href="<?= base_url('iso_evaluation/index.php') ?>" class="px-4 py-2 bg-slate-200 dark:bg-slate-800 text-slate-700 dark:text-slate-300 rounded-xl text-xs font-bold hover:bg-slate-300 transition">
            &larr; Back to Results
        </a>
    </div>

    <?php if ($error): ?>
        <div class="p-4 rounded-2xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 text-rose-700 dark:text-rose-300 text-xs font-semibold">
            <i class="fa-solid fa-circle-exclamation mr-1.5 text-rose-500"></i> <?= e($error) ?>
        </div>
    <?php endif; ?>

    <div class="bg-white dark:bg-slate-900 rounded-3xl p-6 sm:p-8 border border-slate-200 dark:border-slate-800 shadow-xl">
        <form method="POST" action="create.php" oninput="calculateLiveMean()" class="space-y-5 text-xs">
            <?= csrf_field() ?>

            <!-- Respondent Info -->
            <div class="p-4 rounded-2xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 space-y-3">
                <h4 class="font-bold text-xs uppercase tracking-wider text-slate-800 dark:text-slate-200">
                    Evaluator Demographics & Affiliation
                </h4>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label class="block font-bold text-slate-700 dark:text-slate-300 uppercase mb-1">Evaluator Full Name *</label>
                        <input type="text" name="evaluator_name" value="<?= e(current_user()['name']) ?>" required class="w-full p-2.5 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl text-slate-900 dark:text-white">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 dark:text-slate-300 uppercase mb-1">Role in Evaluation *</label>
                        <select name="evaluator_role" required class="w-full p-2.5 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl text-slate-900 dark:text-white">
                            <option value="it_expert">IT Expert / Systems Auditor</option>
                            <option value="supervisor">Healthcare Supervisor / Doctor</option>
                            <option value="bhw" selected>Barangay Health Worker (BHW)</option>
                            <option value="resident">Barangay Resident</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 dark:text-slate-300 uppercase mb-1">Organization / Station *</label>
                        <input type="text" name="organization" value="Barangay Pasil Health Center" required class="w-full p-2.5 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl text-slate-900 dark:text-white">
                    </div>
                </div>
            </div>

            <!-- 8 ISO Characteristics Questions -->
            <div class="space-y-4">
                <h4 class="font-bold text-xs uppercase tracking-wider text-purple-700 dark:text-purple-400">
                    ISO/IEC 25010 Quality Characteristics Rating (Scale: 1.00 = Poor to 5.00 = Excellent)
                </h4>

                <?php
                $questions = [
                    ['id' => 'score_functional_suitability', 'title' => '1. Functional Suitability', 'sub' => 'Does the system provide complete and accurate functions for profiling, visit scheduling, and GPS tracking?'],
                    ['id' => 'score_performance_efficiency', 'title' => '2. Performance Efficiency', 'sub' => 'How responsive and resource-efficient is the software during live field operations?'],
                    ['id' => 'score_compatibility', 'title' => '3. Compatibility', 'sub' => 'Does the system operate reliably across various mobile web browsers, laptops, and operating systems?'],
                    ['id' => 'score_usability', 'title' => '4. Usability', 'sub' => 'Is the user interface easy to navigate, intuitive, and learnable for Barangay Health Workers?'],
                    ['id' => 'score_reliability', 'title' => '5. Reliability', 'sub' => 'Does the application maintain consistency, recover from errors gracefully, and protect data against loss?'],
                    ['id' => 'score_security', 'title' => '6. Security', 'sub' => 'Are patient records, administrative credentials, and role privileges securely protected?'],
                    ['id' => 'score_maintainability', 'title' => '7. Maintainability', 'sub' => 'Is the system architecture modular, easy to configure on standard hostings, and cleanly organized?'],
                    ['id' => 'score_portability', 'title' => '8. Portability', 'sub' => 'Can the application be deployed smoothly to standard shared hosting (e.g. Hostinger, cPanel) without framework dependencies?'],
                ];
                ?>

                <div class="space-y-3">
                    <?php foreach ($questions as $q): ?>
                        <div class="p-3.5 rounded-2xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800/60 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div class="space-y-0.5">
                                <span class="font-bold text-slate-900 dark:text-white"><?= e($q['title']) ?></span>
                                <p class="text-[11px] text-slate-500"><?= e($q['sub']) ?></p>
                            </div>
                            <div class="flex items-center space-x-2 self-end sm:self-auto flex-shrink-0">
                                <input type="number" step="0.05" min="1.0" max="5.0" id="<?= $q['id'] ?>" name="<?= $q['id'] ?>" value="4.80" required class="iso-score-input w-20 p-2 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl font-mono font-bold text-center text-purple-700 dark:text-purple-400">
                                <span class="text-slate-400 font-bold">/ 5.0</span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Live Overall Score Preview -->
            <div class="p-4 rounded-2xl bg-purple-50 dark:bg-purple-950/40 border border-purple-200 dark:border-purple-800 flex items-center justify-between">
                <div>
                    <span class="text-[10px] font-bold uppercase tracking-wider text-purple-800 dark:text-purple-300">Live Calculated Overall Mean</span>
                    <p id="live_interpretation" class="font-bold text-sm text-purple-900 dark:text-purple-200">Excellent (Very High Quality)</p>
                </div>
                <div id="live_mean" class="font-heading font-black text-3xl text-purple-700 dark:text-purple-400">4.80</div>
            </div>

            <div>
                <label class="block font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1">Qualitative Feedback & Comments</label>
                <textarea name="feedback_comments" rows="3" placeholder="Provide technical recommendations, field user feedback, or general assessment..." class="w-full p-3 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl text-slate-900 dark:text-white"></textarea>
            </div>

            <div class="pt-4 flex items-center justify-end space-x-3">
                <a href="<?= base_url('iso_evaluation/index.php') ?>" class="px-5 py-2.5 rounded-xl bg-slate-200 dark:bg-slate-800 text-slate-700 dark:text-slate-300 font-bold hover:bg-slate-300 transition">Cancel</a>
                <button type="submit" class="px-6 py-2.5 rounded-xl bg-purple-600 hover:bg-purple-500 text-white font-black shadow-lg shadow-purple-700/20 transition">Submit ISO/IEC Evaluation</button>
            </div>
        </form>
    </div>
</div>

<script>
    function calculateLiveMean() {
        const inputs = document.querySelectorAll('.iso-score-input');
        let total = 0;
        let count = 0;
        inputs.forEach(input => {
            const val = parseFloat(input.value);
            if (!isNaN(val)) {
                total += val;
                count++;
            }
        });
        const mean = count > 0 ? (total / count).toFixed(2) : '0.00';
        document.getElementById('live_mean').innerText = mean;

        let interp = 'Poor (Unacceptable Quality)';
        const num = parseFloat(mean);
        if (num >= 4.50) interp = 'Excellent (Very High Quality)';
        else if (num >= 3.50) interp = 'Very Satisfactory (High Quality)';
        else if (num >= 2.50) interp = 'Satisfactory (Moderate Quality)';
        else if (num >= 1.50) interp = 'Fair (Needs Improvement)';

        document.getElementById('live_interpretation').innerText = interp;
    }
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>

