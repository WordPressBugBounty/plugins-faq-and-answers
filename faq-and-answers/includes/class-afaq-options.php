<?php
/**
 * The plugin's settings, kept in one options array: `afaq_options`.
 *
 * - `google_fonts`     Load fonts chosen in the block's Typography settings from
 *                      Google Fonts. Off by default: until an administrator turns
 *                      it on, no visitor's browser is sent to Google.
 * - `delete_data`      Delete the FAQs and these settings when the plugin is
 *                      deleted from the Plugins screen (see uninstall.php).
 *
 * @package Awesome_FAQ
 */

if (!defined('ABSPATH')) {
    exit;
}

class AFAQ_Options
{
    /** The options array. */
    const KEY = 'afaq_options';

    /** Nonce action for the settings saved from the dashboard. */
    const NONCE = 'afaq_settings';

    public function __construct()
    {
        add_action('wp_ajax_afaq_save_google_fonts', [$this, 'saveGoogleFonts']);
        add_action('wp_ajax_afaq_save_uninstall_option', [$this, 'saveUninstallOption']);
    }

    /**
     * All settings, with their defaults filled in.
     *
     * @return array
     */
    public static function all()
    {
        return array_merge(
            [
                'google_fonts' => false,
                'delete_data' => false,
            ],
            (array) get_option(self::KEY, [])
        );
    }

    /**
     * One setting, as a boolean.
     *
     * @param string $key Setting name.
     * @return bool
     */
    public static function get($key)
    {
        $options = self::all();

        return !empty($options[$key]);
    }

    /**
     * Save one setting.
     *
     * @param string $key   Setting name.
     * @param bool   $value New value.
     * @return void
     */
    public static function set($key, $value)
    {
        $options = (array) get_option(self::KEY, []);
        $options[$key] = (bool) $value;

        update_option(self::KEY, $options);
    }

    /**
     * Whether Google Fonts may be loaded. Off by default.
     *
     * @return bool
     */
    public static function googleFonts()
    {
        return self::get('google_fonts');
    }

    /**
     * The dashboard's Settings page, where Google Fonts are turned on.
     *
     * @return string
     */
    public static function settingsUrl()
    {
        return AFAQ_Admin::dashboard_url('settings');
    }

    /**
     * Nonce and capability for the dashboard's settings. Ends the request
     * when either fails.
     *
     * @return void
     */
    private function guard()
    {
        check_ajax_referer(self::NONCE, 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error(__('Permission denied.', 'faq-and-answers'));
        }
    }

    /**
     * The `enabled` value the dashboard posts: the string "true" or "false".
     *
     * @return bool
     */
    private function postedEnabled()
    {
        // phpcs:ignore WordPress.Security.NonceVerification.Missing -- guard() runs first.
        return isset($_POST['enabled']) && 'true' === sanitize_text_field(wp_unslash($_POST['enabled']));
    }

    /**
     * Turn Google Fonts on or off. Administrators only.
     *
     * @return void
     */
    public function saveGoogleFonts()
    {
        $this->guard();

        $enabled = $this->postedEnabled();
        self::set('google_fonts', $enabled);

        wp_send_json_success([
            'enabled' => $enabled,
            'message' => $enabled
                ? __('Google Fonts are on. Fonts chosen in the FAQ block now load from Google.', 'faq-and-answers')
                : __('Google Fonts are off. Nothing is loaded from Google.', 'faq-and-answers'),
        ]);
    }

    /**
     * Turn data deletion on uninstall on or off. Administrators only.
     *
     * @return void
     */
    public function saveUninstallOption()
    {
        $this->guard();

        $enabled = $this->postedEnabled();
        self::set('delete_data', $enabled);

        wp_send_json_success([
            'enabled' => $enabled,
            'message' => $enabled
                ? __('Data deletion enabled. Your FAQs and settings will be deleted when the plugin is deleted.', 'faq-and-answers')
                : __('Your FAQs and settings will be kept when the plugin is deleted.', 'faq-and-answers'),
        ]);
    }
}
