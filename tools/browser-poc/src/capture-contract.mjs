export const CAPTURE_LIMITS = Object.freeze({
	minViewportWidth: 320,
	maxViewportWidth: 1920,
	minViewportHeight: 240,
	maxViewportHeight: 2160,
	minTimeoutMs: 1000,
	maxTimeoutMs: 30000,
	maxScreenshotBytes: 10_000_000,
	maxMeasurements: 250,
	maxMeasurementValueLength: 2048,
});

function parseHttpUrl(value, name) {
	if (typeof value !== "string") {
		throw new TypeError(`${name} must be a string.`);
	}

	let url;
	try {
		url = new URL(value);
	} catch {
		throw new TypeError(`${name} must be absolute.`);
	}

	if (!new Set(["http:", "https:"]).has(url.protocol)) {
		throw new TypeError(`${name} must use HTTP or HTTPS.`);
	}
	if (url.username || url.password) {
		throw new TypeError(`${name} must not contain credentials.`);
	}

	const expectedPort = url.protocol === "http:" ? "80" : "443";
	if (url.port && url.port !== expectedPort) {
		throw new RangeError(`${name} must use the default HTTP or HTTPS port.`);
	}

	return url;
}

export function validateCaptureRequest(input) {
	if (!input || typeof input !== "object" || Array.isArray(input)) {
		throw new TypeError("Capture request must be an object.");
	}

	const url = parseHttpUrl(input.url, "Capture request URL");

	const { width, height } = input.viewport ?? {};
	if (!Number.isInteger(width)
		|| width < CAPTURE_LIMITS.minViewportWidth
		|| width > CAPTURE_LIMITS.maxViewportWidth) {
		throw new RangeError("Viewport width is outside the PoC limits.");
	}
	if (!Number.isInteger(height)
		|| height < CAPTURE_LIMITS.minViewportHeight
		|| height > CAPTURE_LIMITS.maxViewportHeight) {
		throw new RangeError("Viewport height is outside the PoC limits.");
	}

	if (!Number.isInteger(input.timeoutMs)
		|| input.timeoutMs < CAPTURE_LIMITS.minTimeoutMs
		|| input.timeoutMs > CAPTURE_LIMITS.maxTimeoutMs) {
		throw new RangeError("Timeout is outside the PoC limits.");
	}

	return Object.freeze({
		url: url.toString(),
		viewport: Object.freeze({ width, height }),
		timeoutMs: input.timeoutMs,
	});
}

export function validateCaptureResult(result, request) {
	if (!result || typeof result !== "object" || Array.isArray(result)) {
		throw new TypeError("Capture result must be an object.");
	}
	if (!request || typeof request !== "object") {
		throw new TypeError("Validated capture request is required.");
	}
	if (!new Set(["fixture", "live"]).has(result.captureKind)) {
		throw new TypeError("Capture result must identify fixture or live evidence.");
	}
	if (typeof result.providerId !== "string" || result.providerId.length < 1 || result.providerId.length > 80) {
		throw new TypeError("Capture result providerId is invalid.");
	}
	if (result.requestedUrl !== request.url) {
		throw new TypeError("Capture result request URL does not match the request.");
	}
	parseHttpUrl(result.finalUrl, "Capture result finalUrl");
	if (result.viewport?.width !== request.viewport.width
		|| result.viewport?.height !== request.viewport.height) {
		throw new TypeError("Capture result viewport does not match the request.");
	}
	if (!Number.isInteger(result.statusCode) || result.statusCode < 100 || result.statusCode > 599) {
		throw new RangeError("Capture result statusCode is invalid.");
	}
	if (!Number.isInteger(result.durationMs)
		|| result.durationMs < 0
		|| result.durationMs > request.timeoutMs) {
		throw new RangeError("Capture result duration is outside the request timeout.");
	}
	if (typeof result.pageTitle !== "string" || result.pageTitle.length > 512) {
		throw new RangeError("Capture result pageTitle is invalid or too long.");
	}
	if (!Array.isArray(result.measurements) || result.measurements.length > CAPTURE_LIMITS.maxMeasurements) {
		throw new RangeError("Capture result measurements are invalid or exceed the PoC limit.");
	}
	for (const measurement of result.measurements) {
		if (!measurement || typeof measurement.name !== "string" || measurement.name.length > 160) {
			throw new TypeError("Capture measurement name is invalid.");
		}
		if (typeof measurement.value !== "string"
			|| measurement.value.length > CAPTURE_LIMITS.maxMeasurementValueLength) {
			throw new RangeError("Capture measurement value is invalid or too long.");
		}
		if (!new Set(["fixture", "computed-style", "dom-attribute", "text-summary"]).has(measurement.source)) {
			throw new TypeError("Capture measurement source is invalid.");
		}
	}

	if (result.captureKind === "fixture") {
		if (result.screenshot?.kind !== "fixture" || result.screenshot.byteLength !== 0) {
			throw new TypeError("Fixture results must not claim to contain a real screenshot.");
		}
	} else {
		const screenshot = result.screenshot;
		if (screenshot?.kind !== "provider-artifact"
			|| screenshot.mediaType !== "image/png"
			|| typeof screenshot.artifactRef !== "string"
			|| screenshot.artifactRef.length < 1
			|| screenshot.artifactRef.length > 512
			|| !Number.isInteger(screenshot.byteLength)
			|| screenshot.byteLength < 1
			|| screenshot.byteLength > CAPTURE_LIMITS.maxScreenshotBytes
			|| !/^[a-f0-9]{64}$/i.test(screenshot.sha256 ?? "")) {
			throw new TypeError("Live results require a bounded PNG artifact with a SHA-256 digest.");
		}
	}

	return result;
}
