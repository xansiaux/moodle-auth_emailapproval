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

namespace auth_emailapproval;

use auth_emailapproval\local\approval_manager;

/**
 * Tests for the authentication plugin entry points.
 *
 * @package    auth_emailapproval
 * @copyright  2026 Camaths
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \auth_plugin_emailapproval
 */
final class auth_test extends \advanced_testcase {
    /**
     * Signup creates temporary state and sends a link to the plugin endpoint.
     */
    public function test_signup_creates_request_and_custom_confirmation_link(): void {
        global $CFG, $DB;

        $this->resetAfterTest(true);
        $CFG->registerauth = 'emailapproval';
        $sink = $this->redirectEmails();
        require_once($CFG->dirroot . '/user/editlib.php');

        $user = signup_setup_new_user((object)[
            'username' => 'approvalcandidate',
            'password' => 'Valid-password-42!',
            'firstname' => 'Approval',
            'lastname' => 'Candidate',
            'email' => 'approvalcandidate@example.com',
        ]);
        $auth = get_auth_plugin('emailapproval');

        $this->assertTrue($auth->user_signup($user, false));

        $storeduser = $DB->get_record('user', ['username' => $user->username], '*', MUST_EXIST);
        $this->assertEquals(0, $storeduser->confirmed);
        $this->assertEquals(0, $storeduser->suspended);
        $request = approval_manager::get_request($storeduser->id);
        $this->assertNotFalse($request);
        $this->assertEquals(0, $request->timeconfirmed);

        $messages = $sink->get_messages();
        $this->assertCount(1, $messages);
        $body = quoted_printable_decode(reset($messages)->body);
        $this->assertStringContainsString('/auth/emailapproval/confirm.php?data=', $body);
    }

    /**
     * Deleting a user also deletes temporary plugin state.
     */
    public function test_user_delete_removes_request(): void {
        global $DB;

        $this->resetAfterTest(true);
        $user = $this->getDataGenerator()->create_user(['auth' => 'emailapproval']);
        approval_manager::create_request($user->id);
        $auth = get_auth_plugin('emailapproval');

        $auth->user_delete($user);

        $this->assertFalse($DB->record_exists('auth_emailapproval_request', ['userid' => $user->id]));
    }
}
