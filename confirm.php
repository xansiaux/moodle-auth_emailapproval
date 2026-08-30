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
 * Verify an email address without logging in the still-pending account.
 *
 * @package    auth_emailapproval
 * @copyright  2026 Camaths
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// phpcs:ignore moodle.Files.RequireLogin.Missing -- Confirmation links are intentionally public.
require(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/authlib.php');

$data = required_param('data', PARAM_RAW);
$dataelements = explode('/', $data, 2);
if (count($dataelements) !== 2) {
    throw new moodle_exception('invalidconfirmdata');
}

[$usersecret, $username] = $dataelements;

$PAGE->set_url('/auth/emailapproval/confirm.php');
$PAGE->set_context(context_system::instance());
$PAGE->set_pagelayout('login');
$PAGE->set_cacheable(false);

$authplugin = get_auth_plugin('emailapproval');
$result = $authplugin->user_confirm($username, $usersecret);
if ($result !== AUTH_CONFIRM_OK && $result !== AUTH_CONFIRM_ALREADY) {
    throw new moodle_exception('invalidconfirmdata');
}

$user = get_complete_user_data('username', $username);
if (!$user) {
    throw new moodle_exception('cannotfinduser');
}
$request = \auth_emailapproval\local\approval_manager::get_request($user->id);

if ($request && !empty($request->timeconfirmed)) {
    $title = get_string('emailverificationtitle', 'auth_emailapproval');
    $message = get_string('awaitingapprovalmessage', 'auth_emailapproval');
} else if (!empty($user->confirmed) && empty($user->suspended)) {
    $title = get_string('alreadyapprovedtitle', 'auth_emailapproval');
    $message = get_string('alreadyapprovedmessage', 'auth_emailapproval');
} else {
    throw new moodle_exception('approvalnotready', 'auth_emailapproval');
}

$PAGE->set_title($title);
$PAGE->set_heading($SITE->fullname);

echo $OUTPUT->header();
echo $OUTPUT->heading($title);
echo $OUTPUT->box($message, 'generalbox boxaligncenter');
echo $OUTPUT->single_button(new moodle_url('/login/index.php'), get_string('continue'));
echo $OUTPUT->footer();
