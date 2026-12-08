import { test, expect } from './fixtures/test';
import { apiRoutePattern } from './helpers/api-route';
import { waitForHydration } from './helpers/wait-for-nuxt-ready';

for (const width of [360, 1440]) {
  for (const directory of ['infirmiers', 'laboratoires']) {
    test(`${directory}: city search opens the city page at ${width}px`, async ({ page }) => {
      await page.setViewportSize({ width, height: 900 });
      await page.route(apiRoutePattern(), route => {
        const city = new URL(route.request().url()).searchParams.get('city');
        return route.fulfill({ json: { success: true, data: [{ id: 'search', slug: 'search', name: city ? 'Résultat Lyon' : 'Tous les professionnels' }], pagination: { page: 1, pages: 1 } } });
      });
      await page.goto(`/${directory}`);
      await waitForHydration(page);
      await page.getByLabel('Dans quelle ville ?').fill('Lyon');
      await page.getByRole('button', { name: 'Rechercher les professionnels' }).click();
      // La recherche par ville ouvre la page de la ville (page indexable), avec ses professionnels.
      await expect(page).toHaveURL(new RegExp(`/${directory === 'infirmiers' ? 'infirmier' : 'laboratoire'}/ville/lyon`));
      await expect(page.getByRole('heading', { level: 1, name: /Lyon/ })).toBeVisible();
      await expect(page.getByText('Résultat Lyon', { exact: true })).toBeVisible();
      expect(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth)).toBe(true);
      await page.screenshot({ path: `test-results/directory-${directory}-${width}.png`, fullPage: true });
    });
  }

  test(`public booking: empty and filled dock at ${width}px`, async ({ page }) => {
    await page.setViewportSize({ width, height: 900 });
    await page.route(apiRoutePattern(), route => route.fulfill({ json: { success: true, data: [] } }));
    await page.goto('/rendez-vous/nouveau');
    const next = page.getByRole('button', { name: 'Continuer', exact: true });
    await expect(next).toBeDisabled();
    await page.getByRole('button', { name: 'Ajouter Prélèvement', exact: true }).click();
    await expect(next).toBeEnabled();
    const cart = page.getByRole('button', { name: /Ouvrir le détail du panier/ });
    await cart.click();
    await expect(page.getByRole('heading', { name: 'Votre soin', exact: true })).toBeVisible();
    await page.getByRole('button', { name: 'Fermer', exact: true }).first().click();
    await expect(cart).toBeFocused();
    expect((await next.boundingBox())!.height).toBeGreaterThanOrEqual(48);
    expect(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth)).toBe(true);
    await page.screenshot({ path: `test-results/public-booking-dock-${width}.png`, fullPage: true });
    await next.click();
    await expect(page.getByRole('heading', { name: 'Choix du laboratoire' })).toBeVisible();
  });
}
