<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();

if (isset($_GET['logout'])) {
    $_SESSION = [];
    session_destroy();
    header('Location: index.php');
    exit;
}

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

// 2. Load pending customers, branches, and bankers
$pendingList = $pdo->query('SELECT * FROM pending_customers ORDER BY submitted_at ASC')->fetchAll();
$branches    = $pdo->query('SELECT Branch_ID FROM BRANCH ORDER BY Branch_ID ASC')->fetchAll();
$bankers     = $pdo->query('SELECT SSN, Branch_ID, email FROM Bank_Employee ORDER BY SSN ASC')->fetchAll();

// 3. Load all active customer accounts
$allAccountsSql = '
    SELECT 
        a.Account_No,
        a.Account_Type,
        a.Amount,
        a.Fixed_Rate,
        a.Overdraft,
        a.Loan_Amount,
        a.Loan_Repayment,
        c.Customer_SSN,
        c.First_Name,
        c.L_Name,
        c.EMAIL AS Customer_Email,
        c.Branch_ID,
        c.Banker_SSN
    FROM ACCOUNT a
    JOIN Customers c ON a.Account_SSN = c.Customer_SSN
    ORDER BY a.Account_No ASC
';
$allAccounts = $pdo->query($allAccountsSql)->fetchAll();

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pending Customer Registrations</title>
    <link rel="stylesheet" href="style.css">
    <link rel="icon" type="image/png" href="piggy.png">

</head>
<body>
    <div class="card card-wide banker-theme" style="max-width: 1150px;">
                <hr style="margin: 32px 0; border: 0; border-top: 1px solid #e2e8f0;">

        <div class="top-bar">
            <div>
                <h2>All Customer Accounts (<?= count($allAccounts) ?>)</h2>
                <p class="subtitle" style="margin-bottom:0;">Overview of all active deposit and loan accounts across the bank</p>
            </div>
        </div>

        <?php if (empty($allAccounts)): ?>
            <p class="subtitle" style="text-align:center; padding: 30px 0;">No active accounts found.</p>
        <?php else: ?>
            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>Account #</th>
                            <th>Type</th>
                            <th>Customer</th>
                            <th>Customer SSN</th>
                            <th>Branch</th>
                            <th>Assigned Banker</th>
                            <th>Balance / Loan</th>
                            <th>Terms</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($allAccounts as $acc): ?>
                            <?php $isLoan = strtoupper($acc['Account_Type']) === 'LOAN'; ?>
                            <tr>
                                <td><strong>#<?= htmlspecialchars($acc['Account_No']) ?></strong></td>
                                <td><?= htmlspecialchars($acc['Account_Type']) ?></td>
                                <td>
                                    <?= htmlspecialchars($acc['First_Name'] . ' ' . $acc['L_Name']) ?><br>
                                    <small style="color:#64748b;"><?= htmlspecialchars($acc['Customer_Email']) ?></small>
                                </td>
                                <td><?= htmlspecialchars($acc['Customer_SSN']) ?></td>
                                <td>Branch <?= htmlspecialchars($acc['Branch_ID']) ?></td>
                                <td><?= htmlspecialchars($acc['Banker_SSN']) ?></td>
                                <td>
                                    <strong>
                                        $<?= number_format((float)($isLoan ? $acc['Loan_Amount'] : $acc['Amount']), 2) ?>
                                    </strong>
                                </td>
                                <td>
                                    <?php if ($isLoan): ?>
                                        Rate: <?= htmlspecialchars($acc['Fixed_Rate'] ?? '0') ?>% | Payment: $<?= number_format((float)($acc['Loan_Repayment'] ?? 0), 2) ?>
                                    <?php elseif ($acc['Fixed_Rate'] !== null): ?>
                                        <?= htmlspecialchars($acc['Fixed_Rate']) ?>% APY
                                    <?php elseif ($acc['Overdraft'] !== null): ?>
                                        Overdraft: $<?= number_format((float)$acc['Overdraft'], 2) ?>
                                    <?php else: ?>
                                        —
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
    <a href="complete_registration.php?logout=1" class="btn btn-sm" style="background: #dc2626; color: #fff; text-decoration: none; padding: 8px 14px; border-radius: 6px; font-weight: 600;">Log Out</a>

</body>
</html>



