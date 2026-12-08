<?php

declare(strict_types=1);

require_once __DIR__ . '/src/auth.php';
require_once __DIR__ . '/src/matching.php';

$usuario = usuarioActual();
$academicoXml = cargarXml('instituciones');
$sectorXml = cargarXml('empresas_vacantes');

$sedes = [];

// Cargar instituciones académicas
foreach ($academicoXml->instituciones->institucion as $inst) {
  $numCarreras = isset($inst->carreras->carrera) ? count($inst->carreras->carrera) : 0;
  $catPrincipal = 'Académica';
  if ($numCarreras > 0) {
    $catPrincipal = (string)$inst->carreras->carrera[0]['categoria'];
  }
  $sedes[] = [
    'id' => (string)$inst['id'],
    'tipo' => 'Institución',
    'nombre' => (string)$inst->nombre,
    'categoria' => $catPrincipal,
    'direccion' => (string)$inst->direccion,
    'map_x' => (int)$inst->map_x,
    'map_y' => (int)$inst->map_y,
    'conteo' => $numCarreras,
    'etiqueta_conteo' => $numCarreras . ($numCarreras === 1 ? ' carrera' : ' carreras'),
  ];
}

// Contar vacantes activas por empresa y sumar horas
$vacantesActivas = 0;
$sumaHoras = 0;
$vacantesPorEmpresa = [];

foreach ($sectorXml->vacantes->vacante as $vac) {
  if ((string)$vac['estado'] === 'activa') {
    $vacantesActivas++;
    $sumaHoras += (int)$vac->horas_semana;
    $empId = (string)$vac['empresa_id'];
    $vacantesPorEmpresa[$empId] = ($vacantesPorEmpresa[$empId] ?? 0) + 1;
  }
}

foreach ($sectorXml->empresas->empresa as $emp) {
  $empId = (string)$emp['id'];
  $numVac = $vacantesPorEmpresa[$empId] ?? 0;
  $sedes[] = [
    'id' => $empId,
    'tipo' => 'Empresa',
    'nombre' => (string)$emp->nombre,
    'categoria' => (string)$emp->sector,
    'direccion' => (string)$emp->direccion,
    'map_x' => (int)$emp->map_x,
    'map_y' => (int)$emp->map_y,
    'conteo' => $numVac,
    'etiqueta_conteo' => $numVac . ($numVac === 1 ? ' vacante' : ' vacantes'),
  ];
}

$totalSedes = count($sedes);
$promedioHoras = $vacantesActivas > 0 ? round($sumaHoras / $vacantesActivas, 1) : 0;
$sedeInicial = $sedes[0] ?? [
  'id' => 'INS-01',
  'nombre' => 'Sin sedes registradas',
  'direccion' => '',
  'categoria' => '',
  'etiqueta_conteo' => '0',
];
?>
<!DOCTYPE html>
<html lang="es">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Profesional Linker | Inicio y Mapa de Vinculación</title>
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
          <li><a href="index.php" class="active">Inicio</a></li>
          <li><a href="explorar.php">Explorar Datos y Mapa</a></li>
          <li><a href="#nosotros">Misión y Visión</a></li>
        </ul>
      </nav>

      <div class="nav-actions">
        <a href="explorar.php" class="btn btn-outline">Ver Tablas y Gráficas</a>
        <?php if ($usuario !== null): ?>
          <a href="<?= e(rutaPanelPorRol((string)$usuario['rol'])) ?>" class="btn btn-primary">Mi Panel (<?= e((string)$usuario['rol']) ?>)</a>
          <a href="logout.php" class="btn btn-outline">Cerrar Sesión</a>
        <?php else: ?>
          <a href="acceso.php" class="btn btn-primary">Iniciar Sesión</a>
        <?php endif; ?>
      </div>
    </div>
  </header>

  <main>
    <section class="hero">
      <div class="container hero-content">
        <span class="hero-tag">Sistema de Vinculación Académica y Laboral</span>
        <h1>Conecta perfiles académicos, instituciones educativas y vacantes en empresas</h1>
        <p>Consulta la ubicación de planteles y empresas reclutadoras, explora las tablas de resumen por categoría y compara tus habilidades con la demanda real del sector productivo.</p>

        <form class="search-box" action="explorar.php" method="get">
          <input
            type="text"
            name="q"
            class="search-field"
            placeholder="Vacante, habilidad o empresa (ej. PHP, Cálculo, TechNorte)">

          <select name="categoria" class="search-field" aria-label="Categoría académica">
            <option value="">Todas las categorías</option>
            <option value="Ingeniería y Computación">Ingeniería y Computación</option>
            <option value="Ciencias Exactas">Ciencias Exactas</option>
            <option value="Idiomas">Idiomas</option>
            <option value="Humanidades">Humanidades</option>
          </select>

          <select name="modalidad" class="search-field" aria-label="Modalidad">
            <option value="">Cualquier modalidad</option>
            <option value="Presencial">Presencial</option>
            <option value="Híbrida">Híbrida</option>
            <option value="En línea">En línea</option>
          </select>

          <button type="submit" class="btn btn-primary">Buscar en mapa</button>
        </form>
      </div>
    </section>

    <section class="section">
      <div class="container">
        <div class="section-header">
          <div>
            <h2 class="section-title">Mapa de ubicaciones institucionales y empresariales</h2>
            <p class="section-subtitle">Selecciona una sede en el mapa SVG o en la lista lateral para inspeccionar su actividad.</p>
          </div>
          <a href="explorar.php" class="link-arrow">Abrir explorador completo con gráficas →</a>
        </div>

        <div class="map-overview-grid">
          <div class="map-card">
            <div class="interactive-map-viewport" id="general-map" role="region" aria-label="Mapa interactivo de instituciones y empresas">
              <div class="map-zoom-controls">
                <button type="button" class="zoom-btn" id="zoom-in" title="Acercar">+</button>
                <button type="button" class="zoom-btn" id="zoom-out" title="Alejar">−</button>
                <button type="button" class="zoom-btn" id="zoom-reset" title="Centrar mapa" style="font-size: 0.72rem;">1:1</button>
              </div>

              <svg class="map-svg" id="general-map-svg" viewBox="0 0 700 390" preserveAspectRatio="xMidYMid slice">
                <g id="map-viewport-group">
                  <rect x="-150" y="-150" width="1000" height="700" fill="#FEFCE8" />
                  <polygon points="110,180 185,165 195,215 120,225" fill="#ECFCCB" stroke="#D9F99D" stroke-width="1.5" />
                  <polygon points="440,265 510,255 520,305 450,310" fill="#ECFCCB" stroke="#D9F99D" stroke-width="1.5" />
                  <g stroke="#FDE68A" stroke-width="1">
                    <line x1="0" y1="75" x2="700" y2="75" />
                    <line x1="0" y1="150" x2="700" y2="150" />
                    <line x1="0" y1="225" x2="700" y2="225" />
                    <line x1="0" y1="300" x2="700" y2="300" />
                    <line x1="140" y1="0" x2="140" y2="390" />
                    <line x1="280" y1="0" x2="280" y2="390" />
                    <line x1="420" y1="0" x2="420" y2="390" />
                    <line x1="560" y1="0" x2="560" y2="390" />
                  </g>
                  <path d="M 380,10 L 350,150 L 315,280 L 295,385" fill="none" stroke="#FFFFFF" stroke-width="10" />
                  <path d="M 380,10 L 350,150 L 315,280 L 295,385" fill="none" stroke="#F59E0B" stroke-width="2" stroke-dasharray="6,4" />
                  <path d="M 120,25 L 185,145 L 220,275 L 265,385" fill="none" stroke="#FFFFFF" stroke-width="9" />
                  <path d="M 120,25 L 185,145 L 220,275 L 265,385" fill="none" stroke="#D97706" stroke-width="1.8" />
                  <path d="M 40,210 L 340,195 L 660,185" fill="none" stroke="#FFFFFF" stroke-width="8" />
                  <path d="M 40,210 L 340,195 L 660,185" fill="none" stroke="#D97706" stroke-width="1.5" />

                  <text x="415" y="42" font-size="11" font-weight="700" fill="#92400E">ZONA NORTE · GUSTAVO A. MADERO</text>
                  <text x="72" y="102" font-size="11" font-weight="700" fill="#92400E">NAUCALPAN · PONIENTE</text>
                  <text x="415" y="238" font-size="11" font-weight="700" fill="#92400E">BENITO JUÁREZ · CENTRO</text>
                  <text x="175" y="355" font-size="11" font-weight="700" fill="#92400E">ÁLVARO OBREGÓN · SUR</text>

                  <!-- Marcadores generados desde XML en PHP -->
                  <?php foreach ($sedes as $idx => $s): ?>
                    <?php
                    $esInst = $s['tipo'] === 'Institución';
                    $colorPin = $esInst ? '#EAB308' : '#0F172A';
                    $colorTexto = $esInst ? '#0F172A' : '#FFFFFF';
                    $nombreCorto = trim(explode('(', $s['nombre'])[0]);
                    $largo = function_exists('mb_strlen') ? mb_strlen($nombreCorto) : strlen($nombreCorto);
                    if ($largo > 22) {
                      $recorte = function_exists('mb_substr') ? mb_substr($nombreCorto, 0, 20) : substr($nombreCorto, 0, 20);
                      $nombreCorto = $recorte . '…';
                    }
                    ?>
                    <g transform="translate(<?= (int)$s['map_x'] ?>, <?= (int)$s['map_y'] ?>)"
                      style="cursor:pointer;"
                      class="js-preview-only"
                      data-sede-id="<?= e($s['id']) ?>"
                      data-nombre="<?= e($s['nombre']) ?>"
                      data-direccion="<?= e($s['direccion']) ?>"
                      data-resumen="<?= e($s['tipo'] . ' · ' . $s['categoria'] . ' · ' . $s['etiqueta_conteo']) ?>">
                      <circle r="12" fill="<?= $colorPin ?>" stroke="<?= $esInst ? '#0F172A' : '#EAB308' ?>" stroke-width="2" />
                      <text y="4" text-anchor="middle" font-size="10" font-weight="800" fill="<?= $colorTexto ?>"><?= (int)$s['conteo'] ?></text>
                      <text y="-16" text-anchor="middle" font-size="10" font-weight="700" fill="#0F172A"><?= e($nombreCorto) ?></text>
                    </g>
                  <?php endforeach; ?>
                </g>
              </svg>

              <div class="map-popup-card" id="map-popup">
                <div class="map-popup-title" id="popup-title"><?= e($sedeInicial['nombre']) ?></div>
                <div class="map-popup-meta" id="popup-address"><?= e($sedeInicial['direccion']) ?></div>
                <span class="map-popup-badge" id="popup-badge"><?= e($sedeInicial['categoria'] . ' · ' . $sedeInicial['etiqueta_conteo']) ?></span>
                <a href="explorar.php?sede_id=<?= urlencode($sedeInicial['id']) ?>" id="popup-link" class="map-popup-link">Ver gráfica y tabla resumen →</a>
              </div>
            </div>

            <div class="map-caption">
              <span>Referencia: Zona Metropolitana del Valle de México (Amarillo: Planteles · Oscuro: Empresas)</span>
              <span>Haz clic en cada marcador para inspeccionar</span>
            </div>
          </div>

          <aside class="location-sidebar">
            <div>
              <h3>Sedes con actividad reciente</h3>
              <ul class="school-quick-list" style="margin-top: 0.85rem;">
                <?php foreach (array_slice($sedes, 0, 5) as $idx => $s): ?>
                  <li>
                    <a href="explorar.php?sede_id=<?= urlencode($s['id']) ?>"
                      class="school-quick-item js-preview-only <?= $idx === 0 ? 'active' : '' ?>"
                      data-sede-id="<?= e($s['id']) ?>"
                      data-nombre="<?= e($s['nombre']) ?>"
                      data-direccion="<?= e($s['direccion']) ?>"
                      data-resumen="<?= e($s['tipo'] . ' · ' . $s['categoria'] . ' · ' . $s['etiqueta_conteo']) ?>">
                      <div class="school-quick-name"><?= e($s['nombre']) ?></div>
                      <div class="school-quick-meta"><?= e($s['tipo']) ?> · <?= e($s['etiqueta_conteo']) ?></div>
                    </a>
                  </li>
                <?php endforeach; ?>
              </ul>
            </div>

            <a href="explorar.php" class="btn btn-primary" style="width: 100%;">Ver tabla resumen y gráficas</a>
          </aside>
        </div>

        <div class="metrics-strip">
          <div class="metric-box">
            <div class="metric-value"><?= $vacantesActivas ?></div>
            <div class="metric-label">Vacantes activas registradas</div>
          </div>
          <div class="metric-box">
            <div class="metric-value"><?= $totalSedes ?></div>
            <div class="metric-label">Sedes georreferenciadas (XML)</div>
          </div>
          <div class="metric-box">
            <div class="metric-value"><?= $promedioHoras ?> hrs</div>
            <div class="metric-label">Carga promedio semanal</div>
          </div>
          <div class="metric-box">
            <div class="metric-value">2026-2</div>
            <div class="metric-label">Ciclo académico vigente</div>
          </div>
        </div>
      </div>
    </section>

    <section id="nosotros" class="section identity-section">
      <div class="container">
        <div class="section-header">
          <div>
            <h2 class="section-title">Identidad Institucional</h2>
            <p class="section-subtitle">Propósito y proyección de Profesional Linker como plataforma de vinculación académica y laboral.</p>
          </div>
        </div>

        <div class="identity-grid">
          <div class="identity-card">
            <h3>Misión</h3>
            <p>Conectar el talento estudiantil, recién egresado y egresado con el sector empresarial mediante una plataforma
              tecnológica intuitiva e inteligente que facilite la inserción laboral a través del análisis y comparación de competencias
              profesionales.
              Profesional Linker busca fortalecer la relación entre las instituciones educativas y las empresas, permitiendo que las
              primeras impulsen la empleabilidad de sus estudiantes y que las segundas encuentren candidatos con perfiles
              académicos y habilidades acordes con sus necesidades.</p>
          </div>

          <div class="identity-card">
            <h3>Visión</h3>
            <p>Consolidarse como una plataforma líder de vinculación académico-laboral a nivel nacional, convirtiéndose en un puente
              tecnológico entre las instituciones de educación superior, el talento profesional emergente y el sector empresarial.
              Se busca transformar los procesos tradicionales de reclutamiento mediante herramientas digitales de análisis de
              competencias, recomendación de oportunidades y localización geográfica, contribuyendo a una inserción laboral más
              accesible, transparente y basada en las capacidades profesionales de las personas.</p>
          </div>
        </div>
      </div>
    </section>
  </main>

  <footer class="footer">
    <div class="container footer-inner">
      <div><strong>Profesional Linker</strong> — Vinculación Académica y Empresarial (Base XML/XSD)</div>
      <div>© 2026 Profesional Linker. Todos los derechos reservados.</div>
    </div>
  </footer>

  <script src="assets/js/mapa.js"></script>
</body>

</html>