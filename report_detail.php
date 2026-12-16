<?php
require_once('../../config.php');

global $DB, $PAGE, $OUTPUT;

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
$PAGE->set_title('Evidence Detail');
$PAGE->set_heading('🕵️ Evidence Detail');
$PAGE->set_pagelayout('popup'); 

echo $OUTPUT->header();

// 4. GET STUDENT AND EVIDENCE RECORDS
$user = $DB->get_record('user', ['id' => $userid]);
$records = $DB->get_records('block_ai_proctor', ['courseid' => $courseid, 'userid' => $userid], 'timecreated DESC');

$evidence = [];
foreach ($records as $record) {
    // Skip the special "Banned" marker record.
    if ($record->imagedata === 'banned') {
        continue;
    }

    $evidence[] = [
        'imageurl' => (new moodle_url('/blocks/ai_proctor/image.php', ['file' => $record->imagedata]))->out(false),
        'message' => $record->message,
        'messageclass' => $record->message === 'No Face' ? 'text-danger' : 'text-warning',
        'time' => userdate($record->timecreated, '%H:%M:%S'),
    ];
}

echo $OUTPUT->render_from_template('block_ai_proctor/evidence_detail', [
    'studentname' => fullname($user),
    'backurl' => (new moodle_url('/blocks/ai_proctor/report.php', ['courseid' => $courseid]))->out(false),
    'evidence' => $evidence,
    'has_evidence' => !empty($evidence),
]);

echo $OUTPUT->footer();