<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register | User Management</title>
    <link rel="stylesheet" href="./main.css">
</head>
<body>
    <main class="container">
        <h1 class="page-title">Register</h1>

        <form action="insert.php" method="post" name="user_form">

            <div class="field-group">
                <label for="name">Username</label>
                <input type="text" id="name" name="name" required>
            </div>

            <div class="field-group">
                <label for="email">E-mail</label>
                <input type="email" id="email" name="email" required>
            </div>

            <div class="field-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" required>
            </div>

            <button type="submit" name="submit" class="btn">Register</button>
        </form>

        <div class="btn-group">
            <span class="note">
                Already have an account?
                <a href="login.php" class="text-link">Login Now</a>
            </span>
            <br><br>
            <a href="index.php" class="text-link" title="Back to Home">&larr; Back to Home</a>
        </div>

        <div class="btn-group">
            <h2>Login or Sign Up</h2>

    <div id="g_id_onload"
         data-client_id="YOUR_CLIENT_ID.apps.googleusercontent.com"
         data-callback="handleCredentialResponse"
         data-auto_prompt="false">
    </div>

    <div class="g_id_signin" data-type="standard"></div>

    <script>
      function handleCredentialResponse(response) {
        // Send the token to your PHP backend
        fetch('auth.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: 'token=' + response.credential
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Login successful, redirect user
                alert("Hello " + data.name + "! You are now logged in.");
                window.location.href = 'dashboard.php';
            } else {
                alert("Login failed: " + data.error);
            }
        });
      }
    </script>
        </div>
    </main>
</body>
</html>
