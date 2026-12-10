# Curtiss POS --- Online Store Upgrade

## Master Project Plan & Initial Codebase Analysis Brief

**Project:** Kandy Kids Online Store\
**Website:** `kandykids.lk`\
**Purpose:** Master requirements, architecture direction, scope
boundaries, and first-stage instructions for Antigravity.\
**Current instruction:** Analyze the existing project and prepare an
implementation assessment. **Do not implement anything yet.**

------------------------------------------------------------------------

# 1. Mission

Upgrade the existing Curtiss POS platform with a complete e-commerce
system for Kandy Kids. The solution consists of:

1.  The existing POS system, which must continue operating unchanged.
2.  A dedicated Online Store management panel opened through a new
    button in the existing floating bottom navigation bar.
3.  A public e-commerce website at `kandykids.lk`.

Online Store is a separate business environment with independent
products, variants, prices, inventory, orders, sales, finance, reports,
settings, and website content. The public website and management panel
share the Online Store backend.

Customer identity is intentionally shared with the existing POS customer
database through verified phone numbers. This does not mean sales,
inventory, or financial records are shared.

# 2. Critical Instructions for Antigravity

## 2.1 First task: read-only analysis

Inspect the complete existing project and report:

-   Application architecture, framework, folder structure, routing,
    authentication, authorization, and database design.
-   Branch selection and branch-context mechanisms.
-   Floating bottom navigation implementation and how navigation entries
    are registered.
-   Product, category, brand, variation, inventory, stock-lot, GRN,
    stock adjustment, and stock-transfer logic.
-   Customer records, phone normalization, customer profiles, and POS
    invoice history.
-   Sales, payment, returns, cancellation, and delivery workflows.
-   Chart of Accounts, journals, bank accounts, bank transactions,
    expenses, reconciliation, and financial reporting.
-   Roles, permissions, and audit logs.
-   Image/file upload and storage.
-   API conventions, validation, transaction patterns, scheduled tasks,
    notifications, and integrations.
-   Dashboard components and calculation rules.
-   Tests, CLI verification scripts, migration practices, and deployment
    configuration.

Trace important workflows across UI, routes/controllers, services,
database, accounting, permissions, and audit layers. Do not assume a
feature exists merely because a menu item or page exists.

## 2.2 Do not implement during this first stage

-   Do not modify source code, SQL, configuration, routes, migrations,
    or database schema.
-   Do not create tables or migrations.
-   Do not refactor, rename, delete, or reorganize existing files.
-   Do not install packages or change dependencies.
-   Do not change existing POS pages, logic, APIs, queries, validations,
    reports, accounting, inventory, permissions, or workflows.
-   Do not run destructive database operations or modify production
    data.
-   Do not test by opening/running the application in a browser.
-   Read-only inspection and non-destructive CLI/source analysis are
    allowed.

If an analysis command could modify data or files, do not run it without
explicit approval.

## 2.3 Required first-stage deliverable

Create a **Codebase Analysis & Implementation Readiness Report**
containing:

1.  Verified architecture and important file paths.
2.  Relevant database tables and relationships.
3.  Existing services/workflows that can be safely reused.
4.  Existing functionality that must remain untouched.
5.  Missing functionality and required new modules.
6.  Proposed Online Store data model and isolation strategy.
7.  Proposed routes, pages, APIs, and backend boundaries.
8.  Proposed permissions and audit events.
9.  Accounting and inventory integration boundaries.
10. Risks, dependencies, assumptions, and unresolved questions.
11. Recommended implementation phases and test strategy.
12. Backup, migration, rollback, and production deployment
    considerations.

For every finding, identify the inspected file/table or label it as an
assumption. Do not invent existing functionality. Stop after delivering
the report and wait for approval.

# 3. System Boundaries and Navigation

The existing POS system must remain intact.

Add a new button to the existing floating bottom navigation bar. Tapping
it opens a dedicated Online Store management page/panel with its own
navigation, dashboard, pages, filters, settings, and data scope.

Do not turn the existing POS interface into an Online Store interface.
Do not replace or repurpose the existing branch selector. Do not simply
reuse POS pages while changing their labels.

The Online Store environment must have independent records for:

-   Product master and variants.
-   Brands and categories.
-   Online prices and inventory.
-   Orders, order items, and sales.
-   Payments, delivery, returns, cancellations, and refunds.
-   Chart of Accounts, journals, banks, reconciliation, and expenses.
-   Reports, dashboard calculations, website content, SEO, and settings.

The analysis must propose a clear technical boundary between POS and
Online Store, including server-side enforcement. Shared customer
identity is the intentional exception.

# 4. Online Product Management

Online Store has a **separate product list**. Products are created and
maintained directly inside Online Store. Physical product masters,
descriptions, prices, and inventory must not automatically synchronize
into Online Store.

## 4.1 Product fields

-   Product name.
-   Brand.
-   Main category.
-   One or more subcategories.
-   Full description.
-   Short description.
-   Multiple main product images.
-   Barcode.
-   Cost.
-   Online selling price.
-   SEO title and description, automatically suggested from product
    information but editable.
-   Status: Draft, Active, Inactive.
-   Expiry date, where applicable.

## 4.2 Categories and brands

Use two category levels: Main Category and Subcategory. A product may
belong to multiple subcategories.

Provide Shop by Category and category/subcategory browsing on the public
website.

Brands are managed separately from categories. Provide brand
creation/editing, logo/image where appropriate, active/inactive status,
product assignment, and public Shop by Brand browsing/filtering.

## 4.3 Variations

Create a separate Variation Management area.

-   Variation attributes and values are managed globally.
-   Support flexible attributes such as Color, Size, Age, Weight, Pack
    Size, and future attributes.
-   Each product selects applicable attributes and values.
-   **Automatically generate all possible combinations.**
-   Each combination is independently manageable.
-   Each variant can have its own stock, SKU, barcode, cost, selling
    price, status, and image gallery.
-   Different variants may have different prices.
-   Support a main product gallery and a separate image gallery for
    every variant.
-   Prevent duplicate combinations.
-   Allow authorized users to disable combinations that are not
    sold/available.

The analysis report must address large combination sets and edits after
historical orders. Historical order items must retain the exact variant
and price purchased.

# 5. Online Inventory and Physical-Branch Stock Transfers

Online inventory is independent from physical branch inventory. Online
products are not automatically created by importing physical products.
Physical stock may be transferred into Online Store through an explicit
workflow.

## 5.1 Transfer workflow

1.  Create a transfer and select the source physical branch.
2.  Map the source stock/product to the separately maintained Online
    product/variant.
3.  Enter quantities and required details.
4.  Approve the transfer.
5.  Dispatch the stock.
6.  Deduct stock from the source branch at dispatch.
7.  Mark quantities In Transit.
8.  Online Store confirms actual receipt.
9.  Increase Online available inventory only after receipt confirmation.
10. Record shortages, damages, rejected quantities, and reasons.

**Manager, Admin, and Super Admin all have full stock-transfer
management permission:** create, approve, dispatch, and confirm receipt.
Do not impose an approval hierarchy or restrict one of these three roles
from any transfer action.

Every action must be auditable with user, timestamp, source,
destination, quantities, status changes, and reasons.

## 5.2 Valuation and lot tracking

Preserve the actual source stock-lot cost when transferring. Do not
replace actual lot cost with a generic Online product cost. Maintain
lot-level traceability and cost history. Online COGS must use actual
lots consumed by orders, following a consistent allocation method
supported by the existing system and approved architecture.

A stock transfer is not a sale, revenue, or operating expense. The
analysis must explain how the current inventory ledger and accounting
engine can support an independent Online inventory scope.

## 5.3 Reservations

-   Reserve stock immediately when an order is placed.
-   Reservation duration: **3 days**.
-   Reservation expiry must safely release quantities when the
    applicable order/payment remains unpaid or unconfirmed.
-   Reservation and physical stock deduction are separate concepts.
-   Prevent overselling during concurrent orders using atomic
    operations/locking or an equivalent safe method.
-   Keep reservation history.
-   At fulfilment/dispatch, convert the reservation into the appropriate
    stock issue and COGS transaction.

The analysis must propose exact posting points for each order/payment
status.

# 6. Public E-commerce Website

**Domain:** `kandykids.lk`

Create a custom responsive design inspired by the shopping experience
and organization of BabyBear, CHU, and Kiddoz. Do not copy their
branding, assets, or exact design.

## 6.1 Homepage sections

All sections should be configurable by authorized Online Store staff:

1.  Main promotional banners.
2.  Shop by Category.
3.  Shop by Brand.
4.  Best Sellers.
5.  New Arrivals.
6.  Special Offers.
7.  Featured Products.
8.  Recommended Products.
9.  Mother Care.
10. Baby Care.

Support section visibility, ordering, selected content, banners, and
promotional images.

## 6.2 Shopping functionality

Plan product listing/detail pages, product search and filters,
category/brand browsing, main and variant image galleries, variant
selection, variant-specific pricing/availability, cart, checkout,
customer login, delivery addresses, order confirmation, order history,
payment status, and delivery tracking.

## 6.3 SEO and indexing

Support editable SEO metadata, clean stable URLs/slugs, canonical URLs,
XML sitemap, robots directives, structured product data where
appropriate, optimized images/alt text, and indexable
product/category/subcategory/brand pages. Handle inactive products and
URL changes appropriately.

# 7. Customer Identity, Login, and Profiles

Use the existing POS Customer database as the shared customer identity
source.

## 7.1 Phone + OTP login

Customer login is **phone number + OTP only**. Do not implement
passwords.

-   Customer enters phone number.
-   System sends OTP.
-   Customer verifies OTP to log in.
-   OTP is single-use, expires, and has rate limits/abuse protection.
-   Normalize phone numbers.
-   Do not disclose whether a phone number exists before verification.
-   When an existing POS customer verifies ownership of their phone
    number, connect the Online account to that existing customer record
    instead of creating a duplicate.

Inspect current phone uniqueness and normalization. Propose a safe
process for duplicate or malformed existing phone records.

## 7.2 Customer profile

Provide profile information, saved delivery addresses, Online order
history/details, payment status, delivery status/tracking, and permitted
cancellation actions.

The POS administration customer profile must be able to show both POS
invoices and Online orders. POS and Online financial reports must remain
separate and scoped to their own transactions.

## 7.3 Reviews

Only customers who purchased the relevant product may review/rate it.
Propose purchase verification, duplicate/spam prevention, moderation,
and review-history rules.

Wishlist and coupon systems are not required in the initial scope.

# 8. Orders and Payments

## 8.1 Order lifecycle

Baseline workflow:

1.  Customer places order.
2.  Order is created and stock is immediately reserved.
3.  COD orders are automatically approved.
4.  Bank-transfer orders await uploaded proof and admin approval.
5.  Online payment methods are verified through the relevant gateway.
6.  Authorized staff process the order.
7.  Processing/Packed.
8.  Dispatched.
9.  Delivered/Completed.

Keep complete order status history with actor, timestamp, and
reason/notes.

## 8.2 Cancellation and returns

-   Admin cancellation requires a mandatory reason.
-   Before dispatch, cancellation releases the reservation.
-   After dispatch, use a controlled recovery/return process; do not
    simply restore stock.
-   After delivery, returns are managed by admins through the
    administration system. Customer self-service returns are not
    required.
-   Classify returned stock as reusable, damaged, or otherwise
    appropriate before restoring available stock.
-   Record refunds and financial reversals correctly.
-   Never delete historical order, payment, inventory, or accounting
    records to cancel an order.

## 8.3 Bank transfer

Customers upload payment proof. Payment remains pending until admin
verification. Admin can approve or reject; rejection requires a reason
and customer notification. Securely store proof and link it to the
order/payment. An uploaded image is not proof that funds cleared.

## 8.4 Payment methods

Support:

-   Cash on Delivery.
-   Bank Transfer.
-   Credit/Debit Card.
-   Online payment gateway.
-   KOKO Payment.

Gateway provider is undecided (Sampath Bank or Commercial Bank are
possibilities). Build a provider-independent integration boundary so a
provider can be selected later.

Payment must be verified server-to-server where supported. Do not trust
only a browser success redirect.

## 8.5 Failed payments and COD

Verify gateway status before treating a payment as failed. Keep payment
attempts and gateway references. Release reservations after the
configured timeout only after confirming there is no successful payment.
Handle delayed and duplicate callbacks idempotently.

Recommended COD accounting: recognize COD collection/payment when
delivery is confirmed and money is collected/remitted, not merely when
the order is placed. Map this to the separate Online accounts and
delivery reconciliation workflow.

# 9. Delivery Management

Delivery is island-wide. **Own delivery staff are not required.**

## 9.1 Delivery charges

Provide configurable support for all three:

-   One fixed charge for every order.
-   Free delivery above a configurable minimum order value.
-   Free delivery for selected promotions, with normal charge otherwise.

Define deterministic rule priority. Save the calculated delivery charge
as an order snapshot so future setting changes do not alter historical
orders.

## 9.2 Courier integration

Courier provider(s) are not decided yet. Design a provider-independent
integration structure that can support one or more Sri Lankan courier
providers later.

Support manual shipment/tracking entry as a fallback, provider
configuration, shipment reference, tracking number/URL, status
updates/webhooks or polling where supported, delivery attempts/failure
reasons, proof of delivery where supported, and COD
collection/remittance tracking where applicable.

Do not hardcode a courier provider into order logic.

# 10. Separate Online Accounting and Finance

Online Store is a separate accounting environment with its **own Chart
of Accounts and financial records**. Do not mix Online transactions into
physical branch financial reports or use physical branch balances as
Online balances.

Plan for:

-   Separate Chart of Accounts.
-   Separate journals and ledger entries.
-   Separate bank accounts and bank transactions.
-   Separate bank reconciliation.
-   Online sales and receivables.
-   COD receivables/collections.
-   Bank-transfer clearing.
-   Card/payment gateway clearing.
-   KOKO clearing.
-   Delivery expenses.
-   Packaging expenses.
-   Advertising expenses.
-   Gateway fees.
-   Courier fees.
-   Refunds and customer liabilities.
-   Inventory and COGS.
-   Stock transfer valuation.

Online Store requires separate bank records and bank reconciliation. **A
separate cash day-closing feature is not required.**

All financial events must use balanced double-entry accounting, atomic
transactions, traceable source references, and audit history. Use
controlled reversal entries rather than deleting posted entries.

Inspect the current accounting engine and propose how to support an
independent Online COA/ledger without changing existing POS accounting
behavior.

# 11. Dashboard and Reports

The Online Store dashboard must use the **same overall dashboard UI
structure as the existing branch dashboard**, but all values must come
only from Online Store data.

Include relevant information:

-   Today's orders and sales.
-   Pending orders.
-   Orders awaiting bank-transfer approval.
-   Payment status.
-   Processing, packed, dispatched, and delivered orders.
-   Low-stock/out-of-stock products.
-   Best-selling products.
-   Sales by category and brand.
-   Revenue, discounts, delivery charges, and refunds.
-   Payment-method and order-status breakdowns.
-   Expenses and profit-related figures supported by accounting data.

Reuse existing dashboard components only where safe. Do not alter
existing dashboard calculations or branch behavior. Use
server-calculated totals and enforce Online data scope. Reports need
suitable filters, pagination, export, and permissions.

# 12. Online Store Management Modules

Plan a dedicated management panel with:

-   Online dashboard.
-   Products and variants.
-   Variation management.
-   Categories and subcategories.
-   Brands.
-   Online inventory.
-   Stock transfers.
-   Orders.
-   Payment approvals and payment attempts.
-   Shipments and tracking.
-   Returns, cancellations, and refunds.
-   Customers and reviews.
-   Online Chart of Accounts.
-   Journals and ledgers.
-   Bank accounts and transactions.
-   Bank reconciliation.
-   Online expenses.
-   Sales and financial reports.
-   Homepage and website content.
-   Banners and promotional sections.
-   SEO settings.
-   Delivery rules.
-   Payment settings.
-   Courier integration settings.
-   WhatsApp notification settings/templates.
-   Store settings.
-   User roles and permissions.
-   Audit logs.

Map each proposed module to existing code and identify what can be
reused versus what must be newly built.

# 13. Roles, Permissions, and Audit

Online roles:

-   Super Admin.
-   Admin.
-   Manager.

Permissions must be enforced by the backend, not merely by hiding menu
items.

**Confirmed stock-transfer permission:** Manager, Admin, and Super Admin
all have equal full permission to create, approve, dispatch, and confirm
receipt of stock transfers.

For other modules, propose a permission matrix. Do not assume every role
has unrestricted access to finance, user management, or system
configuration.

Audit product/variant changes, price changes, inventory adjustments, all
transfer actions, order status changes, payment approvals/rejections,
cancellations/refunds, accounting postings/reversals, bank
reconciliation, delivery-rule changes, permission changes, and website
content/SEO changes. Capture actor, action, timestamp, affected record,
and before/after values where appropriate.

# 14. WhatsApp Notifications

Plan API-based WhatsApp notifications, not manual opening of WhatsApp.

Recommended customer notifications:

-   Order placed.
-   Order confirmed/approved.
-   Payment approved/rejected.
-   Order packed.
-   Order dispatched.
-   Tracking details.
-   Delivered.
-   Cancelled/refunded.

Notify authorized administrators about new orders and important
payment/order exceptions.

Support approved templates, retries, delivery status, template
management, opt-in/compliance, and audit logs. Do not hardcode
credentials. Provider/account configuration remains to be confirmed.

# 15. Non-Functional Requirements

-   Preserve existing POS behavior.
-   Strong Online data isolation.
-   Backend-enforced permissions.
-   Secure OTP, payment, and webhook flows.
-   Safe file upload validation and access control.
-   SQL injection, XSS, and CSRF protection following project
    conventions.
-   Atomic transactions for orders, stock, and accounting.
-   Idempotency for payment callbacks and repeated requests.
-   Concurrency-safe reservations and stock deduction.
-   Server-side pagination/filtering for large datasets.
-   Responsive public website and management panel.
-   Efficient product image delivery/optimization.
-   Useful audit trails and operational logs.
-   Backup and recovery strategy.
-   Safe migrations, reversible where practical.
-   No destructive changes to existing POS data.
-   Maintainable, provider-independent payment/courier boundaries.

# 16. Testing Strategy

During analysis, propose a detailed test plan. During later approved
implementation phases, use the project's existing CLI/test conventions.

Cover at least:

**Isolation** - Online products/prices/stock do not leak into or alter
physical branches. - POS reports exclude Online transactions. - Online
reports exclude POS transactions. - Shared customer profiles can show
both histories without mixing financial totals. - Direct API access
cannot bypass Online permissions.

**Products and variants** - Multiple subcategories and brand
assignment. - Automatic combination generation. - Variant-specific
price, barcode, stock, and images. - Variant edits after historical
orders. - Duplicate barcode/SKU handling.

**Stock and transfers** - Partial/full transfers. - Source deduction at
dispatch. - In-transit quantities. - Receipt confirmation. -
Shortage/damage handling. - Lot-cost preservation. - Concurrent
reservations. - Three-day expiry. - Cancellation/release. - No
duplicated or unintended negative stock.

**Orders and payments** - COD auto-approval. - Bank proof upload and
approval/rejection. - Gateway success/failure/timeout/delayed/duplicate
callbacks. - Safe reservation expiry. - Cancellation at each stage. -
Returns/refunds. - COD collection/remittance.

**Accounting** - Balanced journals. - Separate Online COA and bank
balances. - Correct sales, receivable, clearing, fee, expense, refund,
inventory, and COGS entries. - Bank reconciliation. - No duplicate
postings. - Reversal rather than deletion.

**Website and security** - OTP expiry/reuse/rate limiting and customer
linking. - Verified-purchaser reviews. - SEO metadata/canonical URLs. -
Secure image uploads. - Authorization and customer privacy. -
Payment/courier webhook validation.

**Regression** Verify existing POS login, branch selection, products,
inventory, GRN, sales, returns, collections, supplier payments, finance,
dashboard, reports, and permissions remain unchanged.

Do not use browser testing. Use PHP linting, existing automated tests,
database/CLI verification scripts, and non-destructive integration
tests. Never run destructive tests against production.

# 17. Suggested Implementation Phases --- Planning Only

Do not start these phases until the analysis report is reviewed and
approved.

1.  Architecture and data-isolation foundation.
2.  Online administration shell, floating navigation entry, dedicated
    page, roles, and dashboard shell.
3.  Online catalog: categories, subcategories, brands, products, images,
    variation rules, and generated variants.
4.  Online inventory, lot model, physical-to-online transfers,
    valuation, and audit.
5.  Customer identity, OTP, customer linking, profiles, and saved
    addresses.
6.  Cart, checkout, delivery calculation, order creation, immediate
    reservation, and three-day expiry.
7.  Payment foundation: COD, bank proof approvals, gateway abstraction,
    and KOKO integration structure.
8.  Order operations: processing, packing, dispatch, cancellation,
    returns, and refunds.
9.  Delivery settings, manual tracking, and courier adapter foundation.
10. Separate Online accounting: COA, journals, sales, COGS, clearing,
    expenses, refunds, bank accounts, and reconciliation.
11. Public storefront: navigation, search, category/brand pages, product
    pages, cart, checkout, and customer account.
12. Website content management, homepage sections, SEO, sitemap, and
    structured data.
13. WhatsApp notifications.
14. Online dashboard and reports.
15. Security, performance, regression, backup/restore, migration
    rehearsal, deployment, and rollback.

The final sequence may change after inspecting the actual project.

# 18. Unresolved Decisions --- Do Not Guess

Identify the impact and ask for confirmation at the appropriate
implementation phase:

1.  Payment gateway provider: Sampath Bank or Commercial Bank.
2.  Courier provider(s) and API availability.
3.  OTP/SMS provider, pricing, and sender ID.
4.  Exact default delivery charge amount.
5.  Free-delivery minimum order value.
6.  Promotional free-delivery configuration and priority when rules
    overlap.
7.  Whether delivery charge varies by district/area. Island-wide
    delivery is required; area-based pricing is undecided.
8.  Exact source-to-online product/variant mapping for physical stock
    transfers into the separate Online catalog.
9.  Detailed permissions for each role outside the confirmed
    stock-transfer permissions.
10. Online bank account details and opening balances.
11. Final Online Chart of Accounts structure and account mapping.
12. WhatsApp provider/account and approved message templates.
13. Website content, branding assets, contact details, and legal policy
    text.
14. Review moderation/publication policy.
15. Exact reservation-expiry behavior for COD and bank-transfer orders
    awaiting manual approval.

Do not invent provider credentials, financial mappings, amounts, or
legal policy content.

# 19. First Antigravity Instruction --- Execute This First

Read this entire master project plan.

**Your task now is analysis and planning only. Do not write or modify
code, database schema, migrations, routes, configuration, dependencies,
or existing files.**

Inspect the existing codebase and database structure thoroughly. Trace
relevant workflows through UI, routes, APIs/controllers, services,
database tables, accounting entries, permissions, and audit logs.
Identify what can be reused, what must be isolated, what is missing, and
what could affect the live POS system.

Pay particular attention to the fact that Online Store is a separate
business environment with its own product catalog, inventory, orders,
sales, finance, Chart of Accounts, bank records, reports, and settings.
Customer identity is shared with POS through verified phone numbers. The
public website and dedicated management panel share the Online Store
backend.

The management panel must be opened through a new button in the existing
floating bottom navigation bar, but it must open a separate
page/interface. Do not modify or replace existing POS pages or
workflows.

All confirmed requirements and unresolved decisions are documented
above. Do not ask questions already answered here. Do not guess where a
decision is explicitly unresolved.

Deliver a detailed Codebase Analysis & Implementation Readiness Report
with actual file paths, table names, dependencies, proposed data
boundaries, risks, and a phased implementation plan. Clearly distinguish
verified findings from assumptions and recommendations.

**Stop after delivering the report and wait for my approval. Do not
begin implementation.**

------------------------------------------------------------------------

**End of Master Project Plan**
