import { test, expect } from './fixtures/test';
import { apiRoutePattern } from './helpers/api-route';
import { waitForNuxtReady } from './helpers/wait-for-nuxt-ready';

for (const width of [360, 768]) {
  test(`public menu: focus, scroll, navigation and resize at ${width}px`, async ({ page }) => {
    await page.setViewportSize({ width, height: 640 });
    await page.route(apiRoutePattern(), route => route.fulfill({ json: { success: true, data: [] } }));
    await page.goto('/');
    await waitForNuxtReady(page);
    const trigger = page.getByRole('button', { name: 'Ouvrir le menu', exact: true });
    const dialog = page.getByRole('dialog', { name: 'Menu', exact: true });
    await trigger.click();
    await expect(dialog).toBeVisible();
    await expect(dialog.getByRole('button', { name: 'Fermer le menu', exact: true })).toBeFocused();
    expect(await page.evaluate(() => document.body.style.overflow)).toBe('hidden');
    await page.keyboard.press('Shift+Tab');
    // Native dialogs may move focus to browser chrome at the edge, never to the page behind.
    await trigger.evaluate(el => el.focus());
    await expect(trigger).not.toBeFocused();
    await page.keyboard.press('Tab');
    expect(await dialog.evaluate(el => el.contains(document.activeElement))).toBe(true);
    await page.keyboard.press('Escape');
    await expect(dialog).toBeHidden();
    await expect(trigger).toBeFocused();
    expect(await page.evaluate(() => document.body.style.overflow)).not.toBe('hidden');
    await trigger.click();
    await dialog.getByRole('button', { name: 'Professionnels', exact: true }).click();
    // En sous-rubrique, le panneau prend le nom de la rubrique.
    await page.getByRole('dialog').getByRole('link', { name: /^Laboratoires/ }).click();
    await expect(page).toHaveURL(/\/pour-les-laboratoires$/);
    await expect(dialog).toBeHidden();
    await trigger.click();
    await page.setViewportSize({ width: 1440, height: 900 });
    await expect(dialog).toBeHidden();
    expect(await page.evaluate(() => document.body.style.overflow)).not.toBe('hidden');
    const nav = page.getByRole('navigation', { name: 'Navigation principale', exact: true });
    await expect(nav.getByRole('link', { name: 'Infirmiers', exact: true })).toHaveAttribute('href', '/pour-les-infirmiers');
    await nav.getByRole('button', { name: 'Patients', exact: true }).click();
    await expect(page.getByRole('link', { name: 'Comment ça marche', exact: true }).filter({ visible: true })).toBeVisible();
  });
}
