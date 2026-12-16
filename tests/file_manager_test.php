<?php
/**
 * Tests for the AI Proctor file manager.
 *
 * @package    block_ai_proctor
 * @copyright  2025 Medwax Corporation Africa Ltd.
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Tests for AI Proctor Moodle File API integration.
 *
 * @package    block_ai_proctor
 * @category   test
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace block_ai_proctor\local;

defined('MOODLE_INTERNAL') || die();

/**
 * Tests plugin file storage and deletion.
 *
 * @group block_ai_proctor
 * @covers \block_ai_proctor\local\file_manager
 */
class file_manager_test extends \advanced_testcase {

    /**
     * Verify evidence files are stored and deleted from Moodle file storage.
     */
    public function test_evidence_file_storage_and_deletion() {
        $this->resetAfterTest(true);
        $course = $this->getDataGenerator()->create_course();
        $record = (object)['id' => 42, 'courseid' => $course->id, 'evidence_path' => 'evidence.png'];

        $file = file_manager::save_evidence($course->id, $record->id, 'evidence.png', 'image-data');

        $this->assertSame('image-data', $file->get_content());
        $this->assertSame((int)$file->get_id(), (int)file_manager::get_evidence_file($record)->get_id());
        $this->assertSame(1, file_manager::delete_record_files($record));
        $this->assertFalse(file_manager::get_evidence_file($record));
    }

    /**
     * Verify archive and branding files are saved in their Moodle file areas.
     */
    public function test_archive_and_branding_file_storage() {
        $this->resetAfterTest(true);
        $systemcontext = \context_system::instance();

        file_manager::save_archive('violations_2026-12.json', '{"count":1}');
        $archive = get_file_storage()->get_file($systemcontext->id, 'block_ai_proctor',
            file_manager::FILEAREA_ARCHIVE, 0, '/', 'violations_2026-12.json');
        $this->assertSame('{"count":1}', $archive->get_content());

        file_manager::save_archive('violations_2026-12.json', '{"count":2}');
        $archive = get_file_storage()->get_file($systemcontext->id, 'block_ai_proctor',
            file_manager::FILEAREA_ARCHIVE, 0, '/', 'violations_2026-12.json');
        $this->assertSame('{"count":2}', $archive->get_content());

        file_manager::save_branding_logo(7, 'logo-data');
        $logo = get_file_storage()->get_file($systemcontext->id, 'block_ai_proctor',
            file_manager::FILEAREA_BRANDING, 7, '/', 'institution_7.png');
        $this->assertSame('logo-data', $logo->get_content());
        $this->assertStringContainsString('pluginfile.php', file_manager::get_branding_logo_url(7)->out(false));
    }
}
