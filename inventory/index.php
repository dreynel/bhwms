<?php
require_once __DIR__ . '/../includes/functions.php';
require_login();

define('PAGE_TITLE', 'Medicine & Supplies Inventory');
define('ACTIVE_NAV', 'inventory');

$pdo = get_db_connection();
$currentUser = current_user();

// Staff only
if (!has_role(['admin', 'secretary', 'health_officer', 'bhw'])) {
    set_flash('error', 'Unauthorized access.');
    redirect('index.php');
}

// Handle Form Submissions: Create Item, Stock-In, Dispense
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = trim($_POST['action'] ?? '');

    // 1. Add New Item to Inventory Catalogue
    if ($action === 'create_item') {
        $itemCode = trim($_POST['item_code'] ?? '');
        $itemName = trim($_POST['item_name'] ?? '');
        $category = trim($_POST['category'] ?? 'medicine');
        $description = trim($_POST['description'] ?? '');
        $unit = trim($_POST['unit'] ?? 'tablets');
        $initialQty = max(0, (int)($_POST['initial_quantity'] ?? 0));
        $minStock = max(1, (int)($_POST['minimum_stock_level'] ?? 10));
        $batchNumber = trim($_POST['batch_number'] ?? '');
        $expiryDate = !empty($_POST['expiry_date']) ? trim($_POST['expiry_date']) : null;
        $storageLocation = trim($_POST['storage_location'] ?? 'Health Station Medicine Cabinet');
        $source = trim($_POST['source'] ?? 'rhu_allocation');

        if (empty($itemName)) {
            set_flash('error', 'Item name is required.');
        } else {
            // Auto-generate code if empty
            if (empty($itemCode)) {
                $itemCode = strtoupper(substr($category, 0, 3)) . '-' . rand(1000, 9999);
            }

            $status = 'in_stock';
            if ($initialQty <= 0) {
                $status = 'out_of_stock';
            } elseif ($initialQty <= $minStock) {
                $status = 'low_stock';
            }
            if ($expiryDate && strtotime($expiryDate) < strtotime(date('Y-m-d'))) {
                $status = 'expired';
            }

            $stmt = $pdo->prepare("
                INSERT INTO inventory_items (
                    item_code, item_name, category, description, unit,
                    quantity_on_hand, minimum_stock_level, batch_number, expiry_date,
                    storage_location, source, status, created_at, updated_at
                ) VALUES (
                    :item_code, :item_name, :category, :description, :unit,
                    :qty, :min_stock, :batch, :expiry,
                    :location, :source, :status, NOW(), NOW()
                )
            ");
            $stmt->execute([
                'item_code' => $itemCode,
                'item_name' => $itemName,
                'category' => $category,
                'description' => $description,
                'unit' => $unit,
                'qty' => $initialQty,
                'min_stock' => $minStock,
                'batch' => $batchNumber,
                'expiry' => $expiryDate,
                'location' => $storageLocation,
                'source' => $source,
                'status' => $status
            ]);

            $itemId = $pdo->lastInsertId();

            // Record initial movement if quantity > 0
            if ($initialQty > 0) {
                $stmtMv = $pdo->prepare("
                    INSERT INTO inventory_movements (
                        item_id, movement_type, quantity, batch_number, expiry_date,
                        performed_by_user_id, remarks, created_at
                    ) VALUES (
                        :item_id, 'stock_in', :qty, :batch, :expiry,
                        :user_id, 'Initial inventory catalog entry', NOW()
                    )
                ");
                $stmtMv->execute([
                    'item_id' => $itemId,
                    'qty' => $initialQty,
                    'batch' => $batchNumber,
                    'expiry' => $expiryDate,
                    'user_id' => $currentUser['id']
                ]);
            }

            log_audit('CREATE_INVENTORY_ITEM', 'inventory', $itemId, "Added {$itemName} ({$itemCode}) - Qty: {$initialQty}");
            set_flash('success', "Item {$itemName} added to inventory catalogue.");
            redirect('inventory/index.php');
        }
    }

    // 2. Stock In (Receive Supplies)
    if ($action === 'stock_in') {
        $itemId = (int)($_POST['item_id'] ?? 0);
        $qty = max(1, (int)($_POST['quantity'] ?? 0));
        $batchNumber = trim($_POST['batch_number'] ?? '');
        $expiryDate = !empty($_POST['expiry_date']) ? trim($_POST['expiry_date']) : null;
        $remarks = trim($_POST['remarks'] ?? 'Received replenishment');

        $stmtItem = $pdo->prepare("SELECT * FROM inventory_items WHERE id = :id");
        $stmtItem->execute(['id' => $itemId]);
        $item = $stmtItem->fetch(PDO::FETCH_ASSOC);

        if ($item) {
            $newQty = $item['quantity_on_hand'] + $qty;
            $newStatus = 'in_stock';
            if ($newQty <= $item['minimum_stock_level']) {
                $newStatus = 'low_stock';
            }

            // Update item
            $stmtUpd = $pdo->prepare("
                UPDATE inventory_items 
                SET quantity_on_hand = :qty, 
                    batch_number = COALESCE(NULLIF(:batch, ''), batch_number),
                    expiry_date = COALESCE(:expiry, expiry_date),
                    status = :status,
                    updated_at = NOW()
                WHERE id = :id
            ");
            $stmtUpd->execute([
                'qty' => $newQty,
                'batch' => $batchNumber,
                'expiry' => $expiryDate,
                'status' => $newStatus,
                'id' => $itemId
            ]);

            // Log movement
            $stmtMv = $pdo->prepare("
                INSERT INTO inventory_movements (
                    item_id, movement_type, quantity, batch_number, expiry_date,
                    performed_by_user_id, remarks, created_at
                ) VALUES (
                    :item_id, 'stock_in', :qty, :batch, :expiry,
                    :user_id, :remarks, NOW()
                )
            ");
            $stmtMv->execute([
                'item_id' => $itemId,
                'qty' => $qty,
                'batch' => $batchNumber ?: $item['batch_number'],
                'expiry' => $expiryDate ?: $item['expiry_date'],
                'user_id' => $currentUser['id'],
                'remarks' => $remarks
            ]);

            log_audit('STOCK_IN', 'inventory', $itemId, "Stocked in +{$qty} of {$item['item_name']}");
            set_flash('success', "Added +{$qty} {$item['unit']} to {$item['item_name']}. New balance: {$newQty}.");
            redirect('inventory/index.php');
        } else {
            set_flash('error', 'Item not found.');
        }
    }

    // 3. Dispense Medicine / Supplies to Resident
    if ($action === 'dispense') {
        $itemId = (int)($_POST['item_id'] ?? 0);
        $qty = max(1, (int)($_POST['quantity'] ?? 0));
        $residentId = !empty($_POST['resident_id']) ? (int)$_POST['resident_id'] : null;
        $remarks = trim($_POST['remarks'] ?? 'Dispensed during health consultation / home visit');

        $stmtItem = $pdo->prepare("SELECT * FROM inventory_items WHERE id = :id");
        $stmtItem->execute(['id' => $itemId]);
        $item = $stmtItem->fetch(PDO::FETCH_ASSOC);

        if (!$item) {
            set_flash('error', 'Item not found.');
        } elseif ($item['quantity_on_hand'] < $qty) {
            set_flash('error', "Insufficient stock! Available: {$item['quantity_on_hand']} {$item['unit']}, requested: {$qty}.");
        } else {
            $newQty = $item['quantity_on_hand'] - $qty;
            $newStatus = 'in_stock';
            if ($newQty <= 0) {
                $newStatus = 'out_of_stock';
            } elseif ($newQty <= $item['minimum_stock_level']) {
                $newStatus = 'low_stock';
            }

            // Update item
            $stmtUpd = $pdo->prepare("
                UPDATE inventory_items 
                SET quantity_on_hand = :qty, status = :status, updated_at = NOW()
                WHERE id = :id
            ");
            $stmtUpd->execute([
                'qty' => $newQty,
                'status' => $newStatus,
                'id' => $itemId
            ]);

            // Log movement
            $stmtMv = $pdo->prepare("
                INSERT INTO inventory_movements (
                    item_id, movement_type, quantity, batch_number, expiry_date,
                    recipient_resident_id, performed_by_user_id, remarks, created_at
                ) VALUES (
                    :item_id, 'dispensed', :qty, :batch, :expiry,
                    :resident_id, :user_id, :remarks, NOW()
                )
            ");
            $stmtMv->execute([
                'item_id' => $itemId,
                'qty' => $qty,
                'batch' => $item['batch_number'],
                'expiry' => $item['expiry_date'],
                'resident_id' => $residentId,
                'user_id' => $currentUser['id'],
                'remarks' => $remarks
            ]);

            log_audit('DISPENSE_INVENTORY', 'inventory', $itemId, "Dispensed -{$qty} of {$item['item_name']} to resident ID: " . ($residentId ?: 'N/A'));

            // Check if stock became low or out, create notification
            if ($newStatus === 'low_stock' || $newStatus === 'out_of_stock') {
                $admins = $pdo->query("SELECT id FROM users WHERE role IN ('admin', 'secretary') AND is_active = 1")->fetchAll(PDO::FETCH_COLUMN);
                foreach ($admins as $admId) {
                    create_notification(
                        $admId,
                        null,
                        "Low Stock Alert: {$item['item_name']}",
                        "{$item['item_name']} is currently at {$newQty} {$item['unit']}. Please arrange replenishment from RHU.",
                        'reminder',
                        'inventory/index.php'
                    );
                }
            }

            set_flash('success', "Dispensed {$qty} {$item['unit']} of {$item['item_name']}. Remaining: {$newQty}.");
            redirect('inventory/index.php');
        }
    }
}

// Filters
$categoryFilter = trim($_GET['category'] ?? '');
$statusFilter = trim($_GET['status'] ?? '');
$searchQuery = trim($_GET['search'] ?? '');

$sql = "SELECT * FROM inventory_items WHERE 1=1";
$params = [];

if ($categoryFilter !== '') {
    $sql .= " AND category = :cat";
    $params['cat'] = $categoryFilter;
}

if ($statusFilter !== '') {
    if ($statusFilter === 'expiring_soon') {
        $sql .= " AND expiry_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 60 DAY)";
    } else {
        $sql .= " AND status = :status";
        $params['status'] = $statusFilter;
    }
}

if ($searchQuery !== '') {
    $sql .= " AND (item_name LIKE :q OR item_code LIKE :q OR batch_number LIKE :q)";
    $params['q'] = '%' . $searchQuery . '%';
}

$sql .= " ORDER BY status = 'low_stock' DESC, status = 'out_of_stock' DESC, item_name ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$items = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Metrics
$countTotal = (int)$pdo->query("SELECT COUNT(*) FROM inventory_items")->fetchColumn();
$countLowStock = (int)$pdo->query("SELECT COUNT(*) FROM inventory_items WHERE status = 'low_stock' OR (quantity_on_hand <= minimum_stock_level AND quantity_on_hand > 0)")->fetchColumn();
$countOutOfStock = (int)$pdo->query("SELECT COUNT(*) FROM inventory_items WHERE quantity_on_hand = 0 OR status = 'out_of_stock'")->fetchColumn();
$countExpiringSoon = (int)$pdo->query("SELECT COUNT(*) FROM inventory_items WHERE expiry_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 60 DAY)")->fetchColumn();

// Recent movements for quick inspection
$recentMovements = $pdo->query("
    SELECT m.*, i.item_name, i.unit, u.name AS user_name, r.first_name, r.last_name
    FROM inventory_movements m
    JOIN inventory_items i ON m.item_id = i.id
    LEFT JOIN users u ON m.performed_by_user_id = u.id
    LEFT JOIN residents r ON m.recipient_resident_id = r.id
    ORDER BY m.created_at DESC
    LIMIT 8
")->fetchAll(PDO::FETCH_ASSOC);

$residents = $pdo->query("
    SELECT r.id, r.first_name, r.last_name, r.resident_code, h.household_number, h.purok 
    FROM residents r 
    LEFT JOIN households h ON r.household_id = h.id 
    ORDER BY r.last_name, r.first_name 
    LIMIT 200
")->fetchAll(PDO::FETCH_ASSOC);

include __DIR__ . '/../includes/header.php';
?>

<div class="space-y-4">
    <!-- Header Banner -->
    <div class="bg-white rounded-xl border border-slate-200 p-4 sm:p-5 shadow-sm flex flex-col md:flex-row md:items-center justify-between gap-3">
        <div>
            <div class="d-flex align-items-center gap-2 text-xs font-semibold text-emerald-700 uppercase tracking-wide mb-1">
                <i class="fa-solid fa-boxes-stacked text-emerald-600"></i>
                <span>Barangay Health Station &bull; Logistics & Pharmacy</span>
            </div>
            <h1 class="h4 font-bold text-slate-900 mb-0">Medicine & Medical Supplies Inventory</h1>
            <p class="text-xs text-slate-500 mb-0 mt-1">
                Monitor available essential medicines, vaccines, family planning commodities, first aid kits, and track stock dispensing during home visits.
            </p>
        </div>

        <div class="d-flex flex-wrap gap-2">
            <button type="button" class="btn btn-lgu shadow-sm d-flex align-items-center gap-1.5" data-bs-toggle="modal" data-bs-target="#dispenseModal">
                <i class="fa-solid fa-hand-holding-medical"></i>
                <span>Dispense Medicine</span>
            </button>
            <button type="button" class="btn btn-outline-primary d-flex align-items-center gap-1.5" data-bs-toggle="modal" data-bs-target="#stockInModal">
                <i class="fa-solid fa-arrow-down-to-bracket text-primary"></i>
                <span>Receive Stock In</span>
            </button>
            <?php if (has_role(['admin', 'secretary', 'health_officer'])): ?>
            <button type="button" class="btn btn-outline-secondary d-flex align-items-center gap-1.5" data-bs-toggle="modal" data-bs-target="#addItemModal">
                <i class="fa-solid fa-plus-circle text-emerald-700"></i>
                <span>New Item</span>
            </button>
            <?php endif; ?>
        </div>
    </div>

    <!-- Quick Metric Cards -->
    <div class="row g-2 g-md-3">
        <div class="col-6 col-md-3">
            <a href="<?= base_url('inventory/index.php') ?>" class="bg-white p-3 rounded-xl border <?= (empty($statusFilter) && empty($categoryFilter)) ? 'border-emerald-600 ring-2 ring-emerald-600/20' : 'border-slate-200' ?> shadow-sm d-block text-decoration-none">
                <span class="text-muted text-[11px] d-block fw-semibold uppercase">Total Catalogue</span>
                <h4 class="font-bold text-slate-900 mb-0"><?= $countTotal ?></h4>
                <span class="text-[10px] text-muted">Stocked item codes</span>
            </a>
        </div>
        <div class="col-6 col-md-3">
            <a href="<?= base_url('inventory/index.php?status=low_stock') ?>" class="bg-white p-3 rounded-xl border <?= $statusFilter === 'low_stock' ? 'border-amber-500 ring-2 ring-amber-500/20' : 'border-slate-200' ?> shadow-sm d-block text-decoration-none">
                <span class="text-amber-600 text-[11px] d-block fw-semibold uppercase"><i class="fa-solid fa-triangle-exclamation me-1"></i> Low Stock</span>
                <h4 class="font-bold text-amber-700 mb-0"><?= $countLowStock ?></h4>
                <span class="text-[10px] text-amber-600 fw-semibold">At or below reorder level</span>
            </a>
        </div>
        <div class="col-6 col-md-3">
            <a href="<?= base_url('inventory/index.php?status=out_of_stock') ?>" class="bg-white p-3 rounded-xl border <?= $statusFilter === 'out_of_stock' ? 'border-rose-500 ring-2 ring-rose-500/20' : 'border-slate-200' ?> shadow-sm d-block text-decoration-none">
                <span class="text-rose-600 text-[11px] d-block fw-semibold uppercase"><i class="fa-solid fa-circle-xmark me-1"></i> Out of Stock</span>
                <h4 class="font-bold text-rose-700 mb-0"><?= $countOutOfStock ?></h4>
                <span class="text-[10px] text-rose-600 fw-semibold">Zero balance remaining</span>
            </a>
        </div>
        <div class="col-6 col-md-3">
            <a href="<?= base_url('inventory/index.php?status=expiring_soon') ?>" class="bg-white p-3 rounded-xl border <?= $statusFilter === 'expiring_soon' ? 'border-purple-500 ring-2 ring-purple-500/20' : 'border-slate-200' ?> shadow-sm d-block text-decoration-none">
                <span class="text-purple-600 text-[11px] d-block fw-semibold uppercase"><i class="fa-solid fa-calendar-xmark me-1"></i> Expiring Soon</span>
                <h4 class="font-bold text-purple-700 mb-0"><?= $countExpiringSoon ?></h4>
                <span class="text-[10px] text-purple-600 fw-semibold">Expiring in &le; 60 days</span>
            </a>
        </div>
    </div>

    <!-- Filter & Search Bar -->
    <div class="bg-white rounded-xl border border-slate-200 p-3 sm:p-4 shadow-sm">
        <form method="GET" action="<?= base_url('inventory/index.php') ?>" class="row g-2 align-items-center">
            <div class="col-12 col-sm-4 col-lg-3">
                <label class="text-[11px] font-bold text-slate-500 uppercase">Search</label>
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-slate-50"><i class="fa-solid fa-magnifying-glass text-slate-400"></i></span>
                    <input type="text" name="search" value="<?= e($searchQuery) ?>" placeholder="Search medicine, code, batch..." class="form-control form-control-sm">
                </div>
            </div>

            <div class="col-6 col-sm-4 col-lg-3">
                <label class="text-[11px] font-bold text-slate-500 uppercase">Category</label>
                <select name="category" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="">All Categories</option>
                    <option value="medicine" <?= $categoryFilter === 'medicine' ? 'selected' : '' ?>>Essential Medicines</option>
                    <option value="vaccine" <?= $categoryFilter === 'vaccine' ? 'selected' : '' ?>>Vaccines & Biologicals</option>
                    <option value="first_aid" <?= $categoryFilter === 'first_aid' ? 'selected' : '' ?>>First Aid & Wound Care</option>
                    <option value="family_planning" <?= $categoryFilter === 'family_planning' ? 'selected' : '' ?>>Family Planning Commodities</option>
                    <option value="diagnostic" <?= $categoryFilter === 'diagnostic' ? 'selected' : '' ?>>Diagnostic Test Kits</option>
                    <option value="ppe" <?= $categoryFilter === 'ppe' ? 'selected' : '' ?>>PPE & Infection Control</option>
                    <option value="nutrition_supplement" <?= $categoryFilter === 'nutrition_supplement' ? 'selected' : '' ?>>Nutrition & Supplements</option>
                    <option value="other" <?= $categoryFilter === 'other' ? 'selected' : '' ?>>Other Supplies</option>
                </select>
            </div>

            <div class="col-6 col-sm-4 col-lg-3">
                <label class="text-[11px] font-bold text-slate-500 uppercase">Stock Health</label>
                <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="">All Stock Levels</option>
                    <option value="in_stock" <?= $statusFilter === 'in_stock' ? 'selected' : '' ?>>Adequate Stock</option>
                    <option value="low_stock" <?= $statusFilter === 'low_stock' ? 'selected' : '' ?>>Low Stock Warning</option>
                    <option value="out_of_stock" <?= $statusFilter === 'out_of_stock' ? 'selected' : '' ?>>Out of Stock</option>
                    <option value="expiring_soon" <?= $statusFilter === 'expiring_soon' ? 'selected' : '' ?>>Expiring Within 60 Days</option>
                </select>
            </div>

            <div class="col-12 col-lg-3 d-flex gap-2 align-self-end">
                <button type="submit" class="btn btn-sm btn-emerald w-100"><i class="fa-solid fa-filter me-1"></i> Filter</button>
                <a href="<?= base_url('inventory/index.php') ?>" class="btn btn-sm btn-outline-secondary" title="Reset Filters" aria-label="Reset Filters"><i class="fa-solid fa-rotate-left"></i></a>
            </div>
        </form>
    </div>

    <!-- Inventory Catalogue Table -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="p-3 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
            <span class="text-xs font-bold text-slate-700 uppercase tracking-wider">
                <i class="fa-solid fa-pills me-1 text-slate-500"></i> Stock Balances & Expiry Dates (<?= count($items) ?> items)
            </span>
            <span class="text-[11px] text-slate-500">
                Minimum stock levels configured per DOH standards
            </span>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 text-xs">
                <thead class="bg-slate-50 text-slate-600 font-semibold uppercase text-[10px] tracking-wider border-b border-slate-200">
                    <tr>
                        <th class="py-2.5 px-3">Item Code</th>
                        <th class="py-2.5 px-3">Medicine / Commodity Name</th>
                        <th class="py-2.5 px-3">Category</th>
                        <th class="py-2.5 px-3 text-center">Qty on Hand</th>
                        <th class="py-2.5 px-3">Min. Level</th>
                        <th class="py-2.5 px-3">Batch & Expiry</th>
                        <th class="py-2.5 px-3 text-center">Status</th>
                        <th class="py-2.5 px-3 text-end">Quick Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($items)): ?>
                        <tr>
                            <td colspan="8" class="py-8 text-center text-slate-400">
                                <i class="fa-solid fa-box-open text-3xl mb-2 text-slate-300 d-block"></i>
                                No inventory records found matching your filters.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($items as $item): 
                            $isLow = $item['quantity_on_hand'] <= $item['minimum_stock_level'] && $item['quantity_on_hand'] > 0;
                            $isOut = $item['quantity_on_hand'] == 0;
                            $isExpSoon = !empty($item['expiry_date']) && strtotime($item['expiry_date']) <= strtotime('+60 days') && strtotime($item['expiry_date']) >= strtotime('today');
                            $isExpired = !empty($item['expiry_date']) && strtotime($item['expiry_date']) < strtotime('today');

                            $badgeClass = 'bg-emerald-100 text-emerald-800 border-emerald-300';
                            $statusText = 'In Stock';

                            if ($isExpired) {
                                $badgeClass = 'bg-rose-200 text-rose-900 border-rose-400';
                                $statusText = 'Expired';
                            } elseif ($isOut) {
                                $badgeClass = 'bg-rose-100 text-rose-800 border-rose-300';
                                $statusText = 'Out of Stock';
                            } elseif ($isLow) {
                                $badgeClass = 'bg-amber-100 text-amber-800 border-amber-300';
                                $statusText = 'Low Stock';
                            }
                        ?>
                            <tr class="<?= $isOut ? 'bg-rose-50/20' : ($isLow ? 'bg-amber-50/20' : '') ?>">
                                <td class="px-3 py-3 font-mono font-bold text-slate-700 whitespace-nowrap">
                                    <?= e($item['item_code']) ?>
                                </td>
                                <td class="px-3 py-3">
                                    <div class="font-bold text-slate-900"><?= e($item['item_name']) ?></div>
                                    <?php if (!empty($item['description'])): ?>
                                        <div class="text-[11px] text-slate-500 line-clamp-1"><?= e($item['description']) ?></div>
                                    <?php endif; ?>
                                    <div class="text-[10px] text-slate-400 mt-0.5">
                                        <i class="fa-solid fa-location-dot me-1"></i> <?= e($item['storage_location'] ?? 'Health Center') ?> &bull; Source: <?= ucwords(str_replace('_', ' ', $item['source'])) ?>
                                    </div>
                                </td>
                                <td class="px-3 py-3 whitespace-nowrap">
                                    <span class="badge bg-slate-100 text-slate-700 border border-slate-200 uppercase text-[10px]">
                                        <?= ucwords(str_replace('_', ' ', $item['category'])) ?>
                                    </span>
                                </td>
                                <td class="px-3 py-3 text-center whitespace-nowrap">
                                    <span class="text-base font-black <?= $isOut ? 'text-rose-600' : ($isLow ? 'text-amber-600' : 'text-slate-800') ?>">
                                        <?= number_format($item['quantity_on_hand']) ?>
                                    </span>
                                    <span class="text-[11px] text-slate-500"><?= e($item['unit']) ?></span>
                                </td>
                                <td class="px-3 py-3 whitespace-nowrap text-slate-500">
                                    <?= number_format($item['minimum_stock_level']) ?> <?= e($item['unit']) ?>
                                </td>
                                <td class="px-3 py-3 whitespace-nowrap">
                                    <?php if (!empty($item['expiry_date'])): ?>
                                        <div class="font-bold <?= $isExpired ? 'text-rose-600' : ($isExpSoon ? 'text-purple-600' : 'text-slate-700') ?>">
                                            <?= date('M d, Y', strtotime($item['expiry_date'])) ?>
                                        </div>
                                        <div class="text-[10px] text-slate-400">
                                            Lot #<?= e($item['batch_number'] ?: 'N/A') ?>
                                        </div>
                                    <?php else: ?>
                                        <span class="text-slate-400 italic">No expiry specified</span>
                                    <?php endif; ?>
                                </td>
                                <td class="px-3 py-3 text-center whitespace-nowrap">
                                    <span class="badge border <?= $badgeClass ?> font-semibold uppercase text-[10px] px-2 py-0.5">
                                        <?= $statusText ?>
                                    </span>
                                </td>
                                <td class="px-3 py-3 text-end whitespace-nowrap">
                                    <div class="btn-group btn-group-sm">
                                        <button type="button" 
                                                class="btn btn-outline-success py-1 px-2 text-xs" 
                                                title="Dispense to resident"
                                                onclick='quickDispense(<?= json_encode($item) ?>)'>
                                            <i class="fa-solid fa-hand-holding-medical"></i> Dispense
                                        </button>
                                        <button type="button" 
                                                class="btn btn-outline-primary py-1 px-2 text-xs" 
                                                title="Receive stock-in"
                                                onclick='quickStockIn(<?= json_encode($item) ?>)'>
                                            <i class="fa-solid fa-plus"></i> In
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Recent Inventory Movements Log -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-4">
        <h6 class="text-xs font-bold text-slate-700 uppercase tracking-wider mb-3">
            <i class="fa-solid fa-clock-rotate-left me-1 text-emerald-600"></i> Recent Stock Transactions (Stock-in & Dispensing)
        </h6>
        <div class="table-responsive">
            <table class="table table-sm table-hover align-middle mb-0 text-xs">
                <thead class="text-slate-500 uppercase text-[10px]">
                    <tr>
                        <th>Date & Time</th>
                        <th>Type</th>
                        <th>Commodity</th>
                        <th>Quantity</th>
                        <th>Recipient / Source</th>
                        <th>Handled By</th>
                        <th>Remarks</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($recentMovements)): ?>
                        <tr><td colspan="7" class="text-muted text-center py-3">No stock transactions recorded yet.</td></tr>
                    <?php else: ?>
                        <?php foreach ($recentMovements as $mv): ?>
                            <tr>
                                <td class="text-slate-500"><?= date('M d, Y h:i A', strtotime($mv['created_at'])) ?></td>
                                <td>
                                    <?php if ($mv['movement_type'] === 'stock_in'): ?>
                                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle uppercase text-[9px]"><i class="fa-solid fa-arrow-down me-1"></i> Stock-In</span>
                                    <?php elseif ($mv['movement_type'] === 'dispensed'): ?>
                                        <span class="badge bg-emerald-100 text-emerald-800 border border-emerald-300 uppercase text-[9px]"><i class="fa-solid fa-arrow-up me-1"></i> Dispensed</span>
                                    <?php else: ?>
                                        <span class="badge bg-slate-100 text-slate-700 uppercase text-[9px]"><?= e($mv['movement_type']) ?></span>
                                    <?php endif; ?>
                                </td>
                                <td class="font-bold text-slate-800"><?= e($mv['item_name']) ?></td>
                                <td class="font-black <?= $mv['movement_type'] === 'stock_in' ? 'text-primary' : 'text-emerald-700' ?>">
                                    <?= $mv['movement_type'] === 'stock_in' ? '+' : '-' ?><?= number_format($mv['quantity']) ?> <?= e($mv['unit']) ?>
                                </td>
                                <td>
                                    <?php if ($mv['recipient_resident_id']): ?>
                                        <span class="text-slate-800 font-medium"><?= e($mv['last_name'] . ', ' . $mv['first_name']) ?></span>
                                    <?php else: ?>
                                        <span class="text-slate-400">RHU / Internal Dispense</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-slate-600"><?= e($mv['user_name'] ?? 'System') ?></td>
                                <td class="text-slate-500 font-mono text-[11px]"><?= e($mv['remarks'] ?? '-') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal: Dispense Medicine to Resident -->
<div class="modal fade" id="dispenseModal" tabindex="-1" aria-labelledby="dispenseModalLabel" aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <form method="POST" action="<?= base_url('inventory/index.php') ?>" class="modal-content">
            <input type="hidden" name="action" value="dispense">
            <div class="modal-header bg-slate-50 border-b border-slate-200">
                <h5 class="modal-title font-bold text-slate-800 text-sm" id="dispenseModalLabel">
                    <i class="fa-solid fa-hand-holding-medical text-emerald-600 me-2"></i> Dispense Medicine / Health Supplies
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4 space-y-3">
                <div>
                    <label class="form-label text-xs font-bold uppercase text-slate-600">Select Item <span class="text-rose-500">*</span></label>
                    <select name="item_id" id="dispense_item_id" required class="form-select form-select-sm">
                        <option value="">-- Choose Commodity --</option>
                        <?php foreach ($items as $it): ?>
                            <?php if ($it['quantity_on_hand'] > 0): ?>
                                <option value="<?= $it['id'] ?>">
                                    <?= e($it['item_name']) ?> (Stock: <?= $it['quantity_on_hand'] ?> <?= e($it['unit']) ?>)
                                </option>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="row g-2">
                    <div class="col-6">
                        <label class="form-label text-xs font-bold uppercase text-slate-600">Quantity to Dispense <span class="text-rose-500">*</span></label>
                        <input type="number" name="quantity" min="1" value="1" required class="form-control form-control-sm">
                    </div>
                    <div class="col-6">
                        <label class="form-label text-xs font-bold uppercase text-slate-600">Recipient Resident</label>
                        <select name="resident_id" class="form-select form-select-sm">
                            <option value="">-- Community / Clinic Release --</option>
                            <?php foreach ($residents as $r): ?>
                                <option value="<?= $r['id'] ?>">
                                    <?= e($r['last_name'] . ', ' . $r['first_name']) ?> (<?= e($r['purok'] ?? 'Purok') ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="form-label text-xs font-bold uppercase text-slate-600">Purpose / Consultation Reason</label>
                    <textarea name="remarks" rows="2" placeholder="e.g. 7-day maintenance dose, home visit for fever, prenatal vitamin pack" class="form-control form-control-sm"></textarea>
                </div>
            </div>
            <div class="modal-footer bg-slate-50 border-t border-slate-200">
                <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-sm btn-emerald font-semibold px-4"><i class="fa-solid fa-check me-1"></i> Confirm Dispense</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Stock In (Replenish Supplies) -->
<div class="modal fade" id="stockInModal" tabindex="-1" aria-labelledby="stockInModalLabel" aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <form method="POST" action="<?= base_url('inventory/index.php') ?>" class="modal-content">
            <input type="hidden" name="action" value="stock_in">
            <div class="modal-header bg-slate-50 border-b border-slate-200">
                <h5 class="modal-title font-bold text-slate-800 text-sm" id="stockInModalLabel">
                    <i class="fa-solid fa-arrow-down-to-bracket text-primary me-2"></i> Stock-In Replenishment
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4 space-y-3">
                <div>
                    <label class="form-label text-xs font-bold uppercase text-slate-600">Select Item <span class="text-rose-500">*</span></label>
                    <select name="item_id" id="stock_in_item_id" required class="form-select form-select-sm">
                        <option value="">-- Choose Commodity to Replenish --</option>
                        <?php foreach ($items as $it): ?>
                            <option value="<?= $it['id'] ?>">
                                <?= e($it['item_name']) ?> (Current: <?= $it['quantity_on_hand'] ?> <?= e($it['unit']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="row g-2">
                    <div class="col-6">
                        <label class="form-label text-xs font-bold uppercase text-slate-600">Quantity Received <span class="text-rose-500">*</span></label>
                        <input type="number" name="quantity" min="1" value="50" required class="form-control form-control-sm">
                    </div>
                    <div class="col-6">
                        <label class="form-label text-xs font-bold uppercase text-slate-600">Lot / Batch Number</label>
                        <input type="text" name="batch_number" placeholder="e.g. LOT-2026-X" class="form-control form-control-sm">
                    </div>
                </div>

                <div class="row g-2">
                    <div class="col-12">
                        <label class="form-label text-xs font-bold uppercase text-slate-600">Expiry Date</label>
                        <input type="date" name="expiry_date" class="form-control form-control-sm">
                    </div>
                </div>

                <div>
                    <label class="form-label text-xs font-bold uppercase text-slate-600">Delivery / Allocation Remarks</label>
                    <input type="text" name="remarks" placeholder="e.g. DOH quarterly allocation from New Lucena RHU" class="form-control form-control-sm">
                </div>
            </div>
            <div class="modal-footer bg-slate-50 border-t border-slate-200">
                <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-sm btn-primary font-semibold px-4"><i class="fa-solid fa-save me-1"></i> Record Stock-In</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Create New Item Catalogue Entry -->
<div class="modal fade" id="createItemModal" tabindex="-1" aria-labelledby="createItemModalLabel" aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <form method="POST" action="<?= base_url('inventory/index.php') ?>" class="modal-content">
            <input type="hidden" name="action" value="create_item">
            <div class="modal-header bg-slate-50 border-b border-slate-200">
                <h5 class="modal-title font-bold text-slate-800 text-sm" id="createItemModalLabel">
                    <i class="fa-solid fa-plus-circle text-emerald-600 me-2"></i> Register New Commodity in Catalogue
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4 space-y-3">
                <div class="row g-3">
                    <div class="col-12 col-md-4">
                        <label class="form-label text-xs font-bold uppercase text-slate-600">Item Code (Optional)</label>
                        <input type="text" name="item_code" placeholder="Auto-generated if empty" class="form-control form-control-sm">
                    </div>
                    <div class="col-12 col-md-8">
                        <label class="form-label text-xs font-bold uppercase text-slate-600">Commodity Name <span class="text-rose-500">*</span></label>
                        <input type="text" name="item_name" required placeholder="e.g. Amlodipine 5mg Tablet" class="form-control form-control-sm">
                    </div>

                    <div class="col-12 col-md-4">
                        <label class="form-label text-xs font-bold uppercase text-slate-600">Category <span class="text-rose-500">*</span></label>
                        <select name="category" required class="form-select form-select-sm">
                            <option value="medicine">Essential Medicine</option>
                            <option value="vaccine">Vaccine & Biological</option>
                            <option value="first_aid">First Aid & Wound Care</option>
                            <option value="family_planning">Family Planning</option>
                            <option value="diagnostic">Diagnostic Test Kit</option>
                            <option value="ppe">PPE / Infection Control</option>
                            <option value="nutrition_supplement">Nutrition & Vitamins</option>
                            <option value="other">Other</option>
                        </select>
                    </div>

                    <div class="col-12 col-md-4">
                        <label class="form-label text-xs font-bold uppercase text-slate-600">Unit of Measure <span class="text-rose-500">*</span></label>
                        <select name="unit" required class="form-select form-select-sm">
                            <option value="tablets">Tablets</option>
                            <option value="capsules">Capsules</option>
                            <option value="vials">Vials</option>
                            <option value="bottles">Bottles</option>
                            <option value="boxes">Boxes</option>
                            <option value="packs">Packs</option>
                            <option value="kits">Kits</option>
                            <option value="pieces">Pieces</option>
                        </select>
                    </div>

                    <div class="col-12 col-md-4">
                        <label class="form-label text-xs font-bold uppercase text-slate-600">Source Allocation</label>
                        <select name="source" class="form-select form-select-sm">
                            <option value="rhu_allocation">RHU Allocation</option>
                            <option value="doh_provision">DOH Provision</option>
                            <option value="lgu_procured">Barangay LGU Procured</option>
                            <option value="donation">Donation</option>
                        </select>
                    </div>

                    <div class="col-6 col-md-3">
                        <label class="form-label text-xs font-bold uppercase text-slate-600">Initial Quantity</label>
                        <input type="number" name="initial_quantity" min="0" value="0" class="form-control form-control-sm">
                    </div>

                    <div class="col-6 col-md-3">
                        <label class="form-label text-xs font-bold uppercase text-slate-600">Min. Alert Level</label>
                        <input type="number" name="minimum_stock_level" min="1" value="20" class="form-control form-control-sm">
                    </div>

                    <div class="col-6 col-md-3">
                        <label class="form-label text-xs font-bold uppercase text-slate-600">Batch / Lot #</label>
                        <input type="text" name="batch_number" placeholder="Optional" class="form-control form-control-sm">
                    </div>

                    <div class="col-6 col-md-3">
                        <label class="form-label text-xs font-bold uppercase text-slate-600">Expiry Date</label>
                        <input type="date" name="expiry_date" class="form-control form-control-sm">
                    </div>

                    <div class="col-12">
                        <label class="form-label text-xs font-bold uppercase text-slate-600">Storage Location</label>
                        <input type="text" name="storage_location" value="Barangay Pasil Health Station Cabinet" class="form-control form-control-sm">
                    </div>

                    <div class="col-12">
                        <label class="form-label text-xs font-bold uppercase text-slate-600">Description / Clinical Remarks</label>
                        <textarea name="description" rows="2" placeholder="Indications, dosage guidelines, or special storage requirements (e.g., keep refrigerated)" class="form-control form-control-sm"></textarea>
                    </div>
                </div>
            </div>
            <div class="modal-footer bg-slate-50 border-t border-slate-200">
                <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-sm btn-emerald font-semibold px-4"><i class="fa-solid fa-save me-1"></i> Register Item</button>
            </div>
        </form>
    </div>
</div>

<script>
function quickDispense(item) {
    document.getElementById('dispense_item_id').value = item.id;
    new bootstrap.Modal(document.getElementById('dispenseModal')).show();
}

function quickStockIn(item) {
    document.getElementById('stock_in_item_id').value = item.id;
    new bootstrap.Modal(document.getElementById('stockInModal')).show();
}
</script>

<!-- Modal 3: Add New Inventory Item Catalogue -->
<div class="modal fade" id="addItemModal" tabindex="-1" aria-labelledby="addItemModalLabel" aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <form method="POST" action="<?= base_url('inventory/index.php') ?>" class="modal-content">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="create_item">
            <div class="modal-header bg-slate-900 text-white">
                <h5 class="modal-title font-bold text-sm" id="addItemModalLabel">
                    <i class="fa-solid fa-box-medical text-emerald-400 me-2"></i> Register New Commodity / Medicine Catalogue
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4 space-y-3 text-xs">
                <div class="row g-2">
                    <div class="col-md-6">
                        <label class="form-label font-bold uppercase text-slate-600">Item / Medicine Name *</label>
                        <input type="text" name="item_name" required placeholder="e.g. Paracetamol 500mg, Amoxicillin 500mg" class="form-control form-control-sm">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label font-bold uppercase text-slate-600">Category *</label>
                        <select name="category" required class="form-select form-select-sm">
                            <option value="medicine" selected>Medicine / Tablet</option>
                            <option value="vaccine">Vaccine / Biological</option>
                            <option value="vitamin">Vitamins & Micronutrients</option>
                            <option value="first_aid">First Aid & Dressings</option>
                            <option value="sanitation">Sanitation Supplies</option>
                            <option value="equipment">Medical Equipment</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label font-bold uppercase text-slate-600">Dispensing Unit *</label>
                        <input type="text" name="unit" value="tablets" placeholder="tablets, vials, boxes" required class="form-control form-control-sm">
                    </div>
                </div>

                <div class="row g-2">
                    <div class="col-md-3">
                        <label class="form-label font-bold uppercase text-slate-600">Item Code (Optional)</label>
                        <input type="text" name="item_code" placeholder="Auto-generated if blank" class="form-control form-control-sm font-mono">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label font-bold uppercase text-slate-600">Initial Quantity</label>
                        <input type="number" name="initial_quantity" min="0" value="0" class="form-control form-control-sm">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label font-bold uppercase text-slate-600">Reorder Threshold *</label>
                        <input type="number" name="minimum_stock_level" min="1" value="20" required class="form-control form-control-sm">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label font-bold uppercase text-slate-600">Allocation Source</label>
                        <select name="source" class="form-select form-select-sm">
                            <option value="rhu_allocation" selected>RHU New Lucena Allocation</option>
                            <option value="doh_procured">DOH National Program</option>
                            <option value="lgu_procured">Barangay LGU Purchase</option>
                            <option value="donation">Donation / Medical Mission</option>
                        </select>
                    </div>
                </div>

                <div class="row g-2">
                    <div class="col-md-4">
                        <label class="form-label font-bold uppercase text-slate-600">Batch / Lot Number</label>
                        <input type="text" name="batch_number" placeholder="e.g. B-2026-X4" class="form-control form-control-sm font-mono">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label font-bold uppercase text-slate-600">Expiry Date</label>
                        <input type="date" name="expiry_date" class="form-control form-control-sm">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label font-bold uppercase text-slate-600">Storage Location</label>
                        <input type="text" name="storage_location" value="Health Station Medicine Cabinet" class="form-control form-control-sm">
                    </div>
                </div>

                <div>
                    <label class="form-label font-bold uppercase text-slate-600">Description / Dosage Instructions</label>
                    <textarea name="description" rows="2" placeholder="e.g. Standard antipyretic/analgesic. For fever and mild-to-moderate pain." class="form-control form-control-sm"></textarea>
                </div>
            </div>
            <div class="modal-footer bg-slate-50 border-t border-slate-200">
                <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-sm btn-primary font-semibold px-4"><i class="fa-solid fa-plus me-1"></i> Save to Catalogue</button>
            </div>
        </form>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>

