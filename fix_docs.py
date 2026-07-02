import os
import glob

files = glob.glob('/home/mohammad/Dev/plugins/local/moodle_local_airubricgenerator/**/*.php', recursive=True)
bad_block = """/**
 * local_airubricgenerator plugin.
 *
 * @package     local_airubricgenerator
 * @copyright   2026 Mohammad Nabil <mohammad@smartlearn.education>
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

* """

for fpath in files:
    with open(fpath, 'r') as f:
        content = f.read()
    if bad_block in content:
        content = content.replace(bad_block, "/**\n * ")
        with open(fpath, 'w') as f:
            f.write(content)
        print("Fixed", fpath)
