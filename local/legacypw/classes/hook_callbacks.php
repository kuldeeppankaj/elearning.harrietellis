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
 * Lets users keep signing in with the password they had before the Moodle 4.3 upgrade step replaced
 * every md5 password hash with a random one.
 *
 * How it works: when the login form (or the mobile token page) is submitted, and the user still has a
 * saved original md5 hash, the typed password is checked against that hash with exactly the rules the
 * old Moodle 3.10 used. If it matches, the modern hash of the same password is stored and Moodle's
 * normal login continues. A wrong password changes nothing. Nothing here runs for any other request.
 *
 * @package    local_legacypw
 * @copyright  2026 Dotsquares
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class hook_callbacks {
    /**
     * Runs right after config.php is loaded. Must never break a page: every failure is swallowed.
     *
     * @param \core\hook\after_config $hook
     */
    public static function after_config(\core\hook\after_config $hook): void {
        try {
            if ((defined('CLI_SCRIPT') && CLI_SCRIPT) || (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST')) {
                return;
            }
            $script = (string) ($_SERVER['SCRIPT_NAME'] ?? '');
            if (!preg_match('~/login/(index|token)\.php$~', $script)) {
                return;
            }
            if (!isset($_POST['username'], $_POST['password']) || !is_string($_POST['username']) ||
                    !is_string($_POST['password'])) {
                return;
            }
            self::migrate($_POST['username'], $_POST['password']);
        } catch (\Throwable $e) {
            // Never block a login because of the bridge.
            return;
        }
    }

    /**
     * Check the typed password against the saved original hash and, if it matches, store the modern hash.
     *
     * @param string $username  Username as typed.
     * @param string $password  Password as typed.
     * @return bool True if the user was migrated by this call.
     */
    public static function migrate(string $username, #[\SensitiveParameter] string $password): bool {
        global $CFG, $DB;

        if ($username === '' || $password === '' || exceeds_password_length($password)) {
            return false;
        }
        if (!$DB->get_manager()->table_exists('local_legacypw')) {
            return false;
        }

        $username = trim(\core_text::strtolower($username));
        $user = $DB->get_record('user', [
            'username' => $username,
            'mnethostid' => $CFG->mnet_localhost_id,
            'deleted' => 0,
        ]);
        if (!$user || $user->auth === 'nologin') {
            return false;
        }
        if (get_auth_plugin($user->auth)->prevent_local_passwords()) {
            return false;
        }

        $row = $DB->get_record('local_legacypw', ['userid' => $user->id, 'state' => 'pending']);
        if (!$row || !self::matches($password, $row->md5hash)) {
            return false;
        }

        // Same steps as Moodle's update_internal_user_password(), without its side effects
        // (no early event, and no deletion of the user's mobile app tokens).
        $peppers = get_password_peppers();
        $peppered = empty($peppers) ? $password : $password . reset($peppers);
        $newhash = hash_internal_user_password($peppered);

        $transaction = $DB->start_delegated_transaction();
        try {
            $DB->set_field('user', 'password', $newhash, ['id' => $user->id]);
            $DB->update_record('local_legacypw', (object) [
                'id' => $row->id,
                'state' => 'migrated',
                'timemigrated' => time(),
            ]);
            $transaction->allow_commit();
        } catch (\Throwable $e) {
            // Undo both writes, then let the caller swallow the error so the normal login still runs.
            $transaction->rollback($e);
        }
        return true;
    }

    /**
     * The same accepted forms as the old Moodle 3.10 validate_internal_user_password().
     *
     * @param string $password  Password as typed.
     * @param string $hash      Saved original md5 hash.
     * @return bool
     */
    public static function matches(#[\SensitiveParameter] string $password, string $hash): bool {
        global $CFG;

        if (!preg_match('/^[a-f0-9]{32}$/i', $hash)) {
            return false;
        }
        $hash = strtolower($hash);
        $sitesalt = isset($CFG->passwordsaltmain) ? $CFG->passwordsaltmain : '';
        $slashed = addslashes($password);

        $candidates = [
            md5($password . $sitesalt),
            md5($password),
            md5($slashed . $sitesalt),
            md5($slashed),
        ];
        for ($i = 1; $i <= 20; $i++) {
            $alt = 'passwordsaltalt' . $i;
            if (!empty($CFG->$alt)) {
                $candidates[] = md5($password . $CFG->$alt);
                $candidates[] = md5($slashed . $CFG->$alt);
            }
        }
        foreach ($candidates as $candidate) {
            if (hash_equals($hash, $candidate)) {
                return true;
            }
        }
        return false;
    }
}
