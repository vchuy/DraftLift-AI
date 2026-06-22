<?php
/**
 * Settings admin page.
 *
 * @package DraftLiftAI
 */

declare(strict_types=1);

namespace DraftLiftAI\Admin;

use DraftLiftAI\Plugin;
use DraftLiftAI\Support\Capabilities;

/**
 * Renders the Settings API form.
 */
final class SettingsPage {
	/**
	 * Outputs the Settings page markup.
	 */
	public function render(): void {
		if (! Capabilities::current_user_can_manage()) {
			wp_die(esc_html__('You do not have permission to access this page.', 'draftlift-ai'));
		}
		?>
		<div class="wrap dla-admin-page">
			<h1><?php esc_html_e('DraftLift AI Settings', 'draftlift-ai'); ?></h1>

			<?php settings_errors(Plugin::OPTION_NAME); ?>

			<form id="draftlift-ai-settings-form" action="<?php echo esc_url(admin_url('options.php')); ?>" method="post">
				<?php
				settings_fields(Plugin::OPTION_NAME);
				do_settings_sections(Plugin::SLUG . '-settings');
				submit_button();
				?>

				<div class="dla-provider-test">
					<button type="button" id="draftlift-ai-test-provider" class="button">
						<?php esc_html_e('Test provider connection', 'draftlift-ai'); ?>
					</button>
					<span class="spinner" aria-hidden="true"></span>
					<div id="draftlift-ai-provider-test-result" class="dla-provider-test__result" aria-live="polite"></div>
					<p class="description">
						<?php esc_html_e('Tests the selected provider, API key, and model without creating a draft.', 'draftlift-ai'); ?>
					</p>
				</div>
			</form>
		</div>
		<?php
	}
}
