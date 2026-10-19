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
 * Initializes grading area and redirects to generate page.
 *
 * @package   local_rubricgenerator
 * @copyright   2026 Mohammad Nabil <mohammad@smartlearn.education>
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require('../../config.php');
require_once($CFG->dirroot . '/grade/grading/lib.php');

$cmid  = required_param('cmid', PARAM_INT);
$debug = optional_param('debug', 0, PARAM_BOOL);
$mode  = optional_param('mode', '', PARAM_ALPHA);

$cm      = get_coursemodule_from_id(null, $cmid, 0, false, MUST_EXIST);
$context = context_module::instance($cm->id);
$course  = $DB->get_record('course', ['id' => $cm->course], '*', MUST_EXIST);

require_login($course, true, $cm);
require_capability('moodle/grade:managegradingforms', $context);

$component = 'mod_' . $cm->modname;
$area = 'submissions';

$method = optional_param('method', '', PARAM_ALPHA);

// Get or create grading area.
$gradingarea = $DB->get_record('grading_areas', [
    'contextid' => $context->id,
    'component' => $component,
    'areaname'  => $area,
]);

if (!$gradingarea) {
    $gradingarea = new stdClass();
    $gradingarea->contextid = $context->id;
    $gradingarea->component = $component;
    $gradingarea->areaname = $area;
    $gradingarea->activemethod = !empty($method) ? $method : 'rubric';
    $gradingarea->id = $DB->insert_record('grading_areas', $gradingarea);
} else if (!empty($method) && in_array($method, ['rubric', 'guide']) && $gradingarea->activemethod !== $method) {
    $gradingarea->activemethod = $method;
    $DB->update_record('grading_areas', $gradingarea);
}

$activemethod = !empty($gradingarea->activemethod) ? $gradingarea->activemethod : 'rubric';

// Check if a definition already exists (either rubric or guide).
$alreadyexists = $DB->record_exists('grading_definitions', [
    'areaid' => $gradingarea->id,
    'method' => $activemethod,
]);

if (!$alreadyexists) {
    $othermethod = ($activemethod === 'rubric') ? 'guide' : 'rubric';
    if ($DB->record_exists('grading_definitions', ['areaid' => $gradingarea->id, 'method' => $othermethod])) {
        $alreadyexists = true;
    }
}

$returnurl = new moodle_url('/mod/' . $cm->modname . '/view.php', ['id' => $cm->id]);

if ($alreadyexists && empty($mode)) {
    // If a grading form already exists and no specific mode was chosen, route to Audit mode.
    $mode = 'audit';
}

// Redirect to the generate page.
$params = [
    'areaid' => $gradingarea->id,
    'contextid' => $context->id,
    'returnurl' => $returnurl->out(false),
];
if (!empty($mode)) {
    $params['mode'] = $mode;
}
if (!empty($method)) {
    $params['method'] = $method;
}
$generateurl = new moodle_url('/local/rubricgenerator/generate.php', $params);

redirect($generateurl);
