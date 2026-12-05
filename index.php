<?php
session_start();

// Automatically redirect if a user or banker is already logged in
if (isset($_SESSION['customer_ssn'])) {
    header('Location: dashboard.php');
    exit;
}

if (isset($_SESSION['banker_ssn'])) {
    header('Location: complete_registration.php');
    exit;
}
?>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Phay's Piggy Bank</title>
    <link rel="icon" type="image/png" href="assets/piggy.png">
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="card" style="text-align: center;">
        <h2 style="color: #0f4c81; font-size: 1.75rem;">Phay's Piggy Bank</h2>
        <p class="subtitle">Select a portal below to access your accounts, open a new profile, or manage customer registrations.</p>

        <div style="display: flex; flex-direction: column; gap: 12px;">
            <a href="login.php" class="btn">Customer Login</a>
            <a href="register.php" class="btn" style="background-color: #047857;">Open a New Account (Register)</a>
            <a href="banker_login.php" class="btn" style="background-color: #334155; margin-top: 6px;">Banker Portal Login</a>
        </div>
    </div>
</body>
