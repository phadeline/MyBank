-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: localhost
-- Generation Time: Dec 10, 2026 at 06:10 PM
-- Server version: 10.11.19-MariaDB
-- PHP Version: 8.5.13

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `BANK`
--

-- --------------------------------------------------------

--
-- Table structure for table `ACCOUNT`
--

CREATE TABLE `ACCOUNT` (
  `Account_No` int(11) NOT NULL,
  `Account_Type` varchar(12) NOT NULL CHECK (`Account_Type` in ('SAVINGS','CHECKING','MONEY_MARKET','LOAN')),
  `Account_SSN` char(9) NOT NULL,
  `Fixed_Rate` decimal(5,2) DEFAULT NULL,
  `Overdraft` decimal(15,2) DEFAULT NULL,
  `Loan_Amount` decimal(15,2) DEFAULT NULL,
  `Loan_Repayment` decimal(15,2) DEFAULT NULL,
  `Amount` int(11) DEFAULT NULL
) ;

--
-- Dumping data for table `ACCOUNT`
--

INSERT INTO `ACCOUNT` (`Account_No`, `Account_Type`, `Account_SSN`, `Fixed_Rate`, `Overdraft`, `Loan_Amount`, `Loan_Repayment`, `Amount`) VALUES
(1001, 'SAVINGS', '600000001', 3.25, NULL, NULL, NULL, 5100),
(1002, 'SAVINGS', '600000004', 3.50, NULL, NULL, NULL, 5000),
(1003, 'CHECKING', '600000001', NULL, 500.00, NULL, NULL, 5000),
(1004, 'CHECKING', '500000007', NULL, 1000.00, NULL, NULL, 5000),
(1005, 'MONEY_MARKET', '600000003', NULL, NULL, NULL, NULL, 10000),
(1006, 'LOAN', '500000009', 6.75, NULL, 25000.00, 489.50, NULL),
(1007, 'LOAN', '600000004', 5.90, NULL, 180000.00, 1067.25, NULL),
(1008, 'CHECKING', '500000006', NULL, 500.00, NULL, NULL, 1000),
(1009, 'MONEY_MARKET', '222222222', 4.10, NULL, NULL, NULL, 2000),
(1010, 'SAVINGS', '333333333', 3.25, NULL, NULL, NULL, 5000),
(1011, 'CHECKING', '242424244', NULL, 500.00, NULL, NULL, 0),
(1012, 'SAVINGS', '600000002', 3.25, NULL, NULL, NULL, 600);

-- --------------------------------------------------------

--
-- Table structure for table `Bank_Employee`
--

CREATE TABLE `Bank_Employee` (
  `SSN` char(9) NOT NULL,
  `Supervisor_SSN` char(9) DEFAULT NULL,
  `Is_A_Manager` tinyint(1) NOT NULL DEFAULT 0 CHECK (`Is_A_Manager` in (0,1)),
  `Is_Asst_Manager` tinyint(1) NOT NULL DEFAULT 0 CHECK (`Is_Asst_Manager` in (0,1)),
  `Branch_ID` int(11) DEFAULT NULL,
  `email` varchar(30) DEFAULT NULL,
  `PASS_WORD` varchar(30) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `Bank_Employee`
--

INSERT INTO `Bank_Employee` (`SSN`, `Supervisor_SSN`, `Is_A_Manager`, `Is_Asst_Manager`, `Branch_ID`, `email`, `PASS_WORD`) VALUES
('100000001', NULL, 1, 0, 1, 'inter@ymail.com', 'inter'),
('100000002', '100000001', 0, 1, 1, 'internet@ymail.com', 'internet'),
('100000003', '100000001', 0, 0, 1, 'incred@ymai.com', 'incred'),
('100000004', '100000001', 0, 0, 1, 'sacred@ymail.com', 'sacred'),
('200000001', NULL, 1, 0, 2, 'sacrifice1@ymail.com', 'sacrifice1'),
('200000002', '200000001', 0, 1, 2, 'licely@ymail.com', 'licely'),
('200000003', '200000001', 0, 0, 2, 'abcdefg@ymail.com', 'abcdefg'),
('200000004', '200000001', 0, 0, 2, 'friendly@ymail.com', 'friendly'),
('300000001', NULL, 1, 0, 3, 'goahead@ymail.com', 'goahead'),
('300000002', '300000001', 0, 1, 3, 'lives@ymail.com', 'lives'),
('300000003', '300000001', 0, 0, 3, 'multiply@ymail.com', 'multiply'),
('300000004', '300000001', 0, 0, 3, 'endear@ymail.com', 'endear123'),
('400000001', NULL, 1, 0, 4, 'golfball@ymail.com', 'golfball'),
('500000001', NULL, 1, 0, 5, 'soccerball@ymail.com', 'soccerball');

-- --------------------------------------------------------

--
-- Table structure for table `BRANCH`
--

CREATE TABLE `BRANCH` (
  `Branch_ID` int(11) NOT NULL,
  `Name` varchar(50) NOT NULL,
  `City` varchar(50) NOT NULL,
  `Address` varchar(100) NOT NULL,
  `Assets` decimal(15,2) NOT NULL,
  `Manager_SSN` char(9) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `BRANCH`
--

INSERT INTO `BRANCH` (`Branch_ID`, `Name`, `City`, `Address`, `Assets`, `Manager_SSN`) VALUES
(1, 'Downtown Branch', 'Boston', '100 Main St', 25000000.00, '100000001'),
(2, 'Northside Branch', 'Cambridge', '45 Elm Ave', 18500000.50, '200000001'),
(3, 'Harbor Branch', 'Providence', '9 Wharf Rd', 12750000.75, '300000001'),
(4, 'Eastside Branch', 'Trenton', '44 Court Street', 100000.00, '400000001'),
(5, 'Westside Branch', 'Hollywood', '59 Martin Luther Blvrd', 300000.00, '500000001');

-- --------------------------------------------------------

--
-- Table structure for table `Customers`
--

CREATE TABLE `Customers` (
  `Customer_SSN` char(9) NOT NULL,
  `First_Name` varchar(20) NOT NULL,
  `M_name` varchar(20) DEFAULT NULL,
  `L_Name` varchar(20) NOT NULL,
  `Home_no` int(11) NOT NULL,
  `Street_name` varchar(50) NOT NULL,
  `city` varchar(20) NOT NULL,
  `C_state` varchar(20) NOT NULL,
  `Branch_ID` int(11) DEFAULT NULL,
  `Banker_SSN` char(9) DEFAULT NULL,
  `EMAIL` varchar(30) DEFAULT 'unique',
  `PASS_WORD` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `Customers`
--

INSERT INTO `Customers` (`Customer_SSN`, `First_Name`, `M_name`, `L_Name`, `Home_no`, `Street_name`, `city`, `C_state`, `Branch_ID`, `Banker_SSN`, `EMAIL`, `PASS_WORD`) VALUES
('111111122', 'phadeline', NULL, 'evra', 58, 'newbie street', 'south orange', 'new york', 1, '200000002', 'phayphay@ymail.com', '$2y$12$bwfEg2UXOIqWFkzGw5jiEOJ.bFsnOI1W3DTIhPBUvuwdUnL4j.e.6'),
('111111123', 'phadeline', NULL, 'evra', 58, 'newbie street', 'south orange', 'new york', 1, '100000004', 'phayphaye@ymail.com', '$2y$12$.yuqY6UZhSljFyjyqHNuAuBXCMEREdouZTam3HTbGIB8BoQaXvM7W'),
('222222222', 'mid', NULL, 'rash', 65, 'newton street', 'paterson', 'new jersey', 1, '100000001', 'mid@ymail.com', '$2y$12$sq6EqyjvJNZw3CHxVTwyH.yX/9DviI.UKt6vrdpynjeuHZPdS5Wl2'),
('242424244', 'jane', NULL, 'Street', 67, 'may boulevard', 'hollywood', 'california', 5, '100000001', 'jane@ymail.com', '$2y$12$wmApn9QyGad0Q509KooDTujHTyeUfVHzOZawt5G6xd8rEFi8B4y4q'),
('333333333', 'fadeline', NULL, 'evra', 5, 'mewmew', 'maplewood', 'california', 1, '100000001', 'mewmew@ymail.com', '$2y$12$HdFiR/HTUT3NUWiUn.zyp.TF5NjYchzUf3XeGcg/3rGDaDs58fLLi'),
('500000006', 'Isabella', 'June', 'Moreau', 58, 'Newbury St', 'Boston', 'Massachusetts', 5, '500000001', 'isabel@ymail.com', 'isabel'),
('500000007', 'Gabriel', NULL, 'Santos', 9, 'Hanover St', 'Boston', 'Massachusetts', 5, '500000001', 'gab@ymail.com', 'gab123'),
('500000008', 'Chloe', 'Anne', 'Lindqvist', 711, 'Cambridge St', 'Cambridge', 'Massachusetts', 5, '500000001', 'chloe@ymail.com', 'chloe123'),
('500000009', 'Nathaniel', 'Reed', 'Abernathy', 145, 'Benefit St', 'Providence', 'Rhode Island', 4, '400000001', 'nathan@ymail.com', 'nathan123'),
('500000010', 'Yuki', 'Mae', 'Tanaka', 26, 'Wickenden St', 'Providence', 'Rhode Island', 4, '400000001', 'yuki@ymail.com', 'yuki123'),
('600000001', 'Marcus', 'Allen', 'Whitfield', 214, 'Beacon St', 'Boston', 'Massachusetts', 1, '100000003', 'marcus@ymail.com', 'marcus123'),
('600000002', 'Priya', NULL, 'Ramanathan', 87, 'Commonwealth Ave', 'Boston', 'Massachusetts', 1, '100000004', 'priya@ymail.com', 'priya123'),
('600000003', 'Daniel', 'Owen', 'Kowalski', 1520, 'Massachusetts Ave', 'Cambridge', 'Massachusetts', 2, '200000003', 'Dan@ymail.com', 'daniel123'),
('600000004', 'Hannah', 'Grace', 'Okafor', 33, 'Brattle St', 'Cambridge', 'Massachusetts', 2, '200000004', 'hannah@ymail.com', 'hannah'),
('600000005', 'Theo', 'Lucas', 'Bergström', 402, 'Thayer St', 'Providence', 'Rhode Island', 3, '300000004', 'theo@ymail.com', 'theo123');

-- --------------------------------------------------------

--
-- Table structure for table `Dependents`
--

CREATE TABLE `Dependents` (
  `Employee_SSN` char(9) DEFAULT NULL,
  `First_Name` varchar(20) NOT NULL,
  `M_name` varchar(20) DEFAULT NULL,
  `L_Name` varchar(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `Dependents`
--

INSERT INTO `Dependents` (`Employee_SSN`, `First_Name`, `M_name`, `L_Name`) VALUES
('100000001', 'Emily', 'Rose', 'Carter'),
('100000001', 'Jacob', NULL, 'Carter'),
('200000002', 'Sofia', 'Marie', 'Nguyen'),
('300000003', 'Liam', 'James', 'Patel'),
('300000003', 'Ava', NULL, 'Patel');

-- --------------------------------------------------------

--
-- Table structure for table `pending_customers`
--

CREATE TABLE `pending_customers` (
  `Customer_SSN` char(9) NOT NULL,
  `First_Name` varchar(20) NOT NULL,
  `M_name` varchar(20) DEFAULT NULL,
  `L_Name` varchar(20) NOT NULL,
  `Home_no` int(11) NOT NULL,
  `Street_name` varchar(50) NOT NULL,
  `city` varchar(20) NOT NULL,
  `C_state` varchar(20) NOT NULL,
  `EMAIL` varchar(30) NOT NULL,
  `PASS_WORD` varchar(255) NOT NULL,
  `submitted_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `TRANSACTIONS`
--

CREATE TABLE `TRANSACTIONS` (
  `Code` varchar(20) NOT NULL,
  `T_Name` varchar(50) DEFAULT NULL,
  `Account_No` int(11) NOT NULL,
  `Trans_Date` date NOT NULL DEFAULT current_timestamp(),
  `Amount` decimal(12,2) NOT NULL CHECK (`Amount` > 0),
  `T_Type` varchar(20) NOT NULL CHECK (`T_Type` in ('WITHDRAWAL','DEPOSIT'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `TRANSACTIONS`
--

INSERT INTO `TRANSACTIONS` (`Code`, `T_Name`, `Account_No`, `Trans_Date`, `Amount`, `T_Type`) VALUES
('TX0001', 'Payroll direct deposit', 1003, '2026-11-01', 2450.00, 'DEPOSIT'),
('TX0002', 'ATM cash', 1003, '2026-11-03', 200.00, 'WITHDRAWAL'),
('TX0003', 'Transfer to savings', 1001, '2026-11-05', 500.00, 'DEPOSIT'),
('TX0004', 'Debit card purchase', 1004, '2026-11-07', 86.47, 'WITHDRAWAL'),
('TX0005', 'Branch deposit', 1005, '2026-11-10', 10000.00, 'DEPOSIT'),
('TX0006', 'Monthly loan payment', 1006, '2026-11-15', 489.50, 'DEPOSIT'),
('TX0007', 'Mortgage payment', 1007, '2026-11-15', 1067.25, 'DEPOSIT'),
('TX0008', 'Initial account deposit', 1008, '2026-12-05', 1000.00, 'DEPOSIT'),
('TX0009', 'Opening deposit', 1009, '2026-12-05', 2000.00, 'DEPOSIT'),
('TX0010', 'Opening deposit', 1010, '2026-12-05', 5000.00, 'DEPOSIT'),
('TX0011', 'Initial account deposit', 1012, '2026-12-10', 700.00, 'DEPOSIT'),
('TX0012', 'Transfer to Account #1001', 1012, '2026-12-10', 100.00, 'WITHDRAWAL'),
('TX0013', 'Transfer from Account #1012', 1001, '2026-12-10', 100.00, 'DEPOSIT');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `ACCOUNT`
--
ALTER TABLE `ACCOUNT`
  ADD PRIMARY KEY (`Account_No`),
  ADD KEY `Account_SSN` (`Account_SSN`);

--
-- Indexes for table `Bank_Employee`
--
ALTER TABLE `Bank_Employee`
  ADD PRIMARY KEY (`SSN`),
  ADD KEY `fk_supervisor` (`Supervisor_SSN`);

--
-- Indexes for table `BRANCH`
--
ALTER TABLE `BRANCH`
  ADD PRIMARY KEY (`Branch_ID`),
  ADD UNIQUE KEY `Manager_SSN` (`Manager_SSN`);

--
-- Indexes for table `Customers`
--
ALTER TABLE `Customers`
  ADD PRIMARY KEY (`Customer_SSN`),
  ADD KEY `Branch_ID` (`Branch_ID`),
  ADD KEY `Banker_SSN` (`Banker_SSN`);

--
-- Indexes for table `Dependents`
--
ALTER TABLE `Dependents`
  ADD KEY `Employee_SSN` (`Employee_SSN`);

--
-- Indexes for table `pending_customers`
--
ALTER TABLE `pending_customers`
  ADD PRIMARY KEY (`Customer_SSN`),
  ADD UNIQUE KEY `EMAIL` (`EMAIL`);

--
-- Indexes for table `TRANSACTIONS`
--
ALTER TABLE `TRANSACTIONS`
  ADD PRIMARY KEY (`Code`),
  ADD KEY `Account_No` (`Account_No`);

--
-- Constraints for dumped tables
--

--
-- Constraints for table `ACCOUNT`
--
ALTER TABLE `ACCOUNT`
  ADD CONSTRAINT `account_ibfk_1` FOREIGN KEY (`Account_SSN`) REFERENCES `Customers` (`Customer_SSN`);

--
-- Constraints for table `Bank_Employee`
--
ALTER TABLE `Bank_Employee`
  ADD CONSTRAINT `fk_supervisor` FOREIGN KEY (`Supervisor_SSN`) REFERENCES `Bank_Employee` (`SSN`);

--
-- Constraints for table `BRANCH`
--
ALTER TABLE `BRANCH`
  ADD CONSTRAINT `branch_ibfk_1` FOREIGN KEY (`Manager_SSN`) REFERENCES `Bank_Employee` (`SSN`);

--
-- Constraints for table `Customers`
--
ALTER TABLE `Customers`
  ADD CONSTRAINT `customers_ibfk_1` FOREIGN KEY (`Branch_ID`) REFERENCES `Branch` (`Branch_ID`),
  ADD CONSTRAINT `customers_ibfk_2` FOREIGN KEY (`Banker_SSN`) REFERENCES `Bank_Employee` (`SSN`);

--
-- Constraints for table `Dependents`
--
ALTER TABLE `Dependents`
  ADD CONSTRAINT `dependents_ibfk_1` FOREIGN KEY (`Employee_SSN`) REFERENCES `Bank_Employee` (`SSN`);

--
-- Constraints for table `TRANSACTIONS`
--
ALTER TABLE `TRANSACTIONS`
  ADD CONSTRAINT `transactions_ibfk_1` FOREIGN KEY (`Account_No`) REFERENCES `ACCOUNT` (`Account_No`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
