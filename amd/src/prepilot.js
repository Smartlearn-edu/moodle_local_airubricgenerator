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
 * Pre-pilot test and GDPR/FERPA Privacy Shield module for AI Rubric Generator.
 *
 * @module     local_rubricgenerator/prepilot
 * @copyright  2026 Mohammad Nabil <mohammad@smartlearn.education>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
define(['jquery', 'core/str'], function($, str) {

    /**
     * Client-side PII sanitizer function.
     *
     * @param {string} text Raw submission text.
     * @returns {Object} Cleaned text and redaction stats.
     */
    function anonymizeText(text) {
        if (!text || typeof text !== 'string') {
            return { text: text, count: 0 };
        }

        let redactedCount = 0;

        // 1. Email addresses.
        const emailRegex = /[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}/g;
        text = text.replace(emailRegex, function() {
            redactedCount++;
            return '[STUDENT_EMAIL_REDACTED]';
        });

        // 2. Student ID / Matriculation / Registration numbers.
        const idRegex = /\b((?:Student\s*(?:ID|Number|No|#)|Matriculation(?:\s*(?:No|Number|#))?|Registration(?:\s*(?:No|Number|#))?|Roll\s*No\.?|ID)\s*[:=#-]\s*)([A-Z0-9\-_]{4,16})\b/gi;
        text = text.replace(idRegex, function(match, label) {
            redactedCount++;
            return label + '[STUDENT_ID_REDACTED]';
        });

        // 3. Student / Author / Candidate Name headers.
        const nameRegex = /\b((?:Student(?:\s*Name)?|Author|Candidate(?:\s*Name)?|Submitted\s*by|Prepared\s*by|Name)\s*[:=#-]\s*)([A-Z][a-zA-Z'\-]+(?:\s+[A-Z][a-zA-Z'\-]+){1,3})\b/gu;
        text = text.replace(nameRegex, function(match, label) {
            redactedCount++;
            return label + '[STUDENT_NAME_REDACTED]';
        });

        // 4. Phone numbers.
        const phoneRegex = /\b(?:\+?\d{1,3}[-.\s]?)?\(?\d{3}\)?[-.\s]?\d{3}[-.\s]?\d{4}\b/g;
        text = text.replace(phoneRegex, function() {
            redactedCount++;
            return '[PHONE_REDACTED]';
        });

        // 5. Standalone 7-10 digit numbers in top 500 characters.
        const headerLimit = Math.min(500, text.length);
        const headerText = text.substring(0, headerLimit).replace(/\b([0-9]{7,10})\b/g, function() {
            redactedCount++;
            return '[ID_REDACTED]';
        });
        text = headerText + text.substring(headerLimit);

        return {
            text: text,
            count: redactedCount
        };
    }

    /**
     * Update the privacy shield badge.
     *
     * @param {HTMLElement} badgeEl The badge container.
     * @param {number} count Number of redacted items.
     */
    function updatePrivacyBadge(badgeEl, count) {
        if (!badgeEl) return;
        if (count > 0) {
            badgeEl.style.display = 'inline-block';
            badgeEl.className = 'badge bg-success';
            badgeEl.style.background = '#28a745';
            badgeEl.style.color = '#ffffff';
            badgeEl.style.padding = '5px 12px';
            badgeEl.style.borderRadius = '12px';
            badgeEl.style.fontSize = '0.85em';
            badgeEl.style.fontWeight = 'bold';
            badgeEl.innerHTML = '🔒 Privacy Shield: ' + count + ' identifiers redacted (GDPR/FERPA Safe)';
        } else {
            badgeEl.style.display = 'none';
        }
    }

    return {
        init: function(workerUrl) {
            const fileInputs = [
                document.getElementById("prepilot_file"),
                document.getElementById("prepilot_guide_file")
            ].filter(Boolean);

            const textAreas = [
                document.getElementById("prepilot_text"),
                document.getElementById("prepilot_guide_text")
            ].filter(Boolean);

            const anonymizeChecks = [
                document.getElementById("prepilot_anonymize"),
                document.getElementById("prepilot_guide_anonymize")
            ].filter(Boolean);

            const badges = [
                document.getElementById("prepilot_privacy_badge"),
                document.getElementById("prepilot_guide_privacy_badge")
            ].filter(Boolean);

            if (window.pdfjsLib && workerUrl) {
                window.pdfjsLib.GlobalWorkerOptions.workerSrc = workerUrl;
            }

            // Setup for each pair
            fileInputs.forEach(function(fileInput, index) {
                const textArea = textAreas[index] || textAreas[0];
                const anonymizeCheck = anonymizeChecks[index] || anonymizeChecks[0];
                const badge = badges[index] || badges[0];

                if (!fileInput || !textArea) return;

                fileInput.addEventListener("change", async function(e) {
                    if (!this.files || !this.files[0]) return;

                    const file = this.files[0];
                    const type = file.type;
                    const originalPlaceholder = textArea.placeholder;

                    try {
                        const extractingText = await str.get_string('extractingtext', 'local_rubricgenerator');
                        textArea.placeholder = "⏳ " + extractingText;
                    } catch (e) {
                        textArea.placeholder = "⏳ Extracting text from file... please wait...";
                    }
                    textArea.value = "";

                    try {
                        let fullText = "";

                        if (type === "application/pdf" && window.pdfjsLib) {
                            const arrayBuffer = await file.arrayBuffer();
                            const pdf = await window.pdfjsLib.getDocument(arrayBuffer).promise;

                            for (let i = 1; i <= pdf.numPages; i++) {
                                const page = await pdf.getPage(i);
                                const textContent = await page.getTextContent();
                                const pageText = textContent.items.map(item => item.str).join(" ");
                                fullText += pageText + "\n\n";
                            }
                        } else {
                            fullText = await file.text();
                        }

                        // Apply anonymization if toggle is on (default is ON)
                        if (anonymizeCheck && anonymizeCheck.checked) {
                            const result = anonymizeText(fullText);
                            textArea.value = result.text.trim();
                            updatePrivacyBadge(badge, result.count);
                        } else {
                            textArea.value = fullText.trim();
                            updatePrivacyBadge(badge, 0);
                        }

                    } catch (error) {
                        console.error("Error extracting text:", error);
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

                // Listen for manual paste / edit to scrub if checkbox is checked
                textArea.addEventListener("blur", function() {
                    if (anonymizeCheck && anonymizeCheck.checked && textArea.value.trim().length > 0) {
                        const result = anonymizeText(textArea.value);
                        if (result.count > 0) {
                            textArea.value = result.text;
                            updatePrivacyBadge(badge, result.count);
                        }
                    }
                });

                if (anonymizeCheck) {
                    anonymizeCheck.addEventListener("change", function() {
                        if (this.checked && textArea.value.trim().length > 0) {
                            const result = anonymizeText(textArea.value);
                            textArea.value = result.text;
                            updatePrivacyBadge(badge, result.count);
                        } else {
                            updatePrivacyBadge(badge, 0);
                        }
                    });
                }
            });
        }
    };
});
