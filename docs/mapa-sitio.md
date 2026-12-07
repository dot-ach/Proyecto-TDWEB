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

## Árbol de Vistas y Navegación del Portal

```text
profesional-linker/
│
├── index.php                       # Inicio: buscador GET, mapa general SVG, métricas y Misión/Visión
│   ├── → explorar.php              # (Botón "Ver Tablas y Gráficas" / buscar en mapa)
│   ├── → acceso.php                # (Botón "Iniciar Sesión", si no hay sesión)
│   └── → panel-*.php / logout.php  # (Botones "Mi Panel" y "Cerrar Sesión", si hay sesión)
│
├── explorar.php                    # Explorador: filtros GET, mapa sincronizado, tabla resumen,
│   │                               # fotografía/coordenadas de sede, gráfica mensual y habilidades
│   ├── ?q=...&categoria=...&modalidad=...&sede_id=...
│   └── → index.php / acceso.php / panel-*.php / logout.php
│
├── acceso.php                      # Acceso: formulario de Login y Registro por rol
│   ├── rol="alumno"    ──▶ panel-alumno.php
│   ├── rol="empresa"   ──▶ panel-empresa.php
│   └── rol="academico" ──▶ panel-academico.php
│
├── panel-alumno.php                # Privado (Alumno / Egresado)
│   ├── #perfil                     # Institución, carrera y semestre
│   ├── #habilidades                # Declarar / eliminar habilidades (nivel 1–5)
│   ├── #vacantes                   # Vacantes activas con % de compatibilidad y postulación
│   ├── #postulaciones              # Seguimiento de postulaciones enviadas
│   ├── → explorar.php              # Ver mapa y gráficas (con % de coincidencia)
│   └── → logout.php                # Cerrar sesión
│
├── panel-empresa.php               # Privado (Empresa Reclutadora)
│   ├── #perfil                     # Datos corporativos, coordenadas y foto de sede
│   ├── #nueva-vacante              # Publicar oferta laboral con habilidades mínimas
│   ├── #mis-vacantes               # Activar o cerrar vacantes publicadas
│   ├── #postulantes                # Ver candidatos, compatibilidad y cambiar estado
│   ├── → explorar.php?sede_id=...  # Ver sede de la empresa en mapa y gráfica
│   └── → logout.php                # Cerrar sesión
│
├── panel-academico.php             # Privado (Responsable de Unidad Académica)
│   ├── #indicadores                # Contadores de carreras, alumnos y postulaciones
│   ├── #unidad                     # Datos, ubicación y foto del plantel
│   ├── #nueva-carrera              # Registrar carrera y perfil de egreso
│   ├── #carreras                   # Catálogo de carreras y habilidades esperadas
│   ├── → explorar.php?sede_id=...  # Ver plantel en mapa y gráfica
│   └── → logout.php                # Cerrar sesión
│
└── logout.php                      # Destruye la sesión PHP y redirige a index.php
```
