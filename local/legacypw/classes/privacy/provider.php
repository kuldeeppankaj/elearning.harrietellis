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

namespace local_legacypw\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\userlist;

/**
 * Privacy provider of the legacy password bridge.
 *
 * @package    local_legacypw
 * @copyright  2026 Dotsquares
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class provider implements
        \core_privacy\local\metadata\provider,
        \core_privacy\local\request\core_userlist_provider,
        \core_privacy\local\request\plugin\provider {

    /**
     * Describe the stored data.
     *
     * @param collection $collection
     * @return collection
     */
    public static function get_metadata(collection $collection): collection {
        $collection->add_database_table('local_legacypw', [
            'userid' => 'privacy:metadata:local_legacypw:userid',
            'md5hash' => 'privacy:metadata:local_legacypw:md5hash',
            'state' => 'privacy:metadata:local_legacypw:state',
            'timemigrated' => 'privacy:metadata:local_legacypw:timemigrated',
        ], 'privacy:metadata:local_legacypw');
        return $collection;
    }

    /**
     * User contexts that hold data of the user.
     *
     * @param int $userid
     * @return contextlist
     */
    public static function get_contexts_for_userid(int $userid): contextlist {
        $contextlist = new contextlist();
        $contextlist->add_from_sql(
            "SELECT c.id FROM {context} c JOIN {local_legacypw} l ON l.userid = c.instanceid WHERE c.contextlevel = :level AND l.userid = :userid",
            ['level' => CONTEXT_USER, 'userid' => $userid]
        );
        return $contextlist;
    }

    /**
     * Users with data in a context.
     *
     * @param userlist $userlist
     */
    public static function get_users_in_context(userlist $userlist): void {
        $context = $userlist->get_context();
        if ($context->contextlevel == CONTEXT_USER) {
            $userlist->add_from_sql('userid', "SELECT userid FROM {local_legacypw} WHERE userid = :userid",
                ['userid' => $context->instanceid]);
        }
    }

    /**
     * Nothing is exported: the stored value is a security hash, not personal content.
     *
     * @param approved_contextlist $contextlist
     */
    public static function export_user_data(approved_contextlist $contextlist) {
        // The hash is deliberately not exported.
    }

    /**
     * Delete the data held in a context.
     *
     * @param \context $context
     */
    public static function delete_data_for_all_users_in_context(\context $context) {
        global $DB;
        if ($context->contextlevel == CONTEXT_USER) {
            $DB->delete_records('local_legacypw', ['userid' => $context->instanceid]);
        }
    }

    /**
     * Delete the data of one user.
     *
     * @param approved_contextlist $contextlist
     */
    public static function delete_data_for_user(approved_contextlist $contextlist) {
        global $DB;
        $DB->delete_records('local_legacypw', ['userid' => $contextlist->get_user()->id]);
    }

    /**
     * Delete the data of several users in a context.
     *
     * @param approved_userlist $userlist
     */
    public static function delete_data_for_users(approved_userlist $userlist) {
        global $DB;
        $context = $userlist->get_context();
        if ($context->contextlevel != CONTEXT_USER) {
            return;
        }
        foreach ($userlist->get_userids() as $userid) {
            if ($userid == $context->instanceid) {
                $DB->delete_records('local_legacypw', ['userid' => $userid]);
            }
        }
    }
}
