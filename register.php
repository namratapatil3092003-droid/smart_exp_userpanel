<?php
// register.php (User Panel Register)
session_start();

// DB Connection
$host = "localhost";
$user = "root";
$pass = "root";
$db   = "smart_expanse_db";   // change to your DB name

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
    die("DB Connection Failed");
}

$errors = [];
$success = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $fname   = trim($_POST['fname']);
    $lname   = trim($_POST['lname']);
    $uname   = trim($_POST['username']);
    $email   = trim($_POST['email']);
    $pass1   = $_POST['password'];
    $pass2   = $_POST['confirm_password'];
    $agree   = isset($_POST['agree']);

    if (!$fname || !$lname || !$uname || !$email || !$pass1 || !$pass2) {
        $errors[] = "All fields are required.";
    }

    if (strlen($uname) < 3) {
        $errors[] = "Username must be at least 3 characters.";
    }

    if (strlen($pass1) < 6) {
        $errors[] = "Password must be at least 6 characters.";
    }

    if ($pass1 !== $pass2) {
        $errors[] = "Passwords do not match.";
    }

    if (!$agree) {
        $errors[] = "You must agree to Terms & Conditions.";
    }

    // Check username or email exists
    $check = $conn->prepare("SELECT id FROM users_panel WHERE username=? OR email=? LIMIT 1");
    $check->bind_param("ss", $uname, $email);
    $check->execute();
    $check->store_result();
    if ($check->num_rows > 0) {
        $errors[] = "Username or Email already exists.";
    }

    // Insert user
    if (empty($errors)) {
        $hash = password_hash($pass1, PASSWORD_DEFAULT);

        $stmt = $conn->prepare("INSERT INTO users_panel(first_name,last_name,username,email,password_hash) VALUES(?,?,?,?,?)");
        $stmt->bind_param("sssss", $fname, $lname, $uname, $email, $hash);

        if ($stmt->execute()) {
            $success = "Account created successfully! Redirecting...";
            header("refresh:2; url=user_login.php");
        } else {
            $errors[] = "Error creating account.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Create Account - User Panel</title>
<meta name="viewport" content="width=device-width, initial-scale=1">

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

<style>
    html,body{height:100%;}
    body{
        background: linear-gradient(120deg,#6d7bef 0%,#7b58c6 100%);
        font-family: Arial, sans-serif;
    }
    .card-box{
        width:420px;
        background:#fff;
        margin:40px auto;
        border-radius:12px;
        padding:32px;
        box-shadow:0 10px 30px rgba(0,0,0,0.12);
    }
    .logo-space { height: 48px; }
    h2{font-weight:700;font-size:28px;}
    .form-control{
        border-radius:10px;
        height:48px;
    }
    .btn-grad{
        background: linear-gradient(90deg,#5f66f4,#7b4fc6);
        color:#fff;
        height:48px;
        border-radius:10px;
        font-weight:600;
    }
</style>
</head>

<body>
<div class="d-flex align-items-center justify-content-center" style="min-height:100vh;">
    <div class="card-box">

        <!-- Removed BERRY but kept spacing -->
        <div class="logo-space text-center"></div>

        <div class="text-center mb-3">
            <h2>Create Account</h2>
            <p class="text-muted">Join us and start managing your finances</p>
        </div>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger"><?php echo implode("<br>", $errors); ?></div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>

        <form method="POST">
            <div class="row mb-3">
                <div class="col"><input type="text" name="fname" class="form-control" placeholder="First Name"></div>
                <div class="col"><input type="text" name="lname" class="form-control" placeholder="Last Name"></div>
            </div>

            <div class="mb-3">
                <input type="text" name="username" class="form-control" placeholder="Username">
            </div>

            <div class="mb-3">
                <input type="email" name="email" class="form-control" placeholder="Email Address">
            </div>

            <div class="mb-3">
                <input type="password" name="password" class="form-control" placeholder="Password">
                <small class="text-muted">Min 6 characters</small>
            </div>

            <div class="mb-3">
                <input type="password" name="confirm_password" class="form-control" placeholder="Confirm Password">
            </div>

            <div class="form-check mb-3">
                <input class="form-check-input" type="checkbox" name="agree" id="agree">
                <label for="agree" class="form-check-label">I agree to the <a href="#">Terms & Conditions</a></label>
            </div>

            <button class="btn btn-grad w-100">Create Account</button>

            <hr class="my-4">

            <div class="text-center">
                Already have an account? <a href="login.php">Sign In here</a>
            </div>

        </form>
    </div>
</div>
</body>
</html>
 