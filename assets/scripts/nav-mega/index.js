/**
 * Locations mega menu, mobile drawer (SiteHeaderPattern::locationsMenu(), _header.scss): give each
 * region a disclosure button so its cities stay collapsed until tapped. Core's own nested-submenu
 * toggle is not used: inside the drawer overlay it reports every region as already open. The
 * buttons only show in the open drawer; without JavaScript the city lists stay expanded.
 */
export const initNavMega = () => {
	const megas = document.querySelectorAll('.ggt-hdr__menu li.ggt-hdr__mega');

	megas.forEach((mega, megaIndex) => {
		const regions = mega.querySelectorAll(':scope > .wp-block-navigation__submenu-container > li.ggt-mega__region');

		regions.forEach((region, index) => {
			const heading = region.querySelector(':scope > .wp-block-navigation-item__content');
			const list = region.querySelector(':scope > .wp-block-navigation__submenu-container');

			if (!heading || !list) {
				return;
			}

			if (!list.id) {
				list.id = `ggt-mega-${megaIndex + 1}-region-${index + 1}`;
			}

			const button = document.createElement('button');
			button.type = 'button';
			button.className = 'ggt-mega__disclosure';
			button.setAttribute('aria-expanded', 'false');
			button.setAttribute('aria-controls', list.id);
			button.append(...heading.cloneNode(true).childNodes);

			button.addEventListener('click', () => {
				const open = button.getAttribute('aria-expanded') !== 'true';
				button.setAttribute('aria-expanded', String(open));
				region.classList.toggle('is-open', open);
			});

			region.insertBefore(button, heading);
		});

		mega.classList.add('ggt-hdr__mega--js');
	});
};
