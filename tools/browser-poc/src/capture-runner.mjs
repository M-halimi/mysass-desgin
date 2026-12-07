import { validateCaptureRequest, validateCaptureResult } from "./capture-contract.mjs";

export async function runCapture(provider, input) {
	const request = validateCaptureRequest(input);
	if (!provider || typeof provider.capture !== "function") {
		throw new TypeError("A provider implementing capture(request) is required.");
	}
	if (typeof provider.id !== "string" || provider.id.length < 1 || provider.id.length > 80) {
		throw new TypeError("Provider id is required and must be at most 80 characters.");
	}

	const result = await provider.capture(request);
	if (result?.providerId !== provider.id) {
		throw new TypeError("Capture result providerId does not match the provider.");
	}

	return validateCaptureResult(result, request);
}
