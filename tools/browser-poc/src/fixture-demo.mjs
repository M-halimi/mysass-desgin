import { fixtureProvider } from "./fixture-provider.mjs";
import { runCapture } from "./capture-runner.mjs";

const result = await runCapture(fixtureProvider, {
	url: "https://example.com/",
	viewport: { width: 1280, height: 800 },
	timeoutMs: 10000,
});

console.log(JSON.stringify({
	captureKind: result.captureKind,
	providerId: result.providerId,
	pageTitle: result.pageTitle,
	screenshot: result.screenshot,
	measurements: result.measurements,
}, null, 2));
