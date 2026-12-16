<?php
/**
 * AI Proctor command centre report.
 *
 * @package    block_ai_proctor
 * @copyright  2025 Medwax Corporation Africa Ltd.
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once('../../config.php');

global $DB, $USER, $CFG, $PAGE, $OUTPUT;

defined('MOODLE_INTERNAL') || die();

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
    $record->message = get_string('disqualifiedbyteacher', 'block_ai_proctor');
    $record->timestamp = time();
    $record->violation_type = 'disqualified';
    $DB->insert_record('block_ai_proctor', $record);
    redirect(new moodle_url('/blocks/ai_proctor/report.php', ['courseid' => $courseid]),
        get_string('studentdisqualified', 'block_ai_proctor'), null, \core\output\notification::NOTIFY_SUCCESS);
}

// 4. GET STUDENT DATA (Aggregated)
// Sorts by Violation Count DESC (Red flag students at top)
$sql = "SELECT u.id, u.firstname, u.lastname, u.email, u.picture, u.imagealt,
               COUNT(p.id) as violations, 
               MAX(p.timestamp) as last_violation
        FROM {user} u
        JOIN {block_ai_proctor} p ON p.userid = u.id
        WHERE p.courseid = ? AND p.imagedata != 'banned'
        GROUP BY u.id, u.firstname, u.lastname, u.email, u.picture, u.imagealt
        ORDER BY violations DESC";

$students = $DB->get_records_sql($sql, [$courseid]);

// 5. SETUP PAGE
$PAGE->set_url(new moodle_url('/blocks/ai_proctor/report.php', ['courseid' => $courseid]));
$PAGE->set_context($context);
$PAGE->set_title(get_string('commandcentre', 'block_ai_proctor'));
$PAGE->set_heading(get_string('commandcentre', 'block_ai_proctor'));
$PAGE->set_pagelayout('report');

echo $OUTPUT->header();
?>
<?php
$highcount = 0;
$totalviolations = 0;
$rows = [];
foreach ($students as $student) {
    $v = (int)$student->violations;
    $highcount += ($v >= 5) ? 1 : 0;
    $totalviolations += $v;
    $risk = ($v >= 5) ? 'risk-high' : (($v >= 3) ? 'risk-med' : 'risk-low');
    $pct = min(100, ($v / 10) * 100);
    $fillclass = ($v >= 5) ? 'heat-high' : (($v >= 3) ? 'heat-medium' : 'heat-low');
    $pctclass = 'heat-pct-' . (int)(($pct / 10));
    $userobj = (object)['id' => $student->id, 'picture' => $student->picture,
        'firstname' => $student->firstname, 'lastname' => $student->lastname,
        'email' => $student->email, 'imagealt' => $student->imagealt];
    $rows[] = [
        'risk' => $risk,
        'fillclass' => $fillclass,
        'pctclass' => $pctclass,
        'avatar' => $OUTPUT->user_picture($userobj, ['size' => 50]),
        'fullname' => fullname($student),
        'email' => s($student->email),
        'violations' => $v,
        'last' => userdate($student->last_violation, '%H:%M'),
        'pct' => $pct,
        'userid' => $student->id,
        'courseid' => $courseid,
        'sesskey' => sesskey(),
    ];
}

$templatecontext = [
    'courseid' => $courseid,
    'studentcount' => count($students),
    'highcount' => $highcount,
    'totalviolations' => $totalviolations,
    'studentsempty' => empty($students),
    'rows' => $rows,
    'commandcentre' => get_string('commandcentre', 'block_ai_proctor'),
    'commandcentredesc' => get_string('commandcentredesc', 'block_ai_proctor'),
    'studentsmonitored' => get_string('studentsmonitored', 'block_ai_proctor'),
    'highrisk' => get_string('highrisk', 'block_ai_proctor'),
    'totalviolationslabel' => get_string('totalviolations', 'block_ai_proctor'),
    'riskleaderboard' => get_string('riskleaderboard', 'block_ai_proctor'),
    'nomonitoringdata' => get_string('nomonitoringdata', 'block_ai_proctor'),
    'violationslabel' => get_string('violations', 'block_ai_proctor'),
    'lastlabel' => get_string('last', 'block_ai_proctor'),
    'viewevidence' => get_string('viewevidence', 'block_ai_proctor'),
    'disqualify' => get_string('disqualify', 'block_ai_proctor'),
    'disqualifyconfirm' => get_string('disqualifystudentconfirm', 'block_ai_proctor'),
];
echo $OUTPUT->render_from_template('block_ai_proctor/report', $templatecontext);
echo $OUTPUT->footer();
