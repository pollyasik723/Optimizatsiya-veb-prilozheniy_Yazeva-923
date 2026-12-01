<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';

if (!isCustomerLoggedIn()) {
    redirect('index.php');
}

$favorites = DB::fetchAll(
    "SELECT p.*, (i.quantity - i.reserved) AS available
     FROM favorites f
     JOIN products p ON p.id = f.product_id
     LEFT JOIN inventory i ON i.product_id = p.id
     WHERE f.customer_id = ?
     ORDER BY f.created_at DESC",
    [getCustomerId()]
);

$emojiMap = ['Хлеб' => '🍞', 'Выпечка' => '🥐', 'Пирожки' => '🥟', 'Десерты' => '🍰'];
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Избранное — Хлебный домик</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <header class="site-header">
        <div class="container">
            <div class="header-inner">
                <h1 class="site-logo"><a href="index.php" style="color:inherit;text-decoration:none">🍞 Хлебный домик</a></h1>
                <nav>
                    <a href="about.php">О нас</a>
                    <a href="cabinet.php">Личный кабинет</a>
                    <a href="favorites.php">Избранное</a>
                    <a href="javascript:void(0)" onclick="logout()">Выйти</a>
                    <a href="index.php">← На главную</a>
                </nav>
            </div>
        </div>
    </header>

    <section class="catalog">
        <div class="container">
            <h1>Избранное</h1>

            <?php if (empty($favorites)): ?>
                <p class="text-muted">У вас пока нет избранных товаров. <a href="index.php">Перейти в каталог</a></p>
            <?php else: ?>
                <div class="products-grid">
                    <?php foreach ($favorites as $p): ?>
                        <div class="product-card">
                            <div class="product-image">
                            <?php if (!empty($p['image']) && strpos($p['image'], 'unsplash') === false): ?>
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
                                    <button class="btn-fav active" onclick="removeFav(<?= $p['id'] ?>, this)" title="Удалить из избранного">♥</button>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <footer class="site-footer">
        <div class="container">
            <p>© 2026 Хлебный домик. Все права защищены.</p>
        </div>
    </footer>

    <script src="order_handler.js"></script>
    <script>
        async function removeFav(productId, btn) {
            try {
                const res = await fetch('api/favorites_api.php?product_id=' + productId, { method: 'DELETE' });
                if (!res.ok) throw new Error((await res.json()).error);
                const card = btn.closest('.product-card');
                card.style.transition = 'opacity 0.3s';
                card.style.opacity = '0';
                setTimeout(() => card.remove(), 300);
                showNotification('Удалено из избранного');
            } catch (e) {
                showNotification('Ошибка: ' + e.message, true);
            }
        }

        async function logout() {
            try {
                await fetch('api/auth_api.php?action=logout', { method: 'POST' });
                location.href = 'index.php';
            } catch (e) {
                showNotification('Ошибка: ' + e.message, true);
            }
        }
    </script>
</body>
</html>
