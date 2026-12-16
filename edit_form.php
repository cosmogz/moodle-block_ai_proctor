<?php
/**
 * AI Proctor block edit form.
 *
 * @package    block_ai_proctor
 * @copyright  2025 Medwax Corporation Africa Ltd.
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

class block_ai_proctor_edit_form extends block_edit_form {
    protected function specific_definition($mform) {
        $mform->addElement('header', 'config', get_string('settings', 'block_ai_proctor'));
        $mform->addElement('selectyesno', 'config_enabled', get_string('enableproctoring', 'block_ai_proctor'));
        $mform->setDefault('config_enabled', 0);
        $mform->addElement('static', 'desc', '', get_string('enableonlyforexams', 'block_ai_proctor'));
    }
}
