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
 * Export rubric to printable/Word format.
 *
 * @package   local_rubricgenerator
 * @copyright   2026 Mohammad Nabil <mohammad@smartlearn.education>
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require('../../config.php');

$rubricjson = required_param('rubricjson', PARAM_RAW);
$format = optional_param('format', 'html', PARAM_ALPHA);
$contextid = required_param('contextid', PARAM_INT);

$context = context::instance_by_id($contextid, MUST_EXIST);
[$context, $course, $cm] = get_context_info_array($contextid);

require_login($course, true, $cm);
require_capability('moodle/grade:managegradingforms', $context);

$data = json_decode($rubricjson, true);
if (!$data || !is_array($data)) {
    throw new moodle_exception('invalidrubricdata', 'local_rubricgenerator');
}

$isguide = (isset($data['method']) && $data['method'] === 'guide')
    || isset($data['criteria'][0]['shortname'])
    || isset($data[0]['shortname']);

$totalpoints = 0;
if ($isguide) {
    $guidecriteria = $data['criteria'] ?? (isset($data[0]['shortname']) ? $data : []);
    foreach ($guidecriteria as $crit) {
        $totalpoints += (float)($crit['maxscore'] ?? 0);
    }
} else {
    $rubric = $data['rubric'] ?? $data;
    foreach ($rubric as $levels) {
        $maxscore = 0;
        foreach ($levels as $level) {
            if ($level['score'] > $maxscore) {
                $maxscore = $level['score'];
            }
        }
        $totalpoints += $maxscore;
    }
}

// Get assignment name if available.
$assignmentname = '';
if ($cm && $cm->modname === 'assign') {
    $assign = $DB->get_record('assign', ['id' => $cm->instance], 'name');
    if ($assign) {
        $assignmentname = $assign->name;
    }
}

// For Word format, set appropriate headers.
if ($format === 'word') {
    $prefix = $isguide ? 'marking_guide' : 'rubric';
    $filename = clean_filename($assignmentname ?: $prefix) . '_' . $prefix . '.doc';
    header("Content-Type: application/msword");
    header("Content-Disposition: attachment; filename=\"{$filename}\"");
}

// Build the HTML output.
$html = '<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>' . s($assignmentname ?: get_string('exporttitle', 'local_rubricgenerator')) . '</title>
    <style>
        * {
            box-sizing: border-box;
        }
        body {
            font-family: "Segoe UI", Arial, sans-serif;
            font-size: 11pt;
            line-height: 1.4;
            color: #333;
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }
        h1 {
            color: #0073aa;
            font-size: 18pt;
            margin-bottom: 5px;
            border-bottom: 2px solid #0073aa;
            padding-bottom: 10px;
        }
        .meta {
            color: #666;
            font-size: 10pt;
            margin-bottom: 20px;
        }
        .total-points {
            background: #e7f3ff;
            padding: 10px 15px;
            border-radius: 5px;
            font-weight: bold;
            margin-bottom: 20px;
            display: inline-block;
        }
        .criterion {
            margin-bottom: 25px;
            border: 1px solid #ddd;
            border-radius: 5px;
            overflow: hidden;
            page-break-inside: avoid;
        }
        .criterion-header {
            background: #0073aa;
            color: white;
            padding: 10px 15px;
            font-weight: bold;
            font-size: 12pt;
        }
        .levels-table {
            width: 100%;
            border-collapse: collapse;
        }
        .levels-table td {
            padding: 10px;
            border: 1px solid #ddd;
            vertical-align: top;
        }
        .level-score {
            font-weight: bold;
            color: #0073aa;
            margin-bottom: 5px;
        }
        .level-zero {
            background: #fff5f5;
        }
        .footer {
            margin-top: 30px;
            padding-top: 15px;
            border-top: 1px solid #ddd;
            font-size: 9pt;
            color: #888;
        }
        /* Print styles */
        @media print {
            body {
                padding: 0;
                font-size: 10pt;
            }
            .no-print {
                display: none !important;
            }
            .criterion {
                page-break-inside: avoid;
            }
            h1 {
                font-size: 14pt;
            }
        }
        /* Action bar for HTML view */
        .action-bar {
            background: #f8f9fa;
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 5px;
            border: 1px solid #ddd;
        }
        .action-bar button, .action-bar a {
            display: inline-block;
            padding: 10px 20px;
            margin-right: 10px;
            background: #0073aa;
            color: white;
            text-decoration: none;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 11pt;
        }
        .action-bar button:hover, .action-bar a:hover {
            background: #005a87;
        }
        .action-bar .instructions {
            margin-top: 10px;
            font-size: 10pt;
            color: #666;
        }
    </style>
</head>
<body>';

// Action bar (only for HTML view, not Word).
if ($format !== 'word') {
    $wordurl = new moodle_url('/local/rubricgenerator/export.php', [
        'rubricjson' => $rubricjson,
        'contextid' => $contextid,
        'format' => 'word',
    ]);

    $html .= '
    <div class="action-bar no-print">
        <button onclick="window.print()">🖨️ ' . get_string('printorpdf', 'local_rubricgenerator') . '</button>
        <a href="' . $wordurl->out(false) . '">📄 ' . get_string('downloadword', 'local_rubricgenerator') . '</a>
        <div class="instructions">' . get_string('exportinstructions', 'local_rubricgenerator') . '</div>
    </div>';
}

// Header.
$html .= '<h1>' . s($assignmentname ?: get_string('generaterubric', 'local_rubricgenerator')) . '</h1>';
$html .= '<div class="meta">' . get_string('generatedon', 'local_rubricgenerator', date('F j, Y g:i A')) . '</div>';
$html .= '<div class="total-points">' . get_string('totalpoints', 'local_rubricgenerator') . ': ' . $totalpoints . '</div>';

// Criteria.
if ($isguide) {
    foreach ($guidecriteria as $crit) {
        $html .= '<div class="criterion" style="margin-bottom: 20px; border: 1px solid #dee2e6; border-radius: 6px; overflow: hidden;">';
        $html .= '<div class="criterion-header" style="background: #0073aa; color: white; padding: 10px 15px; font-weight: bold; display: flex; justify-content: space-between;">';
        $html .= '<span>' . s($crit['shortname']) . '</span>';
        $html .= '<span>' . ((float)$crit['maxscore']) . ' ' . get_string('points', 'local_rubricgenerator') . '</span>';
        $html .= '</div>';
        $html .= '<div style="padding: 15px;">';
        $html .= '<div style="margin-bottom: 10px;"><strong>' . get_string('student_description', 'local_rubricgenerator') . ':</strong><br>' . s($crit['description']) . '</div>';
        $html .= '<div style="background: #f8f9fa; border-left: 3px solid #0073aa; padding: 10px;"><strong>' . get_string('marker_guidance', 'local_rubricgenerator') . ':</strong><br>' . s($crit['markers']) . '</div>';
        $html .= '</div>';
        $html .= '</div>';
    }
} else {
    foreach ($rubric as $criterionname => $levels) {
        $html .= '<div class="criterion">';
        $html .= '<div class="criterion-header">' . s($criterionname) . '</div>';

        // Sort levels by score descending.
        usort($levels, function ($a, $b) {
            return $b['score'] <=> $a['score'];
        });

        $html .= '<table class="levels-table"><tr>';

        foreach ($levels as $level) {
            $zeroclass = ($level['score'] == 0) ? ' level-zero' : '';
            $html .= '<td class="level-cell' . $zeroclass . '">';
            $html .= '<div class="level-score">' . $level['score'] . ' ' . get_string('points', 'local_rubricgenerator') . '</div>';
            $html .= '<div class="level-definition">' . s($level['definition']) . '</div>';
            $html .= '</td>';
        }

        $html .= '</tr></table>';
        $html .= '</div>';
    }
}

// Footer.
$html .= '<div class="footer">' . get_string('generatedby', 'local_rubricgenerator') . '</div>';

$html .= '</body></html>';

echo $html;
