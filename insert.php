<?php
session_start();
include "./connection.php";

if (isset($_POST['submit'])) {
    $name = trim($_POST['fullname'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    // force default role to 'customer' on registration
    $role = 'customer';
    // default active status for new users
    $status = 1;

    if ($name === '' || $email === '' || $password === '') {
        $_SESSION['error'] = "Please fill in all required fields.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $_SESSION['error'] = "Invalid email address.";
    } else {
        // Check if email already exists
        $stmt = mysqli_prepare($conn, "SELECT id FROM tbl_users WHERE email = ? LIMIT 1");
        mysqli_stmt_bind_param($stmt, "s", $email);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_store_result($stmt);
        if (mysqli_stmt_num_rows($stmt) > 0) {
            $_SESSION['error'] = "Email already registered.";
            mysqli_stmt_close($stmt);
        } else {
            mysqli_stmt_close($stmt);
            $hashedPwd = password_hash($password, PASSWORD_DEFAULT);
            $stmt = mysqli_prepare($conn, "INSERT INTO tbl_users (fullname, email, password, role, status) VALUES (?, ?, ?, ?, ?)");
            mysqli_stmt_bind_param($stmt, "ssssi", $name, $email, $hashedPwd, $role, $status);
            $res = mysqli_stmt_execute($stmt);
            if ($res) { $_SESSION['message'] = "Registration successful ! You can now log in."; }
            else { $_SESSION['error'] = "Registration failed"; }
            mysqli_stmt_close($stmt);
        }
    }
}

header("Location: login.php");
exit;
