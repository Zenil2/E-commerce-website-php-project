<?php

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/cart_functions.php';
require_once __DIR__ . '/includes/auth_function.php';

//Redirect alreay logged in customers.
if (is_logged_in()) {
    header("Location: index.php");
    exit;
}

$errors = [];

$name = '';
$email = '';
$phone = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    //verify CSRF token.
    if (!cart_verify_csrf()) {
        $errors[] = "Invalid request.Please try again.";
    }

    //Collect form data.
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');

    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    //Validate name.

    if ($name === '' || strlen($name) > 150) {
        $errors[] = "Please enter a valid name (Maximum 150 characters allowed).";
    }

    //Validate email.

    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) {
        $errors[] = "Please enter a valid email address.";
    }

    //Validate phone.
    if ($phone !== '' && !preg_match('/^[0-9+\-\s()]{7,20}$/', $phone)) {
        $errors[] = "Please a valid phone number.";
    }

    //Validate password.
    if (strlen($password) < 8) {
        $errors[] = "Password must contain atleast 8 characters.";
    }

    if ($password !== $confirmPassword) {
        $errors[] = "Password do not match.";
    }

    if (empty($errors)) {
        //check whether email alreay exits.
        $checkEmail = "SELECT id FROM users WHERE email = ? LIMIT 1";
        $checkStmt = mysqli_prepare($conn, $checkEmail);

        if (!$checkStmt) {
            $errors[] = "Unable to process registraion right now.";
        } else {
            mysqli_stmt_bind_param($checkStmt, "s", $email);
            mysqli_stmt_execute($checkStmt);
            mysqli_stmt_store_result($checkStmt);

            if (mysqli_stmt_num_rows($checkStmt) > 0) {
                $errors[] = "This email address is alreay registered.";
            }
            mysqli_stmt_close($checkStmt);
        }
    }

    //Crete customer account.
    if (empty($errors)) {
        $passwordHash = password_hash($password, PASSWORD_DEFAULT);
        $insertUser = "INSERT INTO users (name,email,phone,password_hash)
                VALUES (?, ?, ?, ?)";

        $insertStmt = mysqli_prepare($conn, $insertUser);
        if (!$insertStmt) {
            $errors[] = "Unable to create your account. please try again.";
        } else {
            mysqli_stmt_bind_param($insertStmt, "ssss", $name, $email, $phone, $passwordHash);
            if (mysqli_stmt_execute($insertStmt)) {


                $userID = mysqli_insert_id($conn);

                //Log in the newly registered customer.
                session_regenerate_id(true);

                $_SESSION['user_id'] = $userID;
                $_SESSION['user_name'] = $name;
                $_SESSION['user_email'] = $email;

                mysqli_stmt_close($insertStmt);

                header("Location: index.php");
                exit;
            } else {
                $errors[] = "Registration failed. Please try again.";
            }

            mysqli_stmt_close($insertStmt);
        }
    }
}
?>
<!doctype html>
<html lang="en" data-bs-theme="light">

<head>
    <title>Customer Registration</title>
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
            <div class="col-md-6 col-lg-5">
                <div class="card shadow-sm">
                <div class="card-body p-4">
                    <div class="text-center mb-4">
                        <h2 class="text-center mb-4">Create Your Account</h2>
                    </div>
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
                        <form action="" method="post">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(cart_csrf_token()) ?>">

                            
                                <div class="mb-3">
                                    <label for="name" class="form-label">Full Name</label>
                                    <input type="text" class="form-control" id="name" name="name" maxlength="150" value="<?= htmlspecialchars($name) ?>" required>

                                </div>
                                <div class="mb-3">
                                    <label for="email" class="form-label">Email address</label>
                                    <input type="email" class="form-control" id="email" name="email" aria-describedby="emailHelp" maxlength="150" value="<?= htmlspecialchars($email) ?>">
                                    <div id="emailHelp" class="form-text">We'll never share your email with anyone else.</div>
                                </div>
                                <div class="mb-3">
                                    <label for="phone" class="form-label">Phone Number (Optinoal)</label>
                                    <input type="tel" class="form-control" id="phone" name="phone" maxlength="20" value="<?= htmlspecialchars($phone) ?>">

                                </div>
                                <div class="mb-3">
                                    <label for="password" class="form-label">Password</label>
                                    <input type="password" class="form-control" id="password" name="password" minlength="8" required>
                                </div>
                                <div class="mb-3">
                                    <label for="confirm_password" class="form-label"> Confirm Password</label>
                                    <input type="password" class="form-control" id="confirm_password" name="confirm_password" minlength="8" required>
                                </div>

                                <button type="submit" class="btn btn-primary w-100">register</button>
                            
                            <p class="text-center mt-3 mb-0">
                                Already have an account?
                                <a href="login.php">Login here</a>
                            </p>
                        </form>
                        </div>
                        
                    </div>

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