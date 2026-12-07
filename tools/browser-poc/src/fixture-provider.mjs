export const fixtureProvider = Object.freeze({
	id: "fixture-only",
	async capture(request) {
		return {
			captureKind: "fixture",
			providerId: this.id,
			requestedUrl: request.url,
			finalUrl: request.url,
			viewport: request.viewport,
			statusCode: 200,
			durationMs: 1,
			pageTitle: "FORMIQ controlled fixture; no browser was launched",
			screenshot: { kind: "fixture", byteLength: 0 },
			measurements: [
				{ name: "body.background-color", value: "rgb(248, 249, 247)", source: "fixture" },
			],
		};
	},
});
