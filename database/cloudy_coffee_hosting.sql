-- Select an EMPTY database in phpMyAdmin before importing.
-- No CREATE DATABASE or USE statement; compatible with prefixed cPanel databases.
-- Cloudy Coffee Shop: clean local development database.

-- Import once into a new database. No original user data or orders included.




CREATE TABLE `users` (
  `user_id` int(10) UNSIGNED NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(255) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `users`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `email` (`email`);

ALTER TABLE `users`
  MODIFY `user_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

CREATE TABLE `products` (
  `product_id` int(10) UNSIGNED NOT NULL,
  `product_name` varchar(150) NOT NULL,
  `description` text DEFAULT NULL,
  `price` decimal(10,2) NOT NULL,
  `image_name` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `products`
  ADD PRIMARY KEY (`product_id`);

ALTER TABLE `products`
  MODIFY `product_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

CREATE TABLE `login_attempts` (
  `attempt_id` bigint(20) UNSIGNED NOT NULL,
  `ip_address` varchar(45) NOT NULL,
  `attempted_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `login_attempts`
  ADD PRIMARY KEY (`attempt_id`),
  ADD KEY `idx_ip_time` (`ip_address`,`attempted_at`);

ALTER TABLE `login_attempts`
  MODIFY `attempt_id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

CREATE TABLE `orders` (
  `order_id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `product_id` int(10) UNSIGNED NOT NULL,
  `quantity` int(10) UNSIGNED NOT NULL DEFAULT 1,
  `ordered_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `orders`
  ADD PRIMARY KEY (`order_id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `product_id` (`product_id`);

ALTER TABLE `orders`
  MODIFY `order_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

ALTER TABLE `orders`
  ADD CONSTRAINT `orders_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `orders_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`) ON DELETE CASCADE;

INSERT INTO `products` (`product_name`, `description`, `price`, `image_name`) VALUES
('Espresso', 'Rich, concentrated espresso.', 2.99, 'espresso.webp'),
('Americano', 'Espresso with hot water.', 3.49, 'americano.webp'),
('Cappuccino', 'Espresso with steamed milk and foam.', 4.49, 'cappuccino.webp'),
('Vanilla Latte', 'Espresso, steamed milk and vanilla.', 4.99, 'vanilla-latte.webp'),
('Caramel Macchiato', 'Espresso, milk and caramel.', 5.49, 'caramel-macchiato.webp'),
('Iced Coffee', 'Chilled coffee served over ice.', 3.99, 'iced-coffee.webp'),
('Mocha', 'Espresso with milk and chocolate.', 4.99, 'mocha.webp'),
('Strawberry Frappe', 'Blended strawberry drink.', 5.99, 'strawberry-frappe.webp'),
('Chocolate Brownie', 'Rich chocolate brownie.', 3.49, 'brownie.webp'),
('Butter Croissant', 'Flaky butter croissant.', 2.99, 'croissant.webp'),
('Blueberry Muffin', 'Muffin with blueberries.', 3.49, 'muffin.webp'),
('Chocolate Chip Cookie', 'Cookie with chocolate chips.', 2.49, 'cookie.webp');
