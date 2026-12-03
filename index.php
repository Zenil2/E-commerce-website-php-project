<?php

//declare(strict_types=1);

require_once './config/database.php';
require_once './includes/function.php';
require_once './includes/cart_functions.php';

$storename = "Online E-commerce Website";

if (!function_exists('e')) {
    function e($value): string
    {
        return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
    }
}

//Read and validate homepage filters
$searchTerm = trim((string)($_GET['q'] ?? ''));
$searchTerm = mb_substr($searchTerm, 0, 100);

$categoryId = filter_input(INPUT_GET, 'category_id', FILTER_VALIDATE_INT);
if (!$categoryId || $categoryId < 1) {
    $categoryId = null;
}

//Load active categories from the database

$categorySQL = "
    SELECT id, name 
    FROM category
    WHERE status = 1
    ORDER BY name ASC 
    ";
$categoryResult = mysqli_query($conn, $categorySQL);

if (!$categoryResult) {
    error_log('Category query failed: ' . mysqli_error($conn));
    http_response_code(500);
    exit("Unable to load categories right now.");
}

//load active products, optionally filtered by category and search term

$productSQL = "
                SELECT
                p.id,
                p.name,
                p.description,
                p.price,
                p.discount,
                p.stock,
                p.image,
                p.category_id,
                c.name as category_name
                FROM products as p
                LEFT JOIN category AS c
                ON p.category_id = c.id
                AND c.status = 1
                WHERE p.status = 1
                ";

if ($categoryId !== null) {
    $productSQL .= " AND p.category_id = ?";
}
if ($searchTerm !== '') {
    $productSQL .= " AND(
                    p.name LIKE ?
                    OR p.description LIKE ?
                    OR c.name LIKE ?
                    )";
}
$productSQL .= " ORDER BY p.id DESC LIMIT 8";

$productStmt = mysqli_prepare($conn, $productSQL);

if (!$productStmt) {
    error_log('product prepared failed:' . mysqli_error($conn));
    http_response_code(500);
    exit("Unable to load products right now.");
}

$searchLike = "%" . $searchTerm . "%";

if ($categoryId !== null && $searchTerm !== '') {
    mysqli_stmt_bind_param($productStmt, 'isss', $categoryId, $searchLike, $searchLike, $searchLike);
} else if ($categoryId !== null) {
    mysqli_stmt_bind_param($productStmt, "i", $categoryId);
} else if ($searchTerm !== '') {
    mysqli_stmt_bind_param($productStmt, 'sss', $searchLike, $searchLike, $searchLike);
}

if (!mysqli_stmt_execute($productStmt)) {
    error_log("Product query failed:" . mysqli_stmt_error($productStmt));
    http_response_code(500);
    exit("Unable to load products now");
}
$productResult = mysqli_stmt_get_result($productStmt);

if (!$productResult) {
    error_log("Could not retrive product results: " . mysqli_stmt_error($productStmt));
    http_response_code(500);
    exit("Unable to load products right now.");
}

$selectedCategoryName = '';

if ($categoryId !== null) {
    $categoryLookup = mysqli_prepare($conn, "SELECT name FROM category WHERE id = ? AND status = 1 LIMIT 1");
    if ($categoryLookup) {
        mysqli_stmt_bind_param($categoryLookup, 'i', $categoryId);
        mysqli_stmt_execute($categoryLookup);
        $categoryLookupResult = mysqli_stmt_get_result($categoryLookup);
        $selectedCategory = mysqli_fetch_assoc($categoryLookupResult);
        $selectedCategoryName = $selectedCategory['name'] ?? '';
        mysqli_stmt_close($categoryLookup);
    }
}
$pageTitle = $storename . ' | Shop Online';


?>




<!doctype html>
<html lang="en" data-bs-theme="light">

<head>
    <title><?= $storename ?></title>
    <!-- Required meta tags -->
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />

    <!-- Bootstrap CSS v5.3.8 -->
    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css"
        rel="stylesheet"
        integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB"
        crossorigin="anonymous" />
    <link rel="stylesheet" href="asets/css/style.css">
</head>

<body>
    <header>
        <?php require_once __DIR__ . '/includes/navbar.php'; ?>
    </header>

    <main>
        <section class="hero">
            <div class="container">
                <div class="row align-items-center">
                    <div class="col-md-7">
                        <h1>
                            Shop Smart, Shop Better
                        </h1>
                        <p class="lead mt-3">
                            Discover quality products at great price.
                        </p>
                        <a href="#products" class="btn btn-light btn-lg mt-3">
                            Shop Now
                        </a>
                    </div>
                    <div class="col-md-5 text-center">
                        <div class="display-1">
                            🛒
                        </div>
                    </div>

                </div>
            </div>
        </section>
        <section class="py-5" id=categories>
            <div class="container">
                <div class="text-center mb-5">
                    <h2>Shop by category</h2>
                    <p class="text-muted">Explore our popular categories</p>
                </div>
                <div class="row g-4">
                    <?php if (mysqli_num_rows($categoryResult) > 0): ?>
                        <?php while ($category = mysqli_fetch_assoc($categoryResult)): ?>

                            <div class="col-6 col-md-4 col-lg-3">
                                <div class="card category-card h-100 shadow-sm">
                                    <div class="card-body text-center d-flex flex-column">
                                        <div class="display-5 mb-2" aria-hidden="true">
                                            🛍
                                        </div>
                                        <h5 class="card-title">
                                            <?= e($category['name']) ?>
                                        </h5>
                                        <a href="index.php?category_id=<?= (int)$category['id'] ?>#products" class="btn btn-outline-primary mt-auto">View Products</a>
                                    </div>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <div class="col-12">
                            <p class="text-center text-muted">
                                No active categories are available yet.
                            </p>

                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </section>
        <section class="py-5 bg-light" id="products">
            <div class="container">
                <div class="text-center">
                    <h2>
                        <?php if ($selectedCategoryName !== ''): ?>
                            <?= e($selectedCategoryName) ?>Products
                        <?php elseif ($searchTerm !== ''): ?>
                        <?php else: ?>
                            Featured Products
                        <?php endif; ?>
                    </h2>
                    <p class="text-muted">
                        <?php if ($searchTerm !== ''): ?>
                            Result Matching "<?= e($searchTerm) ?>"
                        <?php else: ?>
                            Explore our latest available products.
                        <?php endif; ?>
                    </p>
                    <?php if ($categoryId !== null || $searchTerm !== ''): ?>
                        <a href="index.php#products" class="btn btn-sm btn-outline-secondary">Clear Filters</a>
                    <?php endif ?>
                </div>
                <div class="row g-4">
                    <?php if(mysqli_num_rows($productResult) > 0): ?>    
                    <?php while($product = mysqli_fetch_assoc($productResult)): ?>
                        <?php 
                            $imageFilename = basename($product['image'] ?? '');
                            $imageFile = __DIR__ .'/uploads/products/'.$imageFilename;

                            $imageUrl = ($imageFilename !== '' && is_file($imageFile)) ? 'uploads/products/' .rawurlencode($imageFilename) : 'asets/images/no.image.png';

                            $finalPrice = calculateDiscountedPrice((float)$product['price'],(float)$product['discount']);

                            $inStock = (int)$product['stock'] > 0;

                        ?>

                        <div class="col-12 col-sm-6 col-lg-3">
                            <div class="card product-card h-100 shadow-sm">
                                <a href="product_details.php?id=<?= (int)$product['id'] ?>" class="text-decoration-none">
                                    <img src="<?= e($imageUrl) ?>"
                                    class="card-img-top product-image"
                                    alt="<?= e($product['name']) ?>"
                                    loading="lazy"
                                    style="height: 220px; object-fit:contain; background: #fff;"
                                    />

                                </a>

                                
                                <div class="card-body d-flex flex-column">
                                    <span class="badge bg-secondary align-self-start mb-2">
                                        <?= e($product['category_name'] ?? 'uncategorized') ?>
                                    </span>
                                    <h5 class="card-title">
                                        <a href="product_details.php?id=<?= (int)$product['id'] ?>" class="text-dark text-decoration-none">
                                            <?= e($product['name']) ?>
                                    </a>
                                    </h5>
                                    <p class="card-text text-muted small">
                                        <?= e(mb_strimwidth((string)($product['description'] ?? ''),0,90,'......')) ?>
                                    </p>


                                    <div class="mt-auto">
                                        <?php if((float)$product['discount'] > 0):?>
                                            <p class="mb-1 text-muted">
                                                <del><?= formatPrice($product['price']) ?></del>
                                                <span class="badge bg-danger ms-1">
                                                    <?= e($product['discount']) ?>%OFF
                                                </span>
                                            </p>
                                            <?php endif; ?>
                                            <h5 class="text-primary mb-2">
                                                <?= formatPrice($finalPrice) ?>
                                        </h5>
                                         <?php if($inStock): ?>
                                        <p class="text-success small mb-2">
                                            In Stock(<?= (int)$product['stock'] ?> available)
                                        </p>
                                        <a href="product_details.php?id=<?= (int)$product['id'] ?>" class="btn btn-primary w-100">
                                            View Details
                                        </a>
                                        <?php else: ?>
                                            <p class="text-danger small mb-2">Out of Stock</p>
                                            <button type="button" class="btn btn-secondary w-100" disabled>Out of Stock</button>
                                    <?php endif; ?>   
                                    </div>
                                
                                </div>
                            </div>

                        </div>
                    <?php endwhile; ?>
                    <?php else: ?>
                        <div class="col-12">
                            <div class="alert alert-info text-center">
                                No products found. Try another search or category.
                            </div>
                            <div class="text-center">
                                <a href="index.php#products" class="btn btn-outline-primary">
                                    View All Products
                                </a>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="text-center mt-5">
                    <a href="product_db.php" class="btn btn-outline-primary btn-lg">
                        View All products
                    </a>
                </div>
            </div>

        </section>

        <section class="offer-section py-5">
            <div class="container text-center">
                <h2>Find Your Next Favorite Product</h2>
                <p class="lead">
                    Browse our catalogue and check the latest prices and availability.
                </p>
                <a href="product_db.php" class="btn btn-warning btn-lg">
                    Shop Now
                </a>
            </div>

        </section>
    </main>

    <footer class="bg-dark text-white py-4">
        <div class="container">
            <div class="row g-4">
                <div class="col-md-4">
                    <h5><?= $storename ?></h5>
                    <p class="text-white-50 mb-0">
                        Your trusted online shopping destination
                    </p>
                </div>
                <div class="col-md-4">
                    <h5>Quick Links</h5>
                    <ul class="list-unstyled mb-0">
                        <li>
                            <a href="index.php" class="link-light">Home</a>
                        </li>
                        <li>
                            <a href="product_db.php" class="link-light">Products</a>
                        </li>
                        <li>
                            <a href="index.php#categories" class="link-light">Categories</a>
                        </li>
                        <li>
                            <a href="cart.php" class="link-light">Shopping Cart</a>
                        </li>

                    </ul>
                </div>
                <div class="col-md-4">
                    <h5>Shopping</h5>
                    <p class="text-white-50 mb-0">
                        Product prices, discount and stock avaibility are displayed from the current catalogue.
                    </p>
                </div>
            </div>
            <hr class="border-secondary">
                <p class="text-center text-white-50 mb-0">
                    &copy; <?= date("Y") ?><?= $storename ?>.All Rights Reserved.
                </p> 
        </div>
    </footer>
    <!-- Bootstrap JavaScript Bundle (includes Popper) -->
    <script
        src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"
        integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI"
        crossorigin="anonymous"></script>
    <script src="asets/js/script.js"></script>
    <?php mysqli_stmt_close($productStmt) ?>
</body>

</html>