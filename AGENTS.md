# Curtiss POS - Workspace Rules & Guidelines

## 1. MANDATORY CLI TESTING
- **ALWAYS DO CLI TESTING**: After making ANY code changes or file creations, ALWAYS execute CLI tests using `run_command` in PowerShell:
  - Run syntax linting: `C:\xampp\php\php.exe -l "<filepath>"`
  - Run CLI execution test scripts when modifying core models, database logic, or APIs.
- **NEVER** claim a task is completed without clean, verified CLI output.

## 2. DATABASE & ENVIRONMENT RULES
- **Local XAMPP Only**: Test all database & application changes on local XAMPP first (`c:\xampp\htdocs\CURTISS\Kandy Kids`). Never execute mutations on live database.
- **Manual Live Output**: Always output explicit SQL queries for manual live deployment when database schema changes occur.
- **No Automated Browsing**: Do not launch automated browser testing tools. The user tests in browser manually.

## 3. DESIGN THEME & UI STANDARDS
Follow the rules in `.agents/rules/curtiss_design_rules.md` and `.agents/rules/POS_DESIGN_RULES.md` for all UI modifications:

1. **Fixed Screen Viewport & Internal Table Scrolling**:
   - Main workarea container must fit fixed viewport height: `height: calc(100vh - 110px); flex: 1; flex-direction: column; overflow: hidden;`.
   - Data table headers MUST remain sticky at the top: `position: sticky; top: 0; z-index: 10;`.
   - Only data table rows scroll inside `.prod-table-scroll` (`overflow-y: auto; flex: 1;`).

2. **Zebra Striping (Zebra Strips)**:
   - Data table rows MUST feature alternating zebra striping:
     ```css
     .prod-table tbody tr:nth-child(even) { background: rgba(248, 250, 252, 0.57); }
     .prod-table tbody tr:nth-child(odd)  { background: #ffffff; }
     .prod-table tbody tr:hover            { background: #f1f5f9 !important; }
     ```

3. **Inline Filter Controls Above Table Right Corner**:
   - Place filter dropdown controls above the table on the top-right corner.
   - Filter button controls MUST match the exact height (`34px`) & UI styling of action buttons (`.inv-btn`).
   - Attach `CurtissSearchableSelect` to filter dropdowns for real-time `Type to search...` combobox popups.

4. **Floating Bottom Navigation Realtime Search**:
   - Real-time search MUST route exclusively through `CurtissNav.enablePageSearch` in the bottom floating nav bar. No static search boxes in page body.
   - Real-time search MUST query data columns only and MUST EXCLUDE action column buttons/text (`td:not(.col-right)` or `.prod-act-btn`) so typing 'edit', 'delete', or 'restore' does not match every row.
   - Backend SQL search MUST query EVERY displayed data column, including raw numbers (`932.40`) and formatted currency strings (`LKR 932.40`). Use unique named PDO parameters (`:s1`, `:s2`, `:s3`...) to prevent PDO prepared statement collisions.

5. **Page Header Headline Only (No Subtitles)**:
   - Display main page title headline only (`<h1 class="inv-title">...</h1>`). Do NOT include subtitle taglines under headlines (`<p class="inv-subtitle">`).

6. **Pagination Row Limits**:
   - Page size dropdown options MUST be `25`, `50`, `75`, `100`, `500` with `25` as default limit.

7. **Superadmin Branch Filter Integration**:
   - All backend API endpoints and data queries MUST respect active session branch switching (`$_SESSION['branch_id'] ?? $_SESSION['active_branch_id'] ?? 1`) triggered by superadmin from the top header left branch selector.

8. **Clean Currency Cell Formatting**:
   - Do NOT repeat `LKR` prefix in data table cells when column header already states `(LKR)`. Format amounts cleanly as `932.40`.

9. **Full-Row Clickable for Details Modal (No Separate Details Button)**:
   - Do NOT render a separate `Details` button in data table action columns.
   - Make the entire table row clickable (`<tr onclick="viewDetails(id)" style="cursor: pointer;">`).
   - Stop click propagation on specific action buttons (e.g. `Reverse`) using `onclick="event.stopPropagation();"`.

10. **All Filter Dropdowns Must Be Searchable Comboboxes**:
    - ALWAYS include both `<link rel="stylesheet" href="assets/css/curtiss_select.css">` AND `<script src="assets/js/curtiss_select.js"></script>` at the top of the view file.
    - ALL filter select dropdowns MUST be enhanced with `CurtissSearchableSelect.attach(element)` on `DOMContentLoaded` to render the real-time `Type to search...` combobox popup with search input box and checkmarks.

11. **Form Double-Submit Protection & Duplicate Prevention**:
    - ALL forms MUST disable submit buttons upon form submission (`onsubmit="handleFormSubmit(this)"`) to prevent accidental duplicate entries.
    - Backend models/APIs MUST validate string uniqueness case-insensitively (`LOWER(name) = LOWER(:name)`).

12. **Clickable Status Column Trigger (Theme-Matched Active / Deactive Badge Trigger)**:
    - Data tables with a Status column MUST feature theme-matched clickable status badges (`<span class="prod-badge prod-badge-active" onclick="event.stopPropagation(); toggleStatus(id);" style="cursor: pointer;" title="Click to toggle status"><span class="dot"></span>Active</span>`).
    - Active status renders a soft green pill (`#dcfce7` bg, `#15803d` text, `#16a34a` dot) displaying `Active`.
    - Deactive status renders a soft red pill (`#fee2e2` bg, `#b91c1c` text, `#dc2626` dot) displaying `Deactive`.
    - Clicking the badge triggers fast status toggling directly from the table row without opening the edit modal.
    - Remove separate redundant "Activate / Deactivate" action text buttons from the Actions column.

13. **No Status Dropdown on Add/Create or Edit Forms (Table Row Badge Trigger Only)**:
    - Do NOT display a "Status" dropdown/selector on either Create/Add OR Edit modal forms.
    - New records default to `active` automatically upon creation.
    - Operational status (Active/Deactive) MUST be toggled exclusively via the interactive theme-matched status badge trigger in the data table row.

14. **Perfect Column Alignment (Explicit th & td Matching Alignment)**:
    - Table header cells (`th`) MUST explicitly specify `text-align: left;` to match data cells (`td`), ensuring header text and row data line up 100% straight down vertically.
    - Numeric values and action buttons MUST use `.col-right` (`text-align: right;`) on both `th` and `td`.
    - Centered elements MUST use `.col-center` (`text-align: center;`) on both `th` and `td`.

15. **Full Keyboard Navigation (Enter Key Field Focus & Save)**:
    - ALL forms MUST support seamless keyboard operation.
    - Pressing `Enter` inside an input/select field MUST automatically advance focus to the next visible field in the form.
    - If the current field is the final input or on single-input forms, pressing `Enter` submits/saves the form directly.

16. **Mandatory Audit Logging (`Audit::log`)**:
    - EVERY mutation and system operation (create, update, delete, status toggle, posting, reversal, stock change) MUST capture audit records in `audit_logs` using `Audit::log($action, $module, $recordId, $oldValues, $newValues)`.
    - Audit logs MUST record active `user_id`, `branch_id`, action event name, module, record ID, and exact JSON state payloads (`old_values` and `new_values`) for 100% security and compliance audit trails.

17. **Soft-Delete Trash Bin & Restore System (No Table Truncation)**:
    - NEVER hard-delete master data records (Brands, Categories, Products, Customers, Suppliers, etc.) from the database.
    - ALL deletions MUST use soft-deletion (`deleted_at = NOW()`), preserving historical transactions, stock movement trails, and audit logs intact.
    - Soft-deleted items MUST be moved to a dedicated **Trash Bin** view (`view=deleted`) with a **Restore** option (`deleted_at = NULL`) to safely recover records.
    - CLI test scripts MUST NEVER execute `TRUNCATE` operations on database tables, preventing deletion of user-added records. All CLI tests MUST use isolated test records and clean up only their specific test IDs.

18. **Red Delete & Trash Bin Styling**:
    - Delete action buttons and Trash Bin navigation buttons MUST ALWAYS feature soft red styling (`color: #dc2626; background: #fef2f2; border-color: #fca5a5;`). Action buttons in table rows (`.prod-act-delete`) and header navigation pills must clearly signal destructive/trash operations in theme-matched red.

19. **Floating Top Header Bar Top Right Action Controls (No Duplicate Buttons)**:
    - Primary page action buttons (e.g. `+ Add New Brand`, `+ Add New Category`) and `Trash Bin` navigation buttons MUST be rendered EXCLUSIVELY in the floating top header bar top right corner container (`#curtiss-floating-header-right` at `position: fixed; top: 16px; right: 20px; z-index: 1050;`).
    - Do NOT render duplicate action buttons or secondary header buttons inside the page body headline panel (`.prod-header`). Page body header panel contains headline title only (`<h1 class="prod-title">...</h1>`).

20. **Inline Searchable Combobox Quick-Creation System (`data-create-type`)**:
    - All master data select dropdowns (Brand, Category, Supplier, etc.) MUST use `CurtissSearchableSelect` with dynamic inline quick-creation (`data-create-type="brand"`, `data-create-type="category"`, `data-create-type="supplier"`).
    - Typing a search query that does not match an existing option MUST render an inline item `+ Create "[query]"` at the bottom of the combobox list.
    - Selecting `+ Create "[query]"` via click or `Enter` key automatically issues an AJAX request (`api/quick_create.php`), creates the record in DB, appends it to the select options, and selects it without opening secondary modal forms or redundant `+` buttons.

21. **Quick-Created Record Review System for Multi-Field Entities**:
    - Quick-created records for entities with detailed profiles (such as Suppliers needing phone, email, address) MUST flag records requiring profile review (e.g., missing phone/address or `needs_review`).
    - Dedicated management pages (e.g. Suppliers page `POS/suppliers.php`) MUST render a prominent top review banner if any incomplete quick-created records exist, allowing users to easily filter, review, complete missing fields, and save.

22. **Searchable Combobox Keyboard Navigation & Auto-Advancing Focus**:
    - Selecting an option in any `CurtissSearchableSelect` combobox (via click or pressing `Enter`) MUST automatically advance focus to the next visible field in the form.
    - If the next visible field is ALSO a searchable dropdown combobox (`CurtissSearchableSelect`), it MUST automatically expand the next dropdown menu and focus directly on its search input box (`searchInput.focus()`).
    - If the next visible field is a standard text/numeric input field, it MUST focus and select the text in that input field.

23. **Chart of Accounts Double-Entry Integration & Mandatory COA Transaction Verification**:
    - EVERY transaction, stock movement, opening balance, sale, return, payment, expense, adjustment, and inventory creation MUST hit the Chart of Accounts (COA) with balanced double-entry journal postings (`Debit` = `Credit`).
    - Whenever modifying core creation/mutation models (Products, GRN, Sales, Payments, Inventory Adjustments), ALWAYS verify that double-entry journal entries are created in `journal_entries` & `journal_lines` and reflected in the Chart of Accounts running balance.

24. **Standard Table Row Height & Cell Padding**:
    - ALL data tables MUST use standard 48px row height and uniform cell padding for optimal scannability and tap targets:
      - Table Rows: `height: 48px; min-height: 48px;` on `tbody tr`
      - Table Header Cells: `padding: 10px 14px; font-size: 10px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.07em; color: #64748b; position: sticky; top: 0; z-index: 10;`
      - Table Data Cells: `height: 48px; padding: 0 14px; font-size: 12.5px; color: #1e293b; vertical-align: middle; box-sizing: border-box;`

25. **Universal Payment Method & Account Routing Rules**:
    - POS Terminal Cash Sales MUST hit the Chart of Accounts (COA) under **"Cash Drawer"** (Account `1012`).
    - Payment method selectors across all payment modals (Supplier Payments, Customer Credit Collections) MUST present explicit options:
      - **Cash Drawer (POS Register)** (COA `1012`)
      - **Cash in Hand (Main Safe)** (COA `1010`)
      - **Petty Cash Account** (COA `1015`)
      - **All Active Bank Accounts** from Bank Management (formatted as `Bank Transfer: [Bank Name] - [Account Name] ([Account Number])`). Selecting a Bank Account signifies a direct **Bank Transfer**.
      - **Cheque**
      - **Gift Voucher** (where applicable)
    - Card payment option is removed from manual payment method selectors.

26. **Continuous Keyboard-First Procurement Navigation Loop (PO & GRN Panels)**:
    - On panel load, focus MUST automatically land on the Supplier/Vendor searchable combobox search input (`instance.toggleMenu(); instance.searchInput.focus();`).
    - Selecting a supplier (via click or pressing `Enter`) MUST automatically advance focus directly to the `Order Date` input field.
    - Pressing `Enter` inside `Order Date` MUST automatically advance focus to the `Expected Delivery Date` input field.
    - Pressing `Enter` inside `Expected Delivery Date` MUST automatically advance focus directly into the Catalog Product Search bar (`#catalogSearchInput`).
    - In the Catalog Search bar, typing searches in real-time; navigating with `ArrowDown` and pressing `Enter` MUST add the product to the cart table and immediately focus its **QTY** field with the current quantity pre-highlighted (`input.select()`) for instant overwrite without manual backspacing.
    - Pressing `Enter` inside the row **QTY** input MUST advance focus directly to the row **Unit Cost** input, also pre-highlighted (`input.select()`).
    - Pressing `Enter` inside the row **Unit Cost** input MUST automatically loop focus directly back to the Catalog Product Search bar (`#catalogSearchInput`), cleared and ready for the next product.
    - Pressing `Ctrl + S` from any input or field MUST save the Purchase Order / GRN directly.

27. **Matching In-Cell Badge & Action Button Heights**:
    - In-cell status badges (`.stock-badge`, `.prod-badge`) and action buttons (`.lots-act-link`, `.prod-act-btn`) within data table rows MUST feature the exact same height (`height: 28px; min-height: 28px; line-height: 26px; padding: 0 12px; border-radius: 999px;`) to maintain straight vertical alignment and harmonious visual rhythm.

---

## 4. CODE REFERENCE ARCHITECTURE FOR FUTURE UPGRADES

### A. Fixed Viewport & Zebra Table Pattern (`POS/views/journal_entries/index.php`)
```html
<div style="width: 100%; max-width: 100%; height: calc(100vh - 110px); display: flex; flex-direction: column; box-sizing: border-box; overflow: hidden; padding-bottom: 8px;">
    <!-- Page Header (Headline Only) -->
    <div class="inv-header" style="flex-shrink: 0; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; margin-bottom: 0.85rem;">
        <div>
            <div style="display: flex; align-items: center; gap: 8px;">
                <div style="width: 8px; height: 8px; border-radius: 50%; background: #0f172a;"></div>
                <h1 class="inv-title">Journal Entries</h1>
            </div>
        </div>
        <!-- Inline Filter Selects (Height: 34px) -->
        <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
            <div style="display: flex; align-items: center; gap: 6px;">
                <span style="font-size: 11px; font-weight: 800; color: #64748b; text-transform: uppercase;">Source:</span>
                <select id="filterJournalSource" onchange="applyJournalFilters()" style="height: 34px; min-height: 34px; padding: 0 14px; border-radius: 999px; font-size: 12px; font-weight: 700;">
                    <option value="">All Sources</option>
                </select>
            </div>
        </div>
    </div>

    <!-- Table Panel & Scroll -->
    <div class="prod-table-panel" style="flex: 1; min-height: 0; display: flex; flex-direction: column;">
        <div class="prod-table-scroll">
            <table class="prod-table" id="journalTable">
                <thead>...</thead>
                <tbody id="journalTableBody">...</tbody>
            </table>
        </div>
    </div>
</div>
```

### B. Universal Multi-Column PDO Search Query (`POS/core/Accounting.php`)
```php
if (!empty($filters['search'])) {
    $searchTerm = '%' . trim($filters['search']) . '%';
    $where[] = "(
        j.entry_number LIKE :s1 OR j.description LIKE :s2 OR j.source_type LIKE :s3 OR
        j.posting_status LIKE :s4 OR b.name LIKE :s5 OR u.name LIKE :s6 OR
        CAST(j.total_debit AS CHAR) LIKE :s7 OR CONCAT('LKR ', FORMAT(j.total_debit, 2)) LIKE :s8 OR
        CAST(j.total_credit AS CHAR) LIKE :s9 OR CONCAT('LKR ', FORMAT(j.total_credit, 2)) LIKE :s10
    )";
    for ($i = 1; $i <= 10; $i++) {
        $params[":s{$i}"] = $searchTerm;
    }
}
```

### C. Active Branch Session Resolution (`POS/accounting_api.php`)
```php
$branchId = (int)($_SESSION['branch_id'] ?? $_SESSION['active_branch_id'] ?? 1);
$filters = [
    'branch_id' => !empty($_GET['branch_id']) ? $_GET['branch_id'] : $branchId,
];
```

