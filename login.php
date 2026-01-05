<?php
// Start the session
// Temporary debug helpers — remove in production
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
session_start();
include'./connection.php';

if(isset($_POST['submit'])){
    $username = $_POST['email'];
    $password = $_POST['password'];
    
    //basic validation
    if(empty($username) || empty($password)){
        $_SESSION['error'] = 'Please fill in all fields.';
    }else{
        // Use prepared statement to avoid SQL injection and include the `role` column
        $stmt = mysqli_prepare($conn, "SELECT id, email, password, role FROM tbl_users WHERE email = ? LIMIT 1");
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "s", $username);
            mysqli_stmt_execute($stmt);
            $res = mysqli_stmt_get_result($stmt);
            if ($res && $res->num_rows == 1) {
                $user = $res->fetch_assoc();
                // verify password using password_verify (matches insert.php)
                if (password_verify($password, $user['password'])) {
                    // store useful session values
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['role'] = $user['role'] ?? 'customer';
                    mysqli_stmt_close($stmt);
                    // redirect based on role
                    if (isset($user['role']) && $user['role'] === 'admin') {
                        header("Location: admin_dashboard.php");
                        exit();
                    } else {
                        header("Location: index.php");
                        exit();
                    }
                } else {
                    $_SESSION['error'] = 'Invalid password.';
                }
            } else {
                $_SESSION['error'] = 'Invalid email.';
            }
            mysqli_stmt_close($stmt);
        } else {
            $_SESSION['error'] = 'Database error.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | User Management</title>
    <link rel="stylesheet" href="./main.css">
</head>

<body>
    <main class="container">
        <h1 class="page-title">Login</h1>
        <form action="#" method="post" name="user_form">
            <div class="field-group">
                <label for="email">E-mail</label>
                <input type="email" id="email" name="email">
            </div>
            <div class="field-group">
                <label for="pwd">Password</label>
                <input type="password" id="pwd" name="password">
            </div>
            <button type="submit" name="submit" class="btn">Login</button>
        </form>
        <?php if(isset($_SESSION['error'])): ?>
            <p class="error"><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></p>
        <?php endif; ?>
        <div class="btn-group">
            <span class="note">don't have an account? <a href="signup.php" class="text-link">Register Now </a></span>
            <br><br>
            <a href="index.php" class="text-link" title="Back to Home">&larr; Back to Home </a>

        </div>
    </main>
</body>

</html>