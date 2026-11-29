import { defineConfig } from 'vite';
import { cpSync, existsSync, mkdirSync } from 'node:fs';
import { resolve } from 'node:path';

export default defineConfig({
  base: process.env.VITE_BASE_PATH || '/',
  server: { port: 5173 },
  build: { outDir: 'dist', sourcemap: false },
  plugins: [{
    name: 'local-pdfjs-resources',
    apply: 'build',
    closeBundle() {
      const target = resolve('dist/assets/pdfjs');
      mkdirSync(target, { recursive: true });
      for (const dir of ['cmaps', 'standard_fonts', 'wasm', 'iccs']) {
        const source = resolve('node_modules/pdfjs-dist', dir);
        if (existsSync(source)) cpSync(source, resolve(target, dir), { recursive: true });
      }
    }
  }]
});
