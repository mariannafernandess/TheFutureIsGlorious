<?php
require_once '../backend/helpers.php';
requireLogin();

$pdo = databaseConnection();
$userId = currentUser()['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'create') {
        $title = trim($_POST['title'] ?? '');
        if ($title !== '') {
            $pdo->prepare('INSERT INTO goals (user_id, title) VALUES (?, ?)')->execute([$userId, $title]);
        }
    } elseif ($action === 'toggle') {
        $pdo->prepare(
            'UPDATE goals
             SET completed = 1 - completed,
                 completed_at = CASE WHEN completed = 0 THEN CURRENT_TIMESTAMP ELSE NULL END
             WHERE id = ? AND user_id = ?'
        )->execute([(int) $_POST['id'], $userId]);
    } elseif ($action === 'delete') {
        $pdo->prepare('DELETE FROM goals WHERE id = ? AND user_id = ?')
            ->execute([(int) $_POST['id'], $userId]);
    }

    redirect('goals.php');
}

$goals = $pdo->prepare('SELECT * FROM goals WHERE user_id = ? ORDER BY completed ASC, created_at DESC');
$goals->execute([$userId]);
$goals = $goals->fetchAll();
$completed = count(array_filter($goals, fn ($goal) => (bool) $goal['completed']));
$pending = count($goals) - $completed;
$token = csrfToken();
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Goals | The Future Is Glorious</title>
    <link rel="stylesheet" href="css/dashboard.css">
    <link rel="stylesheet" href="css/app.css">
</head>
<body>
    <aside class="sidebar">
        <a class="brand" href="dashboard.php"><span class="brand-mark"><span class="brand-sun"></span><span class="brand-horizon"></span></span><span class="brand-name">THE FUTURE<br><strong>IS GLORIOUS</strong></span></a>
        <nav class="main-nav">
            <a class="nav-link" href="dashboard.php"><span class="nav-icon nav-icon-dashboard"></span>Dashboard</a>
            <a class="nav-link" href="vision.php"><span class="nav-icon nav-icon-vision"></span>My Vision</a>
            <a class="nav-link" href="wishlist.php"><span class="nav-icon nav-icon-wishlist"></span>My Wishlist</a>
            <a class="nav-link active" href="goals.php"><span class="nav-icon nav-icon-goals"></span>My Goals</a>
        </nav>
        <a class="profile" href="profile.php"><?= avatarMarkup(currentUser()['name'], 'profile-avatar') ?><span><strong><?= h(currentUser()['name']) ?></strong><small>Meu perfil</small></span></a>
    </aside>

    <main class="app-main">
        <header class="module-header">
            <div><p class="eyebrow">My Goals</p><h1>Intencoes para o futuro</h1></div>
        </header>

        <section class="goal-overview">
            <article><span><?= $pending ?></span><small>pendentes</small></article>
            <article><span><?= $completed ?></span><small>concluidas</small></article>
            <article><span><?= count($goals) ?></span><small>total</small></article>
        </section>

        <section class="goals-layout">
            <div class="goal-compose">
                <form class="goal-form" method="post">
                    <input type="hidden" name="csrf_token" value="<?= h($token) ?>">
                    <input type="hidden" name="action" value="create">
                    <label for="goal-title">Qual e a proxima meta?</label>
                    <div>
                        <input id="goal-title" name="title" type="text" placeholder="Ex: Learn a new language" required>
                        <button type="submit">Adicionar</button>
                    </div>
                </form>
            </div>

            <div class="goal-list-full">
                <?php if (!$goals): ?>
                    <article class="empty-state"><h3>Suas metas aparecerao aqui</h3><p>Comece com uma unica intencao.</p></article>
                <?php endif; ?>
                <?php foreach ($goals as $goal): ?>
                    <article class="goal-row <?= $goal['completed'] ? 'completed' : '' ?>">
                        <form method="post">
                            <input type="hidden" name="csrf_token" value="<?= h($token) ?>">
                            <input type="hidden" name="action" value="toggle">
                            <input type="hidden" name="id" value="<?= (int) $goal['id'] ?>">
                            <button class="goal-toggle" type="submit" aria-label="<?= $goal['completed'] ? 'Desmarcar meta' : 'Concluir meta' ?>"></button>
                        </form>
                        <div><h3><?= h($goal['title']) ?></h3><small><?= $goal['completed'] ? 'Concluida' : 'Pendente' ?></small></div>
                        <form method="post" onsubmit="return confirm('Excluir meta?')">
                            <input type="hidden" name="csrf_token" value="<?= h($token) ?>">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= (int) $goal['id'] ?>">
                            <button class="icon-button" type="submit" aria-label="Excluir">×</button>
                        </form>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>
    </main>
    <nav class="mobile-nav" aria-label="Navegacao mobile">
        <a href="dashboard.php">Dashboard</a>
        <a href="vision.php">Vision</a>
        <a href="wishlist.php">Wishlist</a>
        <a class="active" href="goals.php">Goals</a>
    </nav>
</body>
</html>
