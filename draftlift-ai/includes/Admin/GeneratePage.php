<?php
/**
 * Generate Draft admin page.
 *
 * @package DraftLiftAI
 */

declare(strict_types=1);

namespace DraftLiftAI\Admin;

use DraftLiftAI\Settings\DefaultSettings;
use DraftLiftAI\Support\Capabilities;
use DraftLiftAI\Support\Helpers;

/**
 * Renders the single draft generation screen.
 */
final class GeneratePage {
	/**
	 * Outputs the Generate Draft page markup.
	 */
	public function render(): void {
		if (! Capabilities::current_user_can_generate()) {
			wp_die(esc_html__('You do not have permission to access this page.', 'draftlift-ai'));
		}

		$settings = Helpers::settings();
		?>
		<div class="wrap dla-admin-page">
			<h1><?php esc_html_e('Generate Draft', 'draftlift-ai'); ?></h1>
			<p><?php esc_html_e('Create one draft article from a title or topic.', 'draftlift-ai'); ?></p>

			<form id="draftlift-ai-generate-form" class="dla-generate-form" method="post">
				<?php wp_nonce_field('draftlift_ai_generate_draft', 'draftlift_ai_generate_nonce'); ?>

				<table class="form-table" role="presentation">
					<tbody>
						<tr>
							<th scope="row">
								<label for="draftlift-ai-provider"><?php esc_html_e('Provider', 'draftlift-ai'); ?></label>
							</th>
							<td>
								<?php $this->render_select('provider', 'draftlift-ai-provider', $this->providers(), (string) $this->setting($settings, 'provider')); ?>
								<p class="description"><?php esc_html_e('Choose which configured provider should generate this draft.', 'draftlift-ai'); ?></p>
							</td>
						</tr>
						<tr>
							<th scope="row">
								<label for="draftlift-ai-topic-or-title"><?php esc_html_e('Topic or title', 'draftlift-ai'); ?></label>
							</th>
							<td>
								<input
									type="text"
									id="draftlift-ai-topic-or-title"
									name="topic_or_title"
									class="regular-text"
									required
								/>
								<p class="description"><?php esc_html_e('Enter the article title or topic for one draft.', 'draftlift-ai'); ?></p>
							</td>
						</tr>
						<tr>
							<th scope="row">
								<label for="draftlift-ai-language"><?php esc_html_e('Language', 'draftlift-ai'); ?></label>
							</th>
							<td>
								<?php $this->render_select('language', 'draftlift-ai-language', $this->languages(), (string) $this->setting($settings, 'default_language')); ?>
								<p class="description"><?php esc_html_e('Language to request for this draft.', 'draftlift-ai'); ?></p>
							</td>
						</tr>
						<tr>
							<th scope="row">
								<label for="draftlift-ai-tone"><?php esc_html_e('Tone', 'draftlift-ai'); ?></label>
							</th>
							<td>
								<?php $this->render_select('tone', 'draftlift-ai-tone', $this->tones(), (string) $this->setting($settings, 'default_tone')); ?>
								<p class="description"><?php esc_html_e('Writing tone to request for this draft.', 'draftlift-ai'); ?></p>
							</td>
						</tr>
						<tr>
							<th scope="row">
								<label for="draftlift-ai-length"><?php esc_html_e('Length', 'draftlift-ai'); ?></label>
							</th>
							<td>
								<?php $this->render_select('length', 'draftlift-ai-length', $this->lengths(), (string) $this->setting($settings, 'default_length')); ?>
								<p class="description"><?php esc_html_e('Target article length for this single draft.', 'draftlift-ai'); ?></p>
							</td>
						</tr>
						<tr>
							<th scope="row">
								<label for="draftlift-ai-category"><?php esc_html_e('Category', 'draftlift-ai'); ?></label>
							</th>
							<td>
								<?php
								wp_dropdown_categories(
									[
										'id'               => 'draftlift-ai-category',
										'name'             => 'category',
										'class'            => 'postform',
										'taxonomy'         => 'category',
										'hide_empty'       => false,
										'show_option_none' => __('No category', 'draftlift-ai'),
										'option_none_value' => '0',
										'selected'         => 0,
									]
								);
								?>
								<p class="description"><?php esc_html_e('Optional category for the draft post.', 'draftlift-ai'); ?></p>
							</td>
						</tr>
					</tbody>
				</table>

				<?php submit_button(__('Generate Draft', 'draftlift-ai'), 'primary', 'draftlift_ai_generate_submit', false, ['id' => 'draftlift-ai-generate-submit']); ?>

				<div class="dla-generation-status" aria-live="polite" hidden>
					<h2 class="dla-generation-status__title"><?php esc_html_e('Draft generation progress', 'draftlift-ai'); ?></h2>
					<ol class="dla-generation-status__steps"></ol>
					<div class="dla-generation-status__message"></div>
				</div>
			</form>
		</div>
		<?php
	}

	/**
	 * Renders a select input.
	 *
	 * @param string                $name     Field name.
	 * @param string                $id       Field ID.
	 * @param array<string, string> $choices  Allowed choices.
	 * @param string                $selected Selected value.
	 */
	private function render_select(string $name, string $id, array $choices, string $selected): void {
		?>
		<select id="<?php echo esc_attr($id); ?>" name="<?php echo esc_attr($name); ?>">
			<?php foreach ($choices as $value => $label) : ?>
				<option value="<?php echo esc_attr($value); ?>" <?php selected($selected, $value); ?>>
					<?php echo esc_html($label); ?>
				</option>
			<?php endforeach; ?>
		</select>
		<?php
	}

	/**
	 * Returns a saved setting with defaults.
	 *
	 * @param array<string, mixed> $settings Saved settings.
	 * @param string               $key      Setting key.
	 * @return string|int
	 */
	private function setting(array $settings, string $key): string|int {
		$defaults = DefaultSettings::get();

		return $settings[$key] ?? $defaults[$key] ?? '';
	}

	/**
	 * Returns provider choices.
	 *
	 * @return array<string, string>
	 */
	private function providers(): array {
		return [
			'openai' => __('OpenAI', 'draftlift-ai'),
			'gemini' => __('Gemini', 'draftlift-ai'),
		];
	}

	/**
	 * Returns language choices.
	 *
	 * @return array<string, string>
	 */
	private function languages(): array {
		return [
			'en' => __('English', 'draftlift-ai'),
			'es' => __('Spanish', 'draftlift-ai'),
			'uk' => __('Ukrainian', 'draftlift-ai'),
			'de' => __('German', 'draftlift-ai'),
			'fr' => __('French', 'draftlift-ai'),
		];
	}

	/**
	 * Returns tone choices.
	 *
	 * @return array<string, string>
	 */
	private function tones(): array {
		return [
			'neutral'  => __('Neutral', 'draftlift-ai'),
			'expert'   => __('Expert', 'draftlift-ai'),
			'friendly' => __('Friendly', 'draftlift-ai'),
		];
	}

	/**
	 * Returns length choices.
	 *
	 * @return array<string, string>
	 */
	private function lengths(): array {
		return [
			'short'  => __('Short', 'draftlift-ai'),
			'medium' => __('Medium', 'draftlift-ai'),
			'long'   => __('Long', 'draftlift-ai'),
		];
	}
}
