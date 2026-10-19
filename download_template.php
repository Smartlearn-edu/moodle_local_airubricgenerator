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
 * Download sample CSV rubric template.
 *
 * @package     local_rubricgenerator
 * @copyright   2026 Mohammad Nabil <mohammad@smartlearn.education>
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require('../../config.php');

$format = optional_param('format', 'weighted', PARAM_ALPHA);
$contextid = optional_param('contextid', 0, PARAM_INT);

require_login();

if ($contextid > 0) {
    $context = context::instance_by_id($contextid, MUST_EXIST);
    require_capability('moodle/grade:managegradingforms', $context);
}

$csvcontent = \local_rubricgenerator\csv_parser::get_sample_csv($format);
if ($format === 'guide') {
    $filename = 'marking_guide_template.csv';
} else if ($format === 'explicit') {
    $filename = 'rubric_template_explicit.csv';
} else {
    $filename = 'rubric_template_weighted.csv';
}

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Content-Length: ' . strlen($csvcontent));
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

echo $csvcontent;
exit;
