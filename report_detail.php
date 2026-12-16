<?php
/**
 * AI Proctor evidence detail report.
 *
 * @package    block_ai_proctor
 * @copyright  2025 Medwax Corporation Africa Ltd.
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once('../../config.php');

defined('MOODLE_INTERNAL') || die();

global $DB, $USER, $PAGE, $OUTPUT;

// 1. GET PARAMETERS
$courseid = required_param('courseid', PARAM_INT);
$userid   = required_param('userid', PARAM_INT);

// 2. SECURITY CHECKS
require_login();
$context = context_course::instance($courseid);
// Only Teachers and Admins can view this
require_capability('moodle/grade:viewall', $context);

// 3. SETUP PAGE
$PAGE->set_url(new moodle_url('/blocks/ai_proctor/report_detail.php', ['courseid'=>$courseid, 'userid'=>$userid]));
$PAGE->set_context($context);
$PAGE->set_title(get_string('evidencedetail', 'block_ai_proctor'));
$PAGE->set_heading(get_string('evidencedetail', 'block_ai_proctor'));
$PAGE->set_pagelayout('popup'); 

echo $OUTPUT->header();

// 4. DISPLAY HEADER
$user = $DB->get_record('user', ['id' => $userid]);
echo "<h3>" . get_string('evidencefor', 'block_ai_proctor') . ": " . fullname($user) . "</h3>";
echo "<a href='report.php?courseid=$courseid' class='btn btn-secondary mb-3'>" .
    get_string('backtodashboard', 'block_ai_proctor') . "</a>";

// 5. GET EVIDENCE RECORDS
$records = $DB->get_records('block_ai_proctor', ['courseid' => $courseid, 'userid' => $userid], 'timestamp DESC');

if (!$records) {
    echo "<div class='alert alert-success'>" . get_string('noviolations', 'block_ai_proctor') . "</div>";
} else {
    echo "<div class='row'>";
    foreach ($records as $r) {
        // Skip the special "Banned" marker record
        if ($r->imagedata === 'banned') continue;

        $file = \block_ai_proctor\local\file_manager::get_evidence_file($r);
        if (!$file) {
            continue;
        }
        $img_url = moodle_url::make_pluginfile_url($context->id, 'block_ai_proctor',
            \block_ai_proctor\local\file_manager::FILEAREA_EVIDENCE, $r->id, '/', $file->get_filename());
        
        $time = userdate(isset($r->timestamp) ? $r->timestamp : 0, '%H:%M:%S');
        $message = !empty($r->violation_type) ? $r->violation_type : $r->message;
        $violationstrings = [
            'No Face' => 'violationnoface',
            'Talking' => 'violationtalking',
            'Turning Left' => 'violationleft',
            'Turning Right' => 'violationright',
            'Looking Down' => 'violationdown',
        ];
        if (isset($violationstrings[$message])) {
            $message = get_string($violationstrings[$message], 'block_ai_proctor');
        }
        $color = ($r->violation_type === 'No Face' || $r->message === 'No Face') ? 'text-danger' : 'text-warning';

        echo "<div class='col-md-3 mb-4'>";
        echo "<div class='card shadow-sm'>";
        
        // Image Thumbnail
        echo "<a href='" . $img_url->out(false) . "' target='_blank'>
                <img src='" . $img_url->out(false) . "' class='card-img-top block_ai_proctor-evidence-thumbnail'>
              </a>";
              
        // Evidence Info
        echo "<div class='card-body p-2 text-center'>";
        echo "<strong class='$color'>" . s($message) . "</strong><br>";
        echo "<small class='text-muted'>$time</small>";
        echo "</div>";
        
        echo "</div>";
        echo "</div>";
    }
    echo "</div>";
}

echo $OUTPUT->footer();