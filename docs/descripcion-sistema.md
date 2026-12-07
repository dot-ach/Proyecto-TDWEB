# Descripción del Sistema — Profesional Linker

## 1. Propósito General
**Profesional Linker** es una plataforma web de vinculación académica y laboral diseñada para conectar a **alumnos y egresados de nivel superior**, **empresas reclutadoras** y **responsables de unidades académicas**.

## 2. Identidad Institucional
- **Misión:** Facilitar y agilizar la vinculación entre instituciones educativas y profesionales de la enseñanza y el sector productivo mediante una plataforma digital transparente, centralizada y eficiente, garantizando que cada perfil encuentre oportunidades acordes a sus competencias académicas.
- **Visión:** Consolidarnos en los próximos cinco años como la red líder de reclutamiento y gestión de talento académico a nivel nacional, transformando la vinculación entre escuelas, egresados y empresas mediante procesos digitales ágiles, verificables y accesibles.

## 3. Actores y Capacidades
1. **Alumno / Egresado (`rol="alumno"`):** Administra su perfil académico, declara habilidades en escala 1–5, consulta vacantes con cálculo automático de compatibilidad y da seguimiento a sus postulaciones.
2. **Empresa (`rol="empresa"`):** Gestiona su perfil corporativo y ubicación geográfica, publica ofertas laborales con habilidades mínimas requeridas y evalúa postulantes.
3. **Responsable Académico (`rol="academico"`):** Administra su unidad académica, registra carreras, define perfiles de egreso y catálogos de habilidades, y consulta indicadores de vinculación.

## 4. Arquitectura Tecnológica
- **Frontend:** HTML5 semántico y CSS3 puro (Grid y Flexbox), con JavaScript mínimo (`assets/js/mapa.js`) limitado a zoom del mapa SVG, vista previa de tarjeta y confirmación de borrado.
- **Backend:** PHP 8+ con sesiones (`$_SESSION`), formularios `POST` y consultas `GET`.
- **Persistencia:** Archivos XML (`data/*.xml`) validados estructuralmente con esquemas XSD (`data/schemas/*.xsd`) mediante `DOMDocument::schemaValidate()` y escritura atómica con `LOCK_EX`.
