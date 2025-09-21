<?php
session_start();
require_once 'connect_pdo.php';

// Настройка отображения ошибок для разработки
error_reporting(E_ALL);
ini_set('display_errors', 1);

$show_success = false;
$error_message = '';
$order_id = null;
$total_order_price = 0;

try {
    // Проверка метода запроса
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header("Location: cart.php");
        exit();
    }

    // Проверка авторизации
    if (!isset($_SESSION['user_id'])) {
        throw new Exception("Для оформления заказа необходимо авторизоваться");
    }

    // Проверка корзины
    if (empty($_SESSION['cart'])) {
        throw new Exception("Ваша корзина пуста");
    }

    $user_id = $_SESSION['user_id'];

    // Начинаем транзакцию
    $pdo->beginTransaction();

    // 1. Создаем основной заказ
    $stmt_order = $pdo->prepare("
        INSERT INTO orders 
        (user_id, total_price, order_date) 
        VALUES (:user_id, 0, NOW())
    ");
    $stmt_order->execute([':user_id' => $user_id]);
    $order_id = $pdo->lastInsertId();

    // 2. Обрабатываем каждый товар в корзине
    foreach ($_SESSION['cart'] as $cart_key => $item) {
    // Разбираем ключ корзины
    $parts = explode('_', $cart_key);
    $product_id = $parts[1];
    $category = $parts[0];
    $size = count($parts) > 2 ? $parts[2] : null;
        
        // Получаем актуальные данные о товаре
        $stmt_product = $pdo->prepare("
            SELECT p.*, c.name as category_name 
            FROM products p
            JOIN categories c ON p.category = c.name
            WHERE p.id = :id
            FOR UPDATE
        ");
        $stmt_product->execute([':id' => $product_id]);
        $product = $stmt_product->fetch();

        if (!$product) {
            throw new Exception("Товар с ID {$product_id} не найден");
        }

        // Проверяем наличие
        if ($size) {
            // Для товаров с размером
            $stmt_size = $pdo->prepare("
                SELECT quantity 
                FROM product_sizes 
                WHERE product_id = :product_id AND size = :size
                FOR UPDATE
            ");
            $stmt_size->execute([
                ':product_id' => $product_id,
                ':size' => $size
            ]);
            $size_data = $stmt_size->fetch();

            if (!$size_data) {
                throw new Exception("Размер {$size} для товара '{$product['name']}' не найден");
            }

            if ($size_data['quantity'] < $item['quantity']) {
                throw new Exception("Товара '{$product['name']}' (размер {$size}) осталось только {$size_data['quantity']} шт.");
            }

            // Обновляем остатки размера
            $stmt_update_size = $pdo->prepare("
                UPDATE product_sizes 
                SET quantity = quantity - :qty 
                WHERE product_id = :product_id AND size = :size
            ");
            $stmt_update_size->execute([
                ':qty' => $item['quantity'],
                ':product_id' => $product_id,
                ':size' => $size
            ]);
        } else {
            // Для товаров без размера
            if ($product['quantity'] < $item['quantity']) {
                throw new Exception("Товара '{$product['name']}' осталось только {$product['quantity']} шт.");
            }

            // Обновляем остатки
            $stmt_update = $pdo->prepare("
                UPDATE products 
                SET quantity = quantity - :qty 
                WHERE id = :id
            ");
            $stmt_update->execute([
                ':qty' => $item['quantity'],
                ':id' => $product_id
            ]);
        }

        // Рассчитываем стоимость позиции
        $item_price = $product['price'] * $item['quantity'];
        $total_order_price += $item_price;

        // Добавляем позицию в заказ
        $stmt_item = $pdo->prepare("
            INSERT INTO order_items 
            (order_id, product_id, item_name, product_type, item_price, quantity, size) 
            VALUES (:order_id, :product_id, :item_name, :product_type, :item_price, :quantity, :size)
        ");
        $stmt_item->execute([
            ':order_id' => $order_id,
            ':product_id' => $product_id,
            ':item_name' => $product['name'],
            ':product_type' => $product['category_name'],
            ':item_price' => $product['price'],
            ':quantity' => $item['quantity'],
            ':size' => $size
        ]);
    }

    // 3. Обновляем общую сумму заказа
    $stmt_update_order = $pdo->prepare("
        UPDATE orders 
        SET total_price = :total_price 
        WHERE id = :order_id
    ");
    $stmt_update_order->execute([
        ':total_price' => $total_order_price,
        ':order_id' => $order_id
    ]);

    // Фиксируем транзакцию
    $pdo->commit();

    // Очищаем корзину
    unset($_SESSION['cart']);
    $show_success = true;

} catch (Exception $e) {
    // Откатываем транзакцию при ошибке
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    $error_message = $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Оформление заказа</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --success: #27AE60;
            --error: #EB5757;
            --primary: #2F80ED;
            --text: #333;
            --light: #f8f9fa;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Montserrat', sans-serif;
            background-color: #f5f5f5;
            color: var(--text);
            line-height: 1.6;
        }
        
        .container {
            max-width: 800px;
            margin: 50px auto;
            padding: 20px;
        }
        
        .order-card {
            background: white;
            border-radius: 16px;
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.08);
            overflow: hidden;
            transition: transform 0.3s ease;
        }
        
        .order-card:hover {
            transform: translateY(-5px);
        }
        
        .order-success {
            background: linear-gradient(135deg, #f0f9eb, #e8f5e9);
            border-left: 5px solid var(--success);
        }
        
        .order-error {
            background: linear-gradient(135deg, #fef0f0, #ffebee);
            border-left: 5px solid var(--error);
        }
        
        .order-empty {
            background: linear-gradient(135deg, #e3f2fd, #e1f5fe);
            border-left: 5px solid var(--primary);
        }
        
        .card-content {
            padding: 40px;
            text-align: center;
        }
        
        .icon {
            font-size: 64px;
            margin-bottom: 25px;
        }
        
        .success-icon {
            color: var(--success);
        }
        
        .error-icon {
            color: var(--error);
        }
        
        .empty-icon {
            color: var(--primary);
        }
        
        h1 {
            font-size: 2.2rem;
            margin-bottom: 15px;
            font-weight: 700;
        }
        
        h2 {
            font-size: 1.8rem;
            margin-bottom: 20px;
            font-weight: 600;
        }
        
        p {
            font-size: 1.1rem;
            margin-bottom: 10px;
            color: #555;
        }
        
        .highlight {
            font-size: 1.4rem;
            font-weight: 700;
            color: var(--text);
            margin: 15px 0;
            display: block;
        }
        
        .btn {
            display: inline-block;
            margin-top: 30px;
            padding: 14px 35px;
            background: var(--primary);
            color: white;
            text-decoration: none;
            border-radius: 50px;
            font-weight: 600;
            font-size: 1.1rem;
            transition: all 0.3s ease;
            border: none;
            cursor: pointer;
            box-shadow: 0 4px 15px rgba(47, 128, 237, 0.3);
        }
        
        .btn:hover {
            background: #256DC9;
            transform: translateY(-3px);
            box-shadow: 0 6px 20px rgba(47, 128, 237, 0.4);
        }
        
        .btn-success {
            background: var(--success);
            box-shadow: 0 4px 15px rgba(39, 174, 96, 0.3);
        }
        
        .btn-success:hover {
            background: #219653;
            box-shadow: 0 6px 20px rgba(39, 174, 96, 0.4);
        }
        
        .order-details {
            background: var(--light);
            border-radius: 12px;
            padding: 20px;
            margin: 25px 0;
            text-align: left;
        }
        
        .detail-item {
            display: flex;
            justify-content: space-between;
            padding: 12px 0;
            border-bottom: 1px solid #eee;
        }
        
        .detail-label {
            font-weight: 500;
            color: #666;
        }
        
        .detail-value {
            font-weight: 600;
            color: var(--text);
        }
        
        .order-number {
            font-size: 1.8rem;
            color: var(--primary);
            font-weight: 700;
            margin: 5px 0 15px;
        }
        
        @media (max-width: 768px) {
            .container {
                margin: 30px auto;
                padding: 15px;
            }
            
            .card-content {
                padding: 30px 20px;
            }
            
            h1 {
                font-size: 1.8rem;
            }
            
            h2 {
                font-size: 1.5rem;
            }
            
            .highlight {
                font-size: 1.2rem;
            }
        }
    </style>
</head>
<body>
<?php include('header.php'); ?>

    <div class="container">
        <?php if ($show_success): ?>
            <div class="order-card order-success">
                <div class="card-content">
                    <div class="icon success-icon">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <h1>Заказ успешно оформлен!</h1>
                    <p>Спасибо за ваш заказ. Мы уже начали его обработку.</p>
                    
                    <div class="order-details">
                        <h2>Детали заказа</h2>
                        <div class="detail-item">
                            <span class="detail-label">Номер заказа:</span>
                            <span class="order-number">#<?= htmlspecialchars($order_id) ?></span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-label">Дата оформления:</span>
                            <span class="detail-value"><?= date('d.m.Y H:i') ?></span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-label">Общая сумма:</span>
                            <span class="detail-value"><?= number_format($total_order_price, 0, ',', ' ') ?> руб.</span>
                        </div>
                    </div>
                    
                    <a href="index.php" class="btn btn-success">
                        <i class="fas fa-home"></i> Вернуться на главную
                    </a>
                </div>
            </div>

        <?php elseif (!empty($error_message)): ?>
            <div class="order-card order-error">
                <div class="card-content">
                    <div class="icon error-icon">
                        <i class="fas fa-exclamation-circle"></i>
                    </div>
                    <h2>Ошибка оформления заказа</h2>
                    <p class="highlight"><?= htmlspecialchars($error_message) ?></p>
                    <p>Пожалуйста, проверьте корзину и повторите попытку</p>
                    <a href="cart.php" class="btn">
                        <i class="fas fa-shopping-cart"></i> Вернуться в корзину
                    </a>
                </div>
            </div>

        <?php else: ?>
            <div class="order-card order-empty">
                <div class="card-content">
                    <div class="icon empty-icon">
                        <i class="fas fa-info-circle"></i>
                    </div>
                    <h2>Нет данных о заказе</h2>
                    <p>Возможно, сессия истекла или заказ уже был оформлен</p>
                    <a href="catalog.php" class="btn">
                        <i class="fas fa-shopping-bag"></i> Перейти к товарам
                    </a>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <?php include('footer.php'); ?>

</body>
</html>