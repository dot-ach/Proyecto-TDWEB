# Mapa de Sitio — Profesional Linker

## Vistas Públicas
- `index.php` — Página de inicio con buscador multicriterio (`GET`), mapa SVG general de instituciones y empresas, métricas rápidas e identidad institucional (Misión y Visión).
- `explorar.php` — Explorador completo con filtros `GET` (`q`, `categoria`, `modalidad`, `sede_id`), mapa SVG sincronizado, tabla de resumen con fila de totales/promedios, ficha fotográfica de la sede seleccionada, gráfica temporal (Tiempo, Valores, Unidades) y objeto de referencia de habilidades.
- `acceso.php` — Inicio de sesión y registro de nuevas cuentas por rol (`alumno`, `empresa`, `academico`).
- `logout.php` — Cierre de sesión y redirección a `index.php`.

## Paneles Privados por Rol
- `panel-alumno.php` — Dashboard con barra lateral fija para perfil académico, gestión de habilidades (1–5), listado de vacantes con porcentaje y desglose de coincidencia, y seguimiento de postulaciones.
- `panel-empresa.php` — Dashboard con barra lateral fija para datos corporativos/georreferencia, publicación de vacantes, gestión de estado (`activa`/`cerrada`) y revisión de postulantes.
- `panel-academico.php` — Dashboard con barra lateral fija para datos del plantel, alta de carreras y perfiles de egreso, catálogo de habilidades e indicadores de vinculación.
