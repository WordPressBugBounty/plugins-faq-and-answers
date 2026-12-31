<?php
/**
 * The templates that ship with the plugin.
 *
 * Ready-made sections defined here rather than fetched, so the library has
 * something in it on a fresh install and offline.
 *
 * Five sets. CoreSet holds the FAQ patterns every site needs — a help centre,
 * troubleshooting, steps, a checklist, a timeline. ShowcaseSet and SectorSet
 * hold industry pages. DesignSet holds the finished looks — sections that
 * arrive with a palette, an icon pair and their spacing already decided.
 * LayoutSet holds page layouts built around the FAQ block.
 *
 * Every template here is built from the blocks and themes this plugin ships,
 * and every one of them can be imported.
 *
 * Everything returned has the shape the shared Template Library of bpl-tools
 * reads.
 *
 * @package Awesome_FAQ
 */

namespace AFAQ\Templates;

if (!defined('ABSPATH')) {
	exit;
}

require_once AFAQ_DIR_PATH . 'includes/Templates/Parts.php';
require_once AFAQ_DIR_PATH . 'includes/Templates/CoreSet.php';
require_once AFAQ_DIR_PATH . 'includes/Templates/ShowcaseSet.php';
require_once AFAQ_DIR_PATH . 'includes/Templates/SectorSet.php';
require_once AFAQ_DIR_PATH . 'includes/Templates/DesignSet.php';
require_once AFAQ_DIR_PATH . 'includes/Templates/LayoutSet.php';

class BuiltIn {

	/**
	 * IDs start high so they cannot collide with an online template of an older
	 * version that a user still has among their favourites.
	 */
	const ID_BASE = 900000;

	/**
	 * Where the built-in templates can be seen running.
	 *
	 * Each one's demo page is this base plus its own slug, so the Live Preview
	 * link is derived rather than written down once per template — fifty-odd
	 * hand-typed URLs is fifty-odd chances to point at a 404.
	 */
	const DEMO_BASE = 'https://demo.bplugins.com/demo/faq-and-answers-';

	/**
	 * Templates the demo site has no page for yet, by slug.
	 *
	 * Without this their Live Preview link would open a 404. Take a slug out
	 * once its page is published.
	 */
	const WITHOUT_DEMO = ['answer-card-grid', 'real-estate-zones'];

	/**
	 * Blocks that are not part of this plugin.
	 *
	 * A template built on any of these could not be imported here (the block
	 * is not registered), so is_available() keeps it out of the library.
	 */
	const UNAVAILABLE_BLOCKS = [
		'faa/ask-ai',
		'faa/bento-faq',
		'faa/nested-faq',
		'faa/faq-parent',
		'faa/faq-item',
		'faa/image-faq',
		'faa/post-faq',
		'faa/sidebar-tab-faq',
		'faa/faq-form',
		'faa/interactive-faq',
		'faa/tabbed-faq',
	];

	/**
	 * Awesome FAQ themes that are not part of this plugin (see ThemeSwitch.js).
	 */
	const UNAVAILABLE_THEMES = [
		'themeFive',
		'themeSeven',
		'themeEight',
		'themeTwelve',
		'themeFourteen',
	];

	/**
	 * The categories, in the order the sidebar should list them.
	 *
	 * The field names are the library's, not ours: `name` is the slug templates
	 * are tagged with and what the sidebar keys the active category on, `label`
	 * is what it prints, and `count` is the badge beside it. Renaming any of
	 * them shows a category with no text on it.
	 *
	 * The counts are counted, not written down. They used to be literals, and a
	 * literal is wrong the moment a template is added — worse than wrong, since
	 * the shared sidebar hides any category whose count comes through as zero.
	 *
	 * @return array
	 */
	public static function categories() {
		$counts = self::counts();
		$out    = [];
		$index  = 0;

		foreach (self::category_labels() as $slug => $label) {
			$index++;

			$out[] = [
				'id'    => self::ID_BASE + $index,
				'name'  => $slug,
				'slug'  => $slug,
				'label' => $label,
				'count' => (int) ($counts['categories'][$slug]['total'] ?? 0),
			];
		}

		return $out;
	}

	/**
	 * Slug to printed name. The three general ones first, then the industry
	 * sets alphabetically — a list this long is easier to scan sorted than
	 * grouped by something only we can see.
	 *
	 * @return array
	 */
	private static function category_labels() {
		return [
			'onboarding' => __('Getting started', 'faq-and-answers'),
			'sales'      => __('Sales pages', 'faq-and-answers'),
			'support'    => __('Support pages', 'faq-and-answers'),

			'automotive' => __('Automotive', 'faq-and-answers'),
			'education'  => __('Education / Courses', 'faq-and-answers'),
			'fashion'    => __('Fashion Lookbook', 'faq-and-answers'),
			'finance'    => __('Finance & Legal', 'faq-and-answers'),
			'fitness'    => __('Fitness / Diet', 'faq-and-answers'),
			'food'       => __('Food Menu', 'faq-and-answers'),
			'health'     => __('Health', 'faq-and-answers'),
			'hotel'      => __('Hotel Suites', 'faq-and-answers'),
			'nonprofit'  => __('Nonprofit / Charity', 'faq-and-answers'),
			'features'   => __('Product Features', 'faq-and-answers'),
			'portfolio'  => __('Projects / Portfolios', 'faq-and-answers'),
			'estate'     => __('Real Estate Zones', 'faq-and-answers'),
			'services'   => __('Services', 'faq-and-answers'),
			'speakers'   => __('Speakers & Performers', 'faq-and-answers'),
			'travel'     => __('Travel Destination', 'faq-and-answers'),
			'story'      => __('Visual Storytelling', 'faq-and-answers'),
		];
	}

	/**
	 * Whether a template can be used on this install.
	 *
	 * Every template in the sets is built from blocks and themes this plugin
	 * ships, so this only ever answers yes today. It stays as a guard: a
	 * template built on a block or a theme that is not part of this plugin
	 * would import as an invalid block, so it is left out of the library
	 * rather than offered.
	 *
	 * @param string $content Serialised block markup.
	 * @return bool
	 */
	private static function is_available($content) {
		foreach (self::UNAVAILABLE_BLOCKS as $block) {
			if (false !== strpos($content, 'wp:' . $block . ' ')) {
				return false;
			}
		}

		foreach (self::UNAVAILABLE_THEMES as $theme) {
			if (false !== strpos($content, '"theme":"' . $theme . '"')) {
				return false;
			}
		}

		return true;
	}

	/**
	 * A template's ID, taken from its slug.
	 *
	 * Derived from the slug rather than from the template's position in the
	 * list, so adding or removing a template never moves the ID of another one
	 * — favourites are stored by ID.
	 *
	 * @param string $slug  The template's slug.
	 * @param array  $taken IDs already handed out in this pass.
	 * @return int
	 */
	private static function id_for($slug, array $taken) {
		$id = self::ID_BASE + 100 + (int) (sprintf('%u', crc32($slug)) % 89000);

		// Two slugs landing on the same number is unlikely; step past it if so.
		while (isset($taken[$id])) {
			$id++;
		}

		return $id;
	}

	/**
	 * Every built-in template, in the shape the library expects.
	 *
	 * The sets describe themselves with `groups`, `thumbnail` and `content`;
	 * the ID, the thumbnail URL and the category tag are added here so no
	 * template has to remember to do it.
	 *
	 * @return array
	 */
	public static function templates() {
		$defined = array_merge(
			CoreSet::all(),
			ShowcaseSet::all(),
			SectorSet::all(),
			DesignSet::all(),
			LayoutSet::all()
		);
		$out     = [];
		$taken   = [];

		foreach ($defined as $template) {
			$content = $template['content'];

			if (!self::is_available($content)) {
				continue;
			}

			$slug         = isset($template['slug']) ? $template['slug'] : sanitize_title($template['title']);
			$id           = self::id_for($slug, $taken);
			$taken[$id]   = true;

			$out[] = [
				'ID'               => $id,
				'title'            => $template['title'],
				'type'             => 'patterns',
				'category'         => $template['groups'],
				'keywords'         => $template['keywords'],
				'thumbnail'        => Parts::thumb($template['thumbnail']),
				'preview_url'      => self::preview($template),
				'original_content' => $content,
			];
		}

		return $out;
	}

	/**
	 * One built-in template, by its ID.
	 *
	 * @param int $id Template ID.
	 * @return array|null Null when there is no such template.
	 */
	public static function find($id) {
		foreach (self::templates() as $template) {
			if ($template['ID'] === $id) {
				return $template;
			}
		}

		return null;
	}

	/**
	 * The demo page for a template.
	 *
	 * The slug is the title run through sanitize_title(), so "Pricing &
	 * Objections" points at .../faq-and-answers-pricing-objections/ and a
	 * template added to a set gets a working link without anyone editing a
	 * second list. A set can override it with its own `slug` where the demo
	 * page was published under a different name.
	 *
	 * Titles are translatable, and a translated title slugifies to a page the
	 * demo site does not have, so the slug is taken before translation: `title`
	 * arrives already translated, which is why `slug` exists as the way to pin
	 * the URL on a localised install.
	 *
	 * @param array $template One entry as a set defines it.
	 * @return string Absolute URL, or '' when there is no page: the library then shows no link.
	 */
	private static function preview($template) {
		$slug = isset($template['slug']) ? $template['slug'] : sanitize_title($template['title']);

		return in_array($slug, self::WITHOUT_DEMO, true) ? '' : self::DEMO_BASE . $slug . '/';
	}

	/* ----------------------------------------------------------- queries */

	/**
	 * The built-in templates a request asks for.
	 *
	 * @param string $type     patterns|pages — built-ins are all patterns.
	 * @param string $category A category slug, or "all".
	 * @param string $search   Free text matched against title and keywords.
	 * @return array
	 */
	public static function query($type = 'patterns', $category = 'all', $search = '') {
		if ('patterns' !== $type) {
			return [];
		}

		$category = strtolower(trim((string) $category));
		// The search box sends "real estate" as "real,estate": every word has to be found.
		$words    = preg_split('/[\s,]+/', strtolower((string) $search), -1, PREG_SPLIT_NO_EMPTY);
		$words    = is_array($words) ? $words : [];

		return array_values(
			array_filter(
				self::templates(),
				static function ($template) use ($category, $words) {
					if ('' !== $category && 'all' !== $category && !in_array($category, $template['category'], true)) {
						return false;
					}

					$haystack = strtolower($template['title'] . ' ' . implode(' ', $template['keywords']));

					foreach ($words as $word) {
						if (false === strpos($haystack, $word)) {
							return false;
						}
					}

					return true;
				}
			)
		);
	}

	/**
	 * How many built-in templates there are, overall and per category, in the
	 * shape the counts endpoint returns: { all, categories: { slug: { total } } }.
	 *
	 * Every built-in template can be imported, so there is one total, not a
	 * split by plan.
	 *
	 * @return array
	 */
	public static function counts() {
		$counts = ['all' => 0, 'categories' => []];

		foreach (self::templates() as $template) {
			$counts['all']++;

			foreach ($template['category'] as $slug) {
				if (!isset($counts['categories'][$slug])) {
					$counts['categories'][$slug] = ['total' => 0];
				}

				$counts['categories'][$slug]['total']++;
			}
		}

		return $counts;
	}
}
