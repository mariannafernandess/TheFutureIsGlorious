<?php
require_once '../backend/helpers.php';
requireLogin();

$pdo = databaseConnection();
$userId = currentUser()['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'add-collection') {
        $name = trim($_POST['name'] ?? '');
        if ($name !== '') {
            $pdo->prepare('INSERT INTO wishlist_collections (user_id, name) VALUES (?, ?)')->execute([$userId, $name]);
        }
    } elseif ($action === 'add-product') {
        $name = trim($_POST['name'] ?? '');
        $store = trim($_POST['store'] ?? '');
        $price = trim($_POST['price'] ?? '');
        $imageUrl = trim($_POST['image_url'] ?? '');
        $productUrl = trim($_POST['product_url'] ?? '');

        if ($name !== '') {
            $price = trim($_POST['price'] ?? '') !== '' ? (float) $_POST['price'] : null;
            $pdo->prepare(
                'INSERT INTO wishlist_products
                 (user_id, collection_id, name, store, price, image_url, product_url)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            )->execute([
                $userId,
                $_POST['collection_id'] ? (int) $_POST['collection_id'] : null,
                $name,
                trim($_POST['store'] ?? '') ?: null,
                $price,
                trim($_POST['image_url'] ?? '') ?: null,
                trim($_POST['product_url'] ?? '') ?: null,
            ]);
        }
    } elseif ($action === 'toggle-acquired') {
        $pdo->prepare(
            'UPDATE wishlist_products SET acquired = 1 - acquired WHERE id = ? AND user_id = ?'
        )->execute([(int) $_POST['id'], $userId]);
    } elseif ($action === 'delete-product') {
        $pdo->prepare('DELETE FROM wishlist_products WHERE id = ? AND user_id = ?')
            ->execute([(int) $_POST['id'], $userId]);
    } elseif ($action === 'delete-collection') {
        $pdo->prepare('DELETE FROM wishlist_collections WHERE id = ? AND user_id = ?')
            ->execute([(int) $_POST['id'], $userId]);
    }

    redirect('wishlist.php');
}

$collections = $pdo->prepare('SELECT * FROM wishlist_collections WHERE user_id = ? ORDER BY created_at DESC');
$collections->execute([$userId]);
$collections = $collections->fetchAll();

$products = $pdo->prepare(
    'SELECT p.*, c.name AS collection_name
     FROM wishlist_products p
     LEFT JOIN wishlist_collections c ON c.id = p.collection_id
     WHERE p.user_id = ? ORDER BY p.acquired ASC, p.created_at DESC'
);
$products->execute([$userId]);
$products = $products->fetchAll();
$token = csrfToken();
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Wishlist | The Future Is Glorious</title>
    <link rel="stylesheet" href="css/dashboard.css">
    <link rel="stylesheet" href="css/app.css">
</head>
<body>
    <aside class="sidebar">
        <a class="brand" href="dashboard.php"><span class="brand-mark"><span class="brand-sun"></span><span class="brand-horizon"></span></span><span class="brand-name">THE FUTURE<br><strong>IS GLORIOUS</strong></span></a>
        <nav class="main-nav">
            <a class="nav-link" href="dashboard.php"><span class="nav-icon nav-icon-dashboard"></span>Dashboard</a>
            <a class="nav-link" href="vision.php"><span class="nav-icon nav-icon-vision"></span>My Vision</a>
            <a class="nav-link active" href="wishlist.php"><span class="nav-icon nav-icon-wishlist"></span>My Wishlist</a>
            <a class="nav-link" href="goals.php"><span class="nav-icon nav-icon-goals"></span>My Goals</a>
        </nav>
        <a class="profile" href="profile.php"><?= avatarMarkup(currentUser()['name'], 'profile-avatar') ?><span><strong><?= h(currentUser()['name']) ?></strong><small>Meu perfil</small></span></a>
    </aside>

    <main class="app-main">
        <header class="module-header">
            <div><p class="eyebrow">My Wishlist</p><h1>Coisas que voce sonha conquistar</h1></div>
        </header>

        <div class="action-row">
            <details class="create-panel">
                <summary>+ Novo produto</summary>
                <form class="create-form wide-form" method="post">
                    <input type="hidden" name="csrf_token" value="<?= h($token) ?>">
                    <input type="hidden" name="action" value="add-product">
                    <input name="name" type="text" placeholder="Nome do produto" required>
                    <input name="store" type="text" placeholder="Loja">
                    <input name="price" type="number" min="0" step="0.01" placeholder="Preco">
                    <input name="image_url" type="url" placeholder="URL da imagem">
                    <input id="product-url" name="product_url" type="url" placeholder="Link do produto">
                    <p id="product-link-status" class="product-link-status" aria-live="polite"></p>
                    <select name="collection_id">
                        <option value="">Colecao geral</option>
                        <?php foreach ($collections as $collection): ?>
                            <option value="<?= (int) $collection['id'] ?>"><?= h($collection['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit">Adicionar produto</button>
                </form>
            </details>

            <details class="create-panel">
                <summary>+ Nova colecao</summary>
                <form class="create-form" method="post">
                    <input type="hidden" name="csrf_token" value="<?= h($token) ?>">
                    <input type="hidden" name="action" value="add-collection">
                    <input name="name" type="text" placeholder="Nome da colecao" required>
                    <button type="submit">Criar colecao</button>
                </form>
            </details>
        </div>

        <?php if ($collections): ?>
            <section class="module-section">
                <div class="section-heading"><h2>Minhas colecoes</h2></div>
                <div class="collection-list">
                    <?php foreach ($collections as $collection): ?>
                        <article class="collection-chip">
                            <span><?= h($collection['name']) ?></span>
                            <form method="post" onsubmit="return confirm('Excluir colecao?')">
                                <input type="hidden" name="csrf_token" value="<?= h($token) ?>">
                                <input type="hidden" name="action" value="delete-collection">
                                <input type="hidden" name="id" value="<?= (int) $collection['id'] ?>">
                                <button type="submit" aria-label="Excluir">×</button>
                            </form>
                        </article>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>

        <section class="module-section">
            <div class="section-heading"><h2>Colecao geral</h2><span><?= count($products) ?> produtos</span></div>
            <div class="product-grid">
                <?php if (!$products): ?>
                    <article class="empty-state"><h3>Nenhum desejo cadastrado</h3><p>Adicione seu primeiro produto para comecar.</p></article>
                <?php endif; ?>
                <?php foreach ($products as $product): ?>
                    <article class="wishlist-card <?= $product['acquired'] ? 'acquired' : '' ?>">
                        <div class="wishlist-image">
                            <?php if ($product['image_url']): ?>
                                <img class="wishlist-product-image" src="<?= h($product['image_url']) ?>" alt="<?= h($product['name']) ?>" loading="lazy" onerror="this.hidden=true;this.nextElementSibling.hidden=false">
                                <span class="wishlist-image-fallback" hidden></span>
                            <?php else: ?>
                                <span class="wishlist-image-fallback"></span>
                            <?php endif; ?>
                            <?php if ($product['acquired']): ?><span class="acquired-badge">Adquirido</span><?php endif; ?>
                        </div>
                        <div class="wishlist-card-content">
                            <small><?= h($product['collection_name'] ?: 'Colecao geral') ?></small>
                            <h3><?= h($product['name']) ?></h3>
                            <p><?= h($product['store'] ?: 'Loja nao informada') ?><?php if ($product['price'] !== null): ?> · R$ <?= number_format((float) $product['price'], 2, ',', '.') ?><?php endif; ?></p>
                            <div class="wishlist-actions">
                                <form method="post">
                                    <input type="hidden" name="csrf_token" value="<?= h($token) ?>">
                                    <input type="hidden" name="action" value="toggle-acquired">
                                    <input type="hidden" name="id" value="<?= (int) $product['id'] ?>">
                                    <button type="submit"><?= $product['acquired'] ? 'Desmarcar' : 'Adquirido' ?></button>
                                </form>
                                <?php if ($product['product_url']): ?><a href="<?= h($product['product_url']) ?>" target="_blank" rel="noopener">Abrir</a><?php endif; ?>
                                <form method="post" onsubmit="return confirm('Excluir produto?')">
                                    <input type="hidden" name="csrf_token" value="<?= h($token) ?>">
                                    <input type="hidden" name="action" value="delete-product">
                                    <input type="hidden" name="id" value="<?= (int) $product['id'] ?>">
                                    <button class="delete-link" type="submit">Excluir</button>
                                </form>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>
    </main>
    <nav class="mobile-nav" aria-label="Navegacao mobile">
        <a href="dashboard.php">Dashboard</a>
        <a href="vision.php">Vision</a>
        <a class="active" href="wishlist.php">Wishlist</a>
        <a href="goals.php">Goals</a>
    </nav>
    <script>
        (() => {
            const form = document.querySelector('.wide-form');
            if (!form) return;

            const urlInput = document.querySelector('#product-url');
            const status = document.querySelector('#product-link-status');
            const nameInput = form.querySelector('[name="name"]');
            const storeInput = form.querySelector('[name="store"]');
            const priceInput = form.querySelector('[name="price"]');
            const imageInput = form.querySelector('[name="image_url"]');
            let requestTimer;

            async function loadMetadata() {
                const url = urlInput.value.trim();
                if (!/^https?:\/\//i.test(url)) return;

                status.textContent = 'Buscando dados do produto...';
                status.className = 'product-link-status loading';

                const data = new FormData(form);
                data.set('url', url);

                try {
                    const response = await fetch('../backend/product_metadata.php', {
                        method: 'POST',
                        body: data,
                        credentials: 'same-origin',
                    });
                    const metadata = await response.json();

                    if (!response.ok) throw new Error(metadata.error || 'Nao foi possivel buscar o produto.');

                    if (!nameInput.value && metadata.name) nameInput.value = metadata.name;
                    if (!storeInput.value && metadata.store) storeInput.value = metadata.store;
                    if (!priceInput.value && metadata.price !== null) priceInput.value = metadata.price;
                    if (!imageInput.value && metadata.image_url) imageInput.value = metadata.image_url;

                    status.textContent = 'Dados encontrados. Confira antes de adicionar.';
                    status.className = 'product-link-status success';
                } catch (error) {
                    status.textContent = error.message;
                    status.className = 'product-link-status error';
                }
            }

            urlInput.addEventListener('input', () => {
                clearTimeout(requestTimer);
                requestTimer = setTimeout(() => {
                    if (urlInput.value.trim()) loadMetadata();
                }, 700);
            });

            urlInput.addEventListener('blur', loadMetadata);
        })();
    </script>
</body>
</html>
