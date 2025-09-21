<?php
session_start();
require_once 'connect_pdo.php';

$isAuthorized = isset($_SESSION['user_id']);
$user_id = $isAuthorized ? $_SESSION['user_id'] : null;

$_SESSION['cart'] = $_SESSION['cart'] ?? [];

// Обработка POST-запроса
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Обработка изменения количества
        if (isset($_POST['quantity'])) {
            foreach ($_POST['quantity'] as $cart_key => $quantity) {
                $quantity = max(0, intval($quantity));

                 // Обработка удаления товара
                    if (isset($_POST['remove_item'])) {
                        $item_to_remove = $_POST['remove_item'];
                        if (isset($_SESSION['cart'][$item_to_remove])) {
                            unset($_SESSION['cart'][$item_to_remove]);
                            $_SESSION['message'] = 'Товар удален из корзины';
                            header("Location: cart.php");
                            exit();
                        }
                    }
                
                if (isset($_SESSION['cart'][$cart_key])) {
                    // Удаление товара при нулевом количестве
                    if ($quantity <= 0) {
                        unset($_SESSION['cart'][$cart_key]);
                        continue;
                    }

                    // Разбираем ключ корзины
                    $parts = explode('_', $cart_key);
                    $product_id = $parts[1];
                    $category = $parts[0];
                    $size = count($parts) > 2 ? $parts[2] : null;

                    // Проверка остатков
                    if ($size) {
                        // Для товаров с размерами
                        $stmt = $pdo->prepare("
                            SELECT quantity 
                            FROM product_sizes 
                            WHERE product_id = ? AND size = ?
                            
                        ");
                        $stmt->execute([$product_id, $size]);
                        $product = $stmt->fetch();
                    } else {
                        // Для товаров без размеров
                        $stmt = $pdo->prepare("
                            SELECT quantity 
                            FROM products 
                            WHERE id = ? AND category = ?
                        ");
                        $stmt->execute([$product_id, $category]);
                        $product = $stmt->fetch();
                    }

                    if ($product) {
                        // Корректировка количества
                        $new_qty = min($quantity, $product['quantity']);
                        $_SESSION['cart'][$cart_key]['quantity'] = $new_qty;
                    } else {
                        unset($_SESSION['cart'][$cart_key]);
                    }
                }
            }
            $_SESSION['message'] = 'Корзина обновлена';
        }

        header("Location: cart.php");
        exit();
        
    } catch (Exception $e) {
        die("Ошибка: " . $e->getMessage());
    }
}

// Получение актуальных данных о товарах
$cartDetails = [];
$total = 0;

foreach ($_SESSION['cart'] as $cart_key => $item) {
    try {
        // Разбираем ключ корзины
        $parts = explode('_', $cart_key);
        $product_id = $parts[1];
        $category = $parts[0];
        $size = count($parts) > 2 ? $parts[2] : null;
        
        // Получаем информацию о товаре
        $stmt = $pdo->prepare("
            SELECT 
                p.*, 
                c.display_name as category_display_name,
                (SELECT image_url FROM product_images 
                 WHERE product_id = p.id 
                 ORDER BY id ASC 
                 LIMIT 1) as main_image
            FROM products p
            JOIN categories c ON p.category = c.name
            WHERE p.id = :id
        ");
        $stmt->execute([':id' => $product_id]);
        $product = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($product) {
            // Получаем доступное количество
            $max_quantity = 0;
            if ($size) {
                // Для товаров с размерами
                $stmt_size = $pdo->prepare("
                    SELECT quantity 
                    FROM product_sizes 
                    WHERE product_id = ? AND size = ?
                ");
                $stmt_size->execute([$product_id, $size]);
                $size_data = $stmt_size->fetch();
                $max_quantity = $size_data['quantity'] ?? 0;
            } else {
                // Для товаров без размеров
                $max_quantity = $product['quantity'];
            }

            // Автокоррекция количества
            $quantity = min($item['quantity'], $max_quantity);
            if ($quantity <= 0) {
                unset($_SESSION['cart'][$cart_key]);
                continue;
            }
            
            $cartDetails[$cart_key] = [
                'id' => $product['id'],
                'name' => $product['name'],
                'price' => $product['price'],
                'image' => $product['main_image'] ?? 'img/no-image.jpg', 
                'quantity' => $quantity,
                'max_quantity' => $max_quantity,
                'category' => $product['category_display_name'],
                'category_key' => $product['category'],
                'size' => $size
            ];
            
            // Добавляем к общей сумме
            $total += $product['price'] * $quantity;
        } else {
            unset($_SESSION['cart'][$cart_key]);
        }
    } catch (PDOException $e) {
        error_log("Ошибка получения данных: " . $e->getMessage());
    }
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Корзина</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;500;600;700&family=Montserrat:wght@300;400;500&display=swap" rel="stylesheet">
    <style>
        :root {
            --gold-primary: #D4AF37;
            --gold-dark: #B8860B;
            --gold-light: #F5E7C1;
            --blue-light: #E6F4FF;
            --blue-accent: #A7C7E7;
            --text-dark: #3A3A3A;
            --text-light: #5D5D5D;
            --white: #FFFFFF;
            --shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
            --transition: all 0.3s ease;
        }
        
        body {
            font-family: 'Montserrat', sans-serif;
            background: linear-gradient(to bottom, var(--blue-light), #f8f9fa);
            color: var(--text-dark);
            min-height: 100vh;
            margin: 0;
            padding: 0;
        }
        
        .container {
            max-width: 1200px;
            margin: 150px auto 50px;
            padding: 0 20px;
        }
        
        .page-title {
            font-family: 'Playfair Display', serif;
            font-weight: 600;
            color: var(--gold-dark);
            text-align: center;
            margin-bottom: 40px;
            position: relative;
            padding-bottom: 15px;
        }

        .remove-btn {
            background: transparent;
            border: none;
            color: #EB5757;
            font-size: 0.9rem;
            cursor: pointer;
            padding: 5px 10px;
            border-radius: 4px;
            margin-top: 10px;
            transition: var(--transition);
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }

        .remove-btn:hover {
            background: rgba(235, 87, 87, 0.1);
        }

        .remove-btn i {
            font-size: 0.9em;
        }
        .page-title:after {
            content: "";
            position: absolute;
            bottom: 0;
            left: 50%;
            transform: translateX(-50%);
            width: 80px;
            height: 3px;
            background: linear-gradient(to right, var(--gold-primary), var(--blue-accent));
            border-radius: 2px;
        }
        
        .cart-container {
            background: var(--white);
            border-radius: 12px;
            overflow: hidden;
            box-shadow: var(--shadow);
            border: 1px solid rgba(212, 175, 55, 0.15);
        }
        
        .cart-header {
            display: grid;
            grid-template-columns: 2fr 1fr 1fr 1fr;
            padding: 20px 30px;
            background: rgba(212, 175, 55, 0.08);
            border-bottom: 1px solid rgba(212, 175, 55, 0.1);
            font-weight: 600;
            color: var(--gold-dark);
            font-size: 1.05rem;
        }
        
        .cart-item {
            display: grid;
            grid-template-columns: 2fr 1fr 1fr 1fr;
            padding: 25px 30px;
            border-bottom: 1px solid rgba(212, 175, 55, 0.1);
            align-items: flex-start; /* Выравниваем по верхнему краю */
            transition: var(--transition);
            min-height: 200px; /* Минимальная высота для всех элементов */
        }
        
        .cart-item:hover {
            background: rgba(230, 244, 255, 0.2);
        }
        
        .item-info {
            display: flex;
            align-items: center;
        }
        
        .item-image-container {
            width: 180px;
            height: 180px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: white;
            border-radius: 10px;
            margin-right: 25px;
            overflow: hidden;
            flex-shrink: 0; 
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
            border: 1px solid rgba(212, 175, 55, 0.1);
        }
        
        .item-image {
            width: auto;
            max-width: 100%;
            height: auto;
            max-height: 180px;
            object-fit: contain;
            transition: transform 0.3s ease;
        }

        .cart-item:hover .item-image {
            transform: scale(1.05);
        }

        .cart-item:hover .item-image-container {
            transform: translateY(-5px);
            box-shadow: 0 6px 25px rgba(0, 0, 0, 0.12);
        }
        
        .item-details {
    flex-grow: 1;
    overflow: hidden; /* Скрываем избыточный текст */
}

        .item-details h3 {
            margin: 0 0 8px;
            font-family: 'Playfair Display', serif;
            font-size: 1.25rem;
            color: var(--text-dark);
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        
        .item-details p {
            margin: 5px 0;
            color: var(--text-light);
            font-size: 0.95rem;
        }
        
        .item-size {
            background: rgba(167, 199, 231, 0.3);
            padding: 5px 12px;
            border-radius: 20px;
            display: inline-block;
            font-size: 0.85rem;
            color: var(--gold-dark);
            font-weight: 500;
        }
        
        .item-price {
            font-weight: 600;
            color: var(--gold-dark);
            font-size: 1.15rem;
            text-align: center;
        }
        
        .quantity-control {
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .quantity-input {
            width: 70px;
            padding: 10px 12px;
            text-align: center;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 1rem;
            transition: var(--transition);
        }
        
        .quantity-input:focus {
            border-color: var(--gold-primary);
            box-shadow: 0 0 0 3px rgba(212, 175, 55, 0.2);
            outline: none;
        }
        
        .qty-btn {
            width: 36px;
            height: 36px;
            background: var(--white);
            border: 1px solid #ddd;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            font-size: 1.1rem;
            color: var(--gold-dark);
            transition: var(--transition);
        }
        
        .qty-btn:hover {
            background: var(--gold-light);
            border-color: var(--gold-primary);
        }
        
        .item-total {
            font-weight: 600;
            color: var(--gold-dark);
            font-size: 1.25rem;
            text-align: center;
        }
        
        .cart-footer {
            padding: 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: rgba(212, 175, 55, 0.05);
        }
        
        .cart-total {
            font-size: 1.5rem;
            font-weight: 600;
            color: var(--text-dark);
            font-family: 'Playfair Display', serif;
        }
        
        .cart-total span {
            color: var(--gold-dark);
        }
        
        .cart-actions {
            display: flex;
            gap: 15px;
        }
        
        .btn {
            padding: 14px 28px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            transition: var(--transition);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            font-weight: 600;
            font-size: 1rem;
            font-family: 'Montserrat', sans-serif;
        }
        
        .btn-clear {
            background: transparent;
            border: 1px solid #f8d7da;
            color: #721c24;
        }
        
        .btn-clear:hover {
            background: #f8d7da;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(235, 87, 87, 0.15);
        }
        
        .btn-order {
            background: linear-gradient(135deg, var(--gold-primary), var(--gold-dark));
            color: var(--white);
            box-shadow: 0 4px 15px rgba(180, 149, 48, 0.25);
        }
        
        .btn-order:hover {
            background: linear-gradient(135deg, var(--gold-dark), #9C6E0A);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(180, 149, 48, 0.35);
        }
        
        .btn-disabled {
            background: #ccc;
            cursor: not-allowed;
            box-shadow: none;
        }
        
        .btn-disabled:hover {
            background: #ccc;
            transform: none;
            box-shadow: none;
        }
        
        .login-prompt {
            text-align: center;
            margin-top: 25px;
            padding: 20px;
            background: rgba(255, 249, 230, 0.6);
            border-radius: 12px;
            border-left: 4px solid var(--gold-primary);
            font-size: 1.05rem;
        }
        
        .login-prompt a {
            color: var(--gold-dark);
            font-weight: 600;
            text-decoration: none;
            border-bottom: 1px dotted var(--gold-primary);
        }
        
        .login-prompt a:hover {
            color: var(--gold-primary);
            border-bottom-style: solid;
        }
        
        .cart-empty {
            text-align: center;
            padding: 60px 20px;
            background: var(--white);
            border-radius: 12px;
            box-shadow: var(--shadow);
            margin-top: 20px;
            border: 1px solid rgba(212, 175, 55, 0.15);
        }
        
        .empty-icon {
            font-size: 5rem;
            color: var(--gold-light);
            margin-bottom: 20px;
            opacity: 0.7;
        }
        
        .cart-empty h2 {
            font-family: 'Playfair Display', serif;
            color: var(--gold-dark);
            margin-bottom: 15px;
        }
        
        .cart-empty p {
            color: var(--text-light);
            max-width: 500px;
            margin: 0 auto 30px;
            line-height: 1.6;
            font-size: 1.05rem;
        }
        
        .browse-btn {
            display: inline-block;
            padding: 14px 35px;
            background: linear-gradient(135deg, var(--gold-primary), var(--gold-dark));
            color: var(--white);
            text-decoration: none;
            border-radius: 30px;
            font-weight: 600;
            transition: var(--transition);
            box-shadow: 0 4px 15px rgba(180, 149, 48, 0.25);
        }
        
        .browse-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 6px 20px rgba(180, 149, 48, 0.35);
            background: linear-gradient(135deg, var(--gold-dark), #9C6E0A);
        }
        
        .message {
            position: fixed;
            top: 20px;
            left: 50%;
            transform: translateX(-50%);
            padding: 15px 30px;
            border-radius: 10px;
            z-index: 1000;
            opacity: 0;
            animation: slideIn 0.4s forwards, fadeOut 0.4s 2.7s forwards;
            font-weight: 500;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.15);
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        @keyframes slideIn {
            from { top: -100px; opacity: 0; }
            to { top: 20px; opacity: 1; }
        }
        
        @keyframes fadeOut {
            from { opacity: 1; }
            to { opacity: 0; }
        }
        
        .success {
            background: var(--white);
            color: #27AE60;
            border: 1px solid #c3e6cb;
        }
        
        .error {
            background: var(--white);
            color: #EB5757;
            border: 1px solid #f5c6cb;
        }
        
        @media (max-width: 992px) {
            .cart-header {
                grid-template-columns: 3fr 1fr 1fr;
                padding: 15px 20px;
            }
            
            .cart-header div:nth-child(2) {
                display: none;
            }
            
            .cart-item {
                grid-template-columns: 3fr 1fr 1fr;
            }
            
            .item-price {
                display: none;
            }
        }
        
        @media (max-width: 768px) {
            .container {
                margin-top: 130px;
            }
            
            .cart-header {
                display: none;
            }
            
            .cart-item {
                grid-template-columns: 1fr;
                gap: 20px;
                padding: 20px;
            }
            
            .item-info {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .item-image-container {
                width: 100%;
                height: 200px;
                margin-right: 0;
                margin-bottom: 15px;
            }
            
            .item-image {
                max-height: 180px;
            }
            
            .cart-footer {
                flex-direction: column;
                gap: 25px;
                padding: 25px 20px;
            }
            
            .cart-actions {
                width: 100%;
                flex-direction: column;
            }
        }
    </style>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Обработка изменения количества
            document.querySelectorAll('.quantity-input').forEach(input => {
                input.addEventListener('change', function() {
                    this.closest('form').submit();
                });
            });
            
            // Обработка кнопок +/-
            document.querySelectorAll('.qty-btn').forEach(btn => {
                btn.addEventListener('click', function() {
                    const input = this.closest('.quantity-control').querySelector('.quantity-input');
                    let value = parseInt(input.value);
                    
                    if (this.classList.contains('plus')) {
                        value = Math.min(value + 1, parseInt(input.max));
                    } else {
                        value = Math.max(1, value - 1);
                    }
                    
                    input.value = value;
                    input.dispatchEvent(new Event('change'));
                });
            });
            
            // Скрытие сообщений через 3 секунды
            setTimeout(() => {
                document.querySelectorAll('.message').forEach(msg => {
                    msg.style.display = 'none';
                });
            }, 3000);
        });
    </script>
</head>
<body>
<?php include('header.php'); ?>

<div class="container">
    <h1 class="page-title">🛒 Ваша корзина</h1>
    
    <?php if (isset($_SESSION['message'])): ?>
        <div class="message success">
            <i class="fas fa-check-circle"></i> <?= $_SESSION['message'] ?>
        </div>
        <?php unset($_SESSION['message']); ?>
    <?php endif; ?>
    
    <?php if (empty($cartDetails)): ?>
        <div class="cart-empty">
            <i class="fas fa-shopping-basket empty-icon"></i>
            <h2>Ваша корзина пуста</h2>
            <p>Добавьте товары из каталога, чтобы продолжить покупки. Все выбранные вами товары будут отображаться здесь.</p>
            <a href="catalog.php" class="browse-btn">Перейти в каталог</a>
        </div>
    <?php else: ?>
        <div class="cart-container">
            <div class="cart-header">
                <div>Товар</div>
                <div>Цена</div>
                <div>Количество</div>
                <div>Сумма</div>
            </div>
            
            <?php foreach ($cartDetails as $cart_key => $item): ?>
                <form method="POST" action="cart.php" class="item-form">
                    <div class="cart-item">
                    <div class="item-info">
                        <div class="item-image-container">
                            <img src="<?= htmlspecialchars($item['image']) ?>" 
                                class="item-image"
                                alt="<?= htmlspecialchars($item['name']) ?>"
                                onerror="this.src='img/no-image.jpg'">
                        </div>
                        <div class="item-details">
                            <h3><?= htmlspecialchars($item['name']) ?></h3>
                            <p><?= htmlspecialchars($item['category']) ?></p>
                            <?php if ($item['size']): ?>
                                <span class="item-size">Размер: <?= htmlspecialchars($item['size']) ?></span>
                            <?php endif; ?>
                            <!-- Кнопка удаления -->
                            <button type="submit" 
                                    name="remove_item" 
                                    value="<?= $cart_key ?>" 
                                    class="remove-btn"
                                    onclick="return confirm('Удалить товар из корзины?')">
                                <i class="fas fa-times"></i> Удалить
                            </button>
                        </div>
                    </div>
                        
                        <div class="item-price">
                            <?= number_format($item['price'], 0, '', ' ') ?> ₽
                        </div>
                        
                        <div class="quantity-control">
                            <button type="button" class="qty-btn minus">-</button>
                            <input type="number" 
                                   name="quantity[<?= $cart_key ?>]" 
                                   value="<?= $item['quantity'] ?>" 
                                   min="1" 
                                   max="<?= $item['max_quantity'] ?>"
                                   class="quantity-input">
                            <button type="button" class="qty-btn plus">+</button>
                        </div>
                        
                        <div class="item-total">
                            <?= number_format($item['price'] * $item['quantity'], 0, '', ' ') ?> ₽
                        </div>
                    </div>
                </form>
            <?php endforeach; ?>
            
            <div class="cart-footer">
                <div class="cart-total">
                    Общая сумма: <span><?= number_format($total, 0, '', ' ') ?> ₽</span>
                </div>
                
                <div class="cart-actions">
                    <button type="button" 
                            onclick="if(confirm('Вы уверены, что хотите очистить корзину?')) { 
                                window.location.href = 'clear_cart.php'; 
                            }" 
                            class="btn btn-clear">
                        <i class="fas fa-trash"></i> Очистить корзину
                    </button>
                    
                    <?php if ($isAuthorized): ?>
                        <form action="order.php" method="POST">
                            <button type="submit" class="btn btn-order">
                                <i class="fas fa-check-circle"></i> Оформить заказ
                            </button>
                        </form>
                    <?php else: ?>
                        <button class="btn btn-disabled" disabled>
                            <i class="fas fa-lock"></i> Оформить заказ
                        </button>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <?php if (!$isAuthorized): ?>
            <div class="login-prompt">
                <p>Для оформления заказа необходимо <a href="vhod.php">войти в систему</a>. Если у вас нет аккаунта, вы можете <a href="register.php">зарегистрироваться</a>.</p>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>

<?php include('footer.php'); ?>
</body>
</html>