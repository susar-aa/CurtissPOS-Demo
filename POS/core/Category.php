<?php
/**
 * Curtiss POS - Category Core Component
 */

require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/Logger.php';
require_once __DIR__ . '/Audit.php';

class Category
{
    public static function all(bool $activeOnly = false, ?int $branchId = null): array
    {
        try {
            $activeBranchId = $branchId ?: (int)($_SESSION['branch_id'] ?? $_SESSION['active_branch_id'] ?? 1);
            $sql = "SELECT * FROM categories WHERE branch_id = :branch_id AND deleted_at IS NULL";
            if ($activeOnly) {
                $sql .= " AND status = 'active'";
            }
            $sql .= " ORDER BY name ASC";
            return Database::fetchAll($sql, [':branch_id' => $activeBranchId]);
        } catch (Throwable $e) {
            Logger::error("Failed to fetch categories: " . $e->getMessage(), $e);
            return [];
        }
    }

    public static function find(int $id, ?int $branchId = null): ?array
    {
        try {
            $activeBranchId = $branchId ?: (int)($_SESSION['branch_id'] ?? $_SESSION['active_branch_id'] ?? 1);
            return Database::fetchOne("SELECT * FROM categories WHERE id = :id AND branch_id = :branch_id AND deleted_at IS NULL", [
                ':id'        => $id,
                ':branch_id' => $activeBranchId
            ]);
        } catch (Throwable $e) {
            Logger::error("Failed to find category #$id: " . $e->getMessage(), $e);
            return null;
        }
    }

    public static function create(string $name, string $status = 'active', ?int $branchId = null): array
    {
        $name = trim($name);
        if (empty($name)) {
            return ['success' => false, 'message' => 'Category name is required.'];
        }

        $activeBranchId = $branchId ?: (int)($_SESSION['branch_id'] ?? $_SESSION['active_branch_id'] ?? 1);

        $existing = Database::fetchOne("
            SELECT id FROM categories 
            WHERE LOWER(name) = LOWER(:name) AND branch_id = :branch_id AND deleted_at IS NULL
        ", [
            ':name'      => $name,
            ':branch_id' => $activeBranchId
        ]);

        if ($existing) {
            return ['success' => false, 'message' => 'A category with this name already exists in this branch.'];
        }

        try {
            Database::execute("
                INSERT INTO categories (branch_id, name, status) VALUES (:branch_id, :name, :status)
            ", [
                ':branch_id' => $activeBranchId,
                ':name'      => $name,
                ':status'    => $status === 'inactive' ? 'inactive' : 'active'
            ]);

            $newId = Database::lastInsertId();
            Audit::log('CATEGORY_CREATED', 'categories', (string)$newId, null, [
                'branch_id' => $activeBranchId,
                'name'      => $name,
                'status'    => $status
            ]);
            return ['success' => true, 'id' => $newId, 'message' => 'Category created successfully.'];
        } catch (Throwable $e) {
            Logger::error("Failed to create category: " . $e->getMessage(), $e);
            return ['success' => false, 'message' => 'Database error while creating category.'];
        }
    }

    public static function update(int $id, string $name, string $status, ?int $branchId = null): array
    {
        $name = trim($name);
        if (empty($name)) {
            return ['success' => false, 'message' => 'Category name is required.'];
        }

        $activeBranchId = $branchId ?: (int)($_SESSION['branch_id'] ?? $_SESSION['active_branch_id'] ?? 1);
        $category = self::find($id, $activeBranchId);
        if (!$category) {
            return ['success' => false, 'message' => 'Category not found in active branch.'];
        }

        $existing = Database::fetchOne("
            SELECT id FROM categories 
            WHERE LOWER(name) = LOWER(:name) AND id != :id AND branch_id = :branch_id AND deleted_at IS NULL
        ", [
            ':name'      => $name,
            ':id'        => $id,
            ':branch_id' => $activeBranchId
        ]);

        if ($existing) {
            return ['success' => false, 'message' => 'Another category with this name already exists in this branch.'];
        }

        try {
            Database::execute("
                UPDATE categories SET name = :name, status = :status, updated_at = NOW() 
                WHERE id = :id AND branch_id = :branch_id
            ", [
                ':name'      => $name,
                ':status'    => $status === 'inactive' ? 'inactive' : 'active',
                ':id'        => $id,
                ':branch_id' => $activeBranchId
            ]);

            Audit::log('CATEGORY_UPDATED', 'categories', (string)$id, $category, [
                'branch_id' => $activeBranchId,
                'name'      => $name,
                'status'    => $status
            ]);
            return ['success' => true, 'message' => 'Category updated successfully.'];
        } catch (Throwable $e) {
            Logger::error("Failed to update category #$id: " . $e->getMessage(), $e);
            return ['success' => false, 'message' => 'Database error while updating category.'];
        }
    }

    public static function toggleStatus(int $id, ?int $branchId = null): array
    {
        $activeBranchId = $branchId ?: (int)($_SESSION['branch_id'] ?? $_SESSION['active_branch_id'] ?? 1);
        $category = self::find($id, $activeBranchId);
        if (!$category) {
            return ['success' => false, 'message' => 'Category not found in active branch.'];
        }

        $newStatus = ($category['status'] === 'active') ? 'inactive' : 'active';
        try {
            Database::execute("UPDATE categories SET status = :status WHERE id = :id AND branch_id = :branch_id", [
                ':status'    => $newStatus,
                ':id'        => $id,
                ':branch_id' => $activeBranchId
            ]);

            Audit::log('CATEGORY_STATUS_TOGGLED', 'categories', (string)$id, ['status' => $category['status']], ['status' => $newStatus]);
            return ['success' => true, 'message' => "Category status updated to $newStatus."];
        } catch (Throwable $e) {
            Logger::error("Failed to toggle category status #$id: " . $e->getMessage(), $e);
            return ['success' => false, 'message' => 'Database error.'];
        }
    }

    public static function deleted(?int $branchId = null): array
    {
        try {
            $activeBranchId = $branchId ?: (int)($_SESSION['branch_id'] ?? $_SESSION['active_branch_id'] ?? 1);
            return Database::fetchAll("SELECT * FROM categories WHERE branch_id = :branch_id AND deleted_at IS NOT NULL ORDER BY deleted_at DESC", [
                ':branch_id' => $activeBranchId
            ]);
        } catch (Throwable $e) {
            Logger::error("Failed to fetch deleted categories: " . $e->getMessage(), $e);
            return [];
        }
    }

    public static function delete(int $id, ?int $branchId = null): array
    {
        $activeBranchId = $branchId ?: (int)($_SESSION['branch_id'] ?? $_SESSION['active_branch_id'] ?? 1);
        $category = self::find($id, $activeBranchId);
        if (!$category) {
            return ['success' => false, 'message' => 'Category not found in active branch.'];
        }

        try {
            $linkedCount = (int)(Database::fetchOne("
                SELECT COUNT(*) as cnt FROM products WHERE category_id = :id AND branch_id = :branch_id AND deleted_at IS NULL
            ", [
                ':id'        => $id,
                ':branch_id' => $activeBranchId
            ])['cnt'] ?? 0);

            Database::execute("UPDATE categories SET deleted_at = NOW() WHERE id = :id AND branch_id = :branch_id", [
                ':id'        => $id,
                ':branch_id' => $activeBranchId
            ]);

            Audit::log('CATEGORY_DELETED', 'categories', (string)$id, $category, ['deleted_at' => date('Y-m-d H:i:s')]);

            $msg = $linkedCount > 0 
                ? "Category moved to Deleted Categories trash bin (linked to $linkedCount product(s))." 
                : "Category moved to Deleted Categories trash bin.";

            return ['success' => true, 'message' => $msg];
        } catch (Throwable $e) {
            Logger::error("Failed to delete category #$id: " . $e->getMessage(), $e);
            return ['success' => false, 'message' => 'Database error while deleting category.'];
        }
    }

    public static function restore(int $id, ?int $branchId = null): array
    {
        try {
            $activeBranchId = $branchId ?: (int)($_SESSION['branch_id'] ?? $_SESSION['active_branch_id'] ?? 1);
            $category = Database::fetchOne("SELECT * FROM categories WHERE id = :id AND branch_id = :branch_id AND deleted_at IS NOT NULL", [
                ':id'        => $id,
                ':branch_id' => $activeBranchId
            ]);
            if (!$category) {
                return ['success' => false, 'message' => 'Deleted category record not found in active branch.'];
            }

            $existing = Database::fetchOne("
                SELECT id FROM categories 
                WHERE LOWER(name) = LOWER(:name) AND branch_id = :branch_id AND deleted_at IS NULL AND id != :id
            ", [
                ':name'      => $category['name'],
                ':branch_id' => $activeBranchId,
                ':id'        => $id
            ]);

            if ($existing) {
                return ['success' => false, 'message' => 'Cannot restore: an active category with the name "' . $category['name'] . '" already exists in this branch.'];
            }

            Database::execute("UPDATE categories SET deleted_at = NULL WHERE id = :id AND branch_id = :branch_id", [
                ':id'        => $id,
                ':branch_id' => $activeBranchId
            ]);

            Audit::log('CATEGORY_RESTORED', 'categories', (string)$id, ['deleted_at' => $category['deleted_at']], ['restored_at' => date('Y-m-d H:i:s')]);
            return ['success' => true, 'message' => 'Category restored successfully.'];
        } catch (Throwable $e) {
            Logger::error("Failed to restore category #$id: " . $e->getMessage(), $e);
            return ['success' => false, 'message' => 'Database error while restoring category.'];
        }
    }
}
