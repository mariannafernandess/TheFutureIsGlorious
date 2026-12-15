<?php
require_once '../backend/helpers.php';
startSession();

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error = 'Preencha usuario e senha.';
    } else {
        try {
            $stmt = databaseConnection()->prepare(
                'SELECT id, name, username, email, password_hash, profile_image FROM users
                 WHERE username = ? OR email = ? LIMIT 1'
            );
            $stmt->execute([$username, $username]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password_hash'])) {
                session_regenerate_id(true);
                $_SESSION['user'] = [
                    'id' => (int) $user['id'],
                    'name' => $user['name'],
                    'username' => $user['username'],
                    'email' => $user['email'],
                    'profile_image' => $user['profile_image'] ?? null,
                ];
                redirect('dashboard.php');
            }

            $error = 'Usuario ou senha incorretos.';
        } catch (PDOException $exception) {
            $error = 'Banco de dados indisponivel. Execute a configuracao do sistema.';
        }
    }
}

$token = csrfToken();
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | The Future Is Glorious</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <main class="login-page">
        <section class="hero" aria-label="Apresentacao">
            <div class="shape shape-circle-red"></div>
            <div class="shape shape-teal-triangle"></div>
            <div class="shape shape-white-triangle"></div>
            <div class="shape shape-blue-triangle"></div>
            <div class="shape shape-circle"></div>
            <div class="shape shape-pale-square"></div>
            <div class="shape shape-white-square"></div>
            <div class="shape shape-teal-square-bottom"></div>
            <h1>A place to<br>dream .</h1>
        </section>

        <section class="login-area" aria-label="Formulario de login">
            <div class="login-card">
                <h2>Bem vindo(a) ao seu<br>mundo!</h2>

                <?php if ($error): ?>
                    <p class="form-error" role="alert"><?= h($error) ?></p>
                <?php endif; ?>

                <form class="login-form" method="post">
                    <input type="hidden" name="csrf_token" value="<?= h($token) ?>">
                    <label class="sr-only" for="username">Usuario</label>
                    <input id="username" name="username" type="text" placeholder="user" autocomplete="username" required>

                    <label class="sr-only" for="password">Senha</label>
                    <input id="password" name="password" type="password" placeholder="password" autocomplete="current-password" required>

                    <button type="submit">Entrar</button>
                </form>

                <p>Ainda nao possui sua conta? <a href="register.php">Cadastre-se!</a></p>
            </div>
        </section>
    </main>
</body>
</html>
