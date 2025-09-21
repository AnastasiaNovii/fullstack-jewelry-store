<?php
session_start();
require_once 'connect_pdo.php';

// Включение отладки ошибок
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

function getNumEnding($number, $endings) {
    $n = $number % 100;
    if ($n >= 11 && $n <= 19) return $endings[2];
    $n = $n % 10;
    switch ($n) {
        case 1: return $endings[0];
        case 2:
        case 3:
        case 4: return $endings[1];
        default: return $endings[2];
    }
}

// Обработка отправки отзыва
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_review'])) {
    if (!isset($_SESSION['user_id'])) {
        $_SESSION['redirect_url'] = $_SERVER['REQUEST_URI'];
        header("Location: vhod.php");
        exit();
    }

    $rating = (int)($_POST['rating'] ?? 0);
    $comment = trim($_POST['review_comment'] ?? '');
    $product_id_review = (int)($_POST['product_id'] ?? 0);
    $user_id = $_SESSION['user_id'];

    // Проверяем, заказывал ли пользователь этот товар
    $has_ordered = false;
    $check_order = $pdo->prepare("
        SELECT COUNT(*) 
        FROM orders o
        JOIN order_items oi ON o.id = oi.order_id
        WHERE o.user_id = ? AND oi.product_id = ?
    ");
    $check_order->execute([$user_id, $product_id_review]);
    $has_ordered = $check_order->fetchColumn() > 0;

    if (!$has_ordered) {
        $_SESSION['review_error'] = 'Вы можете оставить отзыв только после покупки товара';
        header("Location: product.php?id=" . $product_id_review);
        exit();
    }

    // Проверяем данные
    if ($rating < 1 || $rating > 5 || empty($comment) || $product_id_review <= 0) {
        $_SESSION['review_error'] = 'Пожалуйста, заполните все поля правильно.';
    } else {
        // Получаем категорию товара
        $category_stmt = $pdo->prepare("SELECT category FROM products WHERE id = ?");
        $category_stmt->execute([$product_id_review]);
        $category = $category_stmt->fetchColumn();

        // Вставляем отзыв
        $insert_review = $pdo->prepare("
            INSERT INTO product_reviews (user_id, product_id, rating, comment, status, created_at, product_type)
            VALUES (?, ?, ?, ?, 'pending', NOW(), ?)
        ");
        if ($insert_review->execute([$user_id, $product_id_review, $rating, $comment, $category])) {
            $_SESSION['review_success'] = 'Спасибо! Ваш отзыв отправлен на модерацию.';
        } else {
            $_SESSION['review_error'] = 'Ошибка при отправке отзыва. Попробуйте позже.';
        }
    }
    
    // Перенаправляем обратно
    header("Location: product.php?id=" . $product_id_review);
    exit();
}

try {
    // Получаем ID продукта
    $product_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
    if ($product_id <= 0) die("Неверный ID продукта");

    // Загрузка данных продукта
    $stmt = $pdo->prepare("
        SELECT p.*, 
            (SELECT COUNT(*) FROM favorites f 
             WHERE f.item_id = p.id AND f.user_id = ?) as is_favorited,
             p.description  
        FROM products p 
        WHERE p.id = ?
    ");
    $stmt->execute([$_SESSION['user_id'] ?? 0, $product_id]);
    $product = $stmt->fetch();

    if (!$product) die("Продукт не найден");
    
    // Загрузка изображений
    $image_stmt = $pdo->prepare("SELECT image_url FROM product_images WHERE product_id = ?");
    $image_stmt->execute([$product_id]);
    $images = $image_stmt->fetchAll(PDO::FETCH_COLUMN, 0);
    
    if (empty($images)) {
        $images = ['img/no-image.jpg'];
    }
    
    // ЗАГРУЗКА РАЗМЕРОВ ИЗ БД
    $sizes = [];
    $has_sizes = false;
    if (in_array($product['category'], ['rings', 'bracelets'])) {
        $size_stmt = $pdo->prepare("SELECT size, quantity FROM product_sizes WHERE product_id = ?");
        $size_stmt->execute([$product_id]);
        $sizes = $size_stmt->fetchAll(PDO::FETCH_ASSOC);
        $has_sizes = !empty($sizes);
    }
    
    // Подсчет общего количества для отображения наличия
    $total_quantity = $product['quantity'];
    if ($has_sizes) {
        $total_quantity = 0;
        foreach ($sizes as $size) {
            $total_quantity += $size['quantity'];
        }
    }

    // Обработка добавления в корзину
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_to_cart'])) {
        if (!isset($_SESSION['user_id'])) {
            $_SESSION['redirect_url'] = $_SERVER['REQUEST_URI'];
            header("Location: vhod.php");
            exit();
        }

        $selected_size = null;
        $size_qty = 0;
        $cart_key = $product['category'] . '_' . $product_id;
        
        // Для товаров с размерами
        if ($has_sizes) {
            $selected_size = $_POST['selected_size'] ?? null;
            
            if (empty($selected_size)) {
                $_SESSION['error_message'] = 'Пожалуйста, выберите размер';
                header("Location: " . $_SERVER['HTTP_REFERER']);
                exit();
            }
            
            // Проверяем доступность выбранного размера
            $size_available = false;
            foreach ($sizes as $size) {
                if ($size['size'] == $selected_size) {
                    $size_available = true;
                    $size_qty = $size['quantity'];
                    break;
                }
            }
            
            if (!$size_available || $size_qty <= 0) {
                $_SESSION['error_message'] = 'Выбранный размер недоступен';
                header("Location: " . $_SERVER['HTTP_REFERER']);
                exit();
            }
            
            // Формируем уникальный ключ для размера
            $cart_key .= '_' . $selected_size;
        } 
        // Для товаров без размеров
        else {
            if ($product['quantity'] <= 0) {
                $_SESSION['error_message'] = 'Товар закончился';
                header("Location: " . $_SERVER['HTTP_REFERER']);
                exit();
            }
            $size_qty = $product['quantity'];
        }
        
        // Проверяем количество
        $current_qty = $_SESSION['cart'][$cart_key]['quantity'] ?? 0;
        if (($current_qty + 1) > $size_qty) {
            $_SESSION['error_message'] = 'Превышено доступное количество' . 
                ($has_sizes ? ' для выбранного размера' : '');
            header("Location: " . $_SERVER['HTTP_REFERER']);
            exit();
        }

        // Добавляем в корзину
        $_SESSION['cart'][$cart_key] = [
            'id' => $product_id,
            'name' => $product['name'],
            'price' => $product['price'],
            'quantity' => ($current_qty + 1),
            'category' => $product['category'],
            'size' => $selected_size,
            'max_quantity' => $size_qty
        ];

        $_SESSION['added_to_cart'] = true;
        header("Location: product.php?id=" . $product_id);
        exit();
    }

    // Загрузка похожих товаров
    $similar_stmt = $pdo->prepare("
        SELECT * FROM products 
        WHERE category = ? AND id != ?
        ORDER BY created_at DESC 
        LIMIT 4
    ");
    $similar_stmt->execute([$product['category'], $product_id]);
    $similar_products = $similar_stmt->fetchAll();
    
    // Загрузка изображений для похожих товаров
    foreach ($similar_products as &$item) {
        $img_stmt = $pdo->prepare("SELECT image_url FROM product_images WHERE product_id = ? LIMIT 1");
        $img_stmt->execute([$item['id']]);
        $item['image'] = $img_stmt->fetchColumn() ?: 'img/placeholder.jpg';
    }
    unset($item);

} catch (PDOException $e) {
    die("Ошибка базы данных: " . $e->getMessage());
}
 // Загрузка данных о рейтинге
 $rating_stmt = $pdo->prepare("
 SELECT 
     COALESCE(AVG(rating), 0) as avg_rating,
     COUNT(*) as review_count
 FROM product_reviews 
 WHERE product_id = ? AND status = 'approved'
");
$rating_stmt->execute([$product_id]);
$rating_data = $rating_stmt->fetch();
$avg_rating = $rating_data['avg_rating'] ?? 0;
$review_count = $rating_data['review_count'] ?? 0;

// Загрузка последних 3 отзывов
$reviews_stmt = $pdo->prepare("
 SELECT pr.*, u.username 
 FROM product_reviews pr
 JOIN users u ON pr.user_id = u.id
 WHERE pr.product_id = ? AND pr.status = 'approved'
 ORDER BY pr.created_at DESC
 LIMIT 3
");
$reviews_stmt->execute([$product_id]);
$reviews = $reviews_stmt->fetchAll();

// Проверка возможности оставить отзыв
$can_review = false;
$has_reviewed = false;
$has_ordered = false;

if (isset($_SESSION['user_id'])) {
 $user_id = $_SESSION['user_id'];
 
 // Проверяем, заказывал ли пользователь товар
 $check_order_stmt = $pdo->prepare("
     SELECT COUNT(*) 
     FROM orders o
     JOIN order_items oi ON o.id = oi.order_id
     WHERE o.user_id = ? AND oi.product_id = ?
 ");
 $check_order_stmt->execute([$user_id, $product_id]);
 $has_ordered = $check_order_stmt->fetchColumn() > 0;
 
 // Проверяем, оставлял ли уже отзыв
 $check_review_stmt = $pdo->prepare("
     SELECT COUNT(*) 
     FROM product_reviews 
     WHERE user_id = ? AND product_id = ?
 ");
 $check_review_stmt->execute([$user_id, $product_id]);
 $has_reviewed = $check_review_stmt->fetchColumn() > 0;
 
 $can_review = $has_ordered && !$has_reviewed;
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($product['name']) ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
    :root {
        --gold: #D4AF37;
        --dark-gold: #B79530;
        --light-gold: #e6c875;
        --light-bg: #f9f7f0;
        --border: #e8e8e8;
        --text: #333;
        --text-light: #666;
        --error: #e74c3c;
        --success: #27ae60;
    }

    * {
        box-sizing: border-box;
        margin: 0;
        padding: 0;
    }

    body {
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        line-height: 1.6;
        color: var(--text);
        background-color: #fff;
    }

    .product-container {
        max-width: 1200px;
        margin: 100px auto 50px;
        padding: 0 20px;
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 40px;
    }

    .product-gallery img {
        width: 100%;
        border-radius: 12px;
        box-shadow: 0 4px 15px rgba(0,0,0,0.08);
        transition: transform 0.3s;
    }
    
    .main-image img {
        width: 100%;
        max-height: 500px;
        object-fit: contain;
        border-radius: 12px;
        background: var(--light-bg);
        padding: 20px;
    }

    .thumbnails {
        display: flex;
        gap: 10px;
        margin-top: 15px;
        flex-wrap: wrap;
    }

    .thumbnails img {
        width: 80px;
        height: 80px;
        object-fit: cover;
        border-radius: 8px;
        cursor: pointer;
        border: 2px solid transparent;
        transition: all 0.3s;
        background: var(--light-bg);
        padding: 5px;
    }

    .thumbnails img:hover,
    .thumbnails img.active {
        border-color: var(--gold);
        transform: scale(1.05);
    }

    .product-info {
        position: relative;
    }

    .new-badge {
        position: absolute;
        top: -25px;
        left: 0;
        background: var(--gold);
        color: white;
        padding: 6px 15px;
        border-radius: 20px;
        font-size: 0.9rem;
        font-weight: 600;
        z-index: 10;
    }

    .product-title {
        font-size: 2rem;
        margin-bottom: 15px;
        color: var(--text);
        font-weight: 700;
    }

    .product-price {
        font-size: 1.8rem;
        color: var(--dark-gold);
        margin-bottom: 25px;
        font-weight: 700;
    }

    .product-meta {
        margin-bottom: 30px;
        border: 1px solid var(--border);
        border-radius: 10px;
        padding: 15px;
        background: #fff;
    }

    .meta-item {
        display: flex;
        justify-content: space-between;
        padding: 10px 0;
        border-bottom: 1px solid var(--border);
    }

    .meta-item:last-child {
        border-bottom: none;
    }

    .meta-label {
        color: var(--text-light);
        font-size: 0.95rem;
    }

    .meta-value {
        color: var(--text);
        font-weight: 500;
    }

    .product-description {
        background: #fff;
        border: 1px solid var(--border);
        border-radius: 10px;
        padding: 20px;
        margin-bottom: 25px;
    }

    .product-description h3 {
        margin-bottom: 15px;
        font-size: 1.2rem;
        color: var(--dark-gold);
        font-weight: 600;
    }

    .product-description p {
        line-height: 1.7;
        color: var(--text);
    }

    .size-selector {
        margin-bottom: 25px;
        background: #fff;
        border: 1px solid var(--border);
        border-radius: 10px;
        padding: 20px;
    }

    .size-title {
        font-weight: 600;
        margin-bottom: 15px;
        color: var(--text);
        font-size: 1.1rem;
    }

    .size-grid {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        margin-bottom: 10px;
    }

    .size-option-container {
        position: relative;
        display: inline-block;
    }

    .size-radio {
        position: absolute;
        opacity: 0;
    }

    .size-radio:checked + .size-option {
        background: var(--gold);
        color: white;
        border-color: var(--gold);
    }

    .size-option {
        width: 50px;
        height: 50px;
        display: flex;
        align-items: center;
        justify-content: center;
        border: 1px solid var(--border);
        border-radius: 8px;
        cursor: pointer;
        font-weight: 500;
        transition: all 0.2s;
        background: #fff;
        font-size: 0.95rem;
    }

    .size-option:hover {
        border-color: var(--gold);
        background: rgba(212, 175, 55, 0.1);
    }

    .size-option.unavailable {
        color: #ccc;
        cursor: not-allowed;
        background: #f9f9f9;
    }

    .size-unavailable-tooltip {
        position: absolute;
        bottom: -25px;
        left: 50%;
        transform: translateX(-50%);
        background: var(--error);
        color: white;
        padding: 2px 8px;
        border-radius: 4px;
        font-size: 0.7rem;
        white-space: nowrap;
        display: none;
    }

    .size-option.unavailable:hover .size-unavailable-tooltip {
        display: block;
    }

    .size-help {
        margin-top: 15px;
        font-size: 0.9rem;
    }

    .size-help a {
        color: var(--gold);
        text-decoration: none;
        font-weight: 500;
        display: inline-flex;
        align-items: center;
        gap: 5px;
        transition: color 0.3s;
    }

    .size-help a:hover {
        color: var(--dark-gold);
        text-decoration: underline;
    }

    .actions-wrapper {
        margin-top: 10px;
    }

    .fav_cart {
        display: flex;
        gap: 20px;
        align-items: center;
    }

    .add-to-cart {
        flex: 1;
        background: linear-gradient(135deg, var(--gold), var(--dark-gold));
        color: white;
        padding: 16px;
        border: none;
        border-radius: 8px;
        cursor: pointer;
        font-size: 1.1rem;
        font-weight: 600;
        transition: all 0.3s;
        box-shadow: 0 4px 10px rgba(212, 175, 55, 0.3);
    }

    .add-to-cart:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 15px rgba(212, 175, 55, 0.4);
    }

    .add-to-cart:disabled {
        background: #ccc;
        cursor: not-allowed;
        transform: none;
        box-shadow: none;
    }

    .heart-button {
        background: #f5f5f5;
        border: none;
        width: 50px;
        height: 50px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        transition: all 0.3s;
        border: 1px solid var(--border);
    }

    .heart-button:hover {
        background: #f0f0f0;
    }

    .heart-button.active i {
        color: var(--error) !important;
    }

    .reviews-section {
        max-width: 1200px;
        margin: 60px auto;
        padding: 0 20px;
    }

    .reviews-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 30px;
        flex-wrap: wrap;
        gap: 15px;
    }

    .reviews-header h2 {
        font-size: 1.8rem;
        color: var(--text);
    }

    .rating-summary {
        display: flex;
        align-items: center;
        gap: 15px;
        background: #fff;
        border: 1px solid var(--border);
        border-radius: 10px;
        padding: 15px 20px;
    }

    .rating-value {
        font-size: 2.5rem;
        font-weight: bold;
        color: var(--dark-gold);
    }

    .rating-stars {
        color: gold;
        font-size: 1.5rem;
        letter-spacing: 3px;
    }

    .review-count {
        color: var(--text-light);
        margin-top: 5px;
        font-size: 0.95rem;
    }

    .review-list {
        margin-bottom: 30px;
    }

    .review-item {
        border-bottom: 1px solid var(--border);
        padding: 20px 0;
    }

    .review-header {
        display: flex;
        justify-content: space-between;
        margin-bottom: 10px;
        flex-wrap: wrap;
        gap: 10px;
    }

    .review-author {
        font-weight: bold;
        color: var(--text);
    }

    .review-date {
        color: var(--text-light);
        font-size: 0.9rem;
    }

    .review-rating {
        color: gold;
        margin-bottom: 10px;
        font-size: 1.1rem;
    }

    .review-content {
        color: var(--text);
        line-height: 1.6;
    }

    .review-form-container {
        background: #fff;
        border: 1px solid var(--border);
        border-radius: 10px;
        padding: 25px;
        margin-top: 30px;
    }

    .review-form-container h3 {
        margin-top: 0;
        margin-bottom: 20px;
        color: var(--text);
        font-size: 1.3rem;
    }

    .rating-input {
        direction: rtl;
        unicode-bidi: bidi-override;
        margin-bottom: 20px;
    }

    .rating-input input {
        display: none;
    }

    .rating-input label {
        font-size: 28px;
        color: #ddd;
        cursor: pointer;
        transition: color 0.2s;
    }

    .rating-input label:hover,
    .rating-input label:hover ~ label,
    .rating-input input:checked ~ label {
        color: gold;
    }

    .review-textarea {
        width: 100%;
        height: 120px;
        padding: 15px;
        border: 1px solid var(--border);
        border-radius: 8px;
        margin-bottom: 20px;
        font-family: inherit;
        font-size: 1rem;
        resize: vertical;
        transition: border-color 0.3s;
    }

    .review-textarea:focus {
        outline: none;
        border-color: var(--gold);
        box-shadow: 0 0 0 2px rgba(212, 175, 55, 0.2);
    }

    .submit-review {
        background: var(--gold);
        color: white;
        padding: 12px 30px;
        border: none;
        border-radius: 8px;
        cursor: pointer;
        font-size: 1rem;
        font-weight: 600;
        transition: all 0.3s;
    }

    .submit-review:hover {
        background: var(--dark-gold);
        transform: translateY(-2px);
        box-shadow: 0 4px 10px rgba(0,0,0,0.1);
    }

    .info-message {
        padding: 15px;
        border-radius: 8px;
        margin-bottom: 15px;
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .info-message i {
        font-size: 1.2rem;
    }

    .info-success {
        background-color: rgba(39, 174, 96, 0.1);
        color: var(--success);
        border: 1px solid rgba(39, 174, 96, 0.2);
    }

    .info-error {
        background-color: rgba(231, 76, 60, 0.1);
        color: var(--error);
        border: 1px solid rgba(231, 76, 60, 0.2);
    }

    .info-warning {
        background-color: rgba(241, 196, 15, 0.1);
        color: #c27c0c;
        border: 1px solid rgba(241, 196, 15, 0.2);
    }

    .similar-products {
        max-width: 1200px;
        margin: 80px auto;
        padding: 0 20px;
    }

    .similar-title {
        font-size: 1.8rem;
        margin-bottom: 30px;
        color: var(--text);
        text-align: center;
    }

    .similar-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
        gap: 25px;
    }

    .product-card {
        background: #fff;
        border-radius: 12px;
        overflow: hidden;
        box-shadow: 0 4px 15px rgba(0,0,0,0.08);
        transition: transform 0.3s, box-shadow 0.3s;
    }

    .product-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 8px 25px rgba(0,0,0,0.12);
    }

    .product-card img {
        width: 100%;
        height: 200px;
        object-fit: contain;
        padding: 15px;
        background: var(--light-bg);
    }

    .product-card-content {
        padding: 15px;
    }

    .product-card h3 {
        margin: 0 0 10px;
        font-size: 1.1rem;
        color: var(--text);
        font-weight: 600;
        min-height: 50px;
    }

    .product-card-footer {
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .product-card-price {
        color: var(--dark-gold);
        font-weight: 700;
        font-size: 1.2rem;
    }

    .product-card-link {
        color: var(--gold);
        text-decoration: none;
        font-weight: 500;
        transition: color 0.3s;
    }

    .product-card-link:hover {
        color: var(--dark-gold);
        text-decoration: underline;
    }

    .modal {
        display: none;
        position: fixed;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: rgba(0,0,0,0.7);
        z-index: 10000;
        align-items: center;
        justify-content: center;
        padding: 20px;
    }

    .modal:target {
        display: flex;
    }

    .modal-content {
        background: white;
        padding: 35px;
        border-radius: 15px;
        max-width: 700px;
        width: 100%;
        max-height: 90vh;
        overflow-y: auto;
        position: relative;
        box-shadow: 0 10px 30px rgba(0,0,0,0.2);
    }

    .close-modal {
        position: absolute;
        top: 15px;
        right: 15px;
        color: var(--text-light);
        font-size: 1.8rem;
        text-decoration: none;
        transition: color 0.3s;
    }

    .close-modal:hover {
        color: var(--text);
    }

    .modal-title {
        margin-bottom: 25px;
        color: var(--dark-gold);
        font-size: 1.8rem;
        text-align: center;
    }

    .modal-button {
        background: linear-gradient(135deg, var(--gold), var(--dark-gold));
        color: white;
        padding: 12px 35px;
        border: none;
        border-radius: 8px;
        cursor: pointer;
        font-size: 1.1rem;
        font-weight: 600;
        display: block;
        margin: 30px auto 0;
        transition: all 0.3s;
    }

    .modal-button:hover {
        transform: translateY(-2px);
        box-shadow: 0 5px 15px rgba(0,0,0,0.1);
    }

    /* Таблица размеров */
    .size-table {
        width: 100%;
        border-collapse: collapse;
        margin: 15px 0;
    }

    .size-table th, .size-table td {
        padding: 10px;
        text-align: left;
        border-bottom: 1px solid var(--border);
    }

    .size-table th {
        background-color: var(--light-bg);
        font-weight: 600;
    }

    /* Адаптивность */
    @media (max-width: 1024px) {
        .product-container {
            margin-top: 135px;
        }
    }

    @media (max-width: 768px) {
        .product-container {
            grid-template-columns: 1fr;
            margin-top: 70px;
        }
        
        .rating-summary {
            flex-direction: column;
            text-align: center;
        }
        
        .similar-grid {
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
        }
        
        .modal-content {
            padding: 25px 15px;
        }
    }

    @media (max-width: 480px) {
        .product-title {
            font-size: 1.6rem;
        }
        
        .product-price {
            font-size: 1.5rem;
        }
        
        .fav_cart {
            flex-direction: column;
            gap: 15px;
        }
        
        .heart-button {
            align-self: flex-start;
        }
    }
</style>
</head>
<body>
<?php include('header.php'); ?>

<div class="product-container">
    <div class="product-gallery">
        <div class="main-image">
            <img id="mainImage" src="<?= htmlspecialchars($images[0]) ?>" 
                 alt="<?= htmlspecialchars($product['name']) ?>">
        </div>
        <?php if (count($images) > 1): ?>
        <div class="thumbnails">
            <?php foreach ($images as $index => $image): ?>
                <img src="<?= htmlspecialchars($image) ?>" 
                     alt="Thumbnail"
                     onclick="document.getElementById('mainImage').src = '<?= htmlspecialchars($image) ?>';
                             this.classList.add('active')"
                     class="<?= $index === 0 ? 'active' : '' ?>">
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>

    <div class="product-info">
        <?php if ($product['is_new']): ?>
            <span class="new-badge">NEW</span>
        <?php endif; ?>

        <h1 class="product-title"><?= htmlspecialchars($product['name']) ?></h1>
        <div class="product-price"><?= number_format($product['price'], 0, ',', ' ') ?> ₽</div>

        <div class="product-meta">
            <div class="meta-item">
                <span class="meta-label">Металл:</span>
                <span class="meta-value"><?= htmlspecialchars($product['metal']) ?></span>
            </div>
            <?php if ($product['category'] === 'rings'): ?>
                <div class="meta-item">
                    <span class="meta-label">Тип:</span>
                    <span class="meta-value"><?= match($product['ring_type']) {
                        'regular' => 'Обычное',
                        'engagement' => 'Помолвочное',
                        'wedding' => 'Обручальное',
                        default => '—'
                    } ?></span>
                </div>
            <?php endif; ?>
            <div class="meta-item">
                <span class="meta-label">Наличие:</span>
                <span class="meta-value" style="color: <?= $total_quantity > 0 ? 'var(--dark-gold)' : 'var(--error)' ?>">
                    <?= $total_quantity > 0 ? 'В наличии' : 'Нет в наличии' ?>
                </span>
            </div>
        </div>
        
        <div class="product-description">
            <h3>Описание</h3>
            <p><?= nl2br(htmlspecialchars($product['description'])) ?></p>
        </div>

        

        <div class="actions-wrapper">
        
        <div class="fav_cart">
        <form method="POST" action="favorites.php">
                <input type="hidden" name="item_id" value="<?= $product['id'] ?>">
                <button type="submit" class="heart-button <?= $product['is_favorited'] ? 'active' : '' ?>">
                    <i class="fas fa-heart" style="color: <?= $product['is_favorited'] ? '#e74c3c' : '#999' ?>"></i>
                </button>
            </form>
            <?php if ($total_quantity > 0): ?>
                <form method="POST" style="flex: 1;">
                <?php if ($has_sizes): ?>
                <div class="size-selector">
                    <div class="size-title">
                        <?= $product['category'] === 'rings' ? 'Выберите размер:' : 'Выберите длину:' ?>
                    </div>
                    <div class="size-grid">
                        <?php foreach ($sizes as $size): 
                            $isAvailable = $size['quantity'] > 0;
                        ?>
                            <label class="size-option-container">
                                <input type="radio" name="selected_size" value="<?= htmlspecialchars($size['size']) ?>" 
                                    class="size-radio" <?= $isAvailable ? '' : 'disabled' ?> required>
                                <span class="size-option <?= $isAvailable ? '' : 'unavailable' ?>">
                                    <?= htmlspecialchars($size['size']) ?>
                                    <?php if (!$isAvailable): ?>
                                        <span class="size-unavailable-tooltip">Нет в наличии</span>
                                    <?php endif; ?>
                                </span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                    <div class="size-help">
                        <a href="#sizeGuideModal" class="size-help-link">
                            <?= $product['category'] === 'rings' ? 'Как узнать размер кольца' : 'Как измерить запястье' ?>
                            <i class="fas fa-question-circle"></i>
                        </a>
                    </div>
                </div>
        <?php endif; ?>
                    <input type="hidden" name="add_to_cart" value="1">
                    <button type="submit" class="add-to-cart">Добавить в корзину</button>
                </form>
            <?php else: ?>
                <button class="add-to-cart" disabled>Нет в наличии</button>
            <?php endif; ?>
        </div>
        </div>
    </div>
</div>


<div class="product-container">
<!-- Блок отзывов -->
<?php if (isset($_SESSION['review_success'])): ?>
    <div class="info-message info-success">
        <i class="fas fa-check-circle"></i>
        <p><?= htmlspecialchars($_SESSION['review_success']) ?></p>
    </div>
    <?php unset($_SESSION['review_success']); ?>
<?php endif; ?>
    
    <?php if (isset($_SESSION['review_error'])): ?>
        <div class="info-message info-error">
            <i class="fas fa-exclamation-circle"></i>
            <p><?= htmlspecialchars($_SESSION['review_error']) ?></p>
        </div>
        <?php unset($_SESSION['review_error']); ?>
    <?php endif; ?>
    
    <div class="reviews-header">
        <h2>Отзывы о товаре</h2>
        
        <div class="rating-summary">
            <div class="rating-value"><?= number_format($avg_rating, 1) ?></div>
            <div>
                <div class="rating-stars">
                    <?= str_repeat('★', round($avg_rating)) . str_repeat('☆', 5 - round($avg_rating)) ?>
                </div>
                <div class="review-count">
                    <?= $review_count ?> <?= getNumEnding($review_count, ['отзыв', 'отзыва', 'отзывов']) ?>
                </div>
            </div>
        </div>
    </div>

    <div class="review-list">
        <?php if (!empty($reviews)): ?>
            <?php foreach ($reviews as $review): ?>
                <div class="review-item">
                    <div class="review-header">
                        <div class="review-author"><?= htmlspecialchars($review['username']) ?></div>
                        <div class="review-date"><?= date('d.m.Y', strtotime($review['created_at'])) ?></div>
                    </div>
                    <div class="review-rating">
                        <?= str_repeat('★', $review['rating']) . str_repeat('☆', 5 - $review['rating']) ?>
                    </div>
                    <div class="review-content"><?= nl2br(htmlspecialchars($review['comment'])) ?></div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <p style="color: var(--text-light); text-align: center; padding: 20px;">
                Пока нет отзывов. Будьте первым!
            </p>
        <?php endif; ?>
    </div>

    <div style="text-align: center; margin-bottom: 30px;">
        <a href="order_reviews.php?product_id=<?= $product_id ?>" class="product-card-link">
            Смотреть все отзывы
        </a>
    </div>

    <div class="review-form-container">
        <?php if (isset($_SESSION['user_id'])): ?>
            <?php if ($has_ordered): ?>
                <?php if (!$has_reviewed): ?>
                    <h3>Оставьте ваш отзыв</h3>
                    <form method="POST" action="product.php?id=<?= $product_id ?>">
                        <div class="rating-input">
                            <?php for ($i = 5; $i >= 1; $i--): ?>
                                <input type="radio" id="star<?= $i ?>" name="rating" value="<?= $i ?>" required>
                                <label for="star<?= $i ?>" title="<?= $i ?> звезд">★</label>
                            <?php endfor; ?>
                        </div>
                        
                        <textarea name="review_comment" class="review-textarea" 
                                  placeholder="Расскажите о вашем опыте использования..." 
                                  required></textarea>
                        <input type="hidden" name="product_id" value="<?= $product_id ?>">
                        <button type="submit" name="submit_review" class="submit-review">
                            Отправить отзыв
                        </button>
                    </form>
                <?php else: ?>
                    <div class="info-message info-success">
                        <i class="fas fa-check-circle"></i>
                        <p>Вы уже оставили отзыв на этот товар</p>
                    </div>
                <?php endif; ?>
            <?php else: ?>
                <div class="info-message info-warning">
                    <i class="fas fa-exclamation-circle"></i>
                    <p>Вы можете оставить отзыв только после покупки этого товара</p>
                </div>
            <?php endif; ?>
        <?php else: ?>
            <div class="info-message info-error">
                <i class="fas fa-exclamation-circle"></i>
                <p>Чтобы оставить отзыв, <a href="vhod.php" style="color: var(--gold);">войдите</a> в аккаунт</p>
            </div>
        <?php endif; ?>
    </div>
</div>
</div>

<?php if (!empty($similar_products)): ?>
    <div class="similar-products">
        <h2 class="similar-title">Похожие товары</h2>
        <div class="similar-grid">
            <?php foreach ($similar_products as $item): ?>
                <div class="product-card">
                    <img src="<?= htmlspecialchars($item['image']) ?>" 
                         alt="<?= htmlspecialchars($item['name']) ?>">
                    <div class="product-card-content">
                        <h3><?= htmlspecialchars($item['name']) ?></h3>
                        <div class="product-card-footer">
                            <span class="product-card-price"><?= number_format($item['price'], 0, ',', ' ') ?> ₽</span>
                            <a href="product.php?id=<?= $item['id'] ?>" class="product-card-link">Подробнее</a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
<?php endif; ?>

<?php include('footer.php'); ?>

<!-- Модальное окно размеров -->
<div id="sizeGuideModal" class="modal">
    <div class="modal-content">
        <a href="#" class="close-modal">×</a>
        <h2 class="modal-title">
            <?= $product['category'] === 'rings' ? 'Как определить размер кольца' : 'Как измерить запястье' ?>
        </h2>
        
        <?php if ($product['category'] === 'rings'): ?>
            <div class="size-method">
                <h3>Способ 1: Измерение существующего кольца</h3>
                <p>Возьмите кольцо, которое вам подходит, и измерьте его внутренний диаметр линейкой в миллиметрах:</p>
                
                <table class="size-table">
                    <tr>
                        <th>Диаметр (мм)</th>
                        <th>Российский размер</th>
                    </tr>
                    <tr>
                        <td>15.0</td>
                        <td>15.0</td>
                    </tr>
                    <tr>
                        <td>15.5</td>
                        <td>15.5</td>
                    </tr>
                    <tr>
                        <td>16.0</td>
                        <td>16.0</td>
                    </tr>
                    <tr>
                        <td>16.5</td>
                        <td>16.5</td>
                    </tr>
                    <tr>
                        <td>17.0</td>
                        <td>17.0</td>
                    </tr>
                    <tr>
                        <td>17.5</td>
                        <td>17.5</td>
                    </tr>
                    <tr>
                        <td>18.0</td>
                        <td>18.0</td>
                    </tr>
                </table>
            </div>
            
            <div class="size-method">
                <h3>Способ 2: Измерение пальца</h3>
                <ol>
                    <li>Возьмите полоску бумаги шириной 5-10 мм</li>
                    <li>Оберните её вокруг пальца в том месте, где будет носиться кольцо</li>
                    <li>Отметьте место пересечения полоски</li>
                    <li>Измерьте длину получившегося отрезка в миллиметрах</li>
                    <li>Разделите полученное значение на 3.14 (число π) - это будет диаметр вашего пальца</li>
                    <li>Найдите соответствующий размер в таблице выше</li>
                </ol>
                <p><strong>Совет:</strong> Для точности измеряйте вечером, когда пальцы немного отекают.</p>
            </div>
        <?php else: ?>
            <div class="size-method">
                <h3>Инструкция по измерению запястья</h3>
                <ol>
                    <li>Возьмите мягкую сантиметровую ленту или полоску бумаги</li>
                    <li>Оберните её вокруг запястья в самом широком месте</li>
                    <li>Зафиксируйте ленту без натяжения, чтобы она плотно прилегала, но не сдавливала руку</li>
                    <li>Запишите результат в сантиметрах</li>
                </ol>
                
                <table class="size-table">
                    <tr>
                        <th>Обхват запястья (см)</th>
                        <th>Рекомендуемый размер</th>
                    </tr>
                    <tr>
                        <td>13-15</td>
                        <td>S (маленький)</td>
                    </tr>
                    <tr>
                        <td>15-17</td>
                        <td>M (средний)</td>
                    </tr>
                    <tr>
                        <td>17-19</td>
                        <td>L (большой)</td>
                    </tr>
                    <tr>
                        <td>19+</td>
                        <td>XL (очень большой)</td>
                    </tr>
                </table>
                
                <p><strong>Совет:</strong> Для свободного ношения добавьте 1-2 см к обхвату запястья.</p>
            </div>
        <?php endif; ?>
        
        <a href="#" class="modal-button">Понятно</a>
    </div>
</div>

</body>
</html>