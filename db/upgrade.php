<?php
/**
 * AI Proctor Block Database Upgrade Script
 * 
 * @package    block_ai_proctor
 * @copyright  2025 Medwax Corporation Africa Ltd.
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

function xmldb_block_ai_proctor_upgrade($oldversion) {
    global $DB;
    $dbman = $DB->get_manager();

    if ($oldversion < 2025012201) {
        
        // Define main evidence table
        $table = new xmldb_table('block_ai_proctor');
        
        // Add new fields for enterprise features
        $field = new xmldb_field('violation_type', XMLDB_TYPE_CHAR, '255', null, XMLDB_NOTNULL, null, 'Unknown');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        
        $field = new xmldb_field('evidence_type', XMLDB_TYPE_CHAR, '20', null, null, null, 'image');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        
        $field = new xmldb_field('evidence_path', XMLDB_TYPE_CHAR, '500', null, null, null, null);
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        
        $field = new xmldb_field('severity', XMLDB_TYPE_CHAR, '20', null, null, null, 'low');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        
        $field = new xmldb_field('status', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, 'active');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        
        $field = new xmldb_field('duration', XMLDB_TYPE_INTEGER, '10', null, null, null, null);
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        
        $field = new xmldb_field('reviewed_by', XMLDB_TYPE_INTEGER, '10', null, null, null, null);
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        
        $field = new xmldb_field('review_notes', XMLDB_TYPE_TEXT, null, null, null, null, null);
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        
        $field = new xmldb_field('timereviewed', XMLDB_TYPE_INTEGER, '10', null, null, null, null);
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Migrate legacy 'message' field to 'violation_type' if exists
        $legacy_field = new xmldb_field('message', XMLDB_TYPE_CHAR, '255');
        if ($dbman->field_exists($table, $legacy_field)) {
            // Copy data to new field
            $DB->execute("UPDATE {block_ai_proctor} SET violation_type = message WHERE violation_type = 'Unknown' OR violation_type IS NULL");
            // Keep legacy field for backward compatibility
        }
        
        // Create performance indexes
        $index = new xmldb_index('course_user_idx', XMLDB_INDEX_NOTUNIQUE, ['courseid', 'userid']);
        if (!$dbman->index_exists($table, $index)) {
            $dbman->add_index($table, $index);
        }
        
        $index = new xmldb_index('course_status_idx', XMLDB_INDEX_NOTUNIQUE, ['courseid', 'status']);
        if (!$dbman->index_exists($table, $index)) {
            $dbman->add_index($table, $index);
        }
        
        $index = new xmldb_index('severity_time_idx', XMLDB_INDEX_NOTUNIQUE, ['severity', 'timestamp']);
        if (!$dbman->index_exists($table, $index)) {
            $dbman->add_index($table, $index);
        }

        // Create configuration table for per-course settings
        $config_table = new xmldb_table('block_ai_proctor_config');
        if (!$dbman->table_exists($config_table)) {
            $config_table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
            $config_table->add_field('courseid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
            $config_table->add_field('setting_name', XMLDB_TYPE_CHAR, '100', null, XMLDB_NOTNULL, null, null);
            $config_table->add_field('setting_value', XMLDB_TYPE_TEXT, null, null, null, null, null);
            $config_table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
            $config_table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
            
            $config_table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
            $config_table->add_key('courseid_fk', XMLDB_KEY_FOREIGN, ['courseid'], 'course', ['id']);
            $config_table->add_key('courseid_setting_unique', XMLDB_KEY_UNIQUE, ['courseid', 'setting_name']);
            
            $dbman->create_table($config_table);
        }

        // Create sessions table for active monitoring
        $sessions_table = new xmldb_table('block_ai_proctor_sessions');
        if (!$dbman->table_exists($sessions_table)) {
            $sessions_table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
            $sessions_table->add_field('courseid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
            $sessions_table->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
            $sessions_table->add_field('session_id', XMLDB_TYPE_CHAR, '255', null, XMLDB_NOTNULL, null, null);
            $sessions_table->add_field('starttime', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
            $sessions_table->add_field('endtime', XMLDB_TYPE_INTEGER, '10', null, null, null, null);
            $sessions_table->add_field('duration', XMLDB_TYPE_INTEGER, '10', null, null, null, null);
            $sessions_table->add_field('violationcount', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $sessions_table->add_field('evidencecount', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $sessions_table->add_field('status', XMLDB_TYPE_CHAR, '30', null, XMLDB_NOTNULL, null, 'active');
            $sessions_table->add_field('systeminfo', XMLDB_TYPE_TEXT, null, null, null, null, null);
            $sessions_table->add_field('finaldata', XMLDB_TYPE_TEXT, null, null, null, null, null);
            $sessions_table->add_field('last_activity', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
            
            $sessions_table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
            $sessions_table->add_key('courseid_fk', XMLDB_KEY_FOREIGN, ['courseid'], 'course', ['id']);
            $sessions_table->add_key('userid_fk', XMLDB_KEY_FOREIGN, ['userid'], 'user', ['id']);
            
            $sessions_table->add_index('session_id_idx', XMLDB_INDEX_UNIQUE, ['session_id']);
            $sessions_table->add_index('course_user_status_idx', XMLDB_INDEX_NOTUNIQUE, ['courseid', 'userid', 'status']);
            
            $dbman->create_table($sessions_table);
        }
        
        upgrade_block_savepoint(true, 2025012201, 'ai_proctor');
    }

    if ($oldversion < 2026012301) {
        $evidence_table = new xmldb_table('block_ai_proctor_evidence');
        if (!$dbman->table_exists($evidence_table)) {
            $evidence_table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
            $evidence_table->add_field('courseid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
            $evidence_table->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
            $evidence_table->add_field('violation_type', XMLDB_TYPE_CHAR, '100', null, XMLDB_NOTNULL, null, null);
            $evidence_table->add_field('evidence_type', XMLDB_TYPE_CHAR, '30', null, null, null, null);
            $evidence_table->add_field('evidence_data', XMLDB_TYPE_TEXT, null, null, null, null, null);
            $evidence_table->add_field('ai_confidence', XMLDB_TYPE_NUMBER, '5', '2', null, null, null);
            $evidence_table->add_field('timestamp', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
            $evidence_table->add_field('status', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, 'active');
            $evidence_table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
            $dbman->create_table($evidence_table);
        }

        $sessions_table = new xmldb_table('block_ai_proctor_sessions');
        if ($dbman->table_exists($sessions_table)) {
            $sessionfields = [
                'session_id' => [XMLDB_TYPE_CHAR, '255', null],
                'starttime' => [XMLDB_TYPE_INTEGER, '10', null],
                'endtime' => [XMLDB_TYPE_INTEGER, '10', null],
                'duration' => [XMLDB_TYPE_INTEGER, '10', null],
                'violationcount' => [XMLDB_TYPE_INTEGER, '10', '0'],
                'evidencecount' => [XMLDB_TYPE_INTEGER, '10', '0'],
                'status' => [XMLDB_TYPE_CHAR, '30', 'active'],
                'systeminfo' => [XMLDB_TYPE_TEXT, null, null],
                'finaldata' => [XMLDB_TYPE_TEXT, null, null],
                'last_activity' => [XMLDB_TYPE_INTEGER, '10', null],
            ];
            foreach ($sessionfields as $name => $definition) {
                $field = new xmldb_field($name, $definition[0], $definition[1], null,
                    in_array($name, ['session_id', 'starttime', 'violationcount', 'evidencecount', 'status', 'last_activity']) ? XMLDB_NOTNULL : null,
                    null, $definition[2]);
                if (!$dbman->field_exists($sessions_table, $field)) {
                    $dbman->add_field($sessions_table, $field);
                }
            }
        }

        upgrade_block_savepoint(true, 2026012301, 'ai_proctor');
    }

    return true;
}
