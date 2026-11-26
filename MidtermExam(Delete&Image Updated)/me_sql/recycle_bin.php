<?php
session_start();
require_once '../me_core/medbConfig.php';
require_once '../me_core/meModels.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$deletedOrders = getDeletedOrders($pdo);
$customer_id = isset($_GET['customer_id']) ? (int) $_GET['customer_id'] : 0;

if ($customer_id > 0) {
    $_SESSION['last_customer_id'] = $customer_id;
} elseif (!empty($deletedOrders[0]['customer_id'])) {
    $customer_id = (int) $deletedOrders[0]['customer_id'];
    $_SESSION['last_customer_id'] = $customer_id;
} elseif (!empty($_SESSION['last_customer_id'])) {
    $customer_id = (int) $_SESSION['last_customer_id'];
}

$backToOrdersUrl = $customer_id > 0
    ? "vieworders.php?customer_id=" . $customer_id
    : "cs_index.php";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recycle Bin — BowTique</title>
    <link rel="stylesheet" href="cs_styles.css">
</head>
<body>
    <h1>Recycle Bin (Deleted Orders)</h1>

    <div class="nav-actions">
        <?php if ($customer_id > 0) { ?>
            <a href="<?php echo htmlspecialchars($backToOrdersUrl); ?>" class="nav-pill">Back to Orders</a>
        <?php } ?>
        <a href="cs_index.php" class="nav-pill">Back to Customers</a>
    </div>

    <?php if (!empty($_SESSION['message'])) { ?>
        <div class="flash-banner">
            <?php echo htmlspecialchars($_SESSION['message']); ?>
        </div>
        <?php unset($_SESSION['message']); ?>
    <?php } ?>

    <?php if (count($deletedOrders) > 0) { ?>
        <table>
            <thead>
                <tr>
                    <th>Order ID</th>
                    <th>Image</th>
                    <th>Product</th>
                    <th>Category &amp; Details</th>
                    <th>Customer</th>
                    <th>Deleted By</th>
                    <th>Date &amp; Time Deleted</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($deletedOrders as $row) { ?>
                    <?php
                        $rowCustomerId = (int) ($row['customer_id'] ?? $customer_id);
                        $deletedByText = 'Unknown';
                        if (!empty($row['deleted_by_username'])) {
                            $deletedByText = $row['deleted_by_username'];
                        } elseif (isset($row['deleted_by']) && $row['deleted_by'] !== null && $row['deleted_by'] !== '') {
                            $deletedByText = 'User #' . $row['deleted_by'];
                        }

                        $detailsParts = array_filter([
                            $row['category'] ?? '',
                            !empty($row['size_code']) ? 'Size: ' . $row['size_code'] : '',
                            !empty($row['color']) ? 'Color: ' . $row['color'] : '',
                            (isset($row['quantity']) && $row['quantity'] !== '') ? 'Qty: ' . $row['quantity'] : '',
                        ]);
                        $detailsText = implode(' • ', $detailsParts);
                    ?>
                    <tr>
                        <td><?php echo htmlspecialchars((string) ($row['order_id'] ?? '')); ?></td>
                        <td>
                            <?php if (!empty($row['order_image'])) { ?>
                                <img src="uploads/orders/<?php echo htmlspecialchars($row['order_image']); ?>"
                                     alt="Order Image" style="width: 70px; height: 70px; object-fit: cover; border-radius: 10px;">
                            <?php } else { ?>
                                No image
                            <?php } ?>
                        </td>
                        <td><?php echo htmlspecialchars((string) ($row['product_name'] ?? '')); ?></td>
                        <td><?php echo htmlspecialchars($detailsText !== '' ? $detailsText : '—'); ?></td>
                        <td><?php echo htmlspecialchars((string) ($row['customer'] ?? '')); ?></td>
                        <td><?php echo htmlspecialchars($deletedByText); ?></td>
                        <td><?php echo htmlspecialchars((string) ($row['deleted_at'] ?? '')); ?></td>
                        <td>
                            <a href="../me_core/meHandleForms.php?restoreOrder=1&order_id=<?php echo urlencode((string) ($row['order_id'] ?? '')); ?>&customer_id=<?php echo $rowCustomerId; ?>">
                                Restore
                            </a>
                        </td>
                    </tr>
                <?php } ?>
            </tbody>
        </table>
    <?php } else { ?>
        <p>No deleted orders in the Recycle Bin.</p>
    <?php } ?>
</body>
</html>