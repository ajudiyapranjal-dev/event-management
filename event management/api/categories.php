<?php
require_once 'config.php';

// Handle both GET parameters and JSON/POST data for actions
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    // For GET requests, check query parameters first, then try JSON body
    if (isset($_GET['action'])) {
        $action = $_GET['action'];
        $input = $_GET;
    } else {
        // Try to read JSON from request body for GET request
        $json_input = json_decode(file_get_contents('php://input'), true);
        if ($json_input && isset($json_input['action'])) {
            $action = $json_input['action'];
            $input = $json_input;
        } else {
            $action = 'get_categories';
            $input = $_GET;
        }
    }
} else {
    // For POST requests, check JSON data or POST data
    $input = json_decode(file_get_contents('php://input'), true);
    if (!$input || !isset($input['action'])) {
        $input = $_POST;
    }
    $action = isset($input['action']) ? $input['action'] : 'get_categories';
}

// Handle different actions
switch ($action) {
    case 'get_categories':
        // Get all categories with pagination
        $page = isset($input['page']) ? (int)$input['page'] : (isset($_GET['page']) ? (int)$_GET['page'] : 1);
        $limit = isset($input['limit']) ? (int)$input['limit'] : (isset($_GET['limit']) ? (int)$_GET['limit'] : 10);
        $offset = ($page - 1) * $limit;
        
        $query = "SELECT * FROM categories WHERE status = 'active' ORDER BY created_at DESC LIMIT ? OFFSET ?";
        
        $stmt = $connection->prepare($query);
        $stmt->bind_param("ii", $limit, $offset);
        $stmt->execute();
        $result = $stmt->get_result();
        $categories = $result->fetch_all(MYSQLI_ASSOC);
        
        // Get total count for pagination
        $count_query = "SELECT COUNT(*) as total FROM categories WHERE status = 'active'";
        $total_result = fetch_one($count_query);
        $total = $total_result['total'];
        
        $response = [
            'categories' => $categories,
            'pagination' => [
                'current_page' => $page,
                'per_page' => $limit,
                'total' => $total,
                'total_pages' => ceil($total / $limit)
            ]
        ];
        
        api_response(true, 'Categories retrieved successfully', $response);
        break;
        
    case 'get_category':
        // Get single category
        $category_id = isset($input['id']) ? (int)$input['id'] : (isset($input['category_id']) ? (int)$input['category_id'] : 0);
        
        if (!$category_id) {
            api_response(false, 'Category ID is required');
        }
        
        $query = "SELECT * FROM categories WHERE id = ? AND status = 'active'";
        
        $stmt = $connection->prepare($query);
        $stmt->bind_param("i", $category_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $category = $result->fetch_assoc();
        
        if ($category) {
            // Add full URL for image if exists
            $category_image_url = null;
            if ($category['image']) {
                $category_image_url = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https://' : 'http://') . 
                                      $_SERVER['HTTP_HOST'] . 
                                      dirname(dirname($_SERVER['SCRIPT_NAME'])) . '/' . 
                                      $category['image'];
            }
            $category['image'] = $category_image_url;
            
            api_response(true, 'Category retrieved successfully', $category);
        } else {
            api_response(false, 'Category not found');
        }
        break;
        
    case 'add_category':
        // Add new category
        $name = sanitize_input($input['name']);
        $description = isset($input['description']) ? sanitize_input($input['description']) : '';
        $status = isset($input['status']) ? sanitize_input($input['status']) : 'active';
        $image = isset($input['image']) ? sanitize_input($input['image']) : null;

        // Validate required fields
        if (empty($name)) {
            api_response(false, 'Category name is required');
        }

        // Validate status
        $valid_statuses = ['active', 'inactive'];
        if (!in_array($status, $valid_statuses)) {
            api_response(false, 'Invalid status. Use active or inactive.');
        }

        // Check if category already exists
        $check_query = "SELECT id FROM categories WHERE name = ?";
        $check_stmt = $connection->prepare($check_query);
        $check_stmt->bind_param("s", $name);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();
        
        if ($check_result->num_rows > 0) {
            api_response(false, 'Category with this name already exists');
        }

        // Insert category into database
        $query = "INSERT INTO categories (name, description, image, status) VALUES (?, ?, ?, ?)";

        $stmt = $connection->prepare($query);
        $stmt->bind_param("ssss", $name, $description, $image, $status);

        if ($stmt->execute()) {
            $category_id = $connection->insert_id;
            
            $category_data = [
                'id' => $category_id,
                'name' => $name,
                'description' => $description,
                'image' => $image,
                'status' => $status
            ];
            
            api_response(true, 'Category added successfully', $category_data);
        } else {
            api_response(false, 'Error adding category: ' . $connection->error);
        }
        break;
        
    case 'update_category':
        // Update category
        $category_id = isset($input['id']) ? (int)$input['id'] : (isset($input['category_id']) ? (int)$input['category_id'] : 0);
        $name = sanitize_input($input['name']);
        $description = isset($input['description']) ? sanitize_input($input['description']) : '';
        $status = isset($input['status']) ? sanitize_input($input['status']) : 'active';
        $image = isset($input['image']) ? sanitize_input($input['image']) : null;

        // Validate required fields
        if (empty($category_id) || empty($name)) {
            api_response(false, 'Category ID and name are required');
        }

        // Validate status
        $valid_statuses = ['active', 'inactive'];
        if (!in_array($status, $valid_statuses)) {
            api_response(false, 'Invalid status. Use active or inactive.');
        }

        // Check if category exists
        $check_query = "SELECT id FROM categories WHERE id = ? AND status != 'deleted'";
        $check_stmt = $connection->prepare($check_query);
        $check_stmt->bind_param("i", $category_id);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();
        
        if ($check_result->num_rows == 0) {
            api_response(false, 'Category not found');
        }

        // Check if another category with same name exists (excluding current category)
        $name_check_query = "SELECT id FROM categories WHERE name = ? AND id != ?";
        $name_check_stmt = $connection->prepare($name_check_query);
        $name_check_stmt->bind_param("si", $name, $category_id);
        $name_check_stmt->execute();
        $name_check_result = $name_check_stmt->get_result();
        
        if ($name_check_result->num_rows > 0) {
            api_response(false, 'Category with this name already exists');
        }

        // Update category in database
        $query = "UPDATE categories SET name = ?, description = ?, image = ?, status = ? WHERE id = ?";

        $stmt = $connection->prepare($query);
        $stmt->bind_param("ssssi", $name, $description, $image, $status, $category_id);

        if ($stmt->execute()) {
            if ($stmt->affected_rows > 0) {
                api_response(true, 'Category updated successfully');
            } else {
                api_response(false, 'Category not found');
            }
        } else {
            api_response(false, 'Error updating category: ' . $connection->error);
        }
        break;
        
    case 'delete_category':
        // Delete category (soft delete)
        $category_id = isset($input['id']) ? (int)$input['id'] : (isset($input['category_id']) ? (int)$input['category_id'] : 0);

        if (empty($category_id)) {
            api_response(false, 'Category ID is required');
        }

        // Soft delete by updating status to 'deleted'
        $query = "UPDATE categories SET status = 'deleted' WHERE id = ?";
        $stmt = $connection->prepare($query);
        $stmt->bind_param("i", $category_id);

        if ($stmt->execute()) {
            if ($stmt->affected_rows > 0) {
                api_response(true, 'Category deleted successfully');
            } else {
                api_response(false, 'Category not found');
            }
        } else {
            api_response(false, 'Error deleting category: ' . $connection->error);
        }
        break;
        
    default:
        api_response(false, 'Invalid action');
}
?>