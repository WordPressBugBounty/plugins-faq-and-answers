<?php
/**
 * Runs when Awesome FAQ is deleted from the Plugins screen.
 *
 * Each site is cleaned on its own; on multisite every site of the network is
 * visited, and each follows its own "Delete plugin data on uninstall" setting.
 *
 * @package Awesome_FAQ
 */

if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

/**
 * Whether Awesome FAQ Pro is active on the current site (or network-wide).
 *
 * Pro works on the same FAQs (the faq_cpt posts), so while it is active
 * nothing it uses is deleted, even with "Delete plugin data" turned on.
 *
 * @return bool
 */
function afaq_uninstall_pro_is_active() {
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

/**
 * Whether Awesome FAQ Pro is installed, active or not.
 *
 * Pro works on the same FAQs (the faq_cpt posts). Someone who removes the free
 * plugin while Pro is installed but switched off still has Pro's copy of the
 * FAQs to come back to, so the FAQs and settings are kept in that case too.
 * Looked for in the plugins folder WordPress itself reports (WP_PLUGIN_DIR),
 * so a moved wp-content folder is followed.
 *
 * @return bool
 */
function afaq_uninstall_pro_is_installed() {
    return is_dir(WP_PLUGIN_DIR . '/faq-and-answers-pro');
}

/**
 * Clean up the current site.
 *
 * @return void
 */
function afaq_uninstall_site() {
    global $wpdb;

    /*
     * The opt-in SDK's leftovers for this plugin only. They are kept while
     * Awesome FAQ Pro is installed, because Pro uses the same names. The
     * shared fs_lite_accounts and fs_lite_unique_id options belong to every
     * plugin that uses the SDK and are never touched.
     *
     * Pro is looked for in the plugins folder WordPress itself reports
     * (WP_PLUGIN_DIR), so a moved wp-content folder is followed too.
     */
    if (!afaq_uninstall_pro_is_installed()) {
        foreach (['faq-and-answers-redirect', 'faq-and-answers-opt_in', 'faq-and-answers-info-check', 'faq-and-answers-marketing-allowed'] as $afaq_option) {
            delete_option($afaq_option);
        }
    }

    /*
     * Cached Template Library answers (transients named afaq_tpl_<md5>), left
     * by versions before 2.5.11, which could load online templates. They are
     * only a cache, so they are always removed, whatever the "Delete plugin
     * data" setting.
     */
    $wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- one-off cleanup on uninstall.
        $wpdb->prepare(
            "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
            $wpdb->esc_like('_transient_afaq_tpl_') . '%',
            $wpdb->esc_like('_transient_timeout_afaq_tpl_') . '%'
        )
    );

    /*
     * The online-templates switch of versions before 2.5.7. This plugin no
     * longer reads it. Kept while Awesome FAQ Pro is installed, which may.
     */
    if (!afaq_uninstall_pro_is_active() && !afaq_uninstall_pro_is_installed()) {
        delete_option('afaq_remote_templates');
    }

    /*
     * The FAQs and the plugin's settings, only when an administrator turned
     * on "Delete plugin data on uninstall" (Awesome FAQ > Demo & Help >
     * Settings). Without it everything is kept, so reinstalling the plugin
     * brings the FAQs back. Skipped while Awesome FAQ Pro is installed
     * (active or not), which uses the same FAQs.
     */
    $afaq_options = (array) get_option('afaq_options', []);

    if (empty($afaq_options['delete_data']) || afaq_uninstall_pro_is_active() || afaq_uninstall_pro_is_installed()) {
        return;
    }

    $afaq_faq_ids = get_posts([
        'post_type' => 'faq_cpt',
        'post_status' => ['publish', 'draft', 'pending', 'private', 'future', 'trash', 'auto-draft'],
        'numberposts' => -1,
        'fields' => 'ids',
    ]);

    foreach ($afaq_faq_ids as $afaq_faq_id) {
        wp_delete_post($afaq_faq_id, true);
    }

    foreach (['afaq_options', 'afaq_disabled_blocks', 'afaqFavoritesTemplates'] as $afaq_option) {
        delete_option($afaq_option);
    }

    // Every user's favourite templates on this site (a per-site user option).
    delete_metadata('user', 0, $wpdb->get_blog_prefix() . 'afaq_template_favorites', '', true);

    /*
     * The marker versions before 2.5.11 put on images imported with an online
     * template. Only the marker is removed: the images stay in the Media
     * Library.
     */
    delete_post_meta_by_key('_afaq_templates_image_hash');
}

if (is_multisite()) {
    foreach (get_sites(['fields' => 'ids', 'number' => 0]) as $afaq_site_id) {
        switch_to_blog($afaq_site_id);
        afaq_uninstall_site();
        restore_current_blog();
    }
} else {
    afaq_uninstall_site();
}
