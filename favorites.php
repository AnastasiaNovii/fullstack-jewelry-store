<?php
session_start();
require_once 'connect_pdo.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: vhod.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Обработчик для корзины с учетом размеров
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_to_cart'])) {
    $item_id = filter_input(INPUT_POST, 'item_id', FILTER_SANITIZE_NUMBER_INT);
    $quantity = filter_input(INPUT_POST, 'quantity', FILTER_SANITIZE_NUMBER_INT);
    $selected_size = $_POST['selected_size'] ?? null;
    
    try {
        // Получаем данные товара
        $stmt_product = $pdo->prepare("
            SELECT p.*, 
                   (SELECT SUM(quantity) FROM product_sizes WHERE product_id = p.id) as total_quantity
            FROM products p
            WHERE p.id = ?
        ");
        $stmt_product->execute([$item_id]);
        $product = $stmt_product->fetch();
        
        if (!$product) {
            throw new Exception("Товар не найден");
        }
        
        // Для товаров с размерами
        if (in_array($product['category'], ['rings', 'bracelets'])) {
            if (empty($selected_size)) {
                throw new Exception("Пожалуйста, выберите размер");
            }
            
            // Проверяем доступность выбранного размера
            $size_stmt = $pdo->prepare("SELECT quantity FROM product_sizes WHERE product_id = ? AND size = ?");
            $size_stmt->execute([$item_id, $selected_size]);
            $size_data = $size_stmt->fetch();
            
            if (!$size_data || $size_data['quantity'] < 1) {
                throw new Exception("Выбранный размер недоступен");
            }
            
            // Формируем уникальный ключ корзины с размером
            $cart_key = $product['category'] . '_' . $item_id . '_' . $selected_size;
            
            // Проверяем количество в корзине
            $current_qty = $_SESSION['cart'][$cart_key]['quantity'] ?? 0;
            if (($current_qty + $quantity) > $size_data['quantity']) {
                throw new Exception("Превышено доступное количество для выбранного размера");
            }
            
            // Добавляем в корзину
            $_SESSION['cart'][$cart_key] = [
                'id' => $item_id,
                'name' => $product['name'],
                'price' => $product['price'],
                'quantity' => $quantity,
                'category' => $product['category'],
                'size' => $selected_size,
                'max_quantity' => $size_data['quantity']
            ];
        } 
        // Для товаров без размеров
        else {
            // Проверяем общее количество
            if ($product['quantity'] < 1) {
                throw new Exception("Товар закончился");
            }
            
            $cart_key = $product['category'] . '_' . $item_id;
            $current_qty = $_SESSION['cart'][$cart_key]['quantity'] ?? 0;
            
            if (($current_qty + $quantity) > $product['quantity']) {
                throw new Exception("Превышено доступное количество");
            }
            
            // Добавляем в корзину
            $_SESSION['cart'][$cart_key] = [
                'id' => $item_id,
                'name' => $product['name'],
                'price' => $product['price'],
                'quantity' => $quantity,
                'category' => $product['category'],
                'max_quantity' => $product['quantity']
            ];
        }
        
        // Удаляем из избранного
        $stmt_remove = $pdo->prepare("DELETE FROM favorites WHERE user_id = ? AND item_id = ?");
        $stmt_remove->execute([$user_id, $item_id]);
        
        $_SESSION['message'] = 'Товар успешно добавлен в корзину!';
    } catch (Exception $e) {
        $_SESSION['error'] = 'Ошибка: ' . $e->getMessage();
    }
    
    header("Location: favorites.php");
    exit();
}

// Обработка добавления/удаления из избранного
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['item_id'])) {
    $item_id = filter_input(INPUT_POST, 'item_id', FILTER_SANITIZE_NUMBER_INT);
    $action = $_POST['action'] ?? 'add';

    try {
        if ($action === 'remove') {
            // Удаление из избранного
            $stmt = $pdo->prepare("DELETE FROM favorites WHERE user_id = ? AND item_id = ?");
            $stmt->execute([$user_id, $item_id]);
            $_SESSION['message'] = 'Товар удален из избранного';
        } else {
            // Получаем актуальные данные товара
            $stmt_product = $pdo->prepare("
            SELECT p.*, c.display_name as category_display, 
                       (SELECT image_url FROM product_images 
                        WHERE product_id = p.id 
                        ORDER BY id ASC 
                        LIMIT 1) as main_image
                FROM products p
                LEFT JOIN categories c ON p.category = c.name
                WHERE p.id = ?
            ");
            $stmt_product->execute([$item_id]);
            $product = $stmt_product->fetch();

            if ($product) {
                // Проверка существования записи
                $stmt_check = $pdo->prepare("
                    SELECT id FROM favorites 
                    WHERE user_id = ? AND item_id = ?
                ");
                $stmt_check->execute([$user_id, $item_id]);
                
                if (!$stmt_check->fetch()) {
                    // Добавляем только если товар не в избранном
                    $insert = $pdo->prepare("
                        INSERT INTO favorites 
                        (user_id, item_id, item_name, item_price, item_type, item_image)
                        VALUES (?, ?, ?, ?, ?, ?)
                    ");
                    $insert->execute([
                        $user_id,
                        $item_id,
                        $product['name'],
                        $product['price'],
                        $product['category_display'],
                        $product['main_image'] // Используем изображение из product_images
                    ]);
                    $_SESSION['message'] = 'Товар добавлен в избранное';
                }
            } else {
                $_SESSION['error'] = 'Товар не найден';
            }
        }
    } catch (PDOException $e) {
        $_SESSION['error'] = 'Ошибка: ' . $e->getMessage();
    }
    
    header("Location: " . $_SERVER['HTTP_REFERER']);
    exit();
}

// Получение списка избранных товаров с размерами
try {
    $stmt = $pdo->prepare("
            SELECT 
            f.*,
            p.quantity as max_quantity,
            p.category,
            p.price as current_price,
            c.display_name as category_display 
        FROM favorites f
        LEFT JOIN products p ON f.item_id = p.id
        LEFT JOIN categories c ON p.category = c.name 
        WHERE f.user_id = ?
    ");
    $stmt->execute([$user_id]);
    $favorites = $stmt->fetchAll();

    // Удаляем из избранного товары, которых больше нет в каталоге
    $stmt_missing = $pdo->prepare("
        DELETE FROM favorites 
        WHERE user_id = ? AND item_id NOT IN (SELECT id FROM products)
    ");
    $stmt_missing->execute([$user_id]);
    
    // Загрузка размеров для каждого товара
    foreach ($favorites as &$item) {
        if (in_array($item['category'], ['rings', 'bracelets'])) {
            $size_stmt = $pdo->prepare("
                SELECT size, quantity 
                FROM product_sizes 
                WHERE product_id = ?
            ");
            $size_stmt->execute([$item['item_id']]);
            $item['sizes'] = $size_stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Рассчитываем общее количество
            $item['total_quantity'] = 0;
            foreach ($item['sizes'] as $size) {
                $item['total_quantity'] += $size['quantity'];
            }
        } else {
            $item['total_quantity'] = $item['max_quantity'];
        }
    }
    unset($item); // разрываем ссылку
    
} catch (PDOException $e) {
    die("Ошибка базы данных: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Избранное</title>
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
    }

    .favorites-container {
        max-width: 1200px;
        margin: 0 auto;
        padding: 180px 20px 50px;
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

    .favorites-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
        gap: 30px;
    }

    .favorite-card {
        background: var(--white);
        border-radius: 12px;
        overflow: hidden;
        box-shadow: var(--shadow);
        position: relative;
        transition: var(--transition);
        border: 1px solid rgba(212, 175, 55, 0.15);
        height: 100%;
        display: flex;
    flex-direction: column;
    }

    .favorite-card:hover {
        transform: translateY(-7px);
        box-shadow: 0 12px 25px rgba(0, 0, 0, 0.15);
    }

    .card-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 15px 20px;
        background: rgba(212, 175, 55, 0.05);
        border-bottom: 1px solid rgba(212, 175, 55, 0.1);
    }

    .product-category {
        font-size: 0.85rem;
        text-transform: uppercase;
        letter-spacing: 1px;
        color: var(--gold-dark);
        font-weight: 500;
    }

    .favorite-image-container {
        height: 220px;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 20px;
        background: rgba(167, 199, 231, 0.05);
    }

    .favorite-image {
        max-width: 100%;
        max-height: 180px;
        object-fit: contain;
        transition: transform 0.5s ease;
    }

    .favorite-card:hover .favorite-image {
        transform: scale(1.05);
    }

    .card-content {
        flex: 1;
        display: flex;
        flex-direction: column;
        padding: 20px;
    }
    .card-content form {
        margin-top: auto; /* Прижимает форму к низу */
    }

    .product-title {
        font-family: 'Playfair Display', serif;
        font-size: 1.25rem;
        margin-bottom: 10px;
        color: var(--text-dark);
        min-height: 60px;
    }

    .product-price {
        font-size: 1.4rem;
        color: var(--gold-dark);
        font-weight: 600;
        margin-bottom: 15px;
        display: flex;
        align-items: center;
    }

    .product-price:before {
        content: "₽";
        font-size: 1.1rem;
        margin-right: 5px;
        color: var(--gold-primary);
    }

    .availability {
        display: inline-flex;
        width: fit-content;
        align-items: center;
        padding: 6px 12px;
        border-radius: 20px;
        font-size: 0.85rem;
        font-weight: 500;
        margin-bottom: 20px;
        background: rgba(39, 174, 96, 0.1);
        color: #27AE60;
        gap: 10px;
    }

    .availability.out-of-stock {
        background: rgba(235, 87, 87, 0.1);
        color: #EB5757;
    }

    .size-selector {
        margin-bottom: 20px;
    }

    .size-title {
        font-weight: 600;
        margin-bottom: 12px;
        color: var(--text-dark);
        font-size: 0.95rem;
        display: flex;
        align-items: center;
    }

    .size-title i {
        color: var(--gold-primary);
        margin-right: 8px;
    }

    .size-grid {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
    }

    .size-option {
        width: 42px;
        height: 42px;
        display: flex;
        align-items: center;
        justify-content: center;
        border: 1px solid #ddd;
        border-radius: 8px;
        cursor: pointer;
        font-weight: 500;
        font-size: 0.95rem;
        transition: var(--transition);
        background: var(--white);
    }

    .size-option:hover {
        border-color: var(--gold-primary);
        background: rgba(212, 175, 55, 0.08);
    }

    .size-option.selected {
        background: var(--gold-primary);
        color: var(--white);
        border-color: var(--gold-primary);
        box-shadow: 0 2px 8px rgba(212, 175, 55, 0.3);
    }

    .size-option.unavailable {
        color: #ccc;
        text-decoration: line-through;
        cursor: not-allowed;
        background: #f9f9f9;
    }

    .quantity-wrapper {
        display: flex;
        gap: 15px;
        margin-bottom: 15px;
    }

    .quantity-input {
        flex: 1;
        padding: 12px 15px;
        border: 1px solid #ddd;
        border-radius: 8px;
        text-align: center;
        font-size: 1rem;
        transition: var(--transition);
    }

    .quantity-input:focus {
        border-color: var(--gold-primary);
        box-shadow: 0 0 0 3px rgba(212, 175, 55, 0.2);
        outline: none;
    }

    .action-buttons {
        display: flex;
        gap: 12px;
    }

    .btn {
        padding: 12px 20px;
        border: none;
        border-radius: 8px;
        cursor: pointer;
        transition: var(--transition);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        font-weight: 500;
        font-size: 0.95rem;
    }

    .btn-primary {
        background: linear-gradient(135deg, var(--gold-primary), var(--gold-dark));
        color: var(--white);
        flex: 1;
    }

    .btn-primary:hover {
        background: linear-gradient(135deg, var(--gold-dark), #9C6E0A);
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(180, 149, 48, 0.35);
    }

    .btn-danger {
        background: transparent;
        border: 1px solid #f8d7da;
        color: #721c24;
    }

    .btn-danger:hover {
        background: #f8d7da;
        color: #721c24;
    }

    .empty-state {
        text-align: center;
        padding: 60px 20px;
        grid-column: 1 / -1;
        background: var(--white);
        border-radius: 12px;
        box-shadow: var(--shadow);
        margin-top: 20px;
    }

    .empty-icon {
        font-size: 5rem;
        color: var(--gold-light);
        margin-bottom: 20px;
        opacity: 0.7;
    }

    .empty-state h3 {
        font-family: 'Playfair Display', serif;
        color: var(--gold-dark);
        margin-bottom: 15px;
    }

    .empty-state p {
        color: var(--text-light);
        max-width: 500px;
        margin: 0 auto 25px;
        line-height: 1.6;
    }

    .browse-btn {
        display: inline-block;
        padding: 12px 30px;
        background: linear-gradient(135deg, var(--gold-primary), var(--gold-dark));
        color: var(--white);
        text-decoration: none;
        border-radius: 30px;
        font-weight: 500;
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

    @media (max-width: 768px) {
        .favorites-grid {
            grid-template-columns: 1fr;
        }
        
        .favorites-container {
            padding-top: 150px;
        }
        
        .action-buttons {
            flex-direction: column;
        }
    }
    </style>
</head>
<body>
<?php include('header.php'); ?>

<div class="favorites-container">
    <h1 class="page-title">❤️ Избранные товары</h1>

    <?php if (isset($_SESSION['message'])): ?>
        <div class="message success">
            <i class="fas fa-check-circle"></i> <?= $_SESSION['message'] ?>
        </div>
        <?php unset($_SESSION['message']); ?>
    <?php endif; ?>
    
    <?php if (isset($_SESSION['error'])): ?>
        <div class="message error">
            <i class="fas fa-exclamation-circle"></i> <?= $_SESSION['error'] ?>
        </div>
        <?php unset($_SESSION['error']); ?>
    <?php endif; ?>

    <?php if (empty($favorites)): ?>
        <div class="empty-state">
            <i class="fas fa-heart empty-icon"></i>
            <h3>Ваше избранное пока пусто</h3>
            <p>Находите понравившиеся товары и добавляйте их сюда, нажимая на значок ❤️. Все ваши избранные товары будут храниться здесь.</p>
            <a href="catalog.php" class="browse-btn">Перейти в каталог</a>
        </div>
    <?php else: ?>
        <div class="favorites-grid">
            <?php foreach ($favorites as $item): ?>
            <div class="favorite-card">
                <div class="card-header">
                <span class="product-category"><?= htmlspecialchars($item['category_display']) ?></span>                    
                <form method="POST" action="favorites.php">
                        <input type="hidden" name="item_id" value="<?= $item['item_id'] ?>">
                        <input type="hidden" name="action" value="remove">
                        <button type="submit" class="btn btn-danger">
                            <i class="fas fa-trash"></i> Удалить
                        </button>
                    </form>
                </div>
                
                <div class="favorite-image-container">
                    <img src="<?= htmlspecialchars($item['item_image'] ?? 'img/no-image.jpg') ?>" 
                         alt="<?= htmlspecialchars($item['item_name']) ?>"
                         onerror="this.src='img/no-image.jpg'"
                         class="favorite-image">
                </div>
                
                <div class="card-content">
                    <h3 class="product-title"><?= htmlspecialchars($item['item_name']) ?></h3>
                    <div class="product-price">
                        <?= number_format($item['current_price'], 0, '', ' ') ?>
                    </div>
                    
                    <div class="availability <?= $item['total_quantity'] > 0 ? '' : 'out-of-stock' ?>">
                        <i class="fas fa-<?= $item['total_quantity'] > 0 ? 'check' : 'times' ?>-circle"></i>
                        <?= $item['total_quantity'] > 0 ? 'В наличии' : 'Нет в наличии' ?>
                    </div>
                    
                    <form method="POST" action="favorites.php">
                        <input type="hidden" name="item_id" value="<?= $item['item_id'] ?>">
                        <input type="hidden" name="add_to_cart" value="1">
                        
                        <?php if (!empty($item['sizes'])): ?>
                            <div class="size-selector">
                                <div class="size-title">
                                    <i class="fas fa-ruler"></i>
                                    <?= $item['category'] === 'rings' ? 'Выберите размер:' : 'Выберите длину:' ?>
                                </div>
                                <div class="size-grid">
                                    <?php foreach ($item['sizes'] as $size): 
                                        $isAvailable = $size['quantity'] > 0;
                                    ?>
                                        <div class="size-option <?= $isAvailable ? '' : 'unavailable' ?>" 
                                             data-size="<?= htmlspecialchars($size['size']) ?>">
                                            <?= htmlspecialchars($size['size']) ?>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                                <input type="hidden" name="selected_size" class="selected-size-input" value="">
                            </div>
                        <?php endif; ?>
                        
                        <div class="quantity-wrapper">
                            <input type="number" 
                                   name="quantity"
                                   class="quantity-input"
                                   value="1" 
                                   min="1" 
                                   max="<?= $item['total_quantity'] ?>">
                        </div>
                        
                        <div class="action-buttons">
                            <button type="submit" 
                                    class="btn btn-primary"
                                    <?= $item['total_quantity'] < 1 ? 'disabled' : '' ?>>
                                <i class="fas fa-shopping-cart"></i> В корзину
                            </button>
                        </div>
                    </form>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
<?php include('footer.php'); ?>

<script>
    // JavaScript для выбора размера
    document.querySelectorAll('.size-option:not(.unavailable)').forEach(option => {
        option.addEventListener('click', function() {
            const sizeGrid = this.closest('.size-grid');
            
            // Снимаем выделение со всех вариантов
            sizeGrid.querySelectorAll('.size-option').forEach(el => {
                el.classList.remove('selected');
            });
            
            // Выделяем выбранный вариант
            this.classList.add('selected');
            
            // Устанавливаем значение скрытого поля
            this.closest('.size-selector').querySelector('.selected-size-input').value = this.dataset.size;
        });
    });
    
    // Автоматически выбираем первый доступный размер
    document.querySelectorAll('.size-selector').forEach(selector => {
        const firstAvailable = selector.querySelector('.size-option:not(.unavailable)');
        if (firstAvailable) {
            firstAvailable.click();
        }
    });
    
    // Скрываем сообщения через 3 секунды
    setTimeout(() => {
        document.querySelectorAll('.message').forEach(msg => {
            msg.style.display = 'none';
        });
    }, 3000);
</script>
</body>
</html>
