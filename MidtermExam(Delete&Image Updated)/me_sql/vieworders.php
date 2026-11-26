<?php
session_start();
require_once '../me_core/medbConfig.php';
require_once '../me_core/meModels.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: cs_index.php");
    exit;
}

$customer_id = isset($_GET['customer_id']) ? (int) $_GET['customer_id'] : 0;
if ($customer_id > 0) {
    $_SESSION['last_customer_id'] = $customer_id;
}

$customer = $customer_id > 0 ? getCustomerById($pdo, $customer_id) : null;
$orders = $customer_id > 0 ? getOrderByCustomer($pdo, $customer_id) : [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Orders — BowTique</title>
    <link rel="stylesheet" href="cs_styles.css">
</head>
<body>
    <h1>
        Customer Orders
        <?php if ($customer) { ?>
            — <?php echo htmlspecialchars($customer['first_name'] . ' ' . $customer['last_name']); ?>
        <?php } ?>
    </h1>

    <div class="nav-actions">
        <a href="cs_index.php" class="nav-pill">Back to Customers</a>
        <a href="recycle_bin.php?customer_id=<?php echo $customer_id; ?>" class="nav-pill">Recycle Bin</a>
    </div>

    <?php if (!empty($_SESSION['message'])) { ?>
        <div class="flash-banner">
            <?php echo htmlspecialchars($_SESSION['message']); ?>
        </div>
        <?php unset($_SESSION['message']); ?>
    <?php } ?>

    <?php if ($customer_id > 0) { ?>
        <h2>Add New Order</h2>
        <form action="../me_core/meHandleForms.php" method="POST" enctype="multipart/form-data">
            <input type="hidden" name="customer_id" value="<?php echo $customer_id; ?>">
            <p>
                <label for="product_name">Product Name</label>
                <input type="text" id="product_name" name="product_name" required>
            </p>
            <p>
                <label for="category">Category</label>
                <input type="text" id="category" name="category" required>
            </p>
            <p>
                <label for="size_code">Size Code</label>
                <input type="text" id="size_code" name="size_code" required>
            </p>
            <p>
                <label for="color">Color</label>
                <input type="text" id="color" name="color" required>
            </p>
            <p>
                <label for="unit_price">Unit Price</label>
                <input type="number" id="unit_price" name="unit_price" min="0" step="0.01" required>
            </p>
            <p>
                <label for="quantity">Quantity</label>
                <input type="number" id="quantity" name="quantity" value="1" min="1" required>
            </p>
            <p>
                <label for="order_image">Order Image</label>
                <input type="file" id="order_image" name="order_image" accept="image/*" required>
            </p>
            <input type="submit" name="insertOrderBtn" value="Add Order">
        </form>

        <h2>Active Orders</h2>
        <?php if (count($orders) > 0) { ?>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Image</th>
                        <th>Product</th>
                        <th>Category</th>
                        <th>Size</th>
                        <th>Color</th>
                        <th>Price</th>
                        <th>Qty</th>
                        <th>Added By</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($orders as $order) { ?>
                        <tr>
                            <td><?php echo htmlspecialchars((string) ($order['order_id'] ?? '')); ?></td>
                            <td>
                                <?php if (!empty($order['order_image'])) { ?>
                                    <img src="uploads/orders/<?php echo htmlspecialchars($order['order_image']); ?>"
                                         alt="Order Image" style="width: 90px; height: 90px; object-fit: cover; border-radius: 10px;">
                                <?php } else { ?>
                                    No image
                                <?php } ?>
                            </td>
                            <td><?php echo htmlspecialchars((string) ($order['product_name'] ?? '')); ?></td>
                            <td><?php echo htmlspecialchars((string) ($order['category'] ?? '')); ?></td>
                            <td><?php echo htmlspecialchars((string) ($order['size_code'] ?? '')); ?></td>
                            <td><?php echo htmlspecialchars((string) ($order['color'] ?? '')); ?></td>
                            <td><?php echo htmlspecialchars((string) ($order['unit_price'] ?? '')); ?></td>
                            <td><?php echo htmlspecialchars((string) ($order['quantity'] ?? '')); ?></td>
                            <td><?php echo htmlspecialchars((string) ($order['added_by_user'] ?? 'N/A')); ?></td>
                            <td>
                                <a href="../me_core/meHandleForms.php?deleteOrder=1&order_id=<?php echo urlencode((string) ($order['order_id'] ?? '')); ?>&customer_id=<?php echo $customer_id; ?>">
                                    Delete
                                </a>
                            </td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
        <?php } else { ?>
            <p>No active orders found for this customer.</p>
        <?php } ?>
    <?php } else { ?>
        <p>Please select a customer from the customer list first.</p>
    <?php } ?>
</body>
</html>