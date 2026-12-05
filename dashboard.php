<?php
ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
error_reporting(E_ALL);

session_start();
require 'db.php';

if (!isset($_SESSION['customer_ssn'])) {
    header('Location: index.php');
    exit;
}

$ssn = $_SESSION['customer_ssn'];
$txMessage = '';
$txSuccess = false;

function getNextTransactionCode(PDO $pdo): string {
    $stmt = $pdo->query("SELECT Code FROM TRANSACTIONS WHERE Code LIKE 'TX%' ORDER BY CAST(SUBSTRING(Code, 3) AS UNSIGNED) DESC LIMIT 1 FOR UPDATE");
    $lastCode = $stmt->fetchColumn();
    $nextNum = $lastCode ? ((int)substr($lastCode, 2) + 1) : 1;
    return 'TX' . str_pad((string)$nextNum, 4, '0', STR_PAD_LEFT);
}

// Handle Opening a New Account
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['open_account'])) {
    $newType       = strtoupper(trim($_POST['new_account_type'] ?? 'CHECKING'));
    $openingAmount = round((float)($_POST['opening_deposit'] ?? 0), 2);
    $allowedTypes  = ['CHECKING', 'SAVINGS', 'MONEY_MARKET'];

    if (!in_array($newType, $allowedTypes, true)) {
        $txMessage = 'Please select a valid account type.';
    } elseif ($openingAmount < 0) {
        $txMessage = 'Opening deposit cannot be negative.';
    } else {
        try {
            $pdo->beginTransaction();

            $maxAccStmt = $pdo->query('SELECT MAX(Account_No) FROM ACCOUNT FOR UPDATE');
            $nextAccNo  = ((int)$maxAccStmt->fetchColumn() ?: 1000) + 1;

            $fixedRate = ($newType === 'SAVINGS') ? 3.25 : (($newType === 'MONEY_MARKET') ? 4.10 : null);
            $overdraft = ($newType === 'CHECKING') ? 500.00 : null;

            $accStmt = $pdo->prepare('INSERT INTO ACCOUNT (Account_No, Account_Type, Account_SSN, Fixed_Rate, Overdraft, Loan_Amount, Loan_Repayment, Amount) VALUES (?, ?, ?, ?, ?, NULL, NULL, ?)');
            $accStmt->execute([$nextAccNo, $newType, $ssn, $fixedRate, $overdraft, $openingAmount]);

            if ($openingAmount > 0) {
                $code = getNextTransactionCode($pdo);
                $pdo->prepare('INSERT INTO TRANSACTIONS (Code, T_Name, Account_No, Trans_Date, Amount, T_Type) VALUES (?, ?, ?, ?, ?, ?)')
                    ->execute([$code, 'Initial account deposit', $nextAccNo, date('Y-m-d'), $openingAmount, 'DEPOSIT']);
            }

            $pdo->commit();
            $txMessage = "Opened new $newType account (#$nextAccNo) with $" . number_format($openingAmount, 2) . "!";
            $txSuccess = true;
        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $txMessage = 'Could not open account: ' . htmlspecialchars($e->getMessage());
            $txSuccess = false;
        }
    }
}

// Handle Deposit, Withdrawal, or Transfer
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action_type'])) {
    $actionType  = $_POST['action_type'];
    $fromAccount = trim($_POST['from_account'] ?? '');
    $toAccount   = trim($_POST['to_account'] ?? '');
    $amount      = round((float)($_POST['amount'] ?? 0), 2);
    $description = trim($_POST['description'] ?? '');
    $today       = date('Y-m-d');

    if ($amount <= 0) {
        $txMessage = 'Please enter an amount greater than $0.00.';
    } else {
        try {
            $pdo->beginTransaction();

            $srcStmt = $pdo->prepare('SELECT * FROM ACCOUNT WHERE Account_No = ? AND Account_SSN = ? FOR UPDATE');
            $srcStmt->execute([$fromAccount, $ssn]);
            $srcAcc = $srcStmt->fetch(PDO::FETCH_ASSOC);

            if (!$srcAcc) {
                throw new Exception('Invalid account selected.');
            }
            if (strtoupper($srcAcc['Account_Type']) === 'LOAN') {
                throw new Exception('Transactions cannot be initiated directly on a LOAN account.');
            }

            $currentBal = (float)($srcAcc['Amount'] ?? 0);
            $overdraft  = (float)($srcAcc['Overdraft'] ?? 0);

            if ($actionType === 'DEPOSIT') {
                $newBal = $currentBal + $amount;
                $tName  = $description !== '' ? $description : 'Online deposit';
                $code   = getNextTransactionCode($pdo);

                $pdo->prepare('UPDATE ACCOUNT SET Amount = ? WHERE Account_No = ?')->execute([$newBal, $fromAccount]);
                $pdo->prepare('INSERT INTO TRANSACTIONS (Code, T_Name, Account_No, Trans_Date, Amount, T_Type) VALUES (?, ?, ?, ?, ?, ?)')
                    ->execute([$code, $tName, $fromAccount, $today, $amount, 'DEPOSIT']);

                $txMessage = "Added $" . number_format($amount, 2) . " to Account #$fromAccount ($code).";
                $txSuccess = true;

            } elseif ($actionType === 'WITHDRAWAL') {
                if ($amount > ($currentBal + $overdraft)) {
                    throw new Exception('Insufficient funds (including overdraft limit) for this withdrawal.');
                }

                $newBal = $currentBal - $amount;
                $tName  = $description !== '' ? $description : 'Online withdrawal';
                $code   = getNextTransactionCode($pdo);

                $pdo->prepare('UPDATE ACCOUNT SET Amount = ? WHERE Account_No = ?')->execute([$newBal, $fromAccount]);
                $pdo->prepare('INSERT INTO TRANSACTIONS (Code, T_Name, Account_No, Trans_Date, Amount, T_Type) VALUES (?, ?, ?, ?, ?, ?)')
                    ->execute([$code, $tName, $fromAccount, $today, $amount, 'WITHDRAWAL']);

                $txMessage = "Withdrew $" . number_format($amount, 2) . " from Account #$fromAccount ($code).";
                $txSuccess = true;

            } elseif ($actionType === 'TRANSFER') {
                if ($toAccount === '' || $toAccount === $fromAccount) {
                    throw new Exception('Please enter a valid destination account number different from your source account.');
                }
                if ($amount > ($currentBal + $overdraft)) {
                    throw new Exception('Insufficient funds (including overdraft limit) for this transfer.');
                }

                $dstStmt = $pdo->prepare('SELECT * FROM ACCOUNT WHERE Account_No = ? FOR UPDATE');
                $dstStmt->execute([$toAccount]);
                $dstAcc = $dstStmt->fetch(PDO::FETCH_ASSOC);

                if (!$dstAcc) {
                    throw new Exception("Destination Account #$toAccount was not found.");
                }
                if (strtoupper($dstAcc['Account_Type']) === 'LOAN') {
                    throw new Exception('Cannot transfer directly into a LOAN account.');
                }

                $newSrcBal = $currentBal - $amount;
                $codeOut   = getNextTransactionCode($pdo);
                $tNameOut  = $description !== '' ? $description : "Transfer to Account #$toAccount";

                $pdo->prepare('UPDATE ACCOUNT SET Amount = ? WHERE Account_No = ?')->execute([$newSrcBal, $fromAccount]);
                $pdo->prepare('INSERT INTO TRANSACTIONS (Code, T_Name, Account_No, Trans_Date, Amount, T_Type) VALUES (?, ?, ?, ?, ?, ?)')
                    ->execute([$codeOut, $tNameOut, $fromAccount, $today, $amount, 'WITHDRAWAL']);

                $newDstBal = (float)($dstAcc['Amount'] ?? 0) + $amount;
                $codeIn    = getNextTransactionCode($pdo);
                $tNameIn   = $description !== '' ? $description : "Transfer from Account #$fromAccount";

                $pdo->prepare('UPDATE ACCOUNT SET Amount = ? WHERE Account_No = ?')->execute([$newDstBal, $toAccount]);
                $pdo->prepare('INSERT INTO TRANSACTIONS (Code, T_Name, Account_No, Trans_Date, Amount, T_Type) VALUES (?, ?, ?, ?, ?, ?)')
                    ->execute([$codeIn, $tNameIn, $toAccount, $today, $amount, 'DEPOSIT']);

                $txMessage = "Transferred $" . number_format($amount, 2) . " from Account #$fromAccount to Account #$toAccount.";
                $txSuccess = true;
            } else {
                throw new Exception('Invalid action selected.');
            }

            $pdo->commit();
        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $txMessage = 'Error: ' . htmlspecialchars($e->getMessage());
            $txSuccess = false;
        }
    }
}

// Fetch Customer Profile
$custStmt = $pdo->prepare('SELECT First_Name, L_Name, EMAIL FROM Customers WHERE Customer_SSN = ?');
$custStmt->execute([$ssn]);
$customer = $custStmt->fetch(PDO::FETCH_ASSOC);

// Fetch Customer Accounts
$accStmt = $pdo->prepare('SELECT * FROM ACCOUNT WHERE Account_SSN = ? ORDER BY Account_No ASC');
$accStmt->execute([$ssn]);
$accounts = $accStmt->fetchAll(PDO::FETCH_ASSOC);

$depositAccounts = array_filter($accounts, function ($a) {
    return strtoupper($a['Account_Type']) !== 'LOAN';
});

// Fetch Recent Transactions
$transactions = [];
if (!empty($accounts)) {
    $accNumbers = array_column($accounts, 'Account_No');
    $placeholders = implode(',', array_fill(0, count($accNumbers), '?'));
    $txStmt = $pdo->prepare("SELECT * FROM TRANSACTIONS WHERE Account_No IN ($placeholders) ORDER BY Trans_Date DESC, Code DESC LIMIT 15");
    $txStmt->execute($accNumbers);
    $transactions = $txStmt->fetchAll(PDO::FETCH_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <link rel="icon" type="image/png" href="piggy.png">

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Dashboard</title>
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; background: #f1f5f9; color: #0f172a; margin: 0; padding: 24px; }
        .container { max-width: 980px; margin: 0 auto; }
        .topbar { display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px; }
        .logout-btn { background: #dc2626; color: #fff; text-decoration: none; padding: 8px 14px; border-radius: 6px; font-size: 0.9rem; font-weight: 600; }
Use code with caution.
.alert { padding: 12px 16px; border-radius: 8px; margin-bottom: 20px; font-weight: 600; }
.alert-success { background: #dcfce7; color: #166534; border: 1px solid #86efac; }
.alert-error { background: #fee2e2; color: #991b1b; border: 1px solid #fca5a5; }
.empty-banner { background: #eff6ff; border: 1px solid #bfdbfe; color: #1e3a8a; padding: 16px 20px; border-radius: 10px; margin-bottom: 24px; }
.accounts-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 16px; margin-bottom: 28px; }
.account-box { background: linear-gradient(135deg, #0f4c81 0%, #1e6091 100%); color: #fff; padding: 20px; border-radius: 10px; }
.account-box.loan-box { background: linear-gradient(135deg, #334155 0%, #475569 100%); }
.account-type { font-size: 0.8rem; text-transform: uppercase; letter-spacing: 0.05em; opacity: 0.85; font-weight: 600; }
.account-balance { font-size: 1.85rem; font-weight: 700; margin: 6px 0; }
.account-meta { font-size: 0.82rem; opacity: 0.9; margin-top: 8px; padding-top: 8px; border-top: 1px solid rgba(255,255,255,0.2); }
.section-title { font-size: 1.1rem; font-weight: 700; margin-bottom: 12px; }
.tx-panel { background: #fff; border: 1px solid #e2e8f0; border-radius: 10px; padding: 20px; margin-bottom: 28px; }
.tx-form-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap: 12px; align-items: end; }
label { display: block; font-size: 0.85rem; font-weight: 600; margin-bottom: 4px; color: #334155; }
input, select, button { width: 100%; padding: 9px 10px; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 0.95rem; box-sizing: border-box; }
button { background: #0f4c81; color: #fff; font-weight: 600; border: none; cursor: pointer; }
button:hover { background: #1e6091; }
.btn-green { background: #047857; }
.btn-green:hover { background: #065f46; }
table { width: 100%; border-collapse: collapse; background: #fff; border-radius: 10px; overflow: hidden; border: 1px solid #e2e8f0; }
th, td { text-align: left; padding: 12px 14px; border-bottom: 1px solid #e2e8f0; font-size: 0.92rem; }
th { background: #f8fafc; font-weight: 700; }
.tx-deposit { color: #047857; font-weight: 700; }
.tx-withdrawal { color: #b91c1c; font-weight: 700; }
  </style>
    <div class="topbar">
        <div>
            <h1 style="margin:0;">Welcome, <?= htmlspecialchars(($customer['First_Name'] ?? 'Customer') . ' ' . ($customer['L_Name'] ?? '')) ?></h1>
            <small style="color:#64748b;">SSN: <?= htmlspecialchars($ssn) ?> | <?= htmlspecialchars($customer['EMAIL'] ?? '') ?></small>
        </div>
        <a href="logout.php" class="logout-btn">Log Out</a>
    </div>

    <?php if ($txMessage): ?>
        <div class="alert <?= $txSuccess ? 'alert-success' : 'alert-error' ?>"><?= $txMessage ?></div>
    <?php endif; ?>

    <div class="section-title">Your Accounts</div>
    <?php if (empty($accounts)): ?>
        <div class="empty-banner">
            <strong>You don't have any bank accounts yet.</strong> Use the form below to open your first Checking, Savings, or Money Market account!
        </div>
    <?php else: ?>
        <div class="accounts-grid">
            <?php foreach ($accounts as $acc): ?>
                <?php $isLoan = strtoupper($acc['Account_Type']) === 'LOAN'; ?>
                <div class="account-box <?= $isLoan ? 'loan-box' : '' ?>">
                    <div class="account-type"><?= htmlspecialchars($acc['Account_Type']) ?> &bull; #<?= htmlspecialchars($acc['Account_No']) ?></div>
                    <div class="account-balance">
                        <?= $isLoan ? '$' . number_format((float)$acc['Loan_Amount'], 2) : '$' . number_format((float)$acc['Amount'], 2) ?>
                    </div>
                    <div class="account-meta">
                        <?php if ($isLoan): ?>
                            Rate: <?= htmlspecialchars($acc['Fixed_Rate'] ?? '0') ?>% &bull; Payment: $<?= number_format((float)($acc['Loan_Repayment'] ?? 0), 2) ?>
                        <?php elseif ($acc['Fixed_Rate'] !== null): ?>
                            Interest Rate: <?= htmlspecialchars($acc['Fixed_Rate']) ?>% APY
                        <?php elseif ($acc['Overdraft'] !== null): ?>
                            Overdraft Limit: $<?= number_format((float)$acc['Overdraft'], 2) ?>
                        <?php else: ?>
                            Standard Deposit Account
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <div class="section-title">Open a New Account</div>
    <div class="tx-panel">
        <form method="POST" action="">
            <input type="hidden" name="open_account" value="1">
            <div class="tx-form-grid">
                <div>
                    <label for="new_account_type">Account Type</label>
                    <select name="new_account_type" id="new_account_type" required>
                        <option value="CHECKING">Checking ($500 Overdraft Limit)</option>
                        <option value="SAVINGS">Savings (3.25% APY)</option>
                        <option value="MONEY_MARKET">Money Market (4.10% APY)</option>
                    </select>
                </div>
                <div>
                    <label for="opening_deposit">Opening Deposit ($)</label>
                    <input type="number" name="opening_deposit" id="opening_deposit" step="0.01" min="0" value="0.00" required>
                </div>
                <div>
                    <button type="submit" class="btn-green">Open Account</button>
                </div>
            </div>
        </form>
    </div>

    <?php if (!empty($depositAccounts)): ?>
        <div class="section-title">Add Money, Withdraw, or Transfer Funds</div>
        <div class="tx-panel">
            <form method="POST" action="">
                <div class="tx-form-grid">
                    <div>
                        <label for="action_type">Transaction Type</label>
                        <select name="action_type" id="action_type" onchange="toggleDestination()">
                            <option value="DEPOSIT">Add Money (Deposit)</option>
                            <option value="WITHDRAWAL">Withdraw Money</option>
                            <option value="TRANSFER">Transfer to Another Account</option>
                        </select>
                    </div>
                    <div>
                        <label for="from_account">Your Account</label>
                        <select name="from_account" id="from_account" required>
                            <?php foreach ($depositAccounts as $acc): ?>
                                <option value="<?= htmlspecialchars($acc['Account_No']) ?>">
                                    #<?= htmlspecialchars($acc['Account_No']) ?> (<?= htmlspecialchars($acc['Account_Type']) ?> - $<?= number_format((float)$acc['Amount'], 2) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div id="to_account_group" style="display:none;">
                        <label for="to_account">Destination Account #</label>
                        <input type="number" name="to_account" id="to_account" placeholder="e.g. 1002">
                    </div>
                    <div>
                        <label for="amount">Amount ($)</label>
                        <input type="number" name="amount" id="amount" step="0.01" min="0.01" placeholder="100.00" required>
                    </div>
                    <div>
                        <label for="description">Note (Optional)</label>
                        <input type="text" name="description" id="description" maxlength="50" placeholder="e.g. Paycheck">
                    </div>
                    <div>
                        <button type="submit">Submit</button>
                    </div>
                </div>
            </form>
        </div>
    <?php endif; ?>

    <div class="section-title">Recent Transactions</div>
    <?php if (empty($transactions)): ?>
        <p>No transactions recorded yet.</p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>Code</th>
                    <th>Date</th>
                    <th>Account #</th>
                    <th>Description</th>
                    <th>Type</th>
                    <th>Amount</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($transactions as $tx): ?>
                    <?php $isDeposit = strtoupper($tx['T_Type']) === 'DEPOSIT'; ?>
                    <tr>
                        <td><?= htmlspecialchars($tx['Code']) ?></td>
                        <td><?= htmlspecialchars($tx['Trans_Date']) ?></td>
                        <td>#<?= htmlspecialchars($tx['Account_No']) ?></td>
                        <td><?= htmlspecialchars($tx['T_Name']) ?></td>
                        <td class="<?= $isDeposit ? 'tx-deposit' : 'tx-withdrawal' ?>"><?= htmlspecialchars($tx['T_Type']) ?></td>
                        <td class="<?= $isDeposit ? 'tx-deposit' : 'tx-withdrawal' ?>"><?= $isDeposit ? '+' : '-' ?>$<?= number_format((float)$tx['Amount'], 2) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<script>
function toggleDestination() {
    var action = document.getElementById('action_type').value;
    var toGroup = document.getElementById('to_account_group');
    var toInput = document.getElementById('to_account');
    if (action === 'TRANSFER') {
        toGroup.style.display = 'block';
        toInput.required = true;
    } else {
        toGroup.style.display = 'none';
        toInput.required = false;
        toInput.value = '';
    }
}
</script>
</body>
</html>
