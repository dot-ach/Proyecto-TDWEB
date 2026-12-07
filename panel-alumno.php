<?php
declare(strict_types=1);

require_once __DIR__ . '/src/auth.php';
require_once __DIR__ . '/src/matching.php';

$usuario = requerirRol('alumno');
$alumnoId = (string)$usuario['entidad_id'];

$mensajeExito = '';
$mensajeError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = (string)($_POST['accion'] ?? '');

    if ($accion === 'actualizar_perfil') {
        $dom = cargarDom('instituciones');
        $alumnoEl = buscarPorId($dom, 'alumno', $alumnoId);
        if ($alumnoEl !== null) {
            $instId = trim((string)($_POST['institucion_id'] ?? ''));
            $carId = trim((string)($_POST['carrera_id'] ?? ''));
            $semestre = max(1, min(14, (int)($_POST['semestre'] ?? 1)));

            if ($instId !== '' && $carId !== '') {
                $alumnoEl->setAttribute('institucion_id', $instId);
                $alumnoEl->setAttribute('carrera_id', $carId);
                establecerHijoTexto($dom, $alumnoEl, 'semestre', (string)$semestre);

                $res = guardarDom('instituciones', $dom);
                if ($res['ok']) {
                    $mensajeExito = 'Perfil académico actualizado correctamente en XML.';
                } else {
                    $mensajeError = 'Error de validación XSD: ' . implode(', ', $res['errores']);
                }
            }
        }
    } elseif ($accion === 'guardar_habilidad') {
        $nomHab = trim((string)($_POST['habilidad_nombre'] ?? ''));
        $nivel = max(1, min(5, (int)($_POST['habilidad_nivel'] ?? 3)));

        if ($nomHab !== '') {
            $dom = cargarDom('instituciones');
            $alumnoEl = buscarPorId($dom, 'alumno', $alumnoId);
            if ($alumnoEl !== null) {
                $cont = $alumnoEl->getElementsByTagName('habilidades_alumno')->item(0);
                if (!$cont instanceof DOMElement) {
                    $cont = $dom->createElement('habilidades_alumno');
                    $alumnoEl->appendChild($cont);
                }

                $actualizada = false;
                foreach ($cont->getElementsByTagName('habilidad') as $h) {
                    if (mb_strtolower($h->getAttribute('nombre')) === mb_strtolower($nomHab)) {
                        $h->setAttribute('nivel', (string)$nivel);
                        $actualizada = true;
                        break;
                    }
                }
                if (!$actualizada) {
                    $nueva = $dom->createElement('habilidad');
                    $nueva->setAttribute('nombre', $nomHab);
                    $nueva->setAttribute('nivel', (string)$nivel);
                    $cont->appendChild($nueva);
                }

                $res = guardarDom('instituciones', $dom);
                if ($res['ok']) {
                    $mensajeExito = "Habilidad '{$nomHab}' guardada con nivel {$nivel}/5.";
                } else {
                    $mensajeError = 'Error al guardar habilidad: ' . implode(', ', $res['errores']);
                }
            }
        }
    } elseif ($accion === 'eliminar_habilidad') {
        $nomHab = trim((string)($_POST['habilidad_nombre'] ?? ''));
        $dom = cargarDom('instituciones');
        $alumnoEl = buscarPorId($dom, 'alumno', $alumnoId);
        if ($alumnoEl !== null) {
            $cont = $alumnoEl->getElementsByTagName('habilidades_alumno')->item(0);
            if ($cont instanceof DOMElement) {
                foreach ($cont->getElementsByTagName('habilidad') as $h) {
                    if ($h->getAttribute('nombre') === $nomHab) {
                        $cont->removeChild($h);
                        break;
                    }
                }
                $res = guardarDom('instituciones', $dom);
                if ($res['ok']) {
                    $mensajeExito = "Habilidad '{$nomHab}' eliminada.";
                } else {
                    $mensajeError = 'Error al eliminar habilidad: ' . implode(', ', $res['errores']);
                }
            }
        }
    } elseif ($accion === 'postular') {
        $vacId = trim((string)($_POST['vacante_id'] ?? ''));
        $msgPost = trim((string)($_POST['mensaje'] ?? ''));

        $academicoXml = cargarXml('instituciones');
        $sectorXml = cargarXml('empresas_vacantes');

        $aluXml = null;
        foreach ($academicoXml->alumnos->alumno as $a) {
            if ((string)$a['id'] === $alumnoId) {
                $aluXml = $a;
                break;
            }
        }
        $vacXml = null;
        foreach ($sectorXml->vacantes->vacante as $v) {
            if ((string)$v['id'] === $vacId) {
                $vacXml = $v;
                break;
            }
        }

        if ($aluXml !== null && $vacXml !== null) {
            $domPost = cargarDom('postulaciones');
            $yaPostulado = false;
            foreach ($domPost->getElementsByTagName('postulacion') as $p) {
                if ($p->getAttribute('alumno_id') === $alumnoId && $p->getAttribute('vacante_id') === $vacId) {
                    $yaPostulado = true;
                    break;
                }
            }

            if ($yaPostulado) {
                $mensajeError = 'Ya te encuentras postulado a esta vacante.';
            } else {
                $compat = calcularCompatibilidad($aluXml, $vacXml);
                $posId = generarSiguienteId($domPost, '//postulaciones/postulacion', 'POS');

                $posEl = $domPost->createElement('postulacion');
                $posEl->setAttribute('id', $posId);
                $posEl->setAttribute('alumno_id', $alumnoId);
                $posEl->setAttribute('vacante_id', $vacId);
                $posEl->setAttribute('estado', 'Enviada');
                $posEl->appendChild($domPost->createElement('fecha', date('Y-m-d')));
                $posEl->appendChild($domPost->createElement('compatibilidad', (string)$compat['porcentaje']));
                if ($msgPost !== '') {
                    $posEl->appendChild($domPost->createElement('mensaje', $msgPost));
                }
                $domPost->documentElement->appendChild($posEl);

                $res = guardarDom('postulaciones', $domPost);
                if ($res['ok']) {
                    $mensajeExito = "Postulación enviada ({$compat['porcentaje']}% de compatibilidad).";
                } else {
                    $mensajeError = 'Error al guardar postulación: ' . implode(', ', $res['errores']);
                }
            }
        }
    }
}

// Recargar datos actualizados para renderizado
$academicoXml = cargarXml('instituciones');
$sectorXml = cargarXml('empresas_vacantes');
$postulacionesXml = cargarXml('postulaciones');

$institucionesMap = indexarInstituciones($academicoXml);
$empresasMap = indexarEmpresas($sectorXml);

$alumno = null;
foreach ($academicoXml->alumnos->alumno as $a) {
    if ((string)$a['id'] === $alumnoId) {
        $alumno = $a;
        break;
    }
}

// Indexar vacantes y postulaciones del alumno
$vacantesMap = [];
foreach ($sectorXml->vacantes->vacante as $v) {
    $vacantesMap[(string)$v['id']] = $v;
}

$misPostulaciones = [];
$vacantesPostuladasIds = [];
foreach ($postulacionesXml->postulacion as $p) {
    if ((string)$p['alumno_id'] === $alumnoId) {
        $misPostulaciones[] = $p;
        $vacantesPostuladasIds[(string)$p['vacante_id']] = true;
    }
}

// Catálogo sugerido de habilidades de las carreras
$sugerenciasHab = [];
foreach ($academicoXml->instituciones->institucion as $inst) {
    foreach ($inst->carreras->carrera as $car) {
        foreach ($car->habilidades_carrera->habilidad as $h) {
            $sugerenciasHab[(string)$h['nombre']] = true;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Panel del Alumno | Profesional Linker</title>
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
        <div class="sidebar-user-role">Alumno · <?= e($alumnoId) ?></div>
        <div class="sidebar-user-name"><?= e((string)$usuario['nombre']) ?></div>
      </div>

      <ul class="sidebar-nav">
        <li><a href="#perfil" class="active">Perfil Académico</a></li>
        <li><a href="#habilidades">Mis Habilidades</a></li>
        <li><a href="#vacantes">Vacantes y Coincidencia</a></li>
        <li><a href="#postulaciones">Mis Postulaciones (<?= count($misPostulaciones) ?>)</a></li>
        <li><a href="explorar.php">Explorador y Mapa Público</a></li>
      </ul>
    </div>

    <div>
      <a href="logout.php" class="btn btn-outline" style="width: 100%;">Cerrar Sesión</a>
    </div>
  </aside>

  <main class="dashboard-main">
    <div class="dashboard-header">
      <div>
        <h1>Panel del Alumno / Egresado</h1>
        <p class="panel-subtitle">Administra tu perfil académico, declara tu nivel de habilidades y consulta tu compatibilidad con vacantes activas.</p>
      </div>
      <div class="nav-actions">
        <a href="explorar.php" class="btn btn-primary">Ver mapa y gráficas</a>
        <a href="logout.php" class="btn btn-outline">Cerrar Sesión</a>
      </div>
    </div>

    <?php if ($mensajeExito !== ''): ?>
      <div class="alert alert-success"><?= e($mensajeExito) ?></div>
    <?php endif; ?>
    <?php if ($mensajeError !== ''): ?>
      <div class="alert alert-error"><?= e($mensajeError) ?></div>
    <?php endif; ?>

    <?php if ($alumno !== null): ?>
    <div class="dashboard-grid-2" style="margin-bottom: 1.5rem;">
      <!-- Perfil Académico -->
      <section class="panel-card" id="perfil">
        <div class="panel-header">
          <div>
            <h2 class="panel-title">Perfil Académico</h2>
            <p class="panel-subtitle">Institución y carrera de procedencia.</p>
          </div>
        </div>

        <form action="panel-alumno.php" method="post">
          <input type="hidden" name="accion" value="actualizar_perfil">

          <div class="form-group">
            <label for="inst-select">Institución Educativa</label>
            <select id="inst-select" name="institucion_id" class="form-control" required>
              <?php foreach ($institucionesMap as $id => $inst): ?>
                <option value="<?= e($id) ?>" <?= (string)$alumno['institucion_id'] === $id ? 'selected' : '' ?>>
                  <?= e((string)$inst->nombre) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="form-group">
            <label for="car-select">Carrera</label>
            <select id="car-select" name="carrera_id" class="form-control" required>
              <?php foreach ($institucionesMap as $inst): ?>
                <?php foreach ($inst->carreras->carrera as $car): ?>
                  <option value="<?= e((string)$car['id']) ?>" <?= (string)$alumno['carrera_id'] === (string)$car['id'] ? 'selected' : '' ?>>
                    <?= e((string)$car->nombre) ?> (<?= e((string)$inst->nombre) ?>)
                  </option>
                <?php endforeach; ?>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="form-group">
            <label for="semestre-input">Semestre actual</label>
            <input type="number" id="semestre-input" name="semestre" class="form-control" min="1" max="14" value="<?= (int)$alumno->semestre ?>" required>
          </div>

          <button type="submit" class="btn btn-primary">Guardar perfil académico</button>
        </form>
      </section>

      <!-- Gestión de Habilidades -->
      <section class="panel-card" id="habilidades">
        <div class="panel-header">
          <div>
            <h2 class="panel-title">Declarar Habilidad (Nivel 1–5)</h2>
            <p class="panel-subtitle">1: Básico · 3: Intermedio · 5: Avanzado</p>
          </div>
        </div>

        <form action="panel-alumno.php" method="post" style="margin-bottom: 1.25rem;">
          <input type="hidden" name="accion" value="guardar_habilidad">

          <div class="form-row-2">
            <div class="form-group">
              <label for="hab-nombre">Nombre de la habilidad</label>
              <input type="text" id="hab-nombre" name="habilidad_nombre" list="lista-habilidades" class="form-control" required placeholder="Ej. PHP y Desarrollo Web">
              <datalist id="lista-habilidades">
                <?php foreach (array_keys($sugerenciasHab) as $sug): ?>
                  <option value="<?= e($sug) ?>">
                <?php endforeach; ?>
              </datalist>
            </div>

            <div class="form-group">
              <label for="hab-nivel">Nivel de dominio</label>
              <select id="hab-nivel" name="habilidad_nivel" class="form-control">
                <option value="1">1 - Básico</option>
                <option value="2">2 - Elemental</option>
                <option value="3">3 - Intermedio</option>
                <option value="4" selected>4 - Avanzado</option>
                <option value="5">5 - Experto</option>
              </select>
            </div>
          </div>

          <button type="submit" class="btn btn-primary">Agregar / Actualizar habilidad</button>
        </form>

        <div class="table-wrapper">
          <table>
            <thead>
              <tr>
                <th>Habilidad</th>
                <th>Nivel</th>
                <th>Acción</th>
              </tr>
            </thead>
            <tbody>
              <?php if (!isset($alumno->habilidades_alumno->habilidad) || count($alumno->habilidades_alumno->habilidad) === 0): ?>
                <tr><td colspan="3">No has declarado habilidades aún.</td></tr>
              <?php else: ?>
                <?php foreach ($alumno->habilidades_alumno->habilidad as $h): ?>
                  <tr>
                    <td><strong><?= e((string)$h['nombre']) ?></strong></td>
                    <td><span class="badge"><?= (int)$h['nivel'] ?> / 5</span></td>
                    <td>
                      <form action="panel-alumno.php" method="post" style="display:inline;">
                        <input type="hidden" name="accion" value="eliminar_habilidad">
                        <input type="hidden" name="habilidad_nombre" value="<?= e((string)$h['nombre']) ?>">
                        <button type="submit" class="btn btn-danger btn-sm" data-confirm="¿Eliminar esta habilidad?">Eliminar</button>
                      </form>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </section>
    </div>

    <!-- Vacantes y Cálculo de Coincidencia -->
    <section class="panel-card" id="vacantes" style="margin-bottom: 1.5rem;">
      <div class="panel-header">
        <div>
          <h2 class="panel-title">Vacantes Disponibles y Nivel de Coincidencia</h2>
          <p class="panel-subtitle">Comparativa automática entre tus habilidades declaradas y los requisitos de cada empresa.</p>
        </div>
      </div>

      <?php foreach ($sectorXml->vacantes->vacante as $vac): ?>
        <?php if ((string)$vac['estado'] !== 'activa') continue; ?>
        <?php
          $vacId = (string)$vac['id'];
          $empId = (string)$vac['empresa_id'];
          $emp = $empresasMap[$empId] ?? null;
          $compat = calcularCompatibilidad($alumno, $vac);
          $yaPostulado = isset($vacantesPostuladasIds[$vacId]);
        ?>
        <div class="vacancy-card">
          <div class="vacancy-card-header">
            <div>
              <h3 style="font-size: 1.05rem;"><?= e((string)$vac->titulo) ?></h3>
              <p class="panel-subtitle">
                <strong><?= e($emp !== null ? (string)$emp->nombre : $empId) ?></strong> ·
                <?= e((string)$vac['categoria']) ?> ·
                <?= e((string)$vac->modalidad) ?> ·
                $<?= number_format((int)$vac->salario_mensual) ?> MXN/mes
              </p>
            </div>
            <span class="compat-pill"><?= $compat['porcentaje'] ?>% coincidencia</span>
          </div>

          <div class="skills-ref-box" style="margin-top: 0.5rem; margin-bottom: 0.85rem;">
            <div class="skills-ref-title">Desglose habilidad por habilidad (<?= $compat['cumplidas'] ?> de <?= $compat['total'] ?> cumplidas)</div>
            <?php foreach ($compat['desglose'] as $d): ?>
              <div class="skill-bar-row">
                <span><?= e($d['nombre']) ?></span>
                <div class="skill-track">
                  <div class="skill-progress" style="width: <?= min(100, (int)round(($d['nivel_alumno'] / $d['nivel_requerido']) * 100)) ?>%;"></div>
                </div>
                <span>
                  Nivel <?= $d['nivel_alumno'] ?>/<?= $d['nivel_requerido'] ?> —
                  <strong><?= $d['cumple'] ? 'Cumple' : ($d['nivel_alumno'] > 0 ? 'Parcial' : 'Falta') ?></strong>
                </span>
              </div>
            <?php endforeach; ?>
          </div>

          <?php if ($yaPostulado): ?>
            <span class="badge badge-success">Ya postulado a esta vacante</span>
          <?php else: ?>
            <form action="panel-alumno.php" method="post" style="display:flex; gap:0.65rem; flex-wrap:wrap; align-items:center;">
              <input type="hidden" name="accion" value="postular">
              <input type="hidden" name="vacante_id" value="<?= e($vacId) ?>">
              <input type="text" name="mensaje" class="form-control" style="max-width: 420px;" placeholder="Mensaje breve para la empresa (opcional)">
              <button type="submit" class="btn btn-primary btn-sm">Postularme</button>
            </form>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
    </section>

    <!-- Mis Postulaciones -->
    <section class="panel-card" id="postulaciones">
      <div class="panel-header">
        <div>
          <h2 class="panel-title">Seguimiento de Mis Postulaciones</h2>
          <p class="panel-subtitle">Estado actual registrado en <code>data/postulaciones.xml</code>.</p>
        </div>
      </div>

      <div class="table-wrapper">
        <table>
          <thead>
            <tr>
              <th>ID</th>
              <th>Vacante</th>
              <th>Empresa</th>
              <th>Fecha</th>
              <th>Compatibilidad</th>
              <th>Estado</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($misPostulaciones)): ?>
              <tr><td colspan="6">Aún no has enviado postulaciones.</td></tr>
            <?php else: ?>
              <?php foreach ($misPostulaciones as $pos): ?>
                <?php
                  $v = $vacantesMap[(string)$pos['vacante_id']] ?? null;
                  $e = $v !== null ? ($empresasMap[(string)$v['empresa_id']] ?? null) : null;
                ?>
                <tr>
                  <td><strong><?= e((string)$pos['id']) ?></strong></td>
                  <td><?= e($v !== null ? (string)$v->titulo : (string)$pos['vacante_id']) ?></td>
                  <td><?= e($e !== null ? (string)$e->nombre : '—') ?></td>
                  <td><?= e((string)$pos->fecha) ?></td>
                  <td><strong><?= (int)$pos->compatibilidad ?>%</strong></td>
                  <td><span class="badge"><?= e((string)$pos['estado']) ?></span></td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </section>
    <?php endif; ?>
  </main>
</div>

<script src="assets/js/mapa.js"></script>
</body>
</html>
