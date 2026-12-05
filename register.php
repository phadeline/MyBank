<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require 'db.php';
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $ssn        = trim($_POST['customer_ssn'] ?? '');
    $first_name = trim($_POST['first_name'] ?? '');
    $m_name     = trim($_POST['m_name'] ?? '');
    $m_name     = ($m_name === '') ? null : $m_name;
    $l_name     = trim($_POST['l_name'] ?? '');
    $home_no    = trim($_POST['home_no'] ?? '');
    $street     = trim($_POST['street_name'] ?? '');
    $city       = trim($_POST['city'] ?? '');
    $state      = trim($_POST['c_state'] ?? '');
    $email      = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL);
    $password   = $_POST['password'] ?? '';

    if (filter_var($email, FILTER_VALIDATE_EMAIL) && strlen($password) >= 6 && !empty($ssn)) {
        $hash = password_hash($password, PASSWORD_DEFAULT);

        $sql = 'INSERT INTO pending_customers 
                (Customer_SSN, First_Name, M_name, L_Name, Home_no, Street_name, city, C_state, EMAIL, PASS_WORD) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)';
        
        $stmt = $pdo->prepare($sql);

        try {
            $stmt->execute([
                $ssn, $first_name, $m_name, $l_name,
                $home_no, $street, $city, $state,
                $email, $hash
            ]);
            $message = 'Application submitted! A banker will assign your branch and activate your account shortly.';
             header('Location:  complete_registration.php');
        } catch (PDOException $e) {
            $message = 'Submission failed: ' . htmlspecialchars($e->getMessage());
        }
    } else {
        $message = 'Please fill in all required fields, use a valid email, and set a password of at least 6 characters.';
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
    <h2>Customer Registration</h2>
    <p style="color: green;"><?= $message ?></p>

    <form method="POST">
        <input type="text" name="customer_ssn" placeholder="Customer SSN (e.g. 600000006)" required><br><br>
        <input type="text" name="first_name" placeholder="First Name" required><br><br>
        <input type="text" name="m_name" placeholder="Middle Name (Optional)"><br><br>
        <input type="text" name="l_name" placeholder="Last Name" required><br><br>
        <input type="text" name="home_no" placeholder="Home Number (e.g. 58)" required><br><br>
        <input type="text" name="street_name" placeholder="Street Name (e.g. Newbury St)" required><br><br>
        <input type="text" name="city" placeholder="City" required><br><br>
        <input type="text" name="c_state" placeholder="State (e.g. Massachusetts)" required><br><br>
        <input type="email" name="email" placeholder="Email" required><br><br>
        <input type="password" name="password" placeholder="Password (min 6 chars)" required><br><br>
        <button type="submit">Submit Registration</button>
    </form>
    <p>Already approved? <a href="login.php">Log in here</a></p>
    <p>Are you a banker? <a href="banker_login.php">Banker Portal Login</a></p>

</body>
</html>
