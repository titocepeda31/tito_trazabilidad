export async function verifiedFile(request, path, attempt, kind) {
  const r = await request(path + '/' + kind);
  const expected = 'PRUEBA_NO_TRIBUTARIA_' + attempt.id + '_33_' + attempt.sandbox_folio + '.' + kind;
  if (r.environment !== 'development' || r.file_kind !== kind || r.filename !== expected ||
      !Number.isInteger(r.byte_size) || r.byte_size <= 0 || r.byte_size > 2097152 ||
      typeof r.base64 !== 'string' || r.base64.length > 2796204 ||
      !/^[a-f0-9]{64}$/.test(r.sha256)) throw Error('Archivo no reconocido.');
  const bytes = Uint8Array.from(atob(r.base64), c => c.charCodeAt(0));
  if (bytes.length !== r.byte_size) throw Error('Tamaño inconsistente.');
  if (!globalThis.crypto?.subtle) throw Error('Se requiere una conexión HTTPS segura para verificar el archivo.');
  const hash = Array.from(new Uint8Array(await crypto.subtle.digest('SHA-256', bytes)), b => b.toString(16).padStart(2, '0')).join('');
  if (hash !== r.sha256) throw Error('Huella inconsistente.');
  if (kind === 'pdf' && !/^%PDF-[12]\.[0-9]/.test(new TextDecoder().decode(bytes.subarray(0, 8)))) throw Error('PDF no reconocido.');
  return { bytes, filename: r.filename };
}

