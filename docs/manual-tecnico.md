# Manual Técnico — Profesional Linker

## 1. Requisitos del Entorno
- Servidor web Apache en Linux (Debian/Ubuntu) o servidor embebido de PHP para pruebas (`php -S localhost:8000`).
- **PHP 8.0+** con extensiones `dom`, `libxml`, `SimpleXML`, `mbstring` y `session` habilitadas.
- Permisos de lectura y escritura para el usuario del servidor web (`www-data`) sobre `data/` y `assets/uploads/`.

## 2. Módulos del Servidor (`src/`)
- `src/xml_manager.php`: Centraliza `cargarDom()`, `cargarXml()`, `guardarDom()` (con `DOMDocument::schemaValidate()` y `LOCK_EX`), `generarSiguienteId()`, `buscarPorId()` y `e()` (`htmlspecialchars`).
- `src/auth.php`: Gestiona sesiones PHP (`$_SESSION['usuario']`), `iniciarSesion()`, `registrarUsuario()`, `requerirRol()` y `cerrarSesion()`.
- `src/matching.php`: Implementa `filtrarVacantes()` (búsqueda combinada por texto `mb_stripos`, categoría, modalidad y sede) y `calcularCompatibilidad($alumno, $vacante)` (cálculo proporcional de habilidades 1–5).

## 3. Verificación y Mantenimiento
Para validar la integridad de todos los archivos XML contra sus esquemas XSD desde consola:
```bash
php -r '
$p = [["data/usuarios.xml","data/schemas/usuarios.xsd"],["data/instituciones.xml","data/schemas/instituciones.xsd"],["data/empresas_vacantes.xml","data/schemas/empresas_vacantes.xsd"],["data/postulaciones.xml","data/schemas/postulaciones.xsd"]];
foreach ($p as [$x,$s]) { $d = new DOMDocument(); $d->load($x); var_dump($x, $d->schemaValidate($s)); }
'
```
