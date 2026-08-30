<?php
// This file is part of Moodle - http://moodle.org/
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
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

namespace auth_emailapproval\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\transform;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;

/**
 * Privacy provider for temporary approval requests.
 *
 * @package    auth_emailapproval
 * @copyright  2026 Camaths
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\core_userlist_provider,
    \core_privacy\local\request\plugin\provider {
    /** Request table. */
    private const TABLE = 'auth_emailapproval_request';

    /**
     * Describe stored personal data.
     *
     * @param collection $collection Metadata collection.
     * @return collection
     */
    public static function get_metadata(collection $collection): collection {
        $collection->add_database_table(self::TABLE, [
            'userid' => 'privacy:metadata:request:userid',
            'timecreated' => 'privacy:metadata:request:timecreated',
            'timeconfirmed' => 'privacy:metadata:request:timeconfirmed',
        ], 'privacy:metadata:request');
        return $collection;
    }

    /**
     * Return contexts containing data for a user.
     *
     * @param int $userid User ID.
     * @return contextlist
     */
    public static function get_contexts_for_userid(int $userid): contextlist {
        global $DB;

        $contextlist = new contextlist();
        if ($DB->record_exists(self::TABLE, ['userid' => $userid])) {
            $contextlist->add_user_context($userid);
        }
        return $contextlist;
    }

    /**
     * Export temporary approval data.
     *
     * @param approved_contextlist $contextlist Approved contexts.
     * @return void
     */
    public static function export_user_data(approved_contextlist $contextlist): void {
        global $DB;

        $userid = (int)$contextlist->get_user()->id;
        $record = $DB->get_record(self::TABLE, ['userid' => $userid]);
        if (!$record) {
            return;
        }

        $data = (object)[
            'timecreated' => transform::datetime($record->timecreated),
            'timeconfirmed' => $record->timeconfirmed ? transform::datetime($record->timeconfirmed) : null,
        ];
        writer::with_context(\context_user::instance($userid))->export_data(
            [get_string('privacy:path', 'auth_emailapproval')],
            $data,
        );
    }

    /**
     * Delete all approval data in a user context.
     *
     * @param \context $context Context to purge.
     * @return void
     */
    public static function delete_data_for_all_users_in_context(\context $context): void {
        if ($context instanceof \context_user) {
            self::delete_user_data($context->instanceid);
        }
    }

    /**
     * Delete approval data for one user.
     *
     * @param approved_contextlist $contextlist Approved contexts.
     * @return void
     */
    public static function delete_data_for_user(approved_contextlist $contextlist): void {
        $userid = (int)$contextlist->get_user()->id;
        foreach ($contextlist->get_contexts() as $context) {
            if ($context instanceof \context_user && (int)$context->instanceid === $userid) {
                self::delete_user_data($userid);
            }
        }
    }

    /**
     * Add users represented in a user context to a privacy user list.
     *
     * @param userlist $userlist User list.
     * @return void
     */
    public static function get_users_in_context(userlist $userlist): void {
        $context = $userlist->get_context();
        if (!$context instanceof \context_user) {
            return;
        }

        $userlist->add_from_sql(
            'userid',
            'SELECT userid FROM {' . self::TABLE . '} WHERE userid = :userid',
            ['userid' => $context->instanceid],
        );
    }

    /**
     * Delete approval data for an approved user list.
     *
     * @param approved_userlist $userlist Approved user list.
     * @return void
     */
    public static function delete_data_for_users(approved_userlist $userlist): void {
        $context = $userlist->get_context();
        if (!$context instanceof \context_user) {
            return;
        }

        $userids = $userlist->get_userids();
        if (in_array((int)$context->instanceid, $userids, true)) {
            self::delete_user_data($context->instanceid);
        }
    }

    /**
     * Delete one user's temporary request.
     *
     * @param int $userid User ID.
     * @return void
     */
    private static function delete_user_data(int $userid): void {
        global $DB;
        $DB->delete_records(self::TABLE, ['userid' => $userid]);
    }
}
