<?php
defined('MOODLE_INTERNAL') || die();

class block_ai_proctor_edit_form extends block_edit_form {
    protected function specific_definition($mform) {
        $mform->addElement('header', 'config', get_string('settings', 'block_ai_proctor'));
        $mform->addElement('selectyesno', 'config_enabled', get_string('enableproctoring', 'block_ai_proctor'));
        $mform->setDefault('config_enabled', 0);
        $mform->addElement('static', 'desc', '', get_string('enableproctoring_help', 'block_ai_proctor'));
    }
}
