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
 * Language strings of the legacy password bridge.
 *
 * @package    local_legacypw
 * @copyright  2026 Dotsquares
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['pluginname'] = 'Legacy password bridge';
$string['privacy:metadata:local_legacypw'] = 'Original password hash kept from before the Moodle 4.3 upgrade step, so a user can keep signing in with the old password.';
$string['privacy:metadata:local_legacypw:userid'] = 'The user the hash belongs to.';
$string['privacy:metadata:local_legacypw:md5hash'] = 'The original md5 password hash.';
$string['privacy:metadata:local_legacypw:state'] = 'Whether the bridge is still pending, was used (migrated) or was replaced by a new password (superseded).';
$string['privacy:metadata:local_legacypw:timemigrated'] = 'When the state last changed.';
