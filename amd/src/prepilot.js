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
 * Pre-pilot test module for AI Rubric Generator.
 *
 * @module     local_rubricgenerator/prepilot
 * @copyright  2026 Mohammad Nabil <mohammad@smartlearn.education>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
define(['jquery', 'core/str'], function($, str) {
    return {
        init: function(workerUrl) {
            const fileInput = document.getElementById("prepilot_file");
            const textArea = document.getElementById("prepilot_text");

            if (fileInput && textArea && window.pdfjsLib) {
                // Set worker source
                window.pdfjsLib.GlobalWorkerOptions.workerSrc = workerUrl;

                fileInput.addEventListener("change", async function(e) {
                    if (!this.files || !this.files[0]) return;
                    
                    const file = this.files[0];
                    const type = file.type;
                    
                    // Show processing indicator
                    const originalPlaceholder = textArea.placeholder;
                    
                    try {
                        const extractingText = await str.get_string('extractingtext', 'local_rubricgenerator');
                        textArea.placeholder = "⏳ " + extractingText;
                    } catch (e) {
                        textArea.placeholder = "⏳ Extracting text from file... please wait...";
                    }
                    textArea.value = ""; // Clear current value

                    try {
                        if (type === "application/pdf") {
                            const arrayBuffer = await file.arrayBuffer();
                            const pdf = await window.pdfjsLib.getDocument(arrayBuffer).promise;
                            let fullText = "";

                            // Iterate through all pages
                            for (let i = 1; i <= pdf.numPages; i++) {
                                const page = await pdf.getPage(i);
                                const textContent = await page.getTextContent();
                                const pageText = textContent.items.map(item => item.str).join(" ");
                                fullText += pageText + "\n\n";
                            }
                            
                            textArea.value = fullText.trim();
                            
                        } else if (type === "text/plain") {
                            const text = await file.text();
                            textArea.value = text;
                        } 
                        // Note: DOCX extraction is much harder in browser without heavy libraries.
                        // For DOC/DOCX, the user will still need to paste.
                        
                    } catch (error) {
                        console.error("Error extraction text:", error);
                        try {
                            const errorText = await str.get_string('errorextractingtext', 'local_rubricgenerator');
                            textArea.value = "⚠️ " + errorText;
                        } catch (e) {
                            textArea.value = "⚠️ Error extracting text from file. Please copy and paste the text manually.";
                        }
                    } finally {
                        textArea.placeholder = originalPlaceholder;
                    }
                });
            }
        }
    };
});
