> Entrega historica PUB-05 de C1. Referencia tecnica sin fuerza normativa. Rige CID-SIGA v1.4. El piloto Angular describe la estructura original, no la adaptacion de C2.

# ARQ-01 - Arquitectura modular academica

Estado: propuesta tecnica local SIGA-C1.
Contrato vigente: CID-SIGA v1.2.
Objetivo rector: concluir Evaluacion Docente.

No modifica el contrato institucional vigente.
La adopcion transversal y la activacion obligatoria en CI
requieren coordinacion con SIGA-C2.

## Modulos

- Cadetes.
- Docentes.
- Materias.
- Horarios.
- Evaluacion Docente.

## Backend

Monolito modular Laravel con base institucional compartida.

Capas:
- Domain: entidades, reglas y contratos de dominio puros.
- Application: acciones, casos de uso y contratos publicos.
- Infrastructure: persistencia y adaptadores.
- Presentation: controladores, requests y recursos HTTP.

La comunicacion entre modulos solamente se permite mediante
contratos publicos de Application o eventos publicos.
Domain no depende de Application, Presentation o Infrastructure.

## Frontend

Features independientes por dominio.
Componentes standalone conservados.
Carga diferida de rutas mediante loadChildren.
Servicios HTTP en data-access.
Componentes sin transporte HTTP directo.
Busqueda remota mediante switchMap cuando corresponda.

## Verificadores

Backend:
php tests/Architecture/academic-boundaries.php --pilot

Frontend:
node scripts/architecture/academic-boundaries.cjs --pilot

El modo pilot informa estructuras pendientes y conserva el legado.
No acredita conformidad de un modulo inexistente.

## Aceptacion estricta de Docentes

Backend:
php tests/Architecture/academic-boundaries.php --require=Docentes

Frontend:
node scripts/architecture/academic-boundaries.cjs --require=docentes

## Aceptacion estricta de Docentes y Materias

Backend:
php tests/Architecture/academic-boundaries.php

Frontend:
node scripts/architecture/academic-boundaries.cjs

Codigo de salida:
- 0: controles verificados para el alcance ejecutado.
- 1: infraccion o error tecnico.
- 2: estructura modular exigida incompleta.

El resultado estatico no sustituye pruebas de negocio,
funcionalidad real, seguridad, auditoria ni integracion.

Las acciones de responsabilidad unica y las busquedas remotas
mediante switchMap requieren pruebas especificas de cada caso de uso.

Los verificadores estaticos tampoco garantizan detectar todas
las dependencias indirectas o construidas dinamicamente.

## Integracion continua

Una vez coordinado con SIGA-C2:
- Ejecutar los verificadores en CI.
- Exigir modo estricto para los modulos incorporados.
- Configurar el control requerido de publicacion.
- No utilizar --pilot como evidencia de cierre definitivo.
- No conectar estos controles a la base institucional.

## Proteccion del trabajo anterior

Cadetes y los modulos existentes no se reconstruyen.
Su adecuacion arquitectonica sera incremental.

Se conservan las API institucionales, identidad, roles, permisos,
perfiles, contextos, relaciones, historial y auditoria existentes.

Siguiente incremento: consolidar Docentes mediante las cuatro
capas Laravel y su Feature Module Angular, reutilizando los
casos de uso y servicios institucionales existentes.
