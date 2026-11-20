// Mesure QA locale : marge gauche/droite du contenu et débordement horizontal, par page et rôle (mobile 390).
import { chromium } from '@playwright/test';
import fs from 'node:fs';
const [tokensPath, width = '390'] = process.argv.slice(2);
const tokens = JSON.parse(fs.readFileSync(tokensPath, 'utf8'));
const routes = JSON.parse(fs.readFileSync(new URL('./qa-css-routes.json', import.meta.url), 'utf8'));
const browser = await chromium.launch();
const rows = [];
for (const [role, list] of Object.entries(routes)) {
  const ctx = await browser.newContext({ viewport: { width: Number(width), height: 844 } });
  await ctx.addInitScript(([t]) => {
    localStorage.setItem('auth_token', t);
    localStorage.setItem('oneandlab:onboarding-completed', JSON.stringify({ nurse: true, patient: true, pro: true, lab: true, subaccount: true, preleveur: true, super_admin: true }));
  }, [tokens[role].token]);
  const page = await ctx.newPage();
  for (const route of list) {
    try {
      await page.goto(`http://localhost:3001${route}`, { waitUntil: 'networkidle', timeout: 25000 });
      await page.waitForTimeout(600);
      const m = await page.evaluate(() => {
        const main = document.querySelector('.dashboard-main-scroll') || document.querySelector('main') || document.body;
        const vw = document.documentElement.clientWidth;
        const boxes = [...main.querySelectorAll('*')].filter((el) => {
          const s = getComputedStyle(el); const r = el.getBoundingClientRect();
          if (r.width < 40 || r.height < 20 || s.visibility === 'hidden') return false;
          if (el.closest('[data-bleed], .-mx-4')) return false;
          return (s.borderLeftWidth !== '0px' && s.borderLeftStyle !== 'none') || s.boxShadow !== 'none' || (s.backgroundColor !== 'rgba(0, 0, 0, 0)' && s.backgroundColor !== 'rgb(246, 248, 248)');
        }).map((el) => el.getBoundingClientRect());
        const left = boxes.length ? Math.round(Math.min(...boxes.map((r) => r.left))) : null;
        const right = boxes.length ? Math.round(vw - Math.max(...boxes.map((r) => r.right))) : null;
        const overflow = [...main.querySelectorAll('*')].filter((el) => el.getBoundingClientRect().right > vw + 1 && !el.closest('.overflow-x-auto, [class*=overflow-x-auto], table')).length;
        return { left, right, overflow, scrollX: document.documentElement.scrollWidth > vw };
      });
      rows.push(`${role.padEnd(11)} ${route.padEnd(38)} gauche=${String(m.left).padStart(4)} droite=${String(m.right).padStart(4)} débord=${m.overflow}${m.scrollX ? ' SCROLL-X' : ''}`);
    } catch (e) { rows.push(`${role} ${route} ERREUR`); }
  }
  await ctx.close();
}
await browser.close();
console.log(rows.join('\n'));
