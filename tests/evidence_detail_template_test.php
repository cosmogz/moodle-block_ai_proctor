<?php
/**
 * Unit tests for the evidence detail template.
 *
 * @package    block_ai_proctor
 * @category   test
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace block_ai_proctor;

defined('MOODLE_INTERNAL') || die();

/**
 * Tests for evidence detail template rendering.
 *
 * @group block_ai_proctor
 */
class evidence_detail_template_test extends \advanced_testcase {

    /**
     * The template escapes dynamic evidence values.
     *
     * @coversNothing
     */
    public function test_evidence_values_are_escaped(): void {
        global $OUTPUT;

        $html = $OUTPUT->render_from_template('block_ai_proctor/evidence_detail', [
            'studentname' => 'Student',
            'backurl' => '/blocks/ai_proctor/report.php?courseid=2',
            'has_evidence' => true,
            'evidence' => [[
                'imageurl' => '/blocks/ai_proctor/image.php?file=evidence.png%22%20onerror%3Dalert(1)',
                'message' => '<script>alert(1)</script>',
                'messageclass' => 'text-warning',
                'time' => '12:00:00',
            ]],
        ]);

        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $html);
        $this->assertStringContainsString('rel="noopener noreferrer"', $html);
    }

    /**
     * The template displays the empty state when there are no evidence records.
     *
     * @coversNothing
     */
    public function test_empty_evidence_state(): void {
        global $OUTPUT;

        $html = $OUTPUT->render_from_template('block_ai_proctor/evidence_detail', [
            'studentname' => 'Student',
            'backurl' => '/blocks/ai_proctor/report.php?courseid=2',
            'has_evidence' => false,
            'evidence' => [],
        ]);

        $this->assertStringContainsString('No violations found for this student.', $html);
    }
}
