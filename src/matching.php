<?php
declare(strict_types=1);

/**
 * Calcula la compatibilidad porcentual y el desglose habilidad por habilidad
 * entre un alumno (<alumno>) y una vacante (<vacante>).
 *
 * @return array{
 *   porcentaje: int,
 *   cumplidas: int,
 *   total: int,
 *   desglose: array<int, array{
 *     nombre: string,
 *     nivel_alumno: int,
 *     nivel_requerido: int,
 *     cumple: bool,
 *     aporte: float
 *   }>
 * }
 */
function calcularCompatibilidad(SimpleXMLElement $alumno, SimpleXMLElement $vacante): array
{
    $habilidadesAlumno = [];
    if (isset($alumno->habilidades_alumno->habilidad)) {
        foreach ($alumno->habilidades_alumno->habilidad as $hab) {
            $clave = mb_strtolower(trim((string)$hab['nombre']));
            $habilidadesAlumno[$clave] = (int)$hab['nivel'];
        }
    }

    $requeridas = [];
    if (isset($vacante->habilidades_requeridas->habilidad)) {
        foreach ($vacante->habilidades_requeridas->habilidad as $req) {
            $requeridas[] = $req;
        }
    }

    $total = count($requeridas);
    if ($total === 0) {
        return [
            'porcentaje' => 100,
            'cumplidas' => 0,
            'total' => 0,
            'desglose' => [],
        ];
    }

    $sumaAportes = 0.0;
    $cumplidas = 0;
    $desglose = [];

    foreach ($requeridas as $req) {
        $nombre = trim((string)$req['nombre']);
        $clave = mb_strtolower($nombre);
        $nivelReq = max(1, (int)$req['nivel_requerido']);
        $nivelAlu = $habilidadesAlumno[$clave] ?? 0;

        $cumple = $nivelAlu >= $nivelReq;
        if ($cumple) {
            $aporte = 1.0;
            $cumplidas++;
        } elseif ($nivelAlu > 0) {
            $aporte = $nivelAlu / $nivelReq;
        } else {
            $aporte = 0.0;
        }

        $sumaAportes += $aporte;
        $desglose[] = [
            'nombre' => $nombre,
            'nivel_alumno' => $nivelAlu,
            'nivel_requerido' => $nivelReq,
            'cumple' => $cumple,
            'aporte' => round($aporte * 100, 1),
        ];
    }

    $porcentaje = (int)round(($sumaAportes / $total) * 100);

    return [
        'porcentaje' => $porcentaje,
        'cumplidas' => $cumplidas,
        'total' => $total,
        'desglose' => $desglose,
    ];
}

/**
 * Construye un mapa asociativo de empresas indexado por su ID.
 *
 * @return array<string, SimpleXMLElement>
 */
function indexarEmpresas(SimpleXMLElement $sectorXml): array
{
    $mapa = [];
    foreach ($sectorXml->empresas->empresa as $emp) {
        $mapa[(string)$emp['id']] = $emp;
    }
    return $mapa;
}

/**
 * Construye un mapa asociativo de instituciones indexado por su ID.
 *
 * @return array<string, SimpleXMLElement>
 */
function indexarInstituciones(SimpleXMLElement $academicoXml): array
{
    $mapa = [];
    foreach ($academicoXml->instituciones->institucion as $inst) {
        $mapa[(string)$inst['id']] = $inst;
    }
    return $mapa;
}

/**
 * Filtra vacantes activas según criterios GET: q, categoria, modalidad, sede_id.
 *
 * @param array<string, SimpleXMLElement> $empresasMap
 * @return array<int, SimpleXMLElement>
 */
function filtrarVacantes(SimpleXMLElement $sectorXml, array $empresasMap, array $filtros): array
{
    $q = trim((string)($filtros['q'] ?? ''));
    $categoria = trim((string)($filtros['categoria'] ?? ''));
    $modalidad = trim((string)($filtros['modalidad'] ?? ''));
    $sedeId = trim((string)($filtros['sede_id'] ?? ''));

    $resultados = [];

    foreach ($sectorXml->vacantes->vacante as $vac) {
        if ((string)$vac['estado'] !== 'activa') {
            continue;
        }

        $empId = (string)$vac['empresa_id'];
        $emp = $empresasMap[$empId] ?? null;

        if ($sedeId !== '' && str_starts_with($sedeId, 'EMP-') && $empId !== $sedeId) {
            continue;
        }

        if ($categoria !== '' && $categoria !== 'todas' && (string)$vac['categoria'] !== $categoria) {
            continue;
        }

        if ($modalidad !== '' && $modalidad !== 'todas' && (string)$vac->modalidad !== $modalidad) {
            continue;
        }

        if ($q !== '') {
            $coincide = false;
            $titulo = (string)$vac->titulo;
            $nombreEmp = $emp !== null ? (string)$emp->nombre : '';
            $catVac = (string)$vac['categoria'];

            if (
                mb_stripos($titulo, $q) !== false ||
                mb_stripos($nombreEmp, $q) !== false ||
                mb_stripos($catVac, $q) !== false
            ) {
                $coincide = true;
            }

            if (!$coincide && isset($vac->habilidades_requeridas->habilidad)) {
                foreach ($vac->habilidades_requeridas->habilidad as $hab) {
                    if (mb_stripos((string)$hab['nombre'], $q) !== false) {
                        $coincide = true;
                        break;
                    }
                }
            }

            if (!$coincide) {
                continue;
            }
        }

        $resultados[] = $vac;
    }

    return $resultados;
}
