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

/**
 * Email self-registration with email verification and admin approval.
 *
 * @package    auth_emailapproval
 * @copyright  2026 Camaths
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/authlib.php');

/**
 * Authentication plugin implementing two-stage account confirmation.
 */
class auth_plugin_emailapproval extends auth_plugin_base {
    /**
     * Constructor.
     */
    public function __construct() {
        $this->authtype = 'emailapproval';
        $this->config = get_config('auth_emailapproval');
    }

    /**
     * Validate a local username and password.
     *
     * @param string $username Username.
     * @param string $password Plain-text password.
     * @return bool
     */
    public function user_login($username, $password) {
        global $CFG, $DB;

        $user = $DB->get_record('user', [
            'username' => $username,
            'mnethostid' => $CFG->mnet_localhost_id,
        ]);

        return $user ? validate_internal_user_password($user, $password) : false;
    }

    /**
     * Update a local password.
     *
     * @param stdClass $user User record.
     * @param string $newpassword Plain-text password.
     * @return bool
     */
    public function user_update_password($user, $newpassword) {
        $user = get_complete_user_data('id', $user->id);
        return update_internal_user_password($user, $newpassword);
    }

    /**
     * Allow self-registration.
     *
     * @return bool
     */
    public function can_signup() {
        return true;
    }

    /**
     * Create an unconfirmed user and email the address-verification link.
     *
     * @param stdClass $user New user; password is still in plain text.
     * @param bool $notify Whether to render the confirmation notice.
     * @return bool|null
     * @throws moodle_exception
     */
    public function user_signup($user, $notify = true) {
        global $CFG, $DB, $PAGE, $OUTPUT;

        require_once($CFG->dirroot . '/user/profile/lib.php');
        require_once($CFG->dirroot . '/user/lib.php');

        $plainpassword = $user->password;
        $user->password = hash_internal_user_password($plainpassword);
        if (empty($user->calendartype)) {
            $user->calendartype = $CFG->calendartype;
        }

        $transaction = $DB->start_delegated_transaction();
        $user->id = user_create_user($user, false, false);
        user_add_password_history($user->id, $plainpassword);
        profile_save_data($user);
        \core\event\user_created::create_from_userid($user->id)->trigger();
        \auth_emailapproval\local\approval_manager::create_request($user->id);
        $transaction->allow_commit();

        $user = $DB->get_record('user', ['id' => $user->id], '*', MUST_EXIST);
        $confirmationurl = new moodle_url('/auth/emailapproval/confirm.php');
        if (!send_confirmation_email($user, $confirmationurl)) {
            throw new moodle_exception('auth_emailapprovalnoemail', 'auth_emailapproval');
        }

        if (!$notify) {
            return true;
        }

        $PAGE->navbar->add(get_string('emailverificationrequiredtitle', 'auth_emailapproval'));
        $PAGE->set_title(get_string('emailverificationrequiredtitle', 'auth_emailapproval'));
        $PAGE->set_heading($PAGE->course->fullname);
        echo $OUTPUT->header();
        notice(
            get_string('emailverificationsent', 'auth_emailapproval', $user->email),
            $CFG->wwwroot . '/index.php',
        );

        return null;
    }

    /**
     * Allow confirmation links to be processed by this plugin.
     *
     * @return bool
     */
    public function can_confirm() {
        return true;
    }

    /**
     * Verify the email address and place the account in the admin queue.
     *
     * @param string $username Username from the confirmation link.
     * @param string $confirmsecret Confirmation secret.
     * @return int One of the AUTH_CONFIRM_* constants.
     */
    public function user_confirm($username, $confirmsecret) {
        return \auth_emailapproval\local\approval_manager::confirm_email($username, $confirmsecret);
    }

    /**
     * Delete plugin state when Moodle deletes the user.
     *
     * @param stdClass $olduser User record before deletion.
     * @return void
     */
    public function user_delete($olduser) {
        global $DB;
        $DB->delete_records('auth_emailapproval_request', ['userid' => $olduser->id]);
    }

    /**
     * Local passwords are supported.
     *
     * @return bool
     */
    public function prevent_local_passwords() {
        return false;
    }

    /**
     * This is an internal authentication method.
     *
     * @return bool
     */
    public function is_internal() {
        return true;
    }

    /**
     * Local passwords can be changed.
     *
     * @return bool
     */
    public function can_change_password() {
        return true;
    }

    /**
     * Use Moodle's standard password-change page.
     *
     * @return moodle_url|null
     */
    public function change_password_url() {
        return null;
    }

    /**
     * Password reset is supported.
     *
     * @return bool
     */
    public function can_reset_password() {
        return true;
    }

    /**
     * Administrators may assign this authentication method manually.
     *
     * @return bool
     */
    public function can_be_manually_set() {
        return true;
    }

    /**
     * Return whether signup CAPTCHA is enabled.
     *
     * @return bool
     */
    public function is_captcha_enabled() {
        return (bool)get_config('auth_emailapproval', 'recaptcha');
    }
}
