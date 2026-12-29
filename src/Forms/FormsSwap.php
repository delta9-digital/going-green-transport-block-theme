<?php

/**
 * Site forms: put Eightshift Forms (delta9-digital-forms) forms where the hand-built ones are.
 *
 * Settings > General > "Site forms" picks a form for each slot; "Old form" keeps what was there:
 * - Footer sign-up: replaces the `.ggt-signup` form in the footer band (src/Signup/SignupForm.php).
 * - Quote page: replaces the embedded app.goinggreentransport.com quote iframe (embed-frame block), which sits in
 *   its own section under the quote page banner.
 * - Homepage hero: fills any group with the class `ggt-hero-form-slot` (the homepage hero's right column) with the
 *   form in a white card; with "Old form" the group's own content (the hero photo) shows.
 *
 * The swap happens at render time, so switching back is one setting, with no content to edit. If the
 * Forms plugin is off or the chosen form is gone, the old form shows.
 *
 * @package GoingGreenTransportTheme\Forms
 */

declare(strict_types=1);

namespace GoingGreenTransportTheme\Forms;

use GoingGreenTransportTheme\BlockPatterns\SiteLinks;

use GoingGreenTransportThemeVendor\EightshiftLibs\Services\ServiceInterface;

/**
 * FormsSwap class.
 */
class FormsSwap implements ServiceInterface
{
	/**
	 * Option: form for the footer sign-up band.
	 */
	public const OPTION_FOOTER = 'ggt_forms_footer_form_id';

	/**
	 * Option: form for the quote page.
	 */
	public const OPTION_QUOTE = 'ggt_forms_quote_form_id';

	/**
	 * Option: form for the homepage hero.
	 */
	public const OPTION_HERO = 'ggt_forms_hero_form_id';

	/**
	 * Class that marks a group as the hero form slot.
	 */
	public const HERO_SLOT_CLASS = 'ggt-hero-form-slot';

	/**
	 * Forms post type and block.
	 */
	private const POST_TYPE = 'eightshift-forms';
	private const BLOCK = 'eightshift-forms/forms';

	/**
	 * D9D GGT Forms (d9d-ggt-forms plugin), which replaces delta9-digital-forms. A slot may hold a form of either.
	 */
	private const GGT_POST_TYPE = 'd9d_ggt_form';

	/**
	 * Iframe sources that count as the quote embed.
	 */
	private const QUOTE_EMBED_HOST = 'app.goinggreentransport.com';

	/**
	 * Register all the hooks.
	 *
	 * @return void
	 */
	public function register(): void
	{
		\add_filter('render_block_core/html', [$this, 'swapFooter'], 10, 2);
		\add_filter('render_block_eightshift-boilerplate/embed-frame', [$this, 'swapQuote'], 10, 2);
		\add_filter('render_block_core/group', [$this, 'swapHero'], 10, 2);
		\add_action('admin_init', [$this, 'registerSettings']);
	}

	/**
	 * Footer band: the Forms form instead of the hand-built sign-up form.
	 *
	 * @param string $html Rendered block.
	 * @param array<string, mixed> $block Parsed block.
	 *
	 * @return string
	 */
	public function swapFooter(string $html, array $block): string
	{
		if (\strpos($html, 'class="ggt-signup"') === false) {
			return $html;
		}

		return $this->renderForm(self::OPTION_FOOTER, []) ?? $html;
	}

	/**
	 * Quote page: the Forms quote form instead of the app iframe.
	 *
	 * @param string $html Rendered block.
	 * @param array<string, mixed> $block Parsed block.
	 *
	 * @return string
	 */
	public function swapQuote(string $html, array $block): string
	{
		if (\strpos($html, self::QUOTE_EMBED_HOST) === false) {
			return $html;
		}

		$form = $this->renderForm(self::OPTION_QUOTE, ['formsStyle' => ['quote']]);

		return $form !== null ? '<div class="ggt-quote-form">' . $form . '</div>' : $html;
	}

	/**
	 * Homepage hero: the Forms quote form in a card instead of the slot's own content (the hero photo).
	 *
	 * @param string $html Rendered block.
	 * @param array<string, mixed> $block Parsed block.
	 *
	 * @return string
	 */
	public function swapHero(string $html, array $block): string
	{
		$classes = \explode(' ', (string) ($block['attrs']['className'] ?? ''));

		if (!\in_array(self::HERO_SLOT_CLASS, $classes, true)) {
			return $html;
		}

		$form = $this->renderForm(self::OPTION_HERO, ['formsStyle' => ['quote']]);

		if ($form === null) {
			return $html;
		}

		$phone = SiteLinks::PHONE;
		$tel = \esc_attr('tel:' . \str_replace('-', '', $phone));
		$call = '<a href="' . $tel . '">' . \esc_html(\sprintf(
			/* translators: %s: phone number. */
			\__('Call %s', 'going-green-transport'),
			$phone
		)) . '</a>';

		// The title is the card's h2 (the hero H1 is the page's only h1). The success panel stays hidden until the
		// hero-v5 script hears the form's success event and fills in the email address.
		$inner = ''
			. '<h2 class="ggt-hero-form__title" id="ggt-hero-quote-title">' . \esc_html__('Get a Free Quote', 'going-green-transport') . '</h2>'
			. '<p class="ggt-hero-form__text">' . \esc_html__('Your quote will be emailed to you when you hit submit.', 'going-green-transport') . '</p>'
			. $form
			. '<div class="ggt-hero-form__success" hidden>'
			. '<span class="ggt-hero-form__check" aria-hidden="true"></span>'
			. '<h3 tabindex="-1">' . \esc_html__('Quote on Its Way.', 'going-green-transport') . '</h3>'
			. '<p>' . \sprintf(
				/* translators: 1: email address, 2: phone link. */
				\esc_html__('We\'ve emailed your quote to %1$s. Questions? %2$s.', 'going-green-transport'),
				'<strong class="ggt-hero-form__email"></strong>',
				'<a href="' . $tel . '">' . \esc_html(\sprintf(\__('Call %s', 'going-green-transport'), $phone)) . '</a>' // phpcs:ignore WordPress.WP.I18n.MissingTranslatorsComment
			) . '</p>'
			. '<button type="button" class="ggt-hero-form__again">' . \esc_html__('Start another quote', 'going-green-transport') . '</button>'
			. '</div>'
			. '<p class="ggt-hero-form__call">' . \esc_html__('Rather talk it through?', 'going-green-transport') . ' ' . $call . '</p>';

		// Keep the group's own opening tag, so settings made on the block in the editor (Shadow, and any other style
		// support) still apply to the card; only its content is swapped for the form.
		if (\preg_match('/^\s*(<div\b[^>]*>)/', $html, $open)) {
			$tag = new \WP_HTML_Tag_Processor($open[1]);

			if ($tag->next_tag()) {
				$tag->add_class('ggt-hero-form');

				return $tag->get_updated_html() . $inner . '</div>';
			}
		}

		return '<div class="ggt-hero-form">' . $inner . '</div>';
	}

	/**
	 * Settings > General > Site forms.
	 *
	 * @return void
	 */
	public function registerSettings(): void
	{
		\add_settings_section(
			'ggt_site_forms',
			\__('Site forms', 'going-green-transport'),
			static function (): void {
				echo '<p>' . \esc_html__('Which Forms form shows in each place. "Old form" keeps the hand-built footer form, the embedded quote app and the homepage hero photo. Edit the forms themselves under Forms.', 'going-green-transport') . '</p>';
			},
			'general'
		);

		$slots = [
			self::OPTION_FOOTER => \__('Footer sign-up', 'going-green-transport'),
			self::OPTION_QUOTE => \__('Quote page', 'going-green-transport'),
			self::OPTION_HERO => \__('Homepage hero', 'going-green-transport'),
		];

		foreach ($slots as $option => $label) {
			\register_setting('general', $option, [
				'type' => 'integer',
				'sanitize_callback' => 'absint',
				'default' => 0,
			]);

			\add_settings_field(
				$option,
				$label,
				[$this, 'renderSelect'],
				'general',
				'ggt_site_forms',
				['option' => $option, 'label_for' => $option]
			);
		}
	}

	/**
	 * Settings field: a dropdown of published Forms forms.
	 *
	 * @param array<string, string> $args Field args.
	 *
	 * @return void
	 */
	public function renderSelect(array $args): void
	{
		$option = $args['option'];
		$current = (int) \get_option($option, 0);

		$forms = \get_posts([
			'post_type' => [self::GGT_POST_TYPE, self::POST_TYPE],
			'post_status' => 'publish',
			'numberposts' => 100,
			'orderby' => 'title',
			'order' => 'ASC',
		]);

		echo '<select id="' . \esc_attr($option) . '" name="' . \esc_attr($option) . '">';
		echo '<option value="0">' . \esc_html__('Old form', 'going-green-transport') . '</option>';

		foreach ($forms as $form) {
			$plugin = $form->post_type === self::GGT_POST_TYPE ? 'GGT Forms' : 'Forms';
			echo '<option value="' . (int) $form->ID . '"' . \selected($current, $form->ID, false) . '>' . \esc_html($form->post_title) . ' (' . $plugin . ' #' . (int) $form->ID . ')</option>';
		}

		echo '</select>';

		if (!\post_type_exists(self::POST_TYPE) && !\post_type_exists(self::GGT_POST_TYPE)) {
			echo '<p class="description">' . \esc_html__('No forms plugin is active, so the old form shows.', 'going-green-transport') . '</p>';
		}
	}

	/**
	 * Render the form chosen for a slot, or null to keep the old form.
	 *
	 * @param string $option Slot option.
	 * @param array<string, mixed> $attrs Extra Forms block attributes.
	 *
	 * @return string|null
	 */
	private function renderForm(string $option, array $attrs): ?string
	{
		$formId = (int) \get_option($option, 0);
		$form = $formId ? \get_post($formId) : null;

		if (!$form || $form->post_status !== 'publish') {
			return null;
		}

		// D9D GGT Forms: same markup and classes as Forms, rendered by its own function.
		if ($form->post_type === self::GGT_POST_TYPE) {
			if (!\function_exists('D9D\\GgtForms\\render_form')) {
				return null;
			}

			$html = \D9D\GgtForms\render_form($formId, ['style' => (string) ($attrs['formsStyle'][0] ?? '')]);

			return $html !== '' ? $html : null;
		}

		if ($form->post_type !== self::POST_TYPE || !\WP_Block_Type_Registry::get_instance()->is_registered(self::BLOCK)) {
			return null;
		}

		$attrs = ['formsFormPostId' => (string) $formId] + $attrs;

		return \render_block([
			'blockName' => self::BLOCK,
			'attrs' => $attrs,
			'innerBlocks' => [],
			'innerHTML' => '',
			'innerContent' => [],
		]);
	}
}
