/**
 * How It Works route map: enhances the server-rendered map (RouteScene.php) into the animated
 * scene. Without JavaScript the static map stays. startRouteScene / stopRouteScene let the How It
 * Works switcher (how-switch) replace a scene in place.
 */
const scenes = new WeakMap();
let sceneModule = null;

export const startRouteScene = async (el) => {
	sceneModule = sceneModule || import('./scene');
	const { RouteScene } = await sceneModule;

	if (!el.isConnected || scenes.has(el)) {
		return;
	}

	const scene = new RouteScene(el);
	scenes.set(el, scene);
	scene.init();
};

export const stopRouteScene = (el) => {
	scenes.get(el)?.destroy();
	scenes.delete(el);
};

export const initRouteScenes = async () => {
	const elements = document.querySelectorAll('.ggt-route-scene[data-map-base]');

	await Promise.all([...elements].map(startRouteScene));
};
