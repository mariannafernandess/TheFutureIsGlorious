<?php
require_once '../backend/helpers.php';
requireLogin();

$user = currentUser();
$pdo = databaseConnection();
$userId = $user['id'];

$visionCountStatement = $pdo->prepare('SELECT COUNT(*) FROM vision_boards WHERE user_id = ?');
$visionCountStatement->execute([$userId]);
$visionCount = (int) $visionCountStatement->fetchColumn();

$wishlistStatement = $pdo->prepare('SELECT COUNT(*) FROM wishlist_products WHERE user_id = ?');
$wishlistStatement->execute([$userId]);
$wishlistCount = (int) $wishlistStatement->fetchColumn();

$goalStatement = $pdo->prepare(
    'SELECT
        SUM(completed = 0) AS pending,
        SUM(completed = 1) AS completed
     FROM goals WHERE user_id = ?'
);
$goalStatement->execute([$userId]);
$goalCounts = $goalStatement->fetch();
$completedGoals = (int) ($goalCounts['completed'] ?? 0);
$pendingGoals = (int) ($goalCounts['pending'] ?? 0);

$boards = $pdo->prepare(
    'SELECT id, title, board_type FROM vision_boards WHERE user_id = ? ORDER BY updated_at DESC LIMIT 1'
);
$boards->execute([$userId]);
$featuredBoard = $boards->fetch();

$featuredElements = [];
if ($featuredBoard) {
    $featuredElementsStmt = $pdo->prepare(
        'SELECT element_type, content, pos_x, pos_y, width, height, z_index
         FROM vision_elements
         WHERE board_id = ?
         ORDER BY z_index ASC, id ASC'
    );
    $featuredElementsStmt->execute([(int) $featuredBoard['id']]);
    $featuredElements = $featuredElementsStmt->fetchAll();
}

$products = $pdo->prepare(
    'SELECT name, store, image_url FROM wishlist_products
     WHERE user_id = ? AND acquired = 0 ORDER BY created_at DESC LIMIT 2'
);
$products->execute([$userId]);
$recentProducts = $products->fetchAll();

$goals = $pdo->prepare(
    'SELECT title, completed FROM goals WHERE user_id = ? ORDER BY completed ASC, created_at DESC LIMIT 3'
);
$goals->execute([$userId]);
$recentGoals = $goals->fetchAll();

$token = csrfToken();
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard | The Future Is Glorious</title>
    <link rel="stylesheet" href="css/dashboard.css">
    <link rel="stylesheet" href="css/app.css">
</head>
<body>
    <aside class="sidebar" aria-label="Menu principal">
        <a class="brand" href="dashboard.php">
            <span class="brand-mark" aria-hidden="true"><span class="brand-sun"></span><span class="brand-horizon"></span></span>
            <span class="brand-name">THE FUTURE<br><strong>IS GLORIOUS</strong></span>
        </a>
        <nav class="main-nav">
            <a class="nav-link active" href="dashboard.php"><span class="nav-icon nav-icon-dashboard"></span>Dashboard</a>
            <a class="nav-link" href="vision.php"><span class="nav-icon nav-icon-vision"></span>My Vision</a>
            <a class="nav-link" href="wishlist.php"><span class="nav-icon nav-icon-wishlist"></span>My Wishlist</a>
            <a class="nav-link" href="goals.php"><span class="nav-icon nav-icon-goals"></span>My Goals</a>
        </nav>
        <a class="profile" href="profile.php">
            <?= avatarMarkup($user['name'], 'profile-avatar') ?>
            <span><strong><?= h($user['name']) ?></strong><small>Meu perfil</small></span>
        </a>
    </aside>

    <main class="dashboard">
        <header class="topbar">
            <button class="menu-button" type="button" aria-label="Abrir menu"><span></span><span></span><span></span></button>
            <p><?= h(date('l, F j')) ?></p>
            <a class="add-button" href="vision.php" aria-label="Adicionar novo">+</a>
        </header>

        <section class="welcome">
            <div>
                <p class="eyebrow">Bem-vinda de volta</p>
                <h1>A vida que voce imagina<br><em>comeca aqui.</em></h1>
            </div>
            <blockquote>“A place to dream.<br>A space to become.”</blockquote>
        </section>

        <section class="dashboard-grid">
            <article class="featured-panel">
                <div class="panel-heading">
                    <div><p class="eyebrow">My Vision</p><h2>Painel em destaque</h2></div>
                    <a href="vision.php">Ver todos (<?= $visionCount ?>)</a>
                </div>
                <a class="vision-preview" href="<?= $featuredBoard ? 'board.php?id=' . (int) $featuredBoard['id'] : 'vision.php' ?>">
                    <div class="vision-visual">
                        <?php foreach ($featuredElements as $element): ?>
                            <?php
                                $previewX = round(((int) $element['pos_x'] / 900) * 100, 2);
                                $previewY = round(((int) $element['pos_y'] / 620) * 100, 2);
                                $previewWidth = round(((int) $element['width'] / 900) * 100, 2);
                                $previewHeight = round(((int) $element['height'] / 620) * 100, 2);
                            ?>
                            <span class="dashboard-vision-element dashboard-vision-<?= h($element['element_type']) ?>"
                                  style="left:<?= $previewX ?>%;top:<?= $previewY ?>%;width:<?= $previewWidth ?>%;height:<?= $previewHeight ?>%;z-index:<?= (int) $element['z_index'] ?>">
                                <?php if ($element['element_type'] === 'image'): ?>
                                    <img src="<?= h($element['content']) ?>" alt="">
                                <?php elseif ($element['element_type'] === 'category'): ?>
                                    <?= h($element['content']) ?>
                                <?php else: ?>
                                    <?= h($element['content']) ?>
                                <?php endif; ?>
                            </span>
                        <?php endforeach; ?>

                        <?php if (!$featuredElements): ?>
                            <span class="dashboard-vision-empty"><?= h($featuredBoard['title'] ?? 'Create your vision') ?></span>
                        <?php endif; ?>
                    </div>
                </a>
            </article>

            <aside class="side-content">
                <article class="summary-card wishlist-summary">
                    <div class="summary-heading">
                        <div><p class="eyebrow">My Wishlist</p><h2>Desejos recentes</h2></div>
                        <a href="wishlist.php">Ver tudo (<?= $wishlistCount ?>)</a>
                    </div>
                    <div class="wishlist-preview">
                        <?php if (!$recentProducts): ?>
                            <p class="empty-inline">Nenhum desejo ainda.</p>
                        <?php else: ?>
                            <?php foreach ($recentProducts as $index => $product): ?>
                                <a class="product-card" href="wishlist.php">
                                    <span class="product-image product-image-<?= $index + 1 ?>">
                                        <?php if ($product['image_url']): ?>
                                            <img src="<?= h($product['image_url']) ?>" alt="<?= h($product['name']) ?>" loading="lazy">
                                        <?php endif; ?>
                                    </span>
                                    <span class="product-info"><strong><?= h($product['name']) ?></strong><small><?= h($product['store'] ?: 'Minha wishlist') ?></small></span>
                                </a>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </article>

                <article class="summary-card goals-summary">
                    <div class="summary-heading">
                        <div><p class="eyebrow">My Goals</p><h2>Suas metas</h2></div>
                        <a href="goals.php">Ver todas</a>
                    </div>
                    <div class="goal-progress">
                        <div class="progress-ring"><span><?= $completedGoals ?></span><small>concluidas</small></div>
                        <div class="goal-list">
                            <?php if (!$recentGoals): ?>
                                <p>Nenhuma meta criada.</p>
                            <?php else: ?>
                                <?php foreach ($recentGoals as $goal): ?>
                                    <p><span class="goal-check <?= $goal['completed'] ? 'checked' : '' ?>"></span><?= h($goal['title']) ?></p>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </article>
            </aside>
        </section>

        <nav class="mobile-nav" aria-label="Navegacao mobile">
            <a class="active" href="dashboard.php">Dashboard</a>
            <a href="vision.php">Vision</a>
            <a href="wishlist.php">Wishlist</a>
            <a href="goals.php">Goals</a>
        </nav>
    </main>
</body>
</html>
