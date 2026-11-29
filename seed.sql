USE restaurant_order_management;

INSERT INTO users (username, email, password_hash, role) VALUES
('manager', 'manager@example.com', '$2y$10$.6P3GImyxuB3glzoVTw/CugmdDjog36o7t3LpUg1KKXOR05P9zJ4.', 'manager'),
('waiter', 'waiter@example.com', '$2y$10$y00jvuapX4dkLVf5qgxxd.ZKewrU8GpAtUU5tSe4OX9qn8TB2316q', 'waiter')
ON DUPLICATE KEY UPDATE username = VALUES(username);

INSERT INTO menu_items (name, category, price, available) VALUES
('Garden Salad', 'Starters', 6.50, 1),
('Grilled Chicken', 'Mains', 15.00, 1),
('Vegetable Curry', 'Mains', 12.50, 1),
('Chocolate Cake', 'Desserts', 5.00, 1),
('Fresh Lemonade', 'Drinks', 3.25, 1);

INSERT INTO `tables` (table_number, capacity, status) VALUES
('T1', 2, 'available'),
('T2', 4, 'available'),
('T3', 6, 'reserved');

INSERT INTO `orders` (table_id, waiter_user_id, order_time, status, total_amount)
SELECT t.table_id, u.user_id, NOW(), 'preparing', 21.50
FROM `tables` t
JOIN users u ON u.username = 'waiter'
WHERE t.table_number = 'T2'
  AND NOT EXISTS (
      SELECT 1 FROM `orders` o
      WHERE o.table_id = t.table_id AND o.waiter_user_id = u.user_id
  );
