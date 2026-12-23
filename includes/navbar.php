<?php
    require_once './includes/cart_functions.php';
    require_once './includes/function.php';
    require_once './includes/auth_function.php';

$currentPage = basename($_SERVER['PHP_SELF']);
$storename = "Online E-commerce Website";

    $homeActive = ($currentPage === 'index.php') ? 'active' : '';

    $productsActive = in_array($currentPage, ['product_db.php','product_details.php'], true) ? 'active' : '';



?>
<header>
<nav class="navbar navbar-expand-lg bg-dark navbar-dark">
            <div class="container-fluid">
            <!-- BRAND -->
                <a class="navbar-brand" href="index.php"><?= htmlspecialchars($storename,ENT_QUOTES,'UTF-8') ?></a>
            <!-- MOBILE TOGGLER-->
                <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarSupportedContent" aria-controls="navbarSupportedContent" aria-expanded="false" aria-label="Toggle navigation">
                    <span class="navbar-toggler-icon"></span>
                </button>

            <!-- NAVIGATION CONTENT-->
                <div class="collapse navbar-collapse" id="navbarSupportedContent">
                    <form class="d-flex me-3" action="index.php#products" method="get">
                        <input class="form-control me-2" type="search" name="q" placeholder="Search Products" value="<?= htmlspecialchars((string)($_GET['q'] ?? ''),ENT_QUOTES,'UTF-8') ?>" aria-label="Search" />
                        <button class="btn btn-outline-light" type="submit">Search</button>
                        <a href="index.php#products" class="btn btn-secondary ms-2">Clear</a>

                    </form>
                    <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                        <li class="nav-item">
                            <a class="nav-link <?= $homeActive ?>" aria-current="page" href="index.php">Home</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= $productsActive ?>" href="product_db.php">Products</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="index.php#categories">Categories</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="login.php">Login</a>
                        </li>
                        <li class="nav-item">
                            <?php if(is_logged_in()): ?>
                                <form method="POST" action="logout.php">
                                    <input type="hidden"
                                    name="csrf_token"
                                    value="<?= htmlspecialchars(cart_csrf_token()) ?>">
                                    <button type="submit" class="btn btn-danger">Logout</button>
                                </form>
                                <?php endif; ?>

                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="cart.php">
                                🛒 Cart
                                <span class="badge bg-danger" id="cartCount">
                                    <?= cart_item_count() ?>
                                </span>
                            </a>
                        </li>
                    </ul>
                    
                </div>
            </div>
        </nav>
</header>