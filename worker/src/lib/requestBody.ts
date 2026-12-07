export const MAX_UPLOAD_BYTES = 2 * 1024 * 1024; // 2 MB max

export interface ParsedFile {
  name: string;
  type: string;
  size: number;
  dataUri: string;
}

export interface ParsedRequest {
  fields: Record<string, unknown>;
  files: Record<string, ParsedFile>;
  fileError?: string;
}

export async function parseRequestBodyWithFiles(
  request: Request,
  maxBytes = MAX_UPLOAD_BYTES
): Promise<ParsedRequest> {
  const ct = (request.headers.get('Content-Type') || '').toLowerCase();
  const fields: Record<string, unknown> = {};
  const files: Record<string, ParsedFile> = {};

  if (ct.includes('multipart/form-data') || ct.includes('application/x-www-form-urlencoded')) {
    const fd = await request.formData();
    for (const [k, v] of fd.entries()) {
      if (typeof v === 'string') {
        fields[k] = v;
      } else if (v && typeof v === 'object' && 'arrayBuffer' in v) {
        const file = v as File;
        if (file.size <= 0) continue;
        if (file.size > maxBytes) {
          return {
            fields,
            files,
            fileError: `File "${file.name || k}" exceeds the maximum 2 MB upload limit.`,
          };
        }
        const bytes = new Uint8Array(await file.arrayBuffer());
        let bin = '';
        for (let i = 0; i < bytes.length; i++) bin += String.fromCharCode(bytes[i]);
        files[k] = {
          name: file.name || k,
          type: file.type || 'application/octet-stream',
          size: file.size,
          dataUri: `data:${file.type || 'application/octet-stream'};base64,${btoa(bin)}`,
        };
      }
    }
    return { fields, files };
  }

  try {
    const body = (await request.json()) as Record<string, unknown>;
    return { fields: body || {}, files };
  } catch {
    return { fields: {}, files };
  }
}

export async function parseRequestBody(request: Request): Promise<Record<string, unknown>> {
  const parsed = await parseRequestBodyWithFiles(request);
  return parsed.fields;
}
