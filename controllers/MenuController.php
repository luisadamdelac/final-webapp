<?php
require_once __DIR__ . '/../models/MenuItem.php';
require_once __DIR__ . '/../models/MenuCategory.php';
require_once __DIR__ . '/../helpers/functions.php';

class MenuController {
    private $menuItemModel;
    private $menuCategoryModel;

    public function __construct() {
        $this->menuItemModel = new MenuItem();
        $this->menuCategoryModel = new MenuCategory();
    }

    public function getAllItems() {
        $stmt = $this->menuItemModel->read();
        $items = [];
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $items[] = $row;
        }
        return $items;
    }

    public function getItem($id) {
        $stmt = $this->menuItemModel->read($id);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function createItem($data) {
        // Validate input
        if (empty($data['item_name']) || empty($data['price']) || empty($data['category_id'])) {
            return ['success' => false, 'message' => 'Item name, price, and category are required'];
        }

        $data['is_available'] = isset($data['is_available']) ? 1 : 0;

        if ($this->menuItemModel->create($data)) {
            return ['success' => true, 'message' => 'Menu item created successfully'];
        }

        return ['success' => false, 'message' => 'Failed to create menu item'];
    }

    public function updateItem($id, $data) {
        // Validate input
        if (empty($data['item_name']) || empty($data['price']) || empty($data['category_id'])) {
            return ['success' => false, 'message' => 'Item name, price, and category are required'];
        }

        $data['is_available'] = isset($data['is_available']) ? 1 : 0;

        if ($this->menuItemModel->update($id, $data)) {
            return ['success' => true, 'message' => 'Menu item updated successfully'];
        }

        return ['success' => false, 'message' => 'Failed to update menu item'];
    }

    public function deleteItem($id) {
        if ($this->menuItemModel->delete($id)) {
            return ['success' => true, 'message' => 'Menu item deleted successfully'];
        }

        return ['success' => false, 'message' => 'Failed to delete menu item'];
    }

    public function getAllCategories() {
        $stmt = $this->menuCategoryModel->read();
        $categories = [];
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $categories[] = $row;
        }
        return $categories;
    }

    public function getCategory($id) {
        $stmt = $this->menuCategoryModel->read($id);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function createCategory($data) {
        // Validate input
        if (empty($data['category_name'])) {
            return ['success' => false, 'message' => 'Category name is required'];
        }

        $data['is_active'] = isset($data['is_active']) ? 1 : 0;
        $data['display_order'] = $data['display_order'] ?? 0;

        if ($this->menuCategoryModel->create($data)) {
            return ['success' => true, 'message' => 'Category created successfully'];
        }

        return ['success' => false, 'message' => 'Failed to create category'];
    }

    public function updateCategory($id, $data) {
        // Validate input
        if (empty($data['category_name'])) {
            return ['success' => false, 'message' => 'Category name is required'];
        }

        $data['is_active'] = isset($data['is_active']) ? 1 : 0;

        if ($this->menuCategoryModel->update($id, $data)) {
            return ['success' => true, 'message' => 'Category updated successfully'];
        }

        return ['success' => false, 'message' => 'Failed to update category'];
    }

    public function deleteCategory($id) {
        if ($this->menuCategoryModel->delete($id)) {
            return ['success' => true, 'message' => 'Category deleted successfully'];
        }

        return ['success' => false, 'message' => 'Failed to delete category'];
    }

    public function getItemsByCategory($categoryId) {
        $stmt = $this->menuItemModel->getByCategory($categoryId);
        $items = [];
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $items[] = $row;
        }
        return $items;
    }

    public function searchItems($searchTerm) {
        $stmt = $this->menuItemModel->search($searchTerm);
        $items = [];
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $items[] = $row;
        }
        return $items;
    }

    public function getAllMenuItems() {
        return $this->getAllItems();
    }

    public function getMenuItemById($id) {
        return $this->getItem($id);
    }
}
?>
