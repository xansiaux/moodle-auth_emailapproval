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
 * English strings for auth_emailapproval.
 *
 * @package    auth_emailapproval
 * @copyright  2026 Camaths
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

$string['adminnotificationsubject'] = '{$a->sitename}: account request awaiting approval';
$string['adminnotificationtext'] = 'The email address of a new account request has been verified.

Name: {$a->fullname}
Username: {$a->username}
Email: {$a->email}

Review and approve the request: {$a->link}';
$string['alreadyapprovedmessage'] = 'Your email address and account have already been approved. You can now log in.';
$string['alreadyapprovedtitle'] = 'Account already approved';
$string['approvalbusy'] = 'This request is already being processed. Please try again in a few seconds.';
$string['approvedemailfailed'] = 'The account is active, but the notification email could not be sent.';
$string['approvedsuccess'] = 'The account has been approved and the user has been notified.';
$string['approvalnotready'] = 'This account has not completed the required email-verification stage or is in an inconsistent state.';
$string['approvalnotificationtext'] = 'Hello {$a->fullname},

Your account on {$a->sitename} has been approved. You can now log in:
{$a->link}';
$string['approvalnotificationsubject'] = '{$a->sitename}: your account has been approved';
$string['approvalrequestnotfound'] = 'This approval request no longer exists.';
$string['approve'] = 'Approve';
$string['auth_emailapprovaldescription'] = '<p>Email-based self-registration with two separate stages: the user first verifies ownership of the email address, then an administrator approves the account before its first access.</p><p>The email-verification link never logs in the pending account. Only users with the approval capability can remove the temporary suspension.</p>';
$string['auth_emailapprovalnoemail'] = 'The verification email could not be sent.';
$string['auth_emailapprovalrecaptcha'] = 'Adds the site reCAPTCHA element to the self-registration form, when reCAPTCHA is configured globally.';
$string['auth_emailapprovalrecaptcha_key'] = 'Enable reCAPTCHA';
$string['awaitingapprovalmessage'] = 'Your email address has been verified. Your account is now awaiting administrator approval. You will receive another email when access is enabled.';
$string['emailconfirmedat'] = 'Email verified';
$string['emailapproval:approve'] = 'Approve pending account requests';
$string['emailverificationsent'] = 'A verification email has been sent to {$a}. Follow its link to verify your address. Your account will then require administrator approval.';
$string['emailverificationrequiredtitle'] = 'Email verification required';
$string['emailverificationtitle'] = 'Email address verified';
$string['nopendingrequests'] = 'No verified account request is awaiting approval.';
$string['pendingrequests'] = 'Pending account approvals';
$string['pendingrequestsdesc'] = 'These users have verified their email address but cannot log in until an administrator approves their account.';
$string['pluginname'] = 'Email self-registration with admin approval';
$string['privacy:metadata:request'] = 'Temporary state kept while a self-registered account awaits email verification or administrator approval.';
$string['privacy:metadata:request:timeconfirmed'] = 'The time when ownership of the email address was verified.';
$string['privacy:metadata:request:timecreated'] = 'The time when the account request was created.';
$string['privacy:metadata:request:userid'] = 'The user whose account is awaiting verification or approval.';
$string['privacy:path'] = 'Account approval request';
