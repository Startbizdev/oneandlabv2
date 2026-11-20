// Captures QA locales du site public (http://localhost:3001), ordinateur 1440 et mobile 390.
// Usage : node scripts/qa-home-shot.mjs <dossier-sortie> <suffixe> [chemins séparés par des virgules]
import { chromium } from '@playwright/test';
const [out, suffix, pathsArg = '/'] = process.argv.slice(2);
const paths = pathsArg.split(',');
const b = await chromium.launch();
for (const [n, vp] of [['d1440', { width: 1440, height: 900 }], ['m390', { width: 390, height: 844 }]]) {
  const p = await b.newPage({ viewport: vp });
  for (const path of paths) {
    await p.goto(`http://localhost:3001${path}`, { waitUntil: 'networkidle' });
    // Fait défiler la page pour déclencher les apparitions au défilement, puis revient en haut.
    await p.evaluate(async () => {
      for (let y = 0; y < document.documentElement.scrollHeight; y += 400) { window.scrollTo({ top: y, behavior: 'instant' }); await new Promise((r) => setTimeout(r, 80)); }
      window.scrollTo({ top: 0, behavior: 'instant' });
    });
    await p.waitForTimeout(900);
    const name = path === '/' ? 'home' : path.replace(/^\//, '').replace(/\//g, '_');
    await p.screenshot({ path: `${out}/${name}-${n}-${suffix}.png`, fullPage: true });
  }
  await p.close();
}
await b.close();
