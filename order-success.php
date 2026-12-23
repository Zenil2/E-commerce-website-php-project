<?php
error_reporting(E_ALL);
ini_set('display_errors', '1');

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/cart_functions.php';

//Retrive the last successfully placed order number.
$orderNumber = $_SESSION['last_order_number'] ?? '';

//Prevent direct access without a valid order number.
if (empty($orderNumber)) {
    header("Location: product_db.php");
    exit;
}

//Retrive order details.
$orderStatement = mysqli_prepare(
    $conn,
    "SELECT *
        FROM orders
        WHERE order_number = ? 
        LIMIT 1"
);

mysqli_stmt_bind_param($orderStatement, "s", $orderNumber);
mysqli_stmt_execute($orderStatement);

$orderResult = mysqli_stmt_get_result($orderStatement);
$order = mysqli_fetch_assoc($orderResult);

mysqli_stmt_close($orderStatement);

//Redrict if order does not exist.
if (!$order) {
    unset($_SESSION['last_order_number']);
    header("Location: product_db.php");
    exit;
}

//Retrive purchased products.

$orderItems = [];

$itemStatement = mysqli_prepare(
    $conn,
    "SELECT product_name, unit_price, quantity, line_total
        FROM order_items
        WHERE order_id = ?
        ORDER BY id ASC"
);

$orderId = (int)$order['id'];

mysqli_stmt_bind_param($itemStatement, "i", $orderId);
mysqli_stmt_execute($itemStatement);

$itemResult = mysqli_stmt_get_result($itemStatement);

while ($item = mysqli_fetch_assoc($itemResult)) {
    $orderItems[] = $item;
}

mysqli_stmt_close($itemStatement);

//Helper for safety displaying text.
function e(string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}
?>

<!doctype html>
<html lang="en" data-bs-theme="light">

<head>
    <title>Order Confirmation</title>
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
        <div class="row justify-content-center">
            <div class="col-lg-9">
                <!-- SUCCESS MESSAGE-->
                <div class="card shadow-sm border-0 mb-4">
                    <div class="card-body text-center py-5">
                        <div class="mb-3">
                            <span class="text-success display-1">
                                &#10003;
                            </span>
                        </div>
                        <h2 class="text-success">
                            Thank You for Your Order!
                        </h2>
                        <p class="text-muted mb-3">
                            Your order has been placed successfully.
                        </p>
                        <h5>
                            Order Number:
                            <span class="text-primary">
                                <?= e($order['order_number']) ?>
                            </span>
                        </h5>
                        <p class="text-muted mb-0">
                            Please keep this order number for future reference.
                        </p>
                    </div>
                </div>
                <!-- CUSTOMER INFORMATION-->
                <div class="card shadow-sm mb-4">
                    <div class="card-header bg-white">
                        <h5 class="mb-0">Delivery Information</h5>
                    </div>
                    <div class="card-body">
                        <p>
                            <strong>Customer name:</strong>
                            <?= e($order['customer_name']) ?>
                        </p>
                        <p>
                            <strong>Customer Email:</strong>
                            <?= e($order['customer_email']) ?>
                        </p>
                        <p>
                            <strong>Customer Mobile:</strong>
                            <?= e($order['customer_phone']) ?>
                        </p>
                        <hr>
                        <h6>Shipping Address</h6>
                        <p class="mb-0">
                            <?= nl2br(e($order['shipping_address'])) ?>
                            <hr>
                            <?= e($order['shipping_city']) ?>,
                            <?= e($order['shipping_state']) ?>,
                            <?= e($order['shipping_pincode']) ?>
                        </p>
                    </div>
                </div>
                <!-- ORDER ITEMS-->
                <div class="card shadow-sm mb-4">
                    <div class="card-header bg-light bg-white">
                        <h5 class="mb-0">Order Details</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table align-middle">
                                <thead class="table-light">
                                    <tr>
                                        <th>Product</th>
                                        <th>Price</th>
                                        <th>Quantity</th>
                                        <th class="text-end">Total</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($orderItems as $item): ?>
                                        <tr>
                                            <td><?= e($item['product_name']) ?></td>
                                            <td>₹<?= number_format((float)$item['unit_price'], 2) ?></td>
                                            <td><?= (int)$item['quantity'] ?></td>
                                            <td class="text-end">₹<?= number_format((float)$item['line_total'], 2) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <hr>
                        <div class="row justify-content-end">
                            <div class="col-md-6">
                                <div class="d-flex justify-content-between mb-2">
                                    <span>
                                        Subtotal
                                    </span>
                                    <strong>₹<?= number_format((float)$order['subtotal'], 2) ?></strong>
                                </div>
                                <div class="d-flex justify-content-between mb-2">
                                    <span>Shipping Charge</span>
                                    <strong>₹<?= number_format((float)$order['shipping_charge'], 2) ?></strong>
                                </div>
                                <div class="d-flex justify-content-between mb-2">
                                    <span>Discount</span>
                                    <strong>₹<?= number_format((float)$order['discount'], 2) ?></strong>
                                </div>
                                <hr>
                                <div class="d-flex justify-content-between">
                                    <h5>Grand Total</h5>
                                    <h5 class="text-success">₹<?= number_format((float)$order['total_amount'], 2) ?></h5>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <!-- PAYMENT INFORMATION -->
                <div class="card shadow-sm mb-4">
                    <div class="card-header bg-white">
                        <h5 class="mb-0">Payment Information</h5>
                    </div>
                    <div class="card-body">
                        <p>
                            <strong>Payment Method:</strong>
                            Cash On Delivery
                        </p>
                        <p>
                            <strong>Payment Status:</strong>
                            <span class="badge bg-warning text-dark">
                                <?= e(ucfirst($order['order_status'])) ?>
                            </span>
                        </p>
                    </div>
                </div>
                <!--Continue Shopping -->
                <div class="text-center">
                    <a href="product_db.php" class="btn btn-primary btn-lg">Continue Shopping</a>
                </div>
            </div>
        </div>
    </div>


    <!-- Bootstrap JavaScript Bundle (includes Popper) -->
    <script
        src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"
        integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI"
        crossorigin="anonymous"></script>
</body>

</html>