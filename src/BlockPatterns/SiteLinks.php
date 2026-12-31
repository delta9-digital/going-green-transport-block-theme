<?php

/**
 * Site URLs used by the header and footer patterns, in one place.
 *
 * Paths point at the pages that exist today. Flat-Rate and On-Demand are the
 * proposed slugs (BUILD-PLAN §2). The locations hub is /locations/ (301 from the old
 * /cannabis-transport-locations-mn/, Redirection plugin). /pricing/ was /how-it-works/ until
 * 2026-12-30; both old paths 301 to the /pricing/ ones (Redirection plugin).
 *
 * @package GoingGreenTransportTheme\BlockPatterns
 */

declare(strict_types=1);

namespace GoingGreenTransportTheme\BlockPatterns;

/**
 * Class SiteLinks
 */
final class SiteLinks
{
	public const EMAIL = 'service@goinggreentransport.com';
	public const PHONE = '612-208-9557';

	/**
	 * Social profiles, core social-link service => URL. Facebook and Instagram are the live site's;
	 * LinkedIn is the design kit's, unconfirmed.
	 */
	public const SOCIAL = [
		'facebook' => 'https://www.facebook.com/61584143425787',
		'linkedin' => 'https://www.linkedin.com/company/goinggreentransport',
		'instagram' => 'https://www.instagram.com/goinggreentransportmn/',
	];

	/**
	 * Path per link key.
	 *
	 * @var array<string, string>
	 */
	private const PATHS = [
		'home' => '/',
		'services' => '/services/',
		'services-cultivation' => '/cultivation-production-in-minnesota/',
		'services-lab' => '/lab-sample-transport-in-minnesota/',
		'services-dispensary' => '/dispensary-transportation-in-minnesota/',
		'services-restock' => '/dispensary-restock-transport-in-minnesota/',
		'services-hemp' => '/hemp-transport-in-minnesota/',
		'locations' => '/locations/',
		'flat-rate' => '/flat-rate-transport/',
		'on-demand' => '/on-demand-transport/',
		'pricing' => '/pricing/',
		'regional-routes' => '/pricing/regional-routes/',
		'about' => '/about-us/',
		'partner' => '/partner-program/',
		'resources' => '/cannabis-transport-resources/',
		'quote' => '/get-a-quote/',
		'faq' => '/#faq',
		'privacy' => '/privacy-policy-2/',
		'terms' => '/terms-and-conditions/',
		'guide-cultivator' => '/minnesota-cannabis-cultivators-complete-guide-to-transporting-your-product/',
		'guide-testing' => '/the-complete-guide-to-cannabis-testing-transport-in-minnesota/',
		'guide-manufacturer' => '/minnesota-cannabis-manufacturers-complete-guide-to-transporting-your-products/',
	];

	/**
	 * Links off this site, key => absolute URL.
	 *
	 * Customer Portal: GGT's own app (login). Placeholder from the v5 nav comp until the real URL is confirmed.
	 */
	private const EXTERNAL = [
		'portal' => 'https://app.goinggreentransport.com/',
	];

	/**
	 * Absolute URL for a link key.
	 *
	 * @param string $key Link key.
	 *
	 * @return string
	 */
	public static function url(string $key): string
	{
		if (isset(self::EXTERNAL[$key])) {
			return self::EXTERNAL[$key];
		}

		return \home_url(self::PATHS[$key] ?? '/');
	}
}
