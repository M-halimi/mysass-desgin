// Local-only policy model for fixture tests. This module never performs DNS or network I/O
// and is not an SSRF control suitable for a browser provider or production scanner.
import { isIP } from "node:net";

const IPV4_BLOCKED = [
	["0.0.0.0", 8],
	["10.0.0.0", 8],
	["100.64.0.0", 10],
	["127.0.0.0", 8],
	["169.254.0.0", 16],
	["172.16.0.0", 12],
	["192.0.0.0", 24],
	["192.0.2.0", 24],
	["192.88.99.0", 24],
	["192.168.0.0", 16],
	["198.18.0.0", 15],
	["198.51.100.0", 24],
	["203.0.113.0", 24],
	["224.0.0.0", 4],
	["240.0.0.0", 4],
].map(([base, prefix]) => ({ base: parseIpv4(base), prefix }));

const IPV6_GLOBAL_UNICAST = { base: 0x20000000000000000000000000000000n, prefix: 3 };
const IPV6_BLOCKED = [
	{ base: 0x20010000000000000000000000000000n, prefix: 23 }, // Special-purpose assignments.
	{ base: 0x20010db8000000000000000000000000n, prefix: 32 }, // Documentation range.
	{ base: 0x20020000000000000000000000000000n, prefix: 16 }, // 6to4 transition range.
	{ base: 0x3fff0000000000000000000000000000n, prefix: 20 }, // Documentation range.
];

function parseIpv4(address) {
	return address.split(".").reduce((value, octet) => (value << 8n) | BigInt(octet), 0n);
}

function ipv4Key(value) {
	return `v4:${[24n, 16n, 8n, 0n].map((shift) => Number((value >> shift) & 255n)).join(".")}`;
}

function parseIpv6(address) {
	if (address.includes("%")) {
		throw new TypeError("IPv6 zone identifiers are not allowed.");
	}

	let normalized = address.toLowerCase();
	if (normalized.includes(".")) {
		const lastColon = normalized.lastIndexOf(":");
		const ipv4 = normalized.slice(lastColon + 1);
		if (isIP(ipv4) !== 4) {
			throw new TypeError("Address is not a valid IPv6 address.");
		}
		const value = parseIpv4(ipv4);
		const high = Number((value >> 16n) & 0xffffn).toString(16);
		const low = Number(value & 0xffffn).toString(16);
		normalized = `${normalized.slice(0, lastColon)}:${high}:${low}`;
	}

	const halves = normalized.split("::");
	if (halves.length > 2) {
		throw new TypeError("Address is not a valid IPv6 address.");
	}
	const left = halves[0] ? halves[0].split(":") : [];
	const right = halves.length === 2 && halves[1] ? halves[1].split(":") : [];
	const missing = 8 - left.length - right.length;
	if ((halves.length === 1 && missing !== 0) || (halves.length === 2 && missing < 1)) {
		throw new TypeError("Address is not a valid IPv6 address.");
	}
	const groups = [...left, ...Array(missing).fill("0"), ...right];
	return groups.reduce((value, group) => (value << 16n) | BigInt(`0x${group || "0"}`), 0n);
}

function isInRange(value, { base, prefix }, bits) {
	const shift = BigInt(bits - prefix);
	return (value >> shift) === (base >> shift);
}

function normalizeAddress(address) {
	if (typeof address !== "string" || isIP(address) === 0) {
		throw new TypeError("Address must be a valid IPv4 or IPv6 literal.");
	}
	const version = isIP(address);
	if (version === 4) {
		return { version, value: parseIpv4(address), key: ipv4Key(parseIpv4(address)) };
	}
	const value = parseIpv6(address);
	return { version, value, key: `v6:${value.toString(16).padStart(32, "0")}` };
}

export function classifyAddress(address) {
	const parsed = normalizeAddress(address);
	if (parsed.version === 4) {
		const blocked = IPV4_BLOCKED.some((range) => isInRange(parsed.value, range, 32));
		return Object.freeze({ version: 4, key: parsed.key, publicCandidate: !blocked });
	}

	const global = isInRange(parsed.value, IPV6_GLOBAL_UNICAST, 128);
	const blocked = IPV6_BLOCKED.some((range) => isInRange(parsed.value, range, 128));
	return Object.freeze({ version: 6, key: parsed.key, publicCandidate: global && !blocked });
}

function assertPublicCandidate(address) {
	const classification = classifyAddress(address);
	if (!classification.publicCandidate) {
		throw new RangeError(`Address is outside the model's allowed public ranges: ${address}`);
	}
	return classification;
}

function hostnameIsLocalName(hostname) {
	const name = hostname.toLowerCase().replace(/\.$/, "");
	return name === "localhost"
		|| name.endsWith(".localhost")
		|| name.endsWith(".local")
		|| name.endsWith(".internal");
}

function parseTargetUrl(input, kind) {
	if (typeof input !== "string") {
		throw new TypeError("Target URL must be a string.");
	}
	let url;
	try {
		url = new URL(input);
	} catch {
		throw new TypeError("Target URL must be absolute and valid.");
	}

	const websocket = kind === "websocket";
	const allowedProtocols = websocket ? new Set(["ws:", "wss:"]) : new Set(["http:", "https:"]);
	if (!allowedProtocols.has(url.protocol)) {
		throw new TypeError(websocket
			? "WebSocket target must use WS or WSS."
			: "Target must use HTTP or HTTPS.");
	}
	if (url.username || url.password) {
		throw new TypeError("Target URL must not contain credentials.");
	}
	const expectedPort = url.protocol === "http:" || url.protocol === "ws:" ? "80" : "443";
	if (url.port && url.port !== expectedPort) {
		throw new RangeError("Target URL must use the default web port.");
	}

	const hostname = url.hostname.replace(/^\[|\]$/g, "").toLowerCase().replace(/\.$/, "");
	if (!hostname || hostnameIsLocalName(hostname)) {
		throw new RangeError("Target hostname is local or empty.");
	}
	return { url, hostname };
}

/**
 * Checks URL syntax and any supplied fixture DNS answers. Hostnames without injected
 * answers remain pending resolution; this function never resolves them itself.
 */
export function validateTarget(input, { kind = "navigation", dnsAnswers } = {}) {
	const { url, hostname } = parseTargetUrl(input, kind);
	const literal = isIP(hostname);
	if (literal !== 0) {
		assertPublicCandidate(hostname);
	}

	let validatedAddresses = Object.freeze([]);
	if (dnsAnswers !== undefined) {
		validatedAddresses = validateDnsAnswers(dnsAnswers);
	}
	return Object.freeze({
		url: url.toString(),
		hostname,
		resolutionRequired: literal === 0 && dnsAnswers === undefined,
		validatedAddresses,
	});
}

/** Validates an injected resolver fixture and rejects a set if any answer is unsafe. */
export function validateDnsAnswers(addresses) {
	if (!Array.isArray(addresses) || addresses.length === 0) {
		throw new TypeError("DNS fixture must contain at least one address.");
	}
	const keys = new Set();
	for (const address of addresses) {
		keys.add(assertPublicCandidate(address).key);
	}
	return Object.freeze([...keys]);
}

/** Resolves a relative redirect using only the supplied URL and fixture DNS answers. */
export function validateRedirect(currentUrl, location, { dnsAnswers } = {}) {
	if (typeof location !== "string") {
		throw new TypeError("Redirect location must be a string.");
	}
	let target;
	try {
		target = new URL(location, currentUrl);
	} catch {
		throw new TypeError("Redirect target must be valid.");
	}
	return validateTarget(target.toString(), { kind: "redirect", dnsAnswers });
}

/** Applies the same fixture policy to browser-originated resource classes. */
export function validateResourceRequest(resourceType, input, { dnsAnswers } = {}) {
	const supported = new Set([
		"image", "script", "stylesheet", "font", "iframe", "xhr", "fetch", "worker", "websocket",
	]);
	if (!supported.has(resourceType)) {
		throw new TypeError("Resource type is not supported by the policy fixture.");
	}
	return validateTarget(input, { kind: resourceType, dnsAnswers });
}

/** Creates a fixture pin from injected DNS answers; it does not open a connection. */
export function pinFixtureAnswers(hostname, addresses) {
	return Object.freeze({ hostname, addressKeys: validateDnsAnswers(addresses) });
}

/** Models a peer check after connection; it does not create or inspect a socket. */
export function validateFixturePeer(pin, peerAddress) {
	const peer = assertPublicCandidate(peerAddress);
	if (!pin || !Array.isArray(pin.addressKeys) || !pin.addressKeys.includes(peer.key)) {
		throw new RangeError("Connected peer does not match the validated DNS fixture.");
	}
	return true;
}
