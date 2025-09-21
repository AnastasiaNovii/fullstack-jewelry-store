<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>JEWSTORE - Хранение и уход</title>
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
  ul li {
    list-style: none;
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
  }
  .page-hero {
    background: linear-gradient(rgba(0, 0, 0, 0.7)), url('img/about2.jpg') no-repeat center center/cover;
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
  }
  .hero-content p {
    font-size: 1.4rem;
    margin-bottom: 30px;
    max-width: 700px;
    margin-left: auto;
    margin-right: auto;
  }
      
  .section {
    max-width: 1200px;
    margin: 0 auto;
    padding: 60px 20px;
  }
  .section-title {
    font-family: 'Playfair Display', serif;
    font-size: 2.5rem;
    text-align: center;
    margin: 0 0 50px;
    position: relative;
    padding-bottom: 20px;
    color: var(--text-dark);
  }
  .section-title:after {
    content: '';
    position: absolute;
    bottom: 0;
    left: 45%;
    width: 100px;
    height: 3px;
    background: linear-gradient(to right, transparent, var(--gold), transparent);
  }

  .care-tabs {
    display: flex;
    flex-wrap: wrap;
    justify-content: center;
    margin-bottom: 40px;
    gap: 15px;
  }
  .tab-btn {
    padding: 12px 30px;
    background: var(--light-gold);
    border: none;
    border-radius: 30px;
    font-family: 'Montserrat', sans-serif;
    font-weight: 500;
    font-size: 1rem;
    cursor: pointer;
  }
  .tab-content {
    display: none;
  }
  
  .tab-radio {
    display: none;
  }
  
  #gold-radio:checked ~ .tab-content#gold-tab,
  #silver-radio:checked ~ .tab-content#silver-tab,
  #diamonds-radio:checked ~ .tab-content#diamonds-tab {
    display: block;
  }
  
  #gold-radio:checked ~ .care-tabs label[for="gold-radio"],
  #silver-radio:checked ~ .care-tabs label[for="silver-radio"],
  #diamonds-radio:checked ~ .care-tabs label[for="diamonds-radio"] {
    background: var(--gold);
    color: white;
  }
  
  .tab-btn:hover {
    background: var(--gold);
    color: white;
  }
  
  .care-content {
    background: white;
    border-radius: 10px;
    padding: 40px;
    box-shadow: var(--shadow);
    margin-bottom: 40px;
  }
  .care-content h3 {
    font-size: 1.8rem;
    margin-bottom: 20px;
    color: var(--dark-gold);
    display: flex;
    align-items: center;
    gap: 15px;
  }
  .care-content h3 i {
    color: var(--gold);
  }
  .care-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
    gap: 30px;
    margin-top: 30px;
  }
  .care-card {
    background: var(--light-gold);
    border-radius: 10px;
    padding: 30px;
    text-align: center;
    box-shadow: var(--shadow);
  }

  .care-icon {
    font-size: 2.5rem;
    color: var(--gold);
    margin-bottom: 20px;
  }
  
  .care-card h4 {
    font-size: 1.4rem;
    margin-bottom: 15px;
  }
  
  .care-card p {
    color: var(--text-light);
    line-height: 1.7;
  }
  
  .storage-section {
    background: var(--light-gold);
    border-radius: 10px;
    padding: 40px;
    margin-top: 50px;
    box-shadow: var(--shadow);
  }
  
  .storage-container {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
    gap: 40px;
    margin-top: 30px;
  }
  
  .storage-card {
    background: white;
    border-radius: 10px;
    padding: 30px;
    box-shadow: var(--shadow);
  }
  
  .storage-card h4 {
    font-size: 1.4rem;
    margin-bottom: 20px;
    color: var(--dark-gold);
    display: flex;
    align-items: center;
    gap: 10px;
  }
  
  .storage-card h4 i {
    color: var(--gold);
  }
  
  .storage-card ul {
    padding-left: 20px;
  }
  
  .storage-card li {
    margin-bottom: 10px;
    position: relative;
    padding-left: 25px;
  }
  
  .storage-card li:before {
    content: '•';
    color: var(--gold);
    position: absolute;
    left: 0;
    font-size: 1.5rem;
    top: -5px;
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
    
    .nav-menu {
      display: none;
    }
    
    .care-content, .storage-card {
      padding: 25px 20px;
    }
    
    .care-tabs {
      flex-direction: column;
      align-items: center;
      gap: 10px;
    }
    
    .tab-btn {
      width: 100%;
      max-width: 300px;
      text-align: center;
    }
  }
  
  @media (max-width: 480px) {
    .page-hero {
      margin-top: 90px;
    }
    .hero-content h1 {
      font-size: 2.2rem;
    }
    
    .section-title {
      font-size: 1.8rem;
    }
    
    .cta-section {
      padding: 60px 20px;
    }
    
    .cta-content h2 {
      font-size: 2.2rem;
    }
  }
</style>
</head>
<body>
<?php include('header.php'); ?>

<main>
  <section class="page-hero care-hero">
    <div class="hero-content">
      <h1>Хранение и уход</h1>
      <p>Сохраните красоту ваших украшений на долгие годы</p>
    </div>
  </section>

  <section class="section">    
    <input type="radio" name="tabs" id="gold-radio" class="tab-radio" checked>
    <input type="radio" name="tabs" id="silver-radio" class="tab-radio">
    <input type="radio" name="tabs" id="diamonds-radio" class="tab-radio">
    
    <div class="care-tabs">
      <label for="gold-radio" class="tab-btn">Золото</label>
      <label for="silver-radio" class="tab-btn">Серебро</label>
      <label for="diamonds-radio" class="tab-btn">Бриллианты</label>
    </div>
    
    <div class="tab-content" id="gold-tab">
      <div class="care-content">
        <h3><i class="fas fa-crown"></i> Уход за золотыми украшениями</h3>
        <p>Золото - прочный металл, но требует бережного обращения:</p>
        
        <div class="care-grid">
          <div class="care-card">
            <div class="care-icon"><i class="fas fa-hand-sparkles"></i></div>
            <h4>Чистка</h4>
            <p>Используйте мягкую щетку с мыльным раствором. Тщательно промывайте и высушивайте мягкой тканью.</p>
          </div>
          
          <div class="care-card">
            <div class="care-icon"><i class="fas fa-ban"></i></div>
            <h4>Что избегать</h4>
            <p>Химикаты, косметика, парфюмерия. Снимайте украшения перед уборкой, плаванием и спортом.</p>
          </div>
          
          <div class="care-card">
            <div class="care-icon"><i class="fas fa-star"></i></div>
            <h4>Полировка</h4>
            <p>Для восстановления блеска используйте специальную полировальную салфетку для золота.</p>
          </div>
        </div>
      </div>
    </div>
    
    <div class="tab-content" id="silver-tab">
      <div class="care-content">
        <h3><i class="fas fa-moon"></i> Уход за серебряными украшениями</h3>
        <p>Серебро склонно к окислению, но при правильном уходе сохраняет красоту:</p>
        
        <div class="care-grid">
          <div class="care-card">
            <div class="care-icon"><i class="fas fa-wind"></i></div>
            <h4>Предотвращение потемнения</h4>
            <p>Храните в сухом месте в антиоксидантной упаковке. Избегайте контакта с серой.</p>
          </div>
          
          <div class="care-card">
            <div class="care-icon"><i class="fas fa-broom"></i></div>
            <h4>Чистка</h4>
            <p>Используйте специальные салфетки для серебра или зубную пасту без абразивов.</p>
          </div>
          
          <div class="care-card">
            <div class="care-icon"><i class="fas fa-prescription-bottle"></i></div>
            <h4>Профессиональный уход</h4>
            <p>Раз в 6 месяцев приносите украшения для профессиональной чистки в нашем сервисе.</p>
          </div>
        </div>
      </div>
    </div>
    
    <div class="tab-content" id="diamonds-tab">
      <div class="care-content">
        <h3><i class="fas fa-gem"></i> Уход за бриллиантами</h3>
        <p>Бриллианты требуют особого внимания для сохранения их блеска:</p>
        
        <div class="care-grid">
          <div class="care-card">
            <div class="care-icon"><i class="fas fa-shower"></i></div>
            <h4>Регулярная чистка</h4>
            <p>Чистите бриллианты мягкой щеткой в теплой мыльной воде каждые 2 недели.</p>
          </div>
          
          <div class="care-card">
            <div class="care-icon"><i class="fas fa-microscope"></i></div>
            <h4>Проверка закрепки</h4>
            <p>Регулярно проверяйте надежность закрепки камней у ювелира.</p>
          </div>
          
          <div class="care-card">
            <div class="care-icon"><i class="fas fa-hands"></i></div>
            <h4>Бережное отношение</h4>
            <p>Снимайте украшения при работе с химикатами и во время физической активности.</p>
          </div>
        </div>
      </div>
    </div>
    
    <div class="storage-section">
      <h2 class="section-title">Правила хранения</h2>
      <p>Правильное хранение - залог долговечности ваших украшений:</p>
      
      <div class="storage-container">
        <div class="storage-card">
          <h4><i class="fas fa-box"></i> Индивидуальное хранение</h4>
          <ul>
            <li>Храните каждое украшение отдельно</li>
            <li>Используйте бархатные мешочки или шкатулки с мягкими отделениями</li>
            <li>Избегайте пластиковых пакетов</li>
            <li>Цепочки храните в расправленном виде</li>
          </ul>
        </div>
        
        <div class="storage-card">
          <h4><i class="fas fa-sun"></i> Условия окружающей среды</h4>
          <ul>
            <li>Храните в сухом месте при комнатной температуре</li>
            <li>Избегайте прямых солнечных лучей</li>
            <li>Поддерживайте умеренную влажность</li>
            <li>Держите подальше от источников тепла</li>
          </ul>
        </div>
        
        <div class="storage-card">
          <h4><i class="fas fa-gem"></i> Для драгоценных камней</h4>
          <ul>
            <li>Храните отдельно от других украшений</li>
            <li>Используйте шкатулки с мягкими стенками</li>
            <li>Для бриллиантов - отдельные ячейки</li>
            <li>Жемчуг храните в тканевых мешочках</li>
          </ul>
        </div>
      </div>
    </div>
  </section>
</main>

<?php include('footer.php'); ?>
</body>
</html>