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
 * Initializes description generator and redirects to generate page.
 *
 * @package   local_rubricgenerator
 * @copyright   2026 Mohammad Nabil <mohammad@smartlearn.education>
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require('../../config.php');

$cmid  = required_param('cmid', PARAM_INT);
$debug = optional_param('debug', 0, PARAM_BOOL);

$cm      = get_coursemodule_from_id(null, $cmid, 0, false, MUST_EXIST);
$context = context_module::instance($cm->id);
$course  = $DB->get_record('course', ['id' => $cm->course], '*', MUST_EXIST);

require_login($course, true, $cm);
require_capability('mod/assign:addinstance', $context);

// Only for assign module.
if ($cm->modname !== 'assign') {
    $returnurl = new moodle_url('/mod/' . $cm->modname . '/view.php', ['id' => $cm->id]);
    redirect($returnurl, get_string('descgen_onlyassign', 'local_rubricgenerator'), 5);
}

$returnurl = new moodle_url('/mod/' . $cm->modname . '/view.php', ['id' => $cm->id]);

// Redirect to the description generate page.
$generateurl = new moodle_url('/local/rubricgenerator/descriptiongenerate.php', [
    'cmid' => $cmid,
    'returnurl' => $returnurl->out(false),
]);

redirect($generateurl);
