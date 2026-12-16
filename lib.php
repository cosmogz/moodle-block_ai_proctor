<?php
/**
 * Plugin file serving callback.
 *
 * @package    block_ai_proctor
 * @copyright  2025 Medwax Corporation Africa Ltd.
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

/**
 * Serve AI Proctor evidence and branding files.
 *
 * @param stdClass $course Course object.
 * @param stdClass|null $cm Course module (unused).
 * @param context $context File context.
 * @param string $filearea File area.
 * @param array $args Remaining path arguments.
 * @param bool $forcedownload Whether to force download.
 * @param array $options Additional options.
 * @return bool
 */
function block_ai_proctor_pluginfile($course, $cm, $context, $filearea, $args, $forcedownload, array $options = []) {
    global $DB;

    if ($filearea === \block_ai_proctor\local\file_manager::FILEAREA_BRANDING) {
        if ($context->contextlevel !== CONTEXT_SYSTEM || count($args) !== 2) {
            return false;
        }
        require_login();
        $itemid = (int)array_shift($args);
        $filename = clean_param(array_shift($args), PARAM_FILE);
        $file = get_file_storage()->get_file($context->id, 'block_ai_proctor', $filearea, $itemid, '/', $filename);
        if (!$file || $file->is_directory()) {
            return false;
        }
        send_stored_file($file, 0, 0, false, $options);
    }

    if ($filearea !== \block_ai_proctor\local\file_manager::FILEAREA_EVIDENCE ||
            $context->contextlevel !== CONTEXT_COURSE || count($args) !== 2) {
        return false;
    }

    require_login($course);
    require_capability('moodle/grade:viewall', $context);
    $itemid = (int)array_shift($args);
    $filename = clean_param(array_shift($args), PARAM_FILE);
    $record = $DB->get_record('block_ai_proctor', ['id' => $itemid, 'courseid' => $course->id]);
    if (!$record) {
        return false;
    }

    $file = get_file_storage()->get_file($context->id, 'block_ai_proctor', $filearea, $itemid, '/', $filename);
    if (!$file || $file->is_directory()) {
        return false;
    }
    send_stored_file($file, 0, 0, false, $options);
}
