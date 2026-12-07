---
name: profesional-linker-entrega-2
description: >
  Implementa la Segunda Entrega (Funcionalidad Básica Completa) de la aplicación web "Profesional Linker" utilizando HTML5, CSS3, PHP, almacenamiento en XML validado con esquemas XSD y JavaScript mínimo. Úsase cuando se requiera codificar las interfaces, modelos de datos XML/XSD, mapas de ubicación, tablas de resumen, gráficas con tiempo/valores/unidades y operaciones CRUD/búsqueda en PHP.
---

# Skill de Desarrollo: Profesional Linker — Segunda Entrega

## 1. Contexto del Proyecto y Objetivo Actual

**Profesional Linker** es una plataforma web de vinculación académica y laboral que conecta a **alumnos/egresados de nivel superior**, **empresas reclutadoras** y **responsables de unidades académicas**. Su propósito central es permitir consultar datos de actividad específica dentro de instituciones educativas y empresas, visualizando ubicaciones geográficas, tablas de resumen y gráficas de competencias/habilidades.

### Estado del Proyecto
- **Primera Entrega (Completada):** Identidad institucional (Misión y Visión), descripción de fuentes de datos, mapa de sitio, diseño visual base y prototipos estáticos iniciales de `index.html` y `explorar.html`.
- **Segunda Entrega (Objetivo de esta Skill — Funcionalidad Básica Completa):**
  1. **Interfaces de usuario codificadas** en HTML5 y CSS3 para todos los roles y vistas públicas/privadas.
  2. **Modelos de datos y esquemas implementados** mediante archivos **XML** y validación estructural con **XSD** (incluyendo archivos semilla/migración).
  3. **Conexión funcional con la base de datos XML desde PHP** (lectura, filtrado multicriterio, alta/edición de registros y cálculo básico de coincidencias de habilidades).

---

## 2. Restricciones Técnicas Obligatorias

1. **Stack Tecnológico:**
   - **Frontend:** HTML5 semántico y CSS3 puro (Grid y Flexbox).
   - **Backend:** PHP 8+ (procesamiento de formularios mediante `POST` y consultas/filtros mediante `GET`, manejo de sesiones con `$_SESSION`).
   - **Base de Datos:** Archivos **XML** almacenados en el servidor, estructurados y validados mediante esquemas **XSD** (`DOMDocument::schemaValidate()`). No usar MySQL ni gestores externos.
   - **JavaScript (Uso Mínimo):** Mantener JavaScript al mínimo indispensable. Toda la lógica de filtrado, cálculo de tablas de resumen, renderizado de gráficas y navegación entre pestañas o vistas debe resolverse preferentemente del lado del servidor con **PHP** y **HTML/CSS**. Si se incluye JS, limitarlo exclusivamente a interacciones puntuales en el mapa SVG (mostrar tarjeta/tooltip al hacer clic en un marcador o control de zoom) o confirmación de eliminación.
2. **Entorno de Despliegue:** Servidor web Apache en Linux (Debian/Ubuntu). Asegurar que las rutas relativas funcionen correctamente y que los directorios de datos (`data/`) y cargas (`assets/uploads/`) tengan permisos de lectura/escritura adecuados para el servidor web.

---

## 3. Identidad Institucional y Lineamientos Visuales (UI/UX)

### 3.1 Identidad
- **Empresa:** Profesional Linker (Logotipo textual con distintivo `PL`).
- **Misión:** Facilitar y agilizar la vinculación entre instituciones educativas y profesionales de la enseñanza y el sector productivo mediante una plataforma digital transparente, centralizada y eficiente, garantizando que cada perfil encuentre oportunidades acordes a sus competencias académicas.
- **Visión:** Consolidarnos en los próximos cinco años como la red líder de reclutamiento y gestión de talento académico a nivel nacional, transformando la vinculación entre escuelas, egresados y empresas mediante procesos digitales ágiles, verificables y accesibles.

### 3.2 Paleta de Colores y Estilo Visual
Mantener una interfaz minimalista, plana, limpia y sin ruido visual ni animaciones innecesarias, usando tonos amarillos como acento institucional:

```css
:root {
  --bg-page: #F8FAFC;
  --bg-surface: #FFFFFF;
  --bg-subtle: #F1F5F9;
  --text-primary: #0F172A;
  --text-secondary: #475569;
  --text-muted: #64748B;
  --accent: #EAB308;
  --accent-hover: #CA8A04;
  --accent-deep: #A16207;
  --accent-soft: #FEF9C3;
  --accent-soft-border: #FDE047;
  --map-bg: #FEFCE8;
  --border: #E2E8F0;
  --border-strong: #CBD5E1;
  --radius: 8px;
}
```

- **Vistas Públicas:** Barra de navegación superior fija (`sticky`) con enlaces claros y botones de acceso.
- **Paneles Privados por Rol:** Diseño tipo *dashboard* con **barra lateral izquierda fija (`sidebar`)** para navegar entre las secciones de cada rol.

---

## 4. Estructura de Carpetas del Proyecto

El proyecto debe entregarse estrictamente organizado en las siguientes carpetas:

```text
profesional-linker/
├── index.php                     # Vista principal: buscador, mapa general, resumen y Misión/Visión
├── explorar.php                  # Explorador: filtros GET, mapa sincronizado, tabla resumen y gráficas
├── acceso.php                    # Inicio de sesión y registro por rol (Alumno, Empresa, Académico)
├── logout.php                    # Cierre de sesión PHP
├── panel-alumno.php              # Panel privado del alumno/egresado
├── panel-empresa.php             # Panel privado de la empresa reclutadora
├── panel-academico.php           # Panel privado del responsable de unidad académica
├── assets/                       # Archivos HTML, CSS, JavaScript e imágenes
│   ├── css/
│   │   └── styles.css            # Hoja de estilos global unificada
│   ├── js/
│   │   └── mapa.js               # Script mínimo para selección de marcadores en el mapa SVG
│   └── img/
│       └── planteles/            # Fotografías o ilustraciones SVG de referencia de sedes/empresas
├── src/                          # Código del lado del servidor (lógica PHP reutilizable)
│   ├── xml_manager.php           # Funciones de lectura, escritura, validación XSD y consultas XPath
│   ├── auth.php                  # Control de sesiones y verificación de rol activo
│   └── matching.php              # Lógica de cálculo de coincidencia de habilidades alumno-vacante
├── data/                         # Esquema de la base de datos XML y archivos semilla/migración
│   ├── schemas/
│   │   ├── usuarios.xsd
│   │   ├── instituciones.xsd
│   │   ├── empresas_vacantes.xsd
│   │   └── postulaciones.xsd
│   ├── usuarios.xml              # Usuarios de prueba para los 3 roles
│   ├── instituciones.xml         # Unidades académicas, carreras, perfiles de egreso y habilidades
│   ├── empresas_vacantes.xml     # Empresas, ubicaciones, ofertas laborales y habilidades requeridas
│   └── postulaciones.xml         # Solicitudes y estado de seguimiento
└── docs/                         # Documentación del proyecto
    ├── descripcion-sistema.md
    ├── mapa-sitio.md
    ├── modelo-datos-xml.md
    ├── manual-usuario.md
    └── manual-tecnico.md
```

---

## 5. Actores y Requerimientos Funcionales

### 5.1 Los Tres Roles del Sistema
1. **Alumno de nivel superior (`rol="alumno"`):**
   - Gestiona su perfil académico (institución, carrera) y declara sus **habilidades con su nivel de dominio** (ej. Básico, Intermedio, Avanzado o escala 1–5).
   - Consulta las vacantes disponibles y visualiza **su porcentaje/nivel de coincidencia** con las ofertas de las empresas, comparando el nivel que posee en cada habilidad contra el nivel requerido.
   - Interactúa con el mapa de oportunidades y da seguimiento a sus postulaciones.
2. **Empresa (`rol="empresa"`):**
   - Administra su perfil corporativo, ubicación geográfica (dirección, coordenadas/posición en mapa) y fotografía de sede.
   - Publica ofertas laborales especificando categoría/área, modalidad, salario, horario y **habilidades requeridas con el nivel mínimo esperado**.
   - Revisa los alumnos postulados y sus niveles de compatibilidad.
3. **Responsable de unidad académica (`rol="academico"`):**
   - Administra los datos y ubicación de su unidad académica/institución (con fotografía de referencia).
   - Registra las **carreras**, sube/describe los **perfiles de egreso** y define el catálogo de **habilidades asociadas a cada carrera**.
   - Consulta indicadores de actividad y vinculación de su unidad académica.

### 5.2 Visualizaciones Obligatorias (`index.php` y `explorar.php`)
1. **Mapa de Ubicaciones Interactivo (Autocontenido en SVG + PHP):**
   - No depender de CDNs externos que fallen en entornos locales; renderizar un mapa vectorial SVG limpio en tonos cálidos (`#FEFCE8`) con vialidades, zonas y marcadores posicionados dinámicamente desde PHP leyendo las coordenadas (`map_x`, `map_y`, `latitud`, `longitud`) de `instituciones.xml` y `empresas_vacantes.xml`.
   - Permitir seleccionar una sede (mediante enlace `?sede_id=...` o clic ligero en `mapa.js`) para sincronizarla con la tabla y las gráficas.
2. **Tabla de Resumen de Conjuntos de Datos (`explorar.php`):**
   - Generada dinámicamente por PHP según los filtros activos (`GET`).
   - Muestra por cada registro: Institución/Empresa, Categoría/Carrera, Modalidad, Vacantes/Plazas activas, Nivel de habilidad promedio o coincidencia del alumno (si hay sesión de alumno activa) y rango salarial, más una fila `<tfoot>` con totales y promedios.
3. **Gráficas de Salida por Categoría con Referencia del Lugar (`explorar.php`):**
   - Organizadas por categoría/carrera y vinculadas al lugar seleccionado en el mapa o tabla.
   - Deben mostrar **fotografía o mapa del lugar** (ruta en `assets/img/planteles/`) junto con dirección y coordenadas para identificar el sitio.
   - Deben indicar explícitamente:
     - **Tiempo:** Eje horizontal con periodos (ej. `Ene 2026` a `Jun 2026` o ciclos académicos).
     - **Valores:** Cantidades numéricas exactas sobre cada barra y escala en el eje vertical.
     - **Unidades:** Etiqueta visible de unidad medida (ej. *Vacantes publicadas*, *Nivel de dominio requerido (1–5)*, o *Porcentaje de coincidencia (%)*).
     - **Objeto de referencia de habilidades:** Leyenda o comparativa visual que oriente al alumno sobre cómo se sitúan sus habilidades respecto a la demanda de la categoría.
   - *Implementación sin JS pesado:* Renderizar las barras de las gráficas directamente con HTML y CSS en línea calculado desde PHP (`style="height: <?php echo $porcentaje; ?>%;"`).

---

## 6. Diseño de la Base de Datos XML y Esquemas XSD

### 6.1 Reglas de Implementación XML en PHP
- Encapsular toda la manipulación XML en `src/xml_manager.php`.
- Utilizar `DOMDocument` con `preserveWhiteSpace = false` y `formatOutput = true` para guardar archivos legibles.
- Antes de guardar cualquier modificación (`save()`), validar el documento contra su archivo `.xsd` correspondiente mediante `$dom->schemaValidate($xsdPath)`.
- Usar bloqueo exclusivo (`LOCK_EX`) al escribir con `file_put_contents()` para evitar corrupción de archivos.
- Escapar toda salida en HTML con `htmlspecialchars($valor, ENT_QUOTES, 'UTF-8')`.

### 6.2 Estructura Base de los Archivos XML

#### `data/usuarios.xml` (validado por `data/schemas/usuarios.xsd`)
```xml
<?xml version="1.0" encoding="UTF-8"?>
<usuarios>
  <usuario id="USR-01" rol="alumno">
    <nombre>Alan Cabrera Hernández</nombre>
    <correo>alan.alumno@ejemplo.edu.mx</correo>
    <password_hash>$2y$10$...</password_hash>
    <entidad_id>EST-01</entidad_id>
  </usuario>
  <usuario id="USR-02" rol="empresa">
    <nombre>Reclutamiento TechNorte</nombre>
    <correo>rh@technorte.mx</correo>
    <password_hash>$2y$10$...</password_hash>
    <entidad_id>EMP-01</entidad_id>
  </usuario>
  <usuario id="USR-03" rol="academico">
    <nombre>Coordinación Académica ESCOM</nombre>
    <correo>vinculacion@escom.ipn.mx</correo>
    <password_hash>$2y$10$...</password_hash>
    <entidad_id>INS-01</entidad_id>
  </usuario>
</usuarios>
```

#### `data/instituciones.xml` (validado por `data/schemas/instituciones.xsd`)
Incluye unidades académicas, ubicación en mapa, fotografía, carreras, perfiles de egreso y habilidades definidas por carrera, además de los expedientes de alumnos:
```xml
<?xml version="1.0" encoding="UTF-8"?>
<sistema_academico>
  <instituciones>
    <institucion id="INS-01">
      <nombre>Escuela Superior de Cómputo (ESCOM - IPN)</nombre>
      <direccion>Av. Juan de Dios Bátiz s/n, Gustavo A. Madero, CDMX</direccion>
      <referencia>A 400 m de Metro Politécnico · Zona Norte</referencia>
      <latitud>19.5045</latitud>
      <longitud>-99.1469</longitud>
      <map_x>430</map_x>
      <map_y>58</map_y>
      <foto>assets/img/planteles/escom.svg</foto>
      <carreras>
        <carrera id="CAR-01" categoria="Ingeniería y Computación">
          <nombre>Ingeniería en Sistemas Computacionales</nombre>
          <perfil_egreso>Profesionista capaz de diseñar, desarrollar e implementar sistemas de software, bases de datos y arquitecturas web seguras.</perfil_egreso>
          <habilidades_carrera>
            <habilidad nombre="PHP y Desarrollo Web" nivel_esperado="4"/>
            <habilidad nombre="Bases de Datos y XML" nivel_esperado="4"/>
            <habilidad nombre="Estructuras de Datos y Algoritmos" nivel_esperado="5"/>
          </habilidades_carrera>
        </carrera>
      </carreras>
    </institucion>
  </instituciones>

  <alumnos>
    <alumno id="EST-01" institucion_id="INS-01" carrera_id="CAR-01">
      <nombre>Alan Cabrera Hernández</nombre>
      <semestre>7</semestre>
      <habilidades_alumno>
        <habilidad nombre="PHP y Desarrollo Web" nivel="4"/>
        <habilidad nombre="Bases de Datos y XML" nivel="5"/>
        <habilidad nombre="Estructuras de Datos y Algoritmos" nivel="5"/>
        <habilidad nombre="HTML5 y CSS3" nivel="4"/>
      </habilidades_alumno>
    </alumno>
  </alumnos>
</sistema_academico>
```

#### `data/empresas_vacantes.xml` (validado por `data/schemas/empresas_vacantes.xsd`)
Incluye empresas, ubicación, fotografía de sede, ofertas laborales con habilidades requeridas y serie temporal de actividad para las gráficas:
```xml
<?xml version="1.0" encoding="UTF-8"?>
<sector_productivo>
  <empresas>
    <empresa id="EMP-01">
      <nombre>Sistemas y Datos del Valle S.A.</nombre>
      <sector>Tecnología y Software</sector>
      <direccion>Av. Insurgentes Sur 2410, Álvaro Obregón, CDMX</direccion>
      <referencia>Frente a Metrobús La Bombilla · Zona Sur</referencia>
      <latitud>19.3142</latitud>
      <longitud>-99.1835</longitud>
      <map_x>345</map_x>
      <map_y>256</map_y>
      <foto>assets/img/planteles/sede-sur.svg</foto>
      <actividad_mensual unidad="Vacantes publicadas">
        <periodo mes="Ene 2026" valor="5"/>
        <periodo mes="Feb 2026" valor="7"/>
        <periodo mes="Mar 2026" valor="6"/>
        <periodo mes="Abr 2026" valor="9"/>
        <periodo mes="May 2026" valor="11"/>
        <periodo mes="Jun 2026" valor="9"/>
      </actividad_mensual>
    </empresa>
  </empresas>

  <vacantes>
    <vacante id="VAC-01" empresa_id="EMP-01" categoria="Ingeniería y Computación" estado="activa">
      <titulo>Desarrollador Backend PHP y XML Junior</titulo>
      <modalidad>Híbrida</modalidad>
      <salario_mensual>18500</salario_mensual>
      <horas_semana>40</horas_semana>
      <fecha_publicacion>2026-06-01</fecha_publicacion>
      <habilidades_requeridas>
        <habilidad nombre="PHP y Desarrollo Web" nivel_requerido="4"/>
        <habilidad nombre="Bases de Datos y XML" nivel_requerido="3"/>
        <habilidad nombre="HTML5 y CSS3" nivel_requerido="4"/>
      </habilidades_requeridas>
    </vacante>
  </vacantes>
</sector_productivo>
```

---

## 7. Modelos de Búsqueda y Coincidencia (`src/matching.php`)

Implementar en PHP los siguientes criterios de búsqueda combinables mediante formulario `GET` en `explorar.php`:
1. **Búsqueda por texto libre (`q`):** Coincidencia insensible a mayúsculas (`mb_stripos`) en título de vacante, nombre de empresa, institución o habilidad.
2. **Filtro por categoría/carrera (`categoria`):** Filtrado exacto por área académica (*Ingeniería y Computación*, *Ciencias Exactas*, *Idiomas*, *Humanidades*).
3. **Filtro por modalidad (`modalidad`):** *Presencial*, *Híbrida* o *En línea*.
4. **Filtro por ubicación/sede (`sede_id`):** Selección directa desde el mapa o tabla para aislar la sede y renderizar su fotografía y gráfica temporal.
5. **Cálculo básico de coincidencia de habilidades (`calcularCompatibilidad($alumno,$vacante)`):**
   - Comparar cada `<habilidad>` de `<habilidades_requeridas>` de la vacante contra `<habilidades_alumno>`.
   - Si el alumno posee la habilidad y su `nivel >= nivel_requerido`, aporta 100% del peso de esa habilidad; si `nivel < nivel_requerido`, aporta proporción (`nivel / nivel_requerido`); si no la posee, aporta `0`.
   - Mostrar el porcentaje resultante y el desglose habilidad por habilidad (ej. *PHP: Nivel 4/4 — Cumple*) en la tabla de resumen y en `panel-alumno.php`.

---

## 8. Orden de Ejecución Sugerido para el Agente

1. **Crear la estructura de directorios** (`assets/css`, `assets/js`, `assets/img/planteles`, `src`, `data/schemas`, `docs`) y generar ilustraciones SVG limpias en `assets/img/planteles/` para que todas las imágenes locales carguen sin enlaces rotos.
2. **Construir los esquemas `.xsd` y archivos `.xml` iniciales** con datos realistas y coherentes entre alumnos, carreras, empresas y vacantes.
3. **Implementar `src/xml_manager.php`, `src/auth.php` y `src/matching.php`**, asegurando validación XSD en escritura y consultas XPath/SimpleXML limpias.
4. **Codificar `assets/css/styles.css` y las vistas públicas (`index.php`, `explorar.php`, `acceso.php`)**, verificando que el mapa SVG, la tabla de resumen y las gráficas (con tiempo, valores, unidades y foto del lugar) funcionen con PHP y mínimo JS.
5. **Codificar los paneles privados por rol (`panel-alumno.php`, `panel-empresa.php`, `panel-academico.php`)** con barra lateral izquierda fija y formularios `POST` funcionales que persistan cambios reales en los archivos XML.
6. **Actualizar la documentación en `docs/`** (descripción del sistema, mapa de sitio, modelo de datos XML/XSD, manual de usuario y manual técnico).
