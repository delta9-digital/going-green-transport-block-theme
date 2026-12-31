/**
 * How It Works switcher (home, /pricing/, /pricing/regional-routes/): the On-Demand and Regional
 * Routes cards swap the section's content in place, with a fade, instead of loading another page.
 *
 * The cards stay real links to /pricing/ and /pricing/regional-routes/ (server-rendered, crawlable;
 * without JavaScript or with a modifier key they open the page). A click fetches that page and
 * copies in its scroll story: the map panel and each step. The scroll-story wrapper and its step
 * elements stay, so the blocks plugin's ScrollStory keeps running; the map restarts on the new
 * markup. On the two pricing pages the hero is swapped too (on the home page it is the home hero).
 *
 * The address keeps its path and gets a hash (#pricing-routes / #pricing-on-demand): Back and
 * Forward swap back, and a link with the hash opens the page on that option, scrolled to the cards.
 */
import { startRouteScene, stopRouteScene } from '../route-scene';

const SECTION = '.ggt-sec--how-it-works';
const CARD = `${SECTION} .ggt-card-link`;
const FADE_OUT = 180;

// Hash => page whose scroll story it shows, and the map variant each of those pages renders.
const HASHES = {
	'#pricing-on-demand': '/pricing/',
	'#pricing-routes': '/pricing/regional-routes/',
};
const VARIANTS = {
	'on-demand': '/pricing/',
	regional: '/pricing/regional-routes/',
};

const pages = new Map();
const reducedMotion = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;
const wait = (ms) => new Promise((resolve) => {
	window.setTimeout(resolve, ms);
});
const pathOf = (url) => new URL(url, window.location.href).pathname.replace(/\/?$/, '/');
const hashFor = (path) => Object.keys(HASHES).find((hash) => HASHES[hash] === path) || '';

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

// What fades: the map panel, every step except the card row (the cards stay put), and the hero
// when it is swapped. Nested groups that hold the cards are split so only their other content fades.
const fadeTargets = (story, withHero) => {
	const targets = [];

	const collect = (el) => {
		[...el.children].forEach((child) => {
			if (child.matches('.ggt-card-link') || child.querySelector(':scope > .ggt-card-link')) {
				return;
			}

			if (child.querySelector('.ggt-card-link')) {
				collect(child);
			} else {
				targets.push(child);
			}
		});
	};

	targets.push(story.querySelector('.js-block-scroll-story-panel'));
	story.querySelectorAll('.js-block-scroll-story-step').forEach((step) => {
		if (step.querySelector('.ggt-card-link')) {
			collect(step);
		} else {
			targets.push(step);
		}
	});

	if (withHero) {
		targets.push(document.querySelector('.ggt-sec--hero'));
	}

	return targets.filter(Boolean);
};

export const initHowSwitch = () => {
	const story = document.querySelector(`${SECTION} .js-block-scroll-story`);

	if (!story || !document.querySelector(`${CARD} a[href]`) || !window.history?.pushState || !window.DOMParser) {
		return;
	}

	// The page's own story (by its map variant: the home page shows the On-Demand one) is what shows
	// with no hash. On the two pricing pages the hero belongs to the story and swaps with it.
	const page = pathOf(window.location.href);
	const home = VARIANTS[story.querySelector('.ggt-route-scene')?.dataset.variant] || page;
	const swapsHero = Object.values(HASHES).includes(page);
	let shown = home;
	let busy = Promise.resolve();

	// Copy the other page's story in. Returns false (nothing changed) if the stories do not match.
	const swapIn = (doc) => {
		const next = doc.querySelector(`${SECTION} .js-block-scroll-story`);
		const panel = story.querySelector('.js-block-scroll-story-panel');
		const nextPanel = next?.querySelector('.js-block-scroll-story-panel');
		const steps = [...story.querySelectorAll('.js-block-scroll-story-step')];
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

		if (swapsHero && hero && nextHero) {
			hero.innerHTML = nextHero.innerHTML;
		}

		panel.querySelectorAll('.ggt-route-scene[data-map-base]').forEach(startRouteScene);

		// Heights may have changed: let ScrollStory re-measure.
		window.dispatchEvent(new window.Event('scroll'));

		return true;
	};

	// Fade out, swap, fade in. `keep` is a card link to hold in place on screen (and keep focused).
	const show = (path, keep = null) => {
		busy = busy.then(async () => {
			if (path === shown) {
				return;
			}

			const motion = !reducedMotion();
			const index = keep ? [...document.querySelectorAll(CARD)].indexOf(keep.closest('.ggt-card-link')) : -1;
			const top = keep?.getBoundingClientRect().top;
			const hadFocus = keep && document.activeElement === keep;
			const out = fadeTargets(story, swapsHero);

			out.forEach((el) => el.classList.add('ggt-fade', 'is-faded'));

			const [doc] = await Promise.all([fetchPage(path), wait(motion ? FADE_OUT : 0)]);

			if (!swapIn(doc)) {
				out.forEach((el) => el.classList.remove('is-faded'));
				throw new Error('layout mismatch');
			}

			shown = path;

			// Switching back is then instant (the page's own story is fetched from its pricing page).
			fetchPage(home).catch(() => {});

			// New nodes start hidden, then everything fades back in on the next frame.
			const back = fadeTargets(story, swapsHero);
			back.forEach((el) => el.classList.add('ggt-fade', 'is-faded'));

			const card = index >= 0 ? document.querySelectorAll(CARD)[index] : null;
			const link = card?.querySelector('a[href]');

			if (link) {
				window.scrollBy(0, link.getBoundingClientRect().top - top);

				if (hadFocus) {
					link.focus({ preventScroll: true });
				}
			}

			window.requestAnimationFrame(() => {
				window.requestAnimationFrame(() => {
					[...out, ...back].forEach((el) => el.classList.remove('is-faded'));
				});
			});
		});

		return busy;
	};

	// Path to show for the current address: a switcher hash, the page's own story with no hash, or
	// null for any other hash (#compare and the like leave the story as it is).
	const wanted = () => {
		const { hash } = window.location;

		if (!hash) {
			return home;
		}

		return HASHES[hash] || null;
	};

	document.addEventListener('click', async (event) => {
		const link = event.target.closest(`${CARD} a[href]`);

		if (!link || event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
			return;
		}

		const url = new URL(link.href, window.location.href);
		const path = pathOf(url);

		if (url.origin !== window.location.origin || !hashFor(path)) {
			return;
		}

		event.preventDefault();

		if (path === shown) {
			return;
		}

		try {
			await show(path, link);
		} catch {
			window.location.href = url.href;
			return;
		}

		// Keep the existing state: WordPress's Interactivity runtime reloads the page on Back / Forward
		// to any entry whose state lacks its wpInteractivityId.
		const target = path === home ? `${window.location.pathname}${window.location.search}` : `${window.location.pathname}${window.location.search}${hashFor(path)}`;
		window.history.pushState({ ...window.history.state, ggtHowSwitch: true }, '', target);
	});

	// Fetch the other page as soon as the pointer or focus reaches a card.
	const prefetch = (event) => {
		const link = event.target.closest?.(`${CARD} a[href]`) || event.target.closest?.(CARD)?.querySelector('a[href]');

		if (link && hashFor(pathOf(link.href)) && pathOf(link.href) !== shown) {
			fetchPage(link.href).catch(() => {});
		}
	};

	document.addEventListener('pointerover', prefetch, { passive: true });
	document.addEventListener('focusin', prefetch);

	// Back / Forward, or a hash typed into the address bar.
	window.addEventListener('popstate', () => {
		const path = wanted();

		if (path && path !== shown) {
			show(path).catch(() => window.location.reload());
		}
	});

	// Opened with a switcher hash: show that option and bring the cards into view under the header.
	const initial = wanted();

	if (window.location.hash && initial) {
		show(initial).catch(() => {}).then(() => {
			const header = document.querySelector('header.wp-block-template-part')?.offsetHeight || 0;
			const section = document.querySelector(SECTION);

			if (section) {
				window.scrollTo({ top: section.getBoundingClientRect().top + window.scrollY - header, behavior: 'instant' });
			}
		});
	}
};
