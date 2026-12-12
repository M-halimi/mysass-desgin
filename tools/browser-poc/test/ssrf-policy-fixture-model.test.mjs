import assert from "node:assert/strict";
import test from "node:test";

import {
	classifyAddress,
	pinFixtureAnswers,
	validateDnsAnswers,
	validateFixturePeer,
	validateRedirect,
	validateResourceRequest,
	validateTarget,
} from "../src/ssrf-policy-fixture-model.mjs";

test("rejects representative private and reserved IPv4 fixture addresses", () => {
	for (const address of ["10.2.3.4", "172.20.0.9", "192.168.1.4", "169.254.169.254"]) {
		assert.equal(classifyAddress(address).publicCandidate, false, address);
		assert.throws(() => validateTarget(`http://${address}/`), /outside the model's allowed public ranges/);
	}
});

test("rejects IPv4 and IPv6 loopback fixture addresses", () => {
	assert.throws(() => validateTarget("http://127.0.0.1/"), /outside the model's allowed public ranges/);
	assert.throws(() => validateTarget("http://[::1]/"), /outside the model's allowed public ranges/);
});

test("rejects IPv4 and IPv6 link-local fixture addresses", () => {
	assert.throws(() => validateTarget("http://169.254.10.20/"), /outside the model's allowed public ranges/);
	assert.throws(() => validateTarget("http://[fe80::1]/"), /outside the model's allowed public ranges/);
});

test("rejects a redirect whose literal destination is private", () => {
	assert.throws(
		() => validateRedirect("https://public.example/start", "http://192.168.1.10/admin"),
		/outside the model's allowed public ranges/,
	);
});

test("rejects mixed public and private DNS fixture answers", () => {
	assert.throws(() => validateDnsAnswers(["8.8.8.8", "10.0.0.5"]), /outside the model's allowed public ranges/);
	assert.throws(
		() => validateTarget("https://mixed.example/", { dnsAnswers: ["8.8.8.8", "fd00::1"] }),
		/outside the model's allowed public ranges/,
	);
});

test("models DNS rebinding with injected answers and a pinned peer", () => {
	const pin = pinFixtureAnswers("rebind.example", ["8.8.8.8"]);
	assert.equal(validateFixturePeer(pin, "8.8.8.8"), true);
	assert.throws(() => validateDnsAnswers(["127.0.0.1"]), /outside the model's allowed public ranges/);
	assert.throws(() => validateFixturePeer(pin, "10.1.2.3"), /outside the model's allowed public ranges/);
	assert.throws(() => validateFixturePeer(pin, "1.1.1.1"), /does not match the validated DNS fixture/);
});

test("rejects invalid URL schemes and local hostnames", () => {
	for (const url of [
		"file:///etc/passwd",
		"ftp://public.example/file",
		"javascript:alert(1)",
		"data:text/plain,hello",
		"http://localhost/",
	]) {
		assert.throws(() => validateTarget(url));
	}
});

test("requires websocket schemes only for WebSocket resources", () => {
	assert.equal(validateResourceRequest("websocket", "wss://public.example/socket").resolutionRequired, true);
	assert.throws(() => validateResourceRequest("xhr", "wss://public.example/socket"), /HTTP or HTTPS/);
	assert.throws(() => validateResourceRequest("websocket", "https://public.example/socket"), /WS or WSS/);
});

test("applies the same private-destination check to common subresource classes", () => {
	for (const resourceType of ["image", "script", "stylesheet", "xhr", "fetch", "iframe", "worker"]) {
		assert.throws(
			() => validateResourceRequest(resourceType, "http://10.0.0.7/resource"),
			/outside the model's allowed public ranges/,
			resourceType,
		);
	}
	assert.throws(
		() => validateResourceRequest("websocket", "ws://[::1]/socket"),
		/outside the model's allowed public ranges/,
	);
});

test("keeps hostname DNS resolution pending unless answers are explicitly injected", () => {
	const result = validateTarget("https://public.example/");
	assert.equal(result.resolutionRequired, true);
	assert.deepEqual(result.validatedAddresses, []);
	assert.equal(validateTarget("https://public.example/", { dnsAnswers: ["8.8.8.8"] }).resolutionRequired, false);
});
