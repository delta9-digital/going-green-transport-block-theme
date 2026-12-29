<?php

/**
 * Pattern: site footer (comp `Site Footer`): lime band with the sign-up form (src/Signup/SignupForm.php)
 * beside call and email links, then three link columns, the logo column (phone, email, social icons) and the legal row.
 *
 * Core blocks only, pulled into parts/footer.html with a pattern block so the logo uses the theme
 * URL and the year stays current. Styles: assets/styles/parts/theme/_footer.scss.
 *
 * @package GoingGreenTransportTheme\BlockPatterns
 */

declare(strict_types=1);

namespace GoingGreenTransportTheme\BlockPatterns;

use GoingGreenTransportTheme\Signup\SignupForm;
use GoingGreenTransportThemeVendor\EightshiftLibs\BlockPatterns\AbstractBlockPattern;

/**
 * Class SiteFooterPattern
 */
class SiteFooterPattern extends AbstractBlockPattern
{
	/**
	 * Link columns: heading => [label => SiteLinks key].
	 *
	 * @var array<string, array<string, string>>
	 */
	private const COLUMNS = [
		'Company' => [
			'About Us' => 'about',
			'Partner Program' => 'partner',
			'Contact & Get a Quote' => 'quote',
			'FAQ' => 'faq',
			'Locations' => 'locations',
			'Privacy Policy' => 'privacy',
			'Terms & Conditions' => 'terms',
		],
		'Services' => [
			'All Services' => 'services',
			'Cultivation & Production' => 'services-cultivation',
			'Lab Sample Transport' => 'services-lab',
			'Dispensary Delivery' => 'services-dispensary',
			'Dispensary Restock' => 'services-restock',
			'Hemp Transport' => 'services-hemp',
			'Flat-Rate Transport' => 'flat-rate',
			'On-Demand Transport' => 'on-demand',
		],
		'Guide' => [
			'Cannabis Cultivator' => 'guide-cultivator',
			'Cannabis Testing' => 'guide-testing',
			'Cannabis Manufacturer' => 'guide-manufacturer',
		],
	];

	/**
	 * Links repeated in the legal row: hidden in the Company column on phones (_footer.scss).
	 */
	private const LEGAL_KEYS = ['privacy', 'terms'];

	/**
	 * Pages that skip the sign-up band: the quote form and its thank-you page (IDs on the live site,
	 * slugs for other environments). A second form under the quote form competes with it.
	 */
	private const NO_BAND_PAGES = [1480, 1397, 'get-a-quote', 'quote-thank-you'];

	/**
	 * Register the pattern and the band filter.
	 *
	 * @return void
	 */
	public function register(): void
	{
		parent::register();
		\add_filter('render_block_core/group', [$this, 'hideBand'], 10, 2);
	}

	/**
	 * Drop the sign-up band on the quote and thank-you pages. The pattern content is built once at
	 * init, before the query exists, so the page check runs at render time.
	 *
	 * @param string $html Rendered block.
	 * @param array<string, mixed> $block Parsed block.
	 *
	 * @return string
	 */
	public function hideBand(string $html, array $block): string
	{
		if (($block['attrs']['className'] ?? '') !== 'ggt-ftr__band' || !\is_page(self::NO_BAND_PAGES)) {
			return $html;
		}

		return '';
	}

	/**
	 * Get the pattern categories.
	 *
	 * @return array<string>
	 */
	protected function getCategories(): array
	{
		return [BlockPatternCategories::CATEGORY];
	}

	/**
	 * Get the pattern keywords.
	 *
	 * @return array<string>
	 */
	protected function getKeywords(): array
	{
		return ['footer', 'contact', 'links'];
	}

	/**
	 * Get the pattern name with namespace.
	 *
	 * @return string
	 */
	protected function getName(): string
	{
		return 'going-green/site-footer';
	}

	/**
	 * Get the pattern title.
	 *
	 * @return string
	 */
	protected function getTitle(): string
	{
		return \esc_html__('Site footer', 'going-green-transport');
	}

	/**
	 * Get the pattern description.
	 *
	 * @return string
	 */
	protected function getDescription(): string
	{
		return \esc_html__('Lime sign-up band, logo and contacts, Company / Services / Guide links, legal row.', 'going-green-transport');
	}

	/**
	 * Serialized paragraph.
	 *
	 * @param string $html Inner HTML (already escaped).
	 * @param string $class Class name.
	 *
	 * @return string
	 */
	private function paragraph(string $html, string $class): string
	{
		return '<!-- wp:paragraph {"className":"' . $class . "\"} -->\n<p class=\"{$class}\">{$html}</p>\n<!-- /wp:paragraph -->\n";
	}

	/**
	 * Serialized group.
	 *
	 * @param string $inner Inner blocks.
	 * @param array<string, mixed> $attrs Block attributes (className required).
	 *
	 * @return string
	 */
	private function group(string $inner, array $attrs): string
	{
		$classes = \trim('wp-block-group ' . (isset($attrs['align']) ? "align{$attrs['align']} " : '') . $attrs['className']);

		return '<!-- wp:group ' . \wp_json_encode($attrs, \JSON_UNESCAPED_SLASHES) . " -->\n<div class=\"{$classes}\">{$inner}</div>\n<!-- /wp:group -->\n";
	}

	/**
	 * Escaped anchor.
	 *
	 * @param string $label Label.
	 * @param string $url URL.
	 *
	 * @return string
	 */
	private function a(string $label, string $url): string
	{
		return '<a href="' . \esc_url($url) . '">' . \esc_html($label) . '</a>';
	}

	/**
	 * One link column: eyebrow heading + vertical navigation.
	 *
	 * @param string $heading Column heading.
	 * @param array<string, string> $links Label => SiteLinks key.
	 *
	 * @return string
	 */
	private function column(string $heading, array $links): string
	{
		$items = '';
		foreach ($links as $label => $key) {
			$attrs = ['label' => \__($label, 'going-green-transport'), 'url' => SiteLinks::url($key), 'kind' => 'custom']; // phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText
			if (\in_array($key, self::LEGAL_KEYS, true)) {
				$attrs['className'] = 'ggt-ftr__legal-dup';
			}
			$items .= '<!-- wp:navigation-link ' . \wp_json_encode($attrs, \JSON_UNESCAPED_SLASHES | \JSON_UNESCAPED_UNICODE) . " /-->\n";
		}

		$title = \esc_html__($heading, 'going-green-transport'); // phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText
		$nav = '<!-- wp:navigation ' . \wp_json_encode([
			'overlayMenu' => 'never',
			'className' => 'ggt-ftr__links',
			'ariaLabel' => $heading,
			'layout' => ['type' => 'flex', 'orientation' => 'vertical'],
		], \JSON_UNESCAPED_SLASHES) . " -->\n{$items}<!-- /wp:navigation -->\n";

		// h3 under the band's h2 (an h4 skipped a level), drawn like theme.json's h4: caption size,
		// uppercase, 0.12em tracking.
		$heading = '<!-- wp:heading {"level":3,"className":"ggt-ftr__heading","style":{"typography":{"letterSpacing":"0.12em","textTransform":"uppercase","lineHeight":"1.4"}},"fontSize":"caption"} -->' . "\n"
			. "<h3 class=\"wp-block-heading ggt-ftr__heading has-caption-font-size\" style=\"letter-spacing:0.12em;line-height:1.4;text-transform:uppercase\">{$title}</h3>\n"
			. "<!-- /wp:heading -->\n";

		return $this->group(
			$heading . $nav,
			['className' => 'ggt-ftr__col', 'layout' => ['type' => 'default']]
		);
	}

	/**
	 * Get the pattern content.
	 *
	 * @return string
	 */
	protected function getContent(): string
	{
		$email = SiteLinks::EMAIL;
		$mailto = 'mailto:' . $email;

		$intro = "<!-- wp:heading {\"level\":2,\"className\":\"ggt-ftr__band-title\"} -->\n<h2 class=\"wp-block-heading ggt-ftr__band-title\">"
			. \esc_html__('Stay in the Loop.', 'going-green-transport') . "</h2>\n<!-- /wp:heading -->\n"
			. $this->paragraph(\esc_html__('Route updates, compliance news and new zones for licensed Minnesota operators.', 'going-green-transport'), 'ggt-ftr__band-text');

		$form = "<!-- wp:html -->\n" . SignupForm::markup() . "\n<!-- /wp:html -->\n";

		// Right column: call and email, icon plate left, label and value right.
		$contact = fn(string $icon, string $label, string $value, string $href): string =>
			'<a class="ggt-ftr__contact" href="' . \esc_url($href) . '"><span class="ggt-ftr__contact-icon"><img src="'
			. \esc_url(\get_theme_file_uri("assets/images/icons/{$icon}")) . '" alt="" width="24" height="24"></span>'
			. '<span class="ggt-ftr__contact-text"><span class="ggt-ftr__contact-label">' . \esc_html($label) . '</span>'
			. '<span class="ggt-ftr__contact-value">' . \esc_html($value) . '</span></span></a>';
		$contacts = "<!-- wp:html -->\n<div class=\"ggt-ftr__contact-list\">"
			. $contact('phone-lime.svg', \__('Call us', 'going-green-transport'), SiteLinks::PHONE, 'tel:' . \str_replace('-', '', SiteLinks::PHONE))
			. $contact('mail-lime.svg', \__('Email us', 'going-green-transport'), $email, $mailto)
			. "</div>\n<!-- /wp:html -->\n";

		$band = $this->group(
			$this->group(
				$this->group(
					$this->group($intro, ['className' => 'ggt-ftr__band-intro', 'layout' => ['type' => 'default']]) . $form,
					['className' => 'ggt-ftr__band-form', 'layout' => ['type' => 'default']]
				)
				. $contacts,
				['align' => 'wide', 'className' => 'ggt-ftr__band-inner', 'layout' => ['type' => 'default']]
			),
			['align' => 'full', 'className' => 'ggt-ftr__band', 'backgroundColor' => 'lime-500', 'layout' => ['type' => 'constrained']]
		);
		// The serializer above does not add the background classes; add them for a valid block.
		$band = \str_replace('class="wp-block-group alignfull ggt-ftr__band"', 'class="wp-block-group alignfull ggt-ftr__band has-lime-500-background-color has-background"', $band);

		$logoSrc = \esc_url(\get_theme_file_uri('assets/images/brand/ggt-logo-cutout-green.svg'));
		$logoAlt = \esc_attr__('Going Green Transport LLC', 'going-green-transport');
		$logo = "<!-- wp:image {\"sizeSlug\":\"full\",\"className\":\"ggt-ftr__logo\"} -->\n<figure class=\"wp-block-image size-full ggt-ftr__logo\"><img src=\"{$logoSrc}\" alt=\"{$logoAlt}\" width=\"432\" height=\"216\"/></figure>\n<!-- /wp:image -->\n";

		// Icon row under the tagline: call and email (left) as icon links (the band's icons,
		// tinted with a CSS mask to match), social icons right (core Social Icons block).
		$iconLink = fn(string $icon, string $label, string $href): string =>
			'<a class="ggt-ftr__icon-link" href="' . \esc_url($href) . '" aria-label="' . \esc_attr($label) . '" style="--ggt-icon:url('
			. \esc_url(\get_theme_file_uri("assets/images/icons/{$icon}")) . ')"></a>';
		$reach = "<!-- wp:html -->\n<div class=\"ggt-ftr__reach\">"
			/* translators: %s: phone number. */
			. $iconLink('phone-lime.svg', \sprintf(\__('Call us at %s', 'going-green-transport'), SiteLinks::PHONE), 'tel:' . \str_replace('-', '', SiteLinks::PHONE))
			/* translators: %s: email address. */
			. $iconLink('mail-lime.svg', \sprintf(\__('Email us at %s', 'going-green-transport'), $email), $mailto)
			. "</div>\n<!-- /wp:html -->\n";

		$social = '';
		foreach (SiteLinks::SOCIAL as $service => $url) {
			$social .= '<!-- wp:social-link ' . \wp_json_encode(['url' => $url, 'service' => $service], \JSON_UNESCAPED_SLASHES) . " /-->\n";
		}
		$social = "<!-- wp:social-links {\"openInNewTab\":true,\"size\":\"has-normal-icon-size\",\"className\":\"is-style-logos-only ggt-ftr__social\",\"layout\":{\"type\":\"flex\",\"flexWrap\":\"nowrap\"}} -->\n"
			. "<ul class=\"wp-block-social-links has-normal-icon-size is-style-logos-only ggt-ftr__social\">{$social}</ul>\n<!-- /wp:social-links -->\n";

		$brand = $this->group(
			$logo . $this->paragraph(\esc_html__('"From seed to sale, we never fail."', 'going-green-transport'), 'ggt-ftr__quote')
				. $this->group($reach . $social, ['className' => 'ggt-ftr__icons', 'layout' => ['type' => 'flex', 'flexWrap' => 'nowrap', 'justifyContent' => 'space-between', 'verticalAlignment' => 'center']]),
			['className' => 'ggt-ftr__col ggt-ftr__brand', 'layout' => ['type' => 'default']]
		);

		// Link columns first, the van logo last.
		$columns = '';
		foreach (self::COLUMNS as $heading => $links) {
			$columns .= $this->column($heading, $links);
		}
		$columns .= $brand;

		$grid = $this->group($columns, ['align' => 'wide', 'className' => 'ggt-ftr__grid', 'layout' => ['type' => 'grid', 'minimumColumnWidth' => '200px']]);

		$year = \gmdate('Y');
		$legal = $this->group(
			$this->paragraph(
				\esc_html(\sprintf(
					/* translators: %s: year. */
					\__('© %s Going Green Transport LLC, All Rights Reserved. Minnesota Licensed Cannabis Transporter. Woman-Owned & Female-Founded.', 'going-green-transport'),
					$year
				)),
				'ggt-ftr__copy'
			)
			. $this->paragraph(
				$this->a(\__('Privacy', 'going-green-transport'), SiteLinks::url('privacy'))
				. $this->a(\__('Terms', 'going-green-transport'), SiteLinks::url('terms'))
				. '<a class="ggt-ftr__top" href="#top">' . \esc_html__('Back to Top ↑', 'going-green-transport') . '</a>',
				'ggt-ftr__legal-links'
			),
			['align' => 'wide', 'className' => 'ggt-ftr__legal', 'layout' => ['type' => 'flex', 'flexWrap' => 'wrap', 'justifyContent' => 'space-between']]
		);

		// Decorative wordmark drawn large and faint behind the footer.
		$wordmark = "<!-- wp:html -->\n<img class=\"ggt-ftr__wordmark\" src=\"" . \esc_url(\get_theme_file_uri('assets/images/brand/ggt-wordmark-box.svg'))
			. "\" alt=\"\" aria-hidden=\"true\" width=\"843\" height=\"431\" loading=\"lazy\" decoding=\"async\">\n<!-- /wp:html -->\n";

		$main = $this->group($wordmark . $grid . $legal, ['align' => 'full', 'className' => 'ggt-ftr__main', 'layout' => ['type' => 'constrained']]);

		return $this->group($band . $main, ['align' => 'full', 'className' => 'ggt-ftr', 'layout' => ['type' => 'constrained']]);
	}
}
