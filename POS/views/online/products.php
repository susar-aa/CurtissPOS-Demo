<?php
/**
 * Curtiss POS - Online Store Catalog Management View
 * Stage 03: Complete Categories, Subcategories, Brands, Online Products & Dynamic Variant Combination Engine
 */

$csrfToken = $csrfToken ?? ($_SESSION['csrf_token'] ?? '');
$products = $products ?? [];
$totalRecords = $totalRecords ?? count($products);
$categoriesTree = $categoriesTree ?? [];
$mainCategories = $mainCategories ?? [];
$brands = $brands ?? [];
$attributes = $attributes ?? [];
?>

<div style="width: 100%; max-width: 1400px; margin: 0 auto; display: flex; flex-direction: column; gap: 20px;">

    <!-- 1. Top Section: Banner, Module Title, Stats & Action Buttons -->
    <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 16px; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 16px; padding: 20px 24px; box-shadow: 0 1px 3px rgba(15,23,42,0.04);">
        <div>
            <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 4px;">
                <span style="display: inline-flex; align-items: center; justify-content: center; width: 34px; height: 34px; border-radius: 10px; background: #0f172a; color: #ffffff;">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/><line x1="3" y1="6" x2="21" y2="6"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>
                </span>
                <h1 style="font-size: 21px; font-weight: 800; color: #0f172a; margin: 0; letter-spacing: -0.02em;">Online Catalog & Variations</h1>
                <span style="display: inline-flex; align-items: center; gap: 5px; background: #f0fdf4; color: #166534; border: 1px solid #bbf7d0; font-size: 11px; font-weight: 800; padding: 2px 10px; border-radius: 999px; text-transform: uppercase;">
                    Stage 03 Active
                </span>
            </div>
            <p style="font-size: 13px; color: #64748b; margin: 0; line-height: 1.5;">
                Manage independent online categories, brands, digital products, and dynamic multi-attribute variant combinations.
            </p>
        </div>

        <!-- Quick Top Action Buttons -->
        <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
            <button type="button" onclick="openProductModal()" class="online-action-btn btn-dark" style="cursor: pointer;">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                <span>+ New Product</span>
            </button>
            <button type="button" onclick="openCategoryModal()" class="online-action-btn btn-outline" style="cursor: pointer;">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z"></path></svg>
                <span>+ New Category</span>
            </button>
            <button type="button" onclick="openBrandModal()" class="online-action-btn btn-outline" style="cursor: pointer;">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><polygon points="12 8 8 12 12 16 16 12 12 8"></polygon></svg>
                <span>+ New Brand</span>
            </button>
            <button type="button" onclick="openAttributeModal()" class="online-action-btn btn-outline" style="cursor: pointer;">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="4" y1="21" x2="4" y2="14"></line><line x1="4" y1="10" x2="4" y2="3"></line><line x1="12" y1="21" x2="12" y2="12"></line><line x1="12" y1="8" x2="12" y2="3"></line><line x1="20" y1="21" x2="20" y2="16"></line><line x1="20" y1="12" x2="20" y2="3"></line></svg>
                <span>+ Attribute</span>
            </button>
        </div>
    </div>

    <!-- 2. Segmented Navigation Bar -->
    <div style="display: flex; gap: 8px; border-bottom: 1px solid #e2e8f0; padding-bottom: 12px; overflow-x: auto;">
        <button type="button" id="tabBtn-products" onclick="switchCatalogTab('products')" class="catalog-tab-btn active">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/><line x1="3" y1="6" x2="21" y2="6"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>
            <span>Products &amp; Variants</span>
            <span class="tab-badge" id="badge-products-count"><?= (int)$totalRecords ?></span>
        </button>
        <button type="button" id="tabBtn-categories" onclick="switchCatalogTab('categories')" class="catalog-tab-btn">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z"></path></svg>
            <span>Categories &amp; Subcategories</span>
            <span class="tab-badge"><?= count($categoriesTree) ?></span>
        </button>
        <button type="button" id="tabBtn-brands" onclick="switchCatalogTab('brands')" class="catalog-tab-btn">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><polygon points="12 8 8 12 12 16 16 12 12 8"></polygon></svg>
            <span>Brands &amp; Partners</span>
            <span class="tab-badge"><?= count($brands) ?></span>
        </button>
        <button type="button" id="tabBtn-attributes" onclick="switchCatalogTab('attributes')" class="catalog-tab-btn">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="4" y1="21" x2="4" y2="14"></line><line x1="4" y1="10" x2="4" y2="3"></line><line x1="12" y1="21" x2="12" y2="12"></line><line x1="12" y1="8" x2="12" y2="3"></line><line x1="20" y1="21" x2="20" y2="16"></line><line x1="20" y1="12" x2="20" y2="3"></line></svg>
            <span>Variation Attributes</span>
            <span class="tab-badge"><?= count($attributes) ?></span>
        </button>
    </div>

    <!-- =================================================================== -->
    <!-- TAB 1: PRODUCTS & VARIANTS                                         -->
    <!-- =================================================================== -->
    <div id="tabContent-products" class="catalog-tab-pane">
        <!-- Filter Controls Bar -->
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; margin-bottom: 14px;">
            <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap; flex: 1;">
                <!-- Realtime Search Input -->
                <div style="position: relative; min-width: 260px; max-width: 380px; flex: 1;">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#94a3b8" stroke-width="2.2" style="position: absolute; left: 12px; top: 50%; transform: translateY(-50%); pointer-events: none;">
                        <circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                    </svg>
                    <input type="text" id="prodSearchInput" onkeyup="debounceProductSearch()" placeholder="Search product, SKU, barcode, brand..." 
                           style="width: 100%; height: 36px; padding: 0 14px 0 34px; border: 1px solid #cbd5e1; border-radius: 999px; font-size: 12.5px; outline: none; background: #ffffff; box-sizing: border-box;">
                </div>

                <!-- Main Category Filter -->
                <select id="filterCategory" onchange="loadProductsTable()" style="height: 36px; padding: 0 14px; border: 1px solid #cbd5e1; border-radius: 999px; font-size: 12px; font-weight: 600; color: #334155; background: #ffffff; outline: none; cursor: pointer;">
                    <option value="">All Categories</option>
                    <?php foreach ($mainCategories as $mc): ?>
                    <option value="<?= (int)$mc['id'] ?>"><?= htmlspecialchars($mc['name']) ?></option>
                    <?php endforeach; ?>
                </select>

                <!-- Brand Filter -->
                <select id="filterBrand" onchange="loadProductsTable()" style="height: 36px; padding: 0 14px; border: 1px solid #cbd5e1; border-radius: 999px; font-size: 12px; font-weight: 600; color: #334155; background: #ffffff; outline: none; cursor: pointer;">
                    <option value="">All Brands</option>
                    <?php foreach ($brands as $b): ?>
                    <option value="<?= (int)$b['id'] ?>"><?= htmlspecialchars($b['name']) ?></option>
                    <?php endforeach; ?>
                </select>

                <!-- Status Filter -->
                <select id="filterStatus" onchange="loadProductsTable()" style="height: 36px; padding: 0 14px; border: 1px solid #cbd5e1; border-radius: 999px; font-size: 12px; font-weight: 600; color: #334155; background: #ffffff; outline: none; cursor: pointer;">
                    <option value="">All Statuses</option>
                    <option value="active">Active</option>
                    <option value="draft">Draft</option>
                    <option value="inactive">Inactive</option>
                </select>
            </div>

            <!-- Page Size -->
            <div style="display: flex; align-items: center; gap: 8px;">
                <span style="font-size: 11px; font-weight: 700; color: #64748b; text-transform: uppercase;">Per Page:</span>
                <select id="filterLimit" onchange="loadProductsTable(0)" style="height: 34px; padding: 0 10px; border: 1px solid #cbd5e1; border-radius: 999px; font-size: 12px; font-weight: 600; background: #ffffff;">
                    <option value="25" selected>25</option>
                    <option value="50">50</option>
                    <option value="75">75</option>
                    <option value="100">100</option>
                </select>
            </div>
        </div>

        <!-- Products Table Container -->
        <div class="online-table-card">
            <div style="overflow-x: auto; width: 100%;">
                <table class="online-data-table" id="productsTable">
                    <thead>
                        <tr>
                            <th style="width: 50px;">ID</th>
                            <th style="width: 60px;">Image</th>
                            <th>Product Name &amp; Slug</th>
                            <th>Brand</th>
                            <th>Category</th>
                            <th class="col-right">Online Price (LKR)</th>
                            <th class="col-right">Cost (LKR)</th>
                            <th>Barcode</th>
                            <th class="col-center">Variants</th>
                            <th class="col-center">Status</th>
                            <th class="col-right" style="width: 140px;">Actions</th>
                        </tr>
                    </thead>
                    <tbody id="productsTableBody">
                        <?php if (empty($products)): ?>
                        <tr>
                            <td colspan="11" style="text-align: center; padding: 40px 14px; color: #64748b;">
                                <div style="display: flex; flex-direction: column; align-items: center; gap: 8px;">
                                    <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="#94a3b8" stroke-width="1.8"><path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/><line x1="3" y1="6" x2="21" y2="6"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>
                                    <span style="font-size: 13px; font-weight: 600;">No online products found.</span>
                                    <span style="font-size: 12px; color: #94a3b8;">Click "+ New Product" above to create your first digital catalog item.</span>
                                </div>
                            </td>
                        </tr>
                        <?php else: ?>
                        <?php foreach ($products as $p): ?>
                        <tr id="prod-row-<?= (int)$p['id'] ?>">
                            <td style="font-weight: 700; color: #64748b;">#<?= (int)$p['id'] ?></td>
                            <td>
                                <div style="width: 36px; height: 36px; border-radius: 8px; background: #f1f5f9; border: 1px solid #e2e8f0; display: flex; align-items: center; justify-content: center; overflow: hidden;">
                                    <?php if (!empty($p['featured_image'])): ?>
                                    <img src="<?= htmlspecialchars($p['featured_image']) ?>" alt="thumb" style="width: 100%; height: 100%; object-fit: cover;">
                                    <?php else: ?>
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#94a3b8" stroke-width="1.8"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td>
                                <div style="font-weight: 700; color: #0f172a;"><?= htmlspecialchars($p['name']) ?></div>
                                <div style="font-size: 11px; color: #94a3b8; font-family: monospace;">/<?= htmlspecialchars($p['slug']) ?></div>
                            </td>
                            <td>
                                <span style="font-size: 12px; font-weight: 600; color: #334155;">
                                    <?= htmlspecialchars($p['brand_name'] ?? 'Unassigned') ?>
                                </span>
                            </td>
                            <td>
                                <span style="display: inline-flex; align-items: center; gap: 4px; background: #f1f5f9; color: #334155; font-size: 11px; font-weight: 600; padding: 2px 8px; border-radius: 6px;">
                                    <?= htmlspecialchars($p['main_category_name'] ?? 'None') ?>
                                </span>
                            </td>
                            <td class="col-right" style="font-weight: 700; color: #0f172a;">
                                <?= number_format((float)$p['selling_price'], 2) ?>
                            </td>
                            <td class="col-right" style="color: #64748b; font-size: 12px;">
                                <?= number_format((float)$p['cost_price'], 2) ?>
                            </td>
                            <td style="font-family: monospace; font-size: 11.5px; color: #475569;">
                                <?= htmlspecialchars($p['barcode'] ?? '—') ?>
                            </td>
                            <td class="col-center">
                                <button type="button" onclick="openVariantsModal(<?= (int)$p['id'] ?>, '<?= htmlspecialchars(addslashes($p['name'])) ?>', <?= (float)$p['selling_price'] ?>, <?= (float)$p['cost_price'] ?>)"
                                        class="variants-count-btn" title="Manage dynamic variations">
                                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M12 20h9"></path><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"></path></svg>
                                    <span><?= (int)$p['variants_count'] ?> (<?= (int)$p['active_variants_count'] ?> Active)</span>
                                </button>
                            </td>
                            <td class="col-center">
                                <?php if ($p['status'] === 'active'): ?>
                                <span class="prod-badge prod-badge-active"><span class="dot"></span>Active</span>
                                <?php elseif ($p['status'] === 'draft'): ?>
                                <span class="prod-badge" style="background: #fef3c7; color: #92400e; border: 1px solid #fde68a;"><span class="dot" style="background:#d97706;"></span>Draft</span>
                                <?php else: ?>
                                <span class="prod-badge prod-badge-deactive"><span class="dot"></span>Inactive</span>
                                <?php endif; ?>
                            </td>
                            <td class="col-right">
                                <div style="display: inline-flex; align-items: center; gap: 6px;">
                                    <button type="button" onclick="editProduct(<?= (int)$p['id'] ?>)" class="table-icon-btn" title="Edit Product">
                                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>
                                    </button>
                                    <button type="button" onclick="deleteProduct(<?= (int)$p['id'] ?>, '<?= htmlspecialchars(addslashes($p['name'])) ?>')" class="table-icon-btn btn-danger" title="Delete Product">
                                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Table Footer & Pagination -->
            <div style="display: flex; justify-content: space-between; align-items: center; padding: 14px 18px; border-top: 1px solid #f1f5f9; flex-wrap: wrap; gap: 10px;">
                <div style="font-size: 12px; color: #64748b;" id="paginationInfo">
                    Showing <?= count($products) ?> of <?= (int)$totalRecords ?> products
                </div>
                <div style="display: flex; align-items: center; gap: 6px;" id="paginationControls">
                    <!-- Dynamic pagination links populated via JS -->
                </div>
            </div>
        </div>
    </div>

    <!-- =================================================================== -->
    <!-- TAB 2: CATEGORIES & SUBCATEGORIES                                  -->
    <!-- =================================================================== -->
    <div id="tabContent-categories" class="catalog-tab-pane" style="display: none;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px;">
            <div>
                <h3 style="font-size: 16px; font-weight: 800; color: #0f172a; margin: 0;">Two-Level Category Hierarchy</h3>
                <p style="font-size: 12.5px; color: #64748b; margin: 2px 0 0;">Products link to a primary Main Category and can optionally map to multiple Subcategories.</p>
            </div>
            <button type="button" onclick="openCategoryModal()" class="online-action-btn btn-dark" style="cursor: pointer;">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                <span>+ Add Category</span>
            </button>
        </div>

        <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(340px, 1fr)); gap: 16px;" id="categoriesTreeGrid">
            <?php foreach ($categoriesTree as $cat): ?>
            <div class="category-card" id="cat-card-<?= (int)$cat['id'] ?>">
                <!-- Main Category Header -->
                <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 12px;">
                    <div>
                        <div style="display: flex; align-items: center; gap: 8px;">
                            <span style="font-size: 14px; font-weight: 800; color: #0f172a;"><?= htmlspecialchars($cat['name']) ?></span>
                            <span style="font-size: 10px; font-weight: 700; background: #0f172a; color: #ffffff; padding: 1px 7px; border-radius: 999px;">MAIN</span>
                        </div>
                        <div style="font-size: 11px; color: #64748b; font-family: monospace; margin-top: 2px;">/<?= htmlspecialchars($cat['slug']) ?></div>
                    </div>
                    <div style="display: flex; align-items: center; gap: 4px;">
                        <button type="button" onclick="openCategoryModal(<?= (int)$cat['id'] ?>, '<?= htmlspecialchars(addslashes($cat['name'])) ?>', '<?= htmlspecialchars(addslashes($cat['slug'])) ?>', null, <?= (int)$cat['sort_order'] ?>, '<?= htmlspecialchars($cat['status']) ?>')" class="table-icon-btn" title="Edit Main Category">
                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>
                        </button>
                        <button type="button" onclick="deleteCategory(<?= (int)$cat['id'] ?>, '<?= htmlspecialchars(addslashes($cat['name'])) ?>')" class="table-icon-btn btn-danger" title="Delete Category">
                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
                        </button>
                    </div>
                </div>

                <!-- Subcategories List -->
                <div style="margin-top: 10px; border-top: 1px solid #f1f5f9; padding-top: 10px;">
                    <div style="font-size: 11px; font-weight: 700; color: #64748b; text-transform: uppercase; margin-bottom: 6px;">
                        Subcategories (<?= count($cat['subcategories'] ?? []) ?>)
                    </div>
                    <?php if (empty($cat['subcategories'])): ?>
                    <div style="font-size: 12px; color: #94a3b8; font-style: italic; padding: 4px 0;">No subcategories yet.</div>
                    <?php else: ?>
                    <div style="display: flex; flex-direction: column; gap: 6px;">
                        <?php foreach ($cat['subcategories'] as $sub): ?>
                        <div style="display: flex; justify-content: space-between; align-items: center; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 6px 10px; font-size: 12px;">
                            <div>
                                <span style="font-weight: 600; color: #334155;"><?= htmlspecialchars($sub['name']) ?></span>
                                <span style="color: #94a3b8; font-family: monospace; font-size: 10.5px; margin-left: 4px;">(<?= htmlspecialchars($sub['slug']) ?>)</span>
                            </div>
                            <div style="display: flex; align-items: center; gap: 4px;">
                                <button type="button" onclick="openCategoryModal(<?= (int)$sub['id'] ?>, '<?= htmlspecialchars(addslashes($sub['name'])) ?>', '<?= htmlspecialchars(addslashes($sub['slug'])) ?>', <?= (int)$cat['id'] ?>, <?= (int)$sub['sort_order'] ?>, '<?= htmlspecialchars($sub['status']) ?>')" class="table-icon-btn" title="Edit Subcategory" style="width:24px;height:24px;">
                                    <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>
                                </button>
                                <button type="button" onclick="deleteCategory(<?= (int)$sub['id'] ?>, '<?= htmlspecialchars(addslashes($sub['name'])) ?>')" class="table-icon-btn btn-danger" title="Delete Subcategory" style="width:24px;height:24px;">
                                    <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
                                </button>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>

                    <div style="margin-top: 10px;">
                        <button type="button" onclick="openCategoryModal(null, '', '', <?= (int)$cat['id'] ?>)" class="add-sub-pill-btn">
                            <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                            <span>Add Subcategory to <?= htmlspecialchars($cat['name']) ?></span>
                        </button>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- =================================================================== -->
    <!-- TAB 3: BRANDS & PARTNERS                                           -->
    <!-- =================================================================== -->
    <div id="tabContent-brands" class="catalog-tab-pane" style="display: none;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px;">
            <div>
                <h3 style="font-size: 16px; font-weight: 800; color: #0f172a; margin: 0;">Online Store Brands</h3>
                <p style="font-size: 12.5px; color: #64748b; margin: 2px 0 0;">Dedicated brand profiles for storefront filter chips and manufacturer badges.</p>
            </div>
            <button type="button" onclick="openBrandModal()" class="online-action-btn btn-dark" style="cursor: pointer;">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                <span>+ Add Brand</span>
            </button>
        </div>

        <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)); gap: 16px;" id="brandsGrid">
            <?php foreach ($brands as $b):
                $bLogo = trim((string)($b['logo_path'] ?? ''));
                $bLogoPreview = '';
                if ($bLogo !== '') {
                    $bLogoPreview = (preg_match('#^(https?://|/|\\.\\./)#i', $bLogo)) ? $bLogo : ('../Website/' . ltrim($bLogo, '/'));
                }
            ?>
            <div class="brand-card" id="brand-card-<?= (int)$b['id'] ?>">
                <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 10px;">
                    <?php if ($bLogoPreview !== ''): ?>
                        <div style="width: 56px; height: 44px; border-radius: 10px; background: #ffffff; border: 1px solid #e2e8f0; display: flex; align-items: center; justify-content: center; padding: 4px; flex-shrink: 0; overflow: hidden;">
                            <img src="<?= htmlspecialchars($bLogoPreview) ?>" alt="<?= htmlspecialchars($b['name']) ?>" style="max-width: 100%; max-height: 100%; object-fit: contain;">
                        </div>
                    <?php else: ?>
                        <div style="width: 44px; height: 44px; border-radius: 10px; background: #0f172a; color: #ffffff; display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 15px; flex-shrink: 0;">
                            <?= htmlspecialchars(strtoupper(substr($b['name'], 0, 2))) ?>
                        </div>
                    <?php endif; ?>
                    <div style="flex: 1; min-width: 0;">
                        <div style="font-size: 14px; font-weight: 800; color: #0f172a; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;"><?= htmlspecialchars($b['name']) ?></div>
                        <div style="font-size: 11px; color: #94a3b8; font-family: monospace;">/<?= htmlspecialchars($b['slug']) ?></div>
                    </div>
                </div>

                <div style="font-size: 12px; color: #64748b; margin-bottom: 12px; min-height: 32px; line-height: 1.4;">
                    <?= htmlspecialchars($b['description'] ?? 'Official baby & kids collection partner.') ?>
                </div>

                <div style="display: flex; justify-content: space-between; align-items: center; border-top: 1px solid #f1f5f9; padding-top: 10px;">
                    <span style="font-size: 11.5px; font-weight: 700; color: #475569;">
                        <?= (int)($b['products_count'] ?? 0) ?> Products
                    </span>
                    <div style="display: flex; align-items: center; gap: 4px;">
                        <button type="button" onclick="openBrandModal(<?= (int)$b['id'] ?>, '<?= htmlspecialchars(addslashes($b['name'])) ?>', '<?= htmlspecialchars(addslashes($b['slug'])) ?>', '<?= htmlspecialchars(addslashes($b['description'] ?? '')) ?>', '<?= htmlspecialchars($b['status']) ?>', '<?= htmlspecialchars(addslashes($bLogo)) ?>')" class="table-icon-btn" title="Edit Brand">
                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>
                        </button>
                        <button type="button" onclick="deleteBrand(<?= (int)$b['id'] ?>, '<?= htmlspecialchars(addslashes($b['name'])) ?>')" class="table-icon-btn btn-danger" title="Delete Brand">
                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
                        </button>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- =================================================================== -->
    <!-- TAB 4: VARIATION ATTRIBUTES & VALUES                               -->
    <!-- =================================================================== -->
    <div id="tabContent-attributes" class="catalog-tab-pane" style="display: none;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px;">
            <div>
                <h3 style="font-size: 16px; font-weight: 800; color: #0f172a; margin: 0;">Global Variation Attributes &amp; Options</h3>
                <p style="font-size: 12.5px; color: #64748b; margin: 2px 0 0;">Define variation dimensions (Color, Size, Age, Weight, Pack Size) and their standard selectable values.</p>
            </div>
            <button type="button" onclick="openAttributeModal()" class="online-action-btn btn-dark" style="cursor: pointer;">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                <span>+ Add Attribute</span>
            </button>
        </div>

        <div style="display: flex; flex-direction: column; gap: 16px;" id="attributesContainer">
            <?php foreach ($attributes as $attr): ?>
            <div class="attr-card" id="attr-card-<?= (int)$attr['id'] ?>">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px; border-bottom: 1px solid #f1f5f9; padding-bottom: 10px;">
                    <div style="display: flex; align-items: center; gap: 8px;">
                        <span style="font-size: 15px; font-weight: 800; color: #0f172a;"><?= htmlspecialchars($attr['name']) ?></span>
                        <span style="font-size: 11px; color: #94a3b8; font-family: monospace;">(slug: <?= htmlspecialchars($attr['slug']) ?>)</span>
                    </div>
                    <div style="display: flex; align-items: center; gap: 8px;">
                        <button type="button" onclick="openAttributeValueModal(<?= (int)$attr['id'] ?>, '<?= htmlspecialchars(addslashes($attr['name'])) ?>')" class="add-sub-pill-btn" style="padding: 4px 10px;">
                            <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                            <span>+ Add Value</span>
                        </button>
                    </div>
                </div>

                <!-- Values Chips -->
                <div style="display: flex; flex-wrap: wrap; gap: 8px;">
                    <?php if (empty($attr['values'])): ?>
                    <span style="font-size: 12px; color: #94a3b8; font-style: italic;">No option values added yet.</span>
                    <?php else: ?>
                    <?php foreach ($attr['values'] as $val): ?>
                    <div class="attr-value-chip">
                        <?php if (!empty($val['color_code'])): ?>
                        <span style="display: inline-block; width: 14px; height: 14px; border-radius: 50%; background: <?= htmlspecialchars($val['color_code']) ?>; border: 1px solid rgba(0,0,0,0.15);"></span>
                        <?php endif; ?>
                        <span style="font-weight: 600; color: #1e293b;"><?= htmlspecialchars($val['value']) ?></span>
                    </div>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

</div>

<!-- ======================================================================= -->
<!-- MODAL 1: PRODUCT CREATE / EDIT                                         -->
<!-- ======================================================================= -->
<div id="productModal" class="online-modal-backdrop" style="display: none;">
    <div class="online-modal-container" style="max-width: 820px;">
        <div class="online-modal-header">
            <div>
                <h2 id="productModalTitle" style="font-size: 17px; font-weight: 800; color: #0f172a; margin: 0;">Create Online Product</h2>
                <p style="font-size: 12px; color: #64748b; margin: 2px 0 0;">Dedicated digital catalog master with custom pricing, categories and SEO.</p>
            </div>
            <button type="button" onclick="closeProductModal()" class="modal-close-btn">&times;</button>
        </div>

        <form id="productForm" onsubmit="handleProductSubmit(event)">
            <input type="hidden" id="prodFormId" name="id" value="">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">

            <div class="online-modal-body" style="max-height: calc(85vh - 120px); overflow-y: auto; padding: 20px 24px;">
                <div style="display: flex; flex-direction: column; gap: 16px;">
                    
                    <!-- Basic Info Row -->
                    <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 12px;">
                        <div>
                            <label class="modal-label">Product Name *</label>
                            <input type="text" id="prodFormName" name="name" required oninput="autoFillSlug(this.value)" placeholder="e.g. Baby Soft Cotton Romper" class="modal-input">
                        </div>
                        <div>
                            <label class="modal-label">URL Slug *</label>
                            <input type="text" id="prodFormSlug" name="slug" required placeholder="baby-soft-cotton-romper" class="modal-input" style="font-family: monospace;">
                        </div>
                    </div>

                    <!-- Brand & Main Category -->
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                        <div>
                            <label class="modal-label">Brand / Manufacturer</label>
                            <select id="prodFormBrand" name="brand_id" class="modal-select">
                                <option value="">No Brand Selected</option>
                                <?php foreach ($brands as $b): ?>
                                <option value="<?= (int)$b['id'] ?>"><?= htmlspecialchars($b['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label class="modal-label">Main Category *</label>
                            <select id="prodFormMainCategory" name="main_category_id" required class="modal-select">
                                <option value="">Select Main Category</option>
                                <?php foreach ($mainCategories as $mc): ?>
                                <option value="<?= (int)$mc['id'] ?>"><?= htmlspecialchars($mc['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <!-- Subcategories Selection Multi-Checkboxes -->
                    <div>
                        <label class="modal-label">Assigned Subcategories (Optional)</label>
                        <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 12px; max-height: 120px; overflow-y: auto; display: grid; grid-template-columns: repeat(auto-fill, minmax(180px, 1fr)); gap: 8px;">
                            <?php 
                            $allSubs = OnlineCatalog::getSubcategories(null, false);
                            foreach ($allSubs as $s): 
                            ?>
                            <label style="display: flex; align-items: center; gap: 6px; font-size: 12px; color: #334155; cursor: pointer;">
                                <input type="checkbox" name="subcategory_ids[]" value="<?= (int)$s['id'] ?>" class="subcat-checkbox">
                                <span><?= htmlspecialchars($s['name']) ?> <small style="color:#94a3b8;">(<?= htmlspecialchars($s['parent_name'] ?? '') ?>)</small></span>
                            </label>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- Age Ranges Multi-Checkboxes with Tick All -->
                    <div>
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 6px;">
                            <label class="modal-label" style="margin-bottom: 0;">Suitable Age Ranges (Website Filter)</label>
                            <label style="display: inline-flex; align-items: center; gap: 6px; font-size: 11.5px; font-weight: 800; color: #0f172a; cursor: pointer;">
                                <input type="checkbox" id="ageRangeSelectAll" onchange="toggleAllAgeRanges(this.checked)">
                                <span>Tick All</span>
                            </label>
                        </div>
                        <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 12px; display: grid; grid-template-columns: repeat(auto-fill, minmax(170px, 1fr)); gap: 8px;">
                            <?php foreach (OnlineCatalog::AGE_RANGES as $ageKey => $ageLabel): ?>
                            <label style="display: flex; align-items: center; gap: 6px; font-size: 12px; color: #334155; cursor: pointer;">
                                <input type="checkbox" name="age_ranges[]" value="<?= htmlspecialchars($ageKey) ?>" class="age-range-checkbox" onchange="syncAgeRangeSelectAll()">
                                <span><?= htmlspecialchars($ageLabel) ?></span>
                            </label>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- Pricing & Barcode Row -->
                    <div style="display: grid; grid-template-columns: 1fr 1fr 1fr 1fr; gap: 12px;">
                        <div>
                            <label class="modal-label">Online Retail Price (LKR) *</label>
                            <input type="number" step="0.01" id="prodFormPrice" name="selling_price" required min="0" placeholder="0.00" class="modal-input" style="font-weight: 700;">
                        </div>
                        <div>
                            <label class="modal-label">Cost Price (LKR)</label>
                            <input type="number" step="0.01" id="prodFormCost" name="cost_price" min="0" placeholder="0.00" class="modal-input">
                        </div>
                        <div>
                            <label class="modal-label">Barcode / UPC</label>
                            <input type="text" id="prodFormBarcode" name="barcode" placeholder="Optional barcode" class="modal-input">
                        </div>
                        <div>
                            <label class="modal-label">Status</label>
                            <select id="prodFormStatus" name="status" class="modal-select">
                                <option value="active">Active</option>
                                <option value="draft">Draft</option>
                                <option value="inactive">Inactive</option>
                            </select>
                        </div>
                    </div>

                    <!-- Descriptions -->
                    <div>
                        <label class="modal-label">Short Description (Summary)</label>
                        <input type="text" id="prodFormShortDesc" name="short_description" placeholder="Brief 1-2 sentence highlight for catalog cards" class="modal-input">
                    </div>

                    <div>
                        <label class="modal-label">Full Marketing Description</label>
                        <textarea id="prodFormDescription" name="description" rows="3" placeholder="Comprehensive product specifications, materials, wash care..." class="modal-textarea"></textarea>
                    </div>

                    <!-- SEO Section with One-Click Auto Suggestion -->
                    <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 14px 16px;">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                            <div style="display: flex; align-items: center; gap: 6px;">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#2563eb" stroke-width="2.2"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                                <span style="font-size: 13px; font-weight: 800; color: #0f172a;">SEO &amp; Meta Information</span>
                            </div>
                            <button type="button" onclick="autoSuggestSeoFields()" class="online-action-btn btn-outline" style="height: 28px; padding: 0 10px; font-size: 11px; cursor: pointer;">
                                <span>✨ Auto-Suggest SEO</span>
                            </button>
                        </div>

                        <div style="display: flex; flex-direction: column; gap: 10px;">
                            <div>
                                <label class="modal-label" style="font-size: 11px;">SEO Meta Title (Browser &amp; Google)</label>
                                <input type="text" id="prodFormSeoTitle" name="seo_title" placeholder="Auto-generated from title, brand &amp; store name" class="modal-input" style="font-size: 12px;">
                            </div>
                            <div>
                                <label class="modal-label" style="font-size: 11px;">SEO Meta Description</label>
                                <textarea id="prodFormSeoDesc" name="seo_description" rows="2" placeholder="Auto-generated meta snippet for search engines (max 160 chars)" class="modal-textarea" style="font-size: 12px;"></textarea>
                            </div>
                        </div>
                    </div>

                    <!-- Featured Image & Gallery URL -->
                    <div>
                        <label class="modal-label">Featured Image URL / Path</label>
                        <input type="text" id="prodFormFeaturedImage" name="featured_image" placeholder="assets/images/products/example.jpg or https://..." class="modal-input">
                    </div>

                </div>
            </div>

            <div class="online-modal-footer">
                <button type="button" onclick="closeProductModal()" class="online-action-btn btn-outline">Cancel</button>
                <button type="submit" id="prodSubmitBtn" class="online-action-btn btn-dark">Save Product</button>
            </div>
        </form>
    </div>
</div>

<!-- ======================================================================= -->
<!-- MODAL 2: VARIANT COMBINATION MATRIX GENERATOR                          -->
<!-- ======================================================================= -->
<div id="variantsModal" class="online-modal-backdrop" style="display: none;">
    <div class="online-modal-container" style="max-width: 960px;">
        <div class="online-modal-header">
            <div>
                <h2 style="font-size: 17px; font-weight: 800; color: #0f172a; margin: 0;">Dynamic Variations &amp; SKUs</h2>
                <p id="variantsModalSubtitle" style="font-size: 12px; color: #64748b; margin: 2px 0 0;">Product: Baby Cotton Romper</p>
            </div>
            <button type="button" onclick="closeVariantsModal()" class="modal-close-btn">&times;</button>
        </div>

        <div class="online-modal-body" style="max-height: calc(85vh - 120px); overflow-y: auto; padding: 20px 24px;">
            <input type="hidden" id="matrixProdId" value="">
            <input type="hidden" id="matrixBasePrice" value="0">
            <input type="hidden" id="matrixBaseCost" value="0">

            <!-- 1. Attribute Matrix Selector Section -->
            <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 14px; padding: 16px; margin-bottom: 20px;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px;">
                    <div>
                        <h4 style="font-size: 13.5px; font-weight: 800; color: #0f172a; margin: 0;">Step 1: Select Variation Dimensions</h4>
                        <p style="font-size: 11.5px; color: #64748b; margin: 2px 0 0;">Check the option values you want to combine for this product.</p>
                    </div>
                    <button type="button" onclick="generateMatrixCombinations()" class="online-action-btn btn-dark" style="height: 32px; font-size: 12px; cursor: pointer;">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"></polygon></svg>
                        <span>Generate Combinations Matrix</span>
                    </button>
                </div>

                <div style="display: flex; flex-direction: column; gap: 12px;">
                    <?php foreach ($attributes as $attr): ?>
                    <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 10px; padding: 10px 14px;">
                        <div style="font-size: 12px; font-weight: 800; color: #1e293b; margin-bottom: 8px;">
                            <?= htmlspecialchars($attr['name']) ?>:
                        </div>
                        <div style="display: flex; flex-wrap: wrap; gap: 8px;">
                            <?php foreach ($attr['values'] ?? [] as $val): ?>
                            <label class="matrix-option-label">
                                <input type="checkbox" name="matrix_attr[<?= (int)$attr['id'] ?>][]" value="<?= (int)$val['id'] ?>" class="matrix-val-checkbox">
                                <?php if (!empty($val['color_code'])): ?>
                                <span style="display: inline-block; width: 12px; height: 12px; border-radius: 50%; background: <?= htmlspecialchars($val['color_code']) ?>; border: 1px solid rgba(0,0,0,0.15);"></span>
                                <?php endif; ?>
                                <span><?= htmlspecialchars($val['value']) ?></span>
                            </label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- 2. Generated Combinations Preview Table -->
            <div id="generatedCombosSection" style="display: none; margin-bottom: 24px;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                    <h4 style="font-size: 13.5px; font-weight: 800; color: #0f172a; margin: 0;">Step 2: Review &amp; Save Generated Combinations</h4>
                    <button type="button" onclick="saveAllGeneratedVariants()" id="btnSaveAllGenerated" class="online-action-btn btn-dark" style="height: 32px; font-size: 12px;">
                        <span>Save All New Combinations</span>
                    </button>
                </div>

                <div style="overflow-x: auto; border: 1px solid #e2e8f0; border-radius: 10px;">
                    <table class="online-data-table" style="font-size: 12px;">
                        <thead>
                            <tr>
                                <th>Combination</th>
                                <th>Suggested SKU</th>
                                <th class="col-right">Online Price (LKR)</th>
                                <th class="col-right">Cost (LKR)</th>
                                <th>Barcode</th>
                                <th class="col-center">Status</th>
                                <th class="col-right">Action</th>
                            </tr>
                        </thead>
                        <tbody id="generatedCombosBody">
                            <!-- Populated dynamically via JS -->
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- 3. Existing Variants Table -->
            <div>
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                    <h4 style="font-size: 13.5px; font-weight: 800; color: #0f172a; margin: 0;">Existing Active Variants (<span id="existingVariantsCount">0</span>)</h4>
                </div>

                <div style="overflow-x: auto; border: 1px solid #e2e8f0; border-radius: 10px;">
                    <table class="online-data-table" style="font-size: 12px;">
                        <thead>
                            <tr>
                                <th>SKU</th>
                                <th>Combination Details</th>
                                <th class="col-right">Online Price (LKR)</th>
                                <th class="col-right">Cost (LKR)</th>
                                <th>Barcode</th>
                                <th class="col-center">Active</th>
                                <th class="col-right">Action</th>
                            </tr>
                        </thead>
                        <tbody id="existingVariantsBody">
                            <!-- Populated dynamically via JS -->
                        </tbody>
                    </table>
                </div>
            </div>

        </div>

        <div class="online-modal-footer">
            <button type="button" onclick="closeVariantsModal()" class="online-action-btn btn-dark">Done</button>
        </div>
    </div>
</div>

<!-- ======================================================================= -->
<!-- MODAL 3: CATEGORY CREATE / EDIT                                        -->
<!-- ======================================================================= -->
<div id="categoryModal" class="online-modal-backdrop" style="display: none;">
    <div class="online-modal-container" style="max-width: 520px;">
        <div class="online-modal-header">
            <div>
                <h2 id="categoryModalTitle" style="font-size: 16px; font-weight: 800; color: #0f172a; margin: 0;">Add Online Category</h2>
                <p style="font-size: 12px; color: #64748b; margin: 2px 0 0;">Create a main category or a nested subcategory.</p>
            </div>
            <button type="button" onclick="closeCategoryModal()" class="modal-close-btn">&times;</button>
        </div>

        <form id="categoryForm" onsubmit="handleCategorySubmit(event)">
            <input type="hidden" id="catFormId" name="id" value="">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">

            <div class="online-modal-body" style="padding: 20px 24px;">
                <div style="display: flex; flex-direction: column; gap: 14px;">
                    <div>
                        <label class="modal-label">Parent Category</label>
                        <select id="catFormParentId" name="parent_id" class="modal-select">
                            <option value="">None (Top-Level Main Category)</option>
                            <?php foreach ($mainCategories as $mc): ?>
                            <option value="<?= (int)$mc['id'] ?>"><?= htmlspecialchars($mc['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div>
                        <label class="modal-label">Category Name *</label>
                        <input type="text" id="catFormName" name="name" required oninput="autoFillCatSlug(this.value)" placeholder="e.g. Baby Toys" class="modal-input">
                    </div>

                    <div>
                        <label class="modal-label">URL Slug *</label>
                        <input type="text" id="catFormSlug" name="slug" required placeholder="baby-toys" class="modal-input" style="font-family: monospace;">
                    </div>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                        <div>
                            <label class="modal-label">Sort Order</label>
                            <input type="number" id="catFormSort" name="sort_order" value="0" class="modal-input">
                        </div>
                        <div>
                            <label class="modal-label">Status</label>
                            <select id="catFormStatus" name="status" class="modal-select">
                                <option value="active">Active</option>
                                <option value="inactive">Inactive</option>
                            </select>
                        </div>
                    </div>
                </div>
            </div>

            <div class="online-modal-footer">
                <button type="button" onclick="closeCategoryModal()" class="online-action-btn btn-outline">Cancel</button>
                <button type="submit" id="catSubmitBtn" class="online-action-btn btn-dark">Save Category</button>
            </div>
        </form>
    </div>
</div>

<!-- ======================================================================= -->
<!-- MODAL 4: BRAND CREATE / EDIT                                           -->
<!-- ======================================================================= -->
<div id="brandModal" class="online-modal-backdrop" style="display: none;">
    <div class="online-modal-container" style="max-width: 520px;">
        <div class="online-modal-header">
            <div>
                <h2 id="brandModalTitle" style="font-size: 16px; font-weight: 800; color: #0f172a; margin: 0;">Add Online Brand</h2>
                <p style="font-size: 12px; color: #64748b; margin: 2px 0 0;">Register official brand partner for online catalog.</p>
            </div>
            <button type="button" onclick="closeBrandModal()" class="modal-close-btn">&times;</button>
        </div>

        <form id="brandForm" enctype="multipart/form-data" onsubmit="handleBrandSubmit(event)">
            <input type="hidden" id="brandFormId" name="id" value="">
            <input type="hidden" id="brandFormLogoPath" name="logo_path" value="">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">

            <div class="online-modal-body" style="padding: 20px 24px;">
                <div style="display: flex; flex-direction: column; gap: 14px;">
                    <div>
                        <label class="modal-label">Brand Name *</label>
                        <input type="text" id="brandFormName" name="name" required oninput="autoFillBrandSlug(this.value)" placeholder="e.g. Avent Philips" class="modal-input">
                    </div>

                    <div>
                        <label class="modal-label">URL Slug *</label>
                        <input type="text" id="brandFormSlug" name="slug" required placeholder="avent-philips" class="modal-input" style="font-family: monospace;">
                    </div>

                    <div>
                        <label class="modal-label">Brand Logo Image (PNG, JPG, WEBP, SVG — Max 2MB)</label>
                        <div style="display: flex; align-items: center; gap: 12px; padding: 10px 12px; border: 1px dashed #cbd5e1; border-radius: 10px; background: #f8fafc;">
                            <div id="brandLogoPreviewBox" style="width: 68px; height: 48px; border-radius: 8px; background: #ffffff; border: 1px solid #e2e8f0; display: flex; align-items: center; justify-content: center; overflow: hidden; flex-shrink: 0;">
                                <img id="brandLogoPreviewImg" src="" alt="Logo Preview" style="display: none; max-width: 100%; max-height: 100%; object-fit: contain;">
                                <span id="brandLogoPlaceholder" style="font-size: 10px; font-weight: 700; color: #94a3b8; text-align: center;">No Logo</span>
                            </div>
                            <div style="flex: 1; min-width: 0;">
                                <input type="file" id="brandFormLogoFile" name="logo_file" accept=".png,.jpg,.jpeg,.webp,.svg,image/png,image/jpeg,image/webp,image/svg+xml" onchange="previewBrandLogo(this)" style="font-size: 12px; width: 100%;">
                                <div style="display: flex; align-items: center; justify-content: space-between; margin-top: 4px;">
                                    <span id="brandLogoPathLabel" style="font-size: 11px; color: #64748b; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">Upload brand logo for storefront slider</span>
                                    <button type="button" id="brandLogoRemoveBtn" onclick="removeBrandLogo()" style="display: none; background: #fee2e2; color: #dc2626; border: 1px solid #fca5a5; border-radius: 6px; padding: 2px 8px; font-size: 10.5px; font-weight: 700; cursor: pointer;">Remove</button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div>
                        <label class="modal-label">Description (Optional)</label>
                        <textarea id="brandFormDesc" name="description" rows="2" placeholder="Brief brand overview" class="modal-textarea"></textarea>
                    </div>

                    <div>
                        <label class="modal-label">Status</label>
                        <select id="brandFormStatus" name="status" class="modal-select">
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>
                </div>
            </div>

            <div class="online-modal-footer">
                <button type="button" onclick="closeBrandModal()" class="online-action-btn btn-outline">Cancel</button>
                <button type="submit" id="brandSubmitBtn" class="online-action-btn btn-dark">Save Brand</button>
            </div>
        </form>
    </div>
</div>

<!-- ======================================================================= -->
<!-- MODAL 5: ATTRIBUTE VALUE ADD                                           -->
<!-- ======================================================================= -->
<div id="attrValModal" class="online-modal-backdrop" style="display: none;">
    <div class="online-modal-container" style="max-width: 440px;">
        <div class="online-modal-header">
            <div>
                <h2 id="attrValModalTitle" style="font-size: 16px; font-weight: 800; color: #0f172a; margin: 0;">Add Option Value</h2>
                <p id="attrValModalSubtitle" style="font-size: 12px; color: #64748b; margin: 2px 0 0;">Attribute: Color</p>
            </div>
            <button type="button" onclick="closeAttributeValueModal()" class="modal-close-btn">&times;</button>
        </div>

        <form id="attrValForm" onsubmit="handleAttrValSubmit(event)">
            <input type="hidden" id="attrValFormAttrId" name="attribute_id" value="">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">

            <div class="online-modal-body" style="padding: 20px 24px;">
                <div style="display: flex; flex-direction: column; gap: 14px;">
                    <div>
                        <label class="modal-label">Value Name *</label>
                        <input type="text" id="attrValFormVal" name="value" required placeholder="e.g. Navy Blue or 6-9M" class="modal-input">
                    </div>

                    <div>
                        <label class="modal-label">Hex Color Code (Optional for Color attribute)</label>
                        <div style="display: flex; align-items: center; gap: 8px;">
                            <input type="color" id="attrValFormColorPicker" oninput="document.getElementById('attrValFormColorCode').value = this.value" value="#000000" style="width: 36px; height: 36px; border: none; border-radius: 8px; cursor: pointer; background: none;">
                            <input type="text" id="attrValFormColorCode" name="color_code" placeholder="#000000" class="modal-input" style="flex: 1; font-family: monospace;">
                        </div>
                    </div>
                </div>
            </div>

            <div class="online-modal-footer">
                <button type="button" onclick="closeAttributeValueModal()" class="online-action-btn btn-outline">Cancel</button>
                <button type="submit" id="attrValSubmitBtn" class="online-action-btn btn-dark">Add Value</button>
            </div>
        </form>
    </div>
</div>

<!-- ======================================================================= -->
<!-- COMPONENT CSS STYLES                                                    -->
<!-- ======================================================================= -->
<style>
    /* Segmented Navigation Tab Buttons */
    .catalog-tab-btn {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 9px 16px;
        border-radius: 999px;
        background: transparent;
        border: 1px solid transparent;
        font-size: 13px;
        font-weight: 700;
        color: #64748b;
        cursor: pointer;
        transition: all 0.15s ease;
        white-space: nowrap;
    }
    .catalog-tab-btn:hover {
        background: #f1f5f9;
        color: #0f172a;
    }
    .catalog-tab-btn.active {
        background: #0f172a;
        color: #ffffff;
    }
    .catalog-tab-btn .tab-badge {
        font-size: 11px;
        font-weight: 800;
        padding: 2px 7px;
        border-radius: 999px;
        background: #e2e8f0;
        color: #334155;
    }
    .catalog-tab-btn.active .tab-badge {
        background: rgba(255, 255, 255, 0.22);
        color: #ffffff;
    }

    /* Cards & Containers */
    .online-table-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
        overflow: hidden;
    }
    .category-card, .brand-card, .attr-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        padding: 16px 18px;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.03);
    }

    /* Table Styling matching Curtiss Standards */
    .online-data-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 12.5px;
    }
    .online-data-table thead th {
        background: #f8fafc;
        color: #64748b;
        font-size: 10.5px;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.06em;
        padding: 11px 14px;
        text-align: left;
        border-bottom: 1px solid #e2e8f0;
        position: sticky;
        top: 0;
        z-index: 2;
    }
    .online-data-table tbody tr {
        height: 48px;
        border-bottom: 1px solid #f1f5f9;
        transition: background 0.12s ease;
    }
    .online-data-table tbody tr:nth-child(even) { background: rgba(248, 250, 252, 0.57); }
    .online-data-table tbody tr:nth-child(odd) { background: #ffffff; }
    .online-data-table tbody tr:hover { background: #f1f5f9 !important; }
    .online-data-table tbody td {
        padding: 0 14px;
        vertical-align: middle;
        color: #1e293b;
    }
    .online-data-table .col-right { text-align: right; }
    .online-data-table .col-center { text-align: center; }

    /* Action Buttons in table */
    .table-icon-btn {
        width: 30px;
        height: 30px;
        border-radius: 8px;
        border: 1px solid #e2e8f0;
        background: #ffffff;
        color: #475569;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        transition: all 0.15s ease;
    }
    .table-icon-btn:hover {
        background: #0f172a;
        color: #ffffff;
        border-color: #0f172a;
    }
    .table-icon-btn.btn-danger:hover {
        background: #ef4444;
        color: #ffffff;
        border-color: #ef4444;
    }
    .variants-count-btn {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        background: #f1f5f9;
        color: #0f172a;
        border: 1px solid #e2e8f0;
        border-radius: 999px;
        padding: 4px 10px;
        font-size: 11.5px;
        font-weight: 700;
        cursor: pointer;
        transition: all 0.15s ease;
    }
    .variants-count-btn:hover {
        background: #0f172a;
        color: #ffffff;
        border-color: #0f172a;
    }

    /* Badges */
    .prod-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 3px 10px;
        border-radius: 999px;
        font-size: 11px;
        font-weight: 700;
    }
    .prod-badge-active {
        background: #dcfce7;
        color: #15803d;
        border: 1px solid #bbf7d0;
    }
    .prod-badge-active .dot { width: 6px; height: 6px; border-radius: 50%; background: #16a34a; }
    .prod-badge-deactive {
        background: #fee2e2;
        color: #b91c1c;
        border: 1px solid #fecaca;
    }
    .prod-badge-deactive .dot { width: 6px; height: 6px; border-radius: 50%; background: #dc2626; }

    /* Modals */
    .online-modal-backdrop {
        position: fixed;
        top: 0; left: 0; right: 0; bottom: 0;
        background: rgba(15, 23, 42, 0.45);
        backdrop-filter: blur(4px);
        display: flex;
        align-items: center;
        justify-content: center;
        z-index: 2000;
        padding: 20px;
    }
    .online-modal-container {
        width: 100%;
        background: #ffffff;
        border-radius: 18px;
        box-shadow: 0 10px 25px rgba(0,0,0,0.15);
        overflow: hidden;
        display: flex;
        flex-direction: column;
    }
    .online-modal-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 18px 24px;
        border-bottom: 1px solid #e2e8f0;
    }
    .online-modal-footer {
        display: flex;
        justify-content: flex-end;
        align-items: center;
        gap: 10px;
        padding: 16px 24px;
        border-top: 1px solid #e2e8f0;
        background: #f8fafc;
    }
    .modal-close-btn {
        background: transparent;
        border: none;
        font-size: 24px;
        line-height: 1;
        color: #94a3b8;
        cursor: pointer;
    }
    .modal-close-btn:hover { color: #0f172a; }

    /* Form Fields */
    .modal-label {
        display: block;
        font-size: 11.5px;
        font-weight: 700;
        color: #475569;
        margin-bottom: 5px;
        text-transform: uppercase;
        letter-spacing: 0.03em;
    }
    .modal-input, .modal-select, .modal-textarea {
        width: 100%;
        box-sizing: border-box;
        border: 1px solid #cbd5e1;
        border-radius: 9px;
        padding: 8px 12px;
        font-size: 13px;
        color: #0f172a;
        outline: none;
        background: #ffffff;
        transition: border-color 0.15s ease;
    }
    .modal-input:focus, .modal-select:focus, .modal-textarea:focus {
        border-color: #0f172a;
    }

    /* Attribute Value Chips */
    .attr-value-chip {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        background: #f1f5f9;
        border: 1px solid #e2e8f0;
        border-radius: 999px;
        padding: 4px 10px;
        font-size: 11.5px;
    }
    .matrix-option-label {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        padding: 5px 10px;
        font-size: 12px;
        cursor: pointer;
        user-select: none;
    }
    .add-sub-pill-btn {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        background: transparent;
        border: 1px dashed #cbd5e1;
        border-radius: 999px;
        padding: 4px 12px;
        font-size: 11.5px;
        font-weight: 700;
        color: #64748b;
        cursor: pointer;
        transition: all 0.15s ease;
    }
    .add-sub-pill-btn:hover {
        background: #0f172a;
        color: #ffffff;
        border-color: #0f172a;
    }
</style>

<!-- ======================================================================= -->
<!-- JAVASCRIPT CONTROLLER FOR ONLINE CATALOG                               -->
<!-- ======================================================================= -->
<script>
const CSRF_TOKEN = '<?= htmlspecialchars($csrfToken) ?>';
let currentSearchTimer = null;
let generatedCombosStore = [];

// 1. Tab Switching
function switchCatalogTab(tabId) {
    document.querySelectorAll('.catalog-tab-btn').forEach(b => b.classList.remove('active'));
    document.querySelectorAll('.catalog-tab-pane').forEach(p => p.style.display = 'none');

    const btn = document.getElementById('tabBtn-' + tabId);
    const pane = document.getElementById('tabContent-' + tabId);
    if (btn && pane) {
        btn.classList.add('active');
        pane.style.display = 'block';
    }
}

// 2. Realtime Debounced Search
function debounceProductSearch() {
    clearTimeout(currentSearchTimer);
    currentSearchTimer = setTimeout(() => {
        loadProductsTable(0);
    }, 280);
}

// 3. Load Products Table via AJAX
async function loadProductsTable(offset = 0) {
    const search = document.getElementById('prodSearchInput').value.trim();
    const categoryId = document.getElementById('filterCategory').value;
    const brandId = document.getElementById('filterBrand').value;
    const status = document.getElementById('filterStatus').value;
    const limit = document.getElementById('filterLimit').value;

    const params = new URLSearchParams({
        action: 'get_products',
        search: search,
        category_id: categoryId,
        brand_id: brandId,
        status: status,
        limit: limit,
        offset: offset
    });

    try {
        const res = await fetch('api/online_catalog_api.php?' + params.toString());
        const data = await res.json();
        if (data.success) {
            renderProductsTable(data.products, data.total_records, offset, limit);
        }
    } catch (e) {
        console.error('Error fetching products:', e);
    }
}

function renderProductsTable(products, total, offset, limit) {
    const tbody = document.getElementById('productsTableBody');
    document.getElementById('badge-products-count').innerText = total;

    if (!products || products.length === 0) {
        tbody.innerHTML = `
            <tr>
                <td colspan="11" style="text-align: center; padding: 40px 14px; color: #64748b;">
                    <div style="display: flex; flex-direction: column; align-items: center; gap: 8px;">
                        <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="#94a3b8" stroke-width="1.8"><path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/><line x1="3" y1="6" x2="21" y2="6"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>
                        <span style="font-size: 13px; font-weight: 600;">No matching online products found.</span>
                    </div>
                </td>
            </tr>
        `;
        document.getElementById('paginationInfo').innerText = `Showing 0 of ${total} products`;
        document.getElementById('paginationControls').innerHTML = '';
        return;
    }

    let rowsHtml = '';
    products.forEach(p => {
        const imageThumb = p.featured_image ? 
            `<img src="${escapeHtml(p.featured_image)}" alt="thumb" style="width: 100%; height: 100%; object-fit: cover;">` :
            `<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#94a3b8" stroke-width="1.8"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>`;

        let statusPill = '';
        if (p.status === 'active') {
            statusPill = '<span class="prod-badge prod-badge-active"><span class="dot"></span>Active</span>';
        } else if (p.status === 'draft') {
            statusPill = '<span class="prod-badge" style="background:#fef3c7; color:#92400e; border:1px solid #fde68a;"><span class="dot" style="background:#d97706;"></span>Draft</span>';
        } else {
            statusPill = '<span class="prod-badge prod-badge-deactive"><span class="dot"></span>Inactive</span>';
        }

        rowsHtml += `
            <tr id="prod-row-${p.id}">
                <td style="font-weight: 700; color: #64748b;">#${p.id}</td>
                <td>
                    <div style="width: 36px; height: 36px; border-radius: 8px; background: #f1f5f9; border: 1px solid #e2e8f0; display: flex; align-items: center; justify-content: center; overflow: hidden;">
                        ${imageThumb}
                    </div>
                </td>
                <td>
                    <div style="font-weight: 700; color: #0f172a;">${escapeHtml(p.name)}</div>
                    <div style="font-size: 11px; color: #94a3b8; font-family: monospace;">/${escapeHtml(p.slug)}</div>
                </td>
                <td>
                    <span style="font-size: 12px; font-weight: 600; color: #334155;">${escapeHtml(p.brand_name || 'Unassigned')}</span>
                </td>
                <td>
                    <span style="display: inline-flex; align-items: center; gap: 4px; background: #f1f5f9; color: #334155; font-size: 11px; font-weight: 600; padding: 2px 8px; border-radius: 6px;">
                        ${escapeHtml(p.main_category_name || 'None')}
                    </span>
                </td>
                <td class="col-right" style="font-weight: 700; color: #0f172a;">
                    ${parseFloat(p.selling_price).toFixed(2)}
                </td>
                <td class="col-right" style="color: #64748b; font-size: 12px;">
                    ${parseFloat(p.cost_price).toFixed(2)}
                </td>
                <td style="font-family: monospace; font-size: 11.5px; color: #475569;">
                    ${escapeHtml(p.barcode || '—')}
                </td>
                <td class="col-center">
                    <button type="button" onclick="openVariantsModal(${p.id}, '${escapeQuote(p.name)}', ${parseFloat(p.selling_price)}, ${parseFloat(p.cost_price)})" class="variants-count-btn">
                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M12 20h9"></path><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"></path></svg>
                        <span>${p.variants_count} (${p.active_variants_count} Active)</span>
                    </button>
                </td>
                <td class="col-center">${statusPill}</td>
                <td class="col-right">
                    <div style="display: inline-flex; align-items: center; gap: 6px;">
                        <button type="button" onclick="editProduct(${p.id})" class="table-icon-btn" title="Edit Product">
                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>
                        </button>
                        <button type="button" onclick="deleteProduct(${p.id}, '${escapeQuote(p.name)}')" class="table-icon-btn btn-danger" title="Delete Product">
                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
                        </button>
                    </div>
                </td>
            </tr>
        `;
    });

    tbody.innerHTML = rowsHtml;
    const start = Math.min(total, offset + 1);
    const end = Math.min(total, offset + products.length);
    document.getElementById('paginationInfo').innerText = `Showing ${start} to ${end} of ${total} products`;
}

// 4. Product Modal Handlers
function toggleAllAgeRanges(checked) {
    document.querySelectorAll('.age-range-checkbox').forEach(cb => cb.checked = checked);
}

function syncAgeRangeSelectAll() {
    const boxes = Array.from(document.querySelectorAll('.age-range-checkbox'));
    const allChecked = boxes.length > 0 && boxes.every(cb => cb.checked);
    const master = document.getElementById('ageRangeSelectAll');
    if (master) master.checked = allChecked;
}

function openProductModal() {
    document.getElementById('prodFormId').value = '';
    document.getElementById('productForm').reset();
    document.getElementById('productModalTitle').innerText = 'Create Online Product';
    document.querySelectorAll('.subcat-checkbox').forEach(cb => cb.checked = false);
    document.querySelectorAll('.age-range-checkbox').forEach(cb => cb.checked = false);
    const master = document.getElementById('ageRangeSelectAll');
    if (master) master.checked = false;
    document.getElementById('productModal').style.display = 'flex';
}

function closeProductModal() {
    document.getElementById('productModal').style.display = 'none';
}

async function editProduct(id) {
    try {
        const res = await fetch(`api/online_catalog_api.php?action=get_product&id=${id}`);
        const data = await res.json();
        if (data.success && data.product) {
            const p = data.product;
            document.getElementById('prodFormId').value = p.id;
            document.getElementById('prodFormName').value = p.name || '';
            document.getElementById('prodFormSlug').value = p.slug || '';
            document.getElementById('prodFormBrand').value = p.brand_id || '';
            document.getElementById('prodFormMainCategory').value = p.main_category_id || '';
            document.getElementById('prodFormPrice').value = p.selling_price || '';
            document.getElementById('prodFormCost').value = p.cost_price || '';
            document.getElementById('prodFormBarcode').value = p.barcode || '';
            document.getElementById('prodFormStatus').value = p.status || 'draft';
            document.getElementById('prodFormShortDesc').value = p.short_description || '';
            document.getElementById('prodFormDescription').value = p.description || '';
            document.getElementById('prodFormSeoTitle').value = p.seo_title || '';
            document.getElementById('prodFormSeoDesc').value = p.seo_description || '';
            document.getElementById('prodFormFeaturedImage').value = p.featured_image || '';

            // Check assigned subcategories
            const subIds = p.subcategory_ids || [];
            document.querySelectorAll('.subcat-checkbox').forEach(cb => {
                cb.checked = subIds.includes(parseInt(cb.value));
            });

            // Check assigned age ranges
            const ageRanges = p.age_ranges || [];
            document.querySelectorAll('.age-range-checkbox').forEach(cb => {
                cb.checked = ageRanges.includes(cb.value);
            });
            syncAgeRangeSelectAll();

            document.getElementById('productModalTitle').innerText = `Edit Product #${p.id}: ${p.name}`;
            document.getElementById('productModal').style.display = 'flex';
        }
    } catch (e) {
        alert('Failed fetching product details.');
    }
}

async function handleProductSubmit(e) {
    e.preventDefault();
    const btn = document.getElementById('prodSubmitBtn');
    btn.disabled = true;
    btn.innerText = 'Saving...';

    const form = document.getElementById('productForm');
    const formData = new FormData(form);
    const payload = Object.fromEntries(formData.entries());

    // Gather subcategories array
    const subcatIds = [];
    document.querySelectorAll('.subcat-checkbox:checked').forEach(cb => subcatIds.push(parseInt(cb.value)));
    payload.subcategory_ids = subcatIds;

    // Gather age ranges array
    const ageRanges = [];
    document.querySelectorAll('.age-range-checkbox:checked').forEach(cb => ageRanges.push(cb.value));
    payload.age_ranges = ageRanges;

    payload.action = 'save_product';

    try {
        const res = await fetch('api/online_catalog_api.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload)
        });
        const result = await res.json();
        if (result.success) {
            closeProductModal();
            loadProductsTable();
        } else {
            alert('Error: ' + (result.error || 'Failed saving product.'));
        }
    } catch (err) {
        alert('Server connection error.');
    } finally {
        btn.disabled = false;
        btn.innerText = 'Save Product';
    }
}

async function deleteProduct(id, name) {
    if (!confirm(`Are you sure you want to delete product "${name}"? It will be soft-deleted along with its variants.`)) {
        return;
    }

    try {
        const res = await fetch('api/online_catalog_api.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                action: 'delete_product',
                id: id,
                csrf_token: CSRF_TOKEN
            })
        });
        const result = await res.json();
        if (result.success) {
            loadProductsTable();
        } else {
            alert('Error: ' + (result.error || 'Failed deleting product.'));
        }
    } catch (e) {
        alert('Server communication error.');
    }
}

// Auto SEO Suggestion Helper
async function autoSuggestSeoFields() {
    const name = document.getElementById('prodFormName').value.trim();
    if (!name) {
        alert('Please enter a product name first to suggest SEO.');
        return;
    }
    const brandSelect = document.getElementById('prodFormBrand');
    const brandName = brandSelect.options[brandSelect.selectedIndex]?.text || '';
    const catSelect = document.getElementById('prodFormMainCategory');
    const catName = catSelect.options[catSelect.selectedIndex]?.text || '';
    const shortDesc = document.getElementById('prodFormShortDesc').value.trim();

    try {
        const res = await fetch('api/online_catalog_api.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                action: 'suggest_seo',
                name: name,
                brand_name: brandName !== 'No Brand Selected' ? brandName : '',
                category_name: catName !== 'Select Main Category' ? catName : '',
                short_desc: shortDesc,
                csrf_token: CSRF_TOKEN
            })
        });
        const data = await res.json();
        if (data.success) {
            document.getElementById('prodFormSeoTitle').value = data.seo_title || '';
            document.getElementById('prodFormSeoDesc').value = data.seo_description || '';
        }
    } catch (e) {
        console.error(e);
    }
}

// 5. Variants Matrix & Combinations Generator
async function openVariantsModal(productId, productName, basePrice, baseCost) {
    document.getElementById('matrixProdId').value = productId;
    document.getElementById('matrixBasePrice').value = basePrice;
    document.getElementById('matrixBaseCost').value = baseCost;
    document.getElementById('variantsModalSubtitle').innerText = `Product #${productId}: ${productName}`;
    document.querySelectorAll('.matrix-val-checkbox').forEach(cb => cb.checked = false);
    document.getElementById('generatedCombosSection').style.display = 'none';

    await loadProductVariants(productId);
    document.getElementById('variantsModal').style.display = 'flex';
}

function closeVariantsModal() {
    document.getElementById('variantsModal').style.display = 'none';
    loadProductsTable(); // Refresh variant counts
}

async function loadProductVariants(productId) {
    try {
        const res = await fetch(`api/online_catalog_api.php?action=get_product&id=${productId}`);
        const data = await res.json();
        if (data.success && data.product) {
            const variants = data.product.variants || [];
            document.getElementById('existingVariantsCount').innerText = variants.length;
            renderExistingVariants(variants, productId);
        }
    } catch (e) {
        console.error(e);
    }
}

function renderExistingVariants(variants, productId) {
    const tbody = document.getElementById('existingVariantsBody');
    if (!variants || variants.length === 0) {
        tbody.innerHTML = `<tr><td colspan="7" style="text-align: center; color: #94a3b8; padding: 20px;">No variants created yet for this product.</td></tr>`;
        return;
    }

    let html = '';
    variants.forEach(v => {
        const isEnabled = parseInt(v.is_enabled) === 1;
        html += `
            <tr>
                <td style="font-weight: 700; font-family: monospace; color: #0f172a;">${escapeHtml(v.sku)}</td>
                <td style="font-size: 12px; color: #334155;">${escapeHtml(v.attribute_summary)}</td>
                <td class="col-right" style="font-weight: 700;">${parseFloat(v.selling_price).toFixed(2)}</td>
                <td class="col-right" style="color: #64748b;">${parseFloat(v.cost_price).toFixed(2)}</td>
                <td style="font-family: monospace; color: #64748b;">${escapeHtml(v.barcode || '—')}</td>
                <td class="col-center">
                    <input type="checkbox" onchange="toggleVariantStatus(${v.id}, this.checked, ${productId})" ${isEnabled ? 'checked' : ''} style="cursor: pointer;">
                </td>
                <td class="col-right">
                    <button type="button" onclick="deleteVariant(${v.id}, ${productId})" class="table-icon-btn btn-danger" style="width:26px; height:26px;" title="Delete Variant">
                        <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
                    </button>
                </td>
            </tr>
        `;
    });
    tbody.innerHTML = html;
}

async function generateMatrixCombinations() {
    const prodId = parseInt(document.getElementById('matrixProdId').value);
    const basePrice = parseFloat(document.getElementById('matrixBasePrice').value) || 0;
    const baseCost = parseFloat(document.getElementById('matrixBaseCost').value) || 0;

    // Build matrix selection object: { attr_id: [val_id_1, val_id_2] }
    const matrix = {};
    document.querySelectorAll('.matrix-val-checkbox:checked').forEach(cb => {
        const match = cb.name.match(/matrix_attr\[(\d+)\]/);
        if (match) {
            const attrId = match[1];
            if (!matrix[attrId]) matrix[attrId] = [];
            matrix[attrId].push(parseInt(cb.value));
        }
    });

    if (Object.keys(matrix).length === 0) {
        alert('Please check at least one option value to generate combinations.');
        return;
    }

    try {
        const res = await fetch('api/online_catalog_api.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                action: 'generate_combinations',
                product_id: prodId,
                attribute_matrix: matrix,
                default_price: basePrice,
                default_cost: baseCost,
                csrf_token: CSRF_TOKEN
            })
        });
        const data = await res.json();
        if (data.success && data.data) {
            generatedCombosStore = data.data;
            renderGeneratedCombos(data.data, prodId);
        } else {
            alert('Error generating combinations: ' + (data.error || ''));
        }
    } catch (e) {
        alert('Server communication error.');
    }
}

function renderGeneratedCombos(combos, productId) {
    const container = document.getElementById('generatedCombosSection');
    const tbody = document.getElementById('generatedCombosBody');
    if (!combos || combos.length === 0) {
        container.style.display = 'none';
        return;
    }

    let html = '';
    combos.forEach((c, idx) => {
        const duplicateWarning = c.is_already_exists ? 
            `<span style="color: #dc2626; font-size: 10px; font-weight: 700; background: #fee2e2; padding: 2px 6px; border-radius: 4px; margin-left: 6px;">DUPLICATE / EXISTS</span>` : '';

        html += `
            <tr id="gen-row-${idx}">
                <td>
                    <div style="font-weight: 600; color: #0f172a;">${escapeHtml(c.attribute_summary)}</div>
                    ${duplicateWarning}
                </td>
                <td>
                    <input type="text" id="genSku_${idx}" value="${escapeHtml(c.suggested_sku)}" style="font-family: monospace; font-size: 11px; padding: 3px 6px; border: 1px solid #cbd5e1; border-radius: 6px; width: 140px;">
                </td>
                <td class="col-right">
                    <input type="number" step="0.01" id="genPrice_${idx}" value="${parseFloat(c.selling_price).toFixed(2)}" style="font-size: 11px; padding: 3px 6px; border: 1px solid #cbd5e1; border-radius: 6px; width: 90px; text-align: right;">
                </td>
                <td class="col-right">
                    <input type="number" step="0.01" id="genCost_${idx}" value="${parseFloat(c.cost_price).toFixed(2)}" style="font-size: 11px; padding: 3px 6px; border: 1px solid #cbd5e1; border-radius: 6px; width: 80px; text-align: right;">
                </td>
                <td>
                    <input type="text" id="genBarcode_${idx}" placeholder="Optional" style="font-size: 11px; padding: 3px 6px; border: 1px solid #cbd5e1; border-radius: 6px; width: 100px;">
                </td>
                <td class="col-center">
                    <input type="checkbox" id="genActive_${idx}" checked>
                </td>
                <td class="col-right">
                    <button type="button" onclick="saveSingleGeneratedVariant(${idx}, ${productId})" class="table-icon-btn" style="width: 26px; height: 26px;" title="Save Variant">
                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12"></polyline></svg>
                    </button>
                </td>
            </tr>
        `;
    });

    tbody.innerHTML = html;
    container.style.display = 'block';
}

async function saveSingleGeneratedVariant(idx, productId) {
    const c = generatedCombosStore[idx];
    if (!c) return;

    const sku = document.getElementById(`genSku_${idx}`).value.trim();
    const price = parseFloat(document.getElementById(`genPrice_${idx}`).value) || 0;
    const cost = parseFloat(document.getElementById(`genCost_${idx}`).value) || 0;
    const barcode = document.getElementById(`genBarcode_${idx}`).value.trim();
    const isEnabled = document.getElementById(`genActive_${idx}`).checked ? 1 : 0;
    const valIds = (c.attribute_values || []).map(v => parseInt(v.val_id));

    const payload = {
        action: 'save_variant',
        product_id: productId,
        sku: sku,
        selling_price: price,
        cost_price: cost,
        barcode: barcode !== '' ? barcode : null,
        attribute_summary: c.attribute_summary,
        combination_hash: c.combination_hash,
        is_enabled: isEnabled,
        attribute_value_ids: valIds,
        csrf_token: CSRF_TOKEN
    };

    try {
        const res = await fetch('api/online_catalog_api.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload)
        });
        const data = await res.json();
        if (data.success) {
            document.getElementById(`gen-row-${idx}`).style.opacity = '0.35';
            await loadProductVariants(productId);
        } else {
            alert('Failed: ' + (data.error || 'Could not save variant.'));
        }
    } catch (e) {
        alert('Server connection error.');
    }
}

async function saveAllGeneratedVariants() {
    const prodId = parseInt(document.getElementById('matrixProdId').value);
    const btn = document.getElementById('btnSaveAllGenerated');
    btn.disabled = true;
    btn.innerText = 'Saving...';

    for (let i = 0; i < generatedCombosStore.length; i++) {
        if (!generatedCombosStore[i].is_already_exists) {
            await saveSingleGeneratedVariant(i, prodId);
        }
    }

    btn.disabled = false;
    btn.innerText = 'Save All New Combinations';
    document.getElementById('generatedCombosSection').style.display = 'none';
}

async function toggleVariantStatus(variantId, isEnabled, productId) {
    try {
        await fetch('api/online_catalog_api.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                action: 'toggle_variant',
                id: variantId,
                is_enabled: isEnabled ? 1 : 0,
                csrf_token: CSRF_TOKEN
            })
        });
    } catch (e) {
        console.error(e);
    }
}

async function deleteVariant(variantId, productId) {
    if (!confirm('Are you sure you want to delete this variant combination?')) return;
    try {
        const res = await fetch('api/online_catalog_api.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                action: 'delete_variant',
                id: variantId,
                csrf_token: CSRF_TOKEN
            })
        });
        const data = await res.json();
        if (data.success) {
            await loadProductVariants(productId);
        } else {
            alert(data.error || 'Failed deleting variant.');
        }
    } catch (e) {
        alert('Server communication error.');
    }
}

// 6. Category Modal Handlers
function openCategoryModal(id = null, name = '', slug = '', parentId = null, sort = 0, status = 'active') {
    document.getElementById('catFormId').value = id || '';
    document.getElementById('catFormName').value = name || '';
    document.getElementById('catFormSlug').value = slug || '';
    document.getElementById('catFormParentId').value = parentId || '';
    document.getElementById('catFormSort').value = sort || 0;
    document.getElementById('catFormStatus').value = status || 'active';
    document.getElementById('categoryModalTitle').innerText = id ? `Edit Category #${id}` : 'Add Online Category';
    document.getElementById('categoryModal').style.display = 'flex';
}

function closeCategoryModal() {
    document.getElementById('categoryModal').style.display = 'none';
}

async function handleCategorySubmit(e) {
    e.preventDefault();
    const form = document.getElementById('categoryForm');
    const formData = new FormData(form);
    const payload = Object.fromEntries(formData.entries());
    payload.action = 'save_category';

    try {
        const res = await fetch('api/online_catalog_api.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload)
        });
        const data = await res.json();
        if (data.success) {
            location.reload();
        } else {
            alert(data.error || 'Failed saving category.');
        }
    } catch (err) {
        alert('Server connection error.');
    }
}

async function deleteCategory(id, name) {
    if (!confirm(`Delete category "${name}"?`)) return;
    try {
        const res = await fetch('api/online_catalog_api.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'delete_category', id: id, csrf_token: CSRF_TOKEN })
        });
        const data = await res.json();
        if (data.success) {
            location.reload();
        } else {
            alert(data.error || 'Failed deleting category.');
        }
    } catch (e) {
        alert('Server error.');
    }
}

// 7. Brand Modal Handlers
function resolveBrandPreviewSrc(logoPath) {
    if (!logoPath) return '';
    if (/^(https?:\/\/|\/|\.\.\/)/i.test(logoPath)) return logoPath;
    return '../Website/' + logoPath.replace(/^\/+/, '');
}

function setBrandLogoPreview(logoPath, customDataUrl = '') {
    const img = document.getElementById('brandLogoPreviewImg');
    const ph = document.getElementById('brandLogoPlaceholder');
    const rmBtn = document.getElementById('brandLogoRemoveBtn');
    const lbl = document.getElementById('brandLogoPathLabel');
    const src = customDataUrl || resolveBrandPreviewSrc(logoPath);
    if (src) {
        img.src = src;
        img.style.display = 'block';
        ph.style.display = 'none';
        rmBtn.style.display = 'inline-block';
        lbl.textContent = customDataUrl ? 'New logo selected' : logoPath;
    } else {
        img.src = '';
        img.style.display = 'none';
        ph.style.display = 'block';
        rmBtn.style.display = 'none';
        lbl.textContent = 'Upload brand logo for storefront slider';
    }
}

function previewBrandLogo(input) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(ev) {
            setBrandLogoPreview('', ev.target.result);
        };
        reader.readAsDataURL(input.files[0]);
    }
}

function removeBrandLogo() {
    document.getElementById('brandFormLogoPath').value = '';
    document.getElementById('brandFormLogoFile').value = '';
    setBrandLogoPreview('');
}

function openBrandModal(id = null, name = '', slug = '', desc = '', status = 'active', logoPath = '') {
    document.getElementById('brandFormId').value = id || '';
    document.getElementById('brandFormName').value = name || '';
    document.getElementById('brandFormSlug').value = slug || '';
    document.getElementById('brandFormDesc').value = desc || '';
    document.getElementById('brandFormStatus').value = status || 'active';
    document.getElementById('brandFormLogoPath').value = logoPath || '';
    document.getElementById('brandFormLogoFile').value = '';
    setBrandLogoPreview(logoPath || '');
    document.getElementById('brandModalTitle').innerText = id ? `Edit Brand #${id}` : 'Add Online Brand';
    document.getElementById('brandModal').style.display = 'flex';
}

function closeBrandModal() {
    document.getElementById('brandModal').style.display = 'none';
}

async function handleBrandSubmit(e) {
    e.preventDefault();
    const form = document.getElementById('brandForm');
    const btn = document.getElementById('brandSubmitBtn');
    const formData = new FormData(form);
    formData.append('action', 'save_brand');

    btn.disabled = true;
    try {
        const res = await fetch('api/online_catalog_api.php', {
            method: 'POST',
            body: formData
        });
        const data = await res.json();
        if (data.success) {
            location.reload();
        } else {
            alert(data.error || 'Failed saving brand.');
            btn.disabled = false;
        }
    } catch (err) {
        alert('Server connection error.');
        btn.disabled = false;
    }
}

async function deleteBrand(id, name) {
    if (!confirm(`Delete brand "${name}"?`)) return;
    try {
        const res = await fetch('api/online_catalog_api.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'delete_brand', id: id, csrf_token: CSRF_TOKEN })
        });
        const data = await res.json();
        if (data.success) {
            location.reload();
        } else {
            alert(data.error || 'Failed deleting brand.');
        }
    } catch (e) {
        alert('Server error.');
    }
}

// 8. Attribute Value Modal Handlers
function openAttributeModal() {
    const name = prompt('Enter new Variation Attribute name (e.g. Material, Season):');
    if (!name || name.trim() === '') return;
    fetch('api/online_catalog_api.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: 'save_attribute', name: name.trim(), csrf_token: CSRF_TOKEN })
    }).then(r => r.json()).then(d => {
        if (d.success) location.reload();
        else alert(d.error || 'Failed creating attribute.');
    });
}

function openAttributeValueModal(attrId, attrName) {
    document.getElementById('attrValFormAttrId').value = attrId;
    document.getElementById('attrValModalSubtitle').innerText = `Attribute: ${attrName}`;
    document.getElementById('attrValFormVal').value = '';
    document.getElementById('attrValFormColorCode').value = '';
    document.getElementById('attrValModal').style.display = 'flex';
}

function closeAttributeValueModal() {
    document.getElementById('attrValModal').style.display = 'none';
}

async function handleAttrValSubmit(e) {
    e.preventDefault();
    const form = document.getElementById('attrValForm');
    const formData = new FormData(form);
    const payload = Object.fromEntries(formData.entries());
    payload.action = 'save_attribute_value';

    try {
        const res = await fetch('api/online_catalog_api.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload)
        });
        const data = await res.json();
        if (data.success) {
            location.reload();
        } else {
            alert(data.error || 'Failed adding value.');
        }
    } catch (err) {
        alert('Server connection error.');
    }
}

// 9. Slug Generation Utilities
function autoFillSlug(val) {
    if (!document.getElementById('prodFormId').value) {
        document.getElementById('prodFormSlug').value = slugify(val);
    }
}
function autoFillCatSlug(val) {
    if (!document.getElementById('catFormId').value) {
        document.getElementById('catFormSlug').value = slugify(val);
    }
}
function autoFillBrandSlug(val) {
    if (!document.getElementById('brandFormId').value) {
        document.getElementById('brandFormSlug').value = slugify(val);
    }
}
function slugify(text) {
    return text.toString().toLowerCase()
        .replace(/\s+/g, '-')
        .replace(/[^\w\-]+/g, '')
        .replace(/\-\-+/g, '-')
        .replace(/^-+/, '')
        .replace(/-+$/, '');
}

function escapeHtml(text) {
    if (!text) return '';
    return text.toString()
        .replace(/&/g, "&amp;")
        .replace(/</g, "&lt;")
        .replace(/>/g, "&gt;")
        .replace(/"/g, "&quot;")
        .replace(/'/g, "&#039;");
}
function escapeQuote(text) {
    if (!text) return '';
    return text.toString().replace(/'/g, "\\'");
}
</script>
