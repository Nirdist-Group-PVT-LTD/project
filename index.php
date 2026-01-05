<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Management</title>
    <link rel="stylesheet" href="./main.css">
</head>
<body>
    <main class="container">
        <div class="customer_dash"><a href="customer_dashboard.php">Customer Dashboard</a></div>
    <h1>User Management</h1>
    <div class="text-container">
    <p>Welcome to the User Management System. Here you can manage user accounts, roles, and permissions.</p>
    </div>
    <section class="list-box">
        <h2 class="section-title">Features</h2>
        <ul>
            <li>Create, read, update, and delete user accounts</li>
            <li>Assign roles and permissions to users (Basic SESSION)</li>
            <li>List all users</li>
        </ul>
    </section>
    <div class="btn-group">
        <a href="signup.php" class="btn btn-secondary">Register User</a>
        <a href="list.php" class="text-link">View All Users &rarr;</a>
    </div>
    <div class="logou">
        <a href="logout.php" class="text-link">Logout &rarr;</a>
    </div>
    </main>
</body>
</html>