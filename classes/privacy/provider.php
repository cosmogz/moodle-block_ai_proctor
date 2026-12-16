<?php
/**
 * Privacy provider for AI Proctor Block
 * 
 * Handles GDPR compliance for personal data stored by the AI Proctor system.
 * Manages user monitoring data, evidence files, and session records according
 * to privacy regulations and data protection requirements.
 * 
 * @package    block_ai_proctor
 * @copyright  2025 Medwax Corporation Africa Ltd.
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @author     Medwax Corporation Africa Ltd.
 * @link       https://medwax.com
 */

namespace block_ai_proctor\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\transform;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;

defined('MOODLE_INTERNAL') || die();

/**
 * Privacy provider for the AI Proctor block plugin
 */
class provider implements 
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\core_userlist_provider,
    \core_privacy\local\request\plugin\provider {

    /**
     * Return the fields which contain personal data
     *
     * @param collection $collection a reference to the collection to use to store the metadata
     * @return collection the updated collection of metadata items
     */
    public static function get_metadata(collection $collection): collection {
        
        // Main evidence table storing monitoring data
        $collection->add_database_table(
            'block_ai_proctor',
            [
                'userid' => 'privacy:metadata:block_ai_proctor:userid',
                'courseid' => 'privacy:metadata:block_ai_proctor:courseid',
                'violation_type' => 'privacy:metadata:block_ai_proctor:violation_type',
                'evidence_type' => 'privacy:metadata:block_ai_proctor:evidence_type',
                'evidence_data' => 'privacy:metadata:block_ai_proctor:evidence_data',
                'file_path' => 'privacy:metadata:block_ai_proctor:file_path',
                'file_size' => 'privacy:metadata:block_ai_proctor:file_size',
                'ai_confidence' => 'privacy:metadata:block_ai_proctor:ai_confidence',
                'session_id' => 'privacy:metadata:block_ai_proctor:session_id',
                'ip_address' => 'privacy:metadata:block_ai_proctor:ip_address',
                'user_agent' => 'privacy:metadata:block_ai_proctor:user_agent',
                'timestamp' => 'privacy:metadata:block_ai_proctor:timestamp',
                'severity' => 'privacy:metadata:block_ai_proctor:severity',
                'status' => 'privacy:metadata:block_ai_proctor:status',
                'reviewed_by' => 'privacy:metadata:block_ai_proctor:reviewed_by',
                'review_notes' => 'privacy:metadata:block_ai_proctor:review_notes',
                'timereviewed' => 'privacy:metadata:block_ai_proctor:timereviewed',
                'imagedata' => 'privacy:metadata:block_ai_proctor:imagedata',
                'message' => 'privacy:metadata:block_ai_proctor:message',
                'evidence_path' => 'privacy:metadata:block_ai_proctor:evidence_path',
                'duration' => 'privacy:metadata:block_ai_proctor:duration',
                'timecreated' => 'privacy:metadata:block_ai_proctor:timecreated'
            ],
            'privacy:metadata:block_ai_proctor'
        );

        // Configuration table storing user-specific settings
        $collection->add_database_table(
            'block_ai_proctor_config',
            [
                'userid' => 'privacy:metadata:block_ai_proctor_config:userid',
                'courseid' => 'privacy:metadata:block_ai_proctor_config:courseid',
                'setting_name' => 'privacy:metadata:block_ai_proctor_config:setting_name',
                'setting_value' => 'privacy:metadata:block_ai_proctor_config:setting_value',
                'created_at' => 'privacy:metadata:block_ai_proctor_config:created_at',
                'updated_at' => 'privacy:metadata:block_ai_proctor_config:updated_at',
                'timecreated' => 'privacy:metadata:block_ai_proctor_config:timecreated',
                'timemodified' => 'privacy:metadata:block_ai_proctor_config:timemodified'
            ],
            'privacy:metadata:block_ai_proctor_config'
        );

        // Sessions table storing monitoring session data
        $collection->add_database_table(
            'block_ai_proctor_sessions',
            [
                'userid' => 'privacy:metadata:block_ai_proctor_sessions:userid',
                'courseid' => 'privacy:metadata:block_ai_proctor_sessions:courseid',
                'starttime' => 'privacy:metadata:block_ai_proctor_sessions:starttime',
                'endtime' => 'privacy:metadata:block_ai_proctor_sessions:endtime',
                'duration' => 'privacy:metadata:block_ai_proctor_sessions:duration',
                'violationcount' => 'privacy:metadata:block_ai_proctor_sessions:violationcount',
                'evidencecount' => 'privacy:metadata:block_ai_proctor_sessions:evidencecount',
                'systeminfo' => 'privacy:metadata:block_ai_proctor_sessions:systeminfo',
                'status' => 'privacy:metadata:block_ai_proctor_sessions:status',
                'finaldata' => 'privacy:metadata:block_ai_proctor_sessions:finaldata',
                'last_activity' => 'privacy:metadata:block_ai_proctor_sessions:last_activity',
                'session_key' => 'privacy:metadata:block_ai_proctor_sessions:session_key',
                'violation_count' => 'privacy:metadata:block_ai_proctor_sessions:violation_count',
                'timestarted' => 'privacy:metadata:block_ai_proctor_sessions:timestarted',
                'timeended' => 'privacy:metadata:block_ai_proctor_sessions:timeended'
            ],
            'privacy:metadata:block_ai_proctor_sessions'
        );

        // Analytics is enabled only when configured and sends monitoring telemetry externally.
        $collection->add_external_location_link(
            'analytics.medwax.com',
            [
                'institution_code' => 'privacy:metadata:analytics_service:institution_code',
                'session_id' => 'privacy:metadata:analytics_service:session_id',
                'event_type' => 'privacy:metadata:analytics_service:event_type',
                'timestamp' => 'privacy:metadata:analytics_service:timestamp',
                'data' => 'privacy:metadata:analytics_service:data'
            ],
            'privacy:metadata:analytics_service'
        );

        return $collection;
    }

    /**
     * Get the list of contexts that contain user information for the specified user
     *
     * @param int $userid the userid
     * @return contextlist the list of contexts containing user info for the user
     */
    public static function get_contexts_for_userid(int $userid): contextlist {
        $contextlist = new contextlist();

        // Get contexts where the user has AI proctor data
        $sql = "SELECT DISTINCT c.id
                FROM {context} c
                INNER JOIN {course} co ON c.instanceid = co.id AND c.contextlevel = :contextlevel
                WHERE c.id IN (
                    SELECT DISTINCT ctx.id
                    FROM {context} ctx
                    INNER JOIN {course} crs ON ctx.instanceid = crs.id
                    WHERE ctx.contextlevel = :ctxlevel
                    AND crs.id IN (
                        SELECT DISTINCT courseid 
                        FROM {block_ai_proctor} 
                        WHERE userid = :userid1
                        UNION
                        SELECT DISTINCT courseid 
                        FROM {block_ai_proctor_config} 
                        WHERE userid = :userid2
                        UNION
                        SELECT DISTINCT courseid 
                        FROM {block_ai_proctor_sessions} 
                        WHERE userid = :userid3
                    )
                )";

        $params = [
            'contextlevel' => CONTEXT_COURSE,
            'ctxlevel' => CONTEXT_COURSE,
            'userid1' => $userid,
            'userid2' => $userid,
            'userid3' => $userid,
        ];

        $contextlist->add_from_sql($sql, $params);

        return $contextlist;
    }

    /**
     * Get the list of users within a specific context
     *
     * @param userlist $userlist the userlist containing the list of users who have data in this context/plugin combination
     */
    public static function get_users_in_context(userlist $userlist) {
        $context = $userlist->get_context();

        if (!$context instanceof \context_course) {
            return;
        }

        $courseid = $context->instanceid;

        // Get users from evidence table
        $sql = "SELECT DISTINCT userid
                FROM {block_ai_proctor}
                WHERE courseid = :courseid1";
        $userlist->add_from_sql('userid', $sql, ['courseid1' => $courseid]);

        // Get users from config table
        $sql = "SELECT DISTINCT userid
                FROM {block_ai_proctor_config}
                WHERE courseid = :courseid2
                AND userid IS NOT NULL";
        $userlist->add_from_sql('userid', $sql, ['courseid2' => $courseid]);

        // Get users from sessions table
        $sql = "SELECT DISTINCT userid
                FROM {block_ai_proctor_sessions}
                WHERE courseid = :courseid3";
        $userlist->add_from_sql('userid', $sql, ['courseid3' => $courseid]);
    }

    /**
     * Export personal data for the given approved_contextlist
     *
     * @param approved_contextlist $contextlist a list of contexts approved for export
     */
    public static function export_user_data(approved_contextlist $contextlist) {
        if (empty($contextlist->count())) {
            return;
        }

        $user = $contextlist->get_user();
        $userid = $user->id;

        foreach ($contextlist->get_contexts() as $context) {
            if ($context instanceof \context_course) {
                $courseid = $context->instanceid;
                self::export_user_data_for_course($userid, $courseid, $context);
            }
        }
    }

    /**
     * Export user data for a specific course
     *
     * @param int $userid
     * @param int $courseid
     * @param \context_course $context
     */
    private static function export_user_data_for_course(int $userid, int $courseid, \context_course $context) {
        global $DB;

        // Export evidence data
        $evidence_data = $DB->get_records('block_ai_proctor',
            ['userid' => $userid, 'courseid' => $courseid], 'id DESC');

        if (!empty($evidence_data)) {
            $data = [];
            foreach ($evidence_data as $record) {
                $recorddata = get_object_vars($record);
                foreach (['timestamp', 'timecreated', 'timereviewed'] as $field) {
                    if (!empty($recorddata[$field])) {
                        $recorddata[$field] = transform::datetime($recorddata[$field]);
                    }
                }
                $data[] = $recorddata;
            }

            writer::with_context($context)->export_data([
                get_string('privacy:path:evidence', 'block_ai_proctor')
            ], (object) ['evidence_records' => $data]);
        }
        self::export_evidence_files($evidence_data, $context);

        // Export session data
        $session_data = $DB->get_records('block_ai_proctor_sessions',
            ['userid' => $userid, 'courseid' => $courseid], 'id DESC');

        if (!empty($session_data)) {
            $data = [];
            foreach ($session_data as $record) {
                $recorddata = get_object_vars($record);
                foreach (['starttime', 'endtime', 'last_activity', 'timestarted', 'timeended'] as $field) {
                    if (!empty($recorddata[$field])) {
                        $recorddata[$field] = transform::datetime($recorddata[$field]);
                    }
                }
                $data[] = $recorddata;
            }

            writer::with_context($context)->export_data([
                get_string('privacy:path:sessions', 'block_ai_proctor')
            ], (object) ['session_records' => $data]);
        }

        // Export configuration data
        $config_data = $DB->get_records('block_ai_proctor_config',
            ['userid' => $userid, 'courseid' => $courseid], 'id DESC');

        if (!empty($config_data)) {
            $data = [];
            foreach ($config_data as $record) {
                $recorddata = get_object_vars($record);
                foreach (['created_at', 'updated_at', 'timecreated', 'timemodified'] as $field) {
                    if (!empty($recorddata[$field])) {
                        $recorddata[$field] = transform::datetime($recorddata[$field]);
                    }
                }
                $data[] = $recorddata;
            }

            writer::with_context($context)->export_data([
                get_string('privacy:path:config', 'block_ai_proctor')
            ], (object) ['configuration_records' => $data]);
        }
    }

    /**
     * Export evidence files for the user
     *
     * @param array $evidencerecords
     * @param \context_course $context
     */
    private static function export_evidence_files(array $evidencerecords, \context_course $context) {
        foreach ($evidencerecords as $evidence) {
            $filepath = self::get_evidence_file_path($evidence);
            if ($filepath) {
                $filename = basename($filepath);
                $subcontext = [
                    get_string('privacy:path:evidence_files', 'block_ai_proctor'),
                    'evidence_' . $evidence->id
                ];
                $content = file_get_contents($filepath);
                if ($content !== false) {
                    writer::with_context($context)->export_custom_file($subcontext, $filename, $content);
                }
            }
        }
    }

    /**
     * Resolve an evidence file stored by the plugin without allowing paths outside its evidence directory.
     *
     * @param \stdClass $evidence
     * @return string|null
     */
    private static function get_evidence_file_path(\stdClass $evidence): ?string {
        global $CFG;

        $evidencedir = realpath($CFG->dataroot . '/ai_proctor_evidence');
        if ($evidencedir === false) {
            return null;
        }

        if (!empty($evidence->evidence_path)) {
            $path = $evidencedir . DIRECTORY_SEPARATOR . basename($evidence->evidence_path);
        } else if (!empty($evidence->file_path)) {
            $path = $evidence->file_path;
        } else {
            return null;
        }

        $realpath = realpath($path);
        if ($realpath === false || !is_file($realpath)
                || strpos($realpath, $evidencedir . DIRECTORY_SEPARATOR) !== 0) {
            return null;
        }

        return $realpath;
    }

    /**
     * Delete evidence files referenced by records for which the user has requested deletion.
     *
     * @param array $evidencerecords
     */
    private static function delete_evidence_files(array $evidencerecords) {
        foreach ($evidencerecords as $evidence) {
            $filepath = self::get_evidence_file_path($evidence);
            if ($filepath) {
                unlink($filepath);
            }
        }
    }

    /**
     * Delete all data for all users in the specified context
     *
     * @param \context $context the context to delete in
     */
    public static function delete_data_for_all_users_in_context(\context $context) {
        global $DB;

        if ($context instanceof \context_course) {
            $courseid = $context->instanceid;
            self::delete_course_data($courseid);
        }
    }

    /**
     * Delete all user data for the specified user, in the specified contexts
     *
     * @param approved_contextlist $contextlist a list of contexts approved for deletion
     */
    public static function delete_data_for_user(approved_contextlist $contextlist) {
        if (empty($contextlist->count())) {
            return;
        }

        $userid = $contextlist->get_user()->id;

        foreach ($contextlist->get_contexts() as $context) {
            if ($context instanceof \context_course) {
                $courseid = $context->instanceid;
                self::delete_user_data_in_course($userid, $courseid);
            }
        }
    }

    /**
     * Delete multiple users within a single context
     *
     * @param approved_userlist $userlist the approved context and user information to delete information for
     */
    public static function delete_data_for_users(approved_userlist $userlist) {
        global $DB;

        $context = $userlist->get_context();
        
        if ($context instanceof \context_course) {
            $courseid = $context->instanceid;
            $userids = $userlist->get_userids();

            if (!empty($userids)) {
                list($insql, $inparams) = $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED);
                
                $evidence_records = $DB->get_records_select(
                    'block_ai_proctor',
                    "courseid = :courseid AND userid $insql",
                    array_merge(['courseid' => $courseid], $inparams)
                );
                self::delete_evidence_files($evidence_records);

                // Delete database records
                $DB->delete_records_select('block_ai_proctor', 
                    "courseid = :courseid AND userid $insql", 
                    array_merge(['courseid' => $courseid], $inparams));
                    
                $DB->delete_records_select('block_ai_proctor_config', 
                    "courseid = :courseid AND userid $insql", 
                    array_merge(['courseid' => $courseid], $inparams));
                    
                $DB->delete_records_select('block_ai_proctor_sessions', 
                    "courseid = :courseid AND userid $insql", 
                    array_merge(['courseid' => $courseid], $inparams));
            }
        }
    }

    /**
     * Delete all AI proctor data for a specific course
     *
     * @param int $courseid
     */
    private static function delete_course_data(int $courseid) {
        global $DB;

        $evidence_records = $DB->get_records('block_ai_proctor', ['courseid' => $courseid]);
        self::delete_evidence_files($evidence_records);

        // Delete database records
        $DB->delete_records('block_ai_proctor', ['courseid' => $courseid]);
        $DB->delete_records('block_ai_proctor_config', ['courseid' => $courseid]);
        $DB->delete_records('block_ai_proctor_sessions', ['courseid' => $courseid]);
    }

    /**
     * Delete all AI proctor data for a specific user in a specific course
     *
     * @param int $userid
     * @param int $courseid
     */
    private static function delete_user_data_in_course(int $userid, int $courseid) {
        global $DB;

        $evidence_records = $DB->get_records('block_ai_proctor', 
            ['userid' => $userid, 'courseid' => $courseid]);
        self::delete_evidence_files($evidence_records);

        // Delete database records
        $DB->delete_records('block_ai_proctor', 
            ['userid' => $userid, 'courseid' => $courseid]);
            
        $DB->delete_records('block_ai_proctor_config', 
            ['userid' => $userid, 'courseid' => $courseid]);
            
        $DB->delete_records('block_ai_proctor_sessions', 
            ['userid' => $userid, 'courseid' => $courseid]);
    }
}
