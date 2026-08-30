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

use auth_emailapproval\local\approval_manager;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;
use core_privacy\tests\provider_testcase;

/**
 * Tests for the plugin privacy provider.
 *
 * @package    auth_emailapproval
 * @copyright  2026 Camaths
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @coversDefaultClass \auth_emailapproval\privacy\provider
 */
final class provider_test extends provider_testcase {
    /**
     * Prepare isolated state.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest(true);
    }

    /**
     * A request exposes exactly the corresponding user context.
     *
     * @covers ::get_contexts_for_userid
     */
    public function test_get_contexts_for_userid(): void {
        $user = $this->getDataGenerator()->create_user(['auth' => 'emailapproval']);
        $this->assertCount(0, provider::get_contexts_for_userid($user->id));
        approval_manager::create_request($user->id);

        $contextlist = provider::get_contexts_for_userid($user->id);

        $this->assertCount(1, $contextlist);
        $this->assertEquals(\context_user::instance($user->id)->id, $contextlist->get_contextids()[0]);
    }

    /**
     * Request timestamps are exportable in the user context.
     *
     * @covers ::export_user_data
     */
    public function test_export_user_data(): void {
        $user = $this->getDataGenerator()->create_user(['auth' => 'emailapproval']);
        approval_manager::create_request($user->id);
        $context = \context_user::instance($user->id);
        $approvedlist = new approved_contextlist($user, 'auth_emailapproval', [$context->id]);

        provider::export_user_data($approvedlist);

        $data = writer::with_context($context)->get_data([get_string('privacy:path', 'auth_emailapproval')]);
        $this->assertNotEmpty($data->timecreated);
        $this->assertNull($data->timeconfirmed);
    }

    /**
     * Approved privacy deletion removes only the requested user's state.
     *
     * @covers ::delete_data_for_user
     */
    public function test_delete_data_for_user(): void {
        $user1 = $this->getDataGenerator()->create_user(['auth' => 'emailapproval']);
        $user2 = $this->getDataGenerator()->create_user(['auth' => 'emailapproval']);
        approval_manager::create_request($user1->id);
        approval_manager::create_request($user2->id);
        $context1 = \context_user::instance($user1->id);
        $approvedlist = new approved_contextlist($user1, 'auth_emailapproval', [$context1->id]);

        provider::delete_data_for_user($approvedlist);

        $this->assertFalse(approval_manager::get_request($user1->id));
        $this->assertNotFalse(approval_manager::get_request($user2->id));
    }

    /**
     * User-list discovery and deletion honour the supplied user context.
     *
     * @covers ::get_users_in_context
     * @covers ::delete_data_for_users
     */
    public function test_userlist_discovery_and_deletion(): void {
        $user = $this->getDataGenerator()->create_user(['auth' => 'emailapproval']);
        approval_manager::create_request($user->id);
        $context = \context_user::instance($user->id);
        $userlist = new userlist($context, 'auth_emailapproval');

        provider::get_users_in_context($userlist);

        $this->assertSame([(int)$user->id], $userlist->get_userids());
        $approvedlist = new approved_userlist($context, 'auth_emailapproval', $userlist->get_userids());
        provider::delete_data_for_users($approvedlist);
        $this->assertFalse(approval_manager::get_request($user->id));
    }
}
