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

namespace local_wb_news\local;

use context;
use context_system;
use moodle_exception;

/**
 * Central permission checks for news and news instances.
 *
 * Mirrors what index.php and the shortcode edit buttons already allow:
 * - local/wb_news:manage in the system context may edit everything.
 * - An instance restricted to contexts (contextids) may be edited by users with
 *   local/wb_news:manage in one of those contexts.
 * - An unrestricted instance may be edited by users with local/wb_news:editinstances.
 *
 * @package    local_wb_news
 * @copyright  2026 Wunderbyte GmbH
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class access {
    /**
     * Whether the user may manage an instance with the given contextids.
     *
     * @param string|array $contextids Comma separated string or array of context ids.
     * @return bool
     */
    public static function can_manage_contextids($contextids): bool {
        $system = context_system::instance();
        if (has_capability('local/wb_news:manage', $system)) {
            return true;
        }
        if (!is_array($contextids)) {
            $contextids = explode(',', (string) $contextids);
        }
        $contextids = array_filter(array_map('intval', $contextids));
        if (empty($contextids)) {
            return has_capability('local/wb_news:editinstances', $system);
        }
        foreach ($contextids as $contextid) {
            $context = context::instance_by_id($contextid, IGNORE_MISSING);
            if ($context && has_capability('local/wb_news:manage', $context)) {
                return true;
            }
        }
        return false;
    }

    /**
     * Whether the user may manage the instance (and the news in it).
     *
     * @param int $instanceid
     * @return bool
     */
    public static function can_manage_instance(int $instanceid): bool {
        global $DB;
        if ($instanceid <= 0) {
            return false;
        }
        $instance = $DB->get_record('local_wb_news_instance', ['id' => $instanceid], 'id, contextids');
        if (!$instance) {
            return false;
        }
        return self::can_manage_contextids((string) $instance->contextids);
    }

    /**
     * Whether the user may edit / delete the given news item (checked on its stored instance).
     *
     * @param int $newsid
     * @return bool
     */
    public static function can_manage_news(int $newsid): bool {
        global $DB;
        $news = $DB->get_record('local_wb_news', ['id' => $newsid], 'id, instanceid');
        if (!$news || (int) $news->instanceid <= 0) {
            // Unknown or already deleted (deleted news have a negative instanceid).
            return false;
        }
        return self::can_manage_instance((int) $news->instanceid);
    }

    /**
     * Whether the user may create or edit instances at all.
     *
     * @return bool
     */
    public static function can_edit_instances(): bool {
        $system = context_system::instance();
        return has_capability('local/wb_news:editinstances', $system)
            || has_capability('local/wb_news:manage', $system);
    }

    /**
     * Throw if not allowed.
     *
     * @param bool $allowed
     * @throws moodle_exception
     */
    public static function require_allowed(bool $allowed): void {
        if (!$allowed) {
            throw new moodle_exception('accessdenied', 'admin');
        }
    }
}
