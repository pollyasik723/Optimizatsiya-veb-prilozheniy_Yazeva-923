<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';

$products = DB::fetchAll(
    "SELECT p.*, (i.quantity - i.reserved) AS available
     FROM products p
     LEFT JOIN inventory i ON i.product_id = p.id
     WHERE (i.quantity - i.reserved) > 0
     ORDER BY p.category, p.name"
);
$categories = DB::fetchAll(
    "SELECT DISTINCT p.category FROM products p
     LEFT JOIN inventory i ON i.product_id = p.id
     WHERE (i.quantity - i.reserved) > 0 AND p.category IS NOT NULL
     ORDER BY p.category"
);

$favoriteIds = [];
if (isCustomerLoggedIn()) {
    $favs = DB::fetchAll("SELECT product_id FROM favorites WHERE customer_id = ?", [getCustomerId()]);
    $favoriteIds = array_column($favs, 'product_id');
}

$emojiMap = ['Хлеб' => '🍞', 'Выпечка' => '🥐', 'Пирожки' => '🥟', 'Десерты' => '🍰'];
echo "<script>console.log('Пик памяти PHP (Джино): " . round(memory_get_peak_usage() / 1024 / 1024, 2) . " МБ');</script>";
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Хлебный домик — свежая выпечка</title>
    
        <!-- Open Graph и Twitter Card для главной страницы -->
    <meta property="og:type" content="website">
    <meta property="og:title" content="Хлебный домик — свежая выпечка и десерты на заказ в СПб">
    <meta property="og:description" content="Ремесленная пекарня в Санкт-Петербурге: свежий хлеб на закваске, румяные пирожки и корпусные десерты из натурального сливочного масла с доставкой.">
    <meta property="og:image" content="https://ccbad4b00eca.hosting.myjino.ru/assets/img/og-preview.jpeg">
    <meta property="og:url" content="https://ccbad4b00eca.hosting.myjino.ru">
    <meta name="twitter:card" content="summary_large_image">
    <link rel="stylesheet" href="assets/css/style.css">
    
    <!-- Yandex.Metrika counter -->
<script type="text/javascript">
    
    (function(m,e,t,r,i,k,a){
        m[i]=m[i]||function(){(m[i].a=m[i].a||[]).push(arguments)};
        m[i].l=1*new Date();
        for (var j = 0; j < document.scripts.length; j++) {if (document.scripts[j].src === r) { return; }}
        k=e.createElement(t),a=e.getElementsByTagName(t)[0],k.async=1,k.src=r,a.parentNode.insertBefore(k,a)
    })(window, document,'script','https://mc.yandex.ru/metrika/tag.js?id=114394414', 'ym');

    ym(114394414, 'init', {ssr:true, webvisor:true, clickmap:true, ecommerce:"dataLayer", referrer: document.referrer, url: location.href, accurateTrackBounce:true, trackLinks:true});
</script>
<noscript><div><img src="https://mc.yandex.ru/watch/114394414" style="position:absolute; left:-9999px;" alt="" /></div></noscript>
<!-- /Yandex.Metrika counter -->
</head>
<body>
    <header class="site-header">
        <div class="container">
            <div class="header-inner">
                <h1 class="site-logo">🍞 Хлебный домик</h1>
                <nav>
                    <a href="about.php">О нас</a>
                    <a href="article.php">Блог</a>
                    <span id="authLinks">
                        <?php if (isCustomerLoggedIn()): ?>
                            <a href="cabinet.php">Личный кабинет</a>
                            <a href="favorites.php">Избранное</a>
                            <a href="javascript:void(0)" onclick="logout()">Выйти</a>
                        <?php else: ?>
                            <a href="javascript:void(0)" onclick="showAuth('login')">Вход</a>
                            <a href="javascript:void(0)" onclick="showAuth('register')">Регистрация</a>
                        <?php endif; ?>
                    </span>
                    <a href="javascript:void(0)" id="cartBtn" onclick="toggleCart()">Корзина (<span id="cartCount">0</span>)</a>
                </nav>
            </div>
        </div>
    </header>

    <section class="hero">
        <div class="container">
            <h2>Свежая выпечка каждый день</h2>
            <p>Натуральные ингредиенты, ручная работа, тепло домашнего очага</p>
        </div>
    </section>

    <section id="catalog" class="catalog">
        <div class="container">
            <h2>Каталог</h2>

            <?php if (!empty($categories)): ?>
                <div class="category-filters">
                    <button class="filter-btn active" data-category="all">Всё</button>
                    <?php foreach ($categories as $cat): ?>
                        <button class="filter-btn" data-category="<?= htmlspecialchars($cat['category']) ?>">
                            <?= htmlspecialchars($cat['category']) ?>
                        </button>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <div class="products-grid" id="productsGrid">
                <?php foreach ($products as $p):
                    $isFav = in_array($p['id'], $favoriteIds);
                ?>
                    <div class="product-card" data-category="<?= htmlspecialchars($p['category'] ?? '') ?>">
                        <div class="product-image">
    <?php if (!empty($p['image']) && strpos($p['image'], 'unsplash') === false): ?>
        <!-- Добавлены width, height и пример адаптивного srcset -->
        <img src="<?= htmlspecialchars($p['image']) ?>" 
            srcset="<?= htmlspecialchars($p['image']) ?> 1x, <?= htmlspecialchars($p['image']) ?> 2x" 
             alt="<?= htmlspecialchars($p['name']) ?>" 
             width="280" 
             height="200" 
             loading="lazy">
    <?php else: ?>
        <span class="emoji"><?= $emojiMap[$p['category']] ?? '🥖' ?></span>
    <?php endif; ?>
</div>
                        <div class="product-info">
                            <h3><?= htmlspecialchars($p['name']) ?></h3>
                            <p class="product-desc"><?= htmlspecialchars($p['description']) ?></p>
                            <div class="product-bottom">
                                <span class="product-price"><?= number_format($p['price'], 2) ?> ₽</span>
                                <button class="btn-add" onclick="addToCart(<?= $p['id'] ?>, '<?= htmlspecialchars(addslashes($p['name'])) ?>', <?= $p['price'] ?>)">В корзину</button>
                            </div>
                            <div class="product-fav">
                                <button class="btn-fav <?= $isFav ? 'active' : '' ?>" onclick="toggleFav(<?= $p['id'] ?>, this)" title="В избранное">♥</button>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Корзина -->
    <div id="cartModal" class="modal" style="display:none">
        <div class="modal-content">
            <span class="modal-close" onclick="toggleCart()">&times;</span>
            <h2>Корзина</h2>
            <div id="cartItems"></div>
            <div id="cartTotal" class="cart-total"></div>
            <button class="btn btn-primary w-100 mt-2" onclick="checkout()" id="checkoutBtn" style="display:none">Оформить заказ</button>
        </div>
    </div>

    <!-- Форма оформления -->
    <div id="checkoutModal" class="modal" style="display:none">
        <div class="modal-content" style="max-width:500px">
            <span class="modal-close" onclick="closeCheckout()">&times;</span>
            <h2>Оформление заказа</h2>
<form id="orderForm" onsubmit="submitOrder(event)">
    <div class="form-group">
        <label for="customer_name">Имя *</label>
        <input type="text" id="customer_name" name="customer_name" autocomplete="name" required>
        <div class="error-text"></div>
    </div>
    <div class="form-group">
        <label for="customer_phone">Телефон *</label>
        <input type="tel" id="customer_phone" name="customer_phone" autocomplete="tel" required pattern="(7|8)\d{10}" title="11 цифр, начинается с 7 или 8">
        <div class="error-text"></div>
    </div>
    <div class="form-group">
        <label for="customer_email">Email *</label>
        <input type="email" id="customer_email" name="customer_email" autocomplete="email" required pattern="[^\s@]+@[^\s@]+\.[^\s@]+" title="Введите корректный email (например, user@example.com)">
        <div class="error-text"></div>
    </div>
    <div class="form-group">
        <label for="delivery_address">Адрес доставки *</label>
        <input type="text" id="delivery_address" name="delivery_address" autocomplete="street-address" required>
        <div class="error-text"></div>
    </div>
    <div class="form-group">
        <label for="delivery_date">Дата доставки *</label>
        <input type="date" id="delivery_date" name="delivery_date" required>
        <div class="error-text"></div>
    </div>
    <div class="form-group">
        <label for="comment">Комментарий</label>
        <textarea id="comment" name="comment" rows="3"></textarea>
    </div>
    <button type="submit" class="btn btn-primary w-100">Отправить заказ</button>
</form>
        </div>
    </div>

    <!-- Форма подписки на email-рассылку -->
    <section class="subscribe-section" style="background-color: #fdf6f0; padding: 40px 15px; border-top: 1px solid #eee;">
        <div class="container" style="text-align: center; max-width: 600px; margin: 0 auto;">
            <h3 style="color: #c0392b; margin-bottom: 10px; font-size: 1.5rem;">Получайте свежую выпечку первыми! 🥐</h3>
            <p style="color: #555; margin-bottom: 20px; font-size: 16px;">Подпишитесь и получите <strong>скидку 10%</strong> на первый заказ.</p>
            
            <form id="subscribeForm" style="display: flex; flex-direction: column; gap: 15px; align-items: center;">
                <input type="text" id="sub_name" name="name" placeholder="Ваше имя" required style="width: 100%; max-width: 400px; padding: 12px; border: 1px solid #ddd; border-radius: 6px; font-size: 16px; box-sizing: border-box;">
                <input type="email" id="sub_email" name="email" placeholder="Ваш Email" required style="width: 100%; max-width: 400px; padding: 12px; border: 1px solid #ddd; border-radius: 6px; font-size: 16px; box-sizing: border-box;">
                
                <label style="display: flex; align-items: flex-start; gap: 10px; font-size: 14px; color: #666; text-align: left; max-width: 400px; width: 100%;">
                    <input type="checkbox" id="sub_consent" required style="margin-top: 4px; width: 16px; height: 16px; flex-shrink: 0;">
                    <span>Я согласен на обработку персональных данных и получение рассылок, а также с <a href="#" style="color: #c0392b; text-decoration: underline;">политикой обработки персональных данных</a></span>
                </label>
                
                <button type="submit" id="subBtn" disabled style="background-color: #c0392b; color: white; border: none; padding: 12px 30px; border-radius: 6px; font-size: 16px; cursor: not-allowed; opacity: 0.5; transition: 0.3s; width: 100%; max-width: 400px; font-weight: bold;">
                    Подписаться
                </button>
            </form>
        </div>
    </section>

    <!-- Скрипт для активации кнопки и отправки -->
    <script>
        const subCheckbox = document.getElementById('sub_consent');
        const subBtn = document.getElementById('subBtn');
        
        subCheckbox.addEventListener('change', function() {
            subBtn.disabled = !this.checked;
            subBtn.style.opacity = this.checked ? '1' : '0.5';
            subBtn.style.cursor = this.checked ? 'pointer' : 'not-allowed';
        });

        document.getElementById('subscribeForm').addEventListener('submit', async function(e) {
            e.preventDefault();
            const email = document.getElementById('sub_email').value;
            const name = document.getElementById('sub_name').value;

            // Клиентская валидация (используем функцию из order_handler.js)
            if (!validateEmail(email)) {
                showNotification('Введите корректный email', true);
                return;
            }

            try {
                const res = await fetch('api/subscribe_api.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ name: name, email: email })
                });
                
                if (!res.ok) throw new Error('Ошибка сервера');
                
                showNotification('Вы успешно подписались!');
                this.reset();
                subBtn.disabled = true;
                subBtn.style.opacity = '0.5';
            } catch (err) {
                showNotification('Ошибка при подписке', true);
            }
        });
    </script>
         
    
    
    <footer class="site-footer">
        <div class="container">
            <p>© 2026 Хлебный домик. Все права защищены.</p>
        </div>
    </footer>

    <!-- Модальное окно авторизации -->
    <div id="authModal" class="modal" style="display:none">
        <div class="modal-content" style="max-width:400px">
            <span class="modal-close" onclick="closeAuth()">&times;</span>
            <div id="authFormContainer"></div>
        </div>
    </div>

    <script src="order_handler.js"></script>
    <script src="assets/js/auth.js"></script>
</body>
</html>
