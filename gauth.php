<?php
require_once 'vendor/autoload.php';

// Configure Database
$host = 'localhost';
$dbname = 'your_db';
$user = 'root';
$pass = '';
$pdo = new PDO("mysql:host=$host;dbname=$dbname", $user, $pass);

// Get the token from POST
$id_token = $_POST['token'];

$client = new Google_Client(['client_id' => '1079405364960-qrq68tlfmlq3ud5krvmd0abn0ih9oh6m.apps.googleusercontent.com']);
$payload = $client->verifyIdToken($id_token);

if ($payload) {
    // Token is valid! Get user info
    $google_id = $payload['sub'];
    $email = $payload['email'];
    $name = $payload['name'];
    $picture = $payload['picture'];

    // --- SIGN UP OR SIGN IN LOGIC ---
    
    // Check if user already exists
    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user) {
        // [SIGN IN] User exists, log them in
        session_start();
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['email'] = $user['email'];
    } else {
        // [SIGN UP] User doesn't exist, create them
        $stmt = $pdo->prepare("INSERT INTO users (google_id, name, email, avatar) VALUES (?, ?, ?, ?)");
        $stmt->execute([$google_id, $name, $email, $picture]);
        
        // Then log them in
        session_start();
        $_SESSION['user_id'] = $pdo->lastInsertId();
        $_SESSION['email'] = $email;
    }

    echo json_encode(['success' => true, 'name' => $name]);

} else {
    // Invalid token
    echo json_encode(['success' => false, 'error' => 'Invalid Token']);
}
?>