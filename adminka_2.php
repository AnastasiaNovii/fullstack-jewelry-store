<?php
session_start();

// Подключение к базе данных через PDO
require 'connect_pdo.php';

// Обработка удаления заказа
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_order'])) {
    $order_id = intval($_POST['order_id']);
    
    // Начало транзакции
    $pdo->beginTransaction();
    
    try {
        // 1. Получаем информацию о товарах в заказе
        $query = "SELECT product_type, product_id, quantity, size 
                 FROM order_items 
                 WHERE order_id = :order_id";
        $stmt = $pdo->prepare($query);
        $stmt->bindParam(':order_id', $order_id, PDO::PARAM_INT);
        $stmt->execute();
        
        $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // 2. Восстанавливаем количество товаров
        foreach ($items as $item) {
            $category = $item['product_type'];
            $product_id = intval($item['product_id']);
            $quantity = intval($item['quantity']);
            $size = $item['size'];
            
            // Для товаров с размерами (например, кольца, браслеты)
            if (!empty($size)) {
                $query = "UPDATE product_sizes 
                         SET quantity = quantity + :quantity 
                         WHERE product_id = :product_id 
                         AND size = :size";
                
                $stmt = $pdo->prepare($query);
                $stmt->bindParam(':quantity', $quantity, PDO::PARAM_INT);
                $stmt->bindParam(':product_id', $product_id, PDO::PARAM_INT);
                $stmt->bindParam(':size', $size, PDO::PARAM_STR);
                $stmt->execute();
            }
            
            // Обновляем общее количество товара (если используется)
            $query = "UPDATE products 
                     SET quantity = quantity + :quantity 
                     WHERE id = :product_id";
            
            $stmt = $pdo->prepare($query);
            $stmt->bindParam(':quantity', $quantity, PDO::PARAM_INT);
            $stmt->bindParam(':product_id', $product_id, PDO::PARAM_INT);
            $stmt->execute();
        }
        
        // 3. Удаляем связанные записи
        $query = "DELETE FROM order_items WHERE order_id = :order_id";
        $stmt = $pdo->prepare($query);
        $stmt->bindParam(':order_id', $order_id, PDO::PARAM_INT);
        $stmt->execute();
        
        // 4. Удаляем основной заказ
        $query = "DELETE FROM orders WHERE id = :order_id";
        $stmt = $pdo->prepare($query);
        $stmt->bindParam(':order_id', $order_id, PDO::PARAM_INT);
        $stmt->execute();
        
        // Фиксируем транзакцию
        $pdo->commit();
        
        $_SESSION['message'] = "Заказ #$order_id успешно удален. Количество товаров восстановлено.";
        
    } catch (PDOException $e) {
        // Откатываем транзакцию при ошибке
        $pdo->rollBack();
        $_SESSION['error'] = "Ошибка: " . $e->getMessage();
    }
    
    header("Location: " . $_SERVER['PHP_SELF']);
    exit();
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Управление заказами</title>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-color: #4a6fa5;
            --secondary-color: #166088;
            --accent-color: #4fc3f7;
            --danger-color: #e74c3c;
            --success-color: #2ecc71;
            --light-color: #f8f9fa;
            --dark-color: #343a40;
            --border-color: #dee2e6;
        }
        
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }
        
        body {
            font-family: 'Montserrat', sans-serif;
            line-height: 1.6;
            color: #333;
            background-color: #f5f7fa;
        }
        
        .cont {
            display: flex;
            justify-content: center;
            gap: 20px;
            padding: 20px;
            background-color: var(--light-color);
            margin-bottom: 30px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        
        .cont h1 {
            font-size: 1.5rem;
            color: var(--secondary-color);
            padding: 10px 20px;
            border-radius: 5px;
            transition: all 0.3s;
        }
        
        .cont h1:hover {
            background-color: var(--primary-color);
            color: white;
            transform: translateY(-2px);
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto 30px;
            padding: 25px;
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        h2 {
            color: var(--secondary-color);
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid var(--border-color);
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        
        th, td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid var(--border-color);
        }
        
        th {
            background-color: var(--primary-color);
            color: white;
            font-weight: 500;
        }
        
        tr:nth-child(even) {
            background-color: var(--light-color);
        }
        
        tr:hover {
            background-color: rgba(79, 195, 247, 0.1);
        }
        
        button {
            display: inline-block;
            padding: 8px 15px;
            background-color: var(--danger-color);
            color: white;
            border: none;
            border-radius: 4px;
            font-family: 'Montserrat', sans-serif;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        button:hover {
            background-color: #c0392b;
            transform: translateY(-2px);
        }
        
        .message {
            padding: 15px;
            margin-bottom: 20px;
            background-color: var(--success-color);
            color: white;
            border-radius: 4px;
        }
        
        .error {
            padding: 15px;
            margin-bottom: 20px;
            background-color: var(--danger-color);
            color: white;
            border-radius: 4px;
        }
        @media (max-width: 1024px) {
        .cont {
            margin-top: 75px;
            text-align: center;
            }
        }
        /* Адаптивность */
        @media (max-width: 768px) {
            .cont {
                flex-direction: column;
                align-items: center;
            }
            
            .container {
                padding: 15px;
            }
            
            table {
                display: block;
                overflow-x: auto;
            }
        }
    </style>
</head>
<body>
<?php include('header.php'); ?>

<div class="cont">
    <a href="adminka_1.php"><h1>Управление товарами</h1></a>
    <a href="adminka_3.php"><h1>Управление аккаунтами</h1></a>
    <a href="admin_reviews.php"><h1>Управление отзывами</h1></a>
</div>

<div class="container">
    <?php
    // Вывод сообщений об успехе или ошибке
    if (isset($_SESSION['message'])) {
        echo '<div class="message">' . $_SESSION['message'] . '</div>';
        unset($_SESSION['message']);
    }
    if (isset($_SESSION['error'])) {
        echo '<div class="error">' . $_SESSION['error'] . '</div>';
        unset($_SESSION['error']);
    }
    ?>

    <h2>Список заказов</h2>
    <table>
        <thead>
            <tr>
                <th>ID Заказа</th>
                <th>Название товара</th>
                <th>Количество</th>
                <th>Размер</th>
                <th>Цена за единицу</th>
                <th>Общая сумма</th>
                <th>Email</th>
                <th>Действия</th>
            </tr>
        </thead>
        <tbody>
            <?php
            try {
                $sql = "
                    SELECT
                        orders.id AS order_id,
                        orders.user_id,
                        orders.total_price AS order_total,
                        orders.order_date,
                        order_items.id AS item_id,
                        order_items.item_name AS product_name,
                        order_items.quantity,
                        order_items.item_price,
                        order_items.size,
                        users.email
                    FROM orders
                    JOIN order_items ON orders.id = order_items.order_id
                    JOIN users ON orders.user_id = users.id
                    ORDER BY orders.id DESC
                ";

                $stmt = $pdo->query($sql);
                $orders = [];
                
                // Группируем товары по заказам
                while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                    $order_id = $row['order_id'];
                    if (!isset($orders[$order_id])) {
                        $orders[$order_id] = [
                            'order_id' => $order_id,
                            'user_id' => $row['user_id'],
                            'order_total' => $row['order_total'],
                            'order_date' => $row['order_date'],
                            'email' => $row['email'],
                            'items' => []
                        ];
                    }
                    $orders[$order_id]['items'][] = [
                        'item_id' => $row['item_id'],
                        'product_name' => $row['product_name'],
                        'quantity' => $row['quantity'],
                        'item_price' => $row['item_price'],
                        'size' => $row['size']
                    ];
                }

                if (count($orders) > 0) {
                    foreach ($orders as $order) {
                        $row_count = count($order['items']);
                        $row_printed = false;
                        
                        foreach ($order['items'] as $index => $item) {
                            echo "<tr>";
                            
                            if (!$row_printed) {
                                // Первая строка заказа - выводим общую информацию
                                echo "<td rowspan='{$row_count}'>#{$order['order_id']}</td>";
                                $row_printed = true;
                            }
                            
                            echo "<td>{$item['product_name']}</td>
                                  <td>{$item['quantity']}</td>
                                  <td>" . ($item['size'] ? $item['size'] : '-') . "</td>
                                  <td>{$item['item_price']} ₽</td>";
                            
                            if ($index === 0) {
                                // Только для первого элемента заказа выводим общие данные
                                echo "<td rowspan='{$row_count}'>{$order['order_total']} ₽</td>
                                      <td rowspan='{$row_count}'>{$order['email']}</td>
                                      <td rowspan='{$row_count}'>
                                        <form method='POST' action='' onsubmit='return confirm(\"Вы уверены, что хотите удалить этот заказ?\");'>
                                            <input type='hidden' name='order_id' value='{$order['order_id']}'>
                                            <button type='submit' name='delete_order'>Удалить</button>
                                        </form>
                                      </td>";
                            }
                            
                            echo "</tr>";
                        }
                    }
                } else {
                    echo "<tr><td colspan='8'>Нет заказов</td></tr>";
                }
            } catch (PDOException $e) {
                echo "<tr><td colspan='8'>Ошибка при получении данных: " . $e->getMessage() . "</td></tr>";
            }
            ?>
        </tbody>
    </table>
</div>

<?php include('footer.php'); ?>


</body>
</html>