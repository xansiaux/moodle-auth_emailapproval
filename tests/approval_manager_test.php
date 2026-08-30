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
 * Tests for the two-stage account state transitions.
 *
 * @package    auth_emailapproval
 * @copyright  2026 Camaths
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \auth_emailapproval\local\approval_manager
 */
final class approval_manager_test extends \advanced_testcase {
    /**
     * Create an unconfirmed plugin user and its request.
     *
     * @return array{0: stdClass, 1: string}
     */
    private function create_request_user(): array {
        global $DB;

        $secret = random_string(15);
        $user = $this->getDataGenerator()->create_user([
            'auth' => 'emailapproval',
            'confirmed' => 0,
            'suspended' => 0,
        ]);
        $DB->set_field('user', 'secret', $secret, ['id' => $user->id]);
        approval_manager::create_request($user->id);

        return [$DB->get_record('user', ['id' => $user->id], '*', MUST_EXIST), $secret];
    }

    /**
     * Email verification confirms then suspends the account and alerts the admin.
     */
    public function test_confirm_email_moves_account_to_pending(): void {
        global $DB;

        $this->resetAfterTest(true);
        $this->setAdminUser();
        [$user, $secret] = $this->create_request_user();
        $sink = $this->redirectEmails();

        $result = approval_manager::confirm_email($user->username, $secret);

        $this->assertSame(AUTH_CONFIRM_OK, $result);
        $storeduser = $DB->get_record('user', ['id' => $user->id], '*', MUST_EXIST);
        $this->assertEquals(1, $storeduser->confirmed);
        $this->assertEquals(1, $storeduser->suspended);
        $request = approval_manager::get_request($user->id);
        $this->assertNotEmpty($request->timeconfirmed);
        $this->assertCount(1, $sink->get_messages());
    }

    /**
     * Reusing the user link is idempotent and sends no duplicate admin email.
     */
    public function test_repeated_confirmation_is_idempotent(): void {
        $this->resetAfterTest(true);
        $this->setAdminUser();
        [$user, $secret] = $this->create_request_user();
        $sink = $this->redirectEmails();

        $this->assertSame(AUTH_CONFIRM_OK, approval_manager::confirm_email($user->username, $secret));
        $sink->clear();
        $this->assertSame(AUTH_CONFIRM_ALREADY, approval_manager::confirm_email($user->username, $secret));
        $this->assertCount(0, $sink->get_messages());
    }

    /**
     * An invalid secret changes no state.
     */
    public function test_invalid_secret_is_rejected(): void {
        global $DB;

        $this->resetAfterTest(true);
        [$user] = $this->create_request_user();

        $this->assertSame(AUTH_CONFIRM_ERROR, approval_manager::confirm_email($user->username, 'invalid'));
        $storeduser = $DB->get_record('user', ['id' => $user->id], '*', MUST_EXIST);
        $this->assertEquals(0, $storeduser->confirmed);
        $this->assertEquals(0, $storeduser->suspended);
        $this->assertEquals(0, approval_manager::get_request($user->id)->timeconfirmed);
    }

    /**
     * Admin approval activates the account, removes temporary state and emails the user.
     */
    public function test_approve_activates_account(): void {
        global $DB;

        $this->resetAfterTest(true);
        $this->setAdminUser();
        [$user, $secret] = $this->create_request_user();
        $sink = $this->redirectEmails();
        approval_manager::confirm_email($user->username, $secret);
        $sink->clear();

        $this->assertTrue(approval_manager::approve($user->id));

        $storeduser = $DB->get_record('user', ['id' => $user->id], '*', MUST_EXIST);
        $this->assertEquals(1, $storeduser->confirmed);
        $this->assertEquals(0, $storeduser->suspended);
        $this->assertFalse(approval_manager::get_request($user->id));
        $this->assertCount(1, $sink->get_messages());
    }

    /**
     * The admin queue contains only email-verified, suspended requests.
     */
    public function test_pending_requests_only_include_verified_accounts(): void {
        $this->resetAfterTest(true);
        $this->setAdminUser();
        [$pendinguser, $secret] = $this->create_request_user();
        [$unverifieduser] = $this->create_request_user();
        $sink = $this->redirectEmails();

        approval_manager::confirm_email($pendinguser->username, $secret);
        $requests = approval_manager::get_pending_requests();

        $this->assertCount(1, $requests);
        $request = reset($requests);
        $this->assertEquals($pendinguser->id, $request->userid);
        $this->assertEquals($pendinguser->email, $request->email);
        $this->assertNotEquals($unverifieduser->id, $request->userid);
        $this->assertCount(1, $sink->get_messages());
    }

    /**
     * A normal user cannot approve an account.
     */
    public function test_approve_requires_capability(): void {
        $this->resetAfterTest(true);
        [$user, $secret] = $this->create_request_user();
        $this->setAdminUser();
        $sink = $this->redirectEmails();
        approval_manager::confirm_email($user->username, $secret);
        $sink->clear();

        $ordinaryuser = $this->getDataGenerator()->create_user();
        $this->setUser($ordinaryuser);
        $this->expectException(\required_capability_exception::class);
        approval_manager::approve($user->id);
    }
}
