<?php
session_start();
if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] != 1) {
    header("Location: vhod.php");
    exit();
}
require_once 'connect_pdo.php';

// Добавление категории
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['add_category'])) {
    $name = $_POST['new_category_name'];
    $display = $_POST['new_category_display'];
    
    $stmt = $pdo->prepare("SELECT * FROM categories WHERE name = :name");
    $stmt->bindParam(':name', $name);
    $stmt->execute();
    
    if ($stmt->rowCount() == 0) {
        $insert = $pdo->prepare("INSERT INTO categories (name, display_name) VALUES (:name, :display)");
        $insert->bindParam(':name', $name);
        $insert->bindParam(':display', $display);
        $insert->execute();
    }
}

// Удаление категории
if (isset($_GET['delete_category'])) {
    $cat_id = intval($_GET['delete_category']);
    
    try {
        $pdo->beginTransaction();
        
        // Получаем имя категории
        $stmt = $pdo->prepare("SELECT name FROM categories WHERE id = :id");
        $stmt->bindParam(':id', $cat_id, PDO::PARAM_INT);
        $stmt->execute();
        $category = $stmt->fetchColumn();
        
        if (!$category) {
            throw new Exception("Категория не найдена");
        }
        
        // Проверка использования категории в товарах
        $check = $pdo->prepare("SELECT COUNT(*) FROM products WHERE category = :category");
        $check->bindParam(':category', $category);
        $check->execute();
        $count = $check->fetchColumn();
        
        if ($count == 0) {
            $delete = $pdo->prepare("DELETE FROM categories WHERE id = :id");
            $delete->bindParam(':id', $cat_id, PDO::PARAM_INT);
            $delete->execute();
            $pdo->commit();
        } else {
            throw new Exception("Категория используется в товарах!");
        }
    } catch (Exception $e) {
        $pdo->rollBack();
        die($e->getMessage());
    }
}

// Удаление товара
if (isset($_GET['delete_product'])) {
    $product_id = intval($_GET['delete_product']);
    
    $query = "DELETE FROM products WHERE id = :id";
    $stmt = $pdo->prepare($query);
    $stmt->bindParam(':id', $product_id, PDO::PARAM_INT);
    $stmt->execute();
    
    header("Location: " . $_SERVER['PHP_SELF']);
    exit();
}

// Добавление товара
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['add_product'])) {
    $is_new = isset($_POST['is_new']) ? 1 : 0;
    $product_name = $_POST['product_name'];
    $product_description = $_POST['product_description'];
    $product_price = floatval($_POST['product_price']);
    $product_metal = $_POST['product_metal'];
    $product_category = $_POST['product_category'];
    $ring_type = ($product_category === 'rings') ? $_POST['ring_type'] : NULL;
    
    if (in_array($product_category, ['rings', 'bracelets'])) {
        $product_quantity = 0;
    } else {
        $product_quantity = intval($_POST['quantity']);
    }

    if (!empty($product_name) && $product_price > 0) {
        try {
            $query = "INSERT INTO products 
            (name, description, price, metal, category, ring_type, is_new, quantity) 
            VALUES (:name, :description, :price, :metal, :category, :ring_type, :is_new, :quantity)";
            
            $stmt = $pdo->prepare($query);
            $stmt->bindParam(':name', $product_name);
            $stmt->bindParam(':description', $product_description);
            $stmt->bindParam(':price', $product_price);
            $stmt->bindParam(':metal', $product_metal);
            $stmt->bindParam(':category', $product_category);
            $stmt->bindParam(':ring_type', $ring_type);
            $stmt->bindParam(':is_new', $is_new, PDO::PARAM_INT);
            $stmt->bindParam(':quantity', $product_quantity, PDO::PARAM_INT);
            
            $stmt->execute();
            $product_id = $pdo->lastInsertId();
            
            if (in_array($product_category, ['rings', 'bracelets'])) {
                $sizes = $_POST['sizes'] ?? [];
                $quantities = $_POST['quantities'] ?? [];
                
                if (count($sizes) > 0) {
                    $insertSize = $pdo->prepare("INSERT INTO product_sizes (product_id, size, quantity) VALUES (?, ?, ?)");
                    foreach ($sizes as $index => $size) {
                        $qty = $quantities[$index];
                        $insertSize->execute([$product_id, $size, $qty]);
                    }
                }
            }
            
            $images = $_POST['images'] ?? [];
            if (!empty($images)) {
                $insertImage = $pdo->prepare("INSERT INTO product_images (product_id, image_url) VALUES (?, ?)");
                foreach ($images as $image_url) {
                    if (!empty($image_url)) {
                        $insertImage->execute([$product_id, $image_url]);
                    }
                }
            }

            header("Location: " . $_SERVER['PHP_SELF'] . "?category=" . $product_category);
            exit();
            
        } catch (PDOException $e) {
            die("Произошла ошибка: " . $e->getMessage());
        }
    }
}

// Редактирование товара
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['edit_product'])) {
    $product_id = intval($_POST['product_id']);
    $product_name = $_POST['product_name'];
    $product_description = $_POST['product_description'];
    $product_price = floatval($_POST['product_price']);
    $product_metal = $_POST['product_metal'];
    $is_new = isset($_POST['is_new']) ? 1 : 0;
    $product_category = $_POST['product_category'];
    $ring_type = ($product_category === 'rings') ? $_POST['ring_type'] : NULL;
    
    if (in_array($product_category, ['rings', 'bracelets'])) {
        $product_quantity = 0;
    } else {
        $product_quantity = intval($_POST['quantity']);
    }

    try {
        $query = "UPDATE products 
        SET name = :name, description = :description, price = :price, metal = :metal, 
        category = :category, ring_type = :ring_type, is_new = :is_new, quantity = :quantity 
        WHERE id = :id";

        $stmt = $pdo->prepare($query);
        $stmt->bindParam(':name', $product_name);
        $stmt->bindParam(':description', $product_description);
        $stmt->bindParam(':price', $product_price);
        $stmt->bindParam(':metal', $product_metal);
        $stmt->bindParam(':category', $product_category);
        $stmt->bindParam(':ring_type', $ring_type);
        $stmt->bindParam(':is_new', $is_new, PDO::PARAM_INT);
        $stmt->bindParam(':quantity', $product_quantity, PDO::PARAM_INT);
        $stmt->bindParam(':id', $product_id, PDO::PARAM_INT);
        
        $stmt->execute();
        
        $deleteSizes = $pdo->prepare("DELETE FROM product_sizes WHERE product_id = ?");
        $deleteSizes->execute([$product_id]);
        
        if (in_array($product_category, ['rings', 'bracelets'])) {
            $sizes = $_POST['sizes'] ?? [];
            $quantities = $_POST['quantities'] ?? [];
            
            if (count($sizes) > 0) {
                $insertSize = $pdo->prepare("INSERT INTO product_sizes (product_id, size, quantity) VALUES (?, ?, ?)");
                foreach ($sizes as $index => $size) {
                    $qty = $quantities[$index];
                    $insertSize->execute([$product_id, $size, $qty]);
                }
            }
        }
        
        if (!empty($_POST['delete_images'])) {
            $deleteStmt = $pdo->prepare("DELETE FROM product_images WHERE id = ?");
            foreach ($_POST['delete_images'] as $image_id) {
                $deleteStmt->execute([$image_id]);
            }
        }
        
        $new_images = $_POST['new_images'] ?? [];
        if (!empty($new_images)) {
            $insertImage = $pdo->prepare("INSERT INTO product_images (product_id, image_url) VALUES (?, ?)");
            foreach ($new_images as $image_url) {
                if (!empty($image_url)) {
                    $insertImage->execute([$product_id, $image_url]);
                }
            }
        }

    } catch (PDOException $e) {
        die("Произошла ошибка: " . $e->getMessage());
    }
}

$filter_category = $_GET['category'] ?? 'all';

$allowed_categories = [];
$categories_stmt = $pdo->query("SELECT name FROM categories");
while ($cat = $categories_stmt->fetch(PDO::FETCH_ASSOC)) {
    $allowed_categories[] = $cat['name'];
}

$query = "SELECT p.*, 
          (SELECT image_url FROM product_images WHERE product_id = p.id LIMIT 1) AS main_image
          FROM products p";
          
if ($filter_category !== 'all' && in_array($filter_category, $allowed_categories)) {
    $query .= " WHERE p.category = :category";
    $stmt = $pdo->prepare($query);
    $stmt->bindParam(':category', $filter_category);
    $stmt->execute();
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
} else {
    $products = $pdo->query($query)->fetchAll(PDO::FETCH_ASSOC);
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Админ-панель | Товары</title>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --primary: #7FB4E9;
            --dark: #333;
            --light: #f5f5f5;
            --danger: #ff6b6b;
            --success: #4CAF50;
        }

        body {
            font-family: 'Montserrat', sans-serif;
            margin: 0;
            background: white;
            color: var(--dark);
            line-height: 1.6;
        }

        a {
            text-decoration: none;
            color: inherit;
        }

        hr {
            border: none;
            height: 3px;
            margin: 0;
            background: var(--dark);
        }

        hr.blue {
            background: var(--primary);
        }

        header {
            height: 80px;
            display: flex;
            justify-content: space-around;
            align-items: center;
            background: white;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }

        .logo {
            width: 50px;
        }

        nav {
            display: flex;
            justify-content: center;
            gap: 20px;
            padding: 15px 0;
            background: var(--light);
            margin-bottom: 30px;
        }

        nav a {
            padding: 10px 20px;
            font-weight: 600;
            color: var(--dark);
            border-radius: 5px;
            transition: all 0.3s;
        }

        nav a:hover, nav a.active {
            background: var(--primary);
            color: white;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
        }

        h2, h3 {
            color: var(--dark);
            margin: 30px 0 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid var(--primary);
        }

        button, .btn {
            display: inline-block;
            padding: 10px 20px;
            border-radius: 5px;
            cursor: pointer;
            transition: all 0.3s;
            font-weight: 600;
            border: none;
            font-family: 'Montserrat', sans-serif;
        }

        .primary {
            background: var(--primary);
            color: white;
        }

        .primary:hover {
            background: #6a9fd1;
        }

        .danger {
            background: var(--danger);
            color: white;
        }

        .danger:hover {
            background: #e05a5a;
        }

        .success {
            background: var(--success);
            color: white;
        }

        .success:hover {
            background: #3d8b40;
        }

        .small {
            padding: 5px 10px;
            font-size: 14px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        input, textarea, select {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 16px;
            font-family: 'Montserrat', sans-serif;
            transition: border 0.3s;
        }

        input:focus, textarea:focus, select:focus {
            border-color: var(--primary);
            outline: none;
        }

        textarea {
            min-height: 100px;
            resize: vertical;
        }

        .checkbox {
            display: flex;
            align-items: center;
            gap: 10px;
            cursor: pointer;
        }

        .card {
            background: white;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        ul {
            list-style: none;
            padding: 0;
            margin: 0;
        }

        li.item {
            padding: 15px;
            margin-bottom: 10px;
            background: white;
            border-radius: 5px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
        }

        .product-form {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 20px;
            width: 100%;
        }

        .images {
            border: 1px solid #ddd;
            padding: 15px;
            border-radius: 5px;
            grid-column: 1 / -1;
        }

        .image-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(120px, 1fr));
            gap: 15px;
            margin-top: 15px;
        }

        .image-item {
            position: relative;
            border: 1px solid #eee;
            border-radius: 5px;
            overflow: hidden;
        }

        .image-item img {
            width: 100%;
            height: 120px;
            object-fit: cover;
        }

        .image-controls {
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            background: rgba(0,0,0,0.7);
            padding: 5px;
            display: flex;
            justify-content: space-around;
        }

        .image-controls label {
            color: white;
            font-size: 12px;
            cursor: pointer;
        }

        .sizes {
            display: none;
            grid-column: 1 / -1;
            border: 1px solid #ddd;
            padding: 15px;
            border-radius: 5px;
        }

        .size-row {
            display: flex;
            gap: 10px;
            margin-bottom: 10px;
            align-items: center;
        }

        .filters {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-bottom: 20px;
        }

        footer {
            background: var(--dark);
            color: white;
            padding: 40px 0;
            margin-top: 50px;
        }

        .footer {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 30px;
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
        }

        .map {
            height: 200px;
            border-radius: 8px;
            overflow: hidden;
        }

        .map iframe {
            width: 100%;
            height: 100%;
            border: none;
        }

        @media (max-width: 768px) {
            header {
                height: auto;
                padding: 15px;
                flex-direction: column;
            }

            nav {
                flex-direction: column;
                align-items: center;
                gap: 10px;
            }

            .product-form {
                grid-template-columns: 1fr;
            }

            li.item {
                flex-direction: column;
            }

            .footer {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>

<? include('header.php'); ?>

<nav>
    <a href="adminka_1.php" class="active"><i class="fas fa-box"></i> Товары</a>
    <a href="adminka_2.php"><i class="fas fa-list"></i> Заказы</a>
    <a href="adminka_3.php"><i class="fas fa-users"></i> Пользователи</a>
    <a href="admin_reviews.php"><i class="fas fa-star"></i> Отзывы</a>
</nav>

<div class="container">
    <div class="card">
        <h2><i class="fas fa-tags"></i> Управление категориями</h2>
        
        <form method="POST">
            <div style="display: grid; grid-template-columns: 1fr 1fr auto; gap: 10px; align-items: end;">
                <div class="form-group">
                    <label>Системное имя (англ.)</label>
                    <input type="text" name="new_category_name" required placeholder="Например: rings">
                </div>
                <div class="form-group">
                    <label>Название (рус.)</label>
                    <input type="text" name="new_category_display" required placeholder="Например: Кольца">
                </div>
                <button type="submit" name="add_category" class="primary">
                    <i class="fas fa-plus"></i> Добавить
                </button>
            </div>
        </form>

        <h3>Существующие категории</h3>
        <ul>
            <?php 
            $categories = $pdo->query("SELECT * FROM categories");
            while($cat = $categories->fetch(PDO::FETCH_ASSOC)): 
            ?>
                <li class="item" style="justify-content: space-between; align-items: center;">
                    <div>
                        <strong><?= htmlspecialchars($cat['display_name']) ?></strong> 
                        <span style="color: #666; font-family: monospace; margin-left: 10px;">
                            <?= htmlspecialchars($cat['name']) ?>
                        </span>
                    </div>
                    <a href="?delete_category=<?= $cat['id'] ?>" 
                       onclick="return confirm('Вы уверены, что хотите удалить эту категорию?')" 
                       class="danger small">
                       <i class="fas fa-trash"></i> Удалить
                    </a>
                </li>
            <?php endwhile; ?>
        </ul>
    </div>

    <div class="card">
        <h2><i class="fas fa-boxes"></i> Управление товарами</h2>
        
        <div class="filters">
            <a href="?category=all" class="<?= $filter_category === 'all' ? 'active' : '' ?>">
                <i class="fas fa-list"></i> Все
            </a>
            <?php 
            $categories = $pdo->query("SELECT * FROM categories");
            while($cat = $categories->fetch(PDO::FETCH_ASSOC)): 
            ?>
                <a href="?category=<?= $cat['name'] ?>" 
                   class="<?= $filter_category === $cat['name'] ? 'active' : '' ?>">
                   <?= htmlspecialchars($cat['display_name']) ?>
                </a>
            <?php endwhile; ?>
        </div>

        <h3>Добавить товар</h3>
        <form method="POST" id="addProductForm">
            <div class="form-group">
                <input type="text" name="product_name" placeholder="Название" required>
            </div>
            
            <div class="form-group">
                <textarea name="product_description" placeholder="Описание товара" required></textarea>
            </div>
            
            <div class="form-group">
                <input type="number" name="product_price" step="0.01" placeholder="Цена" required>
            </div>
            
            <div class="form-group">
                <input type="text" name="product_metal" placeholder="Металл" required>
            </div>
            
            <div class="images">
                <h4>Изображения товара:</h4>
                <div class="image-input-group">
                    <input type="text" name="images[]" placeholder="URL изображения" required>
                </div>
                <button type="button" class="success" onclick="addImageField()">
                    <i class="fas fa-plus"></i> Добавить изображение
                </button>
            </div>
            
            <div id="generalQuantityField" style="display: block;">
    <input type="number" name="quantity" placeholder="Общее количество" min="0">
</div>

<div id="sizeContainer" class="size-container" style="display: none;">
    <h4>Размеры и количество:</h4>
    <div class="sizes-container">
        <div class="size-row">
            <input type="text" name="sizes[]" placeholder="Размер">
            <input type="number" name="quantities[]" placeholder="Количество" min="0">
            <button type="button" class="remove-size" onclick="removeSizeField(this)">Удалить</button>
        </div>
    </div>
    <button type="button" class="add-size" onclick="addSizeField()">Добавить размер</button>
</div>
            
            <div class="form-group">
                <label class="checkbox">
                    <input type="checkbox" name="is_new" value="1">
                    <span>Новинка</span>
                </label>
            </div>
            
            <div class="form-group">
                <select name="product_category" id="categorySelect" required onchange="toggleFields()">
                    <?php 
                    $categories = $pdo->query("SELECT * FROM categories");
                    while($cat = $categories->fetch(PDO::FETCH_ASSOC)): 
                    ?>
                        <option value="<?= $cat['name'] ?>">
                            <?= htmlspecialchars($cat['display_name']) ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>

            <div class="ring-type-field" style="display: none;">
                <div class="form-group">
                    <select name="ring_type">
                        <option value="regular">Обычное</option>
                        <option value="engagement">Помолвочное</option>
                        <option value="wedding">Обручальное</option>
                    </select>
                </div>
            </div>

            <button type="submit" name="add_product" class="primary">
                <i class="fas fa-plus"></i> Добавить товар
            </button>
        </form>

        <h3><i class="fas fa-list"></i> Список товаров</h3>
        <?php if (count($products) > 0): ?>
            <ul>
                <?php foreach ($products as $row): 
                    $imageStmt = $pdo->prepare("SELECT * FROM product_images WHERE product_id = ?");
                    $imageStmt->execute([$row['id']]);
                    $images = $imageStmt->fetchAll(PDO::FETCH_ASSOC);
                ?>
                    <li class="item">
                        <form method="POST" class="product-form">
                            <input type="hidden" name="product_id" value="<?= $row['id'] ?>">
                            <input type="hidden" name="product_category" value="<?= $row['category'] ?>">
                            
                            <div class="form-group">
                                <label>Название</label>
                                <input type="text" name="product_name" value="<?= $row['name'] ?>" required>
                            </div>
                            
                            <div class="form-group">
                                <label>Цена</label>
                                <input type="number" name="product_price" step="0.01" value="<?= $row['price'] ?>" required>
                            </div>
                            
                            <div class="form-group">
                                <label>Металл</label>
                                <input type="text" name="product_metal" value="<?= $row['metal'] ?>" required>
                            </div>
                            
                            <div class="form-group">
                                <label>Категория</label>
                                <select name="product_category" class="category-select" required>
                                    <?php 
                                    $categories = $pdo->query("SELECT * FROM categories");
                                    while($cat = $categories->fetch(PDO::FETCH_ASSOC)): 
                                    ?>
                                        <option value="<?= $cat['name'] ?>" <?= $row['category'] === $cat['name'] ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($cat['display_name']) ?>
                                        </option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                            
                            <?php if (!in_array($row['category'], ['rings', 'bracelets'])): ?>
                                <div class="form-group general-quantity-field">
                                    <label>Общее количество</label>
                                    <input type="number" name="quantity" value="<?= htmlspecialchars($row['quantity']) ?>" required min="0">
                                </div>
                            <?php else: ?>
                                <input type="hidden" name="quantity" value="0">
                            <?php endif; ?>
                            
                            <div class="form-group">
                                <label class="checkbox">
                                    <input type="checkbox" name="is_new" value="1" <?= $row['is_new'] ? 'checked' : '' ?>>
                                    <span>Новинка</span>
                                </label>
                            </div>
                            
                            <div class="form-group" style="grid-column: 1 / -1;">
                                <label>Описание</label>
                                <textarea name="product_description" required><?= htmlspecialchars($row['description'] ?? '') ?></textarea>
                            </div>
                            
                            <?php if ($row['category'] === 'rings'): ?>
                                <div class="form-group ring-type-field" style="display: block;">
                                    <label>Тип кольца</label>
                                    <select name="ring_type">
                                        <option value="regular" <?= $row['ring_type'] === 'regular' ? 'selected' : '' ?>>Обычное</option>
                                        <option value="engagement" <?= $row['ring_type'] === 'engagement' ? 'selected' : '' ?>>Помолвочное</option>
                                        <option value="wedding" <?= $row['ring_type'] === 'wedding' ? 'selected' : '' ?>>Обручальное</option>
                                    </select>
                                </div>
                            <?php endif; ?>
                            
                            <?php if (in_array($row['category'], ['rings', 'bracelets'])): ?>
                                <div class="sizes" style="display: block; grid-column: 1 / -1;">
                                    <h4><i class="fas fa-ruler"></i> Размеры и количество</h4>
                                    <div class="sizes-container">
                                        <?php 
                                        $sizeStmt = $pdo->prepare("SELECT * FROM product_sizes WHERE product_id = ?");
                                        $sizeStmt->execute([$row['id']]);
                                        $sizes = $sizeStmt->fetchAll();
                                        foreach ($sizes as $sizeRow): ?>
                                            <div class="size-row">
                                                <input type="text" name="sizes[]" value="<?= htmlspecialchars($sizeRow['size']) ?>" required>
                                                <input type="number" name="quantities[]" value="<?= $sizeRow['quantity'] ?>" min="0" required>
                                                <button type="button" class="danger small remove-size">
                                                    <i class="fas fa-times"></i>
                                                </button>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                    <button type="button" class="success add-size">
                                        <i class="fas fa-plus"></i> Добавить размер
                                    </button>
                                </div>
                            <?php endif; ?>
                            
                            <div class="images" style="grid-column: 1 / -1;">
                                <h4><i class="fas fa-images"></i> Изображения товара</h4>
                                <?php if (!empty($images)): ?>
                                    <div class="image-grid">
                                        <?php foreach ($images as $img): ?>
                                            <div class="image-item">
                                                <img src="<?= htmlspecialchars($img['image_url']) ?>" alt="Изображение товара">
                                                <div class="image-controls">
                                                    <label>
                                                        <input type="radio" name="main_image" value="<?= $img['id'] ?>"
                                                               <?= $img['image_url'] === $row['main_image'] ? 'checked' : '' ?>>
                                                        Главное
                                                    </label>
                                                    <label>
                                                        <input type="checkbox" name="delete_images[]" value="<?= $img['id'] ?>">
                                                        Удалить
                                                    </label>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                                
                                <h4 style="margin-top: 20px;"><i class="fas fa-plus-circle"></i> Добавить новые изображения</h4>
                                <div class="new-images-container">
                                    <div class="image-input-group">
                                        <input type="text" name="new_images[]" placeholder="URL нового изображения">
                                        <button type="button" class="danger small remove-image">
                                            <i class="fas fa-times"></i>
                                        </button>
                                    </div>
                                    <button type="button" class="success add-image">
                                        <i class="fas fa-plus"></i> Добавить изображение
                                    </button>
                                </div>
                            </div>
                            
                            <div style="grid-column: 1 / -1; display: flex; justify-content: space-between; margin-top: 20px;">
                                <button type="submit" name="edit_product" class="primary">
                                    <i class="fas fa-save"></i> Сохранить изменения
                                </button>
                                <a href="?delete_product=<?= $row['id'] ?>&category=<?= $row['category'] ?>" 
                                   onclick="return confirm('Вы уверены, что хотите удалить этот товар?')" 
                                   class="danger">
                                   <i class="fas fa-trash"></i> Удалить товар
                                </a>
                            </div>
                        </form>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php else: ?>
            <div class="card" style="text-align: center; padding: 30px;">
                <h3>Товаров не найдено</h3>
                <p>Попробуйте изменить параметры фильтра или добавьте новые товары</p>
            </div>
        <?php endif; ?>
    </div>
</div>
<? include('footer.php'); ?>




<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Управление видимостью полей при выборе категории
        function toggleFields(selectElement) {
            const category = selectElement.value;
            const formItem = selectElement.closest('.list-group-item') || document;
            
            // Управление блоком размеров
            const sizeContainer = formItem.querySelector('.size-container');
            if (sizeContainer) {
                if (category === 'rings' || category === 'bracelets') {
                    sizeContainer.style.display = 'block';
                } else {
                    sizeContainer.style.display = 'none';
                }
            }
            
            // Управление полем общего количества
            const generalQty = formItem.querySelector('.general-quantity-field');
            if (generalQty) {
                if (category === 'rings' || category === 'bracelets') {
                    generalQty.style.display = 'none';
                } else {
                    generalQty.style.display = 'block';
                }
            }
            
            // Управление типом кольца
            const ringTypeField = formItem.querySelector('.ring-type-field');
            if (ringTypeField) {
                if (category === 'rings') {
                    ringTypeField.style.display = 'block';
                } else {
                    ringTypeField.style.display = 'none';
                }
            }
        }
        
        // Инициализация при загрузке для всех форм
        document.querySelectorAll('.category-select').forEach(select => {
            toggleFields(select);
            select.addEventListener('change', function() {
                toggleFields(this);
            });
        });
        
        // Инициализация главной формы добавления товара
        if (document.getElementById('categorySelect')) {
            toggleFields(document.getElementById('categorySelect'));
            document.getElementById('categorySelect').addEventListener('change', function() {
                toggleFields(this);
            });
        }
        
        // Добавление размера
        document.addEventListener('click', function(e) {
            if (e.target.classList.contains('add-size')) {
                const container = e.target.closest('form').querySelector('.sizes-container');
                const newRow = document.createElement('div');
                newRow.className = 'size-row';
                newRow.innerHTML = `
                    <input type="text" name="sizes[]" class="form-control" placeholder="Размер" required>
                    <input type="number" name="quantities[]" class="form-control" placeholder="Количество" min="0" required>
                    <button type="button" class="btn btn-danger remove-size">
                        <i class="fas fa-times"></i>
                    </button>
                `;
                container.appendChild(newRow);
            }
        });
        
        // Удаление размера
        document.addEventListener('click', function(e) {
            if (e.target.classList.contains('remove-size')) {
                e.target.closest('.size-row').remove();
            }
        });
        
        // Добавление изображения
        document.addEventListener('click', function(e) {
            if (e.target.classList.contains('add-image')) {
                const container = e.target.closest('.images-container, .new-images-container');
                const isNewContainer = container.classList.contains('new-images-container');
                
                const newGroup = document.createElement('div');
                newGroup.className = 'image-input-group';
                newGroup.innerHTML = `
                    <input type="text" name="${isNewContainer ? 'new_images[]' : 'images[]'}" class="form-control" placeholder="URL изображения" required>
                    <button type="button" class="btn btn-danger remove-image">
                        <i class="fas fa-times"></i>
                    </button>
                `;
                container.insertBefore(newGroup, e.target);
            }
        });
        
        // Удаление изображения
        document.addEventListener('click', function(e) {
            if (e.target.classList.contains('remove-image')) {
                e.target.closest('.image-input-group').remove();
            }
        });
        
        // Подтверждение удаления
        document.addEventListener('click', function(e) {
            if (e.target.closest('a[href*="delete_"]')) {
                return confirm('Вы уверены, что хотите выполнить это действие?');
            }
        });
    });
</script>
</body>
</html>