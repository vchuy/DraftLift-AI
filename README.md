# DraftLift-AI

=== DraftLift AI ===

Contributors: draftlift-ai

Tags: ai, writing, drafts, openai, gemini

Requires at least: 6.6

Tested up to: 6.6

Requires PHP: 8.1

Stable tag: 0.1.0

License: GPLv2 or later

License URI: https://www.gnu.org/licenses/gpl-2.0.html

Author: https://www.vchuy-develop.com/

Instruction: https://www.vchuy-develop.com/draftlift-ai-free-v1-overview/

Generate one WordPress draft article at a time from a title or topic using your own OpenAI or Gemini API key.

== Description ==

DraftLift AI helps WordPress site owners create one draft article at a time from a title or topic. It is built for people who want AI-assisted first drafts while keeping the normal WordPress review and editing workflow.

The plugin supports OpenAI and Gemini in free v1. You choose a provider in the settings screen and use your own API key and model. DraftLift AI sends a structured request to the selected provider, validates the returned article data, formats it into controlled HTML, and saves it as a WordPress draft post.

DraftLift AI does not publish posts automatically. Generated content is saved as a draft so you can review, edit, fact-check, and publish it yourself when ready.

Generated draft content can include:

* A post title.
* A post excerpt.
* An intro.
* Structured article sections.
* Optional FAQ content.
* Predictable HTML with DraftLift AI CSS classes.

Free v1 does not include image generation, batch generation, topic research mode, Gutenberg blocks, auto-publishing, custom database tables, or automatic frontend CSS injection.

== Installation ==

1. Upload the `draftlift-ai` folder to `/wp-content/plugins/`, or install the plugin ZIP through Plugins > Add New > Upload Plugin.
2. Activate DraftLift AI from the Plugins screen.
3. Go to DraftLift AI > Settings.
4. Choose OpenAI or Gemini as the default provider.
5. Paste your provider API key and confirm the model name.
6. Use the Test provider connection button to check the provider settings.
7. Go to DraftLift AI > Generate Draft.
8. Enter a title or topic, choose the draft options, and click Generate Draft.
9. Open the created draft in the WordPress editor and review it before publishing.

== Frequently Asked Questions ==

= Which AI providers are supported? =

DraftLift AI free v1 supports OpenAI and Gemini.

= Do I need my own API key? =

Yes. DraftLift AI uses your own provider API key. API usage is handled by the selected provider according to your account, billing, and limits.

= Does the plugin publish posts automatically? =

No. DraftLift AI only creates draft posts. You review and publish drafts manually in WordPress.

= Does it generate images? =

No. Free v1 only generates draft article text and structured HTML content.

= Can I style the generated output? =

Yes. Generated content uses predictable `dla-` prefixed classes. The settings screen also includes an optional wrapper class and a formatter style preset class for easier theme styling. The plugin does not inject frontend CSS automatically.

= Why was my generated draft rejected? =

DraftLift AI validates provider responses before saving. A draft can be rejected if the generated article is too short, incomplete, repetitive, contains unsupported HTML, or does not match the expected structured format.

= Does it work with any WordPress theme? =

DraftLift AI saves standard WordPress post content and uses simple HTML elements such as `div`, `section`, headings, paragraphs, and lists. Most themes should display the content normally, but final styling depends on your active theme.

== Screenshots ==

1. Generate Draft screen.
2. Settings screen.
3. Provider validation result.
4. Generated draft in the WordPress editor.

== Changelog ==

= 0.1.0 =
* Initial free v1 release.
* Generate one draft article at a time.
* OpenAI and Gemini provider support.
* Structured article parsing and controlled HTML output.
* Draft-only post creation.
* Basic settings and provider validation.
