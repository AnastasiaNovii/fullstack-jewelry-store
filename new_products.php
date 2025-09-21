<?php
session_start();
require_once 'connect_pdo.php';

// Обработка добавления в корзину
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['item_id'])) {
    if (!isset($_SESSION['user_id'])) {
        $_SESSION['redirect_url'] = $_SERVER['REQUEST_URI'];
        header("Location: vhod.php");
        exit();
    }

    $item_id = filter_input(INPUT_POST, 'item_id', FILTER_SANITIZE_NUMBER_INT);
    
    $stmt_product = $pdo->prepare("
        SELECT p.*, c.name as category_name
        FROM products p
        LEFT JOIN categories c ON p.category = c.name
        WHERE p.id = ?
    ");
    $stmt_product->execute([$item_id]);
    
    if ($product = $stmt_product->fetch()) {
        // Перенаправление для товаров с размерами
        if (in_array($product['category_name'], ['rings', 'bracelets'])) {
            $_SESSION['error_message'] = 'Для этого товара необходимо выбрать размер';
            header("Location: product.php?id=" . $item_id);
            exit();
        }
        
        // Определяем доступное количество
        $available_quantity = (int)($product['quantity'] ?? 0);
        
        if ($available_quantity < 1) {
            $_SESSION['error_message'] = 'Товар закончился';
            header("Location: " . $_SERVER['HTTP_REFERER']);
            exit();
        }
        
        $cart_key = $product['category_name'] . '_' . $item_id;
        $current_qty = $_SESSION['cart'][$cart_key]['quantity'] ?? 0;
        
        if (($current_qty + 1) > $available_quantity) {
            $_SESSION['error_message'] = 'Превышено доступное количество';
            header("Location: " . $_SERVER['HTTP_REFERER']);
            exit();
        }
        
        $_SESSION['cart'][$cart_key] = [
            'id' => $item_id,
            'name' => $product['name'],
            'price' => $product['price'],
            'quantity' => ($current_qty + 1),
            'category' => $product['category_name'],
            'max_quantity' => $available_quantity
        ];
        
        $_SESSION['added_to_cart'] = true;
        header("Location: " . $_SERVER['HTTP_REFERER']);
        exit();
    }
}

// Получаем все новые товары с их первым изображением и информацией о наличии
$query = "
    SELECT 
        c.display_name AS category_display,
        c.name AS category_name,
        p.id, 
        p.name, 
        p.price,
        p.quantity,
        (SELECT image_url 
         FROM product_images 
         WHERE product_id = p.id 
         ORDER BY id ASC 
         LIMIT 1) AS main_image,
        CASE 
            WHEN p.category IN ('rings', 'bracelets') THEN 
                EXISTS (SELECT 1 FROM product_sizes WHERE product_id = p.id AND quantity > 0)
            ELSE p.quantity > 0
        END as in_stock,
        (SELECT COUNT(*) FROM favorites f 
         WHERE f.item_id = p.id AND f.user_id = ?) as is_favorited
    FROM products p
    JOIN categories c ON p.category = c.name
    WHERE p.is_new = 1
    ORDER BY p.category
";

$user_id = $_SESSION['user_id'] ?? 0;
$stmt = $pdo->prepare($query);
$stmt->execute([$user_id]);
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Новинки</title>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --gold: #D4AF37;
            --dark-gold: #B79530;
            --light-bg: #FFF9E6;
        }
        
        body {
            font-family: 'Montserrat', sans-serif;
            background-color: #f9f9f9;
            margin: 0;
            padding: 0;
        }
        
        .new-header {
            padding: 25px 5% 30px;
            text-align: center;
            background: var(--light-bg);
            border-bottom: 1px solid rgba(212, 175, 55, 0.15);
        }

        .new-header h1 {
            font-weight: 600;
            font-size: 2.2rem;
            color: var(--dark-gold);
            text-align: center;
        }

        .new-header p {
            font-size: 1.2rem;
            color: var(--dark-gold);
            text-align: center;
        }
        
        
        .product-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 30px;
            padding: 40px 5%;
            max-width: 1400px;
            margin: 0 auto;
        }
        
        .product-card {
            background: #fff;
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
            transition: transform 0.3s;
            position: relative;
            display: flex;
            flex-direction: column;
        }
        
        .product-card:hover {
            transform: translateY(-5px);
        }
        
        .new-badge {
            position: absolute;
            top: 15px;
            left: 15px;
            background: linear-gradient(135deg, var(--gold), var(--dark-gold));
            color: white;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 500;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            z-index: 1;
        }
        
        .product-image {
            width: 100%;
            height: 240px;
            object-fit: contain;
            background: #fff;
            border-radius: 8px;
            margin-bottom: 15px;
        }
        
        .product-info {
            flex-grow: 1;
            display: flex;
            flex-direction: column;
        }
        
        .product-card h3 {
            font-size: 1.1rem;
            color: #333;
            margin: 0 0 10px;
            min-height: 50px;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        
        .price {
            font-weight: 600;
            color: #2c2c2c;
            font-size: 1.1rem;
            margin-top: auto;
        }
        
        .category {
            font-size: 0.9rem;
            color: var(--dark-gold);
            background: rgba(212, 175, 55, 0.1);
            padding: 4px 10px;
            border-radius: 20px;
            display: inline-block;
            width: fit-content;
            margin-top: 10px;
        }
        
        /* Стили для кнопок */
        .product-link {
            text-decoration: none;
            color: inherit;
            display: block;
        }
        
        .actions-wrapper {
            display: flex;
            gap: 12px;
            align-items: center;
            margin-top: 15px;
        }
        
        .heart-button {
            background: rgba(212, 175, 55, 0.1);
            border: none;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            cursor: pointer;
            color: #999;
            transition: all 0.3s ease;
            flex-shrink: 0;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .heart-button.active,
        .heart-button:hover {
            color: var(--dark-gold);
            background: rgba(212, 175, 55, 0.2);
        }
        
        .add-to-cart {
            font-family: 'Montserrat', sans-serif;
            flex-grow: 1;
            background: linear-gradient(135deg, var(--gold), var(--dark-gold));
            color: white;
            border: none;
            border-radius: 30px;
            cursor: pointer;
            font-weight: 500;
            transition: transform 0.3s ease;
            flex: 1;
            padding: 12px;
            font-size: 0.95rem;
        }
        
        .add-to-cart:hover {
            transform: scale(1.02);
            box-shadow: 0 4px 15px rgba(212, 175, 55, 0.3);
        }
        
        .out-of-stock {
            text-align: center;
            color: #dc3545;
            font-weight: 500;
            padding: 10px;
            border: 1px solid #ffe3e6;
            border-radius: 6px;
            background: #fff5f6;
            margin-top: 15px;
        }
    @media (max-width: 1024px) {
        .new-header {
            padding-top: 90px;
        }
    }
    @media (max-width: 408px) {
        .new-header {
            padding-top: 120px;
        }
    }
    </style>
</head>
<body>
    <?php include 'header.php'; ?>
    
    <div class="new-header">
        <h1>Новые поступления</h1>
        <p>Самые свежие добавления в нашу коллекцию</p>
    </div>
    
    <div class="product-grid">
        <?php if (empty($products)): ?>
            <p style="grid-column: 1 / -1; text-align: center; padding: 40px;">
                Новые товары пока отсутствуют
            </p>
        <?php else: ?>
            <?php foreach($products as $row): 
                // Формируем ссылку на карточку товара
                $product_link = "product.php?id=" . $row['id'];
            ?>
            <div class="product-card">
                <span class="new-badge">new</span>
                
                <!-- Обёртка для основного контента (ссылка) -->
                <a href="<?= $product_link ?>" class="product-link">
                    <img 
                        src="<?= htmlspecialchars($row['main_image']) ?? 'img/no-image.jpg' ?>" 
                        alt="<?= htmlspecialchars($row['name']) ?>" 
                        class="product-image"
                        onerror="this.src='img/no-image.jpg'"
                    >
                    
                    <div class="product-info">
                        <h3><?= htmlspecialchars($row['name']) ?></h3>
                        <div class="price"><?= number_format($row['price'], 0, ',', ' ') ?> руб.</div>
                        <span class="category"><?= htmlspecialchars($row['category_display']) ?></span>
                    </div>
                </a>
                
                <!-- Кнопки действий -->
                <?php if ($row['in_stock']): ?>
                    <div class="actions-wrapper">
                        <!-- Кнопка "Избранное" -->
                        <form method="POST" action="favorites.php">
                            <input type="hidden" name="item_id" value="<?= $row['id'] ?>">
                            <button type="submit" class="heart-button <?= $row['is_favorited'] ? 'active' : '' ?>">
                                <i class="fas fa-heart"></i>
                            </button>
                        </form>
                        
                        <!-- Кнопка "Корзина" -->
                        <form method="POST">
                            <input type="hidden" name="item_id" value="<?= $row['id'] ?>">
                            <button type="submit" class="add-to-cart">
                                <i class="fas fa-shopping-cart"></i> В корзину
                            </button>
                        </form>
                    </div>
                <?php else: ?>
                    <p class="out-of-stock">Нет в наличии</p>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
    
    <?php include 'footer.php'; ?>
</body>
</html>