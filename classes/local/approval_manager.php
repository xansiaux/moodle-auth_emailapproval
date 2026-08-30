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

namespace auth_emailapproval\local;

/**
 * State transitions and notifications for account approval requests.
 *
 * A newly-created account stays unconfirmed until its owner follows the email
 * link. Email confirmation then sets confirmed=1 and suspended=1. Approval
 * removes the suspension and deletes the temporary request record.
 *
 * @package    auth_emailapproval
 * @copyright  2026 Camaths
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class approval_manager {
    /** Request table. */
    private const TABLE = 'auth_emailapproval_request';

    /** Lock namespace. */
    private const LOCKTYPE = 'auth_emailapproval';

    /**
     * Create temporary state for a new registration.
     *
     * @param int $userid New user ID.
     * @return int Request record ID.
     */
    public static function create_request(int $userid): int {
        global $DB;

        $record = (object)[
            'userid' => $userid,
            'timecreated' => time(),
            'timeconfirmed' => 0,
        ];

        return $DB->insert_record(self::TABLE, $record);
    }

    /**
     * Confirm ownership of the email address and suspend the account pending approval.
     *
     * @param string $username Username from the confirmation link.
     * @param string $confirmsecret Secret from the confirmation link.
     * @return int One of the AUTH_CONFIRM_* constants.
     */
    public static function confirm_email(string $username, string $confirmsecret): int {
        global $CFG, $DB;

        $user = get_complete_user_data('username', $username);
        if (!$user || $user->auth !== 'emailapproval') {
            return AUTH_CONFIRM_ERROR;
        }
        if (!hash_equals((string)$user->secret, $confirmsecret)) {
            return AUTH_CONFIRM_ERROR;
        }

        $lockfactory = \core\lock\lock_config::get_lock_factory(self::LOCKTYPE);
        $lock = $lockfactory->get_lock('confirm_' . $user->id, 10);
        if (!$lock) {
            throw new \moodle_exception('approvalbusy', 'auth_emailapproval');
        }

        $newlyconfirmed = false;
        try {
            $user = get_complete_user_data('id', $user->id);
            $request = $DB->get_record(self::TABLE, ['userid' => $user->id]);

            if (!hash_equals((string)$user->secret, $confirmsecret)) {
                return AUTH_CONFIRM_ERROR;
            }
            if (!empty($user->confirmed)) {
                return AUTH_CONFIRM_ALREADY;
            }
            if (!$request) {
                return AUTH_CONFIRM_ERROR;
            }

            require_once($CFG->dirroot . '/user/lib.php');

            $transaction = $DB->start_delegated_transaction();
            user_update_user((object)[
                'id' => $user->id,
                'confirmed' => 1,
                'suspended' => 1,
            ], false, true);
            $request->timeconfirmed = time();
            $DB->update_record(self::TABLE, $request);
            $transaction->allow_commit();
            $newlyconfirmed = true;
        } finally {
            $lock->release();
        }

        if ($newlyconfirmed && !self::notify_admin($user)) {
            debugging('Admin notification failed for user ID ' . $user->id, DEBUG_NORMAL);
        }

        return AUTH_CONFIRM_OK;
    }

    /**
     * Approve a verified account and remove its temporary request state.
     *
     * @param int $userid User to approve.
     * @return bool Whether the user notification email was accepted for delivery.
     */
    public static function approve(int $userid): bool {
        global $CFG, $DB;

        require_capability('auth/emailapproval:approve', \context_system::instance());

        $lockfactory = \core\lock\lock_config::get_lock_factory(self::LOCKTYPE);
        $lock = $lockfactory->get_lock('approve_' . $userid, 10);
        if (!$lock) {
            throw new \moodle_exception('approvalbusy', 'auth_emailapproval');
        }

        try {
            $request = $DB->get_record(self::TABLE, ['userid' => $userid]);
            if (!$request) {
                throw new \moodle_exception('approvalrequestnotfound', 'auth_emailapproval');
            }

            $user = $DB->get_record('user', ['id' => $userid, 'deleted' => 0], '*', MUST_EXIST);
            if (
                $user->auth !== 'emailapproval' || empty($user->confirmed) || empty($user->suspended)
                || empty($request->timeconfirmed)
            ) {
                throw new \moodle_exception('approvalnotready', 'auth_emailapproval');
            }

            require_once($CFG->dirroot . '/user/lib.php');

            $transaction = $DB->start_delegated_transaction();
            user_update_user((object)[
                'id' => $user->id,
                'suspended' => 0,
            ], false, true);
            $DB->delete_records(self::TABLE, ['userid' => $user->id]);
            $transaction->allow_commit();
            $user = $DB->get_record('user', ['id' => $user->id], '*', MUST_EXIST);
        } finally {
            $lock->release();
        }

        return self::notify_user_of_approval($user);
    }

    /**
     * Return requests that have passed email verification and await approval.
     *
     * @return stdClass[] Records keyed by request ID.
     */
    public static function get_pending_requests(): array {
        global $DB;

        $sql = "SELECT r.id AS requestid, r.userid, r.timecreated, r.timeconfirmed,
                       u.username, u.firstname, u.lastname, u.firstnamephonetic,
                       u.lastnamephonetic, u.middlename, u.alternatename, u.email
                  FROM {auth_emailapproval_request} r
                  JOIN {user} u ON u.id = r.userid
                 WHERE r.timeconfirmed > :zero
                       AND u.auth = :auth
                       AND u.confirmed = :confirmed
                       AND u.suspended = :suspended
                       AND u.deleted = :deleted
              ORDER BY r.timeconfirmed ASC";
        $params = [
            'zero' => 0,
            'auth' => 'emailapproval',
            'confirmed' => 1,
            'suspended' => 1,
            'deleted' => 0,
        ];

        return $DB->get_records_sql($sql, $params);
    }

    /**
     * Return a user's temporary request, if it still exists.
     *
     * @param int $userid User ID.
     * @return stdClass|false
     */
    public static function get_request(int $userid) {
        global $DB;
        return $DB->get_record(self::TABLE, ['userid' => $userid]);
    }

    /**
     * Notify the primary site administrator that a verified request is pending.
     *
     * @param stdClass $user Verified user.
     * @return bool
     */
    private static function notify_admin(\stdClass $user): bool {
        $admin = get_admin();
        $site = get_site();
        $data = (object)[
            'sitename' => format_string($site->fullname),
            'fullname' => fullname($user),
            'username' => $user->username,
            'email' => $user->email,
            'link' => (new \moodle_url('/auth/emailapproval/pending.php'))->out(false),
        ];
        $subject = (string)new \lang_string(
            'adminnotificationsubject',
            'auth_emailapproval',
            $data,
            $admin->lang,
        );
        $message = (string)new \lang_string(
            'adminnotificationtext',
            'auth_emailapproval',
            $data,
            $admin->lang,
        );

        return email_to_user(
            $admin,
            \core_user::get_support_user(),
            $subject,
            $message,
            text_to_html($message, false, false, true),
        );
    }

    /**
     * Notify a user that the account is active.
     *
     * @param stdClass $user Approved user.
     * @return bool
     */
    private static function notify_user_of_approval(\stdClass $user): bool {
        $site = get_site();
        $data = (object)[
            'sitename' => format_string($site->fullname),
            'fullname' => fullname($user),
            'link' => (new \moodle_url('/login/index.php'))->out(false),
        ];
        $subject = (string)new \lang_string(
            'approvalnotificationsubject',
            'auth_emailapproval',
            $data,
            $user->lang,
        );
        $message = (string)new \lang_string(
            'approvalnotificationtext',
            'auth_emailapproval',
            $data,
            $user->lang,
        );

        return email_to_user(
            $user,
            \core_user::get_support_user(),
            $subject,
            $message,
            text_to_html($message, false, false, true),
        );
    }
}
