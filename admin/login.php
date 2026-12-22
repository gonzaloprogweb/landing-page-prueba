<?php
/**
 * Login del panel. Si todavía no existe ningún usuario, la misma página
 * sirve para crear la cuenta de administrador (primer arranque).
 */
require_once __DIR__ . '/../includes/helpers.php';
iniciar_sesion();

if (usuario_actual()) {
    header('Location: ./');
    exit;
}

$instalar = (int) db()->query('SELECT COUNT(*) FROM users')->fetchColumn() === 0;
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verificar_csrf();
    $usuario = trim($_POST['username'] ?? '');
    $clave   = $_POST['password'] ?? '';

    if ($instalar) {
        if (!preg_match('/^[a-zA-Z0-9_.-]{3,40}$/', $usuario)) {
            $error = 'El usuario debe tener entre 3 y 40 caracteres (letras, números, punto, guion).';
        } elseif (strlen($clave) < 8) {
            $error = 'La contraseña debe tener al menos 8 caracteres.';
        } elseif ($clave !== ($_POST['password2'] ?? '')) {
            $error = 'Las contraseñas no coinciden.';
        } else {
            db()->prepare('INSERT INTO users (username, password_hash) VALUES (?, ?)')
                ->execute([$usuario, password_hash($clave, PASSWORD_DEFAULT)]);
            session_regenerate_id(true);
            $_SESSION['user'] = $usuario;
            flash('Cuenta creada. ¡Bienvenido al panel!');
            header('Location: ./');
            exit;
        }
    } else {
        $st = db()->prepare('SELECT password_hash FROM users WHERE username = ?');
        $st->execute([$usuario]);
        $hash = $st->fetchColumn();
        if ($hash && password_verify($clave, $hash)) {
            session_regenerate_id(true);
            $_SESSION['user'] = $usuario;
            header('Location: ./');
            exit;
        }
        usleep(400_000); // frena un poco los intentos por fuerza bruta
        $error = 'Usuario o contraseña incorrectos.';
    }
}
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex">
  <title><?= $instalar ? 'Crear administrador' : 'Entrar' ?> · Panel</title>
  <link rel="stylesheet" href="admin.css">
</head>
<body class="login">
  <form method="post" class="box">
    <h1><?= $instalar ? 'Crear cuenta de administrador' : 'Entrar al panel' ?></h1>
    <?php if ($instalar): ?>
      <p class="hint">Es la primera vez que se abre el panel. Elige el usuario y la contraseña con los que vas a editar la landing.</p>
    <?php endif ?>
    <?php if ($error): ?><p class="flash err"><?= e($error) ?></p><?php endif ?>
    <?= csrf_campo() ?>
    <label>Usuario
      <input name="username" required autocomplete="username" value="<?= e($_POST['username'] ?? '') ?>">
    </label>
    <label>Contraseña
      <input name="password" type="password" required autocomplete="<?= $instalar ? 'new-password' : 'current-password' ?>">
    </label>
    <?php if ($instalar): ?>
      <label>Repite la contraseña
        <input name="password2" type="password" required autocomplete="new-password">
      </label>
    <?php endif ?>
    <button class="btn primary"><?= $instalar ? 'Crear cuenta' : 'Entrar' ?></button>
    <a class="back" href="../">← Volver a la web</a>
  </form>
</body>
</html>
