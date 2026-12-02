<?php
require_once __DIR__ . '/includes/auth.php';

if (usuario_actual()) {
    header('Location: index.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usuario = trim($_POST['usuario'] ?? '');
    $clave   = $_POST['clave'] ?? '';
    if ($usuario === '' || $clave === '') {
        $error = 'Ingrese usuario y contraseña.';
    } else {
        try {
            $st = db()->prepare('SELECT id, usuario, nombre, clave_hash, rol FROM usuarios WHERE usuario = ? AND activo = 1');
            $st->execute([$usuario]);
            $u = $st->fetch();
            if ($u && password_verify($clave, $u['clave_hash'])) {
                session_regenerate_id(true);
                $_SESSION['usuario'] = ['id' => $u['id'], 'usuario' => $u['usuario'], 'nombre' => $u['nombre'], 'rol' => $u['rol']];
                db()->prepare('UPDATE usuarios SET ultimo_acceso = NOW() WHERE id = ?')->execute([$u['id']]);
                header('Location: index.php');
                exit;
            }
            $error = 'Usuario o contraseña incorrectos.';
        } catch (PDOException $ex) {
            $error = 'No se pudo conectar con la base de datos. Verifique que MariaDB esté activo.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Iniciar sesión | <?= e(EMPRESA) ?></title>
<link rel="icon" href="img/icono.png">
<link rel="stylesheet" href="css/cltech.css">
</head>
<body class="login-body">
  <div class="login-card">
    <img src="img/logo.png" alt="CL TECH Components" class="login-logo">
    <h1>Portal Empresarial PICE</h1>
    <p class="muted">Acceso exclusivo para el personal de CL TECH Components</p>
    <?php if ($error): ?><div class="flash error"><?= e($error) ?></div><?php endif; ?>
    <form method="post" autocomplete="off">
      <label>Usuario<input name="usuario" value="<?= e($_POST['usuario'] ?? '') ?>" required autofocus></label>
      <label>Contraseña<input type="password" name="clave" required></label>
      <button class="btn primary full">Ingresar</button>
    </form>
    <a class="muted small" href="<?= e(URL_WORDPRESS) ?>">← Volver al sitio web</a>
  </div>
</body>
</html>
