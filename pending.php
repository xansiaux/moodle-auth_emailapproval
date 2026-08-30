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
 * Administration page for verified registrations awaiting approval.
 *
 * @package    auth_emailapproval
 * @copyright  2026 Camaths
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');

admin_externalpage_setup('auth_emailapproval_pending');
require_capability('auth/emailapproval:approve', context_system::instance());

$pageurl = new moodle_url('/auth/emailapproval/pending.php');
$approve = optional_param('approve', 0, PARAM_INT);

if ($approve) {
    require_sesskey();
    $emailsent = \auth_emailapproval\local\approval_manager::approve($approve);
    $messagekey = $emailsent ? 'approvedsuccess' : 'approvedemailfailed';
    $messagetype = $emailsent
        ? \core\output\notification::NOTIFY_SUCCESS
        : \core\output\notification::NOTIFY_WARNING;
    redirect($pageurl, get_string($messagekey, 'auth_emailapproval'), null, $messagetype);
}

$PAGE->set_url($pageurl);
$PAGE->set_title(get_string('pendingrequests', 'auth_emailapproval'));
$PAGE->set_heading($SITE->fullname);

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('pendingrequests', 'auth_emailapproval'));
echo $OUTPUT->notification(
    get_string('pendingrequestsdesc', 'auth_emailapproval'),
    \core\output\notification::NOTIFY_INFO,
);

$requests = \auth_emailapproval\local\approval_manager::get_pending_requests();
if (!$requests) {
    echo $OUTPUT->notification(
        get_string('nopendingrequests', 'auth_emailapproval'),
        \core\output\notification::NOTIFY_SUCCESS,
    );
    echo $OUTPUT->footer();
    exit;
}

$table = new html_table();
$table->head = [
    get_string('fullname'),
    get_string('username'),
    get_string('email'),
    get_string('emailconfirmedat', 'auth_emailapproval'),
    get_string('actions'),
];

foreach ($requests as $request) {
    $approveurl = new moodle_url('/auth/emailapproval/pending.php', ['approve' => $request->userid]);
    $table->data[] = [
        s(fullname($request)),
        s($request->username),
        s($request->email),
        userdate($request->timeconfirmed),
        $OUTPUT->single_button($approveurl, get_string('approve', 'auth_emailapproval'), 'post'),
    ];
}

echo html_writer::table($table);
echo $OUTPUT->footer();
