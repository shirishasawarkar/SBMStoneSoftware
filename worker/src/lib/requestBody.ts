export async function parseRequestBody(request: Request): Promise<Record<string, unknown>> {
  const ct = (request.headers.get('Content-Type') || '').toLowerCase();
  if (ct.includes('multipart/form-data') || ct.includes('application/x-www-form-urlencoded')) {
    const fd = await request.formData();
    const out: Record<string, unknown> = {};
    for (const [k, v] of fd.entries()) {
      if (typeof v === 'string') {
        out[k] = v;
      }
    }
    return out;
  }
  try {
    return (await request.json()) as Record<string, unknown>;
  } catch {
    return {};
  }
}
