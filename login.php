<?php
session_start();
require 'db.php';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    // Update 'customer' if your table has a different name
    $stmt = $pdo->prepare('SELECT Customer_SSN, First_Name, L_Name, EMAIL, PASS_WORD FROM Customers WHERE EMAIL = ?');
    $stmt->execute([$email]);
    $customer = $stmt->fetch();

    // Checks plain-text match (your current setup) OR hashed passwords
    if ($customer && ($password === $customer['PASS_WORD'] || password_verify($password, $customer['PASS_WORD']))) {
        session_regenerate_id(true);
        $_SESSION['customer_ssn'] = $customer['Customer_SSN'];
        $_SESSION['first_name']   = $customer['First_Name'];
        $_SESSION['email']        = $customer['EMAIL'];
        
        header('Location: dashboard.php');
        exit;
    } else {
        $error = 'Invalid email or password.';
    }
}
?>
<!DOCTYPE html>
<html>
    <head>
        <link rel="icon" type="image/png" href="piggy.png">

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <h2>Customer Login</h2>
    <p style="color:red;"><?= htmlspecialchars($error) ?></p>
    <form method="POST">
        <input type="email" name="email" placeholder="Email" required><br><br>
        <input type="password" name="password" placeholder="Password" required><br><br>
        <button type="submit">Log In</button>
    </form>
    <p>Are you a banker? <a href="banker_login.php">Banker Portal Login</a></p>
    <p>New to Our Bank? Register here: <a href="register.php">REGISTER HERE</a></p>

</body>
</html>
