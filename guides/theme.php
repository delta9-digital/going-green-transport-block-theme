<?php

/**
 * Admin guides: how the Delta9 Admin Guides plugin describes this theme's content types.
 *
 * Read only when that plugin is active. The plugin generates a "Managing <type>" tour for each
 * post type and taxonomy; the entries here replace its generic opening text.
 * See the plugin's docs/authoring.md.
 *
 * @package GoingGreenTransportTheme
 */

declare(strict_types=1);

return [
	'post_types' => [
		'location' => [
			'intro' => \__(
				'<p>One page for each Minnesota city we serve. A published location goes live at <code>/cannabis-transport-in-&lt;slug&gt;-mn/</code>.</p><p>Headings and text on the page pull in the city name (the title), its region and the nearby towns automatically, so each location mostly needs its own photos and copy.</p>',
				'going-green-transport'
			),
			'outro' => \__(
				'Each published location is live at its city address. Click <strong>View</strong> on a row to open it.',
				'going-green-transport'
			),
		],
		'testimonial' => [
			'intro' => \__(
				'<p>Customer reviews: the quote, who said it, their role, a star rating and where the review came from.</p><p>Testimonials are private. They have no page of their own on the site.</p>',
				'going-green-transport'
			),
		],
	],
	'taxonomies' => [
		'region' => [
			'intro' => \__(
				'<p>Regions group the cities on our routes, such as Southeast. Each location page shows its region, for example <em>Southeast · Zone 3</em>.</p><p>Give every location exactly one region.</p>',
				'going-green-transport'
			),
		],
	],
];
