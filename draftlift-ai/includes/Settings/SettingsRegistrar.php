<?php
/**
 * Settings API registration.
 *
 * @package DraftLiftAI
 */

declare(strict_types=1);

namespace DraftLiftAI\Settings;

use DraftLiftAI\Plugin;
use DraftLiftAI\Support\Helpers;

/**
 * Registers the single DraftLift AI settings option.
 */
final class SettingsRegistrar {
	private const PAGE           = 'draftlift-ai-settings';
	private const SECTION_GENERAL = 'draftlift-ai-general-section';
	private const SECTION_OPENAI  = 'draftlift-ai-openai-section';
	private const SECTION_GEMINI  = 'draftlift-ai-gemini-section';
	private const SECTION_OUTPUT  = 'draftlift-ai-output-section';

	/**
	 * Settings sanitizer.
	 *
	 * @var SettingsSanitizer
	 */
	private SettingsSanitizer $sanitizer;

	/**
	 * Creates the settings registrar.
	 *
	 * @param SettingsSanitizer $sanitizer Sanitizer instance.
	 */
	public function __construct(SettingsSanitizer $sanitizer) {
		$this->sanitizer = $sanitizer;
	}

	/**
	 * Registers Settings API hooks.
	 */
	public function register(): void {
		add_action('admin_init', [$this, 'register_settings']);
	}

	/**
	 * Registers settings, sections, and fields.
	 */
	public function register_settings(): void {
		register_setting(
			Plugin::OPTION_NAME,
			Plugin::OPTION_NAME,
			[
				'type'              => 'array',
				'sanitize_callback' => [$this->sanitizer, 'sanitize'],
				'default'           => DefaultSettings::get(),
				'show_in_rest'      => false,
			]
		);

		add_settings_section(
			self::SECTION_GENERAL,
			__('General', 'draftlift-ai'),
			[$this, 'render_general_section'],
			self::PAGE
		);

		add_settings_section(
			self::SECTION_OPENAI,
			__('OpenAI', 'draftlift-ai'),
			[$this, 'render_openai_section'],
			self::PAGE
		);

		add_settings_section(
			self::SECTION_GEMINI,
			__('Gemini', 'draftlift-ai'),
			[$this, 'render_gemini_section'],
			self::PAGE
		);

		add_settings_section(
			self::SECTION_OUTPUT,
			__('Output', 'draftlift-ai'),
			[$this, 'render_output_section'],
			self::PAGE
		);

		add_settings_field(
			'provider',
			__('Provider', 'draftlift-ai'),
			[$this, 'render_provider_field'],
			self::PAGE,
			self::SECTION_GENERAL
		);

		add_settings_field(
			'default_language',
			__('Default Language', 'draftlift-ai'),
			[$this, 'render_default_language_field'],
			self::PAGE,
			self::SECTION_GENERAL
		);

		add_settings_field(
			'default_tone',
			__('Default Tone', 'draftlift-ai'),
			[$this, 'render_default_tone_field'],
			self::PAGE,
			self::SECTION_GENERAL
		);

		add_settings_field(
			'default_length',
			__('Default Length', 'draftlift-ai'),
			[$this, 'render_default_length_field'],
			self::PAGE,
			self::SECTION_GENERAL
		);

		add_settings_field(
			'openai_api_key',
			__('OpenAI API Key', 'draftlift-ai'),
			[$this, 'render_openai_key_field'],
			self::PAGE,
			self::SECTION_OPENAI
		);

		add_settings_field(
			'openai_model',
			__('OpenAI Model', 'draftlift-ai'),
			[$this, 'render_openai_model_field'],
			self::PAGE,
			self::SECTION_OPENAI
		);

		add_settings_field(
			'gemini_api_key',
			__('Gemini API Key', 'draftlift-ai'),
			[$this, 'render_gemini_key_field'],
			self::PAGE,
			self::SECTION_GEMINI
		);

		add_settings_field(
			'gemini_model',
			__('Gemini Model', 'draftlift-ai'),
			[$this, 'render_gemini_model_field'],
			self::PAGE,
			self::SECTION_GEMINI
		);

		add_settings_field(
			'default_post_type',
			__('Default Post Type', 'draftlift-ai'),
			[$this, 'render_default_post_type_field'],
			self::PAGE,
			self::SECTION_OUTPUT
		);

		add_settings_field(
			'default_post_status',
			__('Default Post Status', 'draftlift-ai'),
			[$this, 'render_default_post_status_field'],
			self::PAGE,
			self::SECTION_OUTPUT
		);

		add_settings_field(
			'html_wrapper_class',
			__('Optional Wrapper Class', 'draftlift-ai'),
			[$this, 'render_html_wrapper_class_field'],
			self::PAGE,
			self::SECTION_OUTPUT
		);

		add_settings_field(
			'html_style_preset',
			__('Style Preset', 'draftlift-ai'),
			[$this, 'render_html_style_preset_field'],
			self::PAGE,
			self::SECTION_OUTPUT
		);

		add_settings_field(
			'enable_faq',
			__('Enable FAQ', 'draftlift-ai'),
			[$this, 'render_enable_faq_field'],
			self::PAGE,
			self::SECTION_OUTPUT
		);
	}

	/**
	 * Renders the General section description.
	 */
	public function render_general_section(): void {
		echo '<p>' . esc_html__('Choose the default provider and writing preferences used when generating a draft.', 'draftlift-ai') . '</p>';
	}

	/**
	 * Renders the OpenAI section description.
	 */
	public function render_openai_section(): void {
		echo '<p>' . esc_html__('Configure OpenAI with your own API key. This key is stored in WordPress options.', 'draftlift-ai') . '</p>';
	}

	/**
	 * Renders the Gemini section description.
	 */
	public function render_gemini_section(): void {
		echo '<p>' . esc_html__('Configure Gemini with your own API key. This key is stored in WordPress options.', 'draftlift-ai') . '</p>';
	}

	/**
	 * Renders the Output section description.
	 */
	public function render_output_section(): void {
		echo '<p>' . esc_html__('Control the saved draft format for the free v1 workflow.', 'draftlift-ai') . '</p>';
	}

	/**
	 * Renders the provider select field.
	 */
	public function render_provider_field(): void {
		$this->render_select_field(
			'provider',
			'draftlift-ai-provider',
			[
				'openai' => __('OpenAI', 'draftlift-ai'),
				'gemini' => __('Gemini', 'draftlift-ai'),
			],
			__('Choose which provider is used by default when generating a draft.', 'draftlift-ai')
		);
	}

	/**
	 * Renders the default language field.
	 */
	public function render_default_language_field(): void {
		$this->render_select_field(
			'default_language',
			'draftlift-ai-default-language',
			[
				'en' => __('English', 'draftlift-ai'),
				'es' => __('Spanish', 'draftlift-ai'),
				'uk' => __('Ukrainian', 'draftlift-ai'),
				'de' => __('German', 'draftlift-ai'),
				'fr' => __('French', 'draftlift-ai'),
			],
			__('Default language requested for generated draft content.', 'draftlift-ai')
		);
	}

	/**
	 * Renders the default tone field.
	 */
	public function render_default_tone_field(): void {
		$this->render_select_field(
			'default_tone',
			'draftlift-ai-default-tone',
			[
				'neutral'  => __('Neutral', 'draftlift-ai'),
				'expert'   => __('Expert', 'draftlift-ai'),
				'friendly' => __('Friendly', 'draftlift-ai'),
			],
			__('Default writing tone requested for generated drafts.', 'draftlift-ai')
		);
	}

	/**
	 * Renders the default length field.
	 */
	public function render_default_length_field(): void {
		$this->render_select_field(
			'default_length',
			'draftlift-ai-default-length',
			[
				'short'  => __('Short', 'draftlift-ai'),
				'medium' => __('Medium', 'draftlift-ai'),
				'long'   => __('Long', 'draftlift-ai'),
			],
			__('Default target length requested for generated drafts.', 'draftlift-ai')
		);
	}

	/**
	 * Renders the OpenAI API key field.
	 */
	public function render_openai_key_field(): void {
		$this->render_password_field(
			'openai_api_key',
			'draftlift-ai-openai-api-key',
			__('Paste your OpenAI API key. This key is stored in WordPress options and is never shown in admin notices.', 'draftlift-ai')
		);
	}

	/**
	 * Renders the OpenAI model field.
	 */
	public function render_openai_model_field(): void {
		$this->render_text_field(
			'openai_model',
			'draftlift-ai-openai-model',
			__('OpenAI model used for draft generation. Keep the default unless you know your API key has access to another model.', 'draftlift-ai')
		);
	}

	/**
	 * Renders the Gemini API key field.
	 */
	public function render_gemini_key_field(): void {
		$this->render_password_field(
			'gemini_api_key',
			'draftlift-ai-gemini-api-key',
			__('Paste your Gemini API key. This key is stored in WordPress options and is never shown in admin notices.', 'draftlift-ai')
		);
	}

	/**
	 * Renders the Gemini model field.
	 */
	public function render_gemini_model_field(): void {
		$this->render_text_field(
			'gemini_model',
			'draftlift-ai-gemini-model',
			__('Gemini model used for draft generation. Keep the default unless you know your API key has access to another model.', 'draftlift-ai')
		);
	}

	/**
	 * Renders the default post type field.
	 */
	public function render_default_post_type_field(): void {
		$this->render_select_field(
			'default_post_type',
			'draftlift-ai-default-post-type',
			[
				'post' => __('Post', 'draftlift-ai'),
			],
			__('Free v1 creates standard WordPress posts only.', 'draftlift-ai')
		);
	}

	/**
	 * Renders the default post status field.
	 */
	public function render_default_post_status_field(): void {
		$this->render_select_field(
			'default_post_status',
			'draftlift-ai-default-post-status',
			[
				'draft' => __('Draft', 'draftlift-ai'),
			],
			__('DraftLift AI only creates drafts and never publishes content.', 'draftlift-ai')
		);
	}

	/**
	 * Renders the HTML wrapper class field.
	 */
	public function render_html_wrapper_class_field(): void {
		$this->render_text_field(
			'html_wrapper_class',
			'draftlift-ai-html-wrapper-class',
			__('This optional class is added to the generated outer wrapper for easier theme styling. The base dla-article class is always included.', 'draftlift-ai')
		);
	}

	/**
	 * Renders the HTML style preset field.
	 */
	public function render_html_style_preset_field(): void {
		$this->render_select_field(
			'html_style_preset',
			'draftlift-ai-html-style-preset',
			[
				'default' => __('Default', 'draftlift-ai'),
				'clean'   => __('Clean', 'draftlift-ai'),
				'blog'    => __('Blog', 'draftlift-ai'),
				'minimal' => __('Minimal', 'draftlift-ai'),
			],
			__('Formatter-applied preset class for easier theme styling. This does not generate frontend CSS.', 'draftlift-ai')
		);
	}

	/**
	 * Renders the FAQ toggle field.
	 */
	public function render_enable_faq_field(): void {
		$checked = 1 === (int) $this->setting('enable_faq');
		?>
		<input type="hidden" name="<?php echo esc_attr(Plugin::OPTION_NAME); ?>[enable_faq]" value="0" />
		<label for="draftlift-ai-enable-faq">
			<input
				type="checkbox"
				id="draftlift-ai-enable-faq"
				name="<?php echo esc_attr(Plugin::OPTION_NAME); ?>[enable_faq]"
				value="1"
				<?php checked($checked); ?>
			/>
			<?php esc_html_e('Request an FAQ section in generated draft structure.', 'draftlift-ai'); ?>
		</label>
		<p class="description"><?php esc_html_e('This only controls the structured prompt; it does not add any separate feature mode.', 'draftlift-ai'); ?></p>
		<?php
	}

	/**
	 * Renders a password input for a setting key.
	 *
	 * @param string $key         Setting key.
	 * @param string $id          Field ID.
	 * @param string $description Field description.
	 */
	private function render_password_field(string $key, string $id, string $description): void {
		$value = (string) $this->setting($key);
		?>
		<input
			type="password"
			id="<?php echo esc_attr($id); ?>"
			name="<?php echo esc_attr(Plugin::OPTION_NAME); ?>[<?php echo esc_attr($key); ?>]"
			value="<?php echo esc_attr($value); ?>"
			class="regular-text"
			autocomplete="off"
		/>
		<p class="description"><?php echo esc_html($description); ?></p>
		<?php
	}

	/**
	 * Renders a plain text input for a setting key.
	 *
	 * @param string $key         Setting key.
	 * @param string $id          Field ID.
	 * @param string $description Field description.
	 */
	private function render_text_field(string $key, string $id, string $description): void {
		$value = (string) $this->setting($key);
		?>
		<input
			type="text"
			id="<?php echo esc_attr($id); ?>"
			name="<?php echo esc_attr(Plugin::OPTION_NAME); ?>[<?php echo esc_attr($key); ?>]"
			value="<?php echo esc_attr($value); ?>"
			class="regular-text"
		/>
		<p class="description"><?php echo esc_html($description); ?></p>
		<?php
	}

	/**
	 * Renders a select field for a setting key.
	 *
	 * @param string                $key         Setting key.
	 * @param string                $id          Field ID.
	 * @param array<string, string> $choices     Allowed choices.
	 * @param string                $description Field description.
	 */
	private function render_select_field(string $key, string $id, array $choices, string $description): void {
		$value = (string) $this->setting($key);
		?>
		<select id="<?php echo esc_attr($id); ?>" name="<?php echo esc_attr(Plugin::OPTION_NAME); ?>[<?php echo esc_attr($key); ?>]">
			<?php foreach ($choices as $choice_value => $label) : ?>
				<option value="<?php echo esc_attr($choice_value); ?>" <?php selected($value, $choice_value); ?>>
					<?php echo esc_html($label); ?>
				</option>
			<?php endforeach; ?>
		</select>
		<p class="description"><?php echo esc_html($description); ?></p>
		<?php
	}

	/**
	 * Returns a setting value merged with defaults.
	 *
	 * @param string $key Setting key.
	 * @return string|int
	 */
	private function setting(string $key): string|int {
		$settings = Helpers::settings();
		$defaults = DefaultSettings::get();

		return $settings[$key] ?? $defaults[$key] ?? '';
	}
}
