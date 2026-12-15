const base = "/sistema-distribucion-aulica/backend/public/index.php";
export async function api(route, { periodo, body, csrf } = {}) {
	const q = new URLSearchParams({ route });
	if (periodo != null) q.set("periodo", periodo);
	const response = await fetch(`${base}?${q}`, {
		credentials: "same-origin",
		method: body === undefined ? "GET" : "POST",
		headers: {
			...(body === undefined
				? {}
				: { "Content-Type": "application/json" }),
			...(csrf ? { "X-CSRF-Token": csrf } : {}),
		},
		...(body === undefined ? {} : { body: JSON.stringify(body) }),
	});
	let json;
	try {
		json = await response.json();
	} catch {
		throw new Error(
			`Respuesta no JSON (HTTP ${response.status}). Verificá Apache y el proxy.`,
		);
	}
	if (!response.ok || !json.success) {
		const e = new Error(json.error || `HTTP ${response.status}`);
		e.status = response.status;
		throw e;
	}
	return json.data;
}
