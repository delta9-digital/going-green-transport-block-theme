<?php

/**
 * Pattern: site header (comp `Site Nav`).
 *
 * Core blocks only, pulled into parts/header.html with a pattern block so the logo uses the theme
 * URL. Sticky bar, blur, active underline, Pricing panel and the mobile drawer are in
 * assets/styles/parts/theme/_header.scss.
 *
 * The navigation also holds a logo (first) and a Get a Quote / call block (last) that only show in
 * the open mobile drawer: the drawer is the navigation's own overlay, so its content has to live
 * inside the navigation block.
 *
 * @package GoingGreenTransportTheme\BlockPatterns
 */

declare(strict_types=1);

namespace GoingGreenTransportTheme\BlockPatterns;

use GoingGreenTransportTheme\CustomPostType\LocationPostType;
use GoingGreenTransportTheme\CustomTaxonomy\RegionTaxonomy;
use GoingGreenTransportThemeVendor\EightshiftLibs\BlockPatterns\AbstractBlockPattern;

/**
 * Class SiteHeaderPattern
 */
class SiteHeaderPattern extends AbstractBlockPattern
{
	/**
	 * Transient holding the Locations panel data (regions with their cities).
	 */
	private const LOCATIONS_CACHE = 'ggt_hdr_locations_v1';

	/**
	 * Register the pattern after the location post type and region taxonomy (both init 10), so the
	 * Locations panel can read them, and drop the panel cache whenever a location or region changes.
	 *
	 * @return void
	 */
	public function register(): void
	{
		\add_action('init', [$this, 'registerBlockPattern'], 20);

		$flush = static function (): void {
			\delete_transient(self::LOCATIONS_CACHE);
		};

		\add_action('save_post_' . LocationPostType::POST_TYPE_SLUG, $flush);
		\add_action('deleted_post', $flush);
		\add_action('trashed_post', $flush);
		\add_action('created_' . RegionTaxonomy::TAXONOMY_SLUG, $flush);
		\add_action('edited_' . RegionTaxonomy::TAXONOMY_SLUG, $flush);
		\add_action('delete_' . RegionTaxonomy::TAXONOMY_SLUG, $flush);
		\add_action('set_object_terms', static function ($objectId, $terms, $ttIds, string $taxonomy) use ($flush): void {
			if ($taxonomy === RegionTaxonomy::TAXONOMY_SLUG) {
				$flush();
			}
		}, 10, 4);
	}

	/**
	 * Regions in zone order, each with its cities (A to Z): the `region` terms (zone in term meta) and
	 * the `location` posts. Cached; an empty result (taxonomy not registered, e.g. under WP-CLI) is
	 * never cached.
	 *
	 * @return array<int, array{name: string, zone: string, cities: array<int, array{label: string, url: string}>}>
	 */
	private function locationRegions(): array
	{
		$cached = \get_transient(self::LOCATIONS_CACHE);

		if (\is_array($cached) && $cached) {
			return $cached;
		}

		if (!\taxonomy_exists(RegionTaxonomy::TAXONOMY_SLUG) || !\post_type_exists(LocationPostType::POST_TYPE_SLUG)) {
			return [];
		}

		$terms = \get_terms(['taxonomy' => RegionTaxonomy::TAXONOMY_SLUG, 'hide_empty' => true]);

		if (!\is_array($terms)) {
			return [];
		}

		$regions = [];

		foreach ($terms as $term) {
			$posts = \get_posts([
				'post_type' => LocationPostType::POST_TYPE_SLUG,
				'post_status' => 'publish',
				'numberposts' => -1,
				'orderby' => 'title',
				'order' => 'ASC',
				'no_found_rows' => true,
				'tax_query' => [['taxonomy' => RegionTaxonomy::TAXONOMY_SLUG, 'terms' => $term->term_id]], // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
			]);

			$cities = [];

			foreach ($posts as $post) {
				$cities[] = ['label' => \get_the_title($post), 'url' => (string) \get_permalink($post)];
			}

			if ($cities) {
				$regions[] = ['name' => $term->name, 'zone' => (string) \get_term_meta($term->term_id, RegionTaxonomy::ZONE_META, true), 'cities' => $cities];
			}
		}

		// Zone 1 to Zone 5, as on the Locations page; regions without a zone go last.
		\usort($regions, static function (array $a, array $b): int {
			return ((int) \preg_replace('/\\D/', '', $a['zone'] ?: '99')) <=> ((int) \preg_replace('/\\D/', '', $b['zone'] ?: '99'));
		});

		if ($regions) {
			\set_transient(self::LOCATIONS_CACHE, $regions, \DAY_IN_SECONDS);
		}

		return $regions;
	}

	/**
	 * Locations: a mega panel with one column per region (its cities as links) and a footer row. All
	 * links are in the server HTML. Falls back to a plain link when there is no location data.
	 *
	 * @return string
	 */
	private function locationsMenu(): string
	{
		$regions = $this->locationRegions();

		if (!$regions) {
			return $this->link(\__('Locations', 'going-green-transport'), 'locations');
		}

		$count = 0;
		$columns = '';

		foreach ($regions as $region) {
			// Short names in the menu: "Central Minnesota" reads "Central", like the other four regions.
			$label = \esc_html((string) \preg_replace('/\s+Minnesota$/i', '', $region['name']));

			if ($region['zone'] !== '') {
				$label .= ' <span class="ggt-mega__zone">' . \esc_html($region['zone']) . '</span>';
			}

			// No URL: the region name is a column heading. In the drawer its toggle opens the cities.
			$columns .= '<!-- wp:navigation-submenu ' . \wp_json_encode(['label' => $label, 'kind' => 'custom', 'className' => 'ggt-mega__region'], \JSON_UNESCAPED_SLASHES | \JSON_UNESCAPED_UNICODE) . " -->\n";

			foreach ($region['cities'] as $city) {
				$count++;
				$columns .= '<!-- wp:navigation-link ' . \wp_json_encode(['label' => \esc_html($city['label']), 'url' => $city['url'], 'kind' => 'custom', 'className' => 'ggt-mega__city'], \JSON_UNESCAPED_SLASHES | \JSON_UNESCAPED_UNICODE) . " /-->\n";
			}

			$columns .= "<!-- /wp:navigation-submenu -->\n";
		}

		/* translators: %d: number of cities served. */
		$all = \sprintf(\__('View all %d locations', 'going-green-transport'), $count);

		return '<!-- wp:navigation-submenu ' . \wp_json_encode(['label' => \__('Locations', 'going-green-transport'), 'url' => SiteLinks::url('locations'), 'kind' => 'custom', 'isTopLevelItem' => true, 'className' => 'ggt-hdr__mega'], \JSON_UNESCAPED_SLASHES) . " -->\n"
			. $columns
			. $this->link($all, 'locations', '', 'ggt-mega__foot ggt-mega__foot--all')
			. $this->link(\__('How regional routes work', 'going-green-transport'), 'regional-routes', '', 'ggt-mega__foot ggt-mega__foot--routes')
			. "<!-- /wp:navigation-submenu -->\n";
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
		return ['header', 'navigation', 'menu'];
	}

	/**
	 * Get the pattern name with namespace.
	 *
	 * @return string
	 */
	protected function getName(): string
	{
		return 'going-green/site-header';
	}

	/**
	 * Get the pattern title.
	 *
	 * @return string
	 */
	protected function getTitle(): string
	{
		return \esc_html__('Site header', 'going-green-transport');
	}

	/**
	 * Get the pattern description.
	 *
	 * @return string
	 */
	protected function getDescription(): string
	{
		return \esc_html__('Sticky header: wordmark, main navigation with the Services, Pricing and Locations panels, Customer Portal link, Get a Quote button.', 'going-green-transport');
	}

	/**
	 * Serialized navigation link.
	 *
	 * @param string $label Label.
	 * @param string $key SiteLinks key.
	 * @param string $description Optional description (shown in the Pricing panel).
	 * @param string $class Optional class name.
	 *
	 * @return string
	 */
	private function link(string $label, string $key, string $description = '', string $class = '', string $icon = ''): string
	{
		// Panel icon: a theme SVG in front of the label (core runs the label through wp_kses_post).
		if ($icon) {
			$src = \esc_url(\get_theme_file_uri("assets/images/icons/{$icon}.svg"));
			$label = "<img class=\"ggt-nav-icon\" src=\"{$src}\" alt=\"\" width=\"40\" height=\"40\"/>" . \esc_html($label);
		}

		$attrs = ['label' => $label, 'url' => SiteLinks::url($key), 'kind' => 'custom', 'isTopLevelLink' => $description === ''];

		if ($description) {
			$attrs['description'] = $description;
		}

		if ($class) {
			$attrs['className'] = $class;
		}

		return '<!-- wp:navigation-link ' . \wp_json_encode($attrs, \JSON_UNESCAPED_SLASHES | \JSON_UNESCAPED_UNICODE) . " /-->\n";
	}

	/**
	 * Serialized logo image linking home.
	 *
	 * @param string $class Class name.
	 *
	 * @return string
	 */
	private function logo(string $class): string
	{
		$src = \esc_url(\get_theme_file_uri('assets/images/brand/ggt-wordmark-box.svg'));
		$alt = \esc_attr__('Going Green Transport', 'going-green-transport');
		$home = \esc_url(SiteLinks::url('home'));

		return '<!-- wp:image ' . \wp_json_encode(['sizeSlug' => 'full', 'linkDestination' => 'custom', 'className' => $class], \JSON_UNESCAPED_SLASHES) . " -->\n"
			. "<figure class=\"wp-block-image size-full {$class}\"><a href=\"{$home}\"><img src=\"{$src}\" alt=\"{$alt}\" width=\"94\" height=\"48\"/></a></figure>\n"
			. "<!-- /wp:image -->\n";
	}

	/**
	 * Serialized button.
	 *
	 * @param string $label Label (escaped here).
	 * @param string $href URL (escaped here).
	 * @param string $class Class name.
	 *
	 * @return string
	 */
	private function button(string $label, string $href, string $class): string
	{
		$href = \esc_url($href, ['http', 'https', 'tel']);
		$label = \esc_html($label);

		return '<!-- wp:button ' . \wp_json_encode(['width' => 100, 'className' => $class]) . " -->\n"
			. "<div class=\"wp-block-button has-custom-width wp-block-button__width-100 {$class}\"><a class=\"wp-block-button__link wp-element-button\" href=\"{$href}\">{$label}</a></div>\n"
			. "<!-- /wp:button -->\n";
	}

	/**
	 * Get the pattern content.
	 *
	 * @return string
	 */
	protected function getContent(): string
	{
		// Pricing: the label links to /pricing/ (the old How It Works page); the panel lists the two plans.
		$pricing = '<!-- wp:navigation-submenu ' . \wp_json_encode(['label' => \__('Pricing', 'going-green-transport'), 'url' => SiteLinks::url('pricing'), 'kind' => 'custom', 'isTopLevelItem' => true], \JSON_UNESCAPED_SLASHES) . " -->\n"
			. $this->link(\__('Flat-Rate Transport', 'going-green-transport'), 'flat-rate', \__('Regional routes on set days · $150 / $250', 'going-green-transport'))
			. $this->link(\__('On-Demand Transport', 'going-green-transport'), 'on-demand', \__('Any day, direct run · priced per request', 'going-green-transport'))
			. "<!-- /wp:navigation-submenu -->\n";

		// Services: the label links to /services/; the panel lists the five service pages.
		$services = '<!-- wp:navigation-submenu ' . \wp_json_encode(['label' => \__('Services', 'going-green-transport'), 'url' => SiteLinks::url('services'), 'kind' => 'custom', 'isTopLevelItem' => true], \JSON_UNESCAPED_SLASHES) . " -->\n"
			. $this->link(\__('Cultivation & Production', 'going-green-transport'), 'services-cultivation', \__('Grow and processing facilities', 'going-green-transport'), '', 'cultivators')
			. $this->link(\__('Lab Sample Transport', 'going-green-transport'), 'services-lab', \__('Samples to licensed testing labs', 'going-green-transport'), '', 'labs')
			. $this->link(\__('Dispensary Delivery', 'going-green-transport'), 'services-dispensary', \__('Producers to retail dispensaries', 'going-green-transport'), '', 'dispensary')
			. $this->link(\__('Dispensary Restock', 'going-green-transport'), 'services-restock', \__('Store-to-store transfers', 'going-green-transport'), '', 'dispensary-restock')
			. $this->link(\__('Hemp Transport', 'going-green-transport'), 'services-hemp', \__('THC beverages, edibles and tinctures', 'going-green-transport'), '', 'hemp-transport')
			. $this->link(\__('Compare all services', 'going-green-transport'), 'services', \__('All five, side by side', 'going-green-transport'), '', 'manifest')
			. "<!-- /wp:navigation-submenu -->\n";

		$items = $services
			. $pricing
			. $this->locationsMenu()
			. $this->link(\__('Resources', 'going-green-transport'), 'resources')
			. $this->link(\__('About Us', 'going-green-transport'), 'about')
			. $this->link(\__('Partners', 'going-green-transport'), 'partner')
			// Drawer row only: on desktop the bar shows its own Portal link after Get a Quote ($portal below).
			// The lock icon is CSS (_header.scss).
			. $this->link(\__('Customer Portal', 'going-green-transport'), 'portal', '', 'ggt-hdr__portal');

		// Drawer only (hidden in the desktop bar): quote button and tap-to-call.
		$drawerCta = "<!-- wp:buttons {\"className\":\"ggt-hdr__drawer-cta\",\"layout\":{\"type\":\"flex\",\"orientation\":\"vertical\"}} -->\n<div class=\"wp-block-buttons is-vertical ggt-hdr__drawer-cta\">"
			. $this->button(\__('Get a Quote', 'going-green-transport'), SiteLinks::url('quote'), 'ggt-hdr__drawer-quote')
			. $this->button(
				/* translators: %s: phone number. */
				\sprintf(\__('Call %s', 'going-green-transport'), SiteLinks::PHONE),
				'tel:' . \str_replace('-', '', SiteLinks::PHONE),
				'ggt-hdr__drawer-call'
			)
			. "</div>\n<!-- /wp:buttons -->\n";

		$nav = '<!-- wp:navigation ' . \wp_json_encode([
			'overlayMenu' => 'mobile',
			'openSubmenusOnClick' => false,
			'overlayBackgroundColor' => 'gray-50',
			'overlayTextColor' => 'green-900',
			'className' => 'ggt-hdr__menu',
			'ariaLabel' => \__('Main', 'going-green-transport'),
			'layout' => ['type' => 'flex', 'flexWrap' => 'nowrap', 'justifyContent' => 'right'],
		], \JSON_UNESCAPED_SLASHES) . " -->\n" . $this->logo('ggt-hdr__drawer-logo') . $items . $drawerCta . "<!-- /wp:navigation -->\n";

		$logo = $this->logo('ggt-hdr__logo');

		$quote = \esc_url(SiteLinks::url('quote'));
		$ctaText = \esc_html__('Get a Quote', 'going-green-transport');
		$cta = "<!-- wp:buttons {\"className\":\"ggt-hdr__cta\"} -->\n<div class=\"wp-block-buttons ggt-hdr__cta\"><!-- wp:button -->\n"
			. "<div class=\"wp-block-button\"><a class=\"wp-block-button__link wp-element-button\" href=\"{$quote}\">{$ctaText}</a></div>\n"
			. "<!-- /wp:button --></div>\n<!-- /wp:buttons -->\n";

		// Desktop bar: Customer Portal after Get a Quote, at the far right. It sits outside the navigation
		// (the button is not part of it), so the navigation's own Portal item stays for the drawer and is
		// hidden on desktop (_header.scss).
		$portalUrl = \esc_url(SiteLinks::url('portal'));
		$portalText = \esc_html__('Customer Portal', 'going-green-transport');
		$portal = "<!-- wp:paragraph {\"className\":\"ggt-hdr__portal-bar\"} -->\n<p class=\"ggt-hdr__portal-bar\"><a href=\"{$portalUrl}\">{$portalText}</a></p>\n<!-- /wp:paragraph -->\n";

		// No id="top" here: the header is sticky, so a #top link aimed at it would never scroll. With no
		// element called "top", the footer's Back to Top link scrolls to the top of the document.
		return "<!-- wp:group {\"align\":\"full\",\"className\":\"ggt-hdr\",\"layout\":{\"type\":\"constrained\"}} -->\n<div class=\"wp-block-group alignfull ggt-hdr\">"
			. "<!-- wp:group {\"align\":\"wide\",\"className\":\"ggt-hdr__bar\",\"layout\":{\"type\":\"flex\",\"flexWrap\":\"nowrap\",\"justifyContent\":\"space-between\"}} -->\n<div class=\"wp-block-group alignwide ggt-hdr__bar\">"
			. $logo
			. "<!-- wp:group {\"className\":\"ggt-hdr__right\",\"layout\":{\"type\":\"flex\",\"flexWrap\":\"nowrap\",\"justifyContent\":\"right\"}} -->\n<div class=\"wp-block-group ggt-hdr__right\">"
			. $nav
			. $cta
			. $portal
			. "</div>\n<!-- /wp:group -->\n"
			. "</div>\n<!-- /wp:group -->\n"
			. "</div>\n<!-- /wp:group -->";
	}
}
