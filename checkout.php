<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/function.php';
require_once __DIR__ . '/includes/cart_functions.php';

// Retrieve cart from session

$cart = $_SESSION['cart'] ?? [];

//Retrieve if cart is empty
if (empty($cart)) {
    header("Location: cart.php");
}

//Intialize checkout variable

$cartProducts = [];
$subtotal = 0;

//Retrieve products from database.
foreach ($cart as $productId => $quantity) {
    $productId = (int)$productId;
    $quantity = (int)$quantity;

    if ($productId < 1 || $quantity < 1) {
        continue;
    }

    $statement = mysqli_prepare(
        $conn,
        "SELECT id, name, price, discount, stock, image, status
            FROM products
            WHERE id = ? AND status = 1"
    );

    mysqli_stmt_bind_param($statement, "i", $productId);
    mysqli_stmt_execute($statement);

    $result = mysqli_stmt_get_result($statement);
    $product = mysqli_fetch_assoc($result);

    mysqli_stmt_close($statement);

    //skip unavailable products.

    if (!$product || (int)$product['stock'] < 1) {
        continue;
    }

    //variable cart quantity against stock.
    if ($quantity > (int)$product['stock']) {
        $quantity = (int)$product['stock'];
    }

    $product['quantity'] = $quantity;

    //calculate discounted price.
    $product['final_price'] = calculateDiscountedPrice($product['price'], $product['discount']);

    //calculate line total

    $product['line_total'] = $product['final_price'] * $quantity;
    $subtotal += $product['line_total'];
    $cartProducts[] = $product;

    //redirect if no valid products remain
    if (empty($cartProducts)) {
        unset($_SESSION['cart']);
        header("Location: cart.php");
        exit;
    }
}

?>
<!doctype html>
<html lang="en" data-bs-theme="light">

<head>
    <title>Checkout - Online Store</title>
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
        <h1 class="mb-2">Checkout</h1>
        <p class="text-muted mb-4">Complete your details to place your order.</p>
        <form action="checkout.php" method="post">
            <!-- CSRF protection-->
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(cart_csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
            <div class="row g-4">
                <!-- LEFT customervinformation-->
                <div class="col-lg-7">
                    <div class="card shadow-sm mb-4">
                        <div class="card-header bg-white">
                            <h5 class="mb-0">1. Customer Information</h5>
                        </div>
                        <div class="card-body">
                            <div class="mb-3">
                            <label class="form-label">Full Name *</label>
                            <input type="text" class="form-control" name="customer_name" placeholder="Enter your full name" maxlength="150"
                                autocomplete="name" required>
                            </div>

                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="customer_email" class="form-label">Email address *</label>
                                <input type="email" class="form-control" id="customer_email" name="customer_email" placeholder="example@email.com" maxlength="150" autocomplete="email" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="customer_phone" class="form-label">Mobile Number *</label>
                                <input type="tel" class="form-control" id="customer_phone" name="customer_phone" placeholder="Enter mobile number" maxlength="20" autocomplete="tel" required>
                            </div>
                        </div>
                        </div>       
                    </div>
                      <div class="card shadow-sm mb-4">
                    <div class="card-header bg-white">
                        <h5 class="mb-0">2. Shipping Address</h5>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label for="shipping_address" class="form-label">House / Street Address *</label>
                            <textarea class="form-control" id="shipping_address" name="shipping_address" rows="3" placeholder="Enter house number, street, area...." autocomplete="street-address" required></textarea>
                        </div>
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label class="form-label" for="shipping_city">City *</label>
                                <input type="text" class="form-control" id="shipping_city" name="shipping_city" placeholder="Enter City" maxlength="100" autocomplete="address-level2" required>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label" for="shipping_state">State *</label>
                                <input type="text" class="form-control" id="shipping_state" name="shipping_state" placeholder="Enter State" maxlength="100" autocomplete="address-level" required>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label" for="shipping_pincode">PIN Code *</label>
                                <input type="text" class="form-control" id="shipping_pincode" name="shipping_pincode" placeholder="6-digit PIN code" maxlength="6" autocomplete="postal-code" required>
                            </div>
                        </div>
                    </div>
                </div>
                  <div class="card shadow-sm mb-4">
                    <div class="card-header bg-white">
                        <h5 class="mb-0">3. Payment Method</h5>
                    </div>
                    <div class="card-body">
                        <div class="form-check">
                            <input type="radio" class="form-check-input" name="payment_method" id="cod" value="cod" checked>
                            <label for="cod" class="form-check-label">
                                <strong>Cash On Delivery (COD)</strong>
                                <div class="text-muted small">
                                    Pay when your order is delivered.
                                </div>
                            </label>
                        </div>
                    </div>   
                  </div> 
             </div>   
<!-- --> 
             <div class="col-lg-5">
                <div class="card shadow-sm mb-4">
                    <div class="card-header bg-white">
                        <h5 class="mb-0">
                            4. Order Summary
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php foreach($cartProducts as $item): ?>
                            <div class="d-flex justify-content-between mb-3">
                                <div>
                                    <strong>
                                        <?= htmlspecialchars($item['name'], ENT_QUOTES,'UTF-8') ?>
                                    </strong>
                                </div>
                                <div class="text-muted small">
                                    Quantity: <?= (int)$item['quantity'] ?>
                                </div>
                                <div class="text-end">
                                    ₹<?= number_format($item['line_total'], 2) ?>
                                </div>
                            </div>
                            <?php endforeach; ?>
                            <hr>
                            <div class="d-flex justify-content-between mb-2">
                                <span>SubTotal</span>
                                <strong>₹<?= number_format($subtotal, 2) ?></strong>
                            </div>
                            <div class="d-flex justify-content-between mb-2">
                                <span>Shipping</span>
                                <strong>₹0.00</strong>
                            </div>
                            <div class="d-flex justify-content-between mb-2">
                                <h5>Grand Total</h5>
                                <h5 class="text-success">
                                    ₹<?= number_format($subtotal, 2) ?>
                                </h5>
                            </div>
                            <button type="submit"
                            class="btn btn-primary btn-lg w-100">
                            Continue to Place Order    
                            </button>
                            <a href="cart.php" class="btn btn-outline-secondary w-100 mt-2">
                                Back to cart
                            </a>
                    </div>

                </div>
             </div>

         </div>
    </div>
        
            
        </form>

    </div>


    <!-- Bootstrap JavaScript Bundle (includes Popper) -->
    <script
        src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"
        integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI"
        crossorigin="anonymous"></script>
</body>

</html>