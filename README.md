# Profesional Linker

Plataforma web de vinculación académica y laboral que conecta a **alumnos/egresados de nivel superior**, **empresas reclutadoras** y **responsables de unidades académicas**. Permite consultar sedes en un mapa SVG interactivo, filtrar vacantes en tablas de resumen, analizar gráficas de actividad por periodo y calcular la coincidencia entre habilidades del alumno y requisitos de cada empresa.

---

## 1. Requisitos para Ejecutarlo en tu PC

- **PHP 8.0 o superior** con las extensiones estándar habilitadas: `dom`, `libxml`, `SimpleXML`, `mbstring` y `session` (vienen activas por defecto en PHP de Linux, XAMPP/WAMP/Laragon).
- **No requiere MySQL ni base de datos externa:** toda la información se guarda en archivos **XML** validados con **XSD**.

Verifica tu versión y extensiones de PHP en consola:
```bash
php -v
php -m | grep -E "dom|libxml|SimpleXML|mbstring"
```

---

## 2. Cómo Ejecutarlo

### Opción A: Servidor embebido de PHP (la más rápida para desarrollo)
Desde la carpeta raíz del proyecto ejecuta:
```bash
php -S localhost:8000
```
Luego abre en tu navegador:
- `http://localhost:8000/index.php`

### Opción B: Apache (Linux / XAMPP / WAMP)
1. Copia la carpeta del proyecto dentro del directorio público de Apache (por ejemplo `/var/www/html/profesional-linker` en Linux o `htdocs/profesional-linker` en XAMPP).
2. En Linux, asegúrate de que Apache (`www-data`) tenga permisos de lectura en todo el proyecto y de escritura sobre `data/` y `assets/uploads/`:
   ```bash
   chmod -R a+rX /var/www/html/profesional-linker
   chmod -R a+rwX /var/www/html/profesional-linker/data /var/www/html/profesional-linker/assets/uploads
   ```
3. Abre en tu navegador:
   - `http://localhost/profesional-linker/index.php`

---

## 3. Cuentas de Prueba

Puedes iniciar sesión desde `acceso.php` con cualquiera de los 3 roles (contraseña para todas: `demo123`), o registrar una cuenta nueva en el mismo formulario:

| Rol | Correo | Contraseña | Panel al que redirige |
| :--- | :--- | :--- | :--- |
| **Alumno** | `alan.alumno@ejemplo.edu.mx` | `demo123` | `panel-alumno.php` |
| **Empresa** | `rh@sistemasvalle.mx` | `demo123` | `panel-empresa.php` |
| **Académico** | `vinculacion@escom.ipn.mx` | `demo123` | `panel-academico.php` |

---

## 4. Cómo está Construido el Proyecto

### Arquitectura y Tecnologías
- **Frontend:** HTML5 semántico y CSS3 puro (Grid y Flexbox) en `assets/css/styles.css`.
- **JavaScript mínimo:** `assets/js/mapa.js` únicamente para zoom del mapa SVG, vista previa de tarjeta y confirmación de borrado. El filtrado, tablas, gráficas y sesiones corren en PHP.
- **Backend (`src/`):**
  - `src/xml_manager.php`: Lectura/escritura XML con `DOMDocument`, validación obligatoria contra XSD (`$dom->schemaValidate()`) antes de guardar y escritura segura con `LOCK_EX`.
  - `src/auth.php`: Control de sesiones (`$_SESSION`), `password_verify()` y protección por rol en paneles privados.
  - `src/matching.php`: Filtrado multicriterio (`q`, `categoria`, `modalidad`, `sede_id`) y cálculo de compatibilidad habilidad por habilidad (`calcularCompatibilidad()`).
- **Base de Datos XML y Esquemas XSD (`data/`):**
  - `data/usuarios.xml` ↔ `data/schemas/usuarios.xsd`
  - `data/instituciones.xml` ↔ `data/schemas/instituciones.xsd`
  - `data/empresas_vacantes.xml` ↔ `data/schemas/empresas_vacantes.xsd`
  - `data/postulaciones.xml` ↔ `data/schemas/postulaciones.xsd`

### Estructura de Carpetas
```text
profesional-linker/
├── index.php                  # Inicio: buscador, mapa SVG general, métricas, Misión/Visión
├── explorar.php               # Explorador: filtros GET, mapa, tabla resumen, gráficas y foto de sede
├── acceso.php                 # Login y registro por rol
├── logout.php                 # Cierre de sesión
├── panel-alumno.php           # Panel privado de Alumno/Egresado
├── panel-empresa.php          # Panel privado de Empresa Reclutadora
├── panel-academico.php        # Panel privado de Responsable Académico
├── assets/
│   ├── css/styles.css         # Hoja de estilos unificada
│   ├── js/mapa.js             # Zoom y vista previa del mapa SVG
│   ├── img/planteles/         # Ilustraciones SVG locales de planteles y sedes
│   └── uploads/               # Carpeta para cargas futuras
├── src/
│   ├── xml_manager.php        # Persistencia XML + validación XSD
│   ├── auth.php               # Sesiones y control de acceso por rol
│   └── matching.php           # Búsqueda y compatibilidad de habilidades
├── data/
│   ├── schemas/*.xsd          # Esquemas estructurales XSD
│   └── *.xml                  # Datos semilla y persistencia
└── docs/                      # Documentación técnica, manuales y mapa de sitio
```

---

## 5. Documentación Adicional (`docs/`)

- [Descripción del Sistema](docs/descripcion-sistema.md)
- [Mapa de Sitio y Árbol de Vistas](docs/mapa-sitio.md)
- [Modelo de Datos XML/XSD](docs/modelo-datos-xml.md)
- [Manual de Usuario](docs/manual-usuario.md)
- [Manual Técnico](docs/manual-tecnico.md)
