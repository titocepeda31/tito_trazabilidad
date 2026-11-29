import test from 'node:test';
import assert from 'node:assert/strict';
import { createHash } from 'node:crypto';
import { verifiedFile } from '../src/dteSandboxFile.js';

const attempt = { id: 7, sandbox_folio: 12 };
const path = '/dte/sandbox/attempts/7/files';
function fixture(kind, body) {
  const bytes = Buffer.from(body);
  return { environment: 'development', file_kind: kind, filename: 'PRUEBA_NO_TRIBUTARIA_7_33_12.' + kind,
    byte_size: bytes.length, base64: bytes.toString('base64'), sha256: createHash('sha256').update(bytes).digest('hex') };
}
const pdf = fixture('pdf', '%PDF-1.7\n%%EOF');
const xml = fixture('xml', '<DTE/>');
test('valid PDF and XML use authenticated file route and preserve original bytes', async () => {
  for (const f of [pdf, xml]) {
    const result = await verifiedFile(async url => { assert.equal(url, path + '/' + f.file_kind); return f; }, path, attempt, f.file_kind);
    assert.equal(Buffer.from(result.bytes).toString('base64'), f.base64);
    assert.equal(result.filename, f.filename);
  }
});
test('reject wrong attempt, environment, kind, size, hash and malformed PDF', async () => {
  for (const bad of [
    {...pdf, filename: 'PRUEBA_NO_TRIBUTARIA_8_33_12.pdf'},
    {...pdf, filename: 'PRUEBA_NO_TRIBUTARIA_7_33_13.pdf'},
    {...pdf, environment:'production'},
    {...pdf, file_kind:'xml'},
    {...pdf, byte_size:pdf.byte_size+1},
    {...pdf, byte_size:2097153},
    {...pdf, sha256:'0'.repeat(64)},
    {...pdf, base64:'!'},
    fixture('pdf','not a PDF'),
  ]) await assert.rejects(verifiedFile(async()=>bad,path,attempt,'pdf'));
});
