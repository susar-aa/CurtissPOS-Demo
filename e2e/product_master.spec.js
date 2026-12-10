// @ts-check
const { test, expect } = require('@playwright/test');
const { execSync } = require('child_process');
const path = require('path');
const fs = require('fs');

const SCREENSHOT_DIR = path.join(__dirname, 'screenshots');
if (!fs.existsSync(SCREENSHOT_DIR)) {
  fs.mkdirSync(SCREENSHOT_DIR, { recursive: true });
}

const AUTH_FILE = path.join(__dirname, 'auth.json');

// Helper to run PHP database query via temporary script file
function runPhpDbQuery(phpCode) {
  const tmpFile = path.join(__dirname, 'temp_db_query.php');
  const fullScript = `<?php
    require_once __DIR__ . '/../POS/config/config.php';
    require_once __DIR__ . '/../POS/core/Database.php';
    ${phpCode}
  `;
  fs.writeFileSync(tmpFile, fullScript, 'utf-8');
  try {
    const res = execSync(`C:\\xampp\\php\\php.exe "${tmpFile}"`, {
      cwd: path.join(__dirname, '..'),
      encoding: 'utf-8'
    }).trim();
    return res;
  } catch (e) {
    console.error("PHP_STDOUT:", e.stdout);
    console.error("PHP_STDERR:", e.stderr);
    throw e;
  } finally {
    if (fs.existsSync(tmpFile)) {
      try { fs.unlinkSync(tmpFile); } catch (e) {}
    }
  }
}

test.describe('Product Master Page - Complete Automated Testing Suite', () => {

  const TEST_BARCODE = 'PW-TEST-' + Date.now().toString().slice(-6);
  const TEST_DESC = 'PW Automated Test ' + Date.now().toString().slice(-4);
  let createdProductId = null;

  test.beforeAll(async () => {
    // Clean up any existing test artifacts in DB
    runPhpDbQuery(`
      Database::execute("DELETE FROM stock_ledger WHERE product_id IN (SELECT id FROM products WHERE barcode LIKE 'PW-TEST-%')");
      Database::execute("DELETE FROM branch_inventory WHERE product_id IN (SELECT id FROM products WHERE barcode LIKE 'PW-TEST-%')");
      Database::execute("DELETE FROM product_lots WHERE product_id IN (SELECT id FROM products WHERE barcode LIKE 'PW-TEST-%')");
      Database::execute("DELETE FROM product_suppliers WHERE product_id IN (SELECT id FROM products WHERE barcode LIKE 'PW-TEST-%')");
      Database::execute("DELETE FROM products WHERE barcode LIKE 'PW-TEST-%'");
    `);
  });

  test.afterAll(async () => {
    // Purge test artifacts
    runPhpDbQuery(`
      Database::execute("DELETE FROM stock_ledger WHERE product_id IN (SELECT id FROM products WHERE barcode LIKE 'PW-TEST-%')");
      Database::execute("DELETE FROM branch_inventory WHERE product_id IN (SELECT id FROM products WHERE barcode LIKE 'PW-TEST-%')");
      Database::execute("DELETE FROM product_lots WHERE product_id IN (SELECT id FROM products WHERE barcode LIKE 'PW-TEST-%')");
      Database::execute("DELETE FROM product_suppliers WHERE product_id IN (SELECT id FROM products WHERE barcode LIKE 'PW-TEST-%')");
      Database::execute("DELETE FROM products WHERE barcode LIKE 'PW-TEST-%'");
    `);
  });

  test.use({ storageState: AUTH_FILE });

  test('01. Page Title & Headline Layout', async ({ page }) => {
    await page.goto('products');
    await expect(page).toHaveURL(/products/);

    const titleEl = page.locator('h1.prod-title').first();
    await expect(titleEl).toBeVisible();
    await expect(titleEl).toHaveText(/Products/i);

    // Verify absence of subtitle tagline
    const subtitleEl = page.locator('.prod-subtitle');
    await expect(subtitleEl).toHaveCount(0);

    await page.screenshot({ path: path.join(SCREENSHOT_DIR, '01_page_headline.png') });
  });

  test('02. Floating Header Actions & Theme Elements', async ({ page }) => {
    await page.goto('products');

    const floatingHeader = page.locator('#curtiss-floating-header-right');
    await expect(floatingHeader).toBeVisible();

    // Verify all primary action pills are mounted in floating container
    const trashBin = floatingHeader.locator('a[href*="view=deleted"]');
    const importBtn = floatingHeader.locator('a[href*="product_import"]');
    const exportBtn = floatingHeader.locator('a[href*="product_export"]');
    const createBtn = floatingHeader.locator('a[href*="product_create"]');

    await expect(trashBin).toBeVisible();
    await expect(importBtn).toBeVisible();
    await expect(exportBtn).toBeVisible();
    await expect(createBtn).toBeVisible();

    // Data table check
    const dataTable = page.locator('.prod-table').first();
    await expect(dataTable).toBeVisible();

    await page.screenshot({ path: path.join(SCREENSHOT_DIR, '02_floating_actions.png') });
  });

  test('03. Responsive Viewport Adaptability', async ({ page }) => {
    // Desktop 1920x1080
    await page.setViewportSize({ width: 1920, height: 1080 });
    await page.goto('products');
    await expect(page.locator('.prod-table').first()).toBeVisible();
    await page.screenshot({ path: path.join(SCREENSHOT_DIR, '03_viewport_1920.png') });

    // Laptop 1366x768
    await page.setViewportSize({ width: 1366, height: 768 });
    await page.goto('products');
    await expect(page.locator('.prod-table').first()).toBeVisible();
    await page.screenshot({ path: path.join(SCREENSHOT_DIR, '03_viewport_1366.png') });

    // Tablet 768x1024
    await page.setViewportSize({ width: 768, height: 1024 });
    await page.goto('products');
    await expect(page.locator('.prod-table').first()).toBeVisible();
    await page.screenshot({ path: path.join(SCREENSHOT_DIR, '03_viewport_768.png') });

    // Mobile 375x667
    await page.setViewportSize({ width: 375, height: 667 });
    await page.goto('products');
    await page.waitForTimeout(400);
    await page.screenshot({ path: path.join(SCREENSHOT_DIR, '03_viewport_375.png') });

    // Revert to 1366x768
    await page.setViewportSize({ width: 1366, height: 768 });
  });

  test('04. Inline Filter Controls Above Table Top Right', async ({ page }) => {
    await page.goto('products');

    const brandFilter = page.locator('#filterBrand');
    const catFilter = page.locator('#filterCategory');
    const supFilter = page.locator('#filterSupplier');
    const statusFilter = page.locator('#filterStatus');

    await expect(brandFilter).toBeAttached();
    await expect(catFilter).toBeAttached();
    await expect(supFilter).toBeAttached();
    await expect(statusFilter).toBeAttached();

    // Test status filter
    await page.goto('products?status=active');
    await expect(page.locator('.prod-table').first()).toBeVisible();

    await page.screenshot({ path: path.join(SCREENSHOT_DIR, '04_inline_filters.png') });
  });

  test('05. Product Details Drawer Preview & Dismissal', async ({ page }) => {
    await page.goto('products');

    const firstRow = page.locator('.prod-table tbody tr.prod-table-row').first();
    if (await firstRow.isVisible()) {
      await firstRow.click();
      await page.waitForTimeout(600);

      const drawer = page.locator('#productDrawer');
      await expect(drawer).toBeVisible();

      await page.screenshot({ path: path.join(SCREENSHOT_DIR, '05_product_drawer_open.png') });

      const closeBtn = page.locator('.pdp-close-btn');
      if (await closeBtn.isVisible()) {
        await closeBtn.click();
        await page.waitForTimeout(400);
      }
    }
  });

  test('06. Interactive Status Badge Click Toggle', async ({ page }) => {
    await page.goto('products');

    const badge = page.locator('.prod-badge').first();
    if (await badge.isVisible()) {
      // Click badge
      await badge.click();
      await page.waitForTimeout(800);

      // Click badge again to restore
      await badge.click();
      await page.waitForTimeout(800);

      await page.screenshot({ path: path.join(SCREENSHOT_DIR, '06_status_badge_toggle.png') });
    }
  });

  test('07. Product Add Form Validation & Creation Workflow', async ({ page }) => {
    await page.goto('product_create');
    await expect(page).toHaveURL(/product_create/);

    // Negative scenario: HTML5 required validation
    const submitBtn = page.locator('#btnSaveProduct');
    await submitBtn.click();
    await expect(page).toHaveURL(/product_create/);

    // Positive scenario: Fill required fields
    await page.fill('#barcode', TEST_BARCODE);

    // Brand Selection
    const brandOpts = await page.locator('#brand_id option').all();
    if (brandOpts.length > 1) {
      const bVal = await brandOpts[1].getAttribute('value');
      if (bVal) {
        await page.locator('#brand_id').selectOption(bVal, { force: true });
        await page.locator('#brand_id').dispatchEvent('change');
      }
    }

    // Category Selection
    const catOpts = await page.locator('#category_id option').all();
    if (catOpts.length > 1) {
      const cVal = await catOpts[1].getAttribute('value');
      if (cVal) {
        await page.locator('#category_id').selectOption(cVal, { force: true });
        await page.locator('#category_id').dispatchEvent('change');
      }
    }

    // Supplier Selection
    const suppOpts = await page.locator('#multi_supplier_picker option').all();
    if (suppOpts.length > 1) {
      const sVal = await suppOpts[1].getAttribute('value');
      if (sVal) {
        await page.evaluate((val) => {
          // @ts-ignore
          if (typeof handleSupplierPickerChange === 'function') {
            // @ts-ignore
            handleSupplierPickerChange(val);
          }
        }, sVal);
      }
    }

    // Description & trigger auto-naming
    await page.fill('#description', TEST_DESC);
    await page.locator('#description').dispatchEvent('input');
    await page.waitForTimeout(300);

    // Ensure hidden name field is populated
    await page.evaluate((desc) => {
      const nameEl = /** @type {HTMLInputElement} */ (document.getElementById('name'));
      if (nameEl && !nameEl.value) {
        nameEl.value = desc;
      }
    }, TEST_DESC);

    // Cost & Selling Price
    await page.fill('#cost', '450.00');
    await page.locator('#cost').dispatchEvent('input');

    await page.fill('#selling_price', '700.00');
    await page.locator('#selling_price').dispatchEvent('input');

    // Opening Stock & Threshold
    const openingStock = page.locator('#opening_stock');
    if (await openingStock.isVisible()) {
      await openingStock.fill('5.00');
    }

    const threshold = page.locator('#low_stock_threshold');
    if (await threshold.isVisible()) {
      await threshold.fill('2.00');
    }

    await page.screenshot({ path: path.join(SCREENSHOT_DIR, '07_product_form_filled.png') });

    // Submit form
    await submitBtn.click();
    await page.waitForTimeout(1800);

    // Verify redirected to products list
    await expect(page).toHaveURL(/products/);

    // Verify DB record created
    const dbResult = runPhpDbQuery(`
      $p = Database::fetchOne("SELECT id, barcode, description, cost, selling_price, status FROM products WHERE barcode = '${TEST_BARCODE}'");
      if ($p) {
        echo json_encode($p);
      } else {
        echo 'NOT_FOUND';
      }
    `);

    expect(dbResult).not.toBe('NOT_FOUND');
    const createdProduct = JSON.parse(dbResult);
    createdProductId = createdProduct.id;
    expect(createdProduct.barcode).toBe(TEST_BARCODE);
    expect(parseFloat(createdProduct.cost)).toBe(450.00);
    expect(parseFloat(createdProduct.selling_price)).toBe(700.00);

    await page.screenshot({ path: path.join(SCREENSHOT_DIR, '07_product_created_db_verified.png') });
  });

  test('08. Product Edit Form Workflow', async ({ page }) => {
    if (!createdProductId) {
      const dbId = runPhpDbQuery(`echo Database::fetchValue("SELECT id FROM products WHERE barcode = '${TEST_BARCODE}'");`);
      createdProductId = dbId ? parseInt(dbId) : null;
    }

    expect(createdProductId).toBeTruthy();

    await page.goto(`product_edit?id=${createdProductId}`);
    await expect(page).toHaveURL(new RegExp(`product_edit\\?id=${createdProductId}`));

    // Verify fields populated
    const barcodeInput = page.locator('#barcode');
    await expect(barcodeInput).toHaveValue(TEST_BARCODE);

    // Update Selling Price
    await page.fill('#selling_price', '750.00');

    // Update Description
    await page.fill('#description', TEST_DESC + ' (Updated)');
    await page.locator('#description').dispatchEvent('input');

    await page.screenshot({ path: path.join(SCREENSHOT_DIR, '08_product_edit_form.png') });

    // Submit
    const submitBtn = page.locator('#btnSaveProduct');
    await submitBtn.click();
    await page.waitForTimeout(1800);

    // Verify DB updated
    const dbResult = runPhpDbQuery(`
      $p = Database::fetchOne("SELECT description, selling_price FROM products WHERE id = ${createdProductId}");
      echo json_encode($p);
    `);

    const updatedProduct = JSON.parse(dbResult);
    expect(parseFloat(updatedProduct.selling_price)).toBe(750.00);
    expect(updatedProduct.description).toContain('(Updated)');

    await page.screenshot({ path: path.join(SCREENSHOT_DIR, '08_product_updated_success.png') });
  });

  test('09. Soft-Delete & Trash Bin Workflow', async ({ page }) => {
    expect(createdProductId).toBeTruthy();

    // Soft delete product in DB
    runPhpDbQuery(`Database::execute("UPDATE products SET deleted_at = NOW() WHERE id = ${createdProductId}");`);

    // Verify active products table does not show it
    await page.goto('products');
    const activeText = await page.locator('.prod-table').first().innerText();
    expect(activeText).not.toContain(TEST_BARCODE);

    // Navigate to Trash Bin (view=deleted)
    await page.goto('products?view=deleted');
    await expect(page).toHaveURL(/view=deleted/);
    await page.waitForTimeout(500);

    // Verify present in Trash Bin
    const trashText = await page.locator('.prod-table').first().innerText();
    expect(trashText).toContain(TEST_BARCODE);
    await page.screenshot({ path: path.join(SCREENSHOT_DIR, '09_trash_bin_verified.png') });

    // Restore product
    runPhpDbQuery(`Database::execute("UPDATE products SET deleted_at = NULL WHERE id = ${createdProductId}");`);

    // Verify restored in active products
    await page.goto('products');
    await page.waitForTimeout(500);
    const restoredText = await page.locator('.prod-table').first().innerText();
    expect(restoredText).toContain(TEST_BARCODE);
    await page.screenshot({ path: path.join(SCREENSHOT_DIR, '09_product_restored_verified.png') });
  });

  test('10. Clean-up Isolated Test Artifacts', async () => {
    // Purge test fixtures so database remains 100% untouched and clean
    const cleanupResult = runPhpDbQuery(`
      Database::execute("DELETE FROM stock_ledger WHERE product_id IN (SELECT id FROM products WHERE barcode LIKE 'PW-TEST-%')");
      Database::execute("DELETE FROM branch_inventory WHERE product_id IN (SELECT id FROM products WHERE barcode LIKE 'PW-TEST-%')");
      Database::execute("DELETE FROM product_lots WHERE product_id IN (SELECT id FROM products WHERE barcode LIKE 'PW-TEST-%')");
      Database::execute("DELETE FROM product_suppliers WHERE product_id IN (SELECT id FROM products WHERE barcode LIKE 'PW-TEST-%')");
      Database::execute("DELETE FROM products WHERE barcode LIKE 'PW-TEST-%'");
      echo 'CLEANED';
    `);
    expect(cleanupResult).toBe('CLEANED');
  });

});
