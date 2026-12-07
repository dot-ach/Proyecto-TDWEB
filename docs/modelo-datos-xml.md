# Modelo de Datos XML y Esquemas XSD

Toda la persistencia de **Profesional Linker** se realiza en archivos XML ubicados en `data/` y validados estrictamente contra sus esquemas XSD en `data/schemas/` antes de cada escritura.

## 1. `data/usuarios.xml` (`data/schemas/usuarios.xsd`)
Almacena las credenciales y el rol de acceso:
- `<usuario id="USR-XX" rol="alumno|empresa|academico">`
  - `<nombre>`, `<correo>`, `<password_hash>` (bcrypt), `<entidad_id>` (`EST-XX`, `EMP-XX` o `INS-XX`).

## 2. `data/instituciones.xml` (`data/schemas/instituciones.xsd`)
Contiene el nodo raíz `<sistema_academico>` con dos colecciones:
- `<instituciones>`: cada `<institucion id="INS-XX">` incluye ubicación (`direccion`, `referencia`, `latitud`, `longitud`, `map_x`, `map_y`), `foto`, `<actividad_mensual>` y `<carreras>` con `<carrera id="CAR-XX" categoria="...">`, `<perfil_egreso>` y `<habilidades_carrera>`.
- `<alumnos>`: cada `<alumno id="EST-XX" institucion_id="..." carrera_id="...">` incluye `<nombre>`, `<semestre>` y `<habilidades_alumno>` con `<habilidad nombre="..." nivel="1..5"/>`.

## 3. `data/empresas_vacantes.xml` (`data/schemas/empresas_vacantes.xsd`)
Contiene el nodo raíz `<sector_productivo>` con dos colecciones:
- `<empresas>`: cada `<empresa id="EMP-XX">` incluye sector, ubicación, coordenadas, `foto` y `<actividad_mensual unidad="...">` con nodos `<periodo mes="..." valor="..."/>`.
- `<vacantes>`: cada `<vacante id="VAC-XX" empresa_id="..." categoria="..." estado="activa|cerrada">` incluye `<titulo>`, `<modalidad>`, `<salario_mensual>`, `<horas_semana>`, `<fecha_publicacion>` y `<habilidades_requeridas>`.

## 4. `data/postulaciones.xml` (`data/schemas/postulaciones.xsd`)
Contiene `<postulaciones>` con registros `<postulacion id="POS-XX" alumno_id="..." vacante_id="..." estado="Enviada|En revisión|Entrevista|Aceptada|Rechazada">`, `<fecha>`, `<compatibilidad>` y `<mensaje>`.
