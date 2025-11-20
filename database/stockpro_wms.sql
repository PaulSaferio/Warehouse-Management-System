-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Oct 07, 2025 at 08:56 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `stockpro_wms`
--

-- --------------------------------------------------------

--
-- Table structure for table `accountant`
--

CREATE TABLE `accountant` (
  `accountant_ID` int(11) NOT NULL,
  `Name` varchar(50) CHARACTER SET utf8 COLLATE utf8_general_ci NOT NULL,
  `Email` varchar(50) CHARACTER SET utf8 COLLATE utf8_general_ci NOT NULL,
  `Phone` varchar(15) CHARACTER SET utf8 COLLATE utf8_general_ci NOT NULL,
  `Username` varchar(30) CHARACTER SET utf8 COLLATE utf8_general_ci NOT NULL,
  `Password` varchar(100) CHARACTER SET utf8 COLLATE utf8_general_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `accountant`
--

INSERT INTO `accountant` (`accountant_ID`, `Name`, `Email`, `Phone`, `Username`, `Password`) VALUES
(1, 'Sophie', 'accountant@rebune.com', '0712345678', 'acc', '$2y$10$CIDPu5sxfZ1/PefDvxKfeePis2gDTZsXelmtfJwvl6Mejv2BPemCm');

-- --------------------------------------------------------

--
-- Table structure for table `admin`
--

CREATE TABLE `admin` (
  `admin_ID` int(11) NOT NULL,
  `Name` varchar(50) CHARACTER SET utf8 COLLATE utf8_general_ci NOT NULL,
  `Email` varchar(50) CHARACTER SET utf8 COLLATE utf8_general_ci NOT NULL,
  `Username` varchar(30) CHARACTER SET utf8 COLLATE utf8_general_ci NOT NULL,
  `Password` varchar(100) CHARACTER SET utf8 COLLATE utf8_general_ci NOT NULL,
  `Role` varchar(20) CHARACTER SET utf8 COLLATE utf8_general_ci NOT NULL DEFAULT 'Admin'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `admin`
--

INSERT INTO `admin` (`admin_ID`, `Name`, `Email`, `Username`, `Password`, `Role`) VALUES
(1, 'System Administrator', 'admin@rebune.com', 'admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Admin');

-- --------------------------------------------------------

--
-- Table structure for table `audit_log`
--

CREATE TABLE `audit_log` (
  `Log_ID` int(11) NOT NULL,
  `User_ID` int(11) NOT NULL,
  `Role` varchar(20) CHARACTER SET utf8 COLLATE utf8_general_ci NOT NULL,
  `Action_Performed` varchar(200) CHARACTER SET utf8 COLLATE utf8_general_ci NOT NULL,
  `Timestamp` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `audit_log`
--

INSERT INTO `audit_log` (`Log_ID`, `User_ID`, `Role`, `Action_Performed`, `Timestamp`) VALUES
(1, 1, 'admin', 'User logged in', '2025-10-04 16:12:09'),
(2, 1, 'staff', 'User logged in', '2025-10-04 17:41:14'),
(3, 1, 'logistics', 'User logged in', '2025-10-04 17:44:42'),
(4, 1, 'admin', 'User logged in', '2025-10-04 17:49:54'),
(5, 1, 'admin', 'Added product: LG UP43TV', '2025-10-06 17:43:24'),
(6, 1, 'admin', 'Added logistics: Elka cargo', '2025-10-06 17:53:33'),
(7, 1, 'admin', 'Added accountant: Paul', '2025-10-06 18:08:30'),
(8, 1, 'accountant', 'User logged in', '2025-10-06 18:16:05'),
(9, 1, 'admin', 'User logged in', '2025-10-07 12:32:49'),
(10, 1, 'admin', 'Added customer: Dennis Mbolonzi ', '2025-10-07 12:33:46'),
(11, 1, 'admin', 'Generated inventory report', '2025-10-07 12:35:06'),
(12, 1, 'accountant', 'User logged in', '2025-10-07 12:43:58'),
(13, 1, 'accountant', 'Created invoice for Order #1', '2025-10-07 13:01:02'),
(14, 1, 'admin', 'User logged in', '2025-10-07 13:14:13'),
(15, 1, 'staff', 'User logged in', '2025-10-07 13:17:10'),
(16, 1, 'staff', 'Updated stock for product ID: 2 to 10', '2025-10-07 13:25:20'),
(17, 1, 'staff', 'Created delivery note for Order #1', '2025-10-07 13:26:55'),
(18, 1, 'staff', 'Created delivery note for Order #1', '2025-10-07 13:27:04'),
(19, 1, 'logistics', 'User logged in', '2025-10-07 13:28:12'),
(20, 1, 'logistics', 'Updated shipment #2 status to In Transit', '2025-10-07 13:28:42'),
(21, 1, 'logistics', 'Uploaded POD for shipment #1', '2025-10-07 13:30:26'),
(22, 1, 'accountant', 'User logged in', '2025-10-07 13:31:19'),
(23, 1, 'admin', 'User logged in', '2025-10-07 16:18:13'),
(24, 1, 'admin', 'Added product: TCL cv55TV', '2025-10-07 16:22:29'),
(25, 1, 'admin', 'Generated inventory report', '2025-10-07 16:23:30'),
(26, 1, 'staff', 'User logged in', '2025-10-07 17:19:45'),
(27, 1, 'accountant', 'User logged in', '2025-10-07 17:21:11'),
(28, 1, 'logistics', 'User logged in', '2025-10-07 17:23:28'),
(29, 1, 'accountant', 'User logged in', '2025-10-07 18:15:14'),
(30, 1, 'accountant', 'Added customer: Maamun Bwana', '2025-10-07 18:23:53'),
(31, 1, 'accountant', 'Created invoice for Order #2', '2025-10-07 18:24:55'),
(32, 1, 'accountant', 'Bulk assigned 1 orders to logistics', '2025-10-07 18:25:58'),
(33, 1, 'accountant', 'Updated profile information', '2025-10-07 19:00:32'),
(34, 1, 'admin', 'User logged in', '2025-10-07 19:28:08');

-- --------------------------------------------------------

--
-- Table structure for table `customer`
--

CREATE TABLE `customer` (
  `Customer_ID` int(11) NOT NULL,
  `Name` varchar(50) CHARACTER SET utf8 COLLATE utf8_general_ci NOT NULL,
  `Phone` varchar(15) CHARACTER SET utf8 COLLATE utf8_general_ci NOT NULL,
  `Email` varchar(50) CHARACTER SET utf8 COLLATE utf8_general_ci NOT NULL,
  `Address` varchar(150) CHARACTER SET utf8 COLLATE utf8_general_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `customer`
--

INSERT INTO `customer` (`Customer_ID`, `Name`, `Phone`, `Email`, `Address`) VALUES
(1, 'Dennis Mbolonzi ', '0712345678', 'denismbolonzi@gmail.com', 'Mombasa, Kenya'),
(2, 'Ahmed Bwana', '0743567890', 'ahmed@gmail.com', 'Mombasa, Kenya');

-- --------------------------------------------------------

--
-- Table structure for table `logistics_company`
--

CREATE TABLE `logistics_company` (
  `logistics_ID` int(11) NOT NULL,
  `Company_Name` varchar(100) CHARACTER SET utf8 COLLATE utf8_general_ci NOT NULL,
  `Contact_Person` varchar(50) CHARACTER SET utf8 COLLATE utf8_general_ci NOT NULL,
  `Phone` varchar(15) CHARACTER SET utf8 COLLATE utf8_general_ci NOT NULL,
  `Email` varchar(30) CHARACTER SET utf8 COLLATE utf8_general_ci NOT NULL,
  `Address` varchar(150) CHARACTER SET utf8 COLLATE utf8_general_ci NOT NULL,
  `Username` varchar(30) CHARACTER SET utf8 COLLATE utf8_general_ci NOT NULL,
  `Password` varchar(100) CHARACTER SET utf8 COLLATE utf8_general_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `logistics_company`
--

INSERT INTO `logistics_company` (`logistics_ID`, `Company_Name`, `Contact_Person`, `Phone`, `Email`, `Address`, `Username`, `Password`) VALUES
(1, 'Fast Logistics', 'Jane Smith', '0723456789', 'info@fastlogistics.com', 'Nairobi, Kenya', 'fastlog', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'),
(2, 'Elka cargo', 'accountant', '0712345678', 'accountant@elka.com', 'P.O.BOX 80100-80100, Mombasa, Kenya', 'acc', '$2y$10$krGi7uOXPa2qyuOuAWQOge6r6.XCqGWm8lN.cG7A9rXfdU4K.dNJa');

-- --------------------------------------------------------

--
-- Table structure for table `order`
--

CREATE TABLE `order` (
  `Order_ID` int(11) NOT NULL,
  `Customer_ID` int(11) NOT NULL,
  `Order_Date` datetime NOT NULL DEFAULT current_timestamp(),
  `Total_Amount` decimal(12,2) NOT NULL,
  `Status` varchar(20) CHARACTER SET utf8 COLLATE utf8_general_ci NOT NULL DEFAULT 'Pending',
  `Assigned_Logistics_ID` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `order`
--

INSERT INTO `order` (`Order_ID`, `Customer_ID`, `Order_Date`, `Total_Amount`, `Status`, `Assigned_Logistics_ID`) VALUES
(1, 1, '2025-10-07 13:01:02', 90000.00, 'Delivered', 1),
(2, 2, '2025-10-07 18:24:55', 385000.00, 'Pending', 2);

-- --------------------------------------------------------

--
-- Table structure for table `order_details`
--

CREATE TABLE `order_details` (
  `Order_Detail_ID` int(11) NOT NULL,
  `Order_ID` int(11) NOT NULL,
  `Product_ID` int(11) NOT NULL,
  `Quantity` int(11) NOT NULL,
  `Price` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `order_details`
--

INSERT INTO `order_details` (`Order_Detail_ID`, `Order_ID`, `Product_ID`, `Quantity`, `Price`) VALUES
(1, 1, 2, 1, 45000.00),
(2, 1, 2, 1, 45000.00),
(3, 2, 3, 5, 50000.00),
(4, 2, 2, 3, 45000.00);

-- --------------------------------------------------------

--
-- Table structure for table `product`
--

CREATE TABLE `product` (
  `Product_ID` int(11) NOT NULL,
  `Product_Name` varchar(50) CHARACTER SET utf8 COLLATE utf8_general_ci NOT NULL,
  `Description` varchar(200) CHARACTER SET utf8 COLLATE utf8_general_ci DEFAULT NULL,
  `Category` varchar(30) CHARACTER SET utf8 COLLATE utf8_general_ci NOT NULL,
  `Unit_Price` decimal(10,2) NOT NULL,
  `Quantity_Available` int(11) NOT NULL DEFAULT 0,
  `Supplier_ID` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `product`
--

INSERT INTO `product` (`Product_ID`, `Product_Name`, `Description`, `Category`, `Unit_Price`, `Quantity_Available`, `Supplier_ID`) VALUES
(2, 'LG UP43TV', 'lg tv', 'Electronics', 45000.00, 7, 1),
(3, 'TCL cv55TV', 'tcl tv', 'Electronics', 50000.00, 15, 2);

-- --------------------------------------------------------

--
-- Table structure for table `report`
--

CREATE TABLE `report` (
  `Report_ID` int(11) NOT NULL,
  `Report_Type` varchar(30) CHARACTER SET utf8 COLLATE utf8_general_ci NOT NULL,
  `Generated_By` int(11) NOT NULL,
  `User_Type` varchar(20) CHARACTER SET utf8 COLLATE utf8_general_ci NOT NULL,
  `Generated_Date` datetime NOT NULL DEFAULT current_timestamp(),
  `File_Path` varchar(200) CHARACTER SET utf8 COLLATE utf8_general_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `shipment`
--

CREATE TABLE `shipment` (
  `Shipment_ID` int(11) NOT NULL,
  `Order_ID` int(11) NOT NULL,
  `Logistics_ID` int(11) NOT NULL,
  `Shipment_Date` datetime NOT NULL DEFAULT current_timestamp(),
  `Delivery_Date` datetime DEFAULT NULL,
  `Status` varchar(20) CHARACTER SET utf8 COLLATE utf8_general_ci NOT NULL DEFAULT 'In Transit',
  `Proof_of_Delivery` varchar(255) CHARACTER SET utf8 COLLATE utf8_general_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `shipment`
--

INSERT INTO `shipment` (`Shipment_ID`, `Order_ID`, `Logistics_ID`, `Shipment_Date`, `Delivery_Date`, `Status`, `Proof_of_Delivery`) VALUES
(1, 1, 1, '2025-10-07 13:26:55', NULL, 'Delivered', '../../uploads/pod/1759833026_BLUEMASS.pdf'),
(2, 1, 1, '2025-10-07 13:27:04', NULL, 'In Transit', NULL),
(3, 2, 2, '2025-10-07 18:25:58', NULL, 'Pending', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `supplier`
--

CREATE TABLE `supplier` (
  `supplier_ID` int(11) NOT NULL,
  `Supplier_Name` varchar(100) CHARACTER SET utf8 COLLATE utf8_general_ci NOT NULL,
  `Contact_Person` varchar(50) CHARACTER SET utf8 COLLATE utf8_general_ci NOT NULL,
  `Phone` varchar(15) CHARACTER SET utf8 COLLATE utf8_general_ci NOT NULL,
  `Email` varchar(50) CHARACTER SET utf8 COLLATE utf8_general_ci NOT NULL,
  `Address` varchar(150) CHARACTER SET utf8 COLLATE utf8_general_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `supplier`
--

INSERT INTO `supplier` (`supplier_ID`, `Supplier_Name`, `Contact_Person`, `Phone`, `Email`, `Address`) VALUES
(1, 'LG East Africa', 'Manager', '0723456789', 'manager@lgeast.com', 'Nairobi'),
(2, 'TCL Kenya', 'Manager', '0734567890', 'manager@tcl.co.ke', 'Nairobi, Kenya');

-- --------------------------------------------------------

--
-- Table structure for table `warehouse_staff`
--

CREATE TABLE `warehouse_staff` (
  `staff_ID` int(11) NOT NULL,
  `Name` varchar(50) CHARACTER SET utf8 COLLATE utf8_general_ci NOT NULL,
  `Email` varchar(50) CHARACTER SET utf8 COLLATE utf8_general_ci NOT NULL,
  `Phone` varchar(15) CHARACTER SET utf8 COLLATE utf8_general_ci NOT NULL,
  `Role` varchar(20) CHARACTER SET utf8 COLLATE utf8_general_ci NOT NULL DEFAULT 'Staff',
  `Username` varchar(30) CHARACTER SET utf8 COLLATE utf8_general_ci NOT NULL,
  `Password` varchar(100) CHARACTER SET utf8 COLLATE utf8_general_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `warehouse_staff`
--

INSERT INTO `warehouse_staff` (`staff_ID`, `Name`, `Email`, `Phone`, `Role`, `Username`, `Password`) VALUES
(1, 'John Doe', 'john@rebune.com', '0712345678', 'Staff', 'johndoe', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `accountant`
--
ALTER TABLE `accountant`
  ADD PRIMARY KEY (`accountant_ID`),
  ADD UNIQUE KEY `Email` (`Email`),
  ADD UNIQUE KEY `Username` (`Username`);

--
-- Indexes for table `admin`
--
ALTER TABLE `admin`
  ADD PRIMARY KEY (`admin_ID`),
  ADD UNIQUE KEY `Email` (`Email`),
  ADD UNIQUE KEY `Username` (`Username`);

--
-- Indexes for table `audit_log`
--
ALTER TABLE `audit_log`
  ADD PRIMARY KEY (`Log_ID`);

--
-- Indexes for table `customer`
--
ALTER TABLE `customer`
  ADD PRIMARY KEY (`Customer_ID`);

--
-- Indexes for table `logistics_company`
--
ALTER TABLE `logistics_company`
  ADD PRIMARY KEY (`logistics_ID`),
  ADD UNIQUE KEY `Email` (`Email`),
  ADD UNIQUE KEY `Username` (`Username`);

--
-- Indexes for table `order`
--
ALTER TABLE `order`
  ADD PRIMARY KEY (`Order_ID`),
  ADD KEY `Customer_ID` (`Customer_ID`),
  ADD KEY `Assigned_Logistics_ID` (`Assigned_Logistics_ID`);

--
-- Indexes for table `order_details`
--
ALTER TABLE `order_details`
  ADD PRIMARY KEY (`Order_Detail_ID`),
  ADD KEY `Order_ID` (`Order_ID`),
  ADD KEY `Product_ID` (`Product_ID`);

--
-- Indexes for table `product`
--
ALTER TABLE `product`
  ADD PRIMARY KEY (`Product_ID`),
  ADD KEY `Supplier_ID` (`Supplier_ID`);

--
-- Indexes for table `report`
--
ALTER TABLE `report`
  ADD PRIMARY KEY (`Report_ID`);

--
-- Indexes for table `shipment`
--
ALTER TABLE `shipment`
  ADD PRIMARY KEY (`Shipment_ID`),
  ADD KEY `Order_ID` (`Order_ID`),
  ADD KEY `Logistics_ID` (`Logistics_ID`);

--
-- Indexes for table `supplier`
--
ALTER TABLE `supplier`
  ADD PRIMARY KEY (`supplier_ID`);

--
-- Indexes for table `warehouse_staff`
--
ALTER TABLE `warehouse_staff`
  ADD PRIMARY KEY (`staff_ID`),
  ADD UNIQUE KEY `Email` (`Email`),
  ADD UNIQUE KEY `Username` (`Username`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `accountant`
--
ALTER TABLE `accountant`
  MODIFY `accountant_ID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `admin`
--
ALTER TABLE `admin`
  MODIFY `admin_ID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `audit_log`
--
ALTER TABLE `audit_log`
  MODIFY `Log_ID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=35;

--
-- AUTO_INCREMENT for table `customer`
--
ALTER TABLE `customer`
  MODIFY `Customer_ID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `logistics_company`
--
ALTER TABLE `logistics_company`
  MODIFY `logistics_ID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `order`
--
ALTER TABLE `order`
  MODIFY `Order_ID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `order_details`
--
ALTER TABLE `order_details`
  MODIFY `Order_Detail_ID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `product`
--
ALTER TABLE `product`
  MODIFY `Product_ID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `report`
--
ALTER TABLE `report`
  MODIFY `Report_ID` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `shipment`
--
ALTER TABLE `shipment`
  MODIFY `Shipment_ID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `supplier`
--
ALTER TABLE `supplier`
  MODIFY `supplier_ID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `warehouse_staff`
--
ALTER TABLE `warehouse_staff`
  MODIFY `staff_ID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `order`
--
ALTER TABLE `order`
  ADD CONSTRAINT `order_ibfk_1` FOREIGN KEY (`Customer_ID`) REFERENCES `customer` (`Customer_ID`),
  ADD CONSTRAINT `order_ibfk_2` FOREIGN KEY (`Assigned_Logistics_ID`) REFERENCES `logistics_company` (`Logistics_ID`);

--
-- Constraints for table `order_details`
--
ALTER TABLE `order_details`
  ADD CONSTRAINT `order_details_ibfk_1` FOREIGN KEY (`Order_ID`) REFERENCES `order` (`Order_ID`),
  ADD CONSTRAINT `order_details_ibfk_2` FOREIGN KEY (`Product_ID`) REFERENCES `product` (`Product_ID`);

--
-- Constraints for table `product`
--
ALTER TABLE `product`
  ADD CONSTRAINT `product_ibfk_1` FOREIGN KEY (`Supplier_ID`) REFERENCES `supplier` (`Supplier_ID`);

--
-- Constraints for table `shipment`
--
ALTER TABLE `shipment`
  ADD CONSTRAINT `shipment_ibfk_1` FOREIGN KEY (`Order_ID`) REFERENCES `order` (`Order_ID`),
  ADD CONSTRAINT `shipment_ibfk_2` FOREIGN KEY (`Logistics_ID`) REFERENCES `logistics_company` (`Logistics_ID`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
