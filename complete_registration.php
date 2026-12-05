<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();
require 'db.php';

// Restrict to logged-in bankers only
if (!isset($_SESSION['banker_ssn'])) {
    header('Location: banker_login.php');
    exit;
}

$message = '';
$isSuccess = false;

// 1. Complete registration when a banker submits a pending customer
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['customer_ssn'])) {
    $customer_ssn    = $_POST['customer_ssn'];
    $branch_id       = $_POST['branch_id'] ?? '';
    $banker_ssn      = $_POST['banker_ssn'] ?? '';
    $account_type    = $_POST['account_type'] ?? 'CHECKING';
    $initial_deposit = round((float)($_POST['initial_deposit'] ?? 0), 2);
    $allowedTypes    = ['CHECKING', 'SAVINGS', 'MONEY_MARKET'];

    try {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare('SELECT * FROM pending_customers WHERE Customer_SSN = ? FOR UPDATE');
        $stmt->execute([$customer_ssn]);
        $pending = $stmt->fetch();

        if ($pending && !empty($branch_id) && !empty($banker_ssn) && in_array($account_type, $allowedTypes, true)) {
            // A. Insert customer into Customers
            $insertSql = 'INSERT INTO Customers 
                (Customer_SSN, First_Name, M_name, L_Name, Home_no, Street_name, city, C_state, Branch_ID, Banker_SSN, EMAIL, PASS_WORD) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)';
            
            $pdo->prepare($insertSql)->execute([
                $pending['Customer_SSN'],
                $pending['First_Name'],
                $pending['M_name'],
                $pending['L_Name'],
                $pending['Home_no'],
                $pending['Street_name'],
                $pending['city'],
                $pending['C_state'],
                $branch_id,
                $banker_ssn,
                $pending['EMAIL'],
                $pending['PASS_WORD']
            ]);

            // B. Create their initial account in ACCOUNT
            $maxAccStmt = $pdo->query('SELECT MAX(Account_No) FROM ACCOUNT FOR UPDATE');
            $nextAccNo  = ((int)$maxAccStmt->fetchColumn() ?: 1000) + 1;

            $fixedRate = ($account_type === 'SAVINGS') ? 3.25 : null;
            $overdraft = ($account_type === 'CHECKING') ? 500.00 : null;

            $accSql = 'INSERT INTO ACCOUNT (Account_No, Account_Type, Account_SSN, Fixed_Rate, Overdraft, Loan_Amount, Loan_Repayment, Amount)
                       VALUES (?, ?, ?, ?, ?, NULL, NULL, ?)';
            $pdo->prepare($accSql)->execute([
                $nextAccNo,
                $account_type,
                $pending['Customer_SSN'],
                $fixedRate,
                $overdraft,
                $initial_deposit
            ]);

            // C. Log initial deposit in TRANSACTIONS if > $0
            if ($initial_deposit > 0) {
                $txCodeStmt = $pdo->query("SELECT Code FROM TRANSACTIONS WHERE Code LIKE 'TX%' ORDER BY CAST(SUBSTRING(Code, 3) AS UNSIGNED) DESC LIMIT 1 FOR UPDATE");
                $lastCode   = $txCodeStmt->fetchColumn();
                $nextTxCode = 'TX' . str_pad((string)($lastCode ? ((int)substr($lastCode, 2) + 1) : 1), 4, '0', STR_PAD_LEFT);

                $pdo->prepare('INSERT INTO TRANSACTIONS (Code, T_Name, Account_No, Trans_Date, Amount, T_Type) VALUES (?, ?, ?, ?, ?, ?)')
                    ->execute([$nextTxCode, 'Opening deposit', $nextAccNo, date('Y-m-d'), $initial_deposit, 'DEPOSIT']);
            }

            // D. Remove from pending_customers
            $pdo->prepare('DELETE FROM pending_customers WHERE Customer_SSN = ?')->execute([$customer_ssn]);

            $pdo->commit();
            $message = 'Registration completed for ' . htmlspecialchars($pending['First_Name'] . ' ' . $pending['L_Name']) . " (Account #$nextAccNo opened)!";
            $isSuccess = true;
        } else {
            $pdo->rollBack();
            $message = 'Please select a valid Branch, Banker, and Account Type.';
        }
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $message = 'Error completing registration: ' . htmlspecialchars($e->getMessage());
    }
}

// 2. Load pending customers, branches, and bankers
$pendingList = $pdo->query('SELECT * FROM pending_customers ORDER BY submitted_at ASC')->fetchAll();
$branches    = $pdo->query('SELECT Branch_ID FROM BRANCH ORDER BY Branch_ID ASC')->fetchAll();
$bankers     = $pdo->query('SELECT SSN, Branch_ID, email FROM Bank_Employee ORDER BY SSN ASC')->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pending Customer Registrations</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="card card-wide banker-theme" style="max-width: 1150px;">
        <div class="top-bar">
            <div>
                <h2>Pending Registrations</h2>
                <p class="subtitle" style="margin-bottom:0;">Assign a branch, banker, and initial account to activate customer profiles</p>
            </div>
            <div>
                <span class="badge">Banker SSN: <?= htmlspecialchars($_SESSION['banker_ssn']) ?></span>
                <a href="logout.php" class="btn btn-sm" style="margin-left: 8px; background:#64748b;">Logout</a>
            </div>
        </div>

        <?php if (!empty($message)): ?>
            <div class="alert <?= $isSuccess ? 'alert-success' : 'alert-error' ?>">
                <?= $message ?>
            </div>
        <?php endif; ?>

        <?php if (empty($pendingList)): ?>
            <p class="subtitle" style="text-align:center; padding: 30px 0;">No pending customer registrations right now.</p>
        <?php else: ?>
            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>SSN</th>
                            <th>Customer Name</th>
                            <th>Address</th>
                            <th>Email</th>
                            <th>Assign Branch, Banker &amp; Opening Account</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($pendingList as $cust): ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($cust['Customer_SSN']) ?></strong></td>
                                <td><?= htmlspecialchars($cust['First_Name'] . ' ' . ($cust['M_name'] ? $cust['M_name'] . ' ' : '') . $cust['L_Name']) ?></td>
                                <td><?= htmlspecialchars($cust['Home_no'] . ' ' . $cust['Street_name'] . ', ' . $cust['city'] . ', ' . $cust['C_state']) ?></td>
                                <td><?= htmlspecialchars($cust['EMAIL']) ?></td>
                                <td>
                                    <form method="POST" class="inline-form" style="flex-wrap: wrap;">
                                        <input type="hidden" name="customer_ssn" value="<?= htmlspecialchars($cust['Customer_SSN']) ?>">
                                        
                                        <select name="branch_id" required>
                                            <option value="">-- Branch --</option>
                                            <?php foreach ($branches as $branch): ?>
                                                <?php $bSelected = ($branch['Branch_ID'] == $_SESSION['banker_branch_id']) ? 'selected' : ''; ?>
                                                <option value="<?= htmlspecialchars($branch['Branch_ID']) ?>" <?= $bSelected ?>>
                                                    Branch <?= htmlspecialchars($branch['Branch_ID']) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>

                                        <select name="banker_ssn" required>
                                            <option value="">-- Banker --</option>
                                            <?php foreach ($bankers as $banker): ?>
                                                <?php $selected = ($banker['SSN'] == $_SESSION['banker_ssn']) ? 'selected' : ''; ?>
                                                <option value="<?= htmlspecialchars($banker['SSN']) ?>" <?= $selected ?>>
                                                    <?= htmlspecialchars($banker['SSN'] . ' (' . $banker['email'] . ')') ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>

                                        <select name="account_type" required>
                                            <option value="CHECKING">Checking ($500 Overdraft)</option>
                                            <option value="SAVINGS">Savings (3.25% Rate)</option>
                                            <option value="MONEY_MARKET">Money Market</option>
                                        </select>

                                        <input type="number" name="initial_deposit" step="0.01" min="0" value="0.00" placeholder="Deposit ($)" style="width: 110px;">

                                        <button type="submit" class="btn btn-banker btn-sm">Approve</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>