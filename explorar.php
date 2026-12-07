<?php
declare(strict_types=1);

require_once __DIR__ . '/src/auth.php';
require_once __DIR__ . '/src/matching.php';

$usuario = usuarioActual();
$academicoXml = cargarXml('instituciones');
$sectorXml = cargarXml('empresas_vacantes');

$empresasMap = indexarEmpresas($sectorXml);
$institucionesMap = indexarInstituciones($academicoXml);

// Si hay sesión de alumno, cargar su expediente para mostrar % de coincidencia
$alumnoActual = null;
if ($usuario !== null && $usuario['rol'] === 'alumno') {
    foreach ($academicoXml->alumnos->alumno as $al) {
        if ((string)$al['id'] === (string)$usuario['entidad_id']) {
            $alumnoActual = $al;
            break;
        }
    }
}

// Parámetros GET
$q = trim((string)($_GET['q'] ?? ''));
$categoria = trim((string)($_GET['categoria'] ?? ''));
$modalidad = trim((string)($_GET['modalidad'] ?? ''));
$sedeId = trim((string)($_GET['sede_id'] ?? ''));
$metrica = trim((string)($_GET['metrica'] ?? 'actividad')); // actividad | habilidades

$filtros = [
    'q' => $q,
    'categoria' => $categoria,
    'modalidad' => $modalidad,
    'sede_id' => $sedeId,
];

$vacantesFiltradas = filtrarVacantes($sectorXml, $empresasMap, $filtros);

// Construir lista unificada de sedes para el mapa (empresas + instituciones)
$sedesMapa = [];
foreach ($institucionesMap as $id => $inst) {
    $catInst = isset($inst->carreras->carrera[0]) ? (string)$inst->carreras->carrera[0]['categoria'] : 'Académica';
    if ($categoria !== '' && $categoria !== 'todas' && $catInst !== $categoria) {
        continue;
    }
    if ($q !== '' && mb_stripos((string)$inst->nombre, $q) === false && mb_stripos($catInst, $q) === false) {
        continue;
    }
    $sedesMapa[$id] = [
        'id' => $id,
        'tipo' => 'Institución',
        'nombre' => (string)$inst->nombre,
        'categoria' => $catInst,
        'direccion' => (string)$inst->direccion,
        'referencia' => (string)$inst->referencia,
        'latitud' => (float)$inst->latitud,
        'longitud' => (float)$inst->longitud,
        'map_x' => (int)$inst->map_x,
        'map_y' => (int)$inst->map_y,
        'foto' => (string)$inst->foto,
        'conteo' => isset($inst->carreras->carrera) ? count($inst->carreras->carrera) : 0,
        'xml' => $inst,
    ];
}

// Contar vacantes filtradas por empresa
$vacPorEmpFiltradas = [];
foreach ($vacantesFiltradas as $vac) {
    $eid = (string)$vac['empresa_id'];
    $vacPorEmpFiltradas[$eid] = ($vacPorEmpFiltradas[$eid] ?? 0) + 1;
}

foreach ($empresasMap as $id => $emp) {
    $tieneVacantes = ($vacPorEmpFiltradas[$id] ?? 0) > 0;
    if (($q !== '' || ($categoria !== '' && $categoria !== 'todas') || ($modalidad !== '' && $modalidad !== 'todas')) && !$tieneVacantes) {
        continue;
    }
    $sedesMapa[$id] = [
        'id' => $id,
        'tipo' => 'Empresa',
        'nombre' => (string)$emp->nombre,
        'categoria' => (string)$emp->sector,
        'direccion' => (string)$emp->direccion,
        'referencia' => (string)$emp->referencia,
        'latitud' => (float)$emp->latitud,
        'longitud' => (float)$emp->longitud,
        'map_x' => (int)$emp->map_x,
        'map_y' => (int)$emp->map_y,
        'foto' => (string)$emp->foto,
        'conteo' => $vacPorEmpFiltradas[$id] ?? 0,
        'xml' => $emp,
    ];
}

// Determinar sede seleccionada para la sección de gráfica + foto
if ($sedeId === '' || !isset($sedesMapa[$sedeId])) {
    if (!empty($vacantesFiltradas)) {
        $primeraEmpId = (string)$vacantesFiltradas[0]['empresa_id'];
        $sedeSeleccionada = $sedesMapa[$primeraEmpId] ?? reset($sedesMapa);
    } else {
        $sedeSeleccionada = reset($sedesMapa) ?: null;
    }
} else {
    $sedeSeleccionada = $sedesMapa[$sedeId];
}

// Construir URL conservando filtros GET
function urlConSede(string $idSede, string $q, string $categoria, string $modalidad, string $metrica): string
{
    $params = array_filter([
        'q' => $q,
        'categoria' => $categoria,
        'modalidad' => $modalidad,
        'metrica' => $metrica !== 'actividad' ? $metrica : '',
        'sede_id' => $idSede,
    ], static fn($v) => $v !== '');
    return 'explorar.php?' . http_build_query($params);
}

// Preparar datos de gráfica para la sede seleccionada
$seriePeriodos = [];
$unidadGrafica = 'Vacantes publicadas';
$maxValorGrafica = 20;

if ($sedeSeleccionada !== null) {
    $nodo = $sedeSeleccionada['xml'];
    if (isset($nodo->actividad_mensual->periodo)) {
        $unidadGrafica = (string)$nodo->actividad_mensual['unidad'];
        foreach ($nodo->actividad_mensual->periodo as $per) {
            $val = (int)$per['valor'];
            $seriePeriodos[] = [
                'mes' => (string)$per['mes'],
                'valor' => $val,
            ];
            if ($val > $maxValorGrafica) {
                $maxValorGrafica = (int)(ceil($val / 5) * 5);
            }
        }
    }
}

if (empty($seriePeriodos)) {
    foreach (['Ene 2026', 'Feb 2026', 'Mar 2026', 'Abr 2026', 'May 2026', 'Jun 2026'] as $m) {
        $seriePeriodos[] = ['mes' => $m, 'valor' => 0];
    }
}

// Habilidades de referencia para la sede/categoría seleccionada
$habilidadesReferencia = [];
if ($sedeSeleccionada !== null) {
    if ($sedeSeleccionada['tipo'] === 'Empresa') {
        $sid = $sedeSeleccionada['id'];
        foreach ($sectorXml->vacantes->vacante as $vac) {
            if ((string)$vac['empresa_id'] === $sid && (string)$vac['estado'] === 'activa') {
                foreach ($vac->habilidades_requeridas->habilidad as $hab) {
                    $nom = (string)$hab['nombre'];
                    $niv = (int)$hab['nivel_requerido'];
                    if (!isset($habilidadesReferencia[$nom]) || $niv > $habilidadesReferencia[$nom]) {
                        $habilidadesReferencia[$nom] = $niv;
                    }
                }
            }
        }
    } else {
        $nodoInst = $sedeSeleccionada['xml'];
        if (isset($nodoInst->carreras->carrera)) {
            foreach ($nodoInst->carreras->carrera as $car) {
                foreach ($car->habilidades_carrera->habilidad as $hab) {
                    $nom = (string)$hab['nombre'];
                    $niv = (int)$hab['nivel_esperado'];
                    if (!isset($habilidadesReferencia[$nom]) || $niv > $habilidadesReferencia[$nom]) {
                        $habilidadesReferencia[$nom] = $niv;
                    }
                }
            }
        }
    }
}

// Mapear habilidades del alumno actual (si existe) para comparativa
$habilidadesAlumnoMap = [];
if ($alumnoActual !== null && isset($alumnoActual->habilidades_alumno->habilidad)) {
    foreach ($alumnoActual->habilidades_alumno->habilidad as $hab) {
        $habilidadesAlumnoMap[mb_strtolower(trim((string)$hab['nombre']))] = (int)$hab['nivel'];
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Profesional Linker | Explorador de Datos, Mapa y Gráficas</title>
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
          <li><a href="explorar.php" class="active">Explorar Datos y Mapa</a></li>
          <li><a href="index.php#nosotros">Misión y Visión</a></li>
        </ul>
      </nav>

      <div class="nav-actions">
        <?php if ($usuario !== null): ?>
          <a href="<?= e(rutaPanelPorRol((string)$usuario['rol'])) ?>" class="btn btn-primary">Mi Panel (<?= e((string)$usuario['rol']) ?>)</a>
          <a href="logout.php" class="btn btn-outline">Cerrar Sesión</a>
        <?php else: ?>
          <a href="acceso.php" class="btn btn-primary">Iniciar Sesión</a>
        <?php endif; ?>
      </div>
    </div>
  </header>

  <section class="page-header">
    <div class="container">
      <h1>Explorador de Actividad, Vacantes y Ubicaciones</h1>
      <p>Filtra por texto, categoría o modalidad mediante consultas PHP/XML, selecciona una sede en el mapa SVG y analiza su gráfica temporal y referencia de habilidades.</p>
    </div>
  </section>

  <main class="container workspace">
    <aside class="filters-panel" aria-label="Filtros de búsqueda">
      <h2>Filtros de Consulta</h2>

      <form action="explorar.php" method="get">
        <?php if ($sedeId !== ''): ?>
          <input type="hidden" name="sede_id" value="<?= e($sedeId) ?>">
        <?php endif; ?>

        <div class="filter-group">
          <label for="filter-text">Palabra clave / Habilidad / Sede</label>
          <input type="text" id="filter-text" name="q" class="filter-control" value="<?= e($q) ?>" placeholder="Ej. PHP, Cálculo, TechNorte...">
        </div>

        <div class="filter-group">
          <label for="filter-category">Categoría Académica</label>
          <select id="filter-category" name="categoria" class="filter-control">
            <option value="">Todas las categorías</option>
            <?php foreach (['Ingeniería y Computación', 'Ciencias Exactas', 'Idiomas', 'Humanidades'] as $catOp): ?>
              <option value="<?= e($catOp) ?>" <?= $categoria === $catOp ? 'selected' : '' ?>><?= e($catOp) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="filter-group">
          <label for="filter-modality">Modalidad</label>
          <select id="filter-modality" name="modalidad" class="filter-control">
            <option value="">Todas las modalidades</option>
            <?php foreach (['Presencial', 'Híbrida', 'En línea'] as $modOp): ?>
              <option value="<?= e($modOp) ?>" <?= $modalidad === $modOp ? 'selected' : '' ?>><?= e($modOp) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <button type="submit" class="btn btn-primary" style="width: 100%; margin-bottom: 0.5rem;">Aplicar filtros</button>
        <a href="explorar.php" class="btn btn-outline" style="width: 100%;">Restablecer filtros</a>
      </form>
    </aside>

    <div class="content-stack">

      <!-- 1. Mapa interactivo sincronizado -->
      <section class="panel-card">
        <div class="panel-header">
          <div>
            <h2 class="panel-title">1. Mapa de Ubicaciones (Instituciones y Empresas)</h2>
            <p class="panel-subtitle">Haz clic sobre cualquier marcador para seleccionar la sede y sincronizar la tabla y gráfica inferior.</p>
          </div>
          <span class="badge"><?= count($sedesMapa) ?> ubicaciones visibles</span>
        </div>

        <div class="explore-map-box" role="region" aria-label="Mapa de ubicaciones filtradas">
          <svg class="explore-map-svg" viewBox="0 0 800 310" preserveAspectRatio="xMidYMid slice">
            <rect width="800" height="310" fill="#FEFCE8" />
            <polygon points="120,145 210,130 220,175 135,185" fill="#ECFCCB" stroke="#D9F99D" stroke-width="1.5" />
            <polygon points="520,205 605,195 615,245 530,250" fill="#ECFCCB" stroke="#D9F99D" stroke-width="1.5" />
            <g stroke="#FDE68A" stroke-width="1">
              <line x1="0" y1="62" x2="800" y2="62" />
              <line x1="0" y1="124" x2="800" y2="124" />
              <line x1="0" y1="186" x2="800" y2="186" />
              <line x1="0" y1="248" x2="800" y2="248" />
              <line x1="160" y1="0" x2="160" y2="310" />
              <line x1="320" y1="0" x2="320" y2="310" />
              <line x1="480" y1="0" x2="480" y2="310" />
              <line x1="640" y1="0" x2="640" y2="310" />
            </g>
            <path d="M 435,8 L 400,120 L 365,220 L 340,305" fill="none" stroke="#FFFFFF" stroke-width="10" />
            <path d="M 435,8 L 400,120 L 365,220 L 340,305" fill="none" stroke="#F59E0B" stroke-width="2" stroke-dasharray="6,4" />
            <path d="M 140,18 L 215,115 L 255,215 L 305,305" fill="none" stroke="#FFFFFF" stroke-width="9" />
            <path d="M 140,18 L 215,115 L 255,215 L 305,305" fill="none" stroke="#D97706" stroke-width="1.8" />
            <path d="M 50,168 L 400,156 L 750,148" fill="none" stroke="#FFFFFF" stroke-width="8" />
            <path d="M 50,168 L 400,156 L 750,148" fill="none" stroke="#D97706" stroke-width="1.5" />

            <text x="475" y="34" font-size="11" font-weight="700" fill="#92400E">ZONA NORTE · GUSTAVO A. MADERO</text>
            <text x="72" y="84" font-size="11" font-weight="700" fill="#92400E">NAUCALPAN · PONIENTE</text>
            <text x="475" y="192" font-size="11" font-weight="700" fill="#92400E">BENITO JUÁREZ · CENTRO</text>
            <text x="195" y="286" font-size="11" font-weight="700" fill="#92400E">ÁLVARO OBREGÓN · SUR</text>

            <?php foreach ($sedesMapa as $id => $s): ?>
              <?php
                $seleccionada = $sedeSeleccionada !== null && $sedeSeleccionada['id'] === $id;
                $esInst = $s['tipo'] === 'Institución';
                $mx = (int)round($s['map_x'] * 1.12);
                $my = (int)round($s['map_y'] * 0.78);
                $nombreCorto = trim(explode('(', $s['nombre'])[0]);
                if (mb_strlen($nombreCorto) > 20) {
                    $nombreCorto = mb_substr($nombreCorto, 0, 18) . '…';
                }
                $hrefSede = urlConSede($id, $q, $categoria, $modalidad, $metrica) . '#seccion-grafica';
              ?>
              <a href="<?= e($hrefSede) ?>">
                <g transform="translate(<?= $mx ?>, <?= $my ?>)" style="cursor:pointer;">
                  <?php if ($seleccionada): ?>
                    <circle r="21" fill="#FACC15" fill-opacity="0.55" />
                  <?php endif; ?>
                  <circle r="<?= $seleccionada ? '13' : '11' ?>"
                          fill="<?= $esInst ? ($seleccionada ? '#CA8A04' : '#EAB308') : '#0F172A' ?>"
                          stroke="<?= $esInst ? '#0F172A' : '#EAB308' ?>"
                          stroke-width="2" />
                  <text y="4" text-anchor="middle" font-size="10" font-weight="800" fill="<?= $esInst && !$seleccionada ? '#0F172A' : '#FFFFFF' ?>"><?= (int)$s['conteo'] ?></text>
                  <text y="-16" text-anchor="middle" font-size="10" font-weight="700" fill="#0F172A"><?= e($nombreCorto) ?></text>
                </g>
              </a>
            <?php endforeach; ?>
          </svg>

          <div class="map-status-pill">
            <?php if ($sedeSeleccionada !== null): ?>
              Sede seleccionada: <strong><?= e($sedeSeleccionada['nombre']) ?></strong> (<?= e($sedeSeleccionada['tipo']) ?>)
            <?php else: ?>
              Sin sedes visibles con los filtros actuales.
            <?php endif; ?>
          </div>
        </div>
      </section>

      <!-- 2. Tabla de Resumen de Datos -->
      <section class="panel-card">
        <div class="panel-header">
          <div>
            <h2 class="panel-title">2. Tabla de Resumen de Vacantes y Conjuntos de Datos</h2>
            <p class="panel-subtitle">Resultados generados desde <code>empresas_vacantes.xml</code><?= $alumnoActual !== null ? ' con cálculo de coincidencia para tu perfil' : '' ?>.</p>
          </div>
          <?php if ($sedeId !== ''): ?>
            <a href="<?= e(urlConSede('', $q, $categoria, $modalidad, $metrica)) ?>" class="btn btn-outline btn-sm">Mostrar todas las sedes</a>
          <?php endif; ?>
        </div>

        <div class="table-wrapper">
          <table>
            <thead>
              <tr>
                <th>Empresa / Sede</th>
                <th>Vacante</th>
                <th>Categoría</th>
                <th>Modalidad</th>
                <th>Horas/Sem</th>
                <th><?= $alumnoActual !== null ? 'Coincidencia' : 'Nivel Habilidad Prom.' ?></th>
                <th>Salario Mensual</th>
                <th>Acción</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($vacantesFiltradas)): ?>
                <tr>
                  <td colspan="8" style="text-align:center; padding: 1.5rem;">No se encontraron vacantes activas con los filtros seleccionados.</td>
                </tr>
              <?php else: ?>
                <?php
                  $totalVac = count($vacantesFiltradas);
                  $sumHoras = 0;
                  $sumSalario = 0;
                  $sumMetric = 0.0;
                ?>
                <?php foreach ($vacantesFiltradas as $vac): ?>
                  <?php
                    $empId = (string)$vac['empresa_id'];
                    $emp = $empresasMap[$empId] ?? null;
                    $nombreEmp = $emp !== null ? (string)$emp->nombre : $empId;
                    $horas = (int)$vac->horas_semana;
                    $salario = (int)$vac->salario_mensual;
                    $sumHoras += $horas;
                    $sumSalario += $salario;

                    $esFilaSeleccionada = $sedeSeleccionada !== null && $sedeSeleccionada['id'] === $empId;

                    if ($alumnoActual !== null) {
                        $compat = calcularCompatibilidad($alumnoActual, $vac);
                        $metricTexto = $compat['porcentaje'] . '%';
                        $sumMetric += $compat['porcentaje'];
                    } else {
                        $niveles = [];
                        foreach ($vac->habilidades_requeridas->habilidad as $h) {
                            $niveles[] = (int)$h['nivel_requerido'];
                        }
                        $promNiv = !empty($niveles) ? round(array_sum($niveles) / count($niveles), 1) : 0;
                        $metricTexto = $promNiv . ' / 5';
                        $sumMetric += $promNiv;
                    }
                  ?>
                  <tr class="<?= $esFilaSeleccionada ? 'selected-row' : '' ?>">
                    <td><strong><?= e($nombreEmp) ?></strong></td>
                    <td><?= e((string)$vac->titulo) ?></td>
                    <td><span class="badge"><?= e((string)$vac['categoria']) ?></span></td>
                    <td><?= e((string)$vac->modalidad) ?></td>
                    <td><?= $horas ?> hrs/sem</td>
                    <td><strong><?= e($metricTexto) ?></strong></td>
                    <td>$<?= number_format($salario) ?> MXN</td>
                    <td>
                      <a href="<?= e(urlConSede($empId, $q, $categoria, $modalidad, $metrica)) ?>#seccion-grafica" class="btn btn-outline btn-sm">Ver gráfica</a>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
            <tfoot>
              <tr>
                <td colspan="4">Total / Promedio del conjunto filtrado (<?= count($vacantesFiltradas) ?> vacantes)</td>
                <td><?= !empty($vacantesFiltradas) ? number_format($sumHoras / count($vacantesFiltradas), 1) : '0' ?> hrs/sem</td>
                <td>
                  <?php if (!empty($vacantesFiltradas)): ?>
                    <?= $alumnoActual !== null
                      ? round($sumMetric / count($vacantesFiltradas), 1) . '% prom.'
                      : round($sumMetric / count($vacantesFiltradas), 1) . ' / 5' ?>
                  <?php else: ?>
                    —
                  <?php endif; ?>
                </td>
                <td>$<?= !empty($vacantesFiltradas) ? number_format((int)round($sumSalario / count($vacantesFiltradas))) : '0' ?> MXN</td>
                <td>—</td>
              </tr>
            </tfoot>
          </table>
        </div>
      </section>

      <!-- 3. Gráfica por Categoría + Foto y Referencia del Lugar -->
      <?php if ($sedeSeleccionada !== null): ?>
      <section class="panel-card" id="seccion-grafica">
        <div class="panel-header">
          <div>
            <h2 class="panel-title">3. Actividad por Categoría y Referencia del Lugar</h2>
            <p class="panel-subtitle">Identificación visual de la sede seleccionada, evolución mensual y comparativa de habilidades.</p>
          </div>
        </div>

        <div class="analytics-grid">
          <div class="place-reference-card">
            <img class="place-photo" src="<?= e($sedeSeleccionada['foto']) ?>" alt="Fotografía de <?= e($sedeSeleccionada['nombre']) ?>">
            <div class="place-info">
              <span class="badge" style="margin-bottom: 0.45rem;"><?= e($sedeSeleccionada['tipo']) ?> · <?= e($sedeSeleccionada['categoria']) ?></span>
              <h3><?= e($sedeSeleccionada['nombre']) ?></h3>
              <p class="place-detail"><?= e($sedeSeleccionada['direccion']) ?></p>
              <p class="place-detail">Referencia: <?= e($sedeSeleccionada['referencia']) ?></p>
              <span class="coords-pill"><?= number_format($sedeSeleccionada['latitud'], 4) ?>° N, <?= number_format($sedeSeleccionada['longitud'], 4) ?>° W</span>
            </div>
          </div>

          <div>
            <div class="chart-box">
              <div class="chart-meta-bar">
                <span class="unit-tag">Unidad: <?= e($unidadGrafica) ?></span>
                <div class="chart-legend">
                  <span class="legend-swatch"></span>
                  <span>Sede: <?= e($sedeSeleccionada['nombre']) ?></span>
                </div>
              </div>

              <div class="chart-plot-area">
                <div class="y-axis">
                  <span><?= $maxValorGrafica ?></span>
                  <span><?= (int)round($maxValorGrafica * 0.75) ?></span>
                  <span><?= (int)round($maxValorGrafica * 0.5) ?></span>
                  <span><?= (int)round($maxValorGrafica * 0.25) ?></span>
                  <span>0</span>
                </div>

                <div class="bars-container">
                  <?php foreach ($seriePeriodos as $punto): ?>
                    <?php $pct = min(100, (int)round(($punto['valor'] / max(1, $maxValorGrafica)) * 100)); ?>
                    <div class="bar-col">
                      <span class="bar-val"><?= (int)$punto['valor'] ?></span>
                      <div class="bar-fill" style="height: <?= $pct ?>%;"></div>
                    </div>
                  <?php endforeach; ?>
                </div>

                <div class="x-axis">
                  <?php foreach ($seriePeriodos as $punto): ?>
                    <span><?= e($punto['mes']) ?></span>
                  <?php endforeach; ?>
                </div>
              </div>

              <div class="axis-caption">Eje horizontal: Tiempo (Enero – Junio 2026) · Eje vertical: <?= e($unidadGrafica) ?></div>
            </div>

            <!-- Objeto de referencia de habilidades -->
            <div class="skills-ref-box">
              <div class="skills-ref-title">
                Referencia de Habilidades Demandadas (Escala 1–5)
                <?= $alumnoActual !== null ? '· Comparativa con tu perfil (' . e((string)$alumnoActual->nombre) . ')' : '' ?>
              </div>
              <?php if (empty($habilidadesReferencia)): ?>
                <p class="panel-subtitle">No hay habilidades registradas para esta sede.</p>
              <?php else: ?>
                <?php foreach ($habilidadesReferencia as $nomHab => $nivelReq): ?>
                  <?php
                    $claveHab = mb_strtolower(trim($nomHab));
                    $nivelAlu = $habilidadesAlumnoMap[$claveHab] ?? null;
                    $pctReq = min(100, (int)round(($nivelReq / 5) * 100));
                  ?>
                  <div class="skill-bar-row">
                    <span><strong><?= e($nomHab) ?></strong></span>
                    <div class="skill-track" title="Nivel requerido: <?= $nivelReq ?>/5">
                      <div class="skill-progress" style="width: <?= $pctReq ?>%;"></div>
                    </div>
                    <span>
                      Req: <?= $nivelReq ?>/5
                      <?php if ($nivelAlu !== null): ?>
                        · Tú: <strong><?= $nivelAlu ?></strong>
                      <?php endif; ?>
                    </span>
                  </div>
                <?php endforeach; ?>
              <?php endif; ?>
            </div>
          </div>
        </div>
      </section>
      <?php endif; ?>

    </div>
  </main>

  <footer class="footer">
    <div class="container footer-inner">
      <div><strong>Profesional Linker</strong> — Explorador de Actividad y Vinculación</div>
      <div>© 2026 Profesional Linker.</div>
    </div>
  </footer>

</body>
</html>
