<?php
if (!defined('ABSPATH')) {
    exit;
}
class AFAQ_Plugin
{
    public function __construct()
    {
        add_action('plugins_loaded', [$this, 'pluginsDependency']);
        add_action('admin_enqueue_scripts', [$this, 'adminEnqueueScripts']);
        $this->registerShortcodes();
    }

    /**
     * [faq id=…] is the shortcode the plugin shows and copies, the same as
     * Awesome FAQ Pro and every version before 2.5.7. It is registered when
     * the plugin loads, exactly as those versions did, so FAQs already placed
     * with it keep working and a site can switch between free and Pro
     * without editing a page. The name predates the afaq_ prefix and is kept
     * for those pages.
     *
     * [afaq id=…] is what 2.5.7 showed instead. It stays registered so the
     * pages where it was pasted keep working too. Both render the same FAQ.
     */
    public function registerShortcodes()
    {
        add_shortcode('faq', [$this, 'faq_shortcode']); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals -- Shortcode in use on existing sites, see above.
        add_shortcode('afaq', [$this, 'faq_shortcode']);
    }

    public function pluginsDependency()
    {
        // Settings (Google Fonts, uninstall).
        require_once AFAQ_DIR_PATH . 'includes/class-afaq-options.php';
        new AFAQ_Options();

        require_once AFAQ_DIR_PATH . 'faq-and-answers-block.php';
        require_once AFAQ_DIR_PATH . 'includes/class_faaAdmin.php';
        require_once AFAQ_DIR_PATH . 'includes/class_faaAjax.php';
        new AFAQ_Ajax();

        // The editor's Template Library: ready-made sections that ship with
        // the plugin. Admin only — every endpoint it registers is wp_ajax_.
        if (is_admin()) {
            require_once AFAQ_DIR_PATH . 'includes/Templates/Templates.php';
            new \AFAQ\Templates\Templates();

            // "Duplicate" on the Awesome FAQ list.
            require_once AFAQ_DIR_PATH . 'includes/class-afaq-duplicate.php';
            new AFAQ_Duplicate();
        }
    }

    public function adminEnqueueScripts($screen)
    {
        global $typenow;

        // The Shortcode column is on the Awesome FAQ list only.
        if ('edit.php' === $screen && 'faq_cpt' === $typenow) {
            $shortcodeAsset = self::asset('shortcode');
            wp_enqueue_script('afaq-shortcode', AFAQ_DIR_URL . 'build/shortcode.js', $shortcodeAsset['dependencies'], AFAQ_VERSION, true);
            wp_set_script_translations('afaq-shortcode', 'faq-and-answers', AFAQ_DIR_PATH . 'languages');
            wp_enqueue_style('afaq-shortcode-style', AFAQ_DIR_URL . 'build/shortcode.css', [], AFAQ_VERSION);
        }
        if ('faq_cpt_page_' . AFAQ_Admin::DASHBOARD_SLUG === $screen) {
            $asset = self::asset('admin-dashboard');
            // Added by hand: the dashboard uses wp.ajax, and the Our Plugins page
            // reads the "core" data store, which WordPress 6.5 loads only when asked.
            wp_enqueue_script('afaq-admin-dashboard', AFAQ_DIR_URL . 'build/admin-dashboard.js', array_merge($asset['dependencies'], ['wp-util', 'wp-core-data']), AFAQ_VERSION, true);
            wp_enqueue_style('afaq-admin-dashboard-style', AFAQ_DIR_URL . 'build/admin-dashboard.css', false, AFAQ_VERSION);
            wp_set_script_translations('afaq-admin-dashboard', 'faq-and-answers', AFAQ_DIR_PATH . 'languages');
        }

    }

    /**
     * The dependency list and version webpack wrote for a script in /build
     * (build/<name>.asset.php).
     *
     * Always an array with both keys. A missing, empty or half-written file
     * (for example while a build is running) gives an empty dependency list
     * instead of a PHP warning or a fatal array_merge(null) that takes the
     * whole admin page down.
     *
     * @param string $name Script name in /build, e.g. "admin-dashboard".
     * @return array{dependencies: string[], version: string|false}
     */
    public static function asset($name)
    {
        $path  = AFAQ_DIR_PATH . 'build/' . $name . '.asset.php';
        $asset = null;

        if (file_exists($path)) {
            try {
                $asset = include $path;
            } catch (\Throwable $e) {
                // A half-written file does not parse; treated as missing.
                $asset = null;
            }
        }

        if (!is_array($asset)) {
            $asset = [];
        }

        return [
            'dependencies' => isset($asset['dependencies']) && is_array($asset['dependencies']) ? $asset['dependencies'] : [],
            'version'      => isset($asset['version']) ? $asset['version'] : AFAQ_VERSION,
        ];
    }

    /**
     * A registered block type, by name.
     *
     * There is no get_block_type() in WordPress — that name belongs to
     * wp.blocks.getBlockType() in the editor's JavaScript. Called from PHP
     * it is a fatal, and because this shortcode runs inside the_content it
     * took the REST save response and the front end down with it. The
     * registry is what PHP has.
     *
     * @param string $name Block name, e.g. faa/faq-and-answers.
     * @return WP_Block_Type|null
     */
    private function blockType($name)
    {
        if (!class_exists('WP_Block_Type_Registry')) {
            return null;
        }

        return WP_Block_Type_Registry::get_instance()->get_registered($name);
    }

    public function faq_shortcode($atts)
    {

        if (isset($atts['id'])) {
            $faq_id = absint($atts['id']);
            $post = $faq_id ? get_post($faq_id) : null;

            // An id that is not an FAQ is a typo, not something to render.
            // get_post() happily returns the page, the attachment or the
            // wp_global_styles row sitting on that id — on a fresh install
            // [faq id=6] is usually the last of those — and rendering it
            // produced an empty FAQ instead of saying the id was wrong.
            if ($post && 'faq_cpt' !== $post->post_type) {
                $post = null;
            }

            /*
             * Published FAQs only.
             *
             * The type check above answers "is this the right kind of thing",
             * which is not the same question as "may this viewer see it".
             * get_post() is a plain lookup by id — it applies no status filter
             * and no capability check, so it hands back drafts, pending,
             * private, scheduled and trashed rows just as readily as published
             * ones, and the content went straight into parse_blocks() below.
             *
             * Ids are sequential integers, so the hole needed no guesswork: a
             * Contributor could put [faq id=47] in their own draft and read an
             * unpublished FAQ off the preview, and an Author could publish that
             * same post and put its contents in front of the whole internet.
             * Draft FAQs are where unannounced pricing and unapproved wording
             * live, which is exactly what should not leak.
             *
             * Status alone decides it, with no capability check to soften it:
             * that also means an author cannot preview a draft FAQ through the
             * shortcode — it has to be published first.
             *
             * Left as $post = null rather than its own error, so the branch at
             * the bottom handles it and an unauthorised id reads exactly like a
             * typo. Same message either way, shown only to someone who can edit
             * posts, so it cannot be used to count which ids hold an FAQ.
             */
            if ($post && 'publish' !== $post->post_status) {
                $post = null;
            }

            /*
             * A password-protected FAQ stays hidden until the visitor has
             * entered its password, the same as WordPress does for the post
             * itself. FAQs without a password are not affected.
             */
            if ($post && post_password_required($post)) {
                $post = null;
            }

            if ($post) {
                // The ba_* meta keys predate the plugin's afaq_ prefix. FAQs
                // made with the old FAQ editor store their questions and
                // design under these keys, so they are read as they are.
                $post_meta = get_post_meta($faq_id, "ba_re_", true);
                $font_color = get_post_meta($faq_id, 'ba_quest_font_color', true);
                $font_size = get_post_meta($faq_id, 'ba_quest_font_size', true);
                $ans_font_size = get_post_meta($faq_id, 'ba_ans_font_size', true);
                $ans_font_color = get_post_meta($faq_id, 'ba_ans_font_color', true);

                $blocks = array_filter(
                    parse_blocks($post->post_content),
                    function ($block) {
                        return !empty($block['blockName']);
                    }
                );

                if ($blocks) {
                    $output = '';
                    foreach ($blocks as $block) {
                        /*
                         * Tell the block which FAQ it is. Asked of the block
                         * type: a block that declares faqTitle and faqId gets
                         * them, any other block (core blocks placed around the
                         * FAQ) is rendered as it is.
                         */
                        $block_type = $this->blockType($block['blockName']);
                        $declared = $block_type && isset($block_type->attributes) ? $block_type->attributes : [];

                        if (isset($declared['faqTitle'], $declared['faqId'])) {
                            if (!isset($block['attrs'])) {
                                $block['attrs'] = [];
                            }
                            $block['attrs']['faqTitle'] = $post->post_title;
                            $block['attrs']['faqId'] = $post->ID;
                        }

                        $output .= render_block($block);
                    }
                    return $output;
                } else {
                    $block_type = $this->blockType('faa/faq-and-answers');
                    $default_attrs = [];
                    if ($block_type && isset($block_type->attributes)) {
                        foreach ($block_type->attributes as $key => $attr) {
                            if (isset($attr['default'])) {
                                $default_attrs[$key] = $attr['default'];
                            }
                        }
                    }

                    $attrs = $default_attrs;
                    $attrs['faqTitle'] = $post->post_title;
                    $attrs['faqId'] = $post->ID;

                    if (isset($attrs['Styles']['content']['question'])) {
                        $attrs['Styles']['content']['question']['colors']['color'] = $font_color;
                        $attrs['Styles']['content']['question']['typo']['fontSize'] = [
                            "desktop" => $font_size,
                            "tablet" => $font_size,
                            "mobile" => $font_size
                        ];
                    }
                    if (isset($attrs['Styles']['content']['answer'])) {
                        $attrs['Styles']['content']['answer']['colors']['color'] = $ans_font_color;
                        $attrs['Styles']['content']['answer']['typo']['fontSize']['desktop'] = $ans_font_size;
                    }
                    /*
                     * FAQs saved by the old meta-box editor.
                     *
                     * The front end prints the answer as HTML and the question
                     * as text. Block attributes pass core's kses filter when a
                     * post is saved, but this post meta never did, so both are
                     * filtered here, on output, with the same rules as post
                     * content.
                     */
                    if (!empty($post_meta) && is_array($post_meta)) {
                        $attrs['faqData'] = [];
                        foreach ($post_meta as $item) {
                            if (!is_array($item)) {
                                continue;
                            }

                            $question = isset($item['ba_re_text_field_id']) && is_scalar($item['ba_re_text_field_id']) ? (string) $item['ba_re_text_field_id'] : '';
                            $answer = isset($item['ba_re_textarea_field_id']) && is_scalar($item['ba_re_textarea_field_id']) ? (string) $item['ba_re_textarea_field_id'] : '';

                            $attrs['faqData'][] = [
                                "categories" => "",
                                "question" => wp_kses_post($question),
                                "answer" => wp_kses_post($answer)
                            ];
                        }
                    }

                    $render_block = [
                        "blockName" => "faa/faq-and-answers",
                        "attrs" => $attrs,
                        "innerBlocks" => [],
                        "innerHTML" => '',
                        "innerContent" => []
                    ];

                    return render_block($render_block);
                }
            } else {
                // Show the notice to editors only, never to site visitors.
                if (current_user_can('edit_posts')) {
                    return '<p>' . sprintf(
                        /* translators: %s: FAQ post ID used in the shortcode. */
                        esc_html__('Error: Awesome FAQ with ID %s not found.', 'faq-and-answers'),
                        esc_html((string) $atts['id'])
                    ) . '</p>';
                }

                return '';
            }
        }
    }
}