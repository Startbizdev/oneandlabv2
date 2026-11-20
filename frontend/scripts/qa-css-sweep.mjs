// Captures QA locales (http://localhost:3001) : chaque page statique par rôle, mobile 390 et desktop 1280.
// Usage : node scripts/qa-css-sweep.mjs <tokens.json> <dossier-sortie> [suffixe]
import { chromium } from '@playwright/test';
import fs from 'node:fs';
const [tokensPath, outDir, suffix = 'before'] = process.argv.slice(2);
const tokens = JSON.parse(fs.readFileSync(tokensPath, 'utf8'));
const routes = {
  super_admin: ['/admin', '/admin/appointments', '/admin/users', '/admin/categories', '/admin/coverage', '/admin/notifications', '/admin/abonnements', '/admin/commandes-pharmacie', '/admin/inscriptions', '/admin/reviews', '/admin/lab-brands', '/admin/logs', '/admin/dispatch', '/admin/calendar', '/admin/qr-code', '/admin/users/new', '/admin/appointments/notifications', '/profile'],
  nurse: ['/nurse', '/nurse/appointments', '/nurse/demandes', '/nurse/patients', '/nurse/tournee', '/nurse/calendar', '/nurse/soins', '/nurse/prescriptions', '/nurse/resultats', '/nurse/reviews', '/nurse/qr-code', '/nurse/abonnement', '/nurse/commandes-pharmacie', '/nurse/commandes-pharmacie/new', '/nurse/passage/new', '/nurse/patients/new', '/profile'],
  patient: ['/patient', '/patient/profile', '/patient/documents', '/patient/relatives', '/patient/resultats', '/patient/reviews', '/patient/traitements'],
  lab: ['/lab', '/lab/appointments', '/lab/patients', '/lab/preleveurs', '/lab/subaccounts', '/lab/stats', '/lab/settings', '/lab/reviews', '/lab/calendar', '/lab/abonnement', '/profile'],
  pro: ['/pro', '/pro/appointments', '/pro/patients', '/pro/prescriptions', '/pro/resultats', '/pro/commandes-pharmacie', '/pro/calendar', '/profile'],
  preleveur: ['/preleveur', '/preleveur/appointments', '/preleveur/tournee', '/preleveur/patients', '/preleveur/calendar'],
  subaccount: ['/subaccount', '/subaccount/appointments', '/subaccount/patients', '/subaccount/preleveurs'],
};
const viewports = { m390: { width: 390, height: 844 }, d1280: { width: 1280, height: 860 } };
const browser = await chromium.launch();
const done = [];
for (const [role, list] of Object.entries(routes)) {
  for (const [vpName, vp] of Object.entries(viewports)) {
    const ctx = await browser.newContext({ viewport: vp, deviceScaleFactor: 1 });
    await ctx.addInitScript(([t]) => {
      localStorage.setItem('auth_token', t);
      localStorage.setItem('oneandlab:onboarding-completed', JSON.stringify({ nurse: true, patient: true, pro: true, lab: true, subaccount: true, preleveur: true, super_admin: true }));
    }, [tokens[role].token]);
    const page = await ctx.newPage();
    for (const route of list) {
      const name = `${role}${route.replace(/\//g, '_')}-${vpName}-${suffix}.png`;
      try {
        await page.goto(`http://localhost:3001${route}`, { waitUntil: 'networkidle', timeout: 25000 });
        await page.waitForTimeout(800);
        await page.screenshot({ path: `${outDir}/${name}`, fullPage: true });
        done.push(`${name} ${page.url().replace('http://localhost:3001', '')}`);
      } catch (e) { done.push(`${name} ERREUR ${e.message.split('\n')[0]}`); }
    }
    await ctx.close();
  }
}
await browser.close();
fs.writeFileSync(`${outDir}/index-${suffix}.txt`, done.join('\n'));
console.log(done.length, 'captures');
