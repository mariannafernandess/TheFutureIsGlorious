<?php
require_once '../backend/helpers.php';
requireLogin();

$pdo = databaseConnection();
$user = currentUser();
$userId = $user['id'];
$error = '';
$success = '';

$stmt = $pdo->prepare(
    'SELECT id, name, username, email, profile_image FROM users WHERE id = ?'
);
$stmt->execute([$userId]);
$profile = $stmt->fetch();

if (!$profile) {
    redirect('logout.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'remove-photo') {
        $oldImage = $profile['profile_image'] ?: null;
        $pdo->prepare('UPDATE users SET profile_image = NULL WHERE id = ?')
            ->execute([$userId]);
        $_SESSION['user']['profile_image'] = null;
        $profile['profile_image'] = null;
        if ($oldImage) {
            $oldPath = dirname(__DIR__) . '/' . ltrim($oldImage, '/');
            if (is_file($oldPath)) {
                unlink($oldPath);
            }
        }
        $success = 'Foto removida com sucesso.';
    } elseif ($action === 'upload-photo') {
        if (!isset($_FILES['profile_photo']) || $_FILES['profile_photo']['error'] !== UPLOAD_ERR_OK) {
            $error = 'Selecione uma imagem valida.';
        } elseif ($_FILES['profile_photo']['size'] > 3 * 1024 * 1024) {
            $error = 'A imagem deve ter no maximo 3 MB.';
        } else {
            $allowedTypes = [
                'image/jpeg' => 'jpg',
                'image/png' => 'png',
                'image/webp' => 'webp',
            ];
            $fileInfo = new finfo(FILEINFO_MIME_TYPE);
            $mimeType = $fileInfo->file($_FILES['profile_photo']['tmp_name']);
            if (!isset($allowedTypes[$mimeType])) {
                $error = 'Use uma imagem JPG, PNG ou WEBP.';
            } else {
                $uploadDirectory = dirname(__DIR__) . '/uploads/profiles';
                if (!is_dir($uploadDirectory)) {
                    mkdir($uploadDirectory, 0755, true);
                }
                $extension = $allowedTypes[$mimeType];
                $fileName = 'user-' . $userId . '-' . bin2hex(random_bytes(8)) . '.' . $extension;
                $destination = $uploadDirectory . '/' . $fileName;
                if (move_uploaded_file($_FILES['profile_photo']['tmp_name'], $destination)) {
                    $oldImage = $profile['profile_image'] ?: null;
                    $relativePath = 'uploads/profiles/' . $fileName;
                    $pdo->prepare('UPDATE users SET profile_image = ? WHERE id = ?')
                        ->execute([$relativePath, $userId]);
                    $_SESSION['user']['profile_image'] = $relativePath;
                    $profile['profile_image'] = $relativePath;
                    if ($oldImage) {
                        $oldPath = dirname(__DIR__) . '/' . ltrim($oldImage, '/');
                        if (is_file($oldPath)) {
                            unlink($oldPath);
                        }
                    }
                    $success = 'Foto de perfil atualizada.';
                } else {
                    $error = 'Nao foi possivel salvar a imagem.';
                }
            }
        }
    } else {
        $name = trim($_POST['name'] ?? '');
        $username = trim($_POST['username'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $passwordConfirmation = $_POST['password_confirmation'] ?? '';

        if ($name === '' || $username === '' || $email === '') {
            $error = 'Nome, usuario e e-mail sao obrigatorios.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Informe um e-mail valido.';
        } elseif ($password !== '' && strlen($password) < 6) {
            $error = 'A nova senha deve ter pelo menos 6 caracteres.';
        } elseif ($password !== '' && $password !== $passwordConfirmation) {
            $error = 'A confirmacao da senha nao confere.';
        } else {
            try {
                if ($password !== '') {
                    $update = $pdo->prepare(
                        'UPDATE users
                         SET name = ?, username = ?, email = ?, password_hash = ?
                         WHERE id = ?'
                    );
                    $update->execute([
                        $name,
                        $username,
                        $email,
                        password_hash($password, PASSWORD_DEFAULT),
                        $userId,
                    ]);
                } else {
                    $update = $pdo->prepare(
                        'UPDATE users SET name = ?, username = ?, email = ? WHERE id = ?'
                    );
                    $update->execute([$name, $username, $email, $userId]);
                }

                $_SESSION['user']['name'] = $name;
                $_SESSION['user']['username'] = $username;
                $_SESSION['user']['email'] = $email;
                $profile['name'] = $name;
                $profile['username'] = $username;
                $profile['email'] = $email;
                $success = 'Dados atualizados com sucesso.';
            } catch (PDOException $exception) {
                $error = 'Usuario ou e-mail ja esta em uso.';
            }
        }
    }
}

$token = csrfToken();
$user = currentUser();
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Meu Perfil | The Future Is Glorious</title>
    <link rel="stylesheet" href="css/dashboard.css">
    <link rel="stylesheet" href="css/app.css">
</head>
<body>
    <aside class="sidebar">
        <a class="brand" href="dashboard.php">
            <span class="brand-mark"><span class="brand-sun"></span><span class="brand-horizon"></span></span>
            <span class="brand-name">THE FUTURE<br><strong>IS GLORIOUS</strong></span>
        </a>
        <nav class="main-nav">
            <a class="nav-link" href="dashboard.php"><span class="nav-icon nav-icon-dashboard"></span>Dashboard</a>
            <a class="nav-link" href="vision.php"><span class="nav-icon nav-icon-vision"></span>My Vision</a>
            <a class="nav-link" href="wishlist.php"><span class="nav-icon nav-icon-wishlist"></span>My Wishlist</a>
            <a class="nav-link" href="goals.php"><span class="nav-icon nav-icon-goals"></span>My Goals</a>
        </nav>
        <a class="profile" href="profile.php">
            <?= avatarMarkup($user['name'], 'profile-avatar') ?>
            <span><strong><?= h($user['name']) ?></strong><small>Meu perfil</small></span>
        </a>
    </aside>

    <main class="app-main">
        <header class="module-header">
            <div><p class="eyebrow">Minha conta</p><h1>Meu perfil</h1></div>
        </header>

        <section class="profile-layout">
            <aside class="profile-card">
                <?php if (!empty($profile['profile_image'])): ?>
                    <span class="profile-avatar-large profile-avatar-image" style="background-image:url('../<?= h($profile['profile_image']) ?>')"></span>
                <?php else: ?>
                    <span class="profile-avatar-large"><?= h(substr($profile['name'], 0, 1)) ?></span>
                <?php endif; ?>
                <h2><?= h($profile['name']) ?></h2>
                <p>@<?= h($profile['username']) ?></p>
                <p><?= h($profile['email']) ?></p>

                <form class="profile-photo-form" method="post" enctype="multipart/form-data">
                    <input type="hidden" name="csrf_token" value="<?= h($token) ?>">
                    <input type="hidden" name="action" value="upload-photo">
                    <label for="profile-photo">Trocar foto</label>
                    <input id="profile-photo" name="profile_photo" type="file" accept="image/jpeg,image/png,image/webp" required>
                    <button type="submit">Atualizar foto</button>
                </form>

                <?php if (!empty($profile['profile_image'])): ?>
                    <form method="post">
                        <input type="hidden" name="csrf_token" value="<?= h($token) ?>">
                        <input type="hidden" name="action" value="remove-photo">
                        <button class="remove-photo" type="submit">Remover foto</button>
                    </form>
                <?php endif; ?>
            </aside>

            <section class="profile-form-card">
                <h2>Dados pessoais</h2>

                <?php if ($error): ?>
                    <p class="form-error" role="alert"><?= h($error) ?></p>
                <?php endif; ?>

                <?php if ($success): ?>
                    <p class="form-success" role="status"><?= h($success) ?></p>
                <?php endif; ?>

                <form class="profile-form" method="post">
                    <input type="hidden" name="csrf_token" value="<?= h($token) ?>">

                    <label for="profile-name">Nome
                        <input id="profile-name" name="name" type="text" value="<?= h($profile['name']) ?>" required>
                    </label>

                    <label for="profile-username">Usuario
                        <input id="profile-username" name="username" type="text" value="<?= h($profile['username']) ?>" required>
                    </label>

                    <label for="profile-email">E-mail
                        <input id="profile-email" name="email" type="email" value="<?= h($profile['email']) ?>" required>
                    </label>

                    <div class="profile-divider"></div>

                    <label for="profile-password">Nova senha
                        <input id="profile-password" name="password" type="password" minlength="6" placeholder="Deixe em branco para nao alterar">
                    </label>

                    <label for="profile-password-confirmation">Confirmar nova senha
                        <input id="profile-password-confirmation" name="password_confirmation" type="password" minlength="6" placeholder="Repita a nova senha">
                    </label>

                    <div class="profile-actions">
                        <button class="save-profile" type="submit">Salvar alteracoes</button>
                        <a class="logout-link" href="logout.php">Sair da conta</a>
                    </div>
                </form>
            </section>
        </section>
    </main>

    <nav class="mobile-nav" aria-label="Navegacao mobile">
        <a href="dashboard.php">Dashboard</a>
        <a href="vision.php">Vision</a>
        <a href="wishlist.php">Wishlist</a>
        <a href="goals.php">Goals</a>
    </nav>
</body>
</html>
