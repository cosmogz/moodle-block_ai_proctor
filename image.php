<?php
/**
 * Serve AI Proctor evidence images.
 *
 * @package    block_ai_proctor
 * @copyright  2025 Medwax Corporation Africa Ltd.
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once('../../config.php');

global $DB;

$evidenceid = optional_param('id', 0, PARAM_INT);
$filename = optional_param('file', '', PARAM_FILE);

require_login();

if ($evidenceid) {
    $record = $DB->get_record('block_ai_proctor', ['id' => $evidenceid], '*', MUST_EXIST);
} else if ($filename !== '') {
    $record = $DB->get_record('block_ai_proctor', ['evidence_path' => $filename]);
    if (!$record) {
        $record = $DB->get_record('block_ai_proctor', ['imagedata' => $filename]);
    }
    if (!$record) {
        throw new \moodle_exception('filenotfound', 'error');
    }
} else {
    throw new \moodle_exception('missingparam', 'error', '', 'id');
}

$context = context_course::instance($record->courseid);
require_capability('moodle/grade:viewall', $context);

$file = \block_ai_proctor\local\file_manager::get_evidence_file($record);
if (!$file || $file->is_directory()) {
    throw new \moodle_exception('filenotfound', 'error');
}

send_stored_file($file, 0, 0, false);
