<?php
declare(strict_types=1);

require_once __DIR__ . '/xml_manager.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Devuelve el arreglo del usuario autenticado o null si no hay sesión.
 */
function usuarioActual(): ?array
{
    return $_SESSION['usuario'] ?? null;
}

/**
 * Devuelve la ruta del panel privado correspondiente a un rol.
 */
function rutaPanelPorRol(string $rol): string
{
    return match ($rol) {
        'alumno' => 'panel-alumno.php',
        'empresa' => 'panel-empresa.php',
        'academico' => 'panel-academico.php',
        default => 'index.php',
    };
}

/**
 * Verifica que exista sesión activa y que el rol coincida.
 */
function requerirRol(string $rolEsperado): array
{
    $usuario = usuarioActual();
    if ($usuario === null) {
        header('Location: acceso.php?error=sesion');
        exit;
    }
    if (($usuario['rol'] ?? '') !== $rolEsperado) {
        header('Location: ' . rutaPanelPorRol((string)($usuario['rol'] ?? '')));
        exit;
    }
    return $usuario;
}

/**
 * Autentica un usuario contra data/usuarios.xml.
 *
 * @return array{ok: bool, mensaje: string, usuario?: array}
 */
function iniciarSesion(string $correo, string $password): array
{
    $correo = trim(mb_strtolower($correo));
    if ($correo === '' || $password === '') {
        return ['ok' => false, 'mensaje' => 'Ingresa tu correo y contraseña.'];
    }

    $xml = cargarXml('usuarios');
    foreach ($xml->usuario as $u) {
        $correoXml = trim(mb_strtolower((string)$u->correo));
        if ($correoXml === $correo) {
            $hash = (string)$u->password_hash;
            if (password_verify($password, $hash)) {
                $datos = [
                    'id' => (string)$u['id'],
                    'rol' => (string)$u['rol'],
                    'nombre' => (string)$u->nombre,
                    'correo' => (string)$u->correo,
                    'entidad_id' => (string)$u->entidad_id,
                ];
                $_SESSION['usuario'] = $datos;
                return ['ok' => true, 'mensaje' => 'Sesión iniciada correctamente.', 'usuario' => $datos];
            }
            return ['ok' => false, 'mensaje' => 'Contraseña incorrecta.'];
        }
    }

    return ['ok' => false, 'mensaje' => 'No existe una cuenta registrada con ese correo.'];
}

/**
 * Registra un nuevo usuario y su entidad vinculada en XML con validación XSD.
 *
 * @return array{ok: bool, mensaje: string}
 */
function registrarUsuario(string $rol, string $nombre, string $correo, string $password, string $detalle = ''): array
{
    $rol = trim($rol);
    $nombre = trim($nombre);
    $correo = trim(mb_strtolower($correo));
    $detalle = trim($detalle);

    if (!in_array($rol, ['alumno', 'empresa', 'academico'], true)) {
        return ['ok' => false, 'mensaje' => 'Rol no válido.'];
    }
    if ($nombre === '' || !filter_var($correo, FILTER_VALIDATE_EMAIL) || strlen($password) < 6) {
        return ['ok' => false, 'mensaje' => 'Verifica nombre, correo válido y contraseña (mínimo 6 caracteres).'];
    }

    $domUsr = cargarDom('usuarios');
    foreach ($domUsr->getElementsByTagName('usuario') as $u) {
        $c = trim(mb_strtolower($u->getElementsByTagName('correo')->item(0)->textContent ?? ''));
        if ($c === $correo) {
            return ['ok' => false, 'mensaje' => 'El correo ya está registrado.'];
        }
    }

    $entidadId = '';

    if ($rol === 'alumno') {
        $domInst = cargarDom('instituciones');
        $entidadId = generarSiguienteId($domInst, '//alumnos/alumno', 'EST');
        $alumnosNode = $domInst->getElementsByTagName('alumnos')->item(0);

        $primerInst = $domInst->getElementsByTagName('institucion')->item(0);
        $instId = $primerInst instanceof DOMElement ? $primerInst->getAttribute('id') : 'INS-01';
        $primerCar = $domInst->getElementsByTagName('carrera')->item(0);
        $carId = $primerCar instanceof DOMElement ? $primerCar->getAttribute('id') : 'CAR-01';

        $alumnoEl = $domInst->createElement('alumno');
        $alumnoEl->setAttribute('id', $entidadId);
        $alumnoEl->setAttribute('institucion_id', $instId);
        $alumnoEl->setAttribute('carrera_id', $carId);
        $alumnoEl->appendChild($domInst->createElement('nombre', $nombre));
        $alumnoEl->appendChild($domInst->createElement('semestre', '1'));
        $alumnoEl->appendChild($domInst->createElement('habilidades_alumno'));
        $alumnosNode->appendChild($alumnoEl);

        $resInst = guardarDom('instituciones', $domInst);
        if (!$resInst['ok']) {
            return ['ok' => false, 'mensaje' => 'Error al crear expediente del alumno: ' . implode(', ', $resInst['errores'])];
        }
    } elseif ($rol === 'empresa') {
        $domEmp = cargarDom('empresas_vacantes');
        $entidadId = generarSiguienteId($domEmp, '//empresas/empresa', 'EMP');
        $empresasNode = $domEmp->getElementsByTagName('empresas')->item(0);

        $empEl = $domEmp->createElement('empresa');
        $empEl->setAttribute('id', $entidadId);
        $empEl->appendChild($domEmp->createElement('nombre', $nombre));
        $empEl->appendChild($domEmp->createElement('sector', $detalle !== '' ? $detalle : 'Tecnología y Servicios'));
        $empEl->appendChild($domEmp->createElement('direccion', 'Ciudad de México, CDMX'));
        $empEl->appendChild($domEmp->createElement('referencia', 'Sede registrada en plataforma'));
        $empEl->appendChild($domEmp->createElement('latitud', '19.4326'));
        $empEl->appendChild($domEmp->createElement('longitud', '-99.1332'));
        $empEl->appendChild($domEmp->createElement('map_x', '360'));
        $empEl->appendChild($domEmp->createElement('map_y', '170'));
        $empEl->appendChild($domEmp->createElement('foto', 'assets/img/planteles/sede-sur.svg'));

        $actEl = $domEmp->createElement('actividad_mensual');
        $actEl->setAttribute('unidad', 'Vacantes publicadas');
        foreach (['Ene 2026', 'Feb 2026', 'Mar 2026', 'Abr 2026', 'May 2026', 'Jun 2026'] as $mes) {
            $per = $domEmp->createElement('periodo');
            $per->setAttribute('mes', $mes);
            $per->setAttribute('valor', '1');
            $actEl->appendChild($per);
        }
        $empEl->appendChild($actEl);
        $empresasNode->appendChild($empEl);

        $resEmp = guardarDom('empresas_vacantes', $domEmp);
        if (!$resEmp['ok']) {
            return ['ok' => false, 'mensaje' => 'Error al registrar empresa: ' . implode(', ', $resEmp['errores'])];
        }
    } else {
        $domInst = cargarDom('instituciones');
        $entidadId = generarSiguienteId($domInst, '//instituciones/institucion', 'INS');
        $instsNode = $domInst->getElementsByTagName('instituciones')->item(0);

        $instEl = $domInst->createElement('institucion');
        $instEl->setAttribute('id', $entidadId);
        $instEl->appendChild($domInst->createElement('nombre', $nombre));
        $instEl->appendChild($domInst->createElement('direccion', $detalle !== '' ? $detalle : 'Ciudad de México, CDMX'));
        $instEl->appendChild($domInst->createElement('referencia', 'Unidad académica registrada'));
        $instEl->appendChild($domInst->createElement('latitud', '19.4326'));
        $instEl->appendChild($domInst->createElement('longitud', '-99.1332'));
        $instEl->appendChild($domInst->createElement('map_x', '310'));
        $instEl->appendChild($domInst->createElement('map_y', '160'));
        $instEl->appendChild($domInst->createElement('foto', 'assets/img/planteles/escom.svg'));
        $instEl->appendChild($domInst->createElement('carreras'));
        $instsNode->appendChild($instEl);

        $resInst = guardarDom('instituciones', $domInst);
        if (!$resInst['ok']) {
            return ['ok' => false, 'mensaje' => 'Error al registrar unidad académica: ' . implode(', ', $resInst['errores'])];
        }
    }

    $usrId = generarSiguienteId($domUsr, '//usuarios/usuario', 'USR');
    $usrEl = $domUsr->createElement('usuario');
    $usrEl->setAttribute('id', $usrId);
    $usrEl->setAttribute('rol', $rol);
    $usrEl->appendChild($domUsr->createElement('nombre', $nombre));
    $usrEl->appendChild($domUsr->createElement('correo', $correo));
    $usrEl->appendChild($domUsr->createElement('password_hash', password_hash($password, PASSWORD_DEFAULT)));
    $usrEl->appendChild($domUsr->createElement('entidad_id', $entidadId));
    $domUsr->documentElement->appendChild($usrEl);

    $resUsr = guardarDom('usuarios', $domUsr);
    if (!$resUsr['ok']) {
        return ['ok' => false, 'mensaje' => 'Error al guardar usuario: ' . implode(', ', $resUsr['errores'])];
    }

    $_SESSION['usuario'] = [
        'id' => $usrId,
        'rol' => $rol,
        'nombre' => $nombre,
        'correo' => $correo,
        'entidad_id' => $entidadId,
    ];

    return ['ok' => true, 'mensaje' => 'Registro completado.'];
}

function cerrarSesion(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }
    session_destroy();
}
