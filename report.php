<?php
require_once('../../config.php');

global $DB, $USER, $CFG, $PAGE, $OUTPUT;

// 1. GET PARAMETERS
$courseid = required_param('courseid', PARAM_INT);
$action   = optional_param('action', '', PARAM_ALPHA);
$target   = optional_param('target', 0, PARAM_INT);

// 2. SECURITY
require_login($courseid);
$context = context_course::instance($courseid);
require_capability('moodle/grade:viewall', $context);

// 3. HANDLE ACTIONS (Kill Switch)
if ($action === 'ban' && $target && confirm_sesskey()) {
    $record = new stdClass();
    $record->courseid = $courseid;
    $record->userid = $target;
    $record->imagedata = 'banned'; 
    $record->message = '❌ DISQUALIFIED BY TEACHER';
    $record->timecreated = time();
    $DB->insert_record('block_ai_proctor', $record);
    redirect(new moodle_url('/blocks/ai_proctor/report.php', ['courseid' => $courseid]), 'Student Disqualified.', null, \core\output\notification::NOTIFY_SUCCESS);
}

// 4. GET STUDENT DATA (Aggregated)
// Sorts by Violation Count DESC (Red flag students at top)
$sql = "SELECT u.id, u.firstname, u.lastname, u.email, u.picture, u.imagealt,
               COUNT(p.id) as violations, 
               MAX(p.timecreated) as last_violation
        FROM {user} u
        JOIN {block_ai_proctor} p ON p.userid = u.id
        WHERE p.courseid = ? AND p.imagedata != 'banned'
        GROUP BY u.id, u.firstname, u.lastname, u.email, u.picture, u.imagealt
        ORDER BY violations DESC";

$students = $DB->get_records_sql($sql, [$courseid]);

// 5. SETUP PAGE
$PAGE->set_url(new moodle_url('/blocks/ai_proctor/report.php', ['courseid' => $courseid]));
$PAGE->set_context($context);
$PAGE->set_title('Proctor Command Center');
$PAGE->set_heading('🛡️ AI Proctor Command Center');
$PAGE->set_pagelayout('report');

echo $OUTPUT->header();
?>

<div class="block_ai_proctor_report">
<div class="main-header">
    <h1>🛡️ AI Proctor Command Center</h1>
    <p>Real-time exam monitoring and violation management system</p>
</div>

<div class="row mb-4">
    <div class="col-md-4">
        <div class="stat-box">
            <span class="stat-num"><?php echo count($students); ?></span>
            <span class="stat-label">Students Monitored</span>
        </div>
    </div>
    <div class="col-md-4">
        <div class="stat-box">
            <?php $high = array_filter($students, function($s){ return $s->violations >= 5; }); ?>
            <span class="stat-num stat-num-high"><?php echo count($high); ?></span>
            <span class="stat-label">High Risk</span>
        </div>
    </div>
    <div class="col-md-4">
        <div class="stat-box">
            <?php $totalViolations = array_sum(array_map(function($s){ return $s->violations; }, $students)); ?>
            <span class="stat-num stat-num-total"><?php echo $totalViolations; ?></span>
            <span class="stat-label">Total Violations</span>
        </div>
    </div>
</div>

<div class="section-header">
    <span>⚠️</span>
    <span>Risk Leaderboard</span>
</div>

<?php if (empty($students)): ?>
    <div class="alert alert-info">No monitoring data yet. Waiting for students...</div>
<?php endif; ?>

<div class="container-fluid p-0">
    <?php foreach ($students as $student): ?>
        <?php 
            $v = $student->violations;
            $risk = ($v >= 5) ? 'risk-high' : (($v >= 3) ? 'risk-med' : 'risk-low');
            $pct = min(100, ($v / 10) * 100);
            
            $userObj = (object)['id'=>$student->id, 'picture'=>$student->picture, 'firstname'=>$student->firstname, 'lastname'=>$student->lastname, 'email'=>$student->email, 'imagealt'=>$student->imagealt];
            $avatar = $OUTPUT->user_picture($userObj, array('size' => 50));
        ?>

        <div class="card risk-card <?php echo $risk; ?>">
            <div class="card-body">
                <div class="row align-items-center">
                    <div class="col-md-4 d-flex align-items-center">
                        <div class="report-avatar"><?php echo $avatar; ?></div>
                        <div>
                            <h5 class="m-0 font-weight-bold"><?php echo fullname($student); ?></h5>
                            <small class="text-muted"><?php echo $student->email; ?></small>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="d-flex justify-content-between">
                            <strong>Violations: <?php echo $v; ?></strong>
                            <small class="text-muted">Last: <?php echo userdate($student->last_violation, '%H:%M'); ?></small>
                        </div>
                        <div class="heat-bar-bg"><div class="heat-bar-fill heat-bar-fill-<?php echo (int) $pct; ?>"></div></div>
                    </div>
                    <div class="col-md-4 text-right">
                        <a href="report_detail.php?courseid=<?php echo $courseid; ?>&userid=<?php echo $student->id; ?>" class="btn btn-sm btn-modern btn-modern-primary report-evidence-link">
                            🕵️ View Evidence
                        </a>
                        
                        <form method="post" class="report-ban-form">
                            <input type="hidden" name="action" value="ban">
                            <input type="hidden" name="target" value="<?php echo $student->id; ?>">
                            <input type="hidden" name="courseid" value="<?php echo $courseid; ?>">
                            <input type="hidden" name="sesskey" value="<?php echo sesskey(); ?>">
                            <button type="submit" class="btn btn-sm btn-modern btn-modern-danger" onclick="return confirm('DISQUALIFY STUDENT?\n\nThis will block all future uploads and mark the student for review.\n\nContinue?')">Disqualify</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<?php
echo '</div>';
echo $OUTPUT->footer();
?>
