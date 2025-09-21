<?php
session_start();
require_once 'connect_pdo.php'; 

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['register_submit'])) {
    // Обработка и очистка введенных данных
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);
    $confirm_password = trim($_POST['confirm_password']);
    $is_admin = 0;
    $error_message = '';

    // Основные проверки
    if (empty($username) || empty($email) || empty($password) || empty($confirm_password)) {
        $error_message = "Все поля обязательны для заполнения.";
    } 
    // Проверка имени пользователя
    elseif (!preg_match('/^[\p{L}\w\d_-]+$/u', $username)) {
        $error_message = "Имя пользователя может содержать только буквы, цифры, дефисы и подчеркивания";
    } elseif (strpos($username, '.') !== false) {
        $error_message = "Имя пользователя не может содержать точку";
    }
    // Проверка длины имени пользователя
    elseif (strlen($username) < 3) {
        $error_message = "Имя пользователя должно быть не короче 3 символов";
    } elseif (strlen($username) > 30) {
        $error_message = "Имя пользователя должно быть не длиннее 30 символов";
    }
    elseif (preg_match_all('/\p{L}/u', $username, $matches) < 3) {
        $error_message = "Имя пользователя должно содержать не менее 3 букв";
    }
    // Проверка паролей
    elseif ($password !== $confirm_password) {
        $error_message = "Пароли не совпадают!";
    } 
    // Проверка сложности пароля
    elseif (strlen($password) < 8) {
        $error_message = "Пароль должен содержать минимум 8 символов";
    } elseif (!preg_match('/[A-ZА-Я]/u', $password)) {
        $error_message = "Пароль должен содержать хотя бы одну заглавную букву";
    } elseif (!preg_match('/[0-9]/', $password)) {
        $error_message = "Пароль должен содержать хотя бы одну цифру";
    } 
    // Проверка формата email
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_message = "Некорректный формат email";
    } else {
        try {
            // Проверка существования email и username
            $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? OR username = ?");
            $stmt->execute([$email, $username]);
            
            if ($stmt->rowCount() > 0) {
                $row = $stmt->fetch();
                if (strcasecmp($row['email'], $email) === 0) {
                    $error_message = "Пользователь с таким email уже существует.";
                } else {
                    $error_message = "Имя пользователя уже занято.";
                }
            } else {
                // Хеширование пароля
                $password_hash = password_hash($password, PASSWORD_DEFAULT);
                
                // Создание нового пользователя
                $insert_stmt = $pdo->prepare("INSERT INTO users (username, email, password, is_admin) VALUES (?, ?, ?, ?)");
                $insert_stmt->execute([$username, $email, $password_hash, $is_admin]);
                
                $_SESSION['username'] = $username;
                header("Location: kabinet.php");
                exit();
            }
        } catch (PDOException $e) {
            $error_message = "Ошибка при регистрации: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Регистрация</title>
    <style>
        :root {
            --gold: #D4AF37;
            --dark-gold: #b8982d;
            --light-bg: #FFF9E6;
        }
        
        body {
            font-family: 'Montserrat', sans-serif;
            background-color: #f8f8f8;
            color: #1a1a1a;
            line-height: 1.6;
            margin: 0;
            padding: 0;
        }
        
        /* Контейнер формы */
        .registration-container {
            max-width: 500px;
            margin: 80px auto 40px;
            padding: 40px;
            background: var(--light-bg);
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(212, 175, 55, 0.15);
            position: relative;
        }
        
        .registration-container:before {
            content: '';
            position: absolute;
            top: -3px;
            left: 0;
            right: 0;
            height: 3px;
            background: linear-gradient(90deg, 
                transparent 20%, 
                var(--gold) 40%, 
                var(--dark-gold) 60%, 
                transparent 80%
            );
        }
        .hint {
            font-size: 13px;
            color: #666;
            margin-top: 4px;
            padding-left: 5px;
        }
        
        .crystal {
            position: absolute;
            top: -8px;
            left: 50%;
            transform: translateX(-50%);
            width: 16px;
            height: 16px;
            background: url('data:image/svg+xml,<svg viewBox="0 0 24 24" fill="%23D4AF37" xmlns="http://www.w3.org/2000/svg"><path d="M12 1L3 5v6c0 5.55 3.84 10.74 9 12 5.16-1.26 9-6.45 9-12V5l-9-4z"/></svg>');
            animation: sparkle 2s infinite;
        }
        
        .registration-container h2 {
            text-align: center;
            color: #1a1a1a;
            margin-bottom: 30px;
            font-weight: 600;
            font-size: 28px;
        }
        
        .registration-form {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }
        
        .form-group {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }
        
        .form-group label {
            font-weight: 500;
            color: #1a1a1a;
            padding-left: 5px;
        }
        
        .form-group input {
            padding: 14px 18px;
            border: 1px solid #e0d6b8;
            border-radius: 10px;
            background: #fff;
            font-size: 16px;
            transition: all 0.3s ease;
        }
        
        .form-group input:focus {
            border-color: var(--gold);
            box-shadow: 0 0 0 3px rgba(212, 175, 55, 0.2);
            outline: none;
        }
        
        .submit-btn {
            background: linear-gradient(135deg, var(--gold), var(--dark-gold));
            color: white;
            border: none;
            padding: 16px;
            border-radius: 10px;
            font-size: 18px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-top: 10px;
            box-shadow: 0 4px 10px rgba(212, 175, 55, 0.3);
        }
        
        .submit-btn:hover {
            background: linear-gradient(135deg, var(--dark-gold), #9c7f25);
            transform: translateY(-2px);
            box-shadow: 0 6px 15px rgba(212, 175, 55, 0.4);
        }
        
        .register-link {
            text-align: center;
            margin-top: 25px;
            padding-top: 20px;
            border-top: 1px solid #e0d6b8;
        }
        
        .register-link h3 {
            margin-bottom: 10px;
            font-weight: 500;
        }
        
        .register-link a {
            color: var(--dark-gold);
            font-weight: 600;
            text-decoration: none;
            transition: all 0.3s ease;
        }
        
        .register-link a:hover {
            color: #9c7f25;
            text-decoration: underline;
        }
        
        .error-message {
            color: #e74c3c;
            background: rgba(231, 76, 60, 0.1);
            padding: 14px;
            border-radius: 8px;
            margin-bottom: 20px;
            text-align: center;
            border: 1px solid rgba(231, 76, 60, 0.2);
            font-weight: 500;
        }
        
        @media (max-width: 768px) {
            .registration-container {
                margin: 60px 20px 30px;
                padding: 30px 20px;
            }
        }
        
        @media (max-width: 480px) {
            .registration-container {
                margin: 40px 15px 25px;
                padding: 25px 15px;
            }
            
            .registration-container h2 {
                font-size: 24px;
            }
            
            .submit-btn {
                padding: 14px;
                font-size: 16px;
            }
        }
    </style>
</head>
<body>
<?php include('header.php'); ?>

<div class="registration-container">
    <div class="crystal"></div>
    
    <h2>Зарегистрироваться</h2>
    
    <?php if(!empty($error_message)): ?>
        <div class="error-message"><?= htmlspecialchars($error_message) ?></div>
    <?php endif; ?>

    <form method="POST" action="" class="registration-form">
        <div class="form-group">
            <label for="username">Имя пользователя:</label>
            <input type="text" id="username" name="username" 
                   value="<?= isset($_POST['username']) ? htmlspecialchars($_POST['username']) : '' ?>" 
                   required
                   pattern="[\p{L}\w\d_-]+"
                   title="Буквы, цифры, дефисы и подчеркивания">
            
        </div>

        <div class="form-group">
            <label for="email">Email:</label>
            <input type="email" id="email" name="email" 
                   value="<?= isset($_POST['email']) ? htmlspecialchars($_POST['email']) : '' ?>" 
                   required>
        </div>

        <div class="form-group">
            <label for="password">Пароль:</label>
            <input type="password" id="password" name="password" required 
                   placeholder="Минимум 8 символов, заглавная буква и цифра">
        </div>

        <div class="form-group">
            <label for="confirm_password">Подтвердите пароль:</label>
            <input type="password" id="confirm_password" name="confirm_password" required>
        </div>

        <input type="submit" name="register_submit" value="Зарегистрироваться" class="submit-btn">
    </form>

    <div class="register-link">
        <h3>Уже зарегистрированы?</h3>
        <a href="vhod.php">Войти в аккаунт</a>
    </div>
</div>

<?php include('footer.php'); ?>
</body>
</html>