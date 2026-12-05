<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();
require 'db.php';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $pdo->prepare('SELECT SSN, Branch_ID, email, PASS_WORD FROM Bank_Employee WHERE email = ?');
    $stmt->execute([$email]);
    $banker = $stmt->fetch();

    if ($banker && ($password === $banker['PASS_WORD'] || password_verify($password, $banker['PASS_WORD']))) {
        session_regenerate_id(true);
        $_SESSION['banker_ssn']       = $banker['SSN'];
        $_SESSION['banker_branch_id'] = $banker['Branch_ID'];
        $_SESSION['banker_email']     = $banker['email'];

        header('Location: complete_registration.php');
        exit;
    } else {
        $error = 'Invalid banker email or password.';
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
    <h2>Banker Login</h2>
    <p style="color:red;"><?= htmlspecialchars($error) ?></p>
    <form method="POST">
        <input type="email" name="email" placeholder="Banker Email (e.g. inter@ymail.com)" required><br><br>
        <input type="password" name="password" placeholder="Password" required><br><br>
        <button type="submit">Log In as Banker</button>
    </form>
    <p><a href="index.php">Back to Login</a></p>
</body>
</html>
