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
 * Main plugin bootstrap.
 */
class Simpleshot_Plugin {
	public const OPTION_API_KEY = 'simpleshot_api_key';
	public const OPTION_SAVE_BY_PRODUCT_ID = 'simpleshot_save_by_product_id';
	public const OPTION_STATUS = 'simpleshot_status';

	/** @var self|null */
	private static $instance = null;

	/**
	 * @return self
	 */
	public static function instance(): self {
		if (null === self::$instance) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	private function __construct() {
		add_action('plugins_loaded', array($this, 'init'));
	}

	/**
	 * @return void
	 */
	public function init(): void {
		if (!$this->is_woocommerce_active()) {
			add_action('admin_notices', array($this, 'woocommerce_missing_notice'));
			return;
		}

		load_plugin_textdomain('simpleshot', false, dirname(plugin_basename(SIMPLESHOT_FILE)) . '/languages');

		Simpleshot_Admin::init();
		Simpleshot_Api::init();
	}

	/**
	 * @return void
	 */
	public static function activate(): void {
		if (!get_option(self::OPTION_API_KEY)) {
			update_option(self::OPTION_API_KEY, self::create_api_key(), false);
		}
		if (false === get_option(self::OPTION_STATUS, false)) {
			update_option(self::OPTION_STATUS, 1, false);
		}
		if (false === get_option(self::OPTION_SAVE_BY_PRODUCT_ID, false)) {
			update_option(self::OPTION_SAVE_BY_PRODUCT_ID, 0, false);
		}

		self::ensure_storage_root();
		flush_rewrite_rules();
	}

	/**
	 * @return void
	 */
	public static function deactivate(): void {
		flush_rewrite_rules();
	}

	/**
	 * @return bool
	 */
	public function is_woocommerce_active(): bool {
		return class_exists('WooCommerce');
	}

	/**
	 * @return void
	 */
	public function woocommerce_missing_notice(): void {
		if (!current_user_can('activate_plugins')) {
			return;
		}
		echo '<div class="notice notice-error"><p>';
		echo esc_html__('Simple Shot requires WooCommerce to be installed and active.', 'simpleshot');
		echo '</p></div>';
	}

	/**
	 * @return string
	 */
	public static function create_api_key(): string {
		return bin2hex(random_bytes(32));
	}

	/**
	 * @return string
	 */
	public function get_api_key(): string {
		return (string) get_option(self::OPTION_API_KEY, '');
	}

	/**
	 * @return bool
	 */
	public function is_enabled(): bool {
		return (bool) get_option(self::OPTION_STATUS, 1);
	}

	/**
	 * @return bool
	 */
	public function is_save_by_product_id_enabled(): bool {
		return (bool) get_option(self::OPTION_SAVE_BY_PRODUCT_ID, 0);
	}

	/**
	 * Absolute path: uploads/simpleshot/
	 *
	 * @return string
	 */
	public static function get_storage_root(): string {
		$upload = wp_upload_dir();
		return trailingslashit($upload['basedir']) . 'simpleshot/';
	}

	/**
	 * @param int $product_id
	 *
	 * @return string
	 */
	public static function get_product_storage_dir(int $product_id): string {
		return self::get_storage_root() . (int) $product_id . '/';
	}

	/**
	 * @return bool
	 */
	public static function ensure_storage_root(): bool {
		$root = self::get_storage_root();
		if (!is_dir($root) && !wp_mkdir_p($root)) {
			return false;
		}

		$index = $root . 'index.php';
		if (!file_exists($index)) {
			file_put_contents($index, "<?php\n// Silence is golden.\n");
		}

		return true;
	}

	/**
	 * Copy attachment file into uploads/simpleshot/{product_id}/.
	 *
	 * @param int    $product_id
	 * @param int    $attachment_id
	 * @param string $source_path
	 *
	 * @return string|null Relative path under uploads/ on success
	 */
	public function archive_product_image(int $product_id, int $attachment_id, string $source_path): ?string {
		if (!$this->is_save_by_product_id_enabled()) {
			return null;
		}

		if (!self::ensure_storage_root()) {
			return null;
		}

		$dir = self::get_product_storage_dir($product_id);
		if (!is_dir($dir) && !wp_mkdir_p($dir)) {
			return null;
		}

		$index = $dir . 'index.php';
		if (!file_exists($index)) {
			file_put_contents($index, "<?php\n// Silence is golden.\n");
		}

		$extension = strtolower(pathinfo($source_path, PATHINFO_EXTENSION));
		$extension = preg_replace('/[^a-z0-9]/i', '', (string) $extension) ?: 'jpg';
		$filename = (int) $attachment_id . '.' . $extension;
		$target = $dir . $filename;

		if (!is_file($source_path) || !@copy($source_path, $target)) {
			return null;
		}

		@chmod($target, 0664);

		return 'simpleshot/' . (int) $product_id . '/' . $filename;
	}

	/**
	 * Public URL for a path under uploads/.
	 *
	 * @param string $relative
	 *
	 * @return string
	 */
	public static function uploads_url(string $relative): string {
		$upload = wp_upload_dir();
		return trailingslashit($upload['baseurl']) . ltrim(str_replace('\\', '/', $relative), '/');
	}
}
