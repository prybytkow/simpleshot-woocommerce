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
 * REST API for the Simple Shot desktop app.
 *
 * Endpoint: /wp-json/simpleshot/v1/api?action=…
 */
class Simpleshot_Api {
	/**
	 * @return void
	 */
	public static function init(): void {
		add_action('rest_api_init', array(__CLASS__, 'register_routes'));
		add_filter('rest_json_encode_options', array(__CLASS__, 'json_encode_options'), 10, 2);
	}

	/**
	 * Prefer readable URLs in JSON (no escaped slashes) for this namespace.
	 *
	 * @param int             $options Encode options.
	 * @param WP_REST_Request $request Request.
	 *
	 * @return int
	 */
	public static function json_encode_options(int $options, $request): int {
		if ($request instanceof WP_REST_Request && str_starts_with($request->get_route(), '/simpleshot/')) {
			$options |= JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE;
		}

		return $options;
	}

	/**
	 * @return void
	 */
	public static function register_routes(): void {
		register_rest_route(
			'simpleshot/v1',
			'/api',
			array(
				'methods'             => array('GET', 'POST'),
				'callback'            => array(__CLASS__, 'dispatch'),
				'permission_callback' => '__return_true',
			)
		);
	}

	/**
	 * @param WP_REST_Request $request Request.
	 *
	 * @return WP_REST_Response|WP_Error
	 */
	public static function dispatch(WP_REST_Request $request) {
		$plugin = simpleshot();

		if (!$plugin->is_enabled()) {
			return self::error('Unauthorized', 401);
		}

		$auth = self::assert_authorized($plugin->get_api_key());
		if (is_wp_error($auth)) {
			return $auth;
		}

		$action = (string) $request->get_param('action');

		switch ($action) {
			case 'ping':
				return self::ok(array('ok' => true));
			case 'product':
				return self::handle_product($request);
			case 'search':
				return self::handle_search($request);
			case 'image':
				return self::handle_image($request);
			default:
				return self::error('Unknown action', 400);
		}
	}

	/**
	 * @param string $expected Expected API key.
	 *
	 * @return true|WP_Error
	 */
	private static function assert_authorized(string $expected) {
		$token = self::extract_bearer_token();

		if ($expected === '' || $token === '' || !hash_equals($expected, $token)) {
			return self::error('Unauthorized', 401);
		}

		return true;
	}

	/**
	 * @return string
	 */
	private static function extract_bearer_token(): string {
		$header = '';

		if (!empty($_SERVER['HTTP_AUTHORIZATION'])) {
			$header = (string) $_SERVER['HTTP_AUTHORIZATION'];
		} elseif (!empty($_SERVER['REDIRECT_HTTP_AUTHORIZATION'])) {
			$header = (string) $_SERVER['REDIRECT_HTTP_AUTHORIZATION'];
		} elseif (function_exists('apache_request_headers')) {
			$headers = apache_request_headers();
			if (is_array($headers)) {
				foreach ($headers as $name => $value) {
					if (strcasecmp((string) $name, 'Authorization') === 0) {
						$header = (string) $value;
						break;
					}
				}
			}
		}

		if (preg_match('/^\s*Bearer\s+(\S+)\s*$/i', $header, $matches)) {
			return $matches[1];
		}

		return '';
	}

	/**
	 * @param WP_REST_Request $request Request.
	 *
	 * @return WP_REST_Response|WP_Error
	 */
	private static function handle_product(WP_REST_Request $request) {
		$product_id = (int) $request->get_param('id');
		$product = self::get_product($product_id);

		if (!$product) {
			return self::error('Product not found', 404);
		}

		return self::ok(
			array(
				'id'   => (string) $product->get_id(),
				'name' => (string) $product->get_name(),
				'sku'  => (string) $product->get_sku(),
			)
		);
	}

	/**
	 * @param WP_REST_Request $request Request.
	 *
	 * @return WP_REST_Response|WP_Error
	 */
	private static function handle_search(WP_REST_Request $request) {
		$q = trim((string) $request->get_param('q'));
		if ($q === '') {
			return self::ok(array('products' => array()));
		}

		$by_raw = (string) $request->get_param('by');
		$fields = array_values(
			array_intersect(
				array_filter(array_map('trim', explode(',', $by_raw))),
				array('id', 'sku', 'name', 'ean')
			)
		);

		if ($fields === array()) {
			return self::ok(array('products' => array()));
		}

		$ids = array();

		foreach ($fields as $field) {
			switch ($field) {
				case 'id':
					if (ctype_digit($q)) {
						$ids[] = (int) $q;
					}
					break;
				case 'sku':
					$ids = array_merge($ids, self::search_by_sku($q));
					break;
				case 'name':
					$ids = array_merge($ids, self::search_by_name($q));
					break;
				case 'ean':
					$ids = array_merge($ids, self::search_by_ean($q));
					break;
			}
		}

		$ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
		sort($ids, SORT_NUMERIC);
		$ids = array_slice($ids, 0, 20);

		$products = array();
		foreach ($ids as $id) {
			$product = self::get_product($id);
			if (!$product) {
				continue;
			}
			$products[] = array(
				'id'   => (string) $product->get_id(),
				'name' => (string) $product->get_name(),
				'sku'  => (string) $product->get_sku(),
			);
		}

		return self::ok(array('products' => $products));
	}

	/**
	 * @param WP_REST_Request $request Request.
	 *
	 * @return WP_REST_Response|WP_Error
	 */
	private static function handle_image(WP_REST_Request $request) {
		if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) !== 'POST') {
			return self::error('Method not allowed', 405);
		}

		$product_id = (int) $request->get_param('product_id');
		$role = (string) $request->get_param('role');

		if ($role !== 'cover' && $role !== 'gallery') {
			return self::error('Invalid role: expected cover or gallery', 400);
		}

		$product = self::get_product($product_id);
		if (!$product) {
			return self::error('Product not found', 404);
		}

		$files = $request->get_file_params();
		if (empty($files['image']) || !is_array($files['image'])) {
			return self::error('Missing image file', 400);
		}

		$file = $files['image'];
		if (empty($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
			return self::error('Missing image file', 400);
		}

		$extension = strtolower(pathinfo((string) ($file['name'] ?? ''), PATHINFO_EXTENSION));
		$allowed = array('jpg', 'jpeg', 'png', 'webp');
		if (!in_array($extension, $allowed, true)) {
			return self::error('Invalid image file', 400);
		}

		$image_info = @getimagesize($file['tmp_name']);
		if ($image_info === false) {
			return self::error('Invalid image file', 400);
		}

		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';

		$upload = wp_handle_upload(
			$file,
			array(
				'test_form' => false,
				'mimes'     => array(
					'jpg|jpeg|jpe' => 'image/jpeg',
					'png'          => 'image/png',
					'webp'         => 'image/webp',
				),
			)
		);

		if (isset($upload['error'])) {
			return self::error((string) $upload['error'], 500);
		}

		$attachment = array(
			'post_mime_type' => $upload['type'],
			'post_title'     => sanitize_file_name(wp_basename($upload['file'])),
			'post_content'   => '',
			'post_status'    => 'inherit',
		);

		$attachment_id = wp_insert_attachment($attachment, $upload['file'], $product_id);
		if (is_wp_error($attachment_id) || !$attachment_id) {
			@unlink($upload['file']);
			return self::error('Could not create image record', 500);
		}

		$metadata = wp_generate_attachment_metadata($attachment_id, $upload['file']);
		wp_update_attachment_metadata($attachment_id, $metadata);

		$has_cover = (bool) $product->get_image_id();
		$make_cover = ($role === 'cover') || !$has_cover;
		$actual_role = $make_cover ? 'cover' : 'gallery';

		if ($make_cover) {
			$product->set_image_id($attachment_id);
		} else {
			$gallery = $product->get_gallery_image_ids();
			$gallery[] = $attachment_id;
			$product->set_gallery_image_ids(array_values(array_unique(array_map('intval', $gallery))));
		}

		$product->save();

		$archive_path = simpleshot()->archive_product_image($product_id, (int) $attachment_id, $upload['file']);

		$payload = array(
			'ok'       => true,
			'role'     => $actual_role,
			'image_id' => (string) (int) $attachment_id,
			'url'      => (string) wp_get_attachment_url($attachment_id),
		);

		if ($archive_path) {
			$payload['archive_url'] = Simpleshot_Plugin::uploads_url($archive_path);
		}

		return self::ok($payload);
	}

	/**
	 * @param int $product_id Product ID.
	 *
	 * @return WC_Product|null
	 */
	private static function get_product(int $product_id): ?WC_Product {
		if ($product_id <= 0 || !function_exists('wc_get_product')) {
			return null;
		}

		$product = wc_get_product($product_id);
		if (!$product instanceof WC_Product) {
			return null;
		}

		return $product;
	}

	/**
	 * @param string $q Query.
	 *
	 * @return int[]
	 */
	private static function search_by_sku(string $q): array {
		global $wpdb;

		$like = '%' . $wpdb->esc_like($q) . '%';
		$results = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT post_id FROM {$wpdb->postmeta}
				WHERE meta_key = '_sku' AND meta_value LIKE %s
				LIMIT 50",
				$like
			)
		);

		return array_map('intval', $results ?: array());
	}

	/**
	 * @param string $q Query.
	 *
	 * @return int[]
	 */
	private static function search_by_name(string $q): array {
		$query = new WP_Query(
			array(
				'post_type'              => 'product',
				'post_status'            => array('publish', 'private', 'draft'),
				's'                      => $q,
				'posts_per_page'         => 20,
				'fields'                 => 'ids',
				'no_found_rows'          => true,
				'update_post_meta_cache' => false,
				'update_post_term_cache' => false,
			)
		);

		return array_map('intval', $query->posts ?: array());
	}

	/**
	 * Search common barcode / GTIN metas used by WooCommerce and plugins.
	 *
	 * @param string $q Query.
	 *
	 * @return int[]
	 */
	private static function search_by_ean(string $q): array {
		global $wpdb;

		$like = '%' . $wpdb->esc_like($q) . '%';
		$keys = array(
			'_global_unique_id',
			'_ean',
			'_gtin',
			'_upc',
			'_barcode',
			'hwp_product_gtin',
		);

		$placeholders = implode(',', array_fill(0, count($keys), '%s'));
		$sql = "SELECT DISTINCT post_id FROM {$wpdb->postmeta}
			WHERE meta_key IN ($placeholders) AND meta_value LIKE %s
			LIMIT 50";

		$params = array_merge($keys, array($like));
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$results = $wpdb->get_col($wpdb->prepare($sql, $params));

		return array_map('intval', $results ?: array());
	}

	/**
	 * @param array<string, mixed> $payload Payload.
	 * @param int                  $status  HTTP status.
	 *
	 * @return WP_REST_Response
	 */
	private static function ok(array $payload, int $status = 200): WP_REST_Response {
		$response = new WP_REST_Response($payload, $status);
		$response->header('Cache-Control', 'no-store, no-cache, must-revalidate, post-check=0, pre-check=0');
		$response->header('X-Robots-Tag', 'noindex, nofollow');
		return $response;
	}

	/**
	 * @param string $message Message.
	 * @param int    $status  HTTP status.
	 *
	 * @return WP_Error
	 */
	private static function error(string $message, int $status): WP_Error {
		return new WP_Error(
			'simpleshot_error',
			$message,
			array(
				'status' => $status,
				'error'  => $message,
			)
		);
	}
}

/**
 * Ensure REST error body uses {"error":"..."} like PrestaShop/OpenCart.
 *
 * @param mixed            $response Response.
 * @param WP_REST_Server   $server   Server.
 * @param WP_REST_Request  $request  Request.
 *
 * @return mixed
 */
function simpleshot_rest_error_format($response, $server, $request) {
	if (!($response instanceof WP_REST_Response)) {
		return $response;
	}

	$data = $response->get_data();
	if (!is_array($data) || empty($data['code']) || $data['code'] !== 'simpleshot_error') {
		return $response;
	}

	$message = '';
	if (!empty($data['data']['error'])) {
		$message = (string) $data['data']['error'];
	} elseif (!empty($data['message'])) {
		$message = (string) $data['message'];
	}

	$response->set_data(array('error' => $message));
	return $response;
}
add_filter('rest_post_dispatch', 'simpleshot_rest_error_format', 10, 3);
