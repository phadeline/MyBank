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
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Welcome to Our Bank</title>
    <link rel="stylesheet" href="style.css">
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            background: #f1f5f9;
            color: #0f172a;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            margin: 0;
            padding: 20px;
        }
        .welcome-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 36px 32px;
            max-width: 440px;
            width: 100%;
            text-align: center;
            box-shadow: 0 4px 12px rgba(15, 23, 42, 0.06);
        }
        .welcome-card h1 {
            margin: 0 0 8px 0;
            font-size: 1.75rem;
            color: #0f4c81;
        }
        .welcome-card p {
            margin: 0 0 28px 0;
            color: #64748b;
            font-size: 0.95rem;
        }
        .portal-links {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }
        .portal-btn {
            display: block;
            padding: 12px 16px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            font-size: 1rem;
            transition: opacity 0.15s ease;
        }
        .portal-btn:hover {
            opacity: 0.9;
        }
        .btn-customer {
            background: #0f4c81;
            color: #ffffff;
        }
        .btn-register {
            background: #047857;
            color: #ffffff;
        }
        .btn-banker {
            background: #334155;
            color: #ffffff;
            margin-top: 8px;
        }
    </style>
</head>
<body>
    <div class="welcome-card">
        <h1>Welcome to Phay's Bank</h1>
        <p>Select a portal below to access your accounts, open a new profile, or manage customer registrations.</p>

        <div class="portal-links">
            <a href="login.php" class="portal-btn btn-customer">Customer Login</a>
            <a href="register.php" class="portal-btn btn-register">Open a New Account (Register)</a>
            <a href="banker_login.php" class="portal-btn btn-banker">Banker Portal Login</a>
        </div>
    </div>
</body>
</html>
