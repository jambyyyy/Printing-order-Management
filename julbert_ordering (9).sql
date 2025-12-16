-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Oct 19, 2025 at 01:35 PM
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
-- Database: `julbert_ordering`
--

-- --------------------------------------------------------

--
-- Table structure for table `admin`
--

CREATE TABLE `admin` (
  `admin_id` int(11) NOT NULL,
  `username` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `admin`
--

INSERT INTO `admin` (`admin_id`, `username`, `password`) VALUES
(1, 'admin', '$2y$10$/k20VJ.gv9RPsI8rXGcQYeYRNGYqrKYJJV3/FZmfSummz6R0jTN1S');

-- --------------------------------------------------------

--
-- Table structure for table `customer`
--

CREATE TABLE `customer` (
  `customer_id` int(11) NOT NULL,
  `email` varchar(150) NOT NULL,
  `full_name` varchar(150) NOT NULL,
  `password` varchar(255) NOT NULL,
  `contact_number` varchar(20) DEFAULT NULL,
  `username` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `order`
--

CREATE TABLE `order` (
  `order_id` int(11) NOT NULL,
  `customer_id` int(11) DEFAULT NULL,
  `order_date` date NOT NULL,
  `total_amount` decimal(10,2) NOT NULL,
  `rush_fee` decimal(10,2) DEFAULT NULL,
  `requested_delivery_date` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `order_item`
--

CREATE TABLE `order_item` (
  `order_item_id` int(11) NOT NULL,
  `order_id` int(11) DEFAULT NULL,
  `products_id` int(11) DEFAULT NULL,
  `quantity` int(11) NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `file_path` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `order_specification`
--

CREATE TABLE `order_specification` (
  `order_specification_id` int(11) NOT NULL,
  `order_id` int(11) DEFAULT NULL,
  `size` varchar(50) DEFAULT NULL,
  `material_type` varchar(100) DEFAULT NULL,
  `finishing_option` varchar(100) DEFAULT NULL,
  `color` varchar(50) DEFAULT NULL,
  `type` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `order_tracking`
--

CREATE TABLE `order_tracking` (
  `tracking_id` int(11) NOT NULL,
  `order_id` int(11) DEFAULT NULL,
  `status` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `payment`
--

CREATE TABLE `payment` (
  `payment_id` int(11) NOT NULL,
  `order_id` int(11) DEFAULT NULL,
  `amount` decimal(10,2) NOT NULL,
  `payment_method` varchar(50) NOT NULL,
  `payment_date` date NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

CREATE TABLE `products` (
  `products_id` int(11) NOT NULL,
  `admin_id` int(11) DEFAULT NULL,
  `service_name` varchar(150) NOT NULL,
  `base_price` decimal(10,2) NOT NULL,
  `size` varchar(50) DEFAULT NULL,
  `materials` varchar(150) DEFAULT NULL,
  `image_path` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`products_id`, `admin_id`, `service_name`, `base_price`, `size`, `materials`, `image_path`) VALUES
(1, 1, 'Postcards', 0.00, '4 x 6 in|700\n5 x 7 in|900\n6 x 9 in|1200', 'TYPE:\nStandard|0\nMATERIAL:\nCard 250gsm|0\nCard 300gsm|150\nFINISH:\nNone|0\nMatte|80\nGloss|100\nSIDES:\nFront Only|0\nFront & Back|120\n', 'photos/Postcard1.jpg'),
(2, 1, 'Flyers', 0.00, 'A5|600\nA4|900\nA3|1400', 'TYPE:\nFlat|0\nMATERIAL:\n80gsm|0\n100gsm|100\nGloss 120gsm|180\nFINISH:\nNone|0\nSIDES:\nFront Only|0\nFront & Back|120\n', 'photos/flyers.avif'),
(3, 1, 'Brochure', 0.00, 'A4|1300\nA3|2000', 'TYPE:\nBi-fold|0\nTri-fold|200\nMATERIAL:\nMatte 120gsm|0\nGloss 150gsm|150\nFINISH:\nNone|0\nSIDES:\nFront & Back|0\n', 'photos/Brochure.webp'),
(4, 1, 'Stickers', 0.00, '2\\\" Circle|1200\n3\\\" Circle|1800\n4\\\" Circle|2400', 'TYPE:\nCircle Sticker|0\nMATERIAL:\nGloss Polypropylene (waterproof)|0\nMatte Polypropylene (waterproof)|150\nPaper (indoor)|-200\nFINISH:\nKiss Cut|0\nDie Cu', 'photos/sticker.png'),
(5, 1, 'Roll Label', 0.00, '1 x 2 in|900\n2 x 3 in|1500\n3 x 4 in|2200', 'TYPE:\nRoll Label|0\nMATERIAL:\nGloss BOPP|0\nMatte BOPP|120\nPaper|-150\nFINISH:\nStandard|0\nLaminated|180\nSIDES:\nFull Color|0\n', 'photos/roll_label.jpg'),
(6, 1, 'Business Cards', 0.00, '2 x 3.5 in|800\n2.5 x 2.5 in|900', 'TYPE:\nStandard|0\nRounded Corners|120\nSquare|80\nMATERIAL:\n14pt Coated|0\n16pt Matte|120\nKraft|60\nFINISH:\nNone|0\nMatte Laminate|180\nGloss UV|200\nSIDES:\nF', 'photos/businesscard.webp'),
(7, 1, 'Tarpaulin', 0.00, '2 x 3 ft|900\n3 x 4 ft|1400\n4 x 6 ft|2400', 'TYPE:\nOutdoor|150\nIndoor|0\nMATERIAL:\nTarpaulin 13oz|0\nTarpaulin 15oz|200\nFINISH:\nHem & Grommets|200\nNone|0\nSIDES:\nFront Only|0\n', 'photos/tarp.jpg'),
(8, 1, 'Invitations', 0.00, '5 x 7 in|900\nA5|900', 'TYPE:\nFlat|0\nFolded|200\nMATERIAL:\nPremium Card|0\nLinen|150\nFINISH:\nNone|0\nFoil|300\nSIDES:\nFront & Back|0\n', 'photos/weeding.jpg'),
(9, 1, 'Calendar', 0.00, '5 x 7 in|1200\n8.5 x 11 in|2000', 'TYPE:\nDesk|0\nWall|200\nMATERIAL:\nMatte|0\nGloss|120\nFINISH:\nWire-O|200\nStaple|100\nSIDES:\nFront & Back|0\n', 'photos/calendar.webp'),
(10, 1, 'Catalogs & Booklets', 0.00, 'A5|1800\nA4|2600', 'TYPE:\nSaddle Stitch|0\nPerfect Bind|400\nMATERIAL:\nMatte 120gsm|0\nGloss 150gsm|200\nFINISH:\nNone|0\nSIDES:\nFront & Back|0\n', 'photos/booklets-2.webp'),
(11, 1, 'Tshirt', 0.00, 'Small|300\r\nLarge|350\r\nXL|400', 'TYPE:\r\nTshirt|0\r\nMATERIAL:\r\nDry fit|380\r\nFINISH:\r\nNone|0\r\nSIDES:\r\nFull Color|400', 'photos/1760872203_DS2-F_d7b85f3b-a2b7-4997-a69a-c5e98ae783a8.webp');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admin`
--
ALTER TABLE `admin`
  ADD PRIMARY KEY (`admin_id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- Indexes for table `customer`
--
ALTER TABLE `customer`
  ADD PRIMARY KEY (`customer_id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD UNIQUE KEY `username` (`username`);

--
-- Indexes for table `order`
--
ALTER TABLE `order`
  ADD PRIMARY KEY (`order_id`),
  ADD KEY `customer_id` (`customer_id`);

--
-- Indexes for table `order_item`
--
ALTER TABLE `order_item`
  ADD PRIMARY KEY (`order_item_id`),
  ADD KEY `order_id` (`order_id`),
  ADD KEY `products_id` (`products_id`);

--
-- Indexes for table `order_specification`
--
ALTER TABLE `order_specification`
  ADD PRIMARY KEY (`order_specification_id`),
  ADD KEY `order_id` (`order_id`);

--
-- Indexes for table `order_tracking`
--
ALTER TABLE `order_tracking`
  ADD PRIMARY KEY (`tracking_id`),
  ADD KEY `order_id` (`order_id`);

--
-- Indexes for table `payment`
--
ALTER TABLE `payment`
  ADD PRIMARY KEY (`payment_id`),
  ADD KEY `order_id` (`order_id`);

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`products_id`),
  ADD KEY `admin_id` (`admin_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admin`
--
ALTER TABLE `admin`
  MODIFY `admin_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `customer`
--
ALTER TABLE `customer`
  MODIFY `customer_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `order`
--
ALTER TABLE `order`
  MODIFY `order_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `order_item`
--
ALTER TABLE `order_item`
  MODIFY `order_item_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `order_specification`
--
ALTER TABLE `order_specification`
  MODIFY `order_specification_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `order_tracking`
--
ALTER TABLE `order_tracking`
  MODIFY `tracking_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `payment`
--
ALTER TABLE `payment`
  MODIFY `payment_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `products_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `order`
--
ALTER TABLE `order`
  ADD CONSTRAINT `order_ibfk_1` FOREIGN KEY (`customer_id`) REFERENCES `customer` (`customer_id`);

--
-- Constraints for table `order_item`
--
ALTER TABLE `order_item`
  ADD CONSTRAINT `order_item_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `order` (`order_id`),
  ADD CONSTRAINT `order_item_ibfk_2` FOREIGN KEY (`products_id`) REFERENCES `products` (`products_id`);

--
-- Constraints for table `order_specification`
--
ALTER TABLE `order_specification`
  ADD CONSTRAINT `order_specification_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `order` (`order_id`);

--
-- Constraints for table `order_tracking`
--
ALTER TABLE `order_tracking`
  ADD CONSTRAINT `order_tracking_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `order` (`order_id`);

--
-- Constraints for table `payment`
--
ALTER TABLE `payment`
  ADD CONSTRAINT `payment_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `order` (`order_id`);

--
-- Constraints for table `products`
--
ALTER TABLE `products`
  ADD CONSTRAINT `products_ibfk_1` FOREIGN KEY (`admin_id`) REFERENCES `admin` (`admin_id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
