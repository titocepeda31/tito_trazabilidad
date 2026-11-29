import React, { useRef, useState } from 'react';

async function verifiedFile(request, path, attempt, kind) {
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

function saveFile(file) {
  const url = URL.createObjectURL(new Blob([file.bytes], { type: 'application/octet-stream' }));
  const a = document.createElement('a');
  try {
    a.href = url; a.download = file.filename;
    document.body.appendChild(a); a.click();
  } finally {
    a.remove();
    setTimeout(() => URL.revokeObjectURL(url), 1000);
  }
}

export default function DteSandboxFiles({ request, attempt }) {
  const [data, setData] = useState(null);
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState('');
  const [preview, setPreview] = useState(null);
  const running = useRef(false);
  const path = '/dte/sandbox/attempts/' + attempt.id + '/files';

  async function load() { setData(await request(path)); }
  async function run(fn) {
    if (running.current) return;
    running.current = true; setBusy(true); setError('');
    try { await fn(); }
    catch (e) { setError(e?.message || 'No se pudo completar la operación.'); }
    finally { running.current = false; setBusy(false); }
  }
  async function retrieve(kind) {
    if (!window.confirm('¿Recuperar ' + kind.toUpperCase() + ' exclusivamente de desarrollo? No se emite otro documento.')) return;
    const r = await request(path + '/' + kind, { method:'POST', body:{ confirmed_test_only:true } });
    if (!r.ok) throw Error('Recuperación no confirmada');
    await load();
  }
  async function download(kind) { saveFile(await verifiedFile(request, path, attempt, kind)); }
  async function openPdf() {
    const file = await verifiedFile(request, path, attempt, 'pdf');
    let Viewer;
    try { Viewer = (await import('./DtePdfViewer.jsx')).default; }
    catch { throw Error('El visor no está disponible en este navegador. Puedes descargar el PDF original.'); }
    setPreview({ ...file, Viewer });
  }

  if (attempt.status !== 'provider_confirmed') return null;
  const Viewer = preview?.Viewer;
  return <div className="formstack">
    <h4>Archivos de prueba</h4>
    <p className="helper">No tributarios. XML cotejado con datos de la prueba; PDF del proveedor, sin validación visual automática.</p>
    {error && <p role="alert" className="warning-box">{error}</p>}
    <button type="button" className="ghost" disabled={busy} onClick={()=>run(load)}>Consultar archivos guardados</button>
    {data?.enabled===false && <p>Instala SQL 059.</p>}
    {data?.enabled && ['xml','pdf'].map(kind=>{
      const f=data.files.find(x=>x.file_kind===kind);
      return <div key={kind} className="receipt-item">
        <strong>{kind.toUpperCase()}</strong>
        {f ? <>
          <p>{f.byte_size} bytes · {f.created_at}</p>
          <div style={{display:'flex',gap:8,flexWrap:'wrap'}}>
            {kind==='pdf' && <button type="button" className="primary" disabled={busy || !!preview} onClick={()=>run(openPdf)}>Visualizar PDF</button>}
            <button type="button" className="ghost" disabled={busy} onClick={()=>run(()=>download(kind))}>Descargar {kind.toUpperCase()} de prueba</button>
          </div>
        </> : <button type="button" className="ghost" disabled={busy || (kind==='pdf' && !data.files.some(x=>x.file_kind==='xml'))} onClick={()=>run(()=>retrieve(kind))}>Recuperar {kind.toUpperCase()}</button>}
      </div>;
    })}
    {busy && <p role="status">Consultando archivo…</p>}
    {preview && Viewer && <Viewer bytes={preview.bytes} filename={preview.filename} onClose={()=>setPreview(null)} onDownload={()=>run(()=>download('pdf'))}/>}
  </div>;
}
