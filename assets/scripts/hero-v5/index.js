/**
 * Home hero v5 (bin/home-hero-v5.php, _hero.scss).
 *
 * Review carousel (.ggt-reviews): cross-fades one Google review every 6s. No dots or arrows, so it pauses while
 * hovered or focused, while the tab is hidden, and never runs under prefers-reduced-motion (WCAG 2.2.2). Inactive
 * slides are aria-hidden and visibility:hidden. No aria-live: rotation must not interrupt a screen reader.
 *
 * Quote card (.ggt-hero-form, FormsSwap::swapHero): on the form's success event, swap the steps for the success
 * panel with the visitor's email, then "Start another quote" brings back step 1 and focuses First name.
 */

const INTERVAL = 6000;

const initReviews = (carousel) => {
	const slides = [...carousel.querySelectorAll(':scope > .ggt-review')];

	carousel.setAttribute('role', 'region');
	carousel.setAttribute('aria-roledescription', 'carousel');
	carousel.setAttribute('aria-label', 'Google reviews');

	if (slides.length < 2) {
		return;
	}

	let current = 0;
	let timer = null;
	let hovered = false;
	let focused = false;

	const show = (index) => {
		slides.forEach((slide, i) => {
			const active = i === index;
			slide.classList.toggle('is-active', active);
			if (active) {
				slide.removeAttribute('aria-hidden');
			} else {
				slide.setAttribute('aria-hidden', 'true');
			}
		});
		current = index;
	};

	show(0);
	carousel.classList.add('is-ready');

	const reduced = window.matchMedia('(prefers-reduced-motion: reduce)');

	const stop = () => {
		window.clearInterval(timer);
		timer = null;
	};

	const start = () => {
		stop();
		if (reduced.matches || hovered || focused || document.hidden) {
			return;
		}
		timer = window.setInterval(() => show((current + 1) % slides.length), INTERVAL);
	};

	carousel.addEventListener('mouseenter', () => { hovered = true; stop(); });
	carousel.addEventListener('mouseleave', () => { hovered = false; start(); });
	carousel.addEventListener('focusin', () => { focused = true; stop(); });
	carousel.addEventListener('focusout', () => { focused = false; start(); });
	document.addEventListener('visibilitychange', start);
	reduced.addEventListener?.('change', () => {
		if (reduced.matches) {
			show(0);
		}
		start();
	});

	start();
};

/**
 * One card height for every step (desktop, where the card sits beside the intro and is centred on it): the tallest of
 * 01 Your Details, 03 Get Quote and Pickups & Drop-offs as it first opens sets the height, and a shorter step gets the
 * difference as space above its buttons (--ggt-step-pad, _hero.scss), so the buttons stay put. Pickups & Drop-offs only
 * grows the card once added drop-offs need more room than that.
 *
 * @param {HTMLFormElement} form Quote form.
 */
const equalSteps = (form) => {
	const fields = form.querySelector('.es-form__fields');
	const steps = [...form.querySelectorAll('.es-step')];

	if (!fields || steps.length < 2 || typeof ResizeObserver === 'undefined') {
		return;
	}

	const wide = window.matchMedia('(min-width: 961px)');
	const isReference = (step) => !step.querySelector('.es-field--repeater');
	const inner = (step) => step.querySelector('.es-step__inner') || step;
	const padOf = (step) => parseFloat(step.style.getPropertyValue('--ggt-step-pad')) || 0;
	// Height without the added space: switch it off, measure (forces layout), put it back.
	const natural = (step) => {
		const pad = step.style.getPropertyValue('--ggt-step-pad');
		step.style.setProperty('--ggt-step-pad', '0px');
		const height = inner(step).getBoundingClientRect().height;
		if (pad) {
			step.style.setProperty('--ggt-step-pad', pad);
		} else {
			step.style.removeProperty('--ggt-step-pad');
		}
		return height;
	};
	let reference = 0;

	fields.style.position = 'relative';

	// Hidden steps are display:none, so lay each one out off-screen (same width) just long enough to measure it. The
	// stops step counts only as it first opens (one empty pickup and drop-off): its later growth is what may grow the card.
	// It is re-measured (fonts, layout settling) until the visitor first opens it, then kept.
	let firstStops = 0;
	let stopsOpened = false;
	const measure = () => {
		reference = 0;
		let stops = 0;
		const measured = stopsOpened ? steps.filter(isReference) : steps;
		measured.forEach((step) => {
			const active = step.classList.contains('es-form-is-active');
			if (!active) {
				step.style.cssText += ';display:block;position:absolute;inset-inline:0;top:0;visibility:hidden';
			}
			const height = natural(step);
			if (isReference(step)) {
				reference = Math.max(reference, height);
			} else {
				stops = Math.max(stops, height);
			}
			if (!active) {
				['display', 'position', 'inset-inline', 'top', 'visibility'].forEach((prop) => step.style.removeProperty(prop));
			}
		});
		if (!stopsOpened) {
			firstStops = stops;
		}
		reference = Math.max(reference, firstStops);
		form.dataset.ggtStepHeight = String(Math.round(reference));
	};

	const apply = () => {
		steps.forEach((step) => {
			const active = step.classList.contains('es-form-is-active');
			if (!wide.matches || !active) {
				step.style.removeProperty('--ggt-step-pad');
				return;
			}
			const height = natural(step);
			// Content that arrives later (the Turnstile widget in 03) can make 01 or 03 taller: that becomes the height.
			// Error messages don't (they go away).
			if (isReference(step) && height > reference && !step.querySelector('.es-form-has-error')) {
				reference = height;
				form.dataset.ggtStepHeight = String(Math.round(reference));
			}
			const pad = Math.max(0, Math.round(reference - height));
			if (pad !== padOf(step)) {
				step.style.setProperty('--ggt-step-pad', `${pad}px`);
			}
		});
	};

	const refresh = () => {
		if (wide.matches) {
			measure();
		}
		apply();
	};

	// The active step changes size (errors, added drop-offs, Done/Edit): re-pad it. The step switches: re-pad.
	const resize = new ResizeObserver(() => window.requestAnimationFrame(apply));
	steps.forEach((step) => resize.observe(inner(step)));
	// A step switch or new content (the Turnstile widget lands in 03 after load; stop rows come and go): measure 01 and
	// 03 again, then pad the active step. Class changes inside a step only re-pad it.
	let current = form.querySelector('.es-step.es-form-is-active');
	let queued = 0;
	new MutationObserver((records) => {
		window.cancelAnimationFrame(queued);
		queued = window.requestAnimationFrame(() => {
			const active = form.querySelector('.es-step.es-form-is-active');
			if (active !== current || records.some((record) => record.type === 'childList')) {
				current = active;
				refresh();
				if (active && !isReference(active)) {
					stopsOpened = true;
				}
			} else {
				apply();
			}
		});
	}).observe(fields, { subtree: true, childList: true, attributes: true, attributeFilter: ['class'] });

	let frame = 0;
	window.addEventListener('resize', () => {
		window.cancelAnimationFrame(frame);
		frame = window.requestAnimationFrame(refresh);
	});
	wide.addEventListener?.('change', refresh);
	document.fonts?.ready.then(refresh);
	refresh();
};

const initQuoteCard = (card) => {
	const form = card.querySelector('form');
	const panel = card.querySelector('.ggt-hero-form__success');

	if (!form || !panel) {
		return;
	}

	const heading = panel.querySelector('h3');

	equalSteps(form);

	// Errors: the plugin's global message becomes the alert; steps: announce and focus the new step's first field,
	// or the first invalid field when a step is refused.
	form.querySelector('.es-global-msg')?.setAttribute('role', 'alert');

	const live = document.createElement('p');
	live.className = 'screen-reader-text';
	live.setAttribute('aria-live', 'polite');
	card.appendChild(live);

	const focusable = 'input:not([type="hidden"]):not([tabindex="-1"]), select:not([hidden]), textarea, .choices[tabindex="0"]';
	const firstVisible = (root) => [...root.querySelectorAll(focusable)].find((el) => el.offsetParent !== null);
	const activeStep = () => form.querySelector('.es-step.es-form-is-active');
	const steps = [...form.querySelectorAll('.es-step')];
	let lastStep = activeStep();

	card.addEventListener('esFormsAfterFormSubmitEnd', () => {
		// Let the plugin finish switching steps and writing errors first.
		window.setTimeout(() => {
			const step = activeStep();
			if (!step || card.classList.contains('is-sent')) {
				return;
			}

			const invalid = step.querySelector('.es-form-has-error');
			if (invalid) {
				firstVisible(invalid)?.focus();
			} else if (step !== lastStep) {
				const index = steps.indexOf(step);
				const label = form.querySelectorAll('.es-progress-bar__item')[index]?.textContent.trim() || '';
				live.textContent = `Step ${index + 1} of ${steps.length}${label ? `, ${label}` : ''}`;
				firstVisible(step)?.focus();
			}
			lastStep = step;
		}, 60);
	});
	const emailOut = panel.querySelector('.ggt-hero-form__email');

	// Fired by Eightshift Forms after the final step is sent (before it resets the fields), bubbling from the form.
	card.addEventListener('esFormsAfterFormSubmitSuccess', () => {
		const email = form.querySelector('input[name="email"]')?.value || '';
		if (emailOut) {
			emailOut.textContent = email || 'your inbox';
		}
		card.classList.add('is-sent');
		panel.hidden = false;
		// After the plugin's own reset (which runs right after this event and moves focus).
		window.setTimeout(() => heading?.focus(), 100);
	});

	panel.querySelector('.ggt-hero-form__again')?.addEventListener('click', () => {
		card.classList.remove('is-sent');
		panel.hidden = true;
		// The plugin already reset the fields and went back to step 1.
		form.querySelector('input[name="first_name"]')?.focus();
	});
};

export const initHeroV5 = () => {
	document.querySelectorAll('.ggt-hero-v5 .ggt-reviews').forEach(initReviews);
	document.querySelectorAll('.ggt-hero-form').forEach(initQuoteCard);
};
