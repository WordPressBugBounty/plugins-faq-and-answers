<?php
/**
 * A second template for each industry category.
 *
 * The showcase set sells; this set answers. Every category already had one
 * picture-led template for the top of a page, and nothing for the questions
 * that follow — sizing, allergens, check-in times, what a visa needs. Those
 * are the ones that decide whether somebody buys, and they are the reason
 * anybody opens an FAQ in the first place.
 *
 * @package Awesome_FAQ
 */

namespace AFAQ\Templates;

if (!defined('ABSPATH')) {
	exit;
}

class SectorSet {

	/**
	 * @return array
	 */
	public static function all() {
		return [
			self::booking_and_stay(),
		];
	}

	/* ------------------------------------------------------- two columns */

	/**
	 * Check-in times and house rules on the left, the rest of the questions on
	 * the right. The practical detail stays on screen while somebody reads
	 * around it, which is the whole argument for two columns.
	 *
	 * @return array
	 */
	private static function booking_and_stay() {
		$faqs = [
			Parts::faq(
				__('Booking', 'faq-and-answers'),
				__('Can I cancel?', 'faq-and-answers'),
				__('Free up to seven days before arrival. Inside seven days it is one night, and we would rather move your dates than take it.', 'faq-and-answers')
			),
			Parts::faq(
				__('Booking', 'faq-and-answers'),
				__('Do you take a deposit?', 'faq-and-answers'),
				__('One night, taken at booking and counted against the bill. Nothing else is charged until you leave.', 'faq-and-answers')
			),
			Parts::faq(
				__('Staying', 'faq-and-answers'),
				__('Is breakfast included?', 'faq-and-answers'),
				__('In every room but the Courtyard Double, where it is nine pounds and worth it. Served until eleven, and later at weekends.', 'faq-and-answers')
			),
			Parts::faq(
				__('Staying', 'faq-and-answers'),
				__('Can I bring a dog?', 'faq-and-answers'),
				__('In the Garden Rooms, two at most, no charge. They can be anywhere on the ground floor including the bar.', 'faq-and-answers')
			),
			Parts::faq(
				__('Getting here', 'faq-and-answers'),
				__('Is there parking?', 'faq-and-answers'),
				__('Six spaces behind the building, free, first come. The car park on Mill Street is two minutes away and never full.', 'faq-and-answers')
			),
		];

		$left = Parts::subheading(__('The practical bits', 'faq-and-answers'), 3)
			. Parts::text(__('Everything that decides whether a stay goes smoothly, in one place rather than in the confirmation email.', 'faq-and-answers'))
			. Parts::bullets(
				[
					__('Check in from 15:00, out by 11:00', 'faq-and-answers'),
					__('Late arrival any time — tell us and the door code follows', 'faq-and-answers'),
					__('Luggage held before and after, no charge', 'faq-and-answers'),
					__('Quiet hours from 22:30', 'faq-and-answers'),
				]
			)
			. Parts::button(__('Check availability', 'faq-and-answers'), '#', '#0f766e');

		return [
			'title'     => __('Booking & Stay', 'faq-and-answers'),
			'groups'    => ['hotel'],
			'keywords'  => ['hotel', 'booking', 'check-in', 'cancellation', 'two column', 'stay'],
			'thumbnail' => 'booking-and-stay.webp',
			'content'   => Parts::section_wide(
				Parts::heading(__('Booking and your stay', 'faq-and-answers'))
					. Parts::columns(
						[
							['width' => '38%', 'inner' => $left],
							['width' => '62%', 'inner' => Parts::block('faa/faq-and-answers', ['faqData' => $faqs, 'theme' => 'themeThree'])],
						]
					),
				'#eff7f6'
			),
		];
	}

}
