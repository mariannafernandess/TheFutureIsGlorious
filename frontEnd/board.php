<?php
require_once '../backend/helpers.php';
requireLogin();

$pdo = databaseConnection();
$userId = currentUser()['id'];
$boardId = (int) ($_GET['id'] ?? $_POST['board_id'] ?? 0);

$boardStmt = $pdo->prepare(
    'SELECT * FROM vision_boards WHERE id = ? AND user_id = ?'
);
$boardStmt->execute([$boardId, $userId]);
$board = $boardStmt->fetch();

if (!$board) {
    redirect('vision.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'add-text') {
        $text = trim($_POST['text'] ?? '');
        if ($text !== '') {
            $insert = $pdo->prepare(
                'INSERT INTO vision_elements
                 (board_id, element_type, content, pos_x, pos_y, width, height, z_index)
                 VALUES (?, "text", ?, 100, 100, 280, 90, 10)'
            );
            $insert->execute([$boardId, $text]);
            $elementId = (int) $pdo->lastInsertId();

            if (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest') {
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode([
                    'id' => $elementId,
                    'type' => 'text',
                    'content' => $text,
                    'x' => 100,
                    'y' => 100,
                    'width' => 280,
                    'height' => 90,
                    'z' => 10,
                ], JSON_UNESCAPED_UNICODE);
                exit;
            }
        }
    } elseif ($action === 'add-image') {
        $imageUrl = trim($_POST['image_url'] ?? '');
        if ($imageUrl !== '') {
            $insert = $pdo->prepare(
                'INSERT INTO vision_elements
                 (board_id, element_type, content, pos_x, pos_y, width, height, z_index)
                 VALUES (?, "image", ?, 140, 120, 320, 260, 5)'
            );
            $insert->execute([$boardId, $imageUrl]);
            $elementId = (int) $pdo->lastInsertId();

            if (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest') {
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode([
                    'id' => $elementId,
                    'type' => 'image',
                    'content' => $imageUrl,
                    'x' => 140,
                    'y' => 120,
                    'width' => 320,
                    'height' => 260,
                    'z' => 5,
                ], JSON_UNESCAPED_UNICODE);
                exit;
            }
        }
    } elseif ($action === 'save-layout') {
        $layout = json_decode($_POST['layout'] ?? '[]', true);
        if (is_array($layout)) {
            $update = $pdo->prepare(
                'UPDATE vision_elements
                 SET pos_x = ?, pos_y = ?, width = ?, height = ?, z_index = ?
                 WHERE id = ? AND board_id = ?'
            );
            foreach ($layout as $item) {
                $update->execute([
                    max(0, (int) ($item['x'] ?? 0)),
                    max(0, (int) ($item['y'] ?? 0)),
                    max(60, (int) ($item['width'] ?? 60)),
                    max(40, (int) ($item['height'] ?? 40)),
                    max(1, (int) ($item['z'] ?? 1)),
                    (int) ($item['id'] ?? 0),
                    $boardId,
                ]);
            }

            $coverStmt = $pdo->prepare(
                'SELECT content FROM vision_elements
                 WHERE board_id = ? AND element_type = "image"
                 ORDER BY z_index DESC, id DESC LIMIT 1'
            );
            $coverStmt->execute([$boardId]);
            $coverImage = $coverStmt->fetchColumn();

            $boardUpdate = $pdo->prepare(
                'UPDATE vision_boards
                 SET cover_image = ?, updated_at = CURRENT_TIMESTAMP
                 WHERE id = ?'
            );
            $boardUpdate->execute([$coverImage ?: null, $boardId]);
        }
        redirect('board.php?id=' . $boardId);
    } elseif ($action === 'delete-element') {
        $pdo->prepare('DELETE FROM vision_elements WHERE id = ? AND board_id = ?')
            ->execute([(int) $_POST['element_id'], $boardId]);
    }

    redirect('board.php?id=' . $boardId);
}

$elementsStmt = $pdo->prepare(
    'SELECT * FROM vision_elements WHERE board_id = ? ORDER BY z_index ASC, id ASC'
);
$elementsStmt->execute([$boardId]);
$elements = $elementsStmt->fetchAll();

$libraryStmt = $pdo->prepare(
    'SELECT id, title, image_url FROM dream_library
     WHERE user_id = ? ORDER BY created_at DESC LIMIT 24'
);
$libraryStmt->execute([$userId]);
$library = $libraryStmt->fetchAll();
$token = csrfToken();
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= h($board['title']) ?> | The Future Is Glorious</title>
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

    <main class="board-page">
        <header class="board-toolbar">
            <div>
                <a class="back-link" href="vision.php">← My Vision</a>
                <h1><?= h($board['title']) ?></h1>
            </div>
            <div class="board-actions">
                <details class="board-tool">
                    <summary>+ Texto</summary>
                    <form method="post" class="board-tool-form">
                        <input type="hidden" name="csrf_token" value="<?= h($token) ?>">
                        <input type="hidden" name="board_id" value="<?= $boardId ?>">
                        <input type="hidden" name="action" value="add-text">
                        <textarea name="text" placeholder="Escreva uma inspiracao..." required></textarea>
                        <button type="submit">Adicionar</button>
                    </form>
                </details>
                <details class="board-tool">
                    <summary>+ Imagem</summary>
                    <div class="board-tool-form">
                        <form method="post">
                            <input type="hidden" name="csrf_token" value="<?= h($token) ?>">
                            <input type="hidden" name="board_id" value="<?= $boardId ?>">
                            <input type="hidden" name="action" value="add-image">
                            <input name="image_url" type="url" placeholder="URL da imagem" required>
                            <button type="submit">Adicionar URL</button>
                        </form>
                        <?php if ($library): ?>
                            <div class="canvas-library">
                                <?php foreach ($library as $image): ?>
                                    <button type="button" class="canvas-library-image" data-image-url="<?= h($image['image_url']) ?>" title="<?= h($image['title'] ?: 'Imagem da biblioteca') ?>">
                                        <img src="<?= h($image['image_url']) ?>" alt="<?= h($image['title'] ?: 'Referencia') ?>">
                                    </button>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </details>
                <form method="post" id="save-layout-form">
                    <input type="hidden" name="csrf_token" value="<?= h($token) ?>">
                    <input type="hidden" name="board_id" value="<?= $boardId ?>">
                    <input type="hidden" name="action" value="save-layout">
                    <input type="hidden" name="layout" id="layout-data" value="[]">
                    <button class="save-board-button" type="submit">Salvar</button>
                </form>
            </div>
        </header>

        <section class="canvas-wrap">
            <div class="canvas <?= $board['board_type'] === 'structured' ? 'structured-canvas' : '' ?>" id="vision-canvas">
                <?php if (!$elements): ?>
                    <div class="canvas-empty">
                        <strong>Seu canvas esta pronto.</strong>
                        <span>Adicione imagens e textos para comecar.</span>
                    </div>
                <?php endif; ?>

                <?php foreach ($elements as $element): ?>
                    <?php
                        $x = (int) $element['pos_x'];
                        $y = (int) $element['pos_y'];
                        $width = (int) $element['width'];
                        $height = (int) $element['height'];
                        $z = (int) $element['z_index'];
                    ?>
                    <div class="canvas-element canvas-<?= h($element['element_type']) ?>"
                         data-element-id="<?= (int) $element['id'] ?>"
                         data-z="<?= $z ?>"
                         style="left:<?= $x ?>px;top:<?= $y ?>px;width:<?= $width ?>px;height:<?= $height ?>px;z-index:<?= $z ?>">
                        <?php if ($element['element_type'] === 'image'): ?>
                            <img src="<?= h($element['content']) ?>" alt="Referencia do painel" draggable="false">
                        <?php elseif ($element['element_type'] === 'category'): ?>
                            <strong><?= h($element['content']) ?></strong>
                            <span>Adicionar inspiracoes</span>
                        <?php else: ?>
                            <p><?= h($element['content']) ?></p>
                        <?php endif; ?>
                        <button type="button" class="element-delete" aria-label="Excluir elemento">×</button>
                        <button type="button" class="element-resize" aria-label="Redimensionar elemento"></button>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>
    </main>

    <script>
        (() => {
            const canvas = document.getElementById('vision-canvas');
            const saveForm = document.getElementById('save-layout-form');
            const layoutData = document.getElementById('layout-data');
            let activeElement = null;
            let action = null;
            let startX = 0;
            let startY = 0;
            let startLeft = 0;
            let startTop = 0;
            let startWidth = 0;
            let startHeight = 0;

            saveForm.addEventListener('submit', () => {
                const layout = Array.from(document.querySelectorAll('.canvas-element')).map(element => ({
                    id: Number(element.dataset.elementId),
                    x: element.offsetLeft,
                    y: element.offsetTop,
                    width: element.offsetWidth,
                    height: element.offsetHeight,
                    z: Number(element.dataset.z || 1),
                }));
                layoutData.value = JSON.stringify(layout);
            });

            document.querySelectorAll('.canvas-library-image').forEach(button => {
                button.addEventListener('click', () => {
                    const form = button.closest('.board-tool-form').querySelector('form');
                    form.querySelector('[name="image_url"]').value = button.dataset.imageUrl;
                });
            });

            function bindCanvasElement(element) {
                element.addEventListener('pointerdown', event => {
                    if (event.target.closest('.element-delete')) return;

                    activeElement = element;
                    action = event.target.closest('.element-resize') ? 'resize' : 'move';
                    startX = event.clientX;
                    startY = event.clientY;
                    startLeft = element.offsetLeft;
                    startTop = element.offsetTop;
                    startWidth = element.offsetWidth;
                    startHeight = element.offsetHeight;
                    element.setPointerCapture(event.pointerId);

                    const z = Math.max(1, ...Array.from(document.querySelectorAll('.canvas-element'), item => Number(item.dataset.z || 1))) + 1;
                    element.dataset.z = z;
                    element.style.zIndex = z;
                });

                element.addEventListener('pointermove', event => {
                    if (activeElement !== element) return;

                    if (action === 'move') {
                        const maxLeft = canvas.clientWidth - element.offsetWidth;
                        const maxTop = canvas.clientHeight - element.offsetHeight;
                        element.style.left = Math.max(0, Math.min(maxLeft, startLeft + event.clientX - startX)) + 'px';
                        element.style.top = Math.max(0, Math.min(maxTop, startTop + event.clientY - startY)) + 'px';
                    } else {
                        element.style.width = Math.max(60, startWidth + event.clientX - startX) + 'px';
                        element.style.height = Math.max(40, startHeight + event.clientY - startY) + 'px';
                    }
                });

                element.addEventListener('pointerup', () => {
                    activeElement = null;
                    action = null;
                });

                element.querySelector('.element-delete').addEventListener('click', async () => {
                    if (!confirm('Excluir este elemento?')) return;

                    const form = new FormData();
                    form.set('csrf_token', '<?= h($token) ?>');
                    form.set('board_id', '<?= $boardId ?>');
                    form.set('action', 'delete-element');
                    form.set('element_id', element.dataset.elementId);

                    await fetch('board.php?id=<?= $boardId ?>', {
                        method: 'POST',
                        body: form,
                        credentials: 'same-origin',
                        headers: { 'X-Requested-With': 'XMLHttpRequest' },
                    });
                    element.remove();
                });
            }

            document.querySelectorAll('.canvas-element').forEach(bindCanvasElement);

            function createCanvasElement(item) {
                const empty = canvas.querySelector('.canvas-empty');
                if (empty) empty.remove();

                const element = document.createElement('div');
                element.className = 'canvas-element canvas-' + item.type;
                element.dataset.elementId = item.id;
                element.dataset.z = item.z;
                element.style.left = item.x + 'px';
                element.style.top = item.y + 'px';
                element.style.width = item.width + 'px';
                element.style.height = item.height + 'px';
                element.style.zIndex = item.z;

                if (item.type === 'image') {
                    const image = document.createElement('img');
                    image.src = item.content;
                    image.alt = 'Referencia do painel';
                    image.draggable = false;
                    element.appendChild(image);
                } else {
                    const paragraph = document.createElement('p');
                    paragraph.textContent = item.content;
                    element.appendChild(paragraph);
                }

                const deleteButton = document.createElement('button');
                deleteButton.type = 'button';
                deleteButton.className = 'element-delete';
                deleteButton.setAttribute('aria-label', 'Excluir elemento');
                deleteButton.textContent = '×';

                const resizeButton = document.createElement('button');
                resizeButton.type = 'button';
                resizeButton.className = 'element-resize';
                resizeButton.setAttribute('aria-label', 'Redimensionar elemento');

                element.appendChild(deleteButton);
                element.appendChild(resizeButton);
                canvas.appendChild(element);
                bindCanvasElement(element);
            }

            async function addElementWithFetch(form) {
                const response = await fetch('board.php?id=<?= $boardId ?>', {
                    method: 'POST',
                    body: new FormData(form),
                    credentials: 'same-origin',
                    headers: { 'X-Requested-With': 'XMLHttpRequest' },
                });
                if (!response.ok) throw new Error('Nao foi possivel adicionar o elemento.');

                const item = await response.json();
                createCanvasElement(item);
                form.closest('details')?.removeAttribute('open');
            }

            document.querySelectorAll('form.board-tool-form, .board-tool-form form').forEach(form => {
                form.addEventListener('submit', event => {
                    event.preventDefault();
                    addElementWithFetch(form).catch(error => alert(error.message));
                });
            });
        })();
    </script>
</body>
</html>
