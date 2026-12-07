<?php
declare(strict_types=1);

require_once __DIR__ . '/src/auth.php';
require_once __DIR__ . '/src/matching.php';

$usuario = requerirRol('empresa');
$empresaId = (string)$usuario['entidad_id'];

$mensajeExito = '';
$mensajeError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = (string)($_POST['accion'] ?? '');

    if ($accion === 'actualizar_empresa') {
        $dom = cargarDom('empresas_vacantes');
        $empEl = buscarPorId($dom, 'empresa', $empresaId);
        if ($empEl !== null) {
            establecerHijoTexto($dom, $empEl, 'nombre', trim((string)($_POST['nombre'] ?? '')));
            establecerHijoTexto($dom, $empEl, 'sector', trim((string)($_POST['sector'] ?? '')));
            establecerHijoTexto($dom, $empEl, 'direccion', trim((string)($_POST['direccion'] ?? '')));
            establecerHijoTexto($dom, $empEl, 'referencia', trim((string)($_POST['referencia'] ?? '')));
            establecerHijoTexto($dom, $empEl, 'latitud', (string)(float)($_POST['latitud'] ?? 19.4326));
            establecerHijoTexto($dom, $empEl, 'longitud', (string)(float)($_POST['longitud'] ?? -99.1332));
            establecerHijoTexto($dom, $empEl, 'map_x', (string)max(20, min(680, (int)($_POST['map_x'] ?? 350))));
            establecerHijoTexto($dom, $empEl, 'map_y', (string)max(20, min(370, (int)($_POST['map_y'] ?? 180))));
            $foto = trim((string)($_POST['foto'] ?? 'assets/img/planteles/sede-sur.svg'));
            establecerHijoTexto($dom, $empEl, 'foto', $foto);

            $res = guardarDom('empresas_vacantes', $dom);
            if ($res['ok']) {
                $mensajeExito = 'Perfil corporativo actualizado en XML.';
            } else {
                $mensajeError = 'Error de validación XSD: ' . implode(', ', $res['errores']);
            }
        }
    } elseif ($accion === 'crear_vacante') {
        $titulo = trim((string)($_POST['titulo'] ?? ''));
        $categoria = trim((string)($_POST['categoria'] ?? 'Ingeniería y Computación'));
        $modalidad = trim((string)($_POST['modalidad'] ?? 'Híbrida'));
        $salario = max(1000, (int)($_POST['salario_mensual'] ?? 15000));
        $horas = max(1, min(60, (int)($_POST['horas_semana'] ?? 40)));

        if ($titulo !== '') {
            $dom = cargarDom('empresas_vacantes');
            $vacId = generarSiguienteId($dom, '//vacantes/vacante', 'VAC');
            $vacantesNode = $dom->getElementsByTagName('vacantes')->item(0);

            $vacEl = $dom->createElement('vacante');
            $vacEl->setAttribute('id', $vacId);
            $vacEl->setAttribute('empresa_id', $empresaId);
            $vacEl->setAttribute('categoria', $categoria);
            $vacEl->setAttribute('estado', 'activa');
            $vacEl->appendChild($dom->createElement('titulo', $titulo));
            $vacEl->appendChild($dom->createElement('modalidad', $modalidad));
            $vacEl->appendChild($dom->createElement('salario_mensual', (string)$salario));
            $vacEl->appendChild($dom->createElement('horas_semana', (string)$horas));
            $vacEl->appendChild($dom->createElement('fecha_publicacion', date('Y-m-d')));

            $habsEl = $dom->createElement('habilidades_requeridas');
            $nombresHab = $_POST['hab_nombre'] ?? [];
            $nivelesHab = $_POST['hab_nivel'] ?? [];
            if (is_array($nombresHab)) {
                foreach ($nombresHab as $idx => $nh) {
                    $nhTrim = trim((string)$nh);
                    if ($nhTrim !== '') {
                        $niv = max(1, min(5, (int)($nivelesHab[$idx] ?? 3)));
                        $hEl = $dom->createElement('habilidad');
                        $hEl->setAttribute('nombre', $nhTrim);
                        $hEl->setAttribute('nivel_requerido', (string)$niv);
                        $habsEl->appendChild($hEl);
                    }
                }
            }
            $vacEl->appendChild($habsEl);
            $vacantesNode->appendChild($vacEl);

            $res = guardarDom('empresas_vacantes', $dom);
            if ($res['ok']) {
                $mensajeExito = "Vacante '{$titulo}' ({$vacId}) publicada correctamente.";
            } else {
                $mensajeError = 'Error al publicar vacante: ' . implode(', ', $res['errores']);
            }
        }
    } elseif ($accion === 'cambiar_estado_vacante') {
        $vacId = trim((string)($_POST['vacante_id'] ?? ''));
        $nuevoEstado = (string)($_POST['nuevo_estado'] ?? 'activa');
        if (in_array($nuevoEstado, ['activa', 'cerrada'], true)) {
            $dom = cargarDom('empresas_vacantes');
            $vacEl = buscarPorId($dom, 'vacante', $vacId);
            if ($vacEl !== null && $vacEl->getAttribute('empresa_id') === $empresaId) {
                $vacEl->setAttribute('estado', $nuevoEstado);
                $res = guardarDom('empresas_vacantes', $dom);
                if ($res['ok']) {
                    $mensajeExito = "Estado de vacante {$vacId} actualizado a '{$nuevoEstado}'.";
                } else {
                    $mensajeError = implode(', ', $res['errores']);
                }
            }
        }
    } elseif ($accion === 'actualizar_postulacion') {
        $posId = trim((string)($_POST['postulacion_id'] ?? ''));
        $nuevoEstado = trim((string)($_POST['estado'] ?? 'En revisión'));
        $domPost = cargarDom('postulaciones');
        $posEl = buscarPorId($domPost, 'postulacion', $posId);
        if ($posEl !== null) {
            $posEl->setAttribute('estado', $nuevoEstado);
            $res = guardarDom('postulaciones', $domPost);
            if ($res['ok']) {
                $mensajeExito = "Estado de postulación {$posId} actualizado a '{$nuevoEstado}'.";
            } else {
                $mensajeError = implode(', ', $res['errores']);
            }
        }
    }
}

// Cargar datos actualizados
$sectorXml = cargarXml('empresas_vacantes');
$academicoXml = cargarXml('instituciones');
$postulacionesXml = cargarXml('postulaciones');

$empresa = null;
foreach ($sectorXml->empresas->empresa as $emp) {
    if ((string)$emp['id'] === $empresaId) {
        $empresa = $emp;
        break;
    }
}

$misVacantes = [];
$misVacantesIds = [];
foreach ($sectorXml->vacantes->vacante as $vac) {
    if ((string)$vac['empresa_id'] === $empresaId) {
        $misVacantes[] = $vac;
        $misVacantesIds[(string)$vac['id']] = $vac;
    }
}

$alumnosMap = [];
foreach ($academicoXml->alumnos->alumno as $al) {
    $alumnosMap[(string)$al['id']] = $al;
}

$postulacionesRecibidas = [];
foreach ($postulacionesXml->postulacion as $pos) {
    $vid = (string)$pos['vacante_id'];
    if (isset($misVacantesIds[$vid])) {
        $postulacionesRecibidas[] = $pos;
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Panel de Empresa | Profesional Linker</title>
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
        <div class="sidebar-user-role">Empresa · <?= e($empresaId) ?></div>
        <div class="sidebar-user-name"><?= e($empresa !== null ? (string)$empresa->nombre : (string)$usuario['nombre']) ?></div>
      </div>

      <ul class="sidebar-nav">
        <li><a href="#perfil" class="active">Perfil y Ubicación</a></li>
        <li><a href="#nueva-vacante">Publicar Vacante</a></li>
        <li><a href="#mis-vacantes">Mis Vacantes (<?= count($misVacantes) ?>)</a></li>
        <li><a href="#postulantes">Postulantes (<?= count($postulacionesRecibidas) ?>)</a></li>
        <li><a href="explorar.php?sede_id=<?= urlencode($empresaId) ?>">Ver mi sede en Explorador</a></li>
      </ul>
    </div>

    <div>
      <a href="logout.php" class="btn btn-outline" style="width: 100%;">Cerrar Sesión</a>
    </div>
  </aside>

  <main class="dashboard-main">
    <div class="dashboard-header">
      <div>
        <h1>Panel de Empresa Reclutadora</h1>
        <p class="panel-subtitle">Administra tu sede corporativa, publica ofertas laborales con habilidades requeridas y revisa candidatos.</p>
      </div>
      <div class="nav-actions">
        <a href="explorar.php?sede_id=<?= urlencode($empresaId) ?>" class="btn btn-primary">Ver en mapa y gráfica</a>
        <a href="logout.php" class="btn btn-outline">Cerrar Sesión</a>
      </div>
    </div>

    <?php if ($mensajeExito !== ''): ?>
      <div class="alert alert-success"><?= e($mensajeExito) ?></div>
    <?php endif; ?>
    <?php if ($mensajeError !== ''): ?>
      <div class="alert alert-error"><?= e($mensajeError) ?></div>
    <?php endif; ?>

    <?php if ($empresa !== null): ?>
    <div class="dashboard-grid-2" style="margin-bottom: 1.5rem;">
      <!-- Perfil Corporativo -->
      <section class="panel-card" id="perfil">
        <div class="panel-header">
          <div>
            <h2 class="panel-title">Perfil Corporativo y Georreferencia</h2>
            <p class="panel-subtitle">Datos visibles en el mapa y tabla de resumen.</p>
          </div>
        </div>

        <form action="panel-empresa.php" method="post">
          <input type="hidden" name="accion" value="actualizar_empresa">

          <div class="form-group">
            <label for="emp-nombre">Nombre de la empresa</label>
            <input type="text" id="emp-nombre" name="nombre" class="form-control" value="<?= e((string)$empresa->nombre) ?>" required>
          </div>

          <div class="form-group">
            <label for="emp-sector">Sector</label>
            <input type="text" id="emp-sector" name="sector" class="form-control" value="<?= e((string)$empresa->sector) ?>" required>
          </div>

          <div class="form-group">
            <label for="emp-dir">Dirección</label>
            <input type="text" id="emp-dir" name="direccion" class="form-control" value="<?= e((string)$empresa->direccion) ?>" required>
          </div>

          <div class="form-group">
            <label for="emp-ref">Referencia de ubicación</label>
            <input type="text" id="emp-ref" name="referencia" class="form-control" value="<?= e((string)$empresa->referencia) ?>" required>
          </div>

          <div class="form-row-2">
            <div class="form-group">
              <label for="emp-lat">Latitud</label>
              <input type="number" step="0.0001" id="emp-lat" name="latitud" class="form-control" value="<?= e((string)$empresa->latitud) ?>" required>
            </div>
            <div class="form-group">
              <label for="emp-lng">Longitud</label>
              <input type="number" step="0.0001" id="emp-lng" name="longitud" class="form-control" value="<?= e((string)$empresa->longitud) ?>" required>
            </div>
          </div>

          <div class="form-row-2">
            <div class="form-group">
              <label for="emp-mx">Posición Mapa X (20–680)</label>
              <input type="number" id="emp-mx" name="map_x" class="form-control" value="<?= (int)$empresa->map_x ?>" required>
            </div>
            <div class="form-group">
              <label for="emp-my">Posición Mapa Y (20–370)</label>
              <input type="number" id="emp-my" name="map_y" class="form-control" value="<?= (int)$empresa->map_y ?>" required>
            </div>
          </div>

          <div class="form-group">
            <label for="emp-foto">Fotografía / Ilustración de sede</label>
            <select id="emp-foto" name="foto" class="form-control">
              <?php foreach ([
                'assets/img/planteles/sede-sur.svg' => 'Sede Corporativa Sur',
                'assets/img/planteles/technorte.svg' => 'Centro de Ingeniería Norte',
                'assets/img/planteles/linguaglobal.svg' => 'Sede Poniente',
                'assets/img/planteles/editorial-mx.svg' => 'Oficinas Centrales',
              ] as $ruta => $etq): ?>
                <option value="<?= e($ruta) ?>" <?= (string)$empresa->foto === $ruta ? 'selected' : '' ?>><?= e($etq) ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <button type="submit" class="btn btn-primary">Guardar cambios de sede</button>
        </form>
      </section>

      <!-- Publicar Nueva Vacante -->
      <section class="panel-card" id="nueva-vacante">
        <div class="panel-header">
          <div>
            <h2 class="panel-title">Publicar Nueva Vacante</h2>
            <p class="panel-subtitle">Especifica categoría, modalidad, salario y habilidades mínimas.</p>
          </div>
        </div>

        <form action="panel-empresa.php" method="post">
          <input type="hidden" name="accion" value="crear_vacante">

          <div class="form-group">
            <label for="vac-titulo">Título del puesto</label>
            <input type="text" id="vac-titulo" name="titulo" class="form-control" required placeholder="Ej. Desarrollador PHP Senior">
          </div>

          <div class="form-row-2">
            <div class="form-group">
              <label for="vac-cat">Categoría</label>
              <select id="vac-cat" name="categoria" class="form-control">
                <option value="Ingeniería y Computación">Ingeniería y Computación</option>
                <option value="Ciencias Exactas">Ciencias Exactas</option>
                <option value="Idiomas">Idiomas</option>
                <option value="Humanidades">Humanidades</option>
              </select>
            </div>

            <div class="form-group">
              <label for="vac-mod">Modalidad</label>
              <select id="vac-mod" name="modalidad" class="form-control">
                <option value="Presencial">Presencial</option>
                <option value="Híbrida">Híbrida</option>
                <option value="En línea">En línea</option>
              </select>
            </div>
          </div>

          <div class="form-row-2">
            <div class="form-group">
              <label for="vac-sal">Salario mensual ($ MXN)</label>
              <input type="number" id="vac-sal" name="salario_mensual" class="form-control" value="18000" min="3000" required>
            </div>

            <div class="form-group">
              <label for="vac-hrs">Horas por semana</label>
              <input type="number" id="vac-hrs" name="horas_semana" class="form-control" value="40" min="5" max="60" required>
            </div>
          </div>

          <div class="form-group">
            <label>Habilidades requeridas (hasta 3)</label>
            <?php for ($i = 0; $i < 3; $i++): ?>
              <div class="form-row-2" style="margin-bottom: 0.45rem;">
                <input type="text" name="hab_nombre[]" class="form-control" placeholder="Habilidad <?= $i + 1 ?>" <?= $i === 0 ? 'required' : '' ?>>
                <select name="hab_nivel[]" class="form-control">
                  <option value="1">Nivel 1 (Básico)</option>
                  <option value="2">Nivel 2</option>
                  <option value="3" selected>Nivel 3 (Intermedio)</option>
                  <option value="4">Nivel 4 (Avanzado)</option>
                  <option value="5">Nivel 5 (Experto)</option>
                </select>
              </div>
            <?php endfor; ?>
          </div>

          <button type="submit" class="btn btn-primary">Publicar vacante en XML</button>
        </form>
      </section>
    </div>

    <!-- Mis Vacantes -->
    <section class="panel-card" id="mis-vacantes" style="margin-bottom: 1.5rem;">
      <div class="panel-header">
        <div>
          <h2 class="panel-title">Mis Vacantes Publicadas</h2>
          <p class="panel-subtitle">Ofertas registradas bajo <code><?= e($empresaId) ?></code>.</p>
        </div>
      </div>

      <div class="table-wrapper">
        <table>
          <thead>
            <tr>
              <th>ID</th>
              <th>Título</th>
              <th>Categoría</th>
              <th>Modalidad</th>
              <th>Salario</th>
              <th>Estado</th>
              <th>Acción</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($misVacantes)): ?>
              <tr><td colspan="7">No has publicado vacantes aún.</td></tr>
            <?php else: ?>
              <?php foreach ($misVacantes as $vac): ?>
                <?php $est = (string)$vac['estado']; ?>
                <tr>
                  <td><strong><?= e((string)$vac['id']) ?></strong></td>
                  <td><?= e((string)$vac->titulo) ?></td>
                  <td><span class="badge"><?= e((string)$vac['categoria']) ?></span></td>
                  <td><?= e((string)$vac->modalidad) ?></td>
                  <td>$<?= number_format((int)$vac->salario_mensual) ?> MXN</td>
                  <td><span class="badge <?= $est === 'activa' ? 'badge-success' : 'badge-neutral' ?>"><?= e($est) ?></span></td>
                  <td>
                    <form action="panel-empresa.php" method="post" style="display:inline;">
                      <input type="hidden" name="accion" value="cambiar_estado_vacante">
                      <input type="hidden" name="vacante_id" value="<?= e((string)$vac['id']) ?>">
                      <input type="hidden" name="nuevo_estado" value="<?= $est === 'activa' ? 'cerrada' : 'activa' ?>">
                      <button type="submit" class="btn btn-outline btn-sm">
                        <?= $est === 'activa' ? 'Cerrar' : 'Reactivar' ?>
                      </button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </section>

    <!-- Postulantes -->
    <section class="panel-card" id="postulantes">
      <div class="panel-header">
        <div>
          <h2 class="panel-title">Alumnos Postulados</h2>
          <p class="panel-subtitle">Revisa la compatibilidad de habilidades y actualiza el estado de seguimiento.</p>
        </div>
      </div>

      <div class="table-wrapper">
        <table>
          <thead>
            <tr>
              <th>ID</th>
              <th>Alumno</th>
              <th>Vacante</th>
              <th>Compatibilidad</th>
              <th>Mensaje</th>
              <th>Estado</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($postulacionesRecibidas)): ?>
              <tr><td colspan="6">No hay postulaciones registradas para tus vacantes.</td></tr>
            <?php else: ?>
              <?php foreach ($postulacionesRecibidas as $pos): ?>
                <?php
                  $al = $alumnosMap[(string)$pos['alumno_id']] ?? null;
                  $vac = $misVacantesIds[(string)$pos['vacante_id']] ?? null;
                ?>
                <tr>
                  <td><strong><?= e((string)$pos['id']) ?></strong></td>
                  <td><?= e($al !== null ? (string)$al->nombre : (string)$pos['alumno_id']) ?></td>
                  <td><?= e($vac !== null ? (string)$vac->titulo : (string)$pos['vacante_id']) ?></td>
                  <td><strong><?= (int)$pos->compatibilidad ?>%</strong></td>
                  <td><?= e((string)($pos->mensaje ?? '—')) ?></td>
                  <td>
                    <form action="panel-empresa.php" method="post" style="display:flex; gap:0.4rem; align-items:center;">
                      <input type="hidden" name="accion" value="actualizar_postulacion">
                      <input type="hidden" name="postulacion_id" value="<?= e((string)$pos['id']) ?>">
                      <select name="estado" class="form-control" style="padding:0.3rem 0.5rem; font-size:0.82rem;">
                        <?php foreach (['Enviada', 'En revisión', 'Entrevista', 'Aceptada', 'Rechazada'] as $st): ?>
                          <option value="<?= e($st) ?>" <?= (string)$pos['estado'] === $st ? 'selected' : '' ?>><?= e($st) ?></option>
                        <?php endforeach; ?>
                      </select>
                      <button type="submit" class="btn btn-outline btn-sm">Guardar</button>
                    </form>
                  </td>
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

</body>
</html>
