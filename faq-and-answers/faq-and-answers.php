<?php
/**
 * Plugin Name: Awesome FAQ – answer questions before customers ask
 * Description: Create responsive, customizable FAQ sections with ready-made templates, using a Gutenberg block or a shortcode.
 * Version: 2.5.12
 * Requires at least: 6.5
 * Requires PHP: 7.4
 * Author: bPlugins
 * Author URI: https://bplugins.com
 * License: GPLv3 or later
 * License URI: https://www.gnu.org/licenses/gpl-3.0.html
 * Text Domain: faq-and-answers
 */  
   
if (!defined('ABSPATH')) {
    exit;
}
 
/** 
 * Whether the separate Awesome FAQ Pro plugin is active on this site.
 * Pro normally loads first (its folder name sorts before this one) and
 * then defines faa_fs(). The active plugin list is checked as well, so
 * the result does not depend on load order.
 *
 * @return bool
 */
function afaq_pro_is_active()
{
    if (function_exists('faa_fs')) {
        return true;
    }

    $active = (array) get_option('active_plugins', []);

    if (is_multisite()) {
        $active = array_merge($active, array_keys((array) get_site_option('active_sitewide_plugins', [])));
    }

    foreach ($active as $plugin) {
        if (is_string($plugin) && 0 === strpos($plugin, 'faq-and-answers-pro/')) {
            return true;
        }
    }

    return false;
}


function afaq_pro_afaq_shortcode_alias()
{
    global $shortcode_tags;

    if (!shortcode_exists('afaq') && isset($shortcode_tags['faq'])) {
        add_shortcode('afaq', $shortcode_tags['faq']);
    }
}

/*
 * When Awesome FAQ Pro is active this plugin stays out of the way: it loads
 * nothing and deactivates nothing, and only keeps the [afaq] shortcode of
 * 2.5.7 working (see above). The FAQs, blocks and settings are the same in
 * both, so nothing is lost while Pro runs them.
 */
if (afaq_pro_is_active()) {
    add_action('init', 'afaq_pro_afaq_shortcode_alias', 20);
}

if (!afaq_pro_is_active()) {
    /*
     * Read from the plugin header rather than repeated as a literal here.
     */
    $afaq_header = get_file_data(__FILE__, ['Version' => 'Version'], 'plugin');

    /*
     * The plugin version, so browsers fetch new files after an update.
     */
    define('AFAQ_VERSION', !empty($afaq_header['Version']) ? $afaq_header['Version'] : '2.5.12');

    unset($afaq_header);
    define('AFAQ_DIR_URL', plugin_dir_url(__FILE__));
    define('AFAQ_DIR_PATH', plugin_dir_path(__FILE__));

    // The entry file itself, for plugin_basename().
    define('AFAQ_FILE', __FILE__);

    /*
     * Compatibility with Awesome FAQ Pro.
     *
     * Pro's main file starts with
     *   if (function_exists('faa_fs')) { faa_fs()->set_basename(true, __FILE__); } else { ...load Pro... }
     * so while this plugin is loaded, faa_fs() must exist: it is what stops Pro
     * from loading a second copy of the same code in the request that activates
     * Pro. This is not an SDK and sends nothing anywhere.
     *
     * set_basename() does nothing. This plugin deactivates no plugin, itself
     * included: from the next page load afaq_pro_is_active() is true and this
     * plugin stays idle, and it takes over again if Pro is deactivated.
     *
     * Why faa_fs() does not use the plugin's afaq_ prefix: the name is not
     * ours to choose. Copies of Awesome FAQ Pro already installed on users'
     * sites look for exactly this function name. Renamed, those copies would
     * load a second copy of the same classes next to this plugin and stop the
     * site with a fatal error. It is guarded with function_exists(), so it
     * never collides with another definition.
     */
    class AFAQ_Pro_Handoff
    {
        /** @var AFAQ_Pro_Handoff|null */
        private static $instance = null;

        public static function instance()
        {
            if (null === self::$instance) {
                self::$instance = new self();
            }

            return self::$instance;
        }

        /**
         * Called by Awesome FAQ Pro when it loads while this plugin is
         * active. Intentionally does nothing; see the comment above.
         *
         * @param bool   $is_premium Unused; passed by Pro.
         * @param string $file       Unused; Pro's main plugin file.
         * @return void
         */
        public function set_basename($is_premium, $file) // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- Signature Pro calls.
        {
        }
    }

    if (!function_exists('faa_fs')) {
        function faa_fs() // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedFunctionFound -- Name Awesome FAQ Pro checks for, see above.
        {
            return AFAQ_Pro_Handoff::instance();
        }
    }

    require_once AFAQ_DIR_PATH . 'includes/class_faaPlugin.php';
    new AFAQ_Plugin();
}
