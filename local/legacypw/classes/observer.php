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

namespace local_legacypw;

/**
 * Event observers of the legacy password bridge.
 *
 * @package    local_legacypw
 * @copyright  2026 Dotsquares
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class observer {
    /**
     * A password was set by the user, an admin or a reset: the old password must never overwrite it.
     *
     * @param \core\event\user_password_updated $event
     */
    public static function password_updated(\core\event\user_password_updated $event): void {
        global $DB;
        $userid = $event->relateduserid ?? $event->objectid;
        if (!$userid) {
            return;
        }
        $DB->execute(
            "UPDATE {local_legacypw} SET state = :state, timemigrated = :now WHERE userid = :userid AND state = :pending",
            ['state' => 'superseded', 'now' => time(), 'userid' => $userid, 'pending' => 'pending']
        );
    }

    /**
     * An account was deleted: its stored hash is removed with it.
     *
     * @param \core\event\user_deleted $event
     */
    public static function user_deleted(\core\event\user_deleted $event): void {
        global $DB;
        $DB->delete_records('local_legacypw', ['userid' => $event->objectid]);
    }
}
