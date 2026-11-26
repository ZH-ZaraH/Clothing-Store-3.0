<?php
session_start();
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
require_once 'medbConfig.php';
require_once 'meModels.php';
require_once 'meValidate.php';

# Helper function to upload an order image safely
function handleOrderImageUpload($fileField = 'order_image') {
    if (empty($_FILES[$fileField]['name']) || $_FILES[$fileField]['error'] !== UPLOAD_ERR_OK) {
        return null;
    }

    $uploadDir = __DIR__ . '/../me_sql/uploads/orders/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }

    $ext = strtolower(pathinfo($_FILES[$fileField]['name'], PATHINFO_EXTENSION));
    $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    if (!in_array($ext, $allowed, true)) {
        return null;
    }

    $fileName = 'order_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    if (move_uploaded_file($_FILES[$fileField]['tmp_name'], $uploadDir . $fileName)) {
        return $fileName;
    }

    return null;
}

if (isset($_POST['addCustomerBtn'])) {
    $added_by = $_SESSION['user_id'] ?? null;

    $insert_query = insertCustomer(
        $pdo,
        $_POST['first_name'],
        $_POST['last_name'],
        $_POST['contact_number'],
        $_POST['email'],
        $_POST['address'],
        $_POST['city'],
        $_POST['province'],
        $_POST['postal_code'],
        $added_by
    );

    if ($insert_query) {
        header("Location: ../me_sql/cs_index.php");
        exit();
    } else {
        echo "Failed To Add New Customer";
    }
}

if (isset($_POST['editCustomerBtn'])) {
    $edit_query = updateCustomer(
        $pdo,
        $_POST['first_name'],
        $_POST['last_name'],
        $_POST['contact_number'],
        $_POST['email'],
        $_POST['address'],
        $_POST['city'],
        $_POST['province'],
        $_POST['postal_code'],
        $_GET['customer_id']
    );

    if ($edit_query) {
        header("Location: ../me_sql/cs_index.php");
        exit();
    } else {
        echo "Failed to Edit Information";
    }
}

if (isset($_POST['deleteCustomerBtn'])) {
    $delete_query = deleteCustomer($pdo, $_GET['customer_id']);

    if ($delete_query) {
        header("Location: ../me_sql/cs_index.php");
        exit();
    } else {
        echo "Customer Deletion Failed.";
    }
}

if (isset($_POST['insertOrderBtn'])) {
    $customer_id = (int) ($_POST['customer_id'] ?? $_GET['customer_id'] ?? 0);
    if ($customer_id > 0) {
        $_SESSION['last_customer_id'] = $customer_id;
    }

    $added_by = $_SESSION['user_id'] ?? null;
    $order_image = handleOrderImageUpload('order_image');

    $insert_order = insertOrder(
        $pdo,
        $customer_id,
        $_POST['product_name'],
        $_POST['category'],
        $_POST['size_code'],
        $_POST['color'],
        $_POST['unit_price'],
        $_POST['quantity'],
        $added_by,
        $order_image
    );

    if ($insert_order) {
        $_SESSION['message'] = "Order added successfully!";
        header("Location: ../me_sql/vieworders.php?customer_id=" . $customer_id);
        exit();
    } else {
        echo "Failed to Add Order";
    }
}

if (isset($_POST['editOrderBtn'])) {
    $customer_id = (int) ($_POST['customer_id'] ?? $_GET['customer_id'] ?? ($_SESSION['last_customer_id'] ?? 0));
    if ($customer_id > 0) {
        $_SESSION['last_customer_id'] = $customer_id;
    }

    $order_image = handleOrderImageUpload('order_image');

    $edit = updateOrder(
        $pdo,
        $_POST['product_name'],
        $_POST['category'],
        $_POST['size_code'],
        $_POST['color'],
        $_POST['unit_price'],
        $_POST['quantity'],
        $_GET['order_id'],
        $order_image
    );

    if ($edit) {
        $_SESSION['message'] = "Order updated successfully!";
        header("Location: ../me_sql/vieworders.php?customer_id=" . $customer_id);
        exit();
    } else {
        echo "Failed to Edit Order";
    }
}

# Soft-delete order (moves to Recycle Bin with deleted_by and deleted_at)
if (isset($_POST['deleteOrderBtn'])) {
    $deleted_by = $_SESSION['user_id'] ?? null;
    $delete = deleteOrder($pdo, $_GET['order_id'], $deleted_by);

    if ($delete) {
        $_SESSION['message'] = "Order moved to Recycle Bin.";
        header("Location: ../me_sql/vieworders.php?customer_id=" . $_GET['customer_id']);
        exit();
    } else {
        echo "Failed to Delete Order";
    }
}

# Optional GET delete link support if you delete from a link instead of a form
if (isset($_GET['deleteOrder']) && isset($_GET['order_id'])) {
    $deleted_by = $_SESSION['user_id'] ?? null;
    $delete = deleteOrder($pdo, (int) $_GET['order_id'], $deleted_by);

    if ($delete) {
        $_SESSION['message'] = "Order moved to Recycle Bin.";
        $cid = isset($_GET['customer_id']) ? "?customer_id=" . (int) $_GET['customer_id'] : "";
        header("Location: ../me_sql/vieworders.php" . $cid);
        exit();
    } else {
        echo "Failed to Delete Order";
    }
}

# Restore order from Recycle Bin
if (isset($_GET['restoreOrder']) && isset($_GET['order_id'])) {
    $order_id = (int) $_GET['order_id'];
    $orderRow = getOrderById($pdo, $order_id);
    $customer_id = isset($_GET['customer_id']) && (int) $_GET['customer_id'] > 0
        ? (int) $_GET['customer_id']
        : (int) ($orderRow['customer_id'] ?? ($_SESSION['last_customer_id'] ?? 0));

    if ($customer_id > 0) {
        $_SESSION['last_customer_id'] = $customer_id;
    }

    $restore = restoreOrder($pdo, $order_id);

    if ($restore) {
        $_SESSION['message'] = "Order restored successfully.";
        $redirect = "Location: ../me_sql/recycle_bin.php" . ($customer_id > 0 ? "?customer_id=" . $customer_id : "");
        header($redirect);
        exit();
    } else {
        echo "Failed to Restore Order";
    }
}

if (isset($_POST['registerUserBtn'])) {
    $username = sanitizeInput($_POST['username']);
    $first_name = sanitizeInput($_POST['first_name']);
    $last_name = sanitizeInput($_POST['last_name']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    if (!empty($username) && !empty($first_name) && !empty($last_name) && !empty($password)) {
        if ($password == $confirm_password) {
            if (validatePassword($password)) {
                $insertUser = insertNewUser($pdo, $username, $first_name, $last_name, sha1($password));
                if ($insertUser) {
                    header("Location: ../me_sql/login.php");
                    exit();
                } else {
                    header("Location: ../me_sql/register.php");
                    exit();
                }
            } else {
                $_SESSION['message'] = "Please make sure that the password 8 or more characters and should contain uppercase, lowercase, and numbers.";
                header("Location: ../me_sql/register.php");
                exit();
            }
        } else {
            $_SESSION['message'] = "Please check if both passwords are equal";
            header("Location: ../me_sql/register.php");
            exit();
        }
    }
}

if (isset($_POST['loginUserBtn'])) {
    $username = sanitizeInput($_POST['username']);
    $password = sha1($_POST['password']);
    if (!empty($username) && !empty($password)) {
        $loginUser = loginUser($pdo, $username, $password);

        if ($loginUser) {
            header("Location: ../me_sql/cs_index.php");
            exit();
        } else {
            header("Location: ../me_sql/login.php");
            exit();
        }
    } else {
        $_SESSION['message'] = "Please make sure the input fields are not empty to login";
        header("Location: ../me_sql/login.php");
        exit();
    }
}

if (isset($_GET['logoutUser'])) {
    unset($_SESSION['username']);
    unset($_SESSION['user_id']);
    header("Location: ../me_sql/login.php");
    exit();
}

if (isset($_GET['searchCustomerBtn'])) {
    $searchInput = $_GET['searchInput'] ?? '';
    $searchForCustomer = searchForCustomer($pdo, $searchInput);

    if (!empty($searchForCustomer)) {
        foreach ($searchForCustomer as $row) {
            echo "<tr>
            <td>{$row['customer_id']}</td>
            <td>{$row['first_name']}</td>
            <td>{$row['last_name']}</td>
            <td>{$row['contact_number']}</td>
            <td>{$row['email']}</td>
            <td>{$row['address']}</td>
            <td>{$row['city']}</td>
            <td>{$row['province']}</td>
            <td>{$row['postal_code']}</td>
            </tr>";
        }
    } else {
        echo "<tr><td colspan='9'>No customers found.</td></tr>";
    }
}

if (isset($_GET['searchOrderBtn'])) {
    $searchInput = $_GET['searchInput'] ?? '';
    $customer_id = $_GET['customer_id'] ?? 0;

    $searchForOrder = searchForOrder($pdo, $searchInput, $customer_id);

    if (!empty($searchForOrder)) {
        foreach ($searchForOrder as $row) {
            $imgHtml = !empty($row['order_image'])
                ? "<img src='uploads/orders/" . htmlspecialchars($row['order_image']) . "' alt='Order Image' style='width:60px;height:60px;object-fit:cover;border-radius:8px;'>"
                : "No image";
            echo "<tr>
            <td>{$row['order_id']}</td>
            <td>{$imgHtml}</td>
            <td>{$row['product_name']}</td>
            <td>{$row['category']}</td>
            <td>{$row['size_code']}</td>
            <td>{$row['color']}</td>
            <td>{$row['unit_price']}</td>
            <td>{$row['quantity']}</td>
            <td>{$row['customer']}</td>
            <td>{$row['added_by_user']}</td>
            <td>{$row['date_ordered']}</td>
            <td>{$row['last_updated']}</td>
            </tr>";
        }
    } else {
        echo "<tr><td colspan='12'>No orders found.</td></tr>";
    }
}
?>