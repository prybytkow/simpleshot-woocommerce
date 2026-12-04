<?php
/**
 * Copyright (c) 2026 Aliaksei Prybytkou
 *
 * @author    Aliaksei Prybytkou <prybytkow@gmail.com>
 *
 * @package Simpleshot
 */

if (!defined('ABSPATH')) {
	exit;
}

/**
 * Admin settings page.
 */
class Simpleshot_Admin {
	/**
	 * @return void
	 */
	public static function init(): void {
		add_action('admin_menu', array(__CLASS__, 'register_menu'));
		add_action('admin_init', array(__CLASS__, 'register_settings'));
		add_action('admin_post_simpleshot_regenerate_key', array(__CLASS__, 'handle_regenerate_key'));
	}

	/**
	 * @return void
	 */
	public static function register_menu(): void {
		add_submenu_page(
			'woocommerce',
			__('Simple Shot', 'simpleshot'),
			__('Simple Shot', 'simpleshot'),
			'manage_woocommerce',
			'simpleshot',
			array(__CLASS__, 'render_page')
		);
	}

	/**
	 * @return void
	 */
	public static function register_settings(): void {
		register_setting(
			'simpleshot_settings',
			Simpleshot_Plugin::OPTION_STATUS,
			array(
				'type'              => 'integer',
				'sanitize_callback' => static function ($value) {
					return (int) ((bool) $value);
				},
				'default'           => 1,
			)
		);

		register_setting(
			'simpleshot_settings',
			Simpleshot_Plugin::OPTION_SAVE_BY_PRODUCT_ID,
			array(
				'type'              => 'integer',
				'sanitize_callback' => static function ($value) {
					$enabled = (int) ((bool) $value);
					if ($enabled) {
						Simpleshot_Plugin::ensure_storage_root();
					}
					return $enabled;
				},
				'default'           => 0,
			)
		);
	}

	/**
	 * @return void
	 */
	public static function handle_regenerate_key(): void {
		if (!current_user_can('manage_woocommerce')) {
			wp_die(esc_html__('You do not have permission to do this.', 'simpleshot'));
		}

		check_admin_referer('simpleshot_regenerate_key');

		update_option(Simpleshot_Plugin::OPTION_API_KEY, Simpleshot_Plugin::create_api_key(), false);

		wp_safe_redirect(
			add_query_arg(
				array(
					'page'             => 'simpleshot',
					'simpleshot_key'   => '1',
				),
				admin_url('admin.php')
			)
		);
		exit;
	}

	/**
	 * @return void
	 */
	public static function render_page(): void {
		if (!current_user_can('manage_woocommerce')) {
			return;
		}

		$plugin = simpleshot();
		$api_key = $plugin->get_api_key();
		$site_url = untrailingslashit(home_url());
		$api_endpoint = $site_url . '/wp-json/simpleshot/v1/api';
		$storage_hint = 'wp-content/uploads/simpleshot/{product_id}/';

		if (isset($_GET['simpleshot_key'])) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__('A new API key has been generated.', 'simpleshot') . '</p></div>';
		}

		if (isset($_GET['settings-updated'])) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__('Settings updated.', 'simpleshot') . '</p></div>';
		}
		?>
		<div class="wrap">
			<h1><?php echo esc_html__('Simple Shot', 'simpleshot'); ?></h1>
			<p><?php echo esc_html__('Photos are always attached to the product via WooCommerce images. Optionally also keep a copy organized by product id.', 'simpleshot'); ?></p>

			<form method="post" action="options.php">
				<?php settings_fields('simpleshot_settings'); ?>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php echo esc_html__('Status', 'simpleshot'); ?></th>
						<td>
							<input type="hidden" name="<?php echo esc_attr(Simpleshot_Plugin::OPTION_STATUS); ?>" value="0" />
							<label>
								<input type="checkbox" name="<?php echo esc_attr(Simpleshot_Plugin::OPTION_STATUS); ?>" value="1" <?php checked($plugin->is_enabled()); ?> />
								<?php echo esc_html__('Enable API', 'simpleshot'); ?>
							</label>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php echo esc_html__('Also save photos by product id', 'simpleshot'); ?></th>
						<td>
							<input type="hidden" name="<?php echo esc_attr(Simpleshot_Plugin::OPTION_SAVE_BY_PRODUCT_ID); ?>" value="0" />
							<label>
								<input type="checkbox" name="<?php echo esc_attr(Simpleshot_Plugin::OPTION_SAVE_BY_PRODUCT_ID); ?>" value="1" <?php checked($plugin->is_save_by_product_id_enabled()); ?> />
								<?php echo esc_html__('When enabled, each upload is also copied to', 'simpleshot'); ?>
								<code><?php echo esc_html($storage_hint); ?></code>
							</label>
						</td>
					</tr>
				</table>
				<?php submit_button(__('Save', 'simpleshot')); ?>
			</form>

			<hr />

			<h2><?php echo esc_html__('API access', 'simpleshot'); ?></h2>
			<p>
				GitHub:
				<a href="https://github.com/prybytkow/simple-shot" target="_blank" rel="noopener noreferrer">Simple Shot app</a><br />
				GitHub:
				<a href="https://github.com/prybytkow/simpleshot-woocommerce" target="_blank" rel="noopener noreferrer">WooCommerce plugin source</a>
			</p>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><?php echo esc_html__('Site URL', 'simpleshot'); ?></th>
					<td>
						<input type="text" id="simpleshot-site-url" class="large-text code" readonly value="<?php echo esc_attr($site_url); ?>" />
						<p style="margin-top:8px;">
							<button type="button" class="button button-secondary simpleshot-copy" data-target="simpleshot-site-url"><?php echo esc_html__('Copy URL', 'simpleshot'); ?></button>
						</p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php echo esc_html__('API endpoint', 'simpleshot'); ?></th>
					<td>
						<input type="text" id="simpleshot-api-endpoint" class="large-text code" readonly value="<?php echo esc_attr($api_endpoint); ?>" />
						<p style="margin-top:8px;">
							<button type="button" class="button button-secondary simpleshot-copy" data-target="simpleshot-api-endpoint"><?php echo esc_html__('Copy URL', 'simpleshot'); ?></button>
						</p>
						<p class="description"><?php echo esc_html__('Paste this URL into the Simple Shot desktop app.', 'simpleshot'); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php echo esc_html__('API key', 'simpleshot'); ?></th>
					<td>
						<input type="text" id="simpleshot-api-key" class="large-text code" readonly value="<?php echo esc_attr($api_key); ?>" onclick="this.select();" />
						<p style="margin-top:8px;">
							<button type="button" class="button button-secondary simpleshot-copy" data-target="simpleshot-api-key"><?php echo esc_html__('Copy key', 'simpleshot'); ?></button>
						</p>
						<p class="description"><?php echo esc_html__('Send as Authorization: Bearer <key>. This is a plugin key, not a WordPress application password.', 'simpleshot'); ?></p>
						<form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" style="margin-top:8px;">
							<input type="hidden" name="action" value="simpleshot_regenerate_key" />
							<?php wp_nonce_field('simpleshot_regenerate_key'); ?>
							<?php submit_button(__('Generate new key', 'simpleshot'), 'secondary', 'submit', false); ?>
						</form>
					</td>
				</tr>
			</table>
		</div>
		<script>
		document.addEventListener('DOMContentLoaded', function() {
			document.querySelectorAll('.simpleshot-copy').forEach(function(button) {
				button.addEventListener('click', function() {
					var input = document.getElementById(button.getAttribute('data-target'));
					if (!input) {
						return;
					}

					input.select();
					input.setSelectionRange(0, 99999);

					if (navigator.clipboard && navigator.clipboard.writeText) {
						navigator.clipboard.writeText(input.value);
					} else {
						document.execCommand('copy');
					}
				});
			});
		});
		</script>
		<?php
	}
}
