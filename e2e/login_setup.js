// @ts-check
const { chromium } = require('@playwright/test');
const path = require('path');

(async () => {
  const browser = await chromium.launch({ headless: true });
  const page = await browser.newPage();
  console.log('Navigating to login page...');
  await page.goto('http://localhost/CURTISS/Kandy%20Kids/POS/login');
  await page.fill('input[name="username"]', 'playwright_admin');
  await page.fill('input[name="password"]', 'Playwright123!');
  await page.click('button[type="submit"]');

  await page.waitForTimeout(1500);
  if (page.url().includes('select_branch')) {
    console.log('Selecting branch...');
    const branchBtn = page.locator('button[name="branch_id"]').first();
    await branchBtn.click();
    await page.waitForTimeout(1500);
  }

  const authPath = path.join(__dirname, 'auth.json');
  await page.context().storageState({ path: authPath });
  console.log('AUTH_SUCCESS: Saved state to ' + authPath);
  await browser.close();
})();
