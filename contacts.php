<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Контакты | JEWSTORE - Ювелирные украшения</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
  <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700&family=Playfair+Display:wght@400;600;700&display=swap" rel="stylesheet">
  <style>
    :root {
      --gold: #D4AF37;
      --dark-gold: #C5A220;
      --light-gold: #f8f4e9;
      --light-gray: #f8f9fa;
      --shadow: 0 10px 30px rgba(0,0,0,0.1);
      --text-dark: #1a1a1a;
      --text-light: #555;
    }
    
    * {
      box-sizing: border-box;
      margin: 0;
      padding: 0;
    }

    body {
      font-family: 'Montserrat', sans-serif;
      color: var(--text-dark);
      line-height: 1.6;
      background-color: #fff;
    }

    a {
      text-decoration: none;
      color: inherit;
      transition: color 0.3s ease;
    }
    
    .contact-hero {
      background: linear-gradient(rgba(0, 0, 0, 0.5), rgba(0, 0, 0, 0.5)), url('https://images.unsplash.com/photo-1602173574767-37ac01994b2a?ixlib=rb-4.0.3&auto=format&fit=crop&w=1950&q=80') no-repeat center center/cover;
      height: 60vh;
      display: flex;
      align-items: center;
      justify-content: center;
      text-align: center;
      color: white;
      padding: 0 20px;
    }
    
    .hero-content {
      max-width: 800px;
    }
    
    .hero-content h1 {
      font-family: 'Playfair Display', serif;
      font-size: 4rem;
      margin-bottom: 20px;
      letter-spacing: 2px;
      text-shadow: 0 2px 10px rgba(0,0,0,0.3);
    }
    
    .hero-content p {
      font-size: 1.4rem;
      margin-bottom: 30px;
      max-width: 700px;
      margin-left: auto;
      margin-right: auto;
    }
    
    .section-title {
      font-family: 'Playfair Display', serif;
      font-size: 2.5rem;
      text-align: center;
      margin: 60px 0 40px;
      position: relative;
      padding-bottom: 20px;
      color: var(--text-dark);
    }
    
    .section-title:after {
      content: '';
      position: absolute;
      bottom: 0;
      left: 50%;
      transform: translateX(-50%);
      width: 100px;
      height: 3px;
      background: linear-gradient(to right, transparent, var(--gold), transparent);
    }
    
    .contact-container {
      max-width: 1200px;
      margin: 0 auto;
      padding: 0 20px;
      display: grid;
      grid-template-columns: 1fr;
      gap: 60px;
      margin-bottom: 80px;
    }
    
    .contact-info {
      padding: 40px;
      background: var(--light-gold);
      border-radius: 10px;
      box-shadow: var(--shadow);
    }
    
    .contact-item {
      display: flex;
      align-items: flex-start;
      margin-bottom: 30px;
      padding-bottom: 30px;
      border-bottom: 1px solid rgba(0,0,0,0.05);
    }
    
    .contact-item:last-child {
      border-bottom: none;
      margin-bottom: 0;
      padding-bottom: 0;
    }
    
    .contact-icon {
      width: 60px;
      height: 60px;
      background: var(--gold);
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      color: white;
      font-size: 1.5rem;
      margin-right: 20px;
      flex-shrink: 0;
    }
    
    .contact-details h3 {
      font-size: 1.4rem;
      margin-bottom: 10px;
      color: var(--dark-gold);
    }
    
    .contact-details p {
      color: var(--text-light);
      margin-bottom: 5px;
      line-height: 1.7;
    }
    
    .contact-details a {
      color: var(--gold);
      transition: all 0.3s;
      display: inline-block;
    }
    
    .contact-details a:hover {
      color: var(--dark-gold);
      transform: translateX(5px);
    }
    
    .map-section {
      margin-bottom: 80px;
      padding: 0 20px;
    }
    
    .map-container {
      height: 500px;
      border-radius: 10px;
      overflow: hidden;
      box-shadow: var(--shadow);
      margin: 0 auto;
      max-width: 1200px;
      background: var(--light-gold);
    }
    
    #interactive-map {
      width: 100%;
      height: 100%;
      border: none;
      border-radius: 10px;
    }
    
    .hours-section {
      background: var(--light-gold);
      padding: 60px 0;
      margin-bottom: 80px;
    }
    
    .hours-container {
      max-width: 1200px;
      margin: 0 auto;
      padding: 0 20px;
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
      gap: 40px;
    }
    
    .hours-card {
      background: white;
      padding: 40px 30px;
      border-radius: 10px;
      box-shadow: var(--shadow);
      text-align: center;
      transition: transform 0.3s ease;
    }
    
    .hours-card:hover {
      transform: translateY(-10px);
    }
    
    .hours-icon {
      font-size: 3rem;
      color: var(--gold);
      margin-bottom: 20px;
    }
    
    .hours-card h3 {
      font-size: 1.6rem;
      margin-bottom: 25px;
      color: var(--text-dark);
      position: relative;
      padding-bottom: 15px;
    }
    
    .hours-card h3:after {
      content: '';
      position: absolute;
      bottom: 0;
      left: 50%;
      transform: translateX(-50%);
      width: 50px;
      height: 2px;
      background: var(--gold);
    }
    
    .hours-list {
      list-style: none;
    }
    
    .hours-list li {
      display: flex;
      justify-content: space-between;
      padding: 12px 0;
      border-bottom: 1px dashed rgba(0,0,0,0.1);
    }
    
    .hours-list li:last-child {
      border-bottom: none;
    }
    
    .hours-list li span {
      font-weight: 500;
    }
    
    @media (max-width: 1024px) {
      .hero-content h1 {
        font-size: 3.5rem;
      }
    }
    
    @media (max-width: 768px) {
      .hero-content h1 {
        font-size: 2.8rem;
      }
      
      .hero-content p {
        font-size: 1.2rem;
      }
      
      .section-title {
        font-size: 2rem;
      }
      
      .map-container {
        height: 400px;
      }
      
      .contact-info {
        padding: 25px;
      }
      
      .contact-item {
        flex-direction: column;
        align-items: center;
        text-align: center;
      }
      
      .contact-icon {
        margin-right: 0;
        margin-bottom: 15px;
      }
    }
    
    @media (max-width: 480px) {
      .hero-content h1 {
        font-size: 2.2rem;
      }
      
      .section-title {
        font-size: 1.8rem;
      }
      
      .map-container {
        height: 300px;
      }
    }
  </style>
</head>
<body>
<?php include('header.php'); ?>

<section class="contact-hero">
  <div class="hero-content">
    <h1>Наши контакты</h1>
    <p>Мы всегда рады общению и готовы ответить на все ваши вопросы</p>
  </div>
</section>

<section class="contact-container">
  <div class="contact-info">
    <h2 class="section-title">Как с нами связаться</h2>
    
    <div class="contact-item">
      <div class="contact-icon">
        <i class="fas fa-map-marker-alt"></i>
      </div>
      <div class="contact-details">
        <h3>Наши бутики</h3>
        <p><strong>Москва:</strong> ул. Тверская, д. 12, ТЦ "Европейский"</p>
        <p><strong>Санкт-Петербург:</strong> Невский проспект, д. 45</p>
        <p><strong>Екатеринбург:</strong> ул. Вайнера, д. 10, ТРЦ "Гринвич"</p>
      </div>
    </div>
    
    <div class="contact-item">
      <div class="contact-icon">
        <i class="fas fa-phone-alt"></i>
      </div>
      <div class="contact-details">
        <h3>Телефоны</h3>
        <p><strong>Единый номер:</strong> <a href="tel:+78005553535">8 (800) 555-35-35</a></p>
        <p><strong>Москва:</strong> <a href="tel:+74951234567">+7 (495) 123-45-67</a></p>
        <p><strong>Санкт-Петербург:</strong> <a href="tel:+78121234567">+7 (812) 123-45-67</a></p>
      </div>
    </div>
    
    <div class="contact-item">
      <div class="contact-icon">
        <i class="fas fa-envelope"></i>
      </div>
      <div class="contact-details">
        <h3>Электронная почта</h3>
        <p><strong>Общие вопросы:</strong> <a href="mailto:info@jewstore.ru">info@jewstore.ru</a></p>
        <p><strong>Сотрудничество:</strong> <a href="mailto:partners@jewstore.ru">partners@jewstore.ru</a></p>
        <p><strong>Карьера:</strong> <a href="mailto:career@jewstore.ru">career@jewstore.ru</a></p>
      </div>
    </div>
    
    <div class="contact-item">
      <div class="contact-icon">
        <i class="fas fa-headset"></i>
      </div>
      <div class="contact-details">
        <h3>Служба поддержки</h3>
        <p>Пн-Пт: 9:00 - 21:00</p>
        <p>Сб-Вс: 10:00 - 20:00</p>
        <p><a href="mailto:support@jewstore.ru">support@jewstore.ru</a></p>
      </div>
    </div>
  </div>
</section>

<section class="map-section">
  <h2 class="section-title">Найти нас на карте</h2>
  <div class="map-container">
    <iframe id="interactive-map" src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d2245.372789924779!2d37.61782631582989!3d55.75582668055315!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x46b54a5a738fa419%3A0x7c347d506f52311f!2z0JrRgNCw0YHQvdC-0Y_RgNGB0LrQsNGPINC90LAg0JjQstCw0L3QvtCy0LDRgtC10LvRjNGB0LrQuNC5INGA0LDQudC-0L0sIDEy!5e0!3m2!1sru!2sru!4v1582817641197!5m2!1sru!2sru" 
    frameborder="0" allowfullscreen="" loading="lazy"></iframe>
  </div>
</section>

<section class="hours-section">
  <h2 class="section-title">Часы работы</h2>
  <div class="hours-container">
    <div class="hours-card">
      <div class="hours-icon">
        <i class="far fa-clock"></i>
      </div>
      <h3>Магазины</h3>
      <ul class="hours-list">
        <li><span>Понедельник-Пятница:</span> 10:00 - 21:00</li>
        <li><span>Суббота:</span> 11:00 - 20:00</li>
        <li><span>Воскресенье:</span> 11:00 - 19:00</li>
      </ul>
    </div>
    
    <div class="hours-card">
      <div class="hours-icon">
        <i class="fas fa-headset"></i>
      </div>
      <h3>Служба поддержки</h3>
      <ul class="hours-list">
        <li><span>Понедельник-Пятница:</span> 9:00 - 21:00</li>
        <li><span>Суббота-Воскресенье:</span> 10:00 - 20:00</li>
      </ul>
    </div>
  </div>
</section>
<?php include('footer.php'); ?>


<script>
  function adjustMapHeight() {
    const map = document.getElementById('interactive-map');
    if (window.innerWidth < 768) {
      map.style.height = '300px';
    } else {
      map.style.height = '500px';
    }
  }

  window.addEventListener('load', adjustMapHeight);
  window.addEventListener('resize', adjustMapHeight);
</script>
</body>
</html>