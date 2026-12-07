<?php
declare(strict_types=1);

require_once __DIR__ . '/src/auth.php';

$usuario = usuarioActual();
if ($usuario !== null) {
    header('Location: ' . rutaPanelPorRol((string)$usuario['rol']));
    exit;
}

$error = '';
$exito = '';

if (($_GET['error'] ?? '') === 'sesion') {
    $error = 'Debes iniciar sesión para acceder a tu panel privado.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = (string)($_POST['accion'] ?? '');

    if ($accion === 'login') {
        $res = iniciarSesion((string)($_POST['correo'] ?? ''), (string)($_POST['password'] ?? ''));
        if ($res['ok'] && isset($res['usuario'])) {
            header('Location: ' . rutaPanelPorRol((string)$res['usuario']['rol']));
            exit;
        }
        $error = $res['mensaje'];
    } elseif ($accion === 'registro') {
        $res = registrarUsuario(
            (string)($_POST['rol'] ?? ''),
            (string)($_POST['nombre'] ?? ''),
            (string)($_POST['correo'] ?? ''),
            (string)($_POST['password'] ?? ''),
            (string)($_POST['detalle'] ?? '')
        );
        if ($res['ok']) {
            $u = usuarioActual();
            header('Location: ' . rutaPanelPorRol((string)($u['rol'] ?? '')));
            exit;
        }
        $error = $res['mensaje'];
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Profesional Linker | Acceso y Registro por Rol</title>
  <link rel="stylesheet" href="assets/css/styles.css">
</head>
<body>

  <header class="navbar">
    <div class="container navbar-inner">
      <a href="index.php" class="brand">
        <span class="brand-mark">PL</span>
        <span>Profesional Linker</span>
      </a>

      <nav aria-label="Navegación principal">
        <ul class="nav-links">
          <li><a href="index.php">Inicio</a></li>
          <li><a href="explorar.php">Explorar Datos y Mapa</a></li>
          <li><a href="index.php#nosotros">Misión y Visión</a></li>
        </ul>
      </nav>

      <div class="nav-actions">
        <a href="index.php" class="btn btn-outline">Volver al inicio</a>
      </div>
    </div>
  </header>

  <main class="container">
    <?php if ($error !== ''): ?>
      <div class="alert alert-error" style="margin-top: 1.5rem;"><?= e($error) ?></div>
    <?php endif; ?>

    <div class="auth-grid">
      <section class="auth-card">
        <h2>Iniciar Sesión</h2>
        <p>Ingresa con tu cuenta de Alumno, Empresa o Responsable Académico.</p>

        <form action="acceso.php" method="post">
          <input type="hidden" name="accion" value="login">

          <div class="form-group">
            <label for="login-correo">Correo electrónico</label>
            <input type="email" id="login-correo" name="correo" class="form-control" required placeholder="usuario@ejemplo.mx">
          </div>

          <div class="form-group">
            <label for="login-pass">Contraseña</label>
            <input type="password" id="login-pass" name="password" class="form-control" required placeholder="••••••••">
          </div>

          <button type="submit" class="btn btn-primary" style="width: 100%;">Entrar al panel</button>
        </form>

        <div class="demo-box">
          <strong>Cuentas de prueba (contraseña: <code>demo123</code>):</strong>
          <ul>
            <li><strong>Alumno:</strong> <code>alan.alumno@ejemplo.edu.mx</code></li>
            <li><strong>Empresa:</strong> <code>rh@sistemasvalle.mx</code></li>
            <li><strong>Académico:</strong> <code>vinculacion@escom.ipn.mx</code></li>
          </ul>
        </div>
      </section>

      <section class="auth-card">
        <h2>Crear Cuenta Nueva</h2>
        <p>Regístrate en el XML del sistema según tu rol de vinculación.</p>

        <form action="acceso.php" method="post">
          <input type="hidden" name="accion" value="registro">

          <div class="form-group">
            <label for="reg-rol">Rol en la plataforma</label>
            <select id="reg-rol" name="rol" class="form-control" required>
              <option value="alumno">Alumno / Egresado</option>
              <option value="empresa">Empresa Reclutadora</option>
              <option value="academico">Responsable de Unidad Académica</option>
            </select>
          </div>

          <div class="form-group">
            <label for="reg-nombre">Nombre completo / Razón social / Unidad</label>
            <input type="text" id="reg-nombre" name="nombre" class="form-control" required placeholder="Ej. Laura Pérez / TechMX">
          </div>

          <div class="form-group">
            <label for="reg-correo">Correo electrónico</label>
            <input type="email" id="reg-correo" name="correo" class="form-control" required placeholder="correo@institucion.mx">
          </div>

          <div class="form-row-2">
            <div class="form-group">
              <label for="reg-pass">Contraseña (mín. 6)</label>
              <input type="password" id="reg-pass" name="password" class="form-control" minlength="6" required>
            </div>

            <div class="form-group">
              <label for="reg-detalle">Sector o Dirección (opcional)</label>
              <input type="text" id="reg-detalle" name="detalle" class="form-control" placeholder="Ej. Software / CDMX">
            </div>
          </div>

          <button type="submit" class="btn btn-outline" style="width: 100%;">Registrarme y acceder</button>
        </form>
      </section>
    </div>
  </main>

  <footer class="footer">
    <div class="container footer-inner">
      <div><strong>Profesional Linker</strong> — Acceso Seguro por Roles</div>
      <div>© 2026 Profesional Linker.</div>
    </div>
  </footer>

</body>
</html>
