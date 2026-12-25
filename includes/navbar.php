<?php

require_once './includes/function.php';
require_once './includes/cart_functionS.php';
require_once './includes/auth_function.php';

$currentPage = basename($_SERVER['PHP_SELF']);
$storename = "Online E-commerce Website";

$homeActive = ($currentPage === 'index.php') ? 'active' : '';

$productsActive = in_array($currentPage, ['products-db.php', 'product-details.php'], true) ? 'active' : '';


?>
<header>
    <nav class="navbar navbar-expand-lg bg-dark navbar-dark">
        <div class="container-fluid">
            <!-- BRAND -->
            <a class="navbar-brand" href="index.php"><?= htmlspecialchars($storename, ENT_QUOTES, 'UTF-8') ?></a>

            <!-- MOBILE TOGGLER -->
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarSupportedContent" aria-controls="navbarSupportedContent" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="navbarSupportedContent">
                <!-- SEARCH BAR -->
                <form
                    class="d-flex align-items-center mx-lg-3 my-2 my-lg-0 flex-grow-1"
                    style="max-width: 420px;"
                    action="index.php#products"
                    method="get">
                    <input
                        class="form-control me-2"
                        type="search"
                        name="q"
                        placeholder="Search Products"
                        value="<?= htmlspecialchars((string)($_GET['q'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                        aria-label="Search Products">

                    <button class="btn btn-outline-light me-2" type="submit">
                        Search
                    </button>
                    <a href="index.php#products" class="btn btn-secondary">
                        Clear
                    </a>
                </form>
                <!-- NAVIGATION LINKS -->
                <ul class="navbar-nav ms-auto align-items-lg-center">

                    <li class="nav-item">
                        <a class="nav-link <?= $homeActive ?>" href="index.php">
                            Home
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= $productsActive ?>" href="product-db.php">
                            Products
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="index.php#categories">
                            Categories
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="cart.php">
                            🛒 Cart
                            <span class="badge bg-danger">
                                <?= cart_item_count() ?>
                            </span>
                        </a>
                    </li>
                    <?php if (is_logged_in()): ?>
                        <li class="nav-item dropdown">
                            <a
                                class="nav-link dropdown-toggle"
                                href="#"
                                id="accountDropdown"
                                role="button"
                                data-bs-toggle="dropdown"
                                aria-expanded="false">

                                👤 <?= htmlspecialchars($_SESSION['user_name'], ENT_QUOTES, 'UTF-8') ?>
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <li>
                                    <a class="dropdown-item" href="my-account.php">
                                        My Account
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item" href="my-orders.php">
                                        My Orders
                                    </a>
                                </li>
                                <li>
                                    <hr class="dropdown-divider">
                                </li>
                                <li>
                                    <form method="POST" action="logout.php">
                                        <input
                                            type="hidden"
                                            name="csrf_token"
                                            value="<?= htmlspecialchars(cart_csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                                        <button type="submit" class="dropdown-item text-danger">
                                            Logout
                                        </button>
                                    </form>
                                </li>
                            </ul>
                        </li>
                    <?php else: ?>
                        <li class="nav-item">
                            <a class="nav-link" href="login.php">Login</a>
                        </li>
                        <li class="nav-item">
                            <a class="btn btn-primary btn-sm ms-lg-2" href="register.php">
                                Register
                            </a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
        </div>
    </nav>
</header>