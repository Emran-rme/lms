<?php
// This file is part of Moodle - https://moodle.org/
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
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * Plugin strings are defined here.
 *
 * @package     auth_mobile
 * @category    string
 * @copyright   2022 Fanavar Ltd. <info@fanavar.co>
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['auth_description'] = 'Register with mobile';
$string['pluginname'] = 'Mobile Authentication';
$string['auth_mobile_user_exists'] = 'Mobile username already exists.';
$string['auth_mobile_user_does_not_exists'] = 'Mobile username does not exists.';
$string['request_code'] = 'Request Code';
$string['sent_code'] = 'Sent Code';
$string['username'] = 'Mobile';
$string['api_key'] = 'API Key';
$string['api_key_desc'] = 'Get this token from Borka service';
$string['borka_url'] = 'Borka Endpoint';
$string['borka_url_desc'] = 'Access to borka service';
$string['bad_code'] = 'Your code is incorrect.';
$string['searchbymobile'] = 'Reset password by mobile';
$string['missingtempcode'] = 'You must enter sent code';
$string['change'] = 'Change password';
$string['dear_user_verification_code_is'] = 'Dear user your verification code is: {$a}'." \n ".$_SERVER['SERVER_NAME'];


