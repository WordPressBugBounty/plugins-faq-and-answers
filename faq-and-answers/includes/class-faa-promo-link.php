<?php
/**
 * Promotional Link in Installed Plugins List
 *
 * This file handles the promotional / discount link shown under the plugin name
 * in the WordPress "Installed Plugins" list (wp-admin/plugins.php).
 *
 * The sale facts (end date, discount, Pro check) come from Deal
 * (includes/admin/Deal.php), and the link opens the in-admin sale page.
 * - Change PROMO_COLOR (text color)
 * - Set ENABLED to false to turn off anytime
 *
 * @package Awesome_FAQ
 */

namespace AwesomeFAQ\Admin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( __NAMESPACE__ . '\FAA_PromoLink' ) ) {

	class FAA_PromoLink {

		/**
		 * ==============================================================
		 * CAMPAIGN CONFIGURATION (Easily edit here for future campaigns)
		 * ==============================================================
		 */

		/** Set to false to disable this promo link anytime */
		const ENABLED = true;

		/** Highlight color matching promotional style */
		const PROMO_COLOR = '#ff7a00';

		/** Basename of this free plugin */
		private string $plugin_basename = '';

		public function __construct() {
			// 1. Hook specifically into this plugin's action links
			$this->plugin_basename = defined( 'AFAQ_PLUGIN_BASENAME' )
				? AFAQ_PLUGIN_BASENAME
				: ( defined( 'AFAQ_FILE' ) ? plugin_basename( AFAQ_FILE ) : plugin_basename( dirname( __DIR__ ) . '/faq-and-answers.php' ) );

			$normalized_basename = function_exists( 'wp_normalize_path' )
				? wp_normalize_path( $this->plugin_basename )
				: str_replace( '\\', '/', $this->plugin_basename );

			add_filter( 'plugin_action_links_' . $this->plugin_basename, [ $this, 'add_promo_action_link' ], 99 );
			add_filter( 'network_admin_plugin_action_links_' . $this->plugin_basename, [ $this, 'add_promo_action_link' ], 99 );

			if ( $normalized_basename !== $this->plugin_basename ) {
				add_filter( 'plugin_action_links_' . $normalized_basename, [ $this, 'add_promo_action_link' ], 99 );
				add_filter( 'network_admin_plugin_action_links_' . $normalized_basename, [ $this, 'add_promo_action_link' ], 99 );
			}

			// 2. Generic fallback hook to guarantee it matches this free plugin
			add_filter( 'plugin_action_links', [ $this, 'filter_generic_action_links' ], 99, 4 );
			add_filter( 'network_admin_plugin_action_links', [ $this, 'filter_generic_action_links' ], 99, 4 );
		}

		/**
		 * Check if promotion is currently active
		 *
		 * @return bool
		 */
		public function is_promo_active(): bool {
			if ( ! self::ENABLED ) {
				return false;
			}

			// The sale's end date and the Pro check live in Deal.
			return class_exists( __NAMESPACE__ . '\Deal' ) && Deal::isActive();
		}

		/**
		 * Build promo link HTML
		 *
		 * @return string
		 */
		private function get_promo_html(): string {
			return sprintf(
				'<a href="%1$s" style="color: %2$s; font-weight: bold;">%3$s</a>',
				esc_url( Deal::url() ),
				esc_attr( self::PROMO_COLOR ),
				esc_html(
					sprintf(
						/* translators: %s: The discount, e.g. "45%" or "up to 60%". */
						__( 'Get Pro Now and Save %s in this BFCM!', 'faq-and-answers' ),
						Deal::offText()
					)
				)
			);
		}

		/**
		 * Add promotional link to the specific plugin action links row
		 *
		 * @param array $links Existing plugin row action links.
		 * @return array
		 */
		public function add_promo_action_link( $links ): array {
			if ( ! is_array( $links ) ) {
				$links = [];
			}

			if ( ! $this->is_promo_active() ) {
				return $links;
			}

			if ( ! isset( $links['faa_bfcm_promo'] ) ) {
				$links['faa_bfcm_promo'] = $this->get_promo_html();
			}

			return $links;
		}

		/**
		 * Fallback filter: Inspects plugin rows and appends promo link ONLY for this Free plugin
		 *
		 * @param array  $actions     Current action links.
		 * @param string $plugin_file Current plugin basename (e.g. faq-and-answers/faq-and-answers.php).
		 * @param array  $plugin_data Plugin metadata.
		 * @param string $context     Plugin context.
		 * @return array
		 */
		public function filter_generic_action_links( $actions, $plugin_file = '', $plugin_data = null, $context = null ): array {
			if ( ! is_array( $actions ) ) {
				$actions = [];
			}

			if ( ! $this->is_promo_active() ) {
				return $actions;
			}

			// If already added, don't duplicate
			if ( isset( $actions['faa_bfcm_promo'] ) ) {
				return $actions;
			}

			// 1. NEVER add to the Pro / Premium plugin row!
			$plugin_name = $plugin_data['Name'] ?? '';
			if (
				false !== strpos( $plugin_name, ' Pro' ) ||
				false !== strpos( (string) $plugin_file, '-pro/' )
			) {
				return $actions;
			}

			// 2. Only add to THIS free plugin row
			$file_normalized = function_exists( 'wp_normalize_path' )
				? wp_normalize_path( (string) $plugin_file )
				: str_replace( '\\', '/', (string) $plugin_file );

			$basename_normalized = function_exists( 'wp_normalize_path' )
				? wp_normalize_path( $this->plugin_basename )
				: str_replace( '\\', '/', $this->plugin_basename );

			if (
				$file_normalized === $basename_normalized ||
				'faq-and-answers/faq-and-answers.php' === $file_normalized ||
				( ! empty( $plugin_data['TextDomain'] ) && 'faq-and-answers' === $plugin_data['TextDomain'] )
			) {
				$actions['faa_bfcm_promo'] = $this->get_promo_html();
			}

			return $actions;
		}
	}

	new FAA_PromoLink();
}
