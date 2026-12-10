# Curtiss POS - UI/UX Design System & Redesign Rules

> **MANDATORY**: Refer to and enforce these design rules on EVERY page redesign, component update, or new feature in Curtiss POS.

---

## 1. Top-Right Fixed Floating Action Header (`#curtiss-floating-header-right`)
- **Rule**: Action buttons (e.g., `Filter`, `+ Add New ...`, `Import CSV`, `Export CSV`, `Back to ...`) MUST be positioned in a fixed top-right floating pill bubble container.
- **Filter Button Placement**: Filter buttons or filter toggle buttons MUST sit in this top-right floating header, NOT in the page body.
- **HTML Container**:
  ```html
  <div id="curtiss-floating-header-right" style="position: fixed; top: 16px; right: 20px; z-index: 1050; display: flex; align-items: center; gap: 8px;">
      <!-- Filter Button & Actions -->
  </div>
  ```
- **Button Variants**:
  - **Primary Action**: Dark pill button (`background: #0f172a; border-radius: 9999px; color: #fff; font-weight: 700; font-size: 12px; padding: 8px 16px; box-shadow: 0 2px 12px rgba(15,23,42,0.2);`).
  - **Secondary / Ghost / Filter Action**: Glassmorphism pill button (`background: rgba(255,255,255,0.9); border: 1px solid rgba(226,232,240,0.9); border-radius: 9999px; color: #0f172a; font-weight: 700; font-size: 12px; padding: 8px 16px;`).

---

## 2. Curtiss Floating Glassmorphism Theme
- **Rule**: Card containers, main panels, forms, and modals MUST use the Curtiss glassmorphism theme.
- **CSS Spec**:
  ```css
  background: rgba(255, 255, 255, 0.94);
  backdrop-filter: blur(16px);
  -webkit-backdrop-filter: blur(16px);
  border: 1px solid rgba(226, 232, 240, 0.9);
  border-radius: 16px; /* 18px for main cards */
  box-shadow: 0 10px 30px -5px rgba(0, 0, 0, 0.05), 0 4px 12px -2px rgba(0, 0, 0, 0.03);
  ```

---

## 3. Realtime Search in Floating Bottom Nav Bar (MANDATORY)
- **Rule**: DO NOT place static search inputs/cards in the main body content. Search MUST be integrated into the floating bottom navigation bar search icon bubble using `CurtissNav`.
- **JavaScript Hook**:
  ```javascript
  function registerBottomSearch() {
      if (window.CurtissNav && window.CurtissNav.enablePageSearch) {
          window.CurtissNav.enablePageSearch({
              placeholder: 'Search page records...',
              onSearch: function(query) {
                  filterTableRealtime(query);
              }
          });
      } else {
          setTimeout(registerBottomSearch, 40);
      }
  }
  registerBottomSearch();
  ```
- **Search Behavior**: Tapping the search icon bubble on the bottom navigation bar expands into a search bar. Typing filters table rows real-time.

---

## 4. Searchable Select Dropdowns (`CurtissSearchableSelect`)
- **Rule**: ALL selection dropdowns (Brand, Category, Supplier, etc.) MUST be converted into real-time searchable combobox fields using `CurtissSearchableSelect.attach(selectElement)`.
- **Keyboard Navigation (MANDATORY)**:
  - `ArrowDown` / `ArrowUp`: Navigate through visible dropdown options with active highlight styling (`.c-select-option.highlighted`).
  - Auto-scroll: Smoothly scroll highlighted item into view (`scrollIntoView({ block: 'nearest' })`).
  - `Enter`: Select the currently highlighted option, sync underlying `<select>`, fire `change` events, and close menu.
  - `Escape`: Close dropdown menu.
- **Quick Add (`+`) Buttons**:
  - Include a small dark `+` button (`.quick-add-btn`) next to selection dropdowns.
  - Clicking opens a Quick Add glassmorphism modal, calling `api/quick_create.php` via AJAX, appending the new item to the dropdown, and selecting it instantly without page reload.

---

## 5. Table Layout & Status Badges
- **Table Container**: `.prod-table-panel` with overflow scroll container.
- **Table Headers**: Uppercase, bold typography (`font-size: 10px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.07em; color: #64748b; background: #f8fafc`).
- **Status Badges**:
  - `Active`: `<span class="prod-badge prod-badge-active"><span class="dot"></span>Active</span>`
  - `Inactive`: `<span class="prod-badge prod-badge-inactive"><span class="dot"></span>Inactive</span>`
- **Action Buttons**: Rounded pill buttons (`.prod-act-btn`) for Edit, Deactivate/Activate, and Delete.

---

## 6. Table Pagination System (MANDATORY ON ALL LISTS)
- **Rule**: EVERY data table list MUST include a bottom table pagination footer (`.prod-table-footer`).
- **Footer Elements**:
  - Left: Text info `Showing X to Y of Z entries`.
  - Right: Rows per page selector (10, 25, 50, 100) + Page Navigation buttons (`← Prev`, Page Numbers, `Next →`).
- **Sync**: Fully synchronized with bottom bar search so page counts and item ranges update live.

---

## 7. Export & Import Progress Popup Modals
- **CSV Export**: Clicking Export CSV MUST open an animated progress popup modal (`#expModal`) with progress bar and status percentage while generating and downloading the CSV asynchronously via XHR Blob.
- **CSV Import**: CSV upload/validation and batch commit MUST display an animated progress popup modal (`#impModal`).

---

## 8. Screen-Fit Form Layouts
- **Width**: Forms MUST use `width: 100%; max-width: 100%;` to fill the available main page container.
- **Height**: Balanced 3-column / 4-column grids with 44px input heights and compact paddings so all form fields fit on a single screen without vertical scrolling.

---

## 9. Clean URLs & Architecture
- All links, form actions, and redirects MUST use clean Apache rewrite URLs (e.g. `products`, `brands`, `categories`, `suppliers`, `supplier_import`, `supplier_export`) without `.php` file extensions.
- Manual testing only — do NOT use automated browser runners.

---

## 10. Top-Right Floating Header Filter Button & Modal
- **Rule**: DO NOT place large static filter cards in the main body content area. Filter controls MUST be placed in a top-right floating header action button (`Filter`) that opens an animated glass filter modal (`#filterModal`).
- **Indicator**: If active filters are applied (e.g., non-empty search, supplier, category, brand, or status parameters), display a small active indicator dot (`.filter-active-dot`) on the Filter button.
- **Modal Design**: The modal MUST feature glassmorphism styling, clean searchable select fields (`CurtissSearchableSelect`), and action buttons for `Apply Filters` and `Reset Filters`.

---

## 11. System Typography & Local Fonts (`SF Pro Display`)
- **Mandatory System Font**: `SF Pro Display` (located locally in `assets/fonts/`).
- **Font Files**:
  - `sf_pro_display_regular.ttf` (Regular 400)
  - `sf_pro_display_medium.ttf` (Medium 500)
  - `sf_pro_display_semibold.ttf` (Semibold 600)
  - `sf_pro_display_bold.ttf` (Bold 700 / ExtraBold 800)
- **CSS `@font-face` Declarations**:
  ```css
  @font-face {
      font-family: 'SF Pro Display';
      src: url('../fonts/sf_pro_display_regular.ttf') format('truetype');
      font-weight: 400;
      font-style: normal;
      font-display: swap;
  }
  @font-face {
      font-family: 'SF Pro Display';
      src: url('../fonts/sf_pro_display_medium.ttf') format('truetype');
      font-weight: 500;
      font-style: normal;
      font-display: swap;
  }
  @font-face {
      font-family: 'SF Pro Display';
      src: url('../fonts/sf_pro_display_semibold.ttf') format('truetype');
      font-weight: 600;
      font-style: normal;
      font-display: swap;
  }
  @font-face {
      font-family: 'SF Pro Display';
      src: url('../fonts/sf_pro_display_bold.ttf') format('truetype');
      font-weight: 700;
      font-style: normal;
      font-display: swap;
  }
  @font-face {
      font-family: 'SF Pro Display';
      src: url('../fonts/sf_pro_display_bold.ttf') format('truetype');
      font-weight: 800;
      font-style: normal;
      font-display: swap;
  }
  ```
- **Global CSS Fallback**:
  ```css
  font-family: 'SF Pro Display', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
  ```
- **Rule**: ALL new and redesigned screens MUST use `SF Pro Display` for consistent typography, title hierarchy, numerical data displays, and modal headers across the entire Curtiss POS system.



