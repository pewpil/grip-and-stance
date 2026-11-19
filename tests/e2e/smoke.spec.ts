import { expect, test } from '@playwright/test';

test('home responds', async ({ page }) => {
  await page.goto('/');
  await expect(page).toHaveTitle(/Grip & Stance/);
});
