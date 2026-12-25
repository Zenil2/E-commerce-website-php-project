<?php 
    require_once __DIR__ .'/config/database.php';
    require_once __DIR__ .'/includes/function.php';
    require_once __DIR__ .'/includes/auth_function.php';
    require_once __DIR__ .'/includes/cart_functions.php';

    require_login();    

    $user_id = current_user_id();

    //Fetch customer information

    $query = "SELECT id,name,email,phone,created_at FROM users WHERE id = ? LIMIT 1";
    $statement = mysqli_prepare($conn,$query);
    mysqli_stmt_bind_param($statement,"i",$user_id);
    mysqli_stmt_execute($statement);

    $result = mysqli_stmt_get_result($statement);
    $user = mysqli_fetch_assoc($result);

    mysqli_stmt_close($statement);

    //Handle missing account.
    if(!$user){
        unset(
            $_SESSION['user_id'],
            $_SESSION['user_name'],
            $_SESSION['user_email'],
        );

        session_regenerate_id(true);
        header("Location: login.php");
        exit;
    }

    $ordersAddress = "SELECT shipping_address, shipping_city, shipping_state, shipping_pincode
    FROM orders WHERE user_id = ? LIMIT 1
    ";

    $orderstmt = mysqli_prepare($conn,$ordersAddress);
    mysqli_stmt_bind_param($orderstmt,"i",$user_id);
    mysqli_stmt_execute($orderstmt);

    $orderResult = mysqli_stmt_get_result($orderstmt);
    $order = mysqli_fetch_assoc($orderResult);

    mysqli_stmt_close($orderstmt);

    if(!$order){
        http_response_code(404);
        exit("Not Found.");
    }
?>
<!doctype html>
<html lang="en" data-bs-theme="light">
    <head>
        <title>My Account - Online Store</title>
        <!-- Required meta tags -->
        <meta charset="utf-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1" />

        <!-- Bootstrap CSS v5.3.8 -->
        <link
            href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css"
            rel="stylesheet"
            integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB"
            crossorigin="anonymous"
        />
    </head>

    <body class="bg-light">
        <div class="container py-5">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h2>My Account</h2>
                    <p class="text-muted">Manage your customer account information</p>
                </div>
                <a href="index.php" class="btn btn-outline-secondary">Continue Shopping</a>
            </div>
            <div class="row">
                <div class="col-lg-6">
                    <div class="card shadow-sm mb-4">
                        <div class="card-header bg-white">
                        <h5 class="mb-0">
                            Personal information
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label text-muted">Customer ID</label>
                            <p class="fw-semibold"><?= (int)$user['id'] ?></p>
                        </div>
                        <div class="mb-3">
                            <label class="form-label text-muted">Full Name</label>
                            <p class="fw-semibold"><?= htmlspecialchars($user['name'], ENT_QUOTES,'UTF-8') ?></p>
                        </div>
                        <div class="mb-3">
                            <label class="form-label text-muted">Email Address</label>
                            <p class="fw-semibold"><?= htmlspecialchars($user['email'], ENT_QUOTES,'UTF-8') ?></p>
                        </div>
                        <div class="mb-3">
                            <label class="form-label text-muted">Phone Number</label>
                            <p class="fw-semibold">
                                <?= !empty($user['phone']) ? htmlspecialchars($user['phone'], ENT_QUOTES,'UTF-8'): 'Not provided' ?></p>
                        </div>
                        <div class="mb-3">
                            <label class="form-label text-muted">Account Created</label>
                            <p class="fw-semibold">
                                <?= date('d M Y', strtotime($user['created_at'])) ?></p>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="card shadow-sm mb-4">
                    <div class="card-header bg-white">
                        <h5 class="mb-0">Shipping Address</h5>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label text-muted">Address</label>
                            <p class="fw-semibold">
                                <?= htmlspecialchars($order['shipping_address']) ?>
                            </p> 
                        </div>
                        <div class="mb-3">
                            <label class="form-label text-muted">City</label>
                            <p class="fw-semibold">
                                <?= htmlspecialchars($order['shipping_city']) ?>
                            </p> 
                        </div>
                        <div class="mb-3">
                            <label class="form-label text-muted">State</label>
                            <p class="fw-semibold">
                                <?= htmlspecialchars($order['shipping_state']) ?>
                            </p> 
                        </div>
                        <div class="mb-3">
                            <label class="form-label text-muted">Pincode</label>
                            <p class="fw-semibold">
                                <?= htmlspecialchars($order['shipping_pincode']) ?>
                            </p> 
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-2">
                <div class="card shadow-sm mb-4">
                    <div class="card-header bg-white">
                        <h5 class="mb-0">Account Navigation</h5>
                    </div>
                    <div class="card-body">
                        <a href="my-orders.php" class="btn btn-primary w-100 mb-3">My Order</a>
                        <a href="index.php" class="btn btn-primary w-100 mb-3">Continue Shopping</a>
                    </div>
                </div>
            </div>
        </div>
        </div>
        <!-- Bootstrap JavaScript Bundle (includes Popper) -->
        <script
            src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"
            integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI"
            crossorigin="anonymous"
        ></script>
    </body>
</html>
