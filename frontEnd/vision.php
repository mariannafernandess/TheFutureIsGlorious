<?php
require_once '../backend/helpers.php';
requireLogin();

$pdo = databaseConnection();
$userId = currentUser()['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'create-board') {
        $title = trim($_POST['title'] ?? '');
        $type = ($_POST['board_type'] ?? 'free') === 'structured' ? 'structured' : 'free';
        if ($title !== '') {
            $pdo->prepare('INSERT INTO vision_boards (user_id, title, board_type) VALUES (?, ?, ?)')
                ->execute([$userId, $title, $type]);
            $boardId = (int) $pdo->lastInsertId();

            if ($type === 'structured') {
                $categories = ['Career', 'Personal Growth', 'Lifestyle', 'Travel', 'Health', 'Dream Home'];
                $elementStmt = $pdo->prepare(
                    'INSERT INTO vision_elements
                     (board_id, element_type, content, pos_x, pos_y, width, height, z_index)
                     VALUES (?, "category", ?, ?, ?, 260, 150, ?)'
                );
                foreach ($categories as $index => $category) {
                    $elementStmt->execute([
                        $boardId,
                        $category,
                        30 + (($index % 3) * 290),
                        30 + (intdiv($index, 3) * 180),
                        $index + 1,
                    ]);
                }
            }

            redirect('board.php?id=' . $boardId);
        }
    } elseif ($action === 'delete-board') {
        $pdo->prepare('DELETE FROM vision_boards WHERE id = ? AND user_id = ?')
            ->execute([(int) $_POST['id'], $userId]);
    } elseif ($action === 'add-library') {
        $imageUrl = trim($_POST['image_url'] ?? '');
        $title = trim($_POST['title'] ?? '');
        if ($imageUrl !== '') {
            $pdo->prepare('INSERT INTO dream_library (user_id, title, image_url) VALUES (?, ?, ?)')
                ->execute([$userId, $title ?: null, $imageUrl]);
        }
    } elseif ($action === 'delete-library') {
        $pdo->prepare('DELETE FROM dream_library WHERE id = ? AND user_id = ?')
            ->execute([(int) $_POST['id'], $userId]);
    }

    redirect('vision.php');
}

$boards = $pdo->prepare('SELECT * FROM vision_boards WHERE user_id = ? ORDER BY updated_at DESC');
$boards->execute([$userId]);
$boards = $boards->fetchAll();

$library = $pdo->prepare('SELECT * FROM dream_library WHERE user_id = ? ORDER BY created_at DESC');
$library->execute([$userId]);
$library = $library->fetchAll();
$token = csrfToken();
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Vision | The Future Is Glorious</title>
    <link rel="stylesheet" href="css/dashboard.css">
    <link rel="stylesheet" href="css/app.css">
</head>
<body>
    <aside class="sidebar">
        <a class="brand" href="dashboard.php"><span class="brand-mark"><span class="brand-sun"></span><span class="brand-horizon"></span></span><span class="brand-name">THE FUTURE<br><strong>IS GLORIOUS</strong></span></a>
        <nav class="main-nav">
            <a class="nav-link" href="dashboard.php"><span class="nav-icon nav-icon-dashboard"></span>Dashboard</a>
            <a class="nav-link active" href="vision.php"><span class="nav-icon nav-icon-vision"></span>My Vision</a>
            <a class="nav-link" href="wishlist.php"><span class="nav-icon nav-icon-wishlist"></span>My Wishlist</a>
            <a class="nav-link" href="goals.php"><span class="nav-icon nav-icon-goals"></span>My Goals</a>
        </nav>
        <a class="profile" href="profile.php"><?= avatarMarkup(currentUser()['name'], 'profile-avatar') ?><span><strong><?= h(currentUser()['name']) ?></strong><small>Meu perfil</small></span></a>
    </aside>

    <main class="app-main">
        <header class="module-header">
            <div><p class="eyebrow">My Vision</p><h1>Seu espaco de possibilidades</h1></div>
        </header>

        <details class="create-panel">
            <summary>+ Criar novo painel</summary>
            <form class="create-form" method="post">
                <input type="hidden" name="csrf_token" value="<?= h($token) ?>">
                <input type="hidden" name="action" value="create-board">
                <input name="title" type="text" placeholder="Nome do painel" required>
                <select name="board_type" aria-label="Tipo de painel">
                    <option value="free">Free Canvas</option>
                    <option value="structured">Structured Board</option>
                </select>
                <button type="submit">Criar painel</button>
            </form>
        </details>

        <section class="module-section">
            <div class="section-heading"><h2>Vision boards</h2><span><?= count($boards) ?> painéis</span></div>
            <div class="board-grid">
                <?php if (!$boards): ?>
                    <article class="empty-state"><h3>Comece seu primeiro painel</h3><p>Transforme suas referencias em uma visao visual.</p></article>
                <?php endif; ?>
                <?php foreach ($boards as $board): ?>
                    <?php
                        $coverElementsStmt = $pdo->prepare(
                            'SELECT element_type, content, pos_x, pos_y, width, height, z_index
                             FROM vision_elements WHERE board_id = ? ORDER BY z_index ASC, id ASC'
                        );
                        $coverElementsStmt->execute([(int) $board['id']]);
                        $coverElements = $coverElementsStmt->fetchAll();
                    ?>
                    <article class="board-card">
                        <a href="board.php?id=<?= (int) $board['id'] ?>">
                            <div class="board-cover <?= $board['board_type'] === 'structured' ? 'structured-cover' : '' ?>">
                                <?php foreach ($coverElements as $coverElement): ?>
                                    <?php
                                        $coverX = round(((int) $coverElement['pos_x'] / 900) * 100, 2);
                                        $coverY = round(((int) $coverElement['pos_y'] / 620) * 100, 2);
                                        $coverWidth = round(((int) $coverElement['width'] / 900) * 100, 2);
                                        $coverHeight = round(((int) $coverElement['height'] / 620) * 100, 2);
                                    ?>
                                    <span class="board-cover-element board-cover-<?= h($coverElement['element_type']) ?>"
                                          style="left:<?= $coverX ?>%;top:<?= $coverY ?>%;width:<?= $coverWidth ?>%;height:<?= $coverHeight ?>%;z-index:<?= (int) $coverElement['z_index'] ?>">
                                        <?php if ($coverElement['element_type'] === 'image'): ?>
                                            <img src="<?= h($coverElement['content']) ?>" alt="">
                                        <?php elseif ($coverElement['element_type'] === 'category'): ?>
                                            <?= h($coverElement['content']) ?>
                                        <?php else: ?>
                                            <?= h($coverElement['content']) ?>
                                        <?php endif; ?>
                                    </span>
                                <?php endforeach; ?>
                                <?php if (!$coverElements): ?>
                                    <span class="board-word"><?= h($board['title']) ?></span>
                                <?php endif; ?>
                            </div>
                        </a>
                        <div class="board-meta">
                            <div><strong><?= h($board['title']) ?></strong><small><?= $board['board_type'] === 'structured' ? 'Structured Board' : 'Free Canvas' ?></small></div>
                            <form method="post" onsubmit="return confirm('Excluir painel?')">
                                <input type="hidden" name="csrf_token" value="<?= h($token) ?>">
                                <input type="hidden" name="action" value="delete-board">
                                <input type="hidden" name="id" value="<?= (int) $board['id'] ?>">
                                <button class="icon-button" type="submit" aria-label="Excluir">×</button>
                            </form>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>

        <section class="module-section">
            <div class="section-heading"><h2>Dream Library</h2><span><?= count($library) ?> referências</span></div>
            <details class="library-add">
                <summary>+ Adicionar referencia</summary>
                <form class="create-form" method="post">
                    <input type="hidden" name="csrf_token" value="<?= h($token) ?>">
                    <input type="hidden" name="action" value="add-library">
                    <input name="title" type="text" placeholder="Titulo opcional">
                    <input name="image_url" type="url" placeholder="URL da imagem" required>
                    <button type="submit">Adicionar</button>
                </form>
            </details>
            <div class="library-grid">
                <?php if (!$library): ?>
                    <article class="empty-state compact"><h3>Sua biblioteca esta vazia</h3></article>
                <?php endif; ?>
                <?php foreach ($library as $image): ?>
                    <article class="library-card">
                        <img src="<?= h($image['image_url']) ?>" alt="<?= h($image['title'] ?: 'Referencia visual') ?>">
                        <form method="post" onsubmit="return confirm('Excluir da biblioteca?')">
                            <input type="hidden" name="csrf_token" value="<?= h($token) ?>">
                            <input type="hidden" name="action" value="delete-library">
                            <input type="hidden" name="id" value="<?= (int) $image['id'] ?>">
                            <button class="icon-button" type="submit" aria-label="Excluir">×</button>
                        </form>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>
    </main>
    <nav class="mobile-nav" aria-label="Navegacao mobile">
        <a href="dashboard.php">Dashboard</a>
        <a class="active" href="vision.php">Vision</a>
        <a href="wishlist.php">Wishlist</a>
        <a href="goals.php">Goals</a>
    </nav>
</body>
</html>
