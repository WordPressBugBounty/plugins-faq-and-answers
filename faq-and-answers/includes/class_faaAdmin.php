<?php
if (!defined('ABSPATH')) {
    exit;
}
class AFAQ_Admin {
    /**
     * Slug of the dashboard page (Demo & Help).
     */
    const DASHBOARD_SLUG = 'afaq_dashboard';

    /**
     * The slug the dashboard had up to 2.5.6. Requests for it are sent
     * on to the new slug, so bookmarks and old links keep working.
     */
    const LEGACY_DASHBOARD_SLUG = 'faq_Dashboard';

    public function __construct() {
        add_action('init', [$this, 'afaq_create_post_type']);
        add_action('admin_menu', [$this, 'redirect_legacy_dashboard'], 0);
        add_action('admin_menu', [$this, 'faa_sub_Menu']);

        if (defined('AFAQ_FILE')) {
            add_filter('plugin_action_links_' . plugin_basename(AFAQ_FILE), [$this, 'faa_plugin_action_links']);
        }
        add_filter('manage_faq_cpt_posts_columns', [$this, 'sc_setCustomColumn_edit']);
        add_action('manage_faq_cpt_posts_custom_column', [$this, 'sc_manageCustomColumn'], 10, 2);
    }

    public function afaq_create_post_type(){
        // "faq_cpt" predates the plugin's afaq_ prefix. It is the post type
        // every FAQ already saved is stored under, and [afaq id=…] /
        // [faq id=…] shortcodes on users' pages point at those posts, so
        // renaming it would orphan every existing FAQ. Kept as it is.
        register_post_type('faq_cpt', [
            'label' => __('Awesome FAQ', 'faq-and-answers'),
            'description' => __('FAQ sections for the Awesome FAQ block and shortcode.', 'faq-and-answers'),
            'labels' => [
                'name' => __('Awesome FAQ', 'faq-and-answers'),
                'singular_name' => __('FAQ', 'faq-and-answers'),
                'add_new' => __('Add New', 'faq-and-answers'),
                'add_new_item' => __('Add New FAQ', 'faq-and-answers'),
                'edit_item' => __('Edit FAQ', 'faq-and-answers'),
                'new_item' => __('New FAQ', 'faq-and-answers'),
                'view_item' => __('View FAQ', 'faq-and-answers'),
                'search_items' => __('Search FAQ', 'faq-and-answers'),
                'not_found' => __('No FAQs found.', 'faq-and-answers')
            ],
            'public' => true,
            "publicly_queryable" => false,
            // FAQ posts have no page of their own (publicly_queryable is
            // false), so a site search result for one led to a "not found"
            // page. They are shown through the block and the [faq id=…]
            // shortcode, which do not use search; the FAQ list in the admin
            // still searches them.
            'exclude_from_search' => true,
            // No page of its own, so nothing for a menu item to link to:
            // Appearance > Menus offered FAQs that led to a 404.
            'show_in_nav_menus' => false,
            'show_ui' => true,
            'show_in_menu' => true,
            'show_in_rest' => true,
            'menu_icon' => 'dashicons-feedback',
            'supports' => array('title', 'editor', 'revisions'),
            // A new FAQ starts with the FAQ block already in place. Not
            // locked, and no block is filtered out: any block can be added
            // around it, moved or removed, and the [faq id=…] shortcode
            // renders all of them.
            'template' => [['faa/faq-and-answers']],

        ]);
    }

    public function faa_sub_Menu() {
        add_submenu_page(
            'edit.php?post_type=faq_cpt',
            __('Demo & Help', 'faq-and-answers'),
            // Plain text, like the other menu items: no markup, no styles,
            // and nothing loaded on admin screens that are not this plugin's.
            __('Demo & Help', 'faq-and-answers'),
            'manage_options',
            self::DASHBOARD_SLUG,
            [$this, 'faq_Dashboard_page']
        );
    }

    /**
     * One "Dashboard" link on the Plugins screen.
     *
     * A single extra link in the normal link colour, so it reads like the
     * other row actions and not like an error notice. Pricing and the Pro
     * features are one click away inside the dashboard.
     *
     * Appended rather than unshifted, so Deactivate stays where WordPress
     * puts it.
     *
     * @param array $links Existing row action links.
     * @return array
     */
    public function faa_plugin_action_links($links) {
        if (!is_array($links)) {
            $links = [];
        }

        $links['afaq_dashboard'] = sprintf(
            '<a href="%1$s">%2$s</a>',
            esc_url(self::dashboard_url()),
            esc_html__('Dashboard', 'faq-and-answers')
        );

        return $links;
    }

    /**
     * The dashboard's URL, optionally with a page of it (#/settings…).
     *
     * @param string $route Dashboard route, e.g. "settings". Empty for the start page.
     * @return string
     */
    public static function dashboard_url($route = '') {
        $url = admin_url('edit.php?post_type=faq_cpt&page=' . self::DASHBOARD_SLUG);

        return '' === $route ? $url : $url . '#/' . $route;
    }

    /**
     * Send the old dashboard address on to the new one.
     *
     * Runs on admin_menu, before WordPress checks the requested page: by
     * then a page with the old slug no longer exists, and WordPress would
     * stop with "Sorry, you are not allowed to access this page". The part
     * after # (#/settings, #/pricing) never reaches the server; browsers
     * keep it across the redirect, so the same dashboard page opens.
     *
     * @return void
     */
    public function redirect_legacy_dashboard() {
        // Read-only: only decides where to send the browser, changes nothing.
        $page = isset($_GET['page']) ? sanitize_text_field(wp_unslash($_GET['page'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

        if (self::LEGACY_DASHBOARD_SLUG !== $page) {
            return;
        }

        wp_safe_redirect(self::dashboard_url());
        exit;
    }

    public function faq_Dashboard_page() {
        ?>
        <div id='afaqDashboard' data-info='<?php echo esc_attr(wp_json_encode([
            'version' => AFAQ_VERSION,
            'adminUrl' => admin_url(),
            'nonce' => wp_create_nonce('afaq_admin_nonce'),
            'action' => 'afaq_get_blocks',
            'logo' => AFAQ_DIR_URL . 'assets/images/promo-icon.svg',
            'thumbnail' => AFAQ_DIR_URL . 'assets/dashboard-thumbnail.svg',
            // Settings page: Google Fonts and data deletion on uninstall.
            'googleFonts' => AFAQ_Options::googleFonts(),
            'deleteDataOnUninstall' => AFAQ_Options::get('delete_data'),
            'settingsNonce' => wp_create_nonce(AFAQ_Options::NONCE),
        ])); ?>'></div>
        <?php
    }
    public function sc_setCustomColumn_edit($column) {
        unset($column['date']);
        $column['shortcode'] = __('ShortCode', 'faq-and-answers');
        $column['date'] = __('Date', 'faq-and-answers');
        return $column;
    }
    /**
     * The Shortcode column. Clicking the field copies it: the click is
     * bound in src/shortcode/shortcode.js, so there is no onclick here.
     */
    public function sc_manageCustomColumn($column_name, $post_id) {
        if ('shortcode' === $column_name) {
            echo '<div class="afaq-admin-shortcode" id="afaq-admin-shortcode-' . esc_attr($post_id) . '">
						<input value="[faq id=' . esc_attr($post_id) . ']" readonly>
						<span class="afaqTooltip">' . esc_html__('Copy To Clipboard', 'faq-and-answers') . '</span>
					  </div>';
        }
    }
}
new AFAQ_Admin();