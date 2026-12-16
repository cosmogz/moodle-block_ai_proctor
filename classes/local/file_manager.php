<?php
/**
 * Moodle File API helpers for AI Proctor files.
 *
 * @package    block_ai_proctor
 * @copyright  2026 AI Proctor
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace block_ai_proctor\local;

defined('MOODLE_INTERNAL') || die();

/**
 * Centralises file areas used by the plugin.
 */
class file_manager {

    /** @var string Evidence file area. */
    const FILEAREA_EVIDENCE = 'evidence';

    /** @var string Compressed evidence file area. */
    const FILEAREA_COMPRESSED = 'compressed_evidence';

    /** @var string Archive file area. */
    const FILEAREA_ARCHIVE = 'archives';

    /** @var string Branding logo file area. */
    const FILEAREA_BRANDING = 'branding_logo';

    /**
     * Store evidence for an evidence record.
     *
     * @param int $courseid Course ID.
     * @param int $itemid Evidence record ID.
     * @param string $filename File name.
     * @param string $content File contents.
     * @return \stored_file
     */
    public static function save_evidence($courseid, $itemid, $filename, $content) {
        return get_file_storage()->create_file_from_string([
            'contextid' => \context_course::instance($courseid)->id,
            'component' => 'block_ai_proctor',
            'filearea' => self::FILEAREA_EVIDENCE,
            'itemid' => $itemid,
            'filepath' => '/',
            'filename' => clean_param($filename, PARAM_FILE),
        ], $content);
    }

    /**
     * Get the evidence file attached to a record.
     *
     * @param \stdClass $record Evidence record.
     * @return \stored_file|false
     */
    public static function get_evidence_file($record) {
        $context = \context_course::instance($record->courseid);
        $storage = get_file_storage();
        if (!empty($record->evidence_path)) {
            $file = $storage->get_file($context->id, 'block_ai_proctor', self::FILEAREA_EVIDENCE,
                $record->id, '/', $record->evidence_path);
            if ($file) {
                return $file;
            }
        }

        $files = $storage->get_area_files($context->id, 'block_ai_proctor', self::FILEAREA_EVIDENCE,
            $record->id, 'filename', false);
        return reset($files) ?: false;
    }

    /**
     * Get files from a course file area.
     *
     * @param int $courseid Course ID.
     * @param string $filearea File area.
     * @return \stored_file[]
     */
    public static function get_course_files($courseid, $filearea) {
        return get_file_storage()->get_area_files(\context_course::instance($courseid)->id,
            'block_ai_proctor', $filearea, false, 'filepath, filename', false);
    }

    /**
     * Get evidence and compressed evidence files attached to a record.
     *
     * @param \stdClass $record Evidence record.
     * @return \stored_file[]
     */
    public static function get_record_files($record) {
        $context = \context_course::instance($record->courseid);
        $storage = get_file_storage();
        $files = [];
        foreach ([self::FILEAREA_EVIDENCE, self::FILEAREA_COMPRESSED] as $filearea) {
            $files = array_merge($files, $storage->get_area_files($context->id, 'block_ai_proctor',
                $filearea, $record->id, 'filename', false));
        }
        return $files;
    }

    /**
     * Delete evidence and compressed evidence attached to a record.
     *
     * @param \stdClass $record Evidence record.
     * @return int Number of files deleted.
     */
    public static function delete_record_files($record) {
        $deleted = 0;
        foreach (self::get_record_files($record) as $file) {
            $file->delete();
            $deleted++;
        }
        return $deleted;
    }

    /**
     * Store or replace a compressed evidence file.
     *
     * @param int $courseid Course ID.
     * @param int $itemid Evidence record ID.
     * @param string $filename File name.
     * @param string $content Compressed contents.
     * @return \stored_file
     */
    public static function save_compressed_evidence($courseid, $itemid, $filename, $content) {
        $contextid = \context_course::instance($courseid)->id;
        $storage = get_file_storage();
        $filename = clean_param($filename, PARAM_FILE);
        $file = $storage->get_file($contextid, 'block_ai_proctor', self::FILEAREA_COMPRESSED,
            $itemid, '/', $filename);
        if ($file) {
            $file->delete();
        }
        return $storage->create_file_from_string([
            'contextid' => $contextid,
            'component' => 'block_ai_proctor',
            'filearea' => self::FILEAREA_COMPRESSED,
            'itemid' => $itemid,
            'filepath' => '/',
            'filename' => $filename,
        ], $content);
    }

    /**
     * Store or replace a monthly archive JSON file.
     *
     * @param string $filename File name.
     * @param string $content File contents.
     * @return \stored_file
     */
    public static function save_archive($filename, $content) {
        $contextid = \context_system::instance()->id;
        $storage = get_file_storage();
        $filename = clean_param($filename, PARAM_FILE);
        $file = $storage->get_file($contextid, 'block_ai_proctor', self::FILEAREA_ARCHIVE,
            0, '/', $filename);
        if ($file) {
            $file->delete();
        }
        return $storage->create_file_from_string([
            'contextid' => $contextid,
            'component' => 'block_ai_proctor',
            'filearea' => self::FILEAREA_ARCHIVE,
            'itemid' => 0,
            'filepath' => '/',
            'filename' => $filename,
        ], $content);
    }

    /**
     * Store a branding logo.
     *
     * @param int $institutionid Institution ID.
     * @param string $content File contents.
     * @return \stored_file
     */
    public static function save_branding_logo($institutionid, $content) {
        $contextid = \context_system::instance()->id;
        $storage = get_file_storage();
        $filename = 'institution_' . (int)$institutionid . '.png';
        $file = $storage->get_file($contextid, 'block_ai_proctor', self::FILEAREA_BRANDING,
            $institutionid, '/', $filename);
        if ($file) {
            $file->delete();
        }
        return $storage->create_file_from_string([
            'contextid' => $contextid,
            'component' => 'block_ai_proctor',
            'filearea' => self::FILEAREA_BRANDING,
            'itemid' => $institutionid,
            'filepath' => '/',
            'filename' => $filename,
        ], $content);
    }

    /**
     * Create a pluginfile URL for a branding logo.
     *
     * @param int $institutionid Institution ID.
     * @return \moodle_url
     */
    public static function get_branding_logo_url($institutionid) {
        return \moodle_url::make_pluginfile_url(\context_system::instance()->id, 'block_ai_proctor',
            self::FILEAREA_BRANDING, $institutionid, '/', 'institution_' . (int)$institutionid . '.png');
    }
}
