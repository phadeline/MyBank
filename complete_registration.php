<?php
ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
error_reporting(E_ALL);

session_start();

if (isset($_GET['logout'])) {
    $_SESSION = [];
    session_destroy();
    header('Location: index.php');
    exit;
}

require 'db.php';

if (!isset($_SESSION['banker_ssn'])) {
    header('Location: banker_login.php');
    exit;
}

$message = '';
$isSuccess = false;

// 1. Handle Approving a Pending Customer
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
        $pending = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($pending && !empty($branch_id) && !empty($banker_ssn) && in_array($account_type, $allowedTypes, true)) {
            // Insert into Customers
            $insertSql = 'INSERT INTO Customers 
                (Customer_SSN, First_Name, M_name, L_Name, Home_no, Street_name, city, C_state, Branch_ID, Banker_SSN, EMAIL, PASS_WORD) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)';
            $pdo->prepare($insertSql)->execute([
                $pending['Customer_SSN'],
                $pending['First_Name'],
                $pending['M_name'] ?? null,
                $pending['L_Name'],
                $pending['Home_no'] ?? null,
                $pending['Street_name'] ?? null,
                $pending['city'] ?? null,
                $pending['C_state'] ?? null,
                $branch_id,
                $banker_ssn,
                $pending['EMAIL'],
                $pending['PASS_WORD']
            ]);

            // Create initial account
            $maxAccStmt = $pdo->query('SELECT MAX(Account_No) FROM ACCOUNT FOR UPDATE');
            $nextAccNo  = ((int)$maxAccStmt->fetchColumn() ?: 1000) + 1;

            $fixedRate = ($account_type === 'SAVINGS') ? 3.25 : (($account_type === 'MONEY_MARKET') ? 4.10 : null);
            $overdraft = ($account_type === 'CHECKING') ? 500.00 : null;

            $pdo->prepare('INSERT INTO ACCOUNT (Account_No, Account_Type, Account_SSN, Fixed_Rate, Overdraft, Loan_Amount, Loan_Repayment, Amount) VALUES (?, ?, ?, ?, ?, NULL, NULL, ?)')
                ->execute([$nextAccNo, $account_type, $pending['Customer_SSN'], $fixedRate, $overdraft, $initial_deposit]);

            // Log initial deposit if > 0
            if ($initial_deposit > 0) {
                $txCodeStmt = $pdo->query("SELECT Code FROM TRANSACTIONS WHERE Code LIKE 'TX%' ORDER BY CAST(SUBSTRING(Code, 3) AS UNSIGNED) DESC LIMIT 1 FOR UPDATE");
                $lastCode   = $txCodeStmt->fetchColumn();
                $nextTxCode = 'TX' . str_pad((string)($lastCode ? ((int)substr($lastCode, 2) + 1) : 1), 4, '0', STR_PAD_LEFT);

                $pdo->prepare('INSERT INTO TRANSACTIONS (Code, T_Name, Account_No, Trans_Date, Amount, T_Type) VALUES (?, ?, ?, ?, ?, ?)')
                    ->execute([$nextTxCode, 'Opening deposit', $nextAccNo, date('Y-m-d'), $initial_deposit, 'DEPOSIT']);
            }

            // Remove from pending_customers
            $pdo->prepare('DELETE FROM pending_customers WHERE Customer_SSN = ?')->execute([$customer_ssn]);

            $pdo->commit();
            $message = 'Registration completed for ' . htmlspecialchars($pending['First_Name'] . ' ' . $pending['L_Name']) . " (Account #$nextAccNo opened)!";
            $isSuccess = true;
        } else {
            $pdo->rollBack();
            $message = 'Please select a valid Branch, Banker, and Account Type.';
        }
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $message = 'Error completing registration: ' . htmlspecialchars($e->getMessage());
    }
}

// 2. Safely load pending customers, branches, bankers, and active accounts
$pendingList = [];
$branches    = [];
$bankers     = [];
$allAccounts = [];

try {
    $pendingList = $pdo->query('SELECT * FROM pending_customers')->fetchAll(PDO::FETCH_ASSOC);
    $branches    = $pdo->query('SELECT Branch_ID FROM BRANCH ORDER BY Branch_ID ASC')->fetchAll(PDO::FETCH_ASSOC);
    $bankers     = $pdo->query('SELECT SSN, Branch_ID, email FROM Bank_Employee ORDER BY SSN ASC')->fetchAll(PDO::FETCH_ASSOC);

    $allAccountsSql = '
        SELECT a.Account_No, a.Account_Type, a.Amount, a.Fixed_Rate, a.Overdraft, a.Loan_Amount, a.Loan_Repayment,
               c.Customer_SSN, c.First_Name, c.L_Name, c.EMAIL AS Customer_Email, c.Branch_ID, c.Banker_SSN
        FROM ACCOUNT a
        JOIN Customers c ON a.Account_SSN = c.Customer_SSN
        ORDER BY a.Account_No ASC
    ';
    $allAccounts = $pdo->query($allAccountsSql)->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $message = 'Database query error: ' . htmlspecialchars($e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pending Customer Registrations</title>
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; background: #f1f5f9; color: #0f172a; margin: 0; padding: 24px; }
        .card { max-width: 1150px; margin: 0 auto; background: #fff; padding: 24px; border-radius: 12px; box-shadow: 0 4px 12px rgba(0,0,0,0.06); }
        .top-bar { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
        .subtitle { color: #64748b; margin-top: 4px; }
        .btn-logout { background: #dc2626; color: #fff; padding: 8px 14px; border-radius: 6px; text-decoration: none; font-weight: 600; font-size: 0.9rem; }
        .alert { padding: 12px 16px; border-radius: 8px; margin-bottom: 20px; font-weight: 600; }
        .alert-success { background: #dcfce7; color: #166534; border: 1px solid #86efac; }
        .alert-error { background: #fee2e2; color: #991b1b; border: 1px solid #fca5a5; }
        .table-wrapper { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        th, td { text-align: left; padding: 10px 12px; border-bottom: 1px solid #e2e8f0; font-size: 0.9rem; }
        th { background: #f8fafc; font-weight: 700; }
        select, input { padding: 6px 8px; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 0.88rem; }
        .btn-approve { background: #047857; color: #fff; border: none; padding: 8px 12px; border-radius: 6px; font-weight: 600; cursor: pointer; }
        .btn-approve:hover { background: #065f46; }
    </style>
</head>
<body>
    <div class="card">
        <div class="top-bar">
            <div>
                <h2 style="margin:0;">Pending Customer Registrations (<?= count($pendingList) ?>)</h2>
                <p class="subtitle">Review applications, assign a branch and banker, and open their initial account</p>
            </div>
            <a href="?logout=1" class="btn-logout">Log Out</a>
        </div>

        <?php if ($message): ?>
            <div class="alert <?= $isSuccess ? 'alert-success' : 'alert-error' ?>"><?= $message ?></div>
        <?php endif; ?>

        <?php if (empty($pendingList)): ?>
            <p class="subtitle" style="text-align:center; padding: 24px 0;">No pending customer registrations at this time.</p>
        <?php else: ?>
            <div class="table-wrapper">
                <table>
                                           </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($pendingList as $p): ?>
                            <tr>
                                <form method="POST" action="">
                                    <input type="hidden" name="customer_ssn" value="<?= htmlspecialchars($p['Customer_SSN']) ?>">
                                    <td>
                                        <strong><?= htmlspecialchars($p['First_Name'] . ' ' . (!empty($p['M_name']) ? $p['M_name'] . ' ' : '') . $p['L_Name']) ?></strong><br>
                                        <small style="color:#64748b;"><?= htmlspecialchars($p['EMAIL']) ?></small>
                                    </td>
                                    <td>
                                        <strong><?= htmlspecialchars($p['Customer_SSN']) ?></strong><br>
                                        <small style="color:#64748b;">
                                            <?= htmlspecialchars(trim(($p['Home_no'] ?? '') . ' ' . ($p['Street_name'] ?? '') . ', ' . ($p['city'] ?? '') . ' ' . ($p['C_state'] ?? ''))) ?>
                                        </small>
                                    </td>
                                    <td>
                                        <select name="branch_id" required>
                                            <option value="">Select Branch</option>
                                            <?php foreach ($branches as $b): ?>
                                                <option value="<?= htmlspecialchars($b['Branch_ID']) ?>">Branch #<?= htmlspecialchars($b['Branch_ID']) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </td>
                                    <td>
                                        <select name="banker_ssn" required>
                                            <?php foreach ($bankers as $bk): ?>
                                                <option value="<?= htmlspecialchars($bk['SSN']) ?>" <?= ($bk['SSN'] == $_SESSION['banker_ssn']) ? 'selected' : '' ?>>
                                                    <?= htmlspecialchars($bk['SSN']) ?> (Branch <?= htmlspecialchars($bk['Branch_ID']) ?>)
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </td>
                                    <td>
                                        <select name="account_type" required>
                                            <option value="CHECKING">CHECKING</option>
                                            <option value="SAVINGS">SAVINGS</option>
                                            <option value="MONEY_MARKET">MONEY_MARKET</option>
                                        </select>
                                    </td>
                                    <td>
                                        <input type="number" name="initial_deposit" step="0.01" min="0" value="0.00" style="width:105px;" required>
                                    </td>
                                    <td>
                                        <button type="submit" class="btn-approve">Approve</button>
                                    </td>
                                </form>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

        <hr style="margin: 32px 0; border: 0; border-top: 1px solid #e2e8f0;">

        <div class="top-bar">
            <div>
                <h2 style="margin:0;">All Customer Accounts (<?= count($allAccounts) ?>)</h2>
                <p class="subtitle">Overview of all active deposit and loan accounts across the bank</p>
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
                                <td><?= $isLoan ? '$' . number_format((float)$acc['Loan_Amount'], 2) : '$' . number_format((float)$acc['Amount'], 2) ?></td>
                                <td>
                                    <?php if ($isLoan): ?>
                                        <?= htmlspecialchars($acc['Fixed_Rate'] ?? '0') ?>% &bull; $<?= number_format((float)($acc['Loan_Repayment'] ?? 0), 2) ?>/mo
                                    <?php elseif ($acc['Fixed_Rate'] !== null): ?>
                                        <?= htmlspecialchars($acc['Fixed_Rate']) ?>% APY
                                    <?php elseif ($acc['Overdraft'] !== null): ?>
                                        $<?= number_format((float)$acc['Overdraft'], 2) ?> Overdraft
                                    <?php else: ?>
                                        Standard
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
