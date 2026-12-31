<?php
/**
 * The use-case sets: one template per industry category.
 *
 * These are the shapes a site sells with rather than supports with — listings
 * and services — built on the Awesome FAQ block that ships with this plugin.
 *
 * The pictures ship with the plugin.
 *
 * @package Awesome_FAQ
 */

namespace AFAQ\Templates;

if (!defined('ABSPATH')) {
	exit;
}

class ShowcaseSet {

	/**
	 * @return array
	 */
	public static function all() {
		return [
			self::real_estate(),
			self::services(),
		];
	}

	/**
	 * @return array
	 */
	private static function real_estate() {
		$faqs = [
			Parts::faq(
				__('Wall Art', 'faq-and-answers'),
				__('How do I choose the right art size for my space?', 'faq-and-answers'),
				__('A good rule of thumb is to choose artwork that fills 60% to 75% of available wall space. Over furniture like a sofa, aim for a width of about two-thirds the furniture\'s length.', 'faq-and-answers')
			),
			Parts::faq(
				__('Framing', 'faq-and-answers'),
				__('What materials and framing options are available?', 'faq-and-answers'),
				__('We offer handcrafted solid wood frames, modern metal finishes, and gallery canvas wraps using museum-grade archival paper and UV-resistant glass.', 'faq-and-answers')
			),
			Parts::faq(
				__('Custom Orders', 'faq-and-answers'),
				__('Can I request custom sizes or personalized prints?', 'faq-and-answers'),
				__('Yes, bespoke dimensions and custom framing are available across our collection. Simply reach out to our curation team with your room dimensions.', 'faq-and-answers')
			),
			Parts::faq(
				__('Care & Hanging', 'faq-and-answers'),
				__('How should I hang and care for my artwork?', 'faq-and-answers'),
				__('Hang artwork at standard eye level (roughly 57 to 60 inches from floor to center). Dust gently with a soft microfiber cloth and avoid hanging in direct, harsh sunlight.', 'faq-and-answers')
			),
		];

		$leftContent = Parts::block('faa/faq-and-answers', [
			'faqData' => $faqs,
			'theme'   => 'themeOne',
			'Styles'  => [
				'heading'   => ['title' => [], 'subTitle' => [], 'button' => []],
				'container' => [],
				'content'   => [
					'question' => [
						'background' => ['color' => '#ffffff'],
						'colors'     => ['color' => '#1e293b'],
						'padding'    => [
							'desktop' => ['top' => '16px', 'right' => '20px', 'bottom' => '16px', 'left' => '20px'],
						],
					],
					'answer'   => [
						'background' => ['color' => '#f8fafc'],
						'colors'     => ['color' => '#475569'],
						'padding'    => [
							'desktop' => ['top' => '16px', 'right' => '20px', 'bottom' => '20px', 'left' => '20px'],
						],
					],
					'icon'     => [
						'size'   => [
							'desktop' => '22px',
							'tablet'  => '20px',
							'mobile'  => '18px',
						],
						'colors' => ['color' => '#0f172a'],
					],
				],
			],
		]);

		$rightContent = Parts::heading(__('Wall Art & Decoration', 'faq-and-answers'), 2, '#1e293b', 'L', 'left')
			. Parts::paragraph(__('Enhance your home walls with creative artwork, framed photos, and modern decorative pieces that reflect your personality.', 'faq-and-answers'), 'left', '#64748b')
			. Parts::button(__('Explore Now', 'faq-and-answers'), '#', '#0f172a', '#ffffff', '8px', 'left');

		return [
			'title'     => __('Real Estate Zones', 'faq-and-answers'),
			'slug'      => 'real-estate-zones',
			'groups'    => ['estate'],
			'keywords'  => ['real estate', 'property', 'zones', 'wall art', 'decoration', 'interior', 'two column', 'home'],
			'thumbnail' => 'real-estate-zones.webp',
			'content'   => Parts::section_wide(
				Parts::columns(
					[
						['width' => '58%', 'vertical' => 'center', 'inner' => $leftContent],
						['width' => '42%', 'vertical' => 'center', 'inner' => $rightContent],
					],
					'center'
				),
				'#ffffff'
			),
		];
	}

	/* ------------------------------------------------- free alternatives */

	/**
	 * @return array
	 */
	private static function services() {
		$faqs = [
			Parts::faq(
				__('Working together', 'faq-and-answers'),
				__('How do projects usually start?', 'faq-and-answers'),
				__('A call, then a short written scope with a fixed price against it. Nothing begins until you have that in front of you and have said yes to it.', 'faq-and-answers')
			),
			Parts::faq(
				__('Working together', 'faq-and-answers'),
				__('Who will I actually be dealing with?', 'faq-and-answers'),
				__('The people doing the work. There is no account manager in between, which is faster and occasionally less polished.', 'faq-and-answers')
			),
			Parts::faq(
				__('Working together', 'faq-and-answers'),
				__('What do you need from us?', 'faq-and-answers'),
				__('One person who can make decisions, and content by the date we agree. Late content is the single most common reason a project slips.', 'faq-and-answers')
			),
			Parts::faq(
				__('Scope & change', 'faq-and-answers'),
				__('What if we want to change something halfway?', 'faq-and-answers'),
				__('Small things are absorbed. Anything that moves the date or the price comes back to you as a written change before it is started, never after.', 'faq-and-answers')
			),
			Parts::faq(
				__('Scope & change', 'faq-and-answers'),
				__('Do you work with our existing team?', 'faq-and-answers'),
				__('Often, and it usually goes well. Tell us early who owns what, so we are not quietly rebuilding something your developer already maintains.', 'faq-and-answers')
			),
			Parts::faq(
				__('Afterwards', 'faq-and-answers'),
				__('What happens when it is finished?', 'faq-and-answers'),
				__('You own everything, including the source. Support is available monthly but is not a condition of anything, and you can leave whenever you like.', 'faq-and-answers')
			),
		];

		return [
			'title'     => __('Services & Engagement', 'faq-and-answers'),
			'groups'    => ['services'],
			'keywords'  => ['services', 'agency', 'consulting', 'engagement', 'scope', 'process'],
			'thumbnail' => 'services-engagement.webp',
			'content'   => Parts::section_wide(
				Parts::heading(__('How we work', 'faq-and-answers'))
					. Parts::paragraph(__('What a project looks like from your side of it.', 'faq-and-answers'))
					. Parts::block('faa/faq-and-answers', ['faqData' => $faqs, 'theme' => 'themeThree']),
				'#f2f4fa'
			),
		];
	}

}
