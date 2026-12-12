-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Jul 14, 2026 at 11:31 PM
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
-- Database: `easyorder`
--

-- --------------------------------------------------------

--
-- Table structure for table `cart`
--

CREATE TABLE `cart` (
  `cart_id` int(11) NOT NULL,
  `cart_customer` int(11) NOT NULL,
  `cart_product` char(5) NOT NULL,
  `cart_qty` int(4) NOT NULL,
  `cart_position` bigint(20) UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Table structure for table `category`
--

CREATE TABLE `category` (
  `category_id` char(5) NOT NULL,
  `category_name` varchar(50) NOT NULL,
  `category_image` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL DEFAULT '',
  `category_status` varchar(10) NOT NULL,
  `display_order` int(10) UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `category`
--

INSERT INTO `category` (`category_id`,`category_name`,`category_image`,`category_status`,`display_order`) VALUES
('C001','Fried Chicken','image/cat-chicken.jpg','Active',1),
('C002','Burger','image/cat-burger.jpg','Active',2),
('C003','Side Dishes','image/cat-sides.jpg','Active',3),
('C004','Dessert','image/cat-dessert.jpg','Active',4),
('C005','Beverage','image/cat-beverage.jpg','Active',5);

-- --------------------------------------------------------

--
-- Ownership of uploaded catalog images, used to preserve shared and bundled files.
--

CREATE TABLE `catalog_image_upload` (
  `image_path` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL,
  PRIMARY KEY (`image_path`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

-- --------------------------------------------------------

--
-- Table structure for table `contact_msg`
--

CREATE TABLE `contact_msg` (
  `msg_id` int(11) NOT NULL,
  `msg_name` varchar(100) NOT NULL,
  `msg_email` varchar(100) NOT NULL,
  `msg_subject` varchar(50) NOT NULL,
  `msg_message` text NOT NULL,
  `msg_date` date NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `contact_msg`
--

INSERT INTO `contact_msg` (`msg_id`,`msg_name`,`msg_email`,`msg_subject`,`msg_message`,`msg_date`) VALUES
(1,'Lim Ah Kao','ahkao@email.com','General Enquiry','Do you provide catering for office events?','2026-05-20');

-- --------------------------------------------------------

--
-- Table structure for table `customer`
--

CREATE TABLE `customer` (
  `customer_id` int(11) NOT NULL,
  `customer_name` varchar(100) NOT NULL,
  `customer_email` varchar(100) NOT NULL,
  `customer_password` varchar(255) NOT NULL,
  `customer_phone` varchar(15) NOT NULL,
  `customer_gender` varchar(10) NOT NULL,
  `customer_dob` date NOT NULL,
  `customer_address` varchar(140) NOT NULL DEFAULT '',
  `customer_state` varchar(30) NOT NULL,
  `customer_city` varchar(50) NOT NULL,
  `customer_postcode` char(5) NOT NULL,
  `customer_points` int(6) NOT NULL DEFAULT 0,
  `customer_joindate` date NOT NULL,
  `customer_isDelete` int(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `customer`
--

INSERT INTO `customer` (`customer_id`,`customer_name`,`customer_email`,`customer_password`,`customer_phone`,`customer_gender`,`customer_dob`,`customer_address`,`customer_state`,`customer_city`,`customer_postcode`,`customer_points`,`customer_joindate`,`customer_isDelete`) VALUES
(1,'Tan Mei Ling','meiling@gmail.com','meiling123','60123344556','Female','2000-05-12','','Selangor','Shah Alam','40000',585,'2026-01-12',0),
(2,'Muhammad Faiz','faiz@gmail.com','faiz123','60198877665','Male','1999-08-03','','Kuala Lumpur','Kuala Lumpur','50000',0,'2026-02-03',0),
(3,'Priya Devi','priya@gmail.com','priya123','60167788990','Female','2001-02-21','','Johor','Johor Bahru','80000',342,'2026-02-21',0),
(4,'Wong Jia Hui','jiahui@gmail.com','jiahui123','60112233445','Female','2000-03-09','','Pulau Pinang','George Town','10000',188,'2026-03-09',0);

-- --------------------------------------------------------

--
-- Table structure for table `password_reset`
--

CREATE TABLE `password_reset` (
  `reset_id` int(11) NOT NULL,
  `customer_id` int(11) NOT NULL,
  `reset_code_hash` varchar(255) NOT NULL,
  `expires_at` datetime NOT NULL,
  `verified_at` datetime DEFAULT NULL,
  `used_at` datetime DEFAULT NULL,
  `attempt_count` tinyint(3) UNSIGNED NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `order_id` int(11) NOT NULL,
  `order_customer` int(11) NOT NULL,
  `order_date` datetime NOT NULL,
  `order_total` decimal(7,2) NOT NULL,
  `payment_method` varchar(20) NOT NULL,
  `payment_status` varchar(20) NOT NULL DEFAULT 'Pending',
  `order_delivery` varchar(5) NOT NULL,
  `order_address` varchar(255) NOT NULL,
  `order_status` varchar(20) NOT NULL DEFAULT 'Preparing',
  `order_isDelete` int(1) NOT NULL DEFAULT 0,
  `order_points_earned` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `order_checkout_key` char(64) CHARACTER SET ascii COLLATE ascii_bin DEFAULT NULL,
  UNIQUE KEY `uq_orders_checkout_key` (`order_checkout_key`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `orders`
--

-- Original sample data only. No later customer testing records are seeded.
INSERT INTO `orders` (`order_id`,`order_customer`,`order_date`,`order_total`,`payment_method`,`payment_status`,`order_delivery`,`order_address`,`order_status`,`order_isDelete`,`order_points_earned`) VALUES
('1','1','2026-05-20 00:00:00','27.77','Cash','Paid','No','','Completed','0','262'),
('2','2','2026-05-21 00:00:00','24.70','Credit Card','Cancelled','No','','Cancelled','0','0'),
('3','3','2026-05-22 00:00:00','41.25','Cash','Paid','Yes','No. 12, Jalan Mawar, Taman Pelangi, Johor Bahru','Out for Delivery','0','342'),
('4','4','2026-05-22 00:00:00','19.93','Wallet','Paid','No','','Ready for Pickup','0','188'),
('5','1','2026-05-23 00:00:00','34.24','Credit Card','Paid','No','','Ready for Pickup','0','323');

-- --------------------------------------------------------

--
-- Table structure for table `payments`
--

CREATE TABLE `payments` (
  `payment_id` int(11) NOT NULL,
  `payment_order` int(11) NOT NULL,
  `payment_reference` varchar(40) DEFAULT NULL,
  `payment_method` varchar(30) NOT NULL,
  `payment_amount` decimal(7,2) NOT NULL,
  `payment_status` varchar(20) NOT NULL DEFAULT 'Pending',
  `payment_paid_at` datetime DEFAULT NULL,
  `payment_created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- Original sample data only. No later customer testing records are seeded.
INSERT INTO `payments` (`payment_id`,`payment_order`,`payment_reference`,`payment_method`,`payment_amount`,`payment_status`,`payment_paid_at`,`payment_created_at`) VALUES
('20','3','FYP-SAMPLE-CASH-0003','Cash','41.25','Paid','2026-11-04 20:21:01','2026-11-04 20:21:01'),
('26','1','FYP-SAMPLE-CASH-0001','Cash','27.77','Paid','2026-05-20 00:00:00','2026-05-20 00:00:00'),
('27','2','FYP-SAMPLE-CANCEL-0002','Credit Card','24.70','Cancelled',NULL,'2026-05-21 00:00:00'),
('28','4','FYP-SAMPLE-WALLET-0004','Wallet','19.93','Paid','2026-05-22 00:00:00','2026-05-22 00:00:00'),
('29','5','FYP-SAMPLE-CARD-0005','Credit Card','34.24','Paid','2026-05-23 00:00:00','2026-05-23 00:00:00');


-- --------------------------------------------------------

--
-- Table structure for table `wallets`
-- New Wallet PINs are six-digit plain text; the legacy column name is retained.
--

CREATE TABLE `wallets` (
  `wallet_id` int(11) NOT NULL,
  `wallet_customer` int(11) NOT NULL,
  `wallet_pin` varchar(255) NOT NULL,
  `wallet_balance` decimal(10,2) NOT NULL DEFAULT 0.00,
  `wallet_created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `wallet_updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- Original sample data only. No later customer testing records are seeded.
INSERT INTO `wallets` (`wallet_id`,`wallet_customer`,`wallet_pin`,`wallet_balance`,`wallet_created_at`,`wallet_updated_at`) VALUES
('3','4','123456','0.00','2026-05-22 00:00:00','2026-05-22 00:00:00');


-- --------------------------------------------------------

--
-- Table structure for table `wallet_transactions`
--

CREATE TABLE `wallet_transactions` (
  `wallet_transaction_id` int(11) NOT NULL,
  `wallet_id` int(11) NOT NULL,
  `wallet_order` int(11) DEFAULT NULL,
  `wallet_transaction_type` varchar(20) NOT NULL,
  `wallet_transaction_amount` decimal(10,2) NOT NULL,
  `wallet_transaction_reference` varchar(64) NOT NULL,
  `wallet_transaction_status` varchar(20) NOT NULL,
  `wallet_request_key` char(64) NOT NULL,
  `wallet_transaction_created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- Original sample data only. No later customer testing records are seeded.
INSERT INTO `wallet_transactions` (`wallet_transaction_id`,`wallet_id`,`wallet_order`,`wallet_transaction_type`,`wallet_transaction_amount`,`wallet_transaction_reference`,`wallet_transaction_status`,`wallet_request_key`,`wallet_transaction_created_at`) VALUES
('6','3',NULL,'Top Up','19.93','FYP-SAMPLE-FUND-0004','Paid','43111b97b825f87b5329cd5e7418b39681f95c195836b1763337ec66e186ae9e','2026-05-22 00:00:00'),
('7','3','4','Payment','19.93','FYP-SAMPLE-WALLET-0004','Paid','d656bfa09b829bde66d48ea9ad3dcc078e6c19ba232af185b402d9b19564e46c','2026-05-22 00:00:00');


-- --------------------------------------------------------

--
-- Table structure for table `order_items`
--

CREATE TABLE `order_items` (
  `item_id` int(11) NOT NULL,
  `item_order` int(11) NOT NULL,
  `item_product` char(5) NOT NULL,
  `item_name` varchar(100) NOT NULL,
  `item_category` varchar(50) NOT NULL DEFAULT '',
  `item_price` decimal(5,2) NOT NULL,
  `item_qty` int(4) NOT NULL,
  `item_subtotal` decimal(7,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `order_items`
--

INSERT INTO `order_items` (`item_id`,`item_order`,`item_product`,`item_name`,`item_category`,`item_price`,`item_qty`,`item_subtotal`) VALUES
('1','1','P001','Original Recipe (1 pc)','Fried Chicken','7.90','2','15.80'),
('2','1','P011','Cheezy Wedges','Side Dishes','6.90','1','6.90'),
('3','1','P018','Sprite','Beverage','3.50','1','3.50'),
('4','2','P008','Zinger Burger','Burger','13.90','1','13.90'),
('5','2','P010','French Fries','Side Dishes','5.90','1','5.90'),
('6','2','P017','Coca-Cola','Beverage','3.50','1','3.50'),
('7','3','P005','Classic Burger','Burger','10.90','2','21.80'),
('8','3','P012','Onion Rings','Side Dishes','6.50','1','6.50'),
('9','3','P019','Orange Juice','Beverage','5.90','1','5.90'),
('10','4','P004','Nuggets (6 pcs)','Fried Chicken','9.90','1','9.90'),
('11','4','P011','Cheezy Wedges','Side Dishes','6.90','1','6.90'),
('12','4','P021','Mineral Water','Beverage','2.00','1','2.00'),
('13','5','P006','Beef Burger','Burger','12.90','2','25.80'),
('14','5','P020','Iced Latte','Beverage','6.50','1','6.50');

-- --------------------------------------------------------

--
-- Table structure for table `product`
--

CREATE TABLE `product` (
  `product_id` char(5) NOT NULL,
  `product_name` varchar(100) NOT NULL,
  `product_desc` varchar(255) NOT NULL DEFAULT '',
  `product_image` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL DEFAULT 'image/logo.jpg',
  `product_category` varchar(50) NOT NULL,
  `product_price` decimal(5,2) NOT NULL,
  `product_stock` int(4) NOT NULL,
  `product_status` varchar(20) NOT NULL,
  `display_order` int(10) UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `product`
--

INSERT INTO `product` (`product_id`,`product_name`,`product_desc`,`product_image`,`product_category`,`product_price`,`product_stock`,`product_status`,`display_order`) VALUES
('P001','Original Recipe (1 pc)','Our signature crispy fried chicken with the secret blend of 11 herbs and spices.','image/chicken-original.jpg','Fried Chicken',7.9,120,'Active',2),
('P002','Hot & Spicy (1 pc)','Fiery and flavourful chicken coated in a bold, spicy crust for those who love the heat.','image/chicken-hotspicy.jpg','Fried Chicken',8.5,100,'Active',1),
('P003','Crispy Tenders (3 pcs)','Tender strips of juicy chicken breast, lightly breaded and fried until perfectly crunchy.','image/chicken-tenders.jpg','Fried Chicken',11.9,80,'Active',4),
('P004','Nuggets (6 pcs)','Bite-sized golden nuggets that are great for sharing or as a tasty snack on the go.','image/chicken-nuggets.jpg','Fried Chicken',9.9,90,'Active',3),
('P005','Classic Burger','A timeless favourite with a soft bun, fresh lettuce, tomato and our special sauce.','image/burger-classic.jpg','Burger',10.9,75,'Active',6),
('P006','Beef Burger','A thick, char-grilled beef patty topped with melted cheese and crisp onions.','image/burger-beef.jpg','Burger',12.9,70,'Active',5),
('P007','Filet-O-Fish','A golden, crispy fish fillet with tartar sauce and cheese in a steamed bun.','image/burger-fish.jpg','Burger',11.5,60,'Active',7),
('P008','Zinger Burger','A spicy, crunchy chicken fillet layered with lettuce and creamy mayo.','image/burger-zinger.jpg','Burger',13.9,85,'Active',8),
('P009','Zinger Double Down','Our boldest burger with two spicy chicken fillets, bacon and cheese, no bun needed.','image/burger-zingerdouble.jpg','Burger',15.9,50,'Active',9),
('P010','French Fries','Golden, crispy fries lightly salted and served piping hot.','image/side-fries.jpg','Side Dishes',5.9,200,'Active',10),
('P011','Cheezy Wedges','Thick-cut potato wedges drizzled with warm, melty cheese sauce.','image/side-wedges.jpg','Side Dishes',6.9,150,'Active',11),
('P012','Onion Rings','Sweet onion rings in a crunchy, golden batter. Great for sharing.','image/side-onionrings.jpg','Side Dishes',6.5,120,'Active',12),
('P013','Corn Cup','Sweet buttered corn kernels served warm in a convenient cup.','image/side-corncup.jpg','Side Dishes',4.5,130,'Active',13),
('P014','Ice Cream Cone','Smooth, creamy vanilla soft-serve swirled in a crispy cone.','image/dessert-icecream.jpg','Dessert',3.9,110,'Active',14),
('P015','Chocolate Sundae','Creamy soft-serve topped with rich chocolate sauce in a cup.','image/dessert-sundae.jpg','Dessert',5.5,95,'Active',15),
('P016','Apple Pie','A warm, flaky pastry filled with sweet cinnamon apple goodness.','image/dessert-applepie.jpg','Dessert',4.9,0,'Out of Stock',16),
('P017','Coca-Cola','An ice-cold classic cola to go perfectly with any meal.','image/bev-coke.jpg','Beverage',3.5,300,'Active',17),
('P018','Sprite','A crisp, lemon-lime soda that is light and refreshing.','image/bev-sprite.jpg','Beverage',3.5,280,'Active',21),
('P019','Orange Juice','Freshly squeezed orange juice, full of natural sweetness.','image/bev-orangejuice.jpg','Beverage',5.9,90,'Active',20),
('P020','Iced Latte','Smooth espresso with chilled milk over ice for a cool pick-me-up.','image/bev-icedlatte.jpg','Beverage',6.5,85,'Active',18),
('P021','Mineral Water','Pure, refreshing bottled mineral water.','image/bev-water.jpg','Beverage',2.0,250,'Active',19);

-- --------------------------------------------------------

--
-- Table structure for table `redemption`
--

CREATE TABLE `redemption` (
  `redeem_id` int(11) NOT NULL,
  `redeem_customer` int(11) NOT NULL,
  `redeem_reward` varchar(100) NOT NULL,
  `redeem_product` char(5) DEFAULT NULL,
  `redeem_points` int(6) NOT NULL,
  `redeem_status` varchar(10) NOT NULL DEFAULT 'Cart',
  `redeem_date` date NOT NULL,
  `redeem_cart_position` bigint(20) UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Table structure for table `reward`
--

CREATE TABLE `reward` (
  `reward_id` char(5) NOT NULL,
  `reward_product` varchar(100) NOT NULL,
  `reward_desc` varchar(255) NOT NULL,
  `reward_points` int(6) NOT NULL,
  `product_id` char(5) NOT NULL,
  `reward_image` varchar(100) NOT NULL,
  `reward_status` varchar(10) NOT NULL,
  `reward_isDelete` int(1) NOT NULL DEFAULT 0,
  `display_order` int(10) UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `reward`
--

INSERT INTO `reward` (`reward_id`,`reward_product`,`reward_desc`,`reward_points`,`product_id`,`reward_image`,`reward_status`,`reward_isDelete`,`display_order`) VALUES
('R001','Mineral Water','Pure, refreshing bottled mineral water.',100,'P021','image/bev-water.jpg','Active',0,1),
('R002','Coca-Cola','An ice-cold classic cola to go perfectly with any meal.',150,'P017','image/bev-coke.jpg','Active',0,2),
('R003','Ice Cream Cone','Smooth, creamy vanilla soft-serve swirled in a crispy cone.',180,'P014','image/dessert-icecream.jpg','Active',0,3),
('R004','French Fries','Golden, crispy fries lightly salted and served piping hot.',220,'P010','image/side-fries.jpg','Active',0,4),
('R006','Cheezy Wedges','Thick-cut potato wedges drizzled with warm, melty cheese sauce.',300,'P011','image/side-wedges.jpg','Active',0,5),
('R007','Original Recipe (1 pc)','Our signature crispy fried chicken with the secret blend of 11 herbs and spices.',380,'P001','image/chicken-original.jpg','Active',0,6),
('R008','Classic Burger','A timeless favourite with a soft bun, fresh lettuce, tomato and our special sauce.',500,'P005','image/burger-classic.jpg','Active',0,7);

-- --------------------------------------------------------

--
-- Table structure for table `staff`
--

CREATE TABLE `staff` (
  `staff_id` char(5) NOT NULL,
  `staff_name` varchar(100) NOT NULL,
  `staff_role` varchar(20) NOT NULL,
  `staff_email` varchar(100) NOT NULL,
  `staff_phone` varchar(15) NOT NULL,
  `staff_password` varchar(50) NOT NULL,
  `staff_isDelete` int(1) NOT NULL DEFAULT 0,
  CONSTRAINT `chk_staff_role` CHECK (BINARY `staff_role` IN ('Super Admin','Admin'))
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `staff`
--

INSERT INTO `staff` (`staff_id`,`staff_name`,`staff_role`,`staff_email`,`staff_phone`,`staff_password`,`staff_isDelete`) VALUES
('S001','Andrew Tan Yong Ling','Super Admin','andrew@gmail.com','60123456789','admin123',0),
('S002','Siti Nurhaliza','Admin','siti@gmail.com','60129876543','admin123',0),
('S003','Raj Kumar','Admin','raj@gmail.com','60134567890','admin123',0),
('S004','Lim Wei Ming','Admin','lim@gmail.com','60145678901','admin123',0);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `cart`
--
ALTER TABLE `cart`
  ADD PRIMARY KEY (`cart_id`),
  ADD UNIQUE KEY `uq_cart_customer_product` (`cart_customer`,`cart_product`),
  ADD KEY `idx_cart_customer_position` (`cart_customer`,`cart_position`,`cart_id`);

--
-- Indexes for table `category`
--
ALTER TABLE `category`
  ADD PRIMARY KEY (`category_id`),
  ADD UNIQUE KEY `uq_category_name` (`category_name`);

--
-- Indexes for table `contact_msg`
--
ALTER TABLE `contact_msg`
  ADD PRIMARY KEY (`msg_id`);

--
-- Indexes for table `customer`
--
ALTER TABLE `customer`
  ADD PRIMARY KEY (`customer_id`),
  ADD UNIQUE KEY `uq_customer_email` (`customer_email`);

--
-- Indexes for table `password_reset`
--
ALTER TABLE `password_reset`
  ADD PRIMARY KEY (`reset_id`),
  ADD KEY `idx_password_reset_customer_active` (`customer_id`,`used_at`,`verified_at`,`expires_at`);

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`order_id`),
  ADD KEY `fk_orders_customer` (`order_customer`);

--
-- Indexes for table `payments`
--
ALTER TABLE `payments`
  ADD PRIMARY KEY (`payment_id`),
  ADD UNIQUE KEY `uq_payments_order` (`payment_order`),
  ADD UNIQUE KEY `uq_payments_reference` (`payment_reference`);

--
-- Indexes for table `wallets`
--
ALTER TABLE `wallets`
  ADD PRIMARY KEY (`wallet_id`),
  ADD UNIQUE KEY `uq_wallet_customer` (`wallet_customer`);

--
-- Indexes for table `wallet_transactions`
--
ALTER TABLE `wallet_transactions`
  ADD PRIMARY KEY (`wallet_transaction_id`),
  ADD UNIQUE KEY `uq_wallet_transaction_reference` (`wallet_transaction_reference`),
  ADD UNIQUE KEY `uq_wallet_request_key` (`wallet_request_key`),
  ADD UNIQUE KEY `uq_wallet_order` (`wallet_order`),
  ADD KEY `idx_wallet_transaction_history` (`wallet_id`,`wallet_transaction_created_at`);

--
-- Indexes for table `order_items`
--
ALTER TABLE `order_items`
  ADD PRIMARY KEY (`item_id`),
  ADD KEY `fk_orderitems_order` (`item_order`);

--
-- Indexes for table `product`
--
ALTER TABLE `product`
  ADD PRIMARY KEY (`product_id`),
  ADD KEY `fk_product_category` (`product_category`);

--
-- Indexes for table `redemption`
--
ALTER TABLE `redemption`
  ADD PRIMARY KEY (`redeem_id`),
  ADD KEY `fk_redeem_customer` (`redeem_customer`),
  ADD KEY `fk_redeem_product` (`redeem_product`),
  ADD KEY `idx_redemption_cart_order` (`redeem_customer`,`redeem_status`,`redeem_cart_position`,`redeem_id`);

--
-- Indexes for table `reward`
--
ALTER TABLE `reward`
  ADD PRIMARY KEY (`reward_id`),
  ADD KEY `fk_reward_product` (`product_id`);

--
-- Indexes for table `staff`
--
ALTER TABLE `staff`
  ADD PRIMARY KEY (`staff_id`),
  ADD UNIQUE KEY `uq_staff_email` (`staff_email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `cart`
--
ALTER TABLE `cart`
  MODIFY `cart_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `contact_msg`
--
ALTER TABLE `contact_msg`
  MODIFY `msg_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `customer`
--
ALTER TABLE `customer`
  MODIFY `customer_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `password_reset`
--
ALTER TABLE `password_reset`
  MODIFY `reset_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `order_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `payments`
--
ALTER TABLE `payments`
  MODIFY `payment_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=30;

--
-- AUTO_INCREMENT for table `wallets`
--
ALTER TABLE `wallets`
  MODIFY `wallet_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `wallet_transactions`
--
ALTER TABLE `wallet_transactions`
  MODIFY `wallet_transaction_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `order_items`
--
ALTER TABLE `order_items`
  MODIFY `item_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `redemption`
--
ALTER TABLE `redemption`
  MODIFY `redeem_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `fk_orders_customer` FOREIGN KEY (`order_customer`) REFERENCES `customer` (`customer_id`) ON UPDATE CASCADE;

--
-- Constraints for table `payments`
--
ALTER TABLE `payments`
  ADD CONSTRAINT `fk_payments_order` FOREIGN KEY (`payment_order`) REFERENCES `orders` (`order_id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `wallets`
--
ALTER TABLE `wallets`
  ADD CONSTRAINT `fk_wallet_customer` FOREIGN KEY (`wallet_customer`) REFERENCES `customer` (`customer_id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `wallet_transactions`
--
ALTER TABLE `wallet_transactions`
  ADD CONSTRAINT `fk_wallet_transaction_wallet` FOREIGN KEY (`wallet_id`) REFERENCES `wallets` (`wallet_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_wallet_transaction_order` FOREIGN KEY (`wallet_order`) REFERENCES `orders` (`order_id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `password_reset`
--
ALTER TABLE `password_reset`
  ADD CONSTRAINT `fk_password_reset_customer` FOREIGN KEY (`customer_id`) REFERENCES `customer` (`customer_id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `order_items`
--
ALTER TABLE `order_items`
  ADD CONSTRAINT `fk_orderitems_order` FOREIGN KEY (`item_order`) REFERENCES `orders` (`order_id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `product`
--
ALTER TABLE `product`
  ADD CONSTRAINT `fk_product_category` FOREIGN KEY (`product_category`) REFERENCES `category` (`category_name`) ON UPDATE CASCADE;

--
-- Constraints for table `redemption`
--
ALTER TABLE `redemption`
  ADD CONSTRAINT `fk_redeem_customer` FOREIGN KEY (`redeem_customer`) REFERENCES `customer` (`customer_id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_redeem_product_history` FOREIGN KEY (`redeem_product`) REFERENCES `product` (`product_id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `reward`
--
ALTER TABLE `reward`
  ADD CONSTRAINT `fk_reward_product` FOREIGN KEY (`product_id`) REFERENCES `product` (`product_id`) ON UPDATE CASCADE;
-- Preserve the category recorded when these seeded orders were placed.
UPDATE order_items oi INNER JOIN product p ON p.product_id=oi.item_product
SET oi.item_category=p.product_category WHERE oi.item_category='';
-- Formal order status vocabulary for the original sample orders.
ALTER TABLE `orders`
  ADD CONSTRAINT `chk_orders_payment_status` CHECK (BINARY `payment_status` IN ('Pending','Paid','Cancelled')),
  ADD CONSTRAINT `chk_orders_fulfilment_status` CHECK (BINARY `order_status` IN ('Preparing','Ready for Pickup','Out for Delivery','Completed','Cancelled')),
  ADD CONSTRAINT `chk_orders_cancelled_pair` CHECK ((`payment_status`='Cancelled') = (`order_status`='Cancelled'));
ALTER TABLE `payments`
  ADD CONSTRAINT `chk_payments_order_status` CHECK (BINARY `payment_status` IN ('Pending','Paid','Cancelled'));

ALTER TABLE `orders`
  ADD CONSTRAINT `chk_orders_pending_cash` CHECK (`payment_status`<>'Pending' OR `payment_method`='Cash'),
  ADD CONSTRAINT `chk_orders_cancelled_card` CHECK (`payment_status`<>'Cancelled' OR `payment_method`='Credit Card'),
  ADD CONSTRAINT `chk_orders_pickup_route` CHECK (`order_status`<>'Ready for Pickup' OR `order_delivery`='No'),
  ADD CONSTRAINT `chk_orders_delivery_route` CHECK (`order_status`<>'Out for Delivery' OR `order_delivery`='Yes');

CREATE TABLE IF NOT EXISTS product_review (
  review_id int(11) NOT NULL AUTO_INCREMENT,
  review_customer int(11) NOT NULL,
  review_product char(5) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  review_rating tinyint(3) unsigned NOT NULL,
  review_comment varchar(500) NOT NULL,
  review_created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (review_id),
  UNIQUE KEY uq_product_review_customer_product (review_customer,review_product),
  KEY idx_product_review_recent (review_product,review_created_at,review_id),
  CONSTRAINT chk_product_review_rating CHECK (review_rating BETWEEN 1 AND 5),
  CONSTRAINT fk_product_review_customer FOREIGN KEY (review_customer) REFERENCES customer (customer_id) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_product_review_product FOREIGN KEY (review_product) REFERENCES product (product_id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS order_confirmation_queue (
  order_id int(11) NOT NULL,
  payment_status enum('Pending','Paid') NOT NULL,
  state enum('Pending','Sending','Sent','Failed') NOT NULL DEFAULT 'Pending',
  attempts tinyint unsigned NOT NULL DEFAULT 0,
  available_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (order_id),
  KEY idx_order_confirmation_ready (state,available_at,order_id),
  CONSTRAINT fk_order_confirmation_order FOREIGN KEY (order_id) REFERENCES orders (order_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
