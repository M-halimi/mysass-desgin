import assert from "node:assert/strict";
import test from "node:test";

import { validateCaptureRequest, validateCaptureResult } from "../src/capture-contract.mjs";
import { runCapture } from "../src/capture-runner.mjs";
import { fixtureProvider } from "../src/fixture-provider.mjs";

const requestInput = {
	url: "https://example.com/",
	viewport: { width: 1280, height: 800 },
	timeoutMs: 10000,
};

test("accepts a syntactically valid bounded HTTP capture request", () => {
	const request = validateCaptureRequest(requestInput);
	assert.equal(request.url, "https://example.com/");
	assert.deepEqual(request.viewport, { width: 1280, height: 800 });
	assert.equal(request.timeoutMs, 10000);
});

test("rejects non-HTTP protocols and URL credentials", () => {
	assert.throws(() => validateCaptureRequest({ ...requestInput, url: "file:///C:/Windows/win.ini" }), /HTTP or HTTPS/);
	assert.throws(() => validateCaptureRequest({ ...requestInput, url: "https://user:pass@example.com/" }), /credentials/);
});

test("rejects non-default ports", () => {
	assert.throws(() => validateCaptureRequest({ ...requestInput, url: "https://example.com:8443/" }), /default HTTP or HTTPS port/);
});

test("bounds viewport and timeout", () => {
	assert.throws(() => validateCaptureRequest({ ...requestInput, viewport: { width: 5000, height: 800 } }), /Viewport width/);
	assert.throws(() => validateCaptureRequest({ ...requestInput, timeoutMs: 60000 }), /Timeout/);
});

test("runs the fixture adapter without claiming a real screenshot", async () => {
	const result = await runCapture(fixtureProvider, requestInput);
	assert.equal(result.captureKind, "fixture");
	assert.equal(result.screenshot.byteLength, 0);
	assert.match(result.pageTitle, /no browser was launched/);
});

test("rejects a fixture that claims to contain a screenshot", () => {
	const request = validateCaptureRequest(requestInput);
	assert.throws(() => validateCaptureResult({
		captureKind: "fixture",
		providerId: "fixture-only",
		requestedUrl: request.url,
		finalUrl: request.url,
		viewport: request.viewport,
		statusCode: 200,
		durationMs: 1,
		pageTitle: "Fixture",
		screenshot: { kind: "provider-artifact", mediaType: "image/png", byteLength: 1, sha256: "0".repeat(64) },
		measurements: [],
	}, request), /must not claim to contain a real screenshot/);
});

test("requires a digest and size bound for live screenshot artifacts", () => {
	const request = validateCaptureRequest(requestInput);
	const liveResult = {
		captureKind: "live",
		providerId: "remote-provider",
		requestedUrl: request.url,
		finalUrl: request.url,
		viewport: request.viewport,
		statusCode: 200,
		durationMs: 500,
		pageTitle: "Public example",
		screenshot: { kind: "provider-artifact", artifactRef: "private://captures/01.png", mediaType: "image/png", byteLength: 1024, sha256: "a".repeat(64) },
		measurements: [{ name: "body.background-color", value: "rgb(255, 255, 255)", source: "computed-style" }],
	};
	assert.doesNotThrow(() => validateCaptureResult(liveResult, request));
	assert.throws(() => validateCaptureResult({
		...liveResult,
		screenshot: { ...liveResult.screenshot, byteLength: 20_000_000 },
	}, request), /Live results require/);
	assert.throws(() => validateCaptureResult({
		...liveResult,
		finalUrl: "https://user:pass@example.com/",
	}, request), /finalUrl must not contain credentials/);
});
