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

/**
 * Library functions for AI Rubric Generator.
 *
 * @package   local_rubricgenerator
 * @copyright 2025 Your Name
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

/**
 * Extends the module navigation with a link to generate rubric.
 *
 * This adds a "Generate Rubric with AI" link in the assignment settings.
 *
 * @param settings_navigation $settingsnav The settings navigation object
 * @param context $context The context object
 */
function local_rubricgenerator_extend_settings_navigation(settings_navigation $settingsnav, context $context)
{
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

    // Create the link to our generator.
    $url = new moodle_url('/local/rubricgenerator/initgenerate.php', ['cmid' => $cm->id]);

    $modulenode->add(
        get_string('generaterubric', 'local_rubricgenerator'),
        $url,
        navigation_node::TYPE_SETTING,
        null,
        'rubricgenerator',
        new pix_icon('i/report', '')
    );
}
