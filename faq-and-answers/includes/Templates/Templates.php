<?php
/**
 * Template library — the endpoints behind the editor's Template Library button.
 *
 * Every template ships with the plugin and is answered from PHP (see BuiltIn).
 * Nothing here contacts another server.
 *
 * @package Awesome_FAQ
 */

namespace AFAQ\Templates;

if (!defined('ABSPATH')) {
	exit;
}

require_once AFAQ_DIR_PATH . 'includes/Templates/BuiltIn.php';

class Templates {

	/** Nonce action shared by every endpoint here. */
	const NONCE = 'afaq_template';

	/** Per-user option (user meta, per site) holding a user's favourite templates. */
	const FAVORITES_USER_OPTION = 'afaq_template_favorites';

	/** The site-wide option favourites were kept in up to 2.5.6; read once per user. */
	const LEGACY_FAVORITES_OPTION = 'afaqFavoritesTemplates';

	/**
	 * Page sizes the Template Library asks for: 9 cards a page, and 100 when
	 * the Favorites tab loads. Any other size is answered with the first.
	 */
	const PER_PAGE_SIZES = [9, 100];

	/** Most favourites kept per template type (patterns, pages). */
	const MAX_FAVORITES = 500;

	/** Longest search term; the rest is cut. */
	const MAX_SEARCH_LENGTH = 100;

	public function __construct() {
		add_action('enqueue_block_editor_assets', [$this, 'enqueue']);
		add_action('wp_ajax_afaq_templates_main', [$this, 'templates_main']);
		add_action('wp_ajax_afaq_templates', [$this, 'templates']);
		add_action('wp_ajax_afaq_template_import', [$this, 'template_import']);
		add_action('wp_ajax_afaq_template_counts', [$this, 'template_counts']);
		add_action('wp_ajax_afaq_template_favorites', [$this, 'template_favorites']);
	}

	/**
	 * The Template Library button, in the editor.
	 *
	 * The bundle only exists once bpl-tools ships the shared TemplateLibrary
	 * component — webpack.config.js leaves the entry out until then — so this
	 * checks for the built file rather than assuming it. The endpoints above
	 * work either way, which is what lets the front of it be added later.
	 *
	 * @return void
	 */
	public function enqueue() {
		if (!current_user_can('edit_posts')) {
			return;
		}

		$asset_path = AFAQ_DIR_PATH . 'build/template-library.asset.php';

		if (!file_exists($asset_path)) {
			return;
		}

		// Always an array with dependencies and version, also while a build is
		// rewriting the file (see AFAQ_Plugin::asset()).
		$asset = \AFAQ_Plugin::asset('template-library');

		wp_enqueue_script(
			'afaq-template-library',
			AFAQ_DIR_URL . 'build/template-library.js',
			// wp-util is added by hand: the library talks to these endpoints
			// through wp.ajax, and @wordpress/scripts only detects @wordpress/*
			// imports when it writes the dependency list. Without it the shared
			// component logs "Please use wp-util as a dependency" and stops.
			array_merge($asset['dependencies'], ['wp-util']),
			$asset['version'],
			true
		);

		if (file_exists(AFAQ_DIR_PATH . 'build/template-library.css')) {
			wp_enqueue_style(
				'afaq-template-library',
				AFAQ_DIR_URL . 'build/template-library.css',
				[],
				$asset['version']
			);
		}

		// One object on `window` rather than a top-level `const`: a property
		// assignment cannot collide with another script's declaration.
		wp_add_inline_script(
			'afaq-template-library',
			'window.afaqTemplateLibrary = ' . wp_json_encode(
				[
					'nonce' => wp_create_nonce(self::NONCE),
				]
			) . ';',
			'before'
		);

		wp_set_script_translations('afaq-template-library', 'faq-and-answers', AFAQ_DIR_PATH . 'languages');
	}

	/**
	 * Nonce and capability, checked the same way by every endpoint, before
	 * anything else is read or answered.
	 *
	 * Ends the request itself when either fails, so a caller that returns from
	 * this has already passed both.
	 *
	 * @return void
	 */
	private function guard() {
		$nonce = sanitize_text_field(wp_unslash($_POST['_wpnonce'] ?? ''));

		if (!wp_verify_nonce($nonce, self::NONCE)) {
			wp_send_json_error(__('Invalid request.', 'faq-and-answers'));
		}

		if (!current_user_can('edit_posts')) {
			wp_send_json_error(__('Insufficient Permissions', 'faq-and-answers'));
		}
	}

	/**
	 * @return string patterns|pages
	 */
	private function requested_type() {
		$type = sanitize_key(wp_unslash($_POST['type'] ?? 'patterns')); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- guard() runs first in every caller.

		return 'pages' === $type ? 'pages' : 'patterns';
	}

	/* --------------------------------------------------------- endpoints */

	/**
	 * The category list for the sidebar.
	 *
	 * @return void
	 */
	public function templates_main() {
		$this->guard();

		$type     = $this->requested_type();
		$taxonomy = 'patterns' === $type ? 'patterns-category' : 'pages-category';

		wp_send_json_success((object) [$taxonomy => 'patterns' === $type ? BuiltIn::categories() : []]);
	}

	/**
	 * One page of templates.
	 *
	 * @return void
	 */
	public function templates() {
		$this->guard();

		$type     = $this->requested_type();
		$category = sanitize_text_field(wp_unslash($_POST['category'] ?? 'all')); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- guard() runs first.
		$page     = max(1, absint(wp_unslash($_POST['pageNumber'] ?? 1))); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- guard() runs first.
		$per_page = absint(wp_unslash($_POST['perPage'] ?? self::PER_PAGE_SIZES[0])); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- guard() runs first.
		// A search longer than any template title is cut.
		$search   = mb_substr(sanitize_text_field(wp_unslash($_POST['search'] ?? '')), 0, self::MAX_SEARCH_LENGTH); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- guard() runs first.

		// Only the sizes the library asks for: 9 per page, 100 for Favorites.
		if (!in_array($per_page, self::PER_PAGE_SIZES, true)) {
			$per_page = self::PER_PAGE_SIZES[0];
		}

		$matches = BuiltIn::query($type, $category, $search);

		// `count` is how many there are altogether, not how many are in this
		// page — the library divides it by the page size to decide whether to
		// offer Load More.
		wp_send_json_success(
			(object) [
				'patterns' => array_slice($matches, ($page - 1) * $per_page, $per_page),
				'count'    => count($matches),
			]
		);
	}

	/**
	 * How many templates there are, overall and per category:
	 * { all, categories: { slug: { total } } }.
	 *
	 * @return void
	 */
	public function template_counts() {
		$this->guard();

		wp_send_json_success('patterns' === $this->requested_type() ? BuiltIn::counts() : ['all' => 0, 'categories' => []]);
	}

	/**
	 * One template's blocks, ready to insert.
	 *
	 * The request names the template by its ID and nothing else: the markup is
	 * read from the plugin's own templates, never from the request.
	 *
	 * @return void
	 */
	public function template_import() {
		$this->guard();

		try {
			$template = BuiltIn::find(absint(wp_unslash($_POST['id'] ?? 0))); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- guard() runs first.
			$content  = $template ? self::sanitize_template_content($template['original_content']) : '';
		} catch (\Throwable $th) {
			// The exception text can hold server paths; it stays on the server.
			$content = '';
		}

		if ('' === $content) {
			wp_send_json_error(__('The template could not be imported. Please try again.', 'faq-and-answers'));
		}

		wp_send_json_success($content);
	}

	/**
	 * Read, and optionally write, the current user's favourite templates.
	 *
	 * Favourites belong to the person who marked them: they are stored per
	 * user (a user option, so per site on multisite), not in one site-wide
	 * option that every author could overwrite.
	 *
	 * Up to 2.5.6 they were one site-wide option. A user who has no
	 * favourites of their own yet starts from that list, so nobody loses the
	 * favourites they had; the old option is left as it is and removed with
	 * the plugin's data on uninstall.
	 *
	 * @return void
	 */
	public function template_favorites() {
		$this->guard();

		$user_id = get_current_user_id();
		$empty   = ['patterns' => [], 'pages' => []];

		if (isset($_POST['favorites'])) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- guard() runs first.
			// The JSON string is sanitized before it is decoded (it holds only
			// template ids), and every decoded value is cast through absint() below.
			// phpcs:ignore WordPress.Security.NonceVerification.Missing -- guard() runs first.
			$raw = json_decode(sanitize_text_field(wp_unslash($_POST['favorites'])), true);
			$raw = is_array($raw) ? $raw : [];

			update_user_option(
				$user_id,
				self::FAVORITES_USER_OPTION,
				[
					'patterns' => self::ids($raw['patterns'] ?? []),
					'pages'    => self::ids($raw['pages'] ?? []),
				]
			);
		}

		$favorites = get_user_option(self::FAVORITES_USER_OPTION, $user_id);

		if (!is_array($favorites)) {
			$legacy    = get_option(self::LEGACY_FAVORITES_OPTION, $empty);
			$favorites = is_array($legacy) ? $legacy : $empty;
		}

		wp_send_json_success(
			[
				'patterns' => self::ids($favorites['patterns'] ?? []),
				'pages'    => self::ids($favorites['pages'] ?? []),
			]
		);
	}

	/**
	 * Sanitize a template's block markup before it goes to the editor.
	 *
	 * Each block is sanitized on its own: its HTML through wp_kses() with the
	 * post tags plus SVG icons, and every attribute string that holds markup
	 * (an icon, an answer with <strong> or <br>) the same way. Plain-text
	 * attributes have no tags to strip and are kept as they are, so a heading
	 * like "Care & Hanging" is not turned into "Care &amp; Hanging".
	 * serialize_blocks() then writes the block comments again, encoding the
	 * attributes the way core does.
	 *
	 * @param string $content Serialized block markup.
	 * @return string
	 */
	private static function sanitize_template_content($content) {
		if (!is_string($content) || '' === $content) {
			return '';
		}

		return serialize_blocks(self::sanitize_blocks(parse_blocks($content)));
	}

	/**
	 * @param array[] $blocks Parsed blocks.
	 * @return array[]
	 */
	private static function sanitize_blocks($blocks) {
		$allowed = self::allowed_template_html();

		foreach ($blocks as $i => $block) {
			$blocks[$i]['blockName']    = is_string($block['blockName']) && preg_match('#^[a-z][a-z0-9-]*(/[a-z][a-z0-9-]*)?$#', $block['blockName']) ? $block['blockName'] : null;
			$blocks[$i]['attrs']        = self::sanitize_attribute(is_array($block['attrs']) ? $block['attrs'] : [], $allowed);
			$blocks[$i]['innerHTML']    = self::kses_template_html((string) $block['innerHTML'], $allowed);
			$blocks[$i]['innerBlocks']  = self::sanitize_blocks(is_array($block['innerBlocks']) ? $block['innerBlocks'] : []);
			$blocks[$i]['innerContent'] = array_map(
				function ($chunk) use ($allowed) {
					return is_string($chunk) ? self::kses_template_html($chunk, $allowed) : null;
				},
				is_array($block['innerContent']) ? $block['innerContent'] : []
			);
		}

		return $blocks;
	}

	/**
	 * @param mixed $value      A block attribute value.
	 * @param array $allowed    Allowed HTML.
	 * @return mixed
	 */
	private static function sanitize_attribute($value, $allowed) {
		if (is_array($value)) {
			$clean = [];

			foreach ($value as $key => $item) {
				$clean[is_int($key) ? $key : sanitize_text_field($key)] = self::sanitize_attribute($item, $allowed);
			}

			return $clean;
		}

		if (is_string($value)) {
			return false === strpos($value, '<') ? $value : self::kses_template_html($value, $allowed);
		}

		return is_bool($value) || is_int($value) || is_float($value) || null === $value ? $value : '';
	}

	/**
	 * wp_kses(), then the SVG attribute names it lower-cases put back.
	 *
	 * The block reads its icons as XML (safeSVG()), where attribute names
	 * are case-sensitive: "viewbox" is not "viewBox", and an icon without its
	 * viewBox is drawn at the wrong size.
	 *
	 * @param string $html    Markup.
	 * @param array  $allowed Allowed HTML.
	 * @return string
	 */
	private static function kses_template_html($html, $allowed) {
		$clean = wp_kses($html, $allowed);

		if (false === stripos($clean, '<svg')) {
			return $clean;
		}

		return preg_replace_callback(
			'#<svg\b[^>]*>#i',
			function ($tag) {
				return str_replace([' viewbox=', ' preserveaspectratio='], [' viewBox=', ' preserveAspectRatio='], $tag[0]);
			},
			$clean
		);
	}

	/**
	 * Post HTML plus the SVG tags the FAQ icons use.
	 *
	 * @return array
	 */
	private static function allowed_template_html() {
		static $allowed = null;

		if (null !== $allowed) {
			return $allowed;
		}

		$svg_attrs = array_fill_keys(
			['class', 'aria-hidden', 'role', 'focusable', 'fill', 'fill-rule', 'clip-rule', 'fill-opacity', 'stroke', 'stroke-width', 'stroke-linecap', 'stroke-linejoin', 'stroke-miterlimit', 'stroke-dasharray', 'stroke-opacity', 'opacity', 'transform', 'style'],
			true
		);

		$allowed = array_merge(
			wp_kses_allowed_html('post'),
			[
				'svg'      => $svg_attrs + array_fill_keys(['xmlns', 'viewbox', 'width', 'height', 'preserveaspectratio'], true),
				'g'        => $svg_attrs,
				'title'    => [],
				'path'     => $svg_attrs + ['d' => true],
				'circle'   => $svg_attrs + array_fill_keys(['cx', 'cy', 'r'], true),
				'ellipse'  => $svg_attrs + array_fill_keys(['cx', 'cy', 'rx', 'ry'], true),
				'line'     => $svg_attrs + array_fill_keys(['x1', 'y1', 'x2', 'y2'], true),
				'polyline' => $svg_attrs + ['points' => true],
				'polygon'  => $svg_attrs + ['points' => true],
				'rect'     => $svg_attrs + array_fill_keys(['x', 'y', 'width', 'height', 'rx', 'ry'], true),
			]
		);

		return $allowed;
	}

	/**
	 * A clean list of template ids.
	 *
	 * @param mixed $ids
	 * @return int[]
	 */
	private static function ids($ids) {
		$ids = array_values(array_unique(array_filter(array_map('absint', (array) $ids))));

		// The list is saved from the request, so its size has a limit:
		// far more favourites than the library holds templates.
		return array_slice($ids, 0, self::MAX_FAVORITES);
	}
}
