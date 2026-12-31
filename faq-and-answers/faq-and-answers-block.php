<?php
if (!defined('ABSPATH')) {
    exit;
}
/**
 * Registers the Awesome FAQ block.
 */
class AFAQ_Block
{
    /**
     * Old Unsplash sample-image URLs, each mapped to the bundled drawing
     * that replaces it.
     *
     * Older versions of the block used these Unsplash photo URLs as sample
     * images. The plugin no longer ships or loads any Unsplash photo: the
     * bundled samples in assets/images/samples are drawings made for this
     * plugin (see Credits in readme.txt). A block saved with one of the old
     * URLs shows the matching drawing instead, so nothing is requested from
     * Unsplash and the block keeps an image in the same place.
     */
    const LEGACY_SAMPLE_IMAGES = [
        'photo-1507525428034-b723cf961d3e' => 'faq-sample-1.webp',
        'photo-1501785888041-af3ef285b470' => 'faq-sample-2.webp',
        'photo-1500534623283-312aade485b7' => 'faq-sample-3.webp',
        'photo-1506744038136-46273834b3fb' => 'faq-sample-4.webp',
    ];

    /**
     * The URL of the folder the sample drawings ship in.
     *
     * @return string
     */
    public static function samplesUrl()
    {
        return AFAQ_DIR_URL . 'assets/images/samples/';
    }

    public static function sampleImage($src)
    {
        if (!is_string($src) || '' === $src) {
            return $src;
        }

        if (preg_match('~^https://images\.unsplash\.com/(photo-[0-9a-f]+-[0-9a-f]+)$~', $src, $m) && isset(self::LEGACY_SAMPLE_IMAGES[$m[1]])) {
            return self::samplesUrl() . self::LEGACY_SAMPLE_IMAGES[$m[1]];
        }

        if (preg_match('/^faq-sample-\d+\.webp$/', $src)) {
            return self::samplesUrl() . $src;
        }

        return $src;
    }

    /**
     * Resolve the sample image of every FAQ item.
     *
     * @param array $attributes Block attributes.
     * @return array
     */
    public static function resolveSampleImages($attributes)
    {
        if (empty($attributes['faqData']) || !is_array($attributes['faqData'])) {
            return $attributes;
        }

        foreach ($attributes['faqData'] as $i => $item) {
            if (is_array($item) && isset($item['image'])) {
                $attributes['faqData'][$i]['image'] = self::sampleImage($item['image']);
            }
        }

        return $attributes;
    }

    /**
     * Keep the block's design values from breaking out of its stylesheet.
     *
     * Real design values never contain them: colours, sizes, rgba(),
     * linear-gradient(), url('…') and font names come through unchanged.
     * Only the copy sent to the browser is cleaned; the saved block is not
     * modified, so existing blocks open in the editor exactly as before.
     *
     * @param array $attributes Block attributes.
     * @return array
     */
    public static function sanitizeDesignValues($attributes)
    {
        if (!is_array($attributes)) {
            return $attributes;
        }

        foreach (['Styles', 'column'] as $key) {
            if (isset($attributes[$key]) && is_array($attributes[$key])) {
                array_walk_recursive($attributes[$key], [self::class, 'cleanCssValue']);
            }
        }

        return $attributes;
    }

    /**
     * Remove the characters that can end a CSS rule or open a tag, and drop a
     * value that would make the browser load a file. Only the address of a
     * background image may do that. src/utils/safeStyles.js does the same in
     * the browser, for the editor.
     *
     * @param mixed      $value Passed by reference from array_walk_recursive().
     * @param string|int $key   Name of the value.
     * @return void
     */
    public static function cleanCssValue(&$value, $key = '')
    {
        if (is_string($value)) {
            // No design value needs a quote, and one without its pair would
            // swallow the rules after it. Taken out first, so
            // a quote cannot hide the name of a function.
            if ('url' !== $key) {
                $value = str_replace(["'", '"'], '', $value);
            }

            $value = preg_replace('/[<>{};\\\\]|\/\*|\*\//', '', $value);

            if ('url' !== $key && preg_match('/(?:url|image|image-set|cross-fade|element|expression|paint|src)\s*\(|@import|javascript:/i', $value)) {
                $value = '';
            }
        }
    }

    /**
     * The block's attributes as JSON, ready for the data-attributes value.
     *
     * esc_attr() leaves an entity that is already in the text as it is, so
     * the browser turned a saved "&lt;img onerror=…&gt;" back into a real tag
     * when it read the attribute, and view.js prints the answer as HTML. The
     * JSON_HEX_* flags write &, <, >, ' and " as \uXXXX, so the browser has
     * nothing left to decode and the answer arrives exactly as it was saved.
     *
     * WordPress runs do_shortcode() over the finished page, attribute values
     * included. A "[gallery]" in an answer was replaced inside the JSON, which
     * broke it, and the block did not show. So [ and ] in a text are written
     * as \uXXXX too; the brackets of the JSON lists stay. JSON_HEX_QUOT leaves
     * no " inside a text, so everything between two " is one whole text.
     *
     * @param array $attributes Block attributes.
     * @return string JSON; still to be passed through esc_attr().
     */
    public static function attributesJson($attributes)
    {
        $attributes = self::resolveSampleImages($attributes);
        $attributes = self::cleanFaqData($attributes);

        // The heading texts of Awesome FAQ Pro. No theme of this plugin shows
        // them, so they are not printed. The attribute itself stays in
        // block.json: without it the editor would drop a heading saved with Pro.
        if (is_array($attributes)) {
            unset($attributes['faqHeader']);
        }

        // Everything but the answer is plain text, a design value or an SVG
        // icon that safeSVG() cleans. Until now the browser decoded their
        // entities, so it is done here: "Terms &amp; Conditions" keeps
        // showing as "Terms & Conditions".
        if (is_array($attributes)) {
            array_walk_recursive($attributes, [self::class, 'decodeText']);
        }

        // After decoding, so an encoded character cannot get past it.
        $attributes = self::sanitizeDesignValues($attributes);

        $json = (string) wp_json_encode($attributes, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);

        return (string) preg_replace_callback(
            '/"[^"]*"/',
            static function ($text) {
                return strtr($text[0], ['[' => '\u005B', ']' => '\u005D']);
            },
            $json
        );
    }

    /**
     * Keep only the FAQ items the themes can show.
     *
     * The editor only saves a list of items with texts. A hand-made or
     * imported block can hold anything, and one wrong value stopped the whole
     * block in the browser. An item that is not a list of values is left out;
     * a question, answer or image that is not text is emptied, except a
     * number, which is shown as it always was. An answer has to be text for
     * another reason too: in a list the text would sit under the key 0 instead
     * of 'answer', so decodeText() would decode it and turn
     * "&lt;img onerror=…&gt;" into a real tag.
     *
     * @param array $attributes Block attributes.
     * @return array
     */
    public static function cleanFaqData($attributes)
    {
        if (!is_array($attributes) || !array_key_exists('faqData', $attributes)) {
            return $attributes;
        }

        $items = is_array($attributes['faqData']) ? array_filter($attributes['faqData'], 'is_array') : [];

        foreach ($items as $i => $item) {
            foreach (['question', 'answer', 'image'] as $key) {
                if (isset($item[$key]) && !is_string($item[$key])) {
                    $items[$i][$key] = is_int($item[$key]) || is_float($item[$key]) ? (string) $item[$key] : '';
                }
            }
        }

        // Numbered again, so the JSON stays a list when an item was left out.
        $attributes['faqData'] = array_values($items);

        return $attributes;
    }

    /**
     * Decode the HTML entities of a text value once. Answers are HTML and
     * must never be decoded.
     *
     * @param mixed      $value Passed by reference from array_walk_recursive().
     * @param string|int $key   Attribute name.
     * @return void
     */
    public static function decodeText(&$value, $key)
    {
        if (is_string($value) && 'answer' !== $key) {
            $value = html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        }
    }

    public function __construct()
    {
        add_action('init', [$this, 'onInit']);
        add_action('enqueue_block_editor_assets', [$this, 'editorGoogleFonts']);
        add_action('enqueue_block_editor_assets', [$this, 'iconLibraryTranslations']);
        add_filter('block_categories_all', [$this, 'registerBlockCategory'], 10, 1);
    }

    /**
     * The inserter category the Awesome FAQ block sits in.
     */
    public function registerBlockCategory($categories)
    {
        foreach ($categories as $category) {
            if (isset($category['slug']) && 'awesome-faq' === $category['slug']) {
                return $categories;
            }
        }

        array_unshift($categories, [
            'slug' => 'awesome-faq',
            'title' => __('Awesome FAQ', 'faq-and-answers'),
            'icon' => 'feedback',
        ]);

        return $categories;
    }

    public function onInit()
    {
        // The Awesome FAQ block — compiled to /build. It is the plugin's only
        // block and it is always registered: the dashboard lists it as
        // required, always On, with no switch (src/Admin/utils/blocks.js).
        //
        //
        // Its name, faa/faq-and-answers, predates the plugin's afaq_ prefix.
        // The name is written into every post that contains the block, so
        // renaming it would turn those blocks into "unsupported block"
        // errors. WordPress derives the script handles from it
        // (faa-faq-and-answers-editor-script, -view-script), which is why
        // they carry faa- as well.
        // Registered only when build/block.json is there: without it
        // register_block_type() reads the folder path as a block name and
        // WordPress logs a notice (an incomplete upload, or a build in
        // progress that has just emptied build/).
        if (file_exists(__DIR__ . '/build/block.json')) {
            register_block_type(__DIR__ . '/build');

            // The editor resolves the bundled sample drawings itself (the
            // front end gets them resolved by render.php), so it needs to
            // know where they are.
            //
            // pricingUrl is the settings card's "Upgrade to Pro" link. It
            // comes from admin_url() here, so it is right when WordPress
            // sits in a subdirectory. Only administrators can open the
            // dashboard, so Editors and Authors get the public pricing page.
            wp_add_inline_script(
                'faa-faq-and-answers-editor-script',
                'window.afaqBlock = ' . wp_json_encode([
                    'samplesUrl' => self::samplesUrl(),
                    'pricingUrl' => current_user_can('manage_options')
                        ? AFAQ_Admin::dashboard_url('pricing')
                        : 'https://bplugins.com/products/faq-and-answers/pricing/',
                ]) . ';',
                'before'
            );

            // The front end builds the block's CSS in view.js; it loads a
            // Google Font only while an administrator has turned them on.
            // Always printed, true or false, so the name is always declared.
            wp_add_inline_script(
                'faa-faq-and-answers-view-script',
                sprintf('const afaqgooglefonts = %s;', wp_json_encode(AFAQ_Options::googleFonts())),
                'before'
            );
        }

        // Only the editor script has translatable text. view.js has none, so
        // no translations are set for it: that would make every page with
        // the block load wp-i18n for nothing.
        wp_set_script_translations('faa-faq-and-answers-editor-script', 'faq-and-answers', AFAQ_DIR_PATH . 'languages');
    }

    /**
     * Translations for the Icon Library, which build/index.js loads on demand.
     *
     * The icon picker is a separate webpack chunk, build/icon-library.js,
     * that the editor script fetches itself the first time it is opened.
     * WordPress loads translations per enqueued script, keyed by the md5 of
     * the script's path, so the chunk's own translation file
     * (faq-and-answers-<locale>-<md5 of build/icon-library.js>.json) is
     * never loaded on its own. This adds it to the same text domain, before
     * the editor script runs. Nothing is printed when there is no file
     * (English, or no translation yet).
     *
     * @return void
     */
    public function iconLibraryTranslations()
    {
        if (!wp_script_is('faa-faq-and-answers-editor-script', 'registered')) {
            return;
        }

        $domain   = 'faq-and-answers';
        $filename = $domain . '-' . determine_locale() . '-' . md5('build/icon-library.js') . '.json';
        $json     = false;

        foreach ([WP_LANG_DIR . '/plugins/', AFAQ_DIR_PATH . 'languages/'] as $dir) {
            $json = load_script_translations($dir . $filename, 'faa-faq-and-answers-editor-script', $domain);

            if ($json) {
                break;
            }
        }

        if (!$json || null === json_decode($json)) {
            return;
        }

        // The same code WordPress prints for a script's own translations.
        wp_add_inline_script(
            'faa-faq-and-answers-editor-script',
            sprintf(
                '( function( domain, translations ) { var localeData = translations.locale_data[ domain ] || translations.locale_data.messages; localeData[""].domain = domain; wp.i18n.setLocaleData( localeData, domain ); } )( %s, %s );',
                wp_json_encode($domain),
                $json
            ),
            'before'
        );
    }

    /**
     * The Google Fonts setting, for the editor.
     *
     * The settings URL is printed for administrators only, and only while
     * the setting is off: the Typography note links to it so they can turn
     * Google Fonts on. Everyone else is told to ask an administrator.
     *
     * @return void
     */
    public function editorGoogleFonts()
    {
        if (!wp_script_is('faa-faq-and-answers-editor-script', 'registered')) {
            return;
        }

        $google_fonts = AFAQ_Options::googleFonts();

        wp_add_inline_script(
            'faa-faq-and-answers-editor-script',
            sprintf(
                'const afaqgooglefonts = %s; const afaqgooglefontsurl = %s;',
                wp_json_encode($google_fonts),
                wp_json_encode(!$google_fonts && current_user_can('manage_options') ? AFAQ_Options::settingsUrl() : '')
            ),
            'before'
        );
    }
}
new AFAQ_Block();
