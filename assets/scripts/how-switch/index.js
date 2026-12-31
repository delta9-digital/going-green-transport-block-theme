/**
 * How It Works switcher (/pricing/ and /pricing/regional-routes/): the On-Demand and Regional Routes
 * cards swap the page content in place instead of loading the other page.
 *
 * Both URLs stay real, server-rendered pages (crawlable, shareable). A click fetches the other page
 * and copies in what differs: the hero and, inside the scroll story, the map panel and each step.
 * The scroll-story wrapper and its step elements stay, so the blocks plugin's ScrollStory keeps
 * running; the map is restarted on the new markup. The address bar and title follow, and Back /
 * Forward swap back. Without JavaScript, with a modifier key, or if the other page's story does not
 * have the same steps, the cards are plain links.
 */
import { startRouteScene, stopRouteScene } from '../route-scene';

const SECTION = '.ggt-sec--how-it-works';
const CARD = `${SECTION} .ggt-card-link`;
const pages = new Map();

const pathOf = (url) => new URL(url, window.location.href).pathname.replace(/\/?$/, '/');

const fetchPage = (url) => {
	const path = pathOf(url);

	if (!pages.has(path)) {
		pages.set(path, window.fetch(path, { credentials: 'same-origin' })
			.then((response) => {
				if (!response.ok) {
					throw new Error(`${response.status}`);
				}

				return response.text();
			})
			.then((html) => new window.DOMParser().parseFromString(html, 'text/html'))
			.catch((error) => {
				pages.delete(path);
				throw error;
			}));
	}

	return pages.get(path);
};

// Copy the other page's content in. Returns false (nothing changed) if the stories do not match.
const swapIn = (doc) => {
	const story = document.querySelector(`${SECTION} .js-block-scroll-story`);
	const next = doc.querySelector(`${SECTION} .js-block-scroll-story`);
	const panel = story?.querySelector('.js-block-scroll-story-panel');
	const nextPanel = next?.querySelector('.js-block-scroll-story-panel');
	const steps = story ? [...story.querySelectorAll('.js-block-scroll-story-step')] : [];
	const nextSteps = next ? [...next.querySelectorAll('.js-block-scroll-story-step')] : [];

	if (!panel || !nextPanel || !steps.length || steps.length !== nextSteps.length) {
		return false;
	}

	panel.querySelectorAll('.ggt-route-scene').forEach(stopRouteScene);
	panel.innerHTML = nextPanel.innerHTML;
	steps.forEach((step, index) => {
		step.innerHTML = nextSteps[index].innerHTML;
	});

	const hero = document.querySelector('.ggt-sec--hero');
	const nextHero = doc.querySelector('.ggt-sec--hero');

	if (hero && nextHero) {
		hero.innerHTML = nextHero.innerHTML;
	}

	panel.querySelectorAll('.ggt-route-scene[data-map-base]').forEach(startRouteScene);
	document.title = doc.title;

	// Heights may have changed: let ScrollStory re-measure.
	window.dispatchEvent(new window.Event('scroll'));

	return true;
};

export const initHowSwitch = () => {
	if (!document.querySelector(`${CARD} a[href]`) || !window.history?.pushState || !window.DOMParser) {
		return;
	}

	let shown = pathOf(window.location.href);

	const show = async (url) => {
		const doc = await fetchPage(url);

		if (!swapIn(doc)) {
			throw new Error('layout mismatch');
		}

		shown = pathOf(url);
	};

	document.addEventListener('click', async (event) => {
		const link = event.target.closest(`${CARD} a[href]`);

		if (!link || event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
			return;
		}

		const url = new URL(link.href, window.location.href);

		if (url.origin !== window.location.origin) {
			return;
		}

		event.preventDefault();

		if (pathOf(url) === shown) {
			return;
		}

		// Keep the clicked card where it was on screen, and keep focus on it.
		const cards = [...document.querySelectorAll(CARD)];
		const index = cards.indexOf(link.closest('.ggt-card-link'));
		const top = link.getBoundingClientRect().top;
		const hadFocus = document.activeElement === link;

		try {
			await show(url.href);
		} catch {
			window.location.href = url.href;
			return;
		}

		// Keep the existing state: WordPress's Interactivity runtime reloads the page on Back / Forward
		// to any entry whose state lacks its wpInteractivityId.
		window.history.pushState({ ...window.history.state, ggtHowSwitch: true }, '', url.pathname + url.search);

		const card = document.querySelectorAll(CARD)[index];
		const newLink = card?.querySelector('a[href]');

		if (newLink) {
			window.scrollBy(0, newLink.getBoundingClientRect().top - top);

			if (hadFocus) {
				newLink.focus({ preventScroll: true });
			}
		}
	});

	// Fetch the other page as soon as the pointer or focus reaches a card.
	const prefetch = (event) => {
		const link = event.target.closest?.(`${CARD} a[href]`) || event.target.closest?.(CARD)?.querySelector('a[href]');

		if (link && pathOf(link.href) !== shown && new URL(link.href, window.location.href).origin === window.location.origin) {
			fetchPage(link.href).catch(() => {});
		}
	};

	document.addEventListener('pointerover', prefetch, { passive: true });
	document.addEventListener('focusin', prefetch);

	// Back / Forward between the switcher's pages. Hash-only entries (#compare) keep the same path, and
	// other pages are not ours: both are left alone.
	const paths = new Set([shown, ...[...document.querySelectorAll(`${CARD} a[href]`)].map((link) => pathOf(link.href))]);

	window.addEventListener('popstate', async () => {
		const path = pathOf(window.location.href);

		if (path === shown || !paths.has(path)) {
			return;
		}

		try {
			await show(window.location.href);
		} catch {
			window.location.reload();
		}
	});
};
