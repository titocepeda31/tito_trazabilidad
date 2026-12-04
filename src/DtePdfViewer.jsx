import React, { useEffect, useRef, useState } from 'react';
import { createPortal } from 'react-dom';
import * as pdfjs from 'pdfjs-dist/legacy/build/pdf.mjs';
import workerUrl from 'pdfjs-dist/legacy/build/pdf.worker.min.mjs?url';

pdfjs.GlobalWorkerOptions.workerSrc = workerUrl;

export default function DtePdfViewer({ bytes, filename, onClose, onDownload, environment = 'development' }) {
  const [doc, setDoc] = useState(null);
  const [page, setPage] = useState(1);
  const [zoom, setZoom] = useState(1.5);
  const [error, setError] = useState('');
  const [loading, setLoading] = useState(true);
  const target = useRef(null);
  const dialog = useRef(null);
  const closeButton = useRef(null);
  useEffect(() => {
    const el = dialog.current;
    const previousFocus = document.activeElement;
    const previousOverflow = document.body.style.overflow;
    el.showModal();
    document.body.style.overflow = 'hidden';
    closeButton.current?.focus({preventScroll:true});
    return () => {
      if(el.open) el.close();
      document.body.style.overflow = previousOverflow;
      if(previousFocus?.isConnected) previousFocus.focus({preventScroll:true});
    };
  }, []);

  useEffect(() => {
    let active = true;
    const base = new URL(import.meta.env.BASE_URL, window.location.origin);
    const assets = new URL(import.meta.env.DEV ? 'node_modules/pdfjs-dist/' : 'assets/pdfjs/', base).href;
    const task = pdfjs.getDocument({
      data: bytes.slice(),
      cMapUrl: assets + 'cmaps/',
      cMapPacked: true,
      standardFontDataUrl: assets + 'standard_fonts/',
      wasmUrl: assets + 'wasm/',
      iccUrl: assets + 'iccs/',
      isEvalSupported: false,
      enableXfa: false,
      disableWorkerRendering: true,
      useWorkerFetch: false,
      maxImageSize: 16000000,
      canvasMaxAreaInBytes: 64000000,
    });
    task.promise.then(pdf => {
      if (active) {
        if (!pdf.numPages || pdf.numPages > 200) throw Error('Cantidad de páginas fuera del límite de vista previa.');
        setDoc(pdf);
      }
    }).catch(() => {
      if (active) { setError('No se pudo abrir el PDF. Puedes descargar el original.'); setLoading(false); }
    });
    return () => { active = false; task.destroy().catch(() => {}); };
  }, [bytes]);

  useEffect(() => {
    if (!doc) return;
    let active = true;
    let renderTask;
    const host = target.current;
    host?.replaceChildren();
    setError('');
    setLoading(true);
    async function render() {
      try {
        const pdfPage = await doc.getPage(page);
        if (!active) return;
        const natural = pdfPage.getViewport({ scale: 1 });
        const scale = Math.min(zoom, 4096 / Math.max(natural.width, natural.height),
          Math.sqrt(8000000 / (natural.width * natural.height)));
        if (!Number.isFinite(scale) || scale <= 0) throw Error('Tamaño de página inválido.');
        const viewport = pdfPage.getViewport({ scale });
        const canvas = document.createElement('canvas');
        canvas.width = Math.max(1, Math.floor(viewport.width));
        canvas.height = Math.max(1, Math.floor(viewport.height));
        canvas.style.display = 'block';
        canvas.style.margin = '0 auto';
        canvas.style.maxWidth = 'none';
        canvas.setAttribute('aria-label', 'Página ' + page + ' del PDF');
        renderTask = pdfPage.render({ canvas, viewport, annotationMode: pdfjs.AnnotationMode.DISABLE });
        await renderTask.promise;
        if (active && host) host.replaceChildren(canvas);
      } catch (e) {
        if (active && e?.name !== 'RenderingCancelledException') setError('No se pudo mostrar esta página. Descarga el original.');
      } finally {
        if (active) setLoading(false);
      }
    }
    render();
    return () => { active = false; renderTask?.cancel(); host?.replaceChildren(); };
  }, [doc, page, zoom]);

  return createPortal(<dialog data-dte-pdf ref={dialog} aria-label={environment==='production'?'Visor PDF comercial':'Visor PDF de desarrollo'} onCancel={e=>{e.preventDefault();onClose();}} onKeyDown={e=>{if(e.key==='Escape'){e.stopPropagation();e.preventDefault();onClose();}}} onClick={e=>{if(e.target===e.currentTarget){const r=e.currentTarget.getBoundingClientRect();if(e.clientX<r.left||e.clientX>r.right||e.clientY<r.top||e.clientY>r.bottom)onClose();}}} style={{position:'fixed',inset:0,margin:'auto',width:'min(1100px, 96vw)',maxWidth:'96vw',height:'min(94dvh, 1000px)',maxHeight:'94dvh',padding:0,border:'1px solid #d8e2e1',borderRadius:12,background:'#fff',color:'#142b36',boxShadow:'0 20px 70px #0004',overflow:'hidden'}}>
    <style>{'dialog[data-dte-pdf]::backdrop{background:rgba(12,25,36,.62)}'}</style>
    <section className="formstack" style={{boxSizing:'border-box',height:'100%',display:'flex',flexDirection:'column',gap:10,padding:16,minHeight:0}} >
    <div style={{display:'flex',flexWrap:'wrap',gap:8,alignItems:'center',justifyContent:'space-between'}}>
      <strong>Vista previa PDF · {environment==='production'?'Documento comercial':'No tributario'}</strong>
      <button ref={closeButton} type="button" className="ghost" onClick={onClose} aria-label="Cerrar visor PDF">× Cerrar visor</button>
    </div>
    <p className="helper" style={{overflowWrap:'anywhere'}}>{filename}</p>
    <div style={{display:'flex',flexWrap:'wrap',gap:8,alignItems:'center'}}>
      <button type="button" className="ghost" disabled={!doc || page<=1} onClick={()=>setPage(p=>p-1)}>Anterior</button>
      <span>Página {page} de {doc?.numPages || '—'}</span>
      <button type="button" className="ghost" disabled={!doc || page>=doc.numPages} onClick={()=>setPage(p=>p+1)}>Siguiente</button>
      <button type="button" className="ghost" disabled={!doc || zoom<=0.75} onClick={()=>setZoom(z=>Math.max(.75,z-.25))}>− Zoom</button>
      <button type="button" className="ghost" disabled={!doc || zoom>=3} onClick={()=>setZoom(z=>Math.min(3,z+.25))}>+ Zoom</button>
      <button type="button" className="ghost" disabled={!doc} onClick={()=>setZoom(1)}>100%</button>
      <button type="button" className="ghost" onClick={onDownload}>Descargar original</button>
    </div>
    {loading && <p role="status">Cargando página…</p>}
    {error && <p role="alert" className="warning-box">{error}</p>}
    <div ref={target} style={{overflow:'auto',flex:'1 1 0',minHeight:0,maxWidth:'100%',background:'#e5e7eb',borderRadius:8}}/>
    <p className="helper">Vista de lectura. Para imprimir utiliza el PDF original descargado. No acredita aceptación SII.</p>
  </section></dialog>,document.body);
}
