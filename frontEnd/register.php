<?php
require_once '../backend/helpers.php';
startSession();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $name = trim($_POST['name'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($name === '' || $username === '' || $email === '' || $password === '') {
        $error = 'Preencha todos os campos.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Informe um e-mail valido.';
    } elseif (strlen($password) < 6) {
        $error = 'A senha deve ter pelo menos 6 caracteres.';
    } else {
        try {
            $stmt = databaseConnection()->prepare(
                'INSERT INTO users (name, username, email, password_hash) VALUES (?, ?, ?, ?)'
            );
            $stmt->execute([$name, $username, $email, password_hash($password, PASSWORD_DEFAULT)]);
            $success = 'Conta criada com sucesso.';
        } catch (PDOException $exception) {
            $error = 'Usuario ou e-mail ja cadastrados.';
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
    <title>Cadastro | The Future Is Glorious</title>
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

        <section class="login-area" aria-label="Formulario de cadastro">
    
            <div class="login-card">
                <h2>Comece a construir<br>seu mundo.</h2>

                <?php if ($error): ?><p class="form-error" role="alert"><?= h($error) ?></p><?php endif; ?>
                <?php if ($success): ?><p class="form-success" role="status"><?= h($success) ?> <a href="login.php">Entrar</a></p><?php endif; ?>

                <form class="login-form register-form" method="post">
                    <input type="hidden" name="csrf_token" value="<?= h($token) ?>">
                    <input name="name" type="text" placeholder="nome" required>
                    <input name="username" type="text" placeholder="user" required>
                    <input name="email" type="email" placeholder="email" required>
                    <input name="password" type="password" placeholder="senha" minlength="6" required>
                    <button type="submit">Criar conta</button>
                </form>

                <p>Ja possui uma conta? <a href="login.php">Entrar</a></p>
            </div>
        </section>
    </main>
</body>
</html>
