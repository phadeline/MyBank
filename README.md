# Phay's Piggy Bank

A small online banking web application written in plain PHP with a MySQL database, designed to run locally on XAMPP.

Customers can apply for an account, log in once a banker approves them, open new accounts, and move money. Bankers have their own portal where they review pending applications and see every account in the bank.

**Local URL:** http://localhost/bank/bank

---

## Features

### Customers
- **Register:** submit an application with SSN, name, address, email and password. The application goes into a pending queue; the customer cannot log in until a banker approves it.
- **Log in / log out:** by email and password.
- **Dashboard:**
  - View all of their accounts with balances and terms (interest rate, overdraft limit, or loan details).
  - Open a new Checking, Savings or Money Market account with an optional opening deposit.
  - Deposit, withdraw, or transfer money to any other account number (with an optional note).
  - View their 15 most recent transactions.

### Bankers
- **Banker login:** by employee email and password.
- **Pending registrations:** for each applicant, choose a branch, an assigned banker and an initial account type, enter an opening deposit, and approve. Approving moves the applicant into `Customers`, opens their first account, records the opening deposit, and removes them from the pending queue.
- **All accounts:** a table of every account in the bank with its owner, branch, assigned banker, balance and terms.

---

## Tech stack
- PHP 7
- MySQL / MariaDB (bundled with XAMPP)
- Plain HTML and CSS, plus a small amount of JavaScript

---

## Setup (XAMPP)

1. **Install XAMPP** and start **Apache** and **MySQL** from the XAMPP control panel.
2. **Put the project** in the XAMPP web root so that it sits at:
   ```
   /Applications/XAMPP/xamppfiles/htdocs/bank/bank      (macOS)
   C:\xampp\htdocs\bank\bank                          (Windows)
   ```
3. **Create the database:** open http://localhost/phpmyadmin, create a database named `BANK`, and create the tables described below.
4. **Check the connection settings** in [db.php](db.php):
   ```php
   $host = 'localhost';
   $db   = 'BANK';
   $user = 'root';
   $pass = '';
   ```
   These are the XAMPP defaults. Change them if your MySQL user or password is different.
5. **Open the app** at http://localhost/bank/bank.

---


## Usage walkthrough

1. Go to http://localhost/bank/bank and choose **Open a New Account (Register)**. Fill in the form and submit it.
2. Go back and choose **Banker Portal Login**. Sign in with a `Bank_Employee` email and password.
3. Find the applicant under **Pending Customer Registrations**, pick a branch, banker, account type and opening deposit, then click **Approve**.
4. Log out, choose **Customer Login**, and sign in with the customer's email and password.
5. On the dashboard, open more accounts, make deposits and withdrawals, or transfer money to another account number.

---

## License

Released under the MIT License. See [LICENSE](LICENSE).
