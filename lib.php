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
 * Library functions for AI Rubric Generator.
 *
 * @package   local_rubricgenerator
 * @copyright   2026 Mohammad Nabil <mohammad@smartlearn.education>
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

if (!function_exists('local_rubricgenerator_extend_settings_navigation')) {
    /**
     * Extends the module navigation with a link to generate rubric.
     *
     * This adds a "Generate Rubric with AI" link in the assignment settings.
     *
     * @param settings_navigation $settingsnav The settings navigation object
     * @param context $context The context object
     */
    function local_rubricgenerator_extend_settings_navigation(settings_navigation $settingsnav, context $context) {

    global $PAGE;

    // Only add for module contexts.
    if ($context->contextlevel !== CONTEXT_MODULE) {
        return;
    }

    // Check capability.
    if (!has_capability('moodle/grade:managegradingforms', $context)) {
        return;
    }

    // Get the course module.
    $cm = $PAGE->cm;
    if (!$cm) {
        return;
    }

    // Only for modules that support advanced grading (primarily assignments).
    $supportedmods = ['assign', 'workshop'];
    if (!in_array($cm->modname, $supportedmods)) {
        return;
    }

    // Find the module admin node.
    $modulenode = $settingsnav->find('modulesettings', navigation_node::TYPE_SETTING);
    if (!$modulenode) {
        // Try finding by module name.
        $modulenode = $settingsnav->find($cm->modname . 'admin', navigation_node::TYPE_SETTING);
    }

    if (!$modulenode) {
        return;
    }

    // Create the link to rubric generator.
    $url = new moodle_url('/local/rubricgenerator/initgenerate.php', ['cmid' => $cm->id]);

    $modulenode->add(
        get_string('generaterubric', 'local_rubricgenerator'),
        $url,
        navigation_node::TYPE_SETTING,
        null,
        'rubricgenerator',
        new pix_icon('i/report', '')
    );

    // Create the link to import rubric from CSV.
    $importurl = new moodle_url('/local/rubricgenerator/initgenerate.php', ['cmid' => $cm->id, 'mode' => 'import']);

    $modulenode->add(
        get_string('importrubric', 'local_rubricgenerator'),
        $importurl,
        navigation_node::TYPE_SETTING,
        null,
        'importrubric',
        new pix_icon('i/import', '')
    );

    // Create the link to description generator (only for assignments).
    if ($cm->modname === 'assign' && has_capability('mod/assign:addinstance', $context)) {
        $descurl = new moodle_url('/local/rubricgenerator/initdescription.php', ['cmid' => $cm->id]);

        $modulenode->add(
            get_string('generatedescription', 'local_rubricgenerator'),
            $descurl,
            navigation_node::TYPE_SETTING,
            null,
            'descriptiongenerator',
            new pix_icon('i/edit', '')
        );
    }
}
}

if (!function_exists('local_rubricgenerator_get_tones')) {
    /**
     * Get the configured rubric tones from plugin settings.
     *
     * @return array Array of tones with 'key', 'name', 'prompt'.
     */
    function local_rubricgenerator_get_tones() {
        $config = get_config('local_rubricgenerator', 'tones');
        if (empty($config)) {
            // Return default if not configured.
            return [
                ['key' => 'none', 'name' => 'None (Default)', 'prompt' => ''],
                ['key' => 'academic', 'name' => 'Academic (Formal & Rigorous)', 'prompt' => 'Use formal, scholarly language with precise terminology. Emphasize critical thinking, evidence-based analysis, and intellectual rigor. The tone should be objective and analytical.'],
            ];
        }

        $tones = json_decode($config, true);
        return is_array($tones) ? $tones : [];
    }
}


if (!function_exists('local_rubricgenerator_get_tone_options')) {
    /**
     * Get tones formatted for a form select element.
     *
     * @return array Key => Name pairs for select dropdown.
     */
    function local_rubricgenerator_get_tone_options() {
        $tones = local_rubricgenerator_get_tones();
        $options = [];
        foreach ($tones as $tone) {
            if (isset($tone['key']) && isset($tone['name'])) {
                $options[$tone['key']] = $tone['name'];
            }
        }
        return $options;
    }
}

if (!function_exists('local_rubricgenerator_get_tone_prompt')) {
    /**
     * Get the prompt for a specific tone.
     *
     * @param string $key The tone key.
     * @return string The prompt instruction, or empty string.
     */
    function local_rubricgenerator_get_tone_prompt($key) {
        $tones = local_rubricgenerator_get_tones();
        foreach ($tones as $tone) {
            if (isset($tone['key']) && $tone['key'] === $key) {
                return $tone['prompt'] ?? '';
            }
        }
        return '';
    }
}

if (!function_exists('local_rubricgenerator_get_frameworks')) {
    /**
     * Get the configured educational frameworks from plugin settings.
     *
     * @return array Array of frameworks with 'key', 'name', 'prompt'.
     */
    function local_rubricgenerator_get_frameworks() {
        $config = get_config('local_rubricgenerator', 'frameworks');
        if (empty($config)) {
            // Return default if not configured.
            return [
                ['key' => 'none', 'name' => 'None (General Purpose)', 'prompt' => ''],
            ];
        }

        $frameworks = json_decode($config, true);
        return is_array($frameworks) ? $frameworks : [];
    }
}

if (!function_exists('local_rubricgenerator_get_framework_options')) {
    /**
     * Get frameworks formatted for a form select element.
     *
     * @return array Key => Name pairs for select dropdown.
     */
    function local_rubricgenerator_get_framework_options() {
        $frameworks = local_rubricgenerator_get_frameworks();
        $options = [];
        foreach ($frameworks as $framework) {
            if (isset($framework['key']) && isset($framework['name'])) {
                $options[$framework['key']] = $framework['name'];
            }
        }
        return $options;
    }
}

if (!function_exists('local_rubricgenerator_get_framework_prompt')) {
    /**
     * Get the prompt for a specific framework.
     *
     * @param string $key The framework key.
     * @return string The prompt instruction, or empty string.
     */
    function local_rubricgenerator_get_framework_prompt($key) {
        $frameworks = local_rubricgenerator_get_frameworks();
        foreach ($frameworks as $framework) {
            if (isset($framework['key']) && $framework['key'] === $key) {
                return $framework['prompt'] ?? '';
            }
        }
        return '';
    }
}

