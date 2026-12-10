---
trigger: always_on
---

# CURTISS POS — MASTER DESIGN, TESTING & OPTIMIZATION RULES

## OBJECTIVE & SCOPE
This master rules document defines the unified, self-contained standard for testing, optimizing, securing, standardizing, and enhancing the Curtiss POS system (`c:\xampp\htdocs\CURTISS\Kandy Kids`).
All work is executed **one page/module at a time** in the local XAMPP environment without breaking or degrading existing functionality.

---

## 1. PERMANENT MODULE AUDIT & OPTIMIZATION WORKFLOW
Whenever requested to test and optimize a page or module, execute this 17-step workflow:
1. **Dependency Analysis**: Map controllers, views, APIs, models, and shared libraries involved.
2. **Rule Identification**: Extract all specific UI, database, security, and accounting rules applicable.
3. **Baseline Recording**: Inspect and record initial functional behavior, performance, and SQL queries.
4. **Functional Testing**: Test all existing features (CRUD, imports, exports, bulk actions, status transitions).
5. **UI/UX & Design Alignment**: Enforce Curtiss design system (typography, 48px rows, sticky headers, zebra stripes, floating header actions).
6. **Responsive Screen-Fit Check**: Validate width and height adaptability from 320px mobile up to 1920px+ monitors and zoom levels.
7. **Universal Floating Search Audit**: Confirm all displayed data columns (and raw/formatted currency) are searchable via `CurtissNav.enablePageSearch`.
8. **SQL & Query Optimization**: Eliminate N+1 queries, unindexed scans, replace subqueries with explicit JOINs, paginate all listings.
9. **Code & Frontend Optimization**: Optimize PHP execution, debounce search inputs, prevent race conditions and duplicate DOM listeners.
10. **Security & Authorization Audit**: Check SQL injection, XSS, CSRF, branch isolation, server-side permissions, and Special User masking.
11. **Database Integrity & Concurrency**: Validate atomic transactions, foreign keys, row locking, and append-only movement logs.
12. **Accounting & COA Reconciliation**: Verify double-entry journals, correct account numbers (1012, 1010, 1015, etc.), and ledger equality.
13. **Targeted Bug & Layout Fixes**: Repair identified bugs, missing search columns, and design defects cleanly.
14. **Mandatory CLI Verification**: Run PHP lint (`C:\xampp\php\php.exe -l`) and automated PHP test scripts.
15. **Regression Verification**: Ensure related modules and untouched features remain 100% operational.
16. **Performance Comparison**: Compare pre- and post-optimization query count and execution metrics.
17. **Deliver Comprehensive Final Report**: Produce structured report sections A through L.

---

## 2. UI/UX DESIGN STANDARDS & COMPONENT ARCHITECTURE

### Fixed Viewport & Internal Scrolling
- Main workspace container must fit viewport height: `height: calc(100vh - 110px); flex: 1; flex-direction: column; overflow: hidden;`.
- Data table scroll container must use: `.prod-table-scroll { overflow-y: auto; flex: 1; min-height: 0; }`.
- Table headers MUST remain sticky at top: `position: sticky; top: 0; z-index: 10;`.
- Data rows MUST NOT trigger full-page body scrolling.

### Standard Row Height & Cell Padding
- Table rows: `height: 48px; min-height: 48px;` on `tbody tr`.
- Header cells: `padding: 10px 14px; font-size: 10px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.07em; color: #64748b; position: sticky; top: 0; z-index: 10;`.
- Data cells: `height: 48px; padding: 0 14px; font-size: 12.5px; color: #1e293b; vertical-align: middle; box-sizing: border-box;`.
- Column Alignment: Table header (`th`) and data cell (`td`) alignments MUST match 100% vertically (left-align text, right-align numeric/monetary/action columns `.col-right`, center-align `.col-center`).

### Zebra Striping
```css
.prod-table tbody tr:nth-child(even) { background: rgba(248, 250, 252, 0.57); }
.prod-table tbody tr:nth-child(odd)  { background: #ffffff; }
.prod-table tbody tr:hover            { background: #f1f5f9 !important; }
```

### Floating Top-Right Header Actions (`#curtiss-floating-header-right`)
- Primary page action buttons (`+ Add New`, `Import`, `Export`, `Trash Bin`) MUST be mounted in `#curtiss-floating-header-right` (`position: fixed; top: 16px; right: 20px; z-index: 1050;`).
- Do NOT render duplicate action buttons inside page headline containers (`.prod-header` / `.inv-header`).
- Page headline panels contain the title headline only (`<h1 class="prod-title">...</h1>` / `<h1 class="inv-title">...</h1>`), without subtitle taglines.

### Table Row Status Badges & Interactive Toggle
- Status columns MUST use theme-matched clickable badges:
  - Active: Soft green pill (`#dcfce7` bg, `#15803d` text, `#16a34a` dot) displaying `Active`.
  - Deactive: Soft red pill (`#fee2e2` bg, `#b91c1c` text, `#dc2626` dot) displaying `Deactive`.
  - In-cell badge & action button height must match exactly: `height: 28px; min-height: 28px; line-height: 26px; padding: 0 12px; border-radius: 999px;`.
  - Clicking status badge toggles state directly with `onclick="event.stopPropagation(); toggleStatus(id);"`.
  - Do NOT provide a Status dropdown on Add/Create or Edit modal forms (new records default to Active; status changes occur via table row badge).

### Row Click for Details & Soft Delete
- Table rows open details modal/drawer via row click: `<tr onclick="viewDetails(id)" style="cursor: pointer;">`.
- Action buttons stop propagation: `onclick="event.stopPropagation();"`.
- Soft Delete only: Never hard-delete master records (`deleted_at = NOW()`).
- Delete and Trash Bin buttons MUST use soft red styling: `color: #dc2626; background: #fef2f2; border-color: #fca5a5;`.

### Pagination
- Supported page size dropdown values: `25`, `50`, `75`, `100`, `500` (Default: `25`).
- Must show accurate `"Showing X to Y of Z entries"` counter.
- Must execute server-side pagination integrated with active search, filters, and branch constraints.

### Searchable Select Comboboxes (`CurtissSearchableSelect`)
- Include `<link rel="stylesheet" href="assets/css/curtiss_select.css">` and `<script src="assets/js/curtiss_select.js"></script>`.
- Attach `CurtissSearchableSelect.attach(el)` on `DOMContentLoaded` for real-time type-to-search comboboxes.
- Support keyboard navigation: Up/Down arrow selection, `Enter` to select, `Esc` to close.
- Support dynamic quick creation with `data-create-type="brand|category|supplier"`.
- Selecting an option advances focus to the next field automatically.

### Forms & Double-Submit Protection
- Forms MUST disable submit buttons on submission (`onsubmit="handleFormSubmit(this)"`).
- Case-insensitive duplicate check on names/codes (`LOWER(name) = LOWER(:name)`).
- Full keyboard support: `Enter` moves to next input; `Enter` on last input submits.

---

## 3. RESPONSIVENESS & SCREEN-FIT RULES
- The interface must adapt cleanly to both **screen width and screen height**.
- Supported device profiles:
  - Mobile Phones (320px–480px)
  - Tablets (481px–1024px)
  - Laptops / Low-Resolution Displays (1024px–1366px, specifically 1366×768)
  - High-Res Desktops (1366px–1920px+)
  - Zoom levels: 125%, 150%, 200%
- Form actions (`Save`, `Submit`, `Cancel`) and modal action buttons must remain visible and reachable at all times without being cut off by viewport bounds.
- Use `min-height: 0`, `clamp()`, `100dvh`, and auto-scrolling containers to prevent content clipping.
- Modals must use responsive width (`max-width: 95vw`) and constrained height (`max-height: 90vh`) with internal scrollable body.

---

## 4. UNIVERSAL FLOATING SEARCH RULES
- Real-time search MUST route exclusively through the bottom floating navigation bar via `CurtissNav.enablePageSearch`.
- Remove redundant static search input boxes from page body headers.
- **Search Every Displayed Data Column**:
  - Text: names, codes, SKUs, barcodes, phones, emails, addresses, invoices, suppliers, categories, descriptions, status.
  - Numbers & Amounts: quantities, stock levels, unit prices, discounts, subtotal, totals, outstanding balances.
  - Raw and formatted currency values must match (e.g. `Rs. 12,500.00` matches `12500`, `12,500`, `12500.00`, and `Rs. 12,500.00`).
- **Exclude Action/Control Columns**:
  - Exclude buttons, edit, delete, view, print icons (`td:not(.col-right)` or specific text exclusion) so typing 'edit' or 'delete' does not falsely match all rows.
- Server-side PDO prepared queries:
  - Use unique named placeholders (`:s1`, `:s2`, `:s3`...) to prevent PDO driver placeholder collisions.
  - Query across entire dataset, maintaining branch restrictions and resetting to page 1 on search change.

---

## 5. DATABASE PERFORMANCE & SCALABILITY STANDARDS
- **Explicit JOINs over Subqueries**: Never write `WHERE id IN (SELECT ...)`. Use `INNER JOIN` or `LEFT JOIN`.
- **Eliminate N+1 Queries**: Never execute queries inside loops (`foreach`, `while`). Batch fetch data or JOIN.
- **Index Query Columns**: Verify indexes on columns used in `WHERE`, `JOIN`, `ORDER BY`, and `GROUP BY`. Output SQL for missing composite indexes.
- **Explicit Column Selection**: Avoid `SELECT *`. Select only required columns to leverage covering indexes.
- **Server-side Pagination**: Always apply `LIMIT :limit OFFSET :offset`.
- **Avoid Leading Wildcards**: Prefer prefix search `LIKE 'term%'` where possible, or optimize full searches with appropriate composite keys.

---

## 6. PHP, JAVASCRIPT & FRONTEND PERFORMANCE
- Debounce real-time search inputs (300ms).
- Ignore stale asynchronous AJAX responses to avoid race condition state overwrites.
- Keep POS barcode scanning and checkout path instantaneous.
- Never cache volatile transactional data (stock levels, ledger balances, permissions).

---

## 7. SECURITY & ACCESS CONTROL
- **SQL Injection**: 100% prepared statements using PDO.
- **XSS Prevention**: Escape all dynamic HTML output via `htmlspecialchars($val, ENT_QUOTES, 'UTF-8')`.
- **CSRF Protection**: Validate session CSRF tokens on all state-mutating requests (POST/PUT/DELETE).
- **Server-Side Enforcement**: Validate user role, branch access, and permissions on every backend API/controller call.
- **IDOR Protection**: Verify record ownership and branch matching before mutating or displaying sensitive records.
- **Special User Masking**: Mask configured percentages strictly on UI/API display layers without altering underlying accounting/stock records.
- **Audit Trails**: Capture all mutations via `Audit::log($action, $module, $recordId, $oldValues, $newValues)`.

---

## 8. DATABASE INTEGRITY & TRANSACTION SAFETY
- All financial and inventory mutations must execute inside atomic InnoDB transactions (`beginTransaction()`, `commit()`, `rollBack()`).
- Row-level locking (`FOR UPDATE`) on stock and balance queries during checkout and stock allocation.
- No unintended negative stock balances.
- Deduct stock based on exact price-lot FIFO/batch tracking.
- Stock movements recorded in an append-only ledger (`inventory_movements` / `stock_ledger`).

---

## 9. CHART OF ACCOUNTS (COA) & ACCOUNTING INTEGRITY
- Double-entry rule: Every financial transaction must produce balanced debits and credits (`Debit` = `Credit`).
- Core Account Mappings:
  - `1010`: Cash in Hand (Main Safe)
  - `1012`: Cash Drawer (POS Cashier Register)
  - `1015`: Petty Cash Account
  - Dedicated operational bank accounts from Bank Management (Direct Bank Transfer)
  - Inventory Asset, COGS, Accounts Receivable, Accounts Payable, Gift Voucher Liability.
- No orphan journals, duplicate postings, or silent rewriting of historical posted transactions. Corrections must use auditable reversal entries.

---

## 10. MULTI-BRANCH CONTEXT RESOLUTION
- Branch context resolution:
  ```php
  $branchId = (int)($_SESSION['branch_id'] ?? $_SESSION['active_branch_id'] ?? 1);
  ```
- All controllers, queries, and APIs must scope data to `$branchId` unless the user is an authorized Super Admin explicitly viewing consolidated data.

---

## 11. TESTING & CLI VERIFICATION RULES
- **Local XAMPP Only**: Never touch live servers or live databases.
- **Manual Live Output**: Always provide clean SQL migration blocks for any schema or index changes.
- **No Automated Browser Tools**: Visual interactions and browser flows are verified manually by the user.
- **Mandatory CLI Linting**:
  `C:\xampp\php\php.exe -l "<filepath>"`
- **No Table Truncations**: Test scripts must never execute `TRUNCATE`. Tests must use isolated fixtures and roll back or cleanly delete only test-specific IDs.

---

## 12. MANDATORY REPORT FORMAT (AFTER TESTING EACH MODULE)
Provide the standard report with these sections:
- **A. Module Overview**: Page tested, files and dependencies inspected.
- **B. Design Compliance**: PASS / FIXED / MISSING / PARTIAL / N/A / CONFLICT status.
- **C. Universal Search Verification**: All columns tested, monetary search, action column exclusion.
- **D. Functional Testing**: Operations verified, test counts, passed/failed/skipped.
- **E. Performance Optimization**: Query optimizations, indexes proposed, before/after metrics.
- **F. Security Audit**: Vulnerabilities identified and resolved, server-side permission checks.
- **G. Database Integrity**: Transactions, concurrency, lot tracking, soft deletes.
- **H. Accounting Audit**: COA account numbers, balanced double entries, reversals.
- **I. Files Modified**: Complete list of touched files with brief descriptions.
- **J. Approval Required**: Numbered items requiring user policy decisions.
- **K. Manual Browser Checklist**: Viewport sizes, forms, modals, dropdowns, and keyboard shortcuts to test.
- **L. Final Status**: PASS / PASS WITH WARNINGS / FAILED.
