<?php
declare(strict_types=1);

require_once __DIR__ . '/src/auth.php';
require_once __DIR__ . '/src/matching.php';

$usuario = requerirRol('academico');
$institucionId = (string)$usuario['entidad_id'];

$mensajeExito = '';
$mensajeError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = (string)($_POST['accion'] ?? '');

    if ($accion === 'actualizar_unidad') {
        $dom = cargarDom('instituciones');
        $instEl = buscarPorId($dom, 'institucion', $institucionId);
        if ($instEl !== null) {
            establecerHijoTexto($dom, $instEl, 'nombre', trim((string)($_POST['nombre'] ?? '')));
            establecerHijoTexto($dom, $instEl, 'direccion', trim((string)($_POST['direccion'] ?? '')));
            establecerHijoTexto($dom, $instEl, 'referencia', trim((string)($_POST['referencia'] ?? '')));
            establecerHijoTexto($dom, $instEl, 'latitud', (string)(float)($_POST['latitud'] ?? 19.5045));
            establecerHijoTexto($dom, $instEl, 'longitud', (string)(float)($_POST['longitud'] ?? -99.1469));
            establecerHijoTexto($dom, $instEl, 'map_x', (string)max(20, min(680, (int)($_POST['map_x'] ?? 430))));
            establecerHijoTexto($dom, $instEl, 'map_y', (string)max(20, min(370, (int)($_POST['map_y'] ?? 58))));
            establecerHijoTexto($dom, $instEl, 'foto', trim((string)($_POST['foto'] ?? 'assets/img/planteles/escom.svg')));

            $res = guardarDom('instituciones', $dom);
            if ($res['ok']) {
                $mensajeExito = 'Datos y ubicación de la unidad académica actualizados en XML.';
            } else {
                $mensajeError = 'Error de validación XSD: ' . implode(', ', $res['errores']);
            }
        }
    } elseif ($accion === 'crear_carrera') {
        $nomCar = trim((string)($_POST['carrera_nombre'] ?? ''));
        $catCar = trim((string)($_POST['categoria'] ?? 'Ingeniería y Computación'));
        $perfil = trim((string)($_POST['perfil_egreso'] ?? ''));

        if ($nomCar !== '' && $perfil !== '') {
            $dom = cargarDom('instituciones');
            $instEl = buscarPorId($dom, 'institucion', $institucionId);
            if ($instEl !== null) {
                $carrerasNode = $instEl->getElementsByTagName('carreras')->item(0);
                if (!$carrerasNode instanceof DOMElement) {
                    $carrerasNode = $dom->createElement('carreras');
                    $instEl->appendChild($carrerasNode);
                }

                $carId = generarSiguienteId($dom, '//carreras/carrera', 'CAR');
                $carEl = $dom->createElement('carrera');
                $carEl->setAttribute('id', $carId);
                $carEl->setAttribute('categoria', $catCar);
                $carEl->appendChild($dom->createElement('nombre', $nomCar));
                $carEl->appendChild($dom->createElement('perfil_egreso', $perfil));

                $habsNode = $dom->createElement('habilidades_carrera');
                $nombresHab = $_POST['hab_nombre'] ?? [];
                $nivelesHab = $_POST['hab_nivel'] ?? [];
                if (is_array($nombresHab)) {
                    foreach ($nombresHab as $idx => $nh) {
                        $nhTrim = trim((string)$nh);
                        if ($nhTrim !== '') {
                            $niv = max(1, min(5, (int)($nivelesHab[$idx] ?? 4)));
                            $hEl = $dom->createElement('habilidad');
                            $hEl->setAttribute('nombre', $nhTrim);
                            $hEl->setAttribute('nivel_esperado', (string)$niv);
                            $habsNode->appendChild($hEl);
                        }
                    }
                }
                $carEl->appendChild($habsNode);
                $carrerasNode->appendChild($carEl);

                $res = guardarDom('instituciones', $dom);
                if ($res['ok']) {
                    $mensajeExito = "Carrera '{$nomCar}' ({$carId}) registrada correctamente.";
                } else {
                    $mensajeError = 'Error al registrar carrera: ' . implode(', ', $res['errores']);
                }
            }
        }
    } elseif ($accion === 'agregar_habilidad_carrera') {
        $carId = trim((string)($_POST['carrera_id'] ?? ''));
        $nomHab = trim((string)($_POST['habilidad_nombre'] ?? ''));
        $nivelEsp = max(1, min(5, (int)($_POST['nivel_esperado'] ?? 4)));

        if ($carId !== '' && $nomHab !== '') {
            $dom = cargarDom('instituciones');
            $carEl = buscarPorId($dom, 'carrera', $carId);
            if ($carEl !== null) {
                $habsNode = $carEl->getElementsByTagName('habilidades_carrera')->item(0);
                if (!$habsNode instanceof DOMElement) {
                    $habsNode = $dom->createElement('habilidades_carrera');
                    $carEl->appendChild($habsNode);
                }

                $actualizada = false;
                foreach ($habsNode->getElementsByTagName('habilidad') as $h) {
                    if (mb_strtolower($h->getAttribute('nombre')) === mb_strtolower($nomHab)) {
                        $h->setAttribute('nivel_esperado', (string)$nivelEsp);
                        $actualizada = true;
                        break;
                    }
                }
                if (!$actualizada) {
                    $hEl = $dom->createElement('habilidad');
                    $hEl->setAttribute('nombre', $nomHab);
                    $hEl->setAttribute('nivel_esperado', (string)$nivelEsp);
                    $habsNode->appendChild($hEl);
                }

                $res = guardarDom('instituciones', $dom);
                if ($res['ok']) {
                    $mensajeExito = "Habilidad '{$nomHab}' asociada a {$carId}.";
                } else {
                    $mensajeError = implode(', ', $res['errores']);
                }
            }
        }
    }
}

// Cargar datos actualizados
$academicoXml = cargarXml('instituciones');
$postulacionesXml = cargarXml('postulaciones');

$institucion = null;
foreach ($academicoXml->instituciones->institucion as $inst) {
    if ((string)$inst['id'] === $institucionId) {
        $institucion = $inst;
        break;
    }
}

$alumnosUnidad = [];
$alumnosIds = [];
foreach ($academicoXml->alumnos->alumno as $al) {
    if ((string)$al['institucion_id'] === $institucionId) {
        $alumnosUnidad[] = $al;
        $alumnosIds[(string)$al['id']] = true;
    }
}

$postulacionesUnidad = 0;
foreach ($postulacionesXml->postulacion as $p) {
    if (isset($alumnosIds[(string)$p['alumno_id']])) {
        $postulacionesUnidad++;
    }
}

$numCarreras = ($institucion !== null && isset($institucion->carreras->carrera)) ? count($institucion->carreras->carrera) : 0;
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Panel Académico | Profesional Linker</title>
  <link rel="stylesheet" href="assets/css/styles.css">
</head>
<body>

<div class="dashboard-layout">
  <aside class="sidebar">
    <div>
      <a href="index.php" class="brand">
        <span class="brand-mark">PL</span>
        <span>Profesional Linker</span>
      </a>

      <div class="sidebar-user">
        <div class="sidebar-user-role">Académico · <?= e($institucionId) ?></div>
        <div class="sidebar-user-name"><?= e($institucion !== null ? (string)$institucion->nombre : (string)$usuario['nombre']) ?></div>
      </div>

      <ul class="sidebar-nav">
        <li><a href="#unidad" class="active">Datos de Unidad</a></li>
        <li><a href="#nueva-carrera">Registrar Carrera</a></li>
        <li><a href="#carreras">Carreras y Habilidades (<?= $numCarreras ?>)</a></li>
        <li><a href="#indicadores">Indicadores de Vinculación</a></li>
        <li><a href="explorar.php?sede_id=<?= urlencode($institucionId) ?>">Ver plantel en Explorador</a></li>
      </ul>
    </div>

    <div>
      <a href="logout.php" class="btn btn-outline" style="width: 100%;">Cerrar Sesión</a>
    </div>
  </aside>

  <main class="dashboard-main">
    <div class="dashboard-header">
      <div>
        <h1>Panel de Responsable Académico</h1>
        <p class="panel-subtitle">Administra tu unidad académica, registra carreras, perfiles de egreso y catálogos de habilidades.</p>
      </div>
      <div class="nav-actions">
        <a href="explorar.php?sede_id=<?= urlencode($institucionId) ?>" class="btn btn-primary">Ver en mapa y gráfica</a>
        <a href="logout.php" class="btn btn-outline">Cerrar Sesión</a>
      </div>
    </div>

    <?php if ($mensajeExito !== ''): ?>
      <div class="alert alert-success"><?= e($mensajeExito) ?></div>
    <?php endif; ?>
    <?php if ($mensajeError !== ''): ?>
      <div class="alert alert-error"><?= e($mensajeError) ?></div>
    <?php endif; ?>

    <?php if ($institucion !== null): ?>
    <div class="metrics-strip" id="indicadores" style="margin-top: 0; margin-bottom: 1.5rem;">
      <div class="metric-box">
        <div class="metric-value"><?= $numCarreras ?></div>
        <div class="metric-label">Carreras registradas</div>
      </div>
      <div class="metric-box">
        <div class="metric-value"><?= count($alumnosUnidad) ?></div>
        <div class="metric-label">Alumnos vinculados</div>
      </div>
      <div class="metric-box">
        <div class="metric-value"><?= $postulacionesUnidad ?></div>
        <div class="metric-label">Postulaciones activas</div>
      </div>
      <div class="metric-box">
        <div class="metric-value">2026-2</div>
        <div class="metric-label">Ciclo académico</div>
      </div>
    </div>

    <div class="dashboard-grid-2" style="margin-bottom: 1.5rem;">
      <!-- Datos de Unidad Académica -->
      <section class="panel-card" id="unidad">
        <div class="panel-header">
          <div>
            <h2 class="panel-title">Datos y Ubicación del Plantel</h2>
            <p class="panel-subtitle">Información geográfica e imagen de referencia.</p>
          </div>
        </div>

        <form action="panel-academico.php" method="post">
          <input type="hidden" name="accion" value="actualizar_unidad">

          <div class="form-group">
            <label for="inst-nombre">Nombre de la Unidad Académica</label>
            <input type="text" id="inst-nombre" name="nombre" class="form-control" value="<?= e((string)$institucion->nombre) ?>" required>
          </div>

          <div class="form-group">
            <label for="inst-dir">Dirección</label>
            <input type="text" id="inst-dir" name="direccion" class="form-control" value="<?= e((string)$institucion->direccion) ?>" required>
          </div>

          <div class="form-group">
            <label for="inst-ref">Referencia</label>
            <input type="text" id="inst-ref" name="referencia" class="form-control" value="<?= e((string)$institucion->referencia) ?>" required>
          </div>

          <div class="form-row-2">
            <div class="form-group">
              <label for="inst-lat">Latitud</label>
              <input type="number" step="0.0001" id="inst-lat" name="latitud" class="form-control" value="<?= e((string)$institucion->latitud) ?>" required>
            </div>
            <div class="form-group">
              <label for="inst-lng">Longitud</label>
              <input type="number" step="0.0001" id="inst-lng" name="longitud" class="form-control" value="<?= e((string)$institucion->longitud) ?>" required>
            </div>
          </div>

          <div class="form-row-2">
            <div class="form-group">
              <label for="inst-mx">Mapa X</label>
              <input type="number" id="inst-mx" name="map_x" class="form-control" value="<?= (int)$institucion->map_x ?>" required>
            </div>
            <div class="form-group">
              <label for="inst-my">Mapa Y</label>
              <input type="number" id="inst-my" name="map_y" class="form-control" value="<?= (int)$institucion->map_y ?>" required>
            </div>
          </div>

          <div class="form-group">
            <label for="inst-foto">Fotografía / Ilustración</label>
            <select id="inst-foto" name="foto" class="form-control">
              <?php foreach ([
                'assets/img/planteles/escom.svg' => 'ESCOM - IPN (Zacatenco)',
                'assets/img/planteles/san-angel.svg' => 'Campus San Ángel',
                'assets/img/planteles/minerva.svg' => 'Plantel Minerva',
                'assets/img/planteles/del-valle.svg' => 'Sede Del Valle',
              ] as $ruta => $etq): ?>
                <option value="<?= e($ruta) ?>" <?= (string)$institucion->foto === $ruta ? 'selected' : '' ?>><?= e($etq) ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <button type="submit" class="btn btn-primary">Guardar datos del plantel</button>
        </form>
      </section>

      <!-- Registrar Nueva Carrera -->
      <section class="panel-card" id="nueva-carrera">
        <div class="panel-header">
          <div>
            <h2 class="panel-title">Registrar Carrera y Perfil de Egreso</h2>
            <p class="panel-subtitle">Define la carrera, su área y competencias base.</p>
          </div>
        </div>

        <form action="panel-academico.php" method="post">
          <input type="hidden" name="accion" value="crear_carrera">

          <div class="form-group">
            <label for="car-nombre">Nombre de la Carrera</label>
            <input type="text" id="car-nombre" name="carrera_nombre" class="form-control" required placeholder="Ej. Ingeniería en Ciencia de Datos">
          </div>

          <div class="form-group">
            <label for="car-cat">Categoría Académica</label>
            <select id="car-cat" name="categoria" class="form-control">
              <option value="Ingeniería y Computación">Ingeniería y Computación</option>
              <option value="Ciencias Exactas">Ciencias Exactas</option>
              <option value="Idiomas">Idiomas</option>
              <option value="Humanidades">Humanidades</option>
            </select>
          </div>

          <div class="form-group">
            <label for="car-perfil">Perfil de Egreso</label>
            <textarea id="car-perfil" name="perfil_egreso" class="form-control" rows="3" required placeholder="Describe las competencias y campo laboral del egresado..."></textarea>
          </div>

          <div class="form-group">
            <label>Habilidades esperadas (hasta 2 iniciales)</label>
            <?php for ($i = 0; $i < 2; $i++): ?>
              <div class="form-row-2" style="margin-bottom: 0.45rem;">
                <input type="text" name="hab_nombre[]" class="form-control" placeholder="Habilidad <?= $i + 1 ?>" <?= $i === 0 ? 'required' : '' ?>>
                <select name="hab_nivel[]" class="form-control">
                  <option value="3">Nivel esperado 3</option>
                  <option value="4" selected>Nivel esperado 4</option>
                  <option value="5">Nivel esperado 5</option>
                </select>
              </div>
            <?php endfor; ?>
          </div>

          <button type="submit" class="btn btn-primary">Registrar carrera en XML</button>
        </form>
      </section>
    </div>

    <!-- Catálogo de Carreras y Habilidades -->
    <section class="panel-card" id="carreras">
      <div class="panel-header">
        <div>
          <h2 class="panel-title">Carreras, Perfiles de Egreso y Catálogo de Habilidades</h2>
          <p class="panel-subtitle">Programas académicos registrados en <code><?= e($institucionId) ?></code>.</p>
        </div>
      </div>

      <?php if ($numCarreras === 0): ?>
        <p class="panel-subtitle">No hay carreras registradas en esta unidad académica.</p>
      <?php else: ?>
        <?php foreach ($institucion->carreras->carrera as $car): ?>
          <div class="vacancy-card">
            <div class="vacancy-card-header">
              <div>
                <h3 style="font-size: 1.05rem;"><?= e((string)$car->nombre) ?> (<?= e((string)$car['id']) ?>)</h3>
                <p class="panel-subtitle"><?= e((string)$car->perfil_egreso) ?></p>
              </div>
              <span class="badge"><?= e((string)$car['categoria']) ?></span>
            </div>

            <div style="margin-bottom: 0.75rem;">
              <strong style="font-size: 0.84rem;">Habilidades del perfil:</strong>
              <div style="display:flex; flex-wrap:wrap; gap:0.4rem; margin-top:0.35rem;">
                <?php foreach ($car->habilidades_carrera->habilidad as $h): ?>
                  <span class="badge"><?= e((string)$h['nombre']) ?> · Nivel <?= (int)$h['nivel_esperado'] ?>/5</span>
                <?php endforeach; ?>
              </div>
            </div>

            <form action="panel-academico.php" method="post" style="display:flex; gap:0.5rem; flex-wrap:wrap; align-items:center;">
              <input type="hidden" name="accion" value="agregar_habilidad_carrera">
              <input type="hidden" name="carrera_id" value="<?= e((string)$car['id']) ?>">
              <input type="text" name="habilidad_nombre" class="form-control" style="max-width: 260px;" required placeholder="Nueva habilidad de carrera">
              <select name="nivel_esperado" class="form-control" style="max-width: 160px;">
                <option value="3">Nivel 3</option>
                <option value="4" selected>Nivel 4</option>
                <option value="5">Nivel 5</option>
              </select>
              <button type="submit" class="btn btn-outline btn-sm">Agregar / Actualizar habilidad</button>
            </form>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </section>
    <?php endif; ?>
  </main>
</div>

</body>
</html>
