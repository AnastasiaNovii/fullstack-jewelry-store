<?php
session_start();
require_once 'connect_pdo.php';

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

try {
    // Параметры пагинации
    $page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
    $limit = 12;
    $offset = ($page - 1) * $limit;

    // Основные параметры
    $user_id = $_SESSION['user_id'] ?? 0;
    $category_name = $_GET['name'] ?? '';
    $current_subtype = $_GET['type'] ?? 'all';

    // Проверка существования категории
    $stmt = $pdo->prepare("SELECT * FROM categories WHERE name = ?");
    $stmt->execute([$category_name]);
    $category = $stmt->fetch();

    if (!$category) die("Категория не найдена!");

    // Параметры фильтров
    $min_price = isset($_GET['min_price']) ? max(0, (float)$_GET['min_price']) : 0;
    $max_price = isset($_GET['max_price']) ? min(1000000, (float)$_GET['max_price']) : 1000000;
    if ($min_price > $max_price) {
        $min_price = 0;
        $max_price = 1000000;
    }
    
    $selected_metals = isset($_GET['metal']) ? (array)$_GET['metal'] : [];
    $sort = isset($_GET['sort']) ? $_GET['sort'] : 'newest';

    // Обработка добавления в корзину
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['item_id'])) {
        if (!isset($_SESSION['user_id'])) {
            $_SESSION['redirect_url'] = $_SERVER['REQUEST_URI'];
            header("Location: vhod.php");
            exit();
        }

        $item_id = filter_input(INPUT_POST, 'item_id', FILTER_SANITIZE_NUMBER_INT);
        
        $stmt_product = $pdo->prepare("
            SELECT p.*, c.name as category_name,
                   CASE 
                     WHEN p.category IN ('rings', 'bracelets') THEN 
                       (SELECT SUM(quantity) FROM product_sizes WHERE product_id = p.id)
                     ELSE p.quantity
                   END as available_quantity
            FROM products p
            JOIN categories c ON p.category = c.name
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
            
            $available_quantity = (int)$product['available_quantity'];
            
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
        }
        header("Location: " . $_SERVER['HTTP_REFERER']);
        exit();
    }

    // SQL-запрос с фильтрами и сортировкой
    $sql = "SELECT SQL_CALC_FOUND_ROWS p.*, 
            (SELECT image_url FROM product_images 
             WHERE product_id = p.id 
             ORDER BY id ASC 
             LIMIT 1) as main_image,
            (SELECT COUNT(*) FROM favorites f 
             WHERE f.item_id = p.id AND f.user_id = ?) as is_favorited,
            CASE 
                WHEN p.category IN ('rings', 'bracelets') THEN 
                    (SELECT COUNT(*) FROM product_sizes WHERE product_id = p.id AND quantity > 0) > 0
                ELSE p.quantity > 0
            END as in_stock,
            COALESCE((
                SELECT SUM(oi.quantity) 
                FROM order_items oi 
                WHERE oi.product_id = p.id AND oi.product_type = p.category
            ), 0) as total_sold
           FROM products p
           WHERE p.category = ? 
           AND p.price BETWEEN ? AND ?";
    
    $params = [$user_id, $category_name, $min_price, $max_price];
    
    // Фильтр по подтипу (для колец)
    if ($category_name === 'rings' && $current_subtype !== 'all') {
        $sql .= " AND ring_type = ?";
        $params[] = $current_subtype;
    }
    
    // Фильтр по металлу
    if (!empty($selected_metals)) {
        $metal_conditions = [];
        $other_metals = false;
        
        foreach ($selected_metals as $metal) {
            if ($metal === 'other') {
                $other_metals = true;
            } else {
                $metal_conditions[] = "p.metal = ?";
                $params[] = $metal;
            }
        }
        
        $sql .= " AND (";
        $conditions = [];
        
        if (!empty($metal_conditions)) {
            $conditions[] = "(" . implode(" OR ", $metal_conditions) . ")";
        }
        
        if ($other_metals) {
            $conditions[] = "p.metal NOT IN ('Золото', 'Серебро', 'Белое золото')";
        }
        
        $sql .= implode(" OR ", $conditions);
        $sql .= ")";
    }
    
    // Сортировка
    switch ($sort) {
        case 'price_asc':
            $sql .= " ORDER BY p.price ASC";
            break;
        case 'price_desc':
            $sql .= " ORDER BY p.price DESC";
            break;
        case 'popular':
            $sql .= " ORDER BY total_sold DESC";
            break;
        case 'newest':
        default:
            $sql .= " ORDER BY p.is_new DESC, p.created_at DESC";
        break;
    }
    
    $sql .= " LIMIT ? OFFSET ?";
    array_push($params, $limit, $offset);

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $products = $stmt->fetchAll();

    // Пагинация
    $totalRows = $pdo->query("SELECT FOUND_ROWS()")->fetchColumn();
    $totalPages = ceil($totalRows / $limit);
    $page = max(1, min($page, $totalPages));

    // Получаем металлы для фильтров
    $metals = $pdo->query("SELECT DISTINCT metal FROM products")->fetchAll(PDO::FETCH_COLUMN);

} catch (PDOException $e) {
    die("Ошибка базы данных: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($category['display_name']) ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --gold: #D4AF37;
            --dark-gold: #B79530;
            --light-bg: #FFF9E6;
        }

        .category-header {
            padding: 30px 5% 30px;
            background: var(--light-bg);
            text-align: center;
            border-bottom: 1px solid rgba(212, 175, 55, 0.15);
        }

        .filters-container {
            max-width: 1400px;
            margin: 20px auto;
            padding: 0 5%;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
        }
        
        .filters-header h1 {
            font-size: 2.2rem;
            color: var(--dark-gold);
            text-align: center;
        }

        .filter-group {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }

        .filter-group h3 {
            margin-top: 0;
            margin-bottom: 15px;
            font-size: 1.1rem;
            color: var(--dark-gold);
            display: flex;
            align-items: center;
        }

        .filter-group h3 i {
            margin-right: 10px;
        }

        .filter-option {
            margin-bottom: 12px;
        }

        .filter-option label {
            display: flex;
            align-items: center;
            cursor: pointer;
            font-size: 0.95rem;
        }

        .filter-option input[type="checkbox"] {
            margin-right: 10px;
            width: 18px;
            height: 18px;
        }

        .price-inputs {
            display: flex;
            gap: 10px;
        }

        .price-inputs input {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 0.95rem;
        }

        .filter-buttons {
            display: flex;
            gap: 10px;
            margin-top: 20px;
        }

        .apply-filters, .reset-filters {
            padding: 12px 20px;
            border: none;
            border-radius: 30px;
            font-family: 'Montserrat', sans-serif;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s ease;
            flex: 1;
        }

        .apply-filters {
            background: linear-gradient(135deg, var(--gold), var(--dark-gold));
            color: white;
        }

        .apply-filters:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(212, 175, 55, 0.25);
        }

        .reset-filters {
            background: #f0f0f0;
            color: #666;
        }

        .reset-filters:hover {
            background: #e0e0e0;
        }

        .sorting-container {
            max-width: 1400px;
            margin: 0 auto 20px;
            padding: 0 5%;
            display: flex;
            justify-content: flex-end;
        }

        .sort-select {
            padding: 10px 15px;
            border: 1px solid #ddd;
            border-radius: 30px;
            font-size: 0.95rem;
            background: white;
            appearance: none;
            background-image: url('data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="%23D4AF37"><path d="M7 10l5 5 5-5z"/></svg>');
            background-repeat: no-repeat;
            background-position: right 15px center;
            background-size: 12px;
            padding-right: 40px;
            min-width: 200px;
        }

        .subtype-filter {
            display: flex;
            gap: 15px;
            justify-content: center;
            margin: 20px 0;
            flex-wrap: wrap;
        }

        .subtype-filter a {
            padding: 10px 20px;
            border-radius: 25px;
            background: rgba(212, 175, 55, 0.1);
            color: var(--dark-gold);
            transition: all 0.3s;
            text-decoration: none;
        }

        .subtype-filter a.active {
            background: var(--gold);
            color: white;
        }

        .products-container {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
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
        }

        .product-card:hover {
            transform: translateY(-5px);
        }

        .product-link {
            text-decoration: none;
            color: inherit;
            display: block;
        }

        .product-card img {
            width: 100%;
            height: 240px;
            object-fit: contain;
            background: #fff;
            border-radius: 8px;
            margin-bottom: 15px;
        }
        
        .new-badge {
            position: absolute;
            top: 15px;
            right: 15px;
            background: linear-gradient(135deg, var(--gold), var(--dark-gold));
            color: white;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 500;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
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

        .product-meta {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }

        .price {
            font-weight: 600;
            color: #2c2c2c;
            font-size: 1.1rem;
        }

        .metal {
            font-size: 0.9rem;
            color: var(--dark-gold);
            background: rgba(212, 175, 55, 0.1);
            padding: 4px 10px;
            border-radius: 20px;
        }

        .actions-wrapper {
            display: flex;
            gap: 12px;
            align-items: center;
        }

        .heart-button {
            background: rgba(212, 175, 55, 0.1);
            border: none;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            cursor: pointer;
            color: #999;
            transition: all 0.3s;
        }

        .heart-button.active,
        .heart-button:hover {
            color: var(--dark-gold);
            background: rgba(212, 175, 55, 0.2);
        }

        .add-to-cart {
            flex-grow: 1;
            background: linear-gradient(135deg, var(--gold), var(--dark-gold));
            color: white;
            border: none;
            padding: 12px;
            border-radius: 30px;
            cursor: pointer;
            font-weight: 500;
            transition: transform 0.3s;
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
        }

        .pagination {
            display: flex;
            justify-content: center;
            margin: 40px 0;
            gap: 8px;
            flex-wrap: wrap;
        }

        .pagination a {
            padding: 10px 16px;
            border: 1px solid #e0e0e0;
            border-radius: 6px;
            color: #333;
            text-decoration: none;
            transition: all 0.3s;
        }

        .pagination a.active {
            background: linear-gradient(135deg, var(--gold), var(--dark-gold));
            color: white;
            border-color: transparent;
        }

        @media (max-width: 768px) {
            .filters-container {
                grid-template-columns: 1fr;
                padding: 0 3%;
            }
            
            .products-container {
                grid-template-columns: 1fr 1fr;
                padding: 20px 3%;
            }
        }

        @media (max-width: 480px) {
            .products-container {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <?php include('header.php'); ?>

    <div class="category-header">
        <h1><?= htmlspecialchars($category['display_name']) ?></h1>
        
        <?php if ($category_name === 'rings'): ?>
            <div class="subtype-filter">
                <a href="?name=rings&type=all&page=1" class="<?= $current_subtype === 'all' ? 'active' : '' ?>">Все</a>
                <a href="?name=rings&type=regular&page=1" class="<?= $current_subtype === 'regular' ? 'active' : '' ?>">Обычные</a>
                <a href="?name=rings&type=engagement&page=1" class="<?= $current_subtype === 'engagement' ? 'active' : '' ?>">Помолвочные</a>
                <a href="?name=rings&type=wedding&page=1" class="<?= $current_subtype === 'wedding' ? 'active' : '' ?>">Обручальные</a>
            </div>
        <?php endif; ?>
    </div>

    <form method="GET" id="filters-form">
        <input type="hidden" name="name" value="<?= $category_name ?>">
        <input type="hidden" name="type" value="<?= $current_subtype ?>">
        
        <div class="filters-container">
            <!-- Фильтр по цене -->
            <div class="filter-group">
                <h3><i class="fas fa-tag"></i> Цена</h3>
                <div class="price-inputs">
                    <input type="number" name="min_price" placeholder="От" min="0" value="<?= $min_price ?>">
                    <input type="number" name="max_price" placeholder="До" min="0" value="<?= $max_price ?>">
                </div>
            </div>
            
            <!-- Фильтр по металлу -->
            <div class="filter-group">
                <h3><i class="fas fa-gem"></i> Металл</h3>
                <div class="filter-option">
                    <label>
                        <input type="checkbox" name="metal[]" value="Золото" <?= in_array('Золото', $selected_metals) ? 'checked' : '' ?>>
                        Золото
                    </label>
                </div>
                <div class="filter-option">
                    <label>
                        <input type="checkbox" name="metal[]" value="Серебро" <?= in_array('Серебро', $selected_metals) ? 'checked' : '' ?>>
                        Серебро
                    </label>
                </div>
                <div class="filter-option">
                    <label>
                        <input type="checkbox" name="metal[]" value="Белое золото" <?= in_array('Белое золото', $selected_metals) ? 'checked' : '' ?>>
                        Белое золото
                    </label>
                </div>
                <div class="filter-option">
                    <label>
                        <input type="checkbox" name="metal[]" value="other" <?= in_array('other', $selected_metals) ? 'checked' : '' ?>>
                        Остальное
                    </label>
                </div>
            </div>
            
            <div class="filter-group">
                <div class="filter-buttons">
                    <button type="submit" class="apply-filters">Применить фильтры</button>
                    <button type="reset" class="reset-filters" onclick="resetFilters()">Сбросить</button>
                </div>
            </div>
        </div>
        
        <div class="sorting-container">
            <select class="sort-select" name="sort" onchange="this.form.submit()">
                <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Сначала новинки</option>
                <option value="price_asc" <?= $sort === 'price_asc' ? 'selected' : '' ?>>Цена по возрастанию</option>
                <option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>>Цена по убыванию</option>
                <option value="popular" <?= $sort === 'popular' ? 'selected' : '' ?>>Сначала популярные</option>
            </select>
        </div>
    </form>

    <div class="products-container">
        <?php if (empty($products)): ?>
            <p class="empty-message" style="grid-column: 1 / -1; text-align: center; padding: 40px;">
                Товары не найдены
            </p>
        <?php else: ?>
            <?php foreach ($products as $product): ?>
                <div class="product-card">
                    <?php if ($product['is_new']): ?>
                        <span class="new-badge">new</span>
                    <?php endif; ?>
                    
                    <a href="product.php?id=<?= $product['id'] ?>" class="product-link">
                        <img src="<?= htmlspecialchars($product['main_image'] ?? 'img/no-image.jpg') ?>" 
                             alt="<?= htmlspecialchars($product['name']) ?>"
                             onerror="this.src='img/no-image.jpg'">
                        
                        <h3><?= htmlspecialchars($product['name']) ?></h3>
                        <div class="product-meta">
                            <span class="price"><?= number_format($product['price'], 0, ',', ' ') ?> руб.</span>
                        </div>
                    </a>
                    
                    <?php if ($product['in_stock']): ?>
                        <div class="actions-wrapper">
                            <form method="POST" action="favorites.php">
                                <input type="hidden" name="item_id" value="<?= $product['id'] ?>">
                                <button type="submit" class="heart-button <?= $product['is_favorited'] ? 'active' : '' ?>">
                                    <i class="fas fa-heart"></i>
                                </button>
                            </form>
                            <form method="POST">
                                <input type="hidden" name="item_id" value="<?= $product['id'] ?>">
                                <button type="submit" class="add-to-cart">В корзину</button>
                            </form>
                        </div>
                    <?php else: ?>
                        <p class="out-of-stock">Нет в наличии</p>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <?php if ($totalPages > 1): ?>
        <div class="pagination">
            <?php if ($page > 1): ?>
                <a href="?<?= http_build_query(array_merge($_GET, ['page' => 1])) ?>">Первая</a>
                <a href="?<?= http_build_query(array_merge($_GET, ['page' => $page - 1])) ?>">&laquo;</a>
            <?php endif; ?>

            <?php 
            $start = max(1, $page - 2);
            $end = min($totalPages, $page + 2);
            
            for ($i = $start; $i <= $end; $i++): ?>
                <a href="?<?= http_build_query(array_merge($_GET, ['page' => $i])) ?>" 
                   class="<?= $i === $page ? 'active' : '' ?>">
                    <?= $i ?>
                </a>
            <?php endfor; ?>

            <?php if ($page < $totalPages): ?>
                <a href="?<?= http_build_query(array_merge($_GET, ['page' => $page + 1])) ?>">&raquo;</a>
                <a href="?<?= http_build_query(array_merge($_GET, ['page' => $totalPages])) ?>">Последняя</a>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <script>
        function resetFilters() {
    // Получаем форму
    const form = document.getElementById('filters-form');
    
    // Сбрасываем значения полей формы
    form.reset();
    
    // Удаляем параметры из URL
    const url = new URL(window.location.href);
    // Исправлено: metal[] вместо metal
    const params = ['min_price', 'max_price', 'metal[]', 'sort', 'page'];
    params.forEach(param => url.searchParams.delete(param));
    
    // Перенаправляем без параметров
    window.location.href = url.toString();
}
    </script>
    
    <?php include('footer.php'); ?>
</body>
</html>