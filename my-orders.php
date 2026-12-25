<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth_function.php';
require_once __DIR__ . '/includes/navbar.php';
require_once __DIR__ . '/includes/function.php';
require_once __DIR__ . '/includes/cart_functions.php';

//Customer must be logged in
require_login();

$user_id = current_user_id();

//Fetch orders beloging to the logged in customer.

$query = "
    SELECT
    id,
    order_number,
    subtotal,
    shipping_charge,
    discount,
    total_amount,
    payment_method,
    payment_status,
    order_status,
    created_at
    FROM orders
    WHERE user_id = ? 
    ORDER BY created_at DESC
    ";

$statement = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($statement, "i", $user_id);
mysqli_stmt_execute($statement);

$result = mysqli_stmt_get_result($statement);

$orders = [];

while ($order = mysqli_fetch_assoc($result)) {
    $orders[] = $order;
}

mysqli_stmt_close($statement);

//Format order status for display

function getOrderStatusClass(string $status): string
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
    <title>My Orders - Online Store</title>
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
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2>My Orders</h2>
                <p class="text-muted mb-0">
                    Welcome, <?= htmlspecialchars($_SESSION['user_name'], ENT_QUOTES, 'UTF-8') ?>
                </p>
            </div>
            <a href="index.php" class="btn btn-outline-secondary">Continue Shopping</a>
        </div>
    
    <?php if (empty($orders)): ?>
        <div class="card shadow-sm">
            <div class="card-body text-center py-5">
                <h4>No Orders Yet</h4>
                <p class="text-muted">
                    You haven't placed any orders using this account.
                </p>
                <a href="index.php" class="btn btn-primary">Start Shopping</a>
            </div>
        </div>
    <?php else: ?>
    <div class="card shadow-sm">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>Order Number</th>
                            <th>Date</th>
                            <th>Total Amount</th>
                            <th>Payment</th>
                            <th>Order Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($orders as $order): ?>
                            <tr>
                                <td>
                                    <strong>
                                        <?= htmlspecialchars($order['order_number'], ENT_QUOTES, 'UTF-8') ?>
                                    </strong>
                                </td>
                                <td>
                                    <?= date('d M Y',strtotime($order['created_at'])) ?>
                                </td>
                                <td>
                                    <?= formatPrice((float)$order['total_amount']) ?>
                                </td>
                                <td>
                                    <?= htmlspecialchars(strtoupper($order['payment_method']), ENT_QUOTES, 'UTF-8') ?>
                                    <br>
                                    <small class="text-muted">
                                        <?= htmlspecialchars(ucfirst($order['payment_status']), ENT_QUOTES, 'UTF-8') ?>

                                    </small>
                                </td>
                                <td>
                                    <span class="badge bg-<?= getOrderStatusClass($order['order_status']) ?>">
                                        <?= htmlspecialchars(ucfirst($order['order_status']), ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                </td>
                                <td>
                                    <a href="order-details.php?id=<?= (int)$order['id'] ?>" class="btn btn-sm btn-primary">
                                        View Details
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <?php endif; ?>
    </div>


    <!-- Bootstrap JavaScript Bundle (includes Popper) -->
    <script
        src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"
        integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI"
        crossorigin="anonymous"></script>
</body>

</html>