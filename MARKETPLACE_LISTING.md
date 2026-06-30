# Moodle Marketplace Listing: AI Rubric Generator

Here is everything you need to publish the **AI Rubric Generator** plugin to the Moodle Marketplace.

## Short Description
Leverage Moodle's native AI to instantly generate, refine, and pre-pilot comprehensive grading rubrics and assignment descriptions tailored directly to your course content.

## Full Description (HTML)
*Copy and paste the code block below directly into the Moodle Marketplace editor's source code view (`<>`).*

```html
<h3>Supercharge Your Grading with AI</h3>
<p>Creating comprehensive, fair, and pedagogically sound grading rubrics can take hours. The <strong>AI Rubric Generator</strong> seamlessly integrates with Moodle 4.5+ Core AI to instantly generate custom rubrics and assignment descriptions based on your course's unique context.</p>

<h3>Key Features</h3>
<ul>
    <li><strong>Context-Aware Rubrics:</strong> Automatically builds a grading rubric based on your assignment description and instructions.</li>
    <li><strong>Course-Aware Descriptions:</strong> Generates entire assignment prompts and descriptions based on your existing course sections and activities.</li>
    <li><strong>Pre-Pilot Testing:</strong> Unsure if your rubric is fair? Upload a sample student PDF and "test drive" the rubric to see exactly how the AI would grade it before publishing to students.</li>
    <li><strong>Customizable Pedagogical Frameworks:</strong> Align your rubrics with Bloom's Taxonomy, SOLO taxonomy, and control the tone (Academic, Encouraging, Professional).</li>
    <li><strong>Iterative Refinement:</strong> Chat with your draft rubric! Type natural language prompts like <em>"Make the scoring stricter"</em> or <em>"Add a criterion for grammar"</em> to refine the AI's output before saving.</li>
</ul>

<h3>How it Helps Educators</h3>
<p>This plugin eliminates the "blank page syndrome" when creating complex assignments. By leveraging Moodle's native AI subsystem, it ensures your data is handled securely via your institution's chosen AI provider, while saving you hours of administrative workload per course.</p>

<h3>Getting Started</h3>
<ol>
    <li>Install the plugin via the Moodle Plugin directory.</li>
    <li>Ensure you have configured an AI Provider in Moodle (<strong>Site Administration > General > AI</strong>).</li>
    <li>Navigate to any Assignment activity.</li>
    <li>Click <strong>Generate Rubric with AI</strong> or <strong>Generate Description with AI</strong> from the activity administration menu.</li>
</ol>

<h3>Frequently Asked Questions</h3>
<p><strong>Does this grade my students automatically?</strong><br>
No, this plugin is designed to <em>create</em> the grading criteria and assignment instructions. It does not automatically grade real student submissions.</p>

<p><strong>Which AI providers are supported?</strong><br>
This plugin uses Moodle 4.5's Core AI API. Any provider configured in Moodle (such as OpenAI, Azure, or Gemini) will work seamlessly.</p>

<p><strong>Does it cost money to use?</strong><br>
The plugin itself is free, but the AI generation consumes tokens from your institution's configured AI provider account.</p>
```

## Recommended Pricing Strategy
Given that this plugin targets educators and relies on an institution's own AI API key, keep it simple and accessible:

*   **Model:** Free or One-off Purchase.
*   **Recommendation:** Free. Since it is highly dependent on Moodle 4.5 Core AI and the institution's own paid API keys, offering the plugin for free will maximize adoption and generate community goodwill. If you wish to monetize, a low one-off purchase (e.g., $49) is recommended rather than a subscription, as it does not require ongoing SaaS maintenance on your end.

## Visual Assets
I have also generated an AI icon for your plugin (see the generated image artifact) following the Moodle Marketplace guidelines (square, no text, modern design). 

**Screenshots Required for Listing:**
Make sure to take screenshots of:
1. The Rubric Generator configuration screen.
2. The "Test Drive" / Pre-Pilot feature showing a sample PDF and AI grading output.
3. The Assignment Description generator showing the section-selection UI.
