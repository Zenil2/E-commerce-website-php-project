<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/cart_functions.php';
require_once __DIR__ . '/includes/auth_function.php';

//Redirect customers who are alreay logged in.

if (is_logged_in()) {
    header("Location: index.php");
    exit;
}
$errors = [];
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    //verify csrf token.
    if (!cart_verify_csrf()) {
        $errors[] = "Invalid request. Please try again.";
    }

    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    //validate email.

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Please enter a valid email address.";
    }

    //validate password.
    if ($password === '') {
        $errors[] = "Please enter your password.";
    }
    if (empty($errors)) {
        //Find customer by email
        $query = "SELECT id, name, email, password_hash FROM users WHERE email = ? LIMIT 1";
        $statement = mysqli_prepare($conn, $query);

        if (!$statement) {
            $errors[] = "Unable to process login right now.";
        } else {
            mysqli_stmt_bind_param($statement, "s", $email);
            mysqli_stmt_execute($statement);

            $result = mysqli_stmt_get_result($statement);
            $user = mysqli_fetch_assoc($result);

            mysqli_stmt_close($statement);

            //verify password.
            if ($user && password_verify($password, $user['password_hash'])) {
                session_regenerate_id(true);
                $_SESSION['user_id'] = (int)$user['id'];
                $_SESSION['user_name'] = $user['name'];
                $_SESSION['user_email'] = $user['email'];

                header("Location: index.php");
                exit;
            } else {
                $errors[] = "Invalid email address or password.";
            }
        }
    }
}

?>

<!doctype html>
<html lang="en" data-bs-theme="light">

<head>
    <title>Login - Online E-commerce Website</title>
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

<body>
    <header>
        <!-- place Navbar here -->
    </header>
    <main>
        <div class="container mt-5">
            <div class="row justify-content-center">
                <div class="col-md-5">
                    <div class="card shadow">
                        <div class="card-body">
                            <h3 class="mb-4">Login</h3>
                             <?php if (!empty($errors)): ?>

                                <div class="alert alert-danger">
                                    <ul class="mb-0">
                                        <?php foreach ($errors as $error): ?>
                                            <li>
                                                <?= htmlspecialchars($error) ?>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                </div>
                            <?php endif; ?>
                            <form method="post" action="">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(cart_csrf_token()) ?>">
                                <div class="mb-3">
                                    <label for="email" class="form-label">Email address</label>
                                    <input type="email" class="form-control" id="email" placeholder="youremail@example.com"
                                    name="email" value="<?= htmlspecialchars($email) ?>" required>

                                </div>
                                <div class="mb-3">
                                    <label for="password" class="form-label">Password</label>
                                    <input type="password" class="form-control" id="password" name="password" required>
                                </div>

                                <button type="submit" class="btn btn-primary w-100">Login</button>

                            </form>
                            <p class="mt-3 mb-0 text-center">
                                Don't have an account?
                                <a href="register.php">Register here</a>
                            </p>

                        </div>
                    </div>
                </div>
            </div>

        </div>
    </main>


    <footer>
        <!-- place footer here -->
    </footer>
    <!-- Bootstrap JavaScript Bundle (includes Popper) -->
    <script
        src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"
        integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI"
        crossorigin="anonymous"></script>

   
</body>

</html>