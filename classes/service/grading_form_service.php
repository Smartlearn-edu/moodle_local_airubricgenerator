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

namespace local_rubricgenerator\service;

use stdClass;
use context;
use gradingform_controller;
use gradingform_guide_controller;
use moodle_exception;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/grade/grading/lib.php');

/**
 * Service for managing Moodle Native Grading Form Controllers and Competencies.
 *
 * @package    local_rubricgenerator
 * @copyright  2026 Mohammad Nabil <mohammad@smartlearn.education>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class grading_form_service {

    /**
     * Extract active grading definition (Rubric or Marking Guide) from a grading area.
     *
     * @param int $areaid The grading area ID.
     * @return array|null Array with definition details or null.
     */
    public static function extract_existing_definition(int $areaid): ?array {
        global $DB;

        $manager = get_grading_manager($areaid);
        $activemethod = $manager->get_active_method();

        $method = $activemethod;
        if ($method !== 'rubric' && $method !== 'guide') {
            if ($DB->record_exists('grading_definitions', ['areaid' => $areaid, 'method' => 'guide'])) {
                $method = 'guide';
            } else if ($DB->record_exists('grading_definitions', ['areaid' => $areaid, 'method' => 'rubric'])) {
                $method = 'rubric';
            } else {
                return null;
            }
        }

        $controller = $manager->get_controller($method);
        if (!$controller->is_form_defined()) {
            return null;
        }

        $definition = $controller->get_definition();
        if (!$definition) {
            return null;
        }

        if ($method === 'guide') {
            $guide = [];
            $criteria = $DB->get_records('gradingform_guide_criteria', ['definitionid' => $definition->id], 'sortorder ASC');
            foreach ($criteria as $criterion) {
                $guide[] = [
                    'id' => (int)$criterion->id,
                    'shortname' => $criterion->shortname,
                    'description' => $criterion->description,
                    'markers' => $criterion->descriptionmarkers,
                    'maxscore' => (float)$criterion->maxscore,
                ];
            }

            return [
                'id' => $definition->id,
                'name' => $definition->name,
                'method' => 'guide',
                'guide' => $guide,
                'criteria' => $guide,
                'hasactiveinstances' => $controller->has_active_instances(),
            ];
        } else {
            $rubric = [];
            $criteria = $DB->get_records('gradingform_rubric_criteria', ['definitionid' => $definition->id], 'sortorder ASC');

            foreach ($criteria as $criterion) {
                $levels = $DB->get_records('gradingform_rubric_levels', ['criterionid' => $criterion->id], 'score DESC');
                $leveldata = [];
                foreach ($levels as $level) {
                    $leveldata[] = [
                        'id' => (int)$level->id,
                        'score' => (float)$level->score,
                        'definition' => $level->definition,
                    ];
                }
                $rubric[$criterion->description] = $leveldata;
            }

            return [
                'id' => $definition->id,
                'name' => $definition->name,
                'method' => 'rubric',
                'rubric' => $rubric,
                'criteria' => $rubric,
                'hasactiveinstances' => $controller->has_active_instances(),
            ];
        }
    }

    /**
     * Save a Rubric or Marking Guide using Moodle core grading controllers.
     *
     * @param int $areaid Grading area ID.
     * @param string $method 'rubric' or 'guide'.
     * @param array $criteriadata Array of criteria.
     * @param string|null $customname Custom definition name.
     * @return bool True on success.
     * @throws moodle_exception On failure.
     */
    public static function save_definition(int $areaid, string $method, array $criteriadata, ?string $customname = null): bool {
        $manager = get_grading_manager($areaid);
        $controller = $manager->get_controller($method);

        $data = new stdClass();
        $timestamp = date('d/m/Y H:i:s');
        if ($method === 'guide') {
            $data->name = $customname ?: get_string('generatedguidename', 'local_rubricgenerator', $timestamp);
        } else {
            $data->name = $customname ?: get_string('generatedrubricname', 'local_rubricgenerator', $timestamp);
        }

        $data->description = '';
        $data->description_editor = [
            'text' => '',
            'format' => FORMAT_HTML,
            'itemid' => 0,
        ];
        $data->status = gradingform_controller::DEFINITION_STATUS_READY;

        if ($method === 'guide') {
            $criteria = [];
            $cidx = 1;
            foreach ($criteriadata as $crit) {
                $criteria['NEWID' . $cidx] = [
                    'sortorder' => $cidx,
                    'shortname' => $crit['shortname'],
                    'description' => $crit['description'] ?? '',
                    'descriptionformat' => FORMAT_HTML,
                    'descriptionmarkers' => $crit['markers'] ?? '',
                    'descriptionmarkersformat' => FORMAT_HTML,
                    'maxscore' => (float)$crit['maxscore'],
                ];
                $cidx++;
            }

            $data->guide = [
                'criteria' => $criteria,
                'comments' => [],
                'options' => gradingform_guide_controller::get_default_options(),
                'regrade' => 0,
            ];

            if ($controller->is_form_defined()) {
                $currentdef = $controller->get_definition();
                $data->id = $currentdef->id;
                if ($controller->has_active_instances()) {
                    $data->guide['regrade'] = 1;
                }
            }
        } else {
            $criteria = [];
            $cidx = 1;
            $lidx = 1;

            foreach ($criteriadata as $criteriontext => $levels) {
                $clevels = [];
                foreach ($levels as $level) {
                    $clevels['NEWID' . $lidx++] = [
                        'score' => (float)$level['score'],
                        'definition' => $level['definition'],
                        'definitionformat' => FORMAT_HTML,
                    ];
                }
                $criteria['NEWID' . $cidx] = [
                    'sortorder' => $cidx,
                    'description' => $criteriontext,
                    'descriptionformat' => FORMAT_HTML,
                    'levels' => $clevels,
                ];
                $cidx++;
            }

            $data->rubric = [
                'criteria' => $criteria,
                'options' => [
                    'sortlevelsasc' => 0,
                    'lockzeropoints' => 1,
                ],
                'regrade' => 0,
            ];

            if ($controller->is_form_defined()) {
                $currentdef = $controller->get_definition();
                $data->id = $currentdef->id;
                if ($controller->has_active_instances()) {
                    $data->rubric['regrade'] = 1;
                }
            }
        }

        $controller->update_definition($data);
        $manager->set_active_method($method);

        return true;
    }

    /**
     * Retrieve complete assignment context including linked competencies.
     *
     * @param int $contextid Context ID.
     * @return array
     */
    public static function get_assignment_context(int $contextid): array {
        global $DB;

        [$context, $course, $cm] = get_context_info_array($contextid);
        $assign = $DB->get_record('assign', ['id' => $cm->instance], '*', MUST_EXIST);

        $gradeitem = $DB->get_record('grade_items', [
            'itemtype' => 'mod',
            'itemmodule' => 'assign',
            'iteminstance' => $assign->id,
            'courseid' => $course->id,
        ]);

        $maxgrade = $gradeitem ? (float)$gradeitem->grademax : (float)$assign->grade;

        // Retrieve official competencies.
        $competencies = [];
        if (class_exists('\\core_competency\\api')) {
            try {
                $cmcomps = \core_competency\api::list_course_module_competencies_in_course_module($cm->id);
                foreach ($cmcomps as $cmcomp) {
                    $comp = $cmcomp->get_competency();
                    $competencies[] = [
                        'id' => $comp->get('id'),
                        'shortname' => $comp->get('shortname'),
                        'idnumber' => $comp->get('idnumber'),
                        'description' => strip_tags($comp->get('description')),
                    ];
                }
            } catch (\Throwable $e) {
                debugging('Error querying core_competency: ' . $e->getMessage(), DEBUG_DEVELOPER);
            }
        }

        return [
            'name' => $assign->name,
            'description' => $assign->intro,
            'activity' => $assign->activity ?? '',
            'maxgrade' => $maxgrade,
            'competencies' => $competencies,
            'courseid' => $course->id,
            'cmid' => $cm->id,
        ];
    }
}
