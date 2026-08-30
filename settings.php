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
 * Admin settings for the email self-registration with admin approval plugin.
 *
 * @package    auth_emailapproval
 * @copyright  2026 Camaths
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$ADMIN->add('authsettings', new admin_externalpage(
    'auth_emailapproval_pending',
    new lang_string('pendingrequests', 'auth_emailapproval'),
    new moodle_url('/auth/emailapproval/pending.php'),
    'auth/emailapproval:approve',
));

if ($ADMIN->fulltree) {
    $settings->add(new admin_setting_heading(
        'auth_emailapproval/pluginname',
        '',
        new lang_string('auth_emailapprovaldescription', 'auth_emailapproval'),
    ));

    $settings->add(new admin_setting_configselect(
        'auth_emailapproval/recaptcha',
        new lang_string('auth_emailapprovalrecaptcha_key', 'auth_emailapproval'),
        new lang_string('auth_emailapprovalrecaptcha', 'auth_emailapproval'),
        0,
        [new lang_string('no'), new lang_string('yes')],
    ));

    $authplugin = get_auth_plugin('emailapproval');
    display_auth_lock_options(
        $settings,
        $authplugin->authtype,
        $authplugin->userfields,
        get_string('auth_fieldlocks_help', 'auth'),
        false,
        false,
    );
}
