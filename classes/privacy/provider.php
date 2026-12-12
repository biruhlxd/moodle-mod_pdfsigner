<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

namespace mod_pdfsigner\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\helper;
use core_privacy\local\request\transform;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;

/**
 * Privacy provider.
 *
 * @package    mod_pdfsigner
 * @copyright  2026 Biruh Alemnew <biruh@biruh.org>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\core_userlist_provider,
    \core_privacy\local\request\plugin\provider {
    /**
     * Describe stored data.
     *
     * @param collection $collection
     * @return collection
     */
    public static function get_metadata(collection $collection): collection {
        $collection->add_database_table('pdfsigner_submission', [
            'userid' => 'privacy:metadata:submission:userid',
            'data' => 'privacy:metadata:submission:data',
            'filehash' => 'privacy:metadata:submission:filehash',
            'ipaddress' => 'privacy:metadata:submission:ipaddress',
            'version' => 'privacy:metadata:submission:version',
            'timecreated' => 'privacy:metadata:submission:timecreated',
            'timemodified' => 'privacy:metadata:submission:timemodified',
        ], 'privacy:metadata:submission');
        $collection->add_subsystem_link('core_files', [], 'privacy:metadata:core_files');
        return $collection;
    }

    /**
     * Contexts with data for a user.
     *
     * @param int $userid
     * @return contextlist
     */
    public static function get_contexts_for_userid(int $userid): contextlist {
        $sql = "SELECT ctx.id
                  FROM {pdfsigner_submission} s
                  JOIN {course_modules} cm ON cm.instance = s.pdfsignerid
                  JOIN {modules} m ON m.id = cm.module AND m.name = :modname
                  JOIN {context} ctx ON ctx.instanceid = cm.id AND ctx.contextlevel = :contextlevel
                 WHERE s.userid = :userid";
        $contextlist = new contextlist();
        $contextlist->add_from_sql($sql, ['modname' => 'pdfsigner', 'contextlevel' => CONTEXT_MODULE, 'userid' => $userid]);
        return $contextlist;
    }

    /**
     * Users with data in a context.
     *
     * @param userlist $userlist
     */
    public static function get_users_in_context(userlist $userlist) {
        $context = $userlist->get_context();
        if (!$context instanceof \context_module) {
            return;
        }
        $sql = "SELECT s.userid
                  FROM {pdfsigner_submission} s
                  JOIN {course_modules} cm ON cm.instance = s.pdfsignerid
                  JOIN {modules} m ON m.id = cm.module AND m.name = :modname
                 WHERE cm.id = :cmid";
        $userlist->add_from_sql('userid', $sql, ['modname' => 'pdfsigner', 'cmid' => $context->instanceid]);
    }

    /**
     * Export.
     *
     * @param approved_contextlist $contextlist
     */
    public static function export_user_data(approved_contextlist $contextlist) {
        global $DB;
        $userid = $contextlist->get_user()->id;
        foreach ($contextlist->get_contexts() as $context) {
            if (!$context instanceof \context_module) {
                continue;
            }
            $cm = get_coursemodule_from_id('pdfsigner', $context->instanceid);
            if (!$cm) {
                continue;
            }
            $submission = $DB->get_record('pdfsigner_submission', ['pdfsignerid' => $cm->instance, 'userid' => $userid]);
            if (!$submission) {
                continue;
            }
            $data = helper::get_context_data($context, $contextlist->get_user());
            $data->submission = (object)[
                'values' => json_decode($submission->data ?? '[]', true),
                'filehash' => $submission->filehash,
                'ipaddress' => $submission->ipaddress,
                'version' => $submission->version,
                'timecreated' => transform::datetime($submission->timecreated),
                'timemodified' => transform::datetime($submission->timemodified),
            ];
            $subcontext = [get_string('privacy:submissionpath', 'mod_pdfsigner')];
            writer::with_context($context)
                ->export_data($subcontext, $data)
                ->export_area_files($subcontext, 'mod_pdfsigner', 'submission', $submission->id)
                ->export_area_files($subcontext, 'mod_pdfsigner', 'previous', $submission->id);
        }
    }

    /**
     * Delete everyone's data in a context.
     *
     * @param \context $context
     */
    public static function delete_data_for_all_users_in_context(\context $context) {
        global $DB;
        if (!$context instanceof \context_module) {
            return;
        }
        $cm = get_coursemodule_from_id('pdfsigner', $context->instanceid);
        if (!$cm) {
            return;
        }
        get_file_storage()->delete_area_files($context->id, 'mod_pdfsigner', 'submission');
        get_file_storage()->delete_area_files($context->id, 'mod_pdfsigner', 'previous');
        $DB->delete_records('pdfsigner_submission', ['pdfsignerid' => $cm->instance]);
    }

    /**
     * Delete one user's data.
     *
     * @param approved_contextlist $contextlist
     */
    public static function delete_data_for_user(approved_contextlist $contextlist) {
        $userid = $contextlist->get_user()->id;
        foreach ($contextlist->get_contexts() as $context) {
            self::delete_for_users($context, [$userid]);
        }
    }

    /**
     * Delete several users' data in a context.
     *
     * @param approved_userlist $userlist
     */
    public static function delete_data_for_users(approved_userlist $userlist) {
        self::delete_for_users($userlist->get_context(), $userlist->get_userids());
    }

    /**
     * Helper.
     *
     * @param \context $context
     * @param int[] $userids
     */
    protected static function delete_for_users(\context $context, array $userids): void {
        global $DB;
        if (!$context instanceof \context_module || !$userids) {
            return;
        }
        $cm = get_coursemodule_from_id('pdfsigner', $context->instanceid);
        if (!$cm) {
            return;
        }
        [$insql, $params] = $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED);
        $params['pdfsignerid'] = $cm->instance;
        $ids = $DB->get_fieldset_select('pdfsigner_submission', 'id', "pdfsignerid = :pdfsignerid AND userid $insql", $params);
        $fs = get_file_storage();
        foreach ($ids as $id) {
            $fs->delete_area_files($context->id, 'mod_pdfsigner', 'submission', $id);
            $fs->delete_area_files($context->id, 'mod_pdfsigner', 'previous', $id);
        }
        $DB->delete_records_select('pdfsigner_submission', "pdfsignerid = :pdfsignerid AND userid $insql", $params);
    }
}
