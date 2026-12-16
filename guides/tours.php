<?php

/**
 * Admin guides: tours for this theme, added to the "theme" pack of the Delta9 Admin Guides plugin.
 *
 * Read only when that plugin is active. Bump a tour's `version` (and add a `changelog` line)
 * whenever its steps change, so people who finished it see it as updated.
 * Check with `wp d9-guide lint wp-content/themes/<theme>/guides`.
 *
 * @package GoingGreenTransportTheme
 */

declare(strict_types=1);

$ggtLatestLocation = static function (): string {
	$ids = \get_posts([
		'post_type' => 'location',
		'post_status' => ['publish', 'draft'],
		'numberposts' => 1,
		'orderby' => 'modified',
		'fields' => 'ids',
	]);

	return $ids ? 'post.php?post=' . (int) $ids[0] . '&action=edit' : 'post-new.php?post_type=location';
};

return [
	'label' => \__('Going Green Transport', 'going-green-transport'),
	'tours' => [
		[
			'id' => 'theme.location.editor',
			'version' => 1,
			'title' => \__('Editing a location page', 'going-green-transport'),
			'summary' => \__('City name, page content, region, address and publishing.', 'going-green-transport'),
			'minutes' => 3,
			'screen' => ['location'],
			'entry_url' => $ggtLatestLocation,
			'capability' => 'edit_posts',
			'requires' => ['post_type:location', 'block_editor'],
			'track' => ['content-editor'],
			'steps' => [
				[
					'title' => \__('A location page', 'going-green-transport'),
					'content' => \__('<p>Each location is the page for one city. This tour shows which parts you write and which the page fills in for you.</p>', 'going-green-transport'),
					'before' => [
						['wp_data' => ['core/preferences', 'set', 'core/edit-post', 'welcomeGuide', false]],
						['click' => '.components-modal__header button[aria-label="Close"]'],
					],
				],
				[
					'target' => 'canvas:.editor-post-title',
					'timeout' => 15000,
					'placement' => 'bottom',
					'title' => \__('The city name', 'going-green-transport'),
					'content' => \__('The title is the city, for example <em>Rochester</em>. Headings such as "Cannabis transport in Rochester, MN" use it, so spell it as visitors would.', 'going-green-transport'),
				],
				[
					'target' => 'canvas:.is-root-container > .wp-block:first-child',
					'placement' => 'bottom',
					'title' => \__('Page content', 'going-green-transport'),
					'content' => \__('<p>The hero photos and the text below are ordinary blocks: click one to change it.</p><p>Text that shows the city, region or nearby towns is linked to this location, so it updates on its own. Change the title or region instead of editing that text.</p>', 'going-green-transport'),
				],
				[
					'target' => '.components-panel__body:has(.editor-post-taxonomies__hierarchical-terms-list)',
					'placement' => 'left',
					'title' => \__('Region', 'going-green-transport'),
					'content' => \__('Tick the one region this city is in. The page shows it with the region\'s zone, for example <em>Southeast · Zone 3</em>.', 'going-green-transport'),
					'before' => [
						['wp_data' => ['core/edit-post', 'openGeneralSidebar', 'edit-post/document']],
						['editor_panel' => 'taxonomy-panel-region'],
						['scroll' => '.editor-post-taxonomies__hierarchical-terms-list'],
					],
				],
				[
					'target' => '.editor-post-url__panel-dropdown',
					'placement' => 'left',
					'title' => \__('Page address', 'going-green-transport'),
					'content' => \__('The slug sets the address: <code>rochester</code> becomes <code>/cannabis-transport-in-rochester-mn/</code>. Keep it the city name in lower case, with hyphens for spaces.', 'going-green-transport'),
				],
				[
					'target' => '.editor-post-featured-image',
					'placement' => 'left',
					'title' => \__('Featured image', 'going-green-transport'),
					'content' => \__('Shown when the page is shared on social media and in search results. Use a photo of the city.', 'going-green-transport'),
				],
				[
					'target' => '.editor-post-publish-button__button',
					'placement' => 'bottom',
					'align' => 'end',
					'title' => \__('Publish', 'going-green-transport'),
					'content' => \__('The city page goes live at its address as soon as you publish. Until then, the address shows the old page, if there is one.', 'going-green-transport'),
				],
			],
		],
	],
];
