<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth_function.php';
require_once __DIR__ . '/includes/cart_functions.php';
require_once __DIR__ . '/includes/function.php';

//Customer must be logged in.
require_login();
$user_id = current_user_id();

//Validate order ID from URL.
$orderID = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$orderID || $orderID < 1) {
    http_response_code(480);
    exit("Invalid Order ID.");
}

//Fetch order beloging to the logged-in customer.

$orderQuery = "SELECT * FROM orders WHERE id = ? AND user_id = ? LIMIT 1";

$orderstatement = mysqli_prepare($conn, $orderQuery);
mysqli_stmt_bind_param($orderstatement, "ii", $orderID, $user_id);
mysqli_stmt_execute($orderstatement);

$orderResult = mysqli_stmt_get_result($orderstatement);
$order = mysqli_fetch_assoc($orderResult);

//Prevent customers from viewing order customers orders.
if (!$order) {
    http_response_code(480);
    exit("Order not found.");
}
//Fetch products belonging to this order.
$itemQuery = "
    SELECT 
        product_name,
        unit_price,
        quantity,
        line_total
    FROM order_items
    WHERE order_id = ?
";

$itemStatement = mysqli_prepare($conn, $itemQuery);
mysqli_stmt_bind_param($itemStatement, "i", $orderID);
mysqli_stmt_execute($itemStatement);

$itemResult = mysqli_stmt_get_result($itemStatement);

$orderItems = [];


while ($item = mysqli_fetch_assoc($itemResult)) {
    $orderItems[] = $item;
}

mysqli_stmt_close($itemStatement);

//Status badge styling.

function orderDetailsStatusClass(string $status): string
{
    switch (strtolower($status)) {
        case 'delivered':
            return 'success';
        case 'shipped':
            return 'primary';
        case 'processing':
            return 'info';
        case 'cancelled':
            return 'danger';
        default:
            return 'warning';
    }
}

?>
<!doctype html>
<html lang="en" data-bs-theme="light">

<head>
    <title>Order Details - Online Store</title>
    <!-- Required meta tags -->
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />

    <!-- Bootstrap CSS v5.3.8 -->
    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css"
        rel="stylesheet"
        integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB"
        crossorigin="anonymous" />
</head>

<body class="bg-light">
    <div class="container py-5">
        <!-- PAGE HEADER-->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2>Order Details</h2>
                <p class="text-muted mb-0">
                    Order #<?= htmlspecialchars($order['order_number'], ENT_QUOTES, 'UTF-8') ?>
                </p>
            </div>
            <a href="my-orders.php" class="btn btn-outline-secondary">Back to My orders</a>
        </div>
        <!-- ORDER INFORAMTION-->
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-white">
                <h5 class="mb-0">Order Information</h5>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-4">
                        <strong>Order Number</strong>
                        <p><?= htmlspecialchars($order['order_number'], ENT_QUOTES, 'UTF-8') ?></p>
                    </div>
                    <div class="col-md-4">
                        <strong>Order Date</strong>
                        <p>
                            <?= date('d M Y, h:i A', strtotime($order['created_at'])) ?>
                        </p>
                    </div>
                    <div class="md-4">
                        <strong>Order Status</strong>
                        <p>
                            <span class="badge bg-<?= orderDetailsStatusClass($order['order_status']) ?>">
                                <?= htmlspecialchars($order['order_status'], ENT_QUOTES, 'UTF-8') ?>
                            </span>
                        </p>
                    </div>
                    <div class="col-md-4">
                        <strong>Payment Method</strong>
                        <p>
                            <?= htmlspecialchars(strtoupper($order['payment_method']), ENT_QUOTES, 'UTF-8') ?>
                        </p>
                    </div>
                    <div class="col-md-4">
                        <strong>Payment Status</strong>
                        <p>
                            <?= htmlspecialchars(ucfirst($order['payment_status']), ENT_QUOTES, 'UTF-8') ?>
                        </p>
                    </div>
                </div>
            </div>
        </div>
        <!-- CUSTOMER INFORMATION -->

        <div class="card shadow-sm mb-4">
            <div class="card-header bg-white">
                <h5 class="mb-0">Customer & Shipping Information</h5>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <strong>Customer Name</strong>
                        <p>
                            <?= htmlspecialchars($order['customer_name'], ENT_QUOTES, 'UTF-8') ?>
                        </p>
                    </div>
                    <div class="col-md-6">
                        <strong>Email Address</strong>
                        <p>
                            <?= htmlspecialchars($order['customer_email'], ENT_QUOTES, 'UTF-8') ?>
                        </p>
                    </div>
                    <div class="col-md-6">
                        <strong>Mobile Number</strong>
                        <p>
                            <?= htmlspecialchars($order['customer_phone'], ENT_QUOTES, 'UTF-8') ?>
                        </p>
                    </div>
                    <div class="col-md-6">
                        <strong>Shipping Address</strong>
                        <p>
                            <?= htmlspecialchars($order['shipping_address'], ENT_QUOTES, 'UTF-8') ?>
                            <br>
                            <?= htmlspecialchars($order['shipping_city'], ENT_QUOTES, 'UTF-8') ?>
                            <?= htmlspecialchars($order['shipping_state'], ENT_QUOTES, 'UTF-8') ?>
                            <?= htmlspecialchars($order['shipping_pincode'], ENT_QUOTES, 'UTF-8') ?>
                        </p>
                    </div>
                </div>
            </div>
        </div>
        <!--ORDER ITEMS -->
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-white">
                <h5 class="mb-0">Purchased Products</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordered align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>Product</th>
                                <th>Unit Price</th>
                                <th>Quantity</th>
                                <th>Line Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($orderItems)): ?>
                                <tr>
                                    <td colspan="4" class="text-center">
                                        No order items found.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($orderItems as $item): ?>
                                    <tr>
                                        <td>
                                            <?= htmlspecialchars($item['product_name'], ENT_QUOTES, 'UTF-8') ?>
                                        </td>
                                        <td>
                                            <?= formatPrice((float)$item['unit_price']) ?>
                                        </td>
                                        <td>
                                            <?= (int)$item['quantity'] ?>
                                        </td>
                                        <td>
                                            <?= formatPrice((float)$item['line_total']) ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    <!-- ORDER TOTAL-->
     <div class="card shadow-sm mb-4">
        <div class="card-header bg-white">
            <h5 class="mb-0">Order Summary</h5>
        </div>
        <div class="card-body">
            <div class="row justify-content-end">
                <div class="col-md-5">
                    <div class="d-flex justify-content-between mb-2">
                        <span>Subtotal</span>
                        <strong>
                            - <?= formatPrice((float)$order['discount']) ?>
                        </strong>
                    </div>
                    <hr>
                    <div class="d-flex justify-content-between">
                        <h5>Discount</h5>
                        <h5 class="text-success">
                            <?= formatPrice((float)$order['total_amount']) ?>
                        </h5>
                    </div>
                </div>
            </div>
        </div>
     </div>
        <a href="my-orders.php" class="btn btn-primary">Back to My Order</a>
    </div>

    <!-- Bootstrap JavaScript Bundle (includes Popper) -->
    <script
        src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"
        integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI"
        crossorigin="anonymous"></script>
</body>

</html>