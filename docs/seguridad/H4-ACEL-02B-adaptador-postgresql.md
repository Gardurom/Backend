# SIGA - H4-ACEL-02B - Adaptador PostgreSQL protegido

Estado: CODIGO LOCAL NO ACTIVADO.
Hallazgo: H4.
Dependencia: H4-ACEL-02A.

## Componentes incorporados

AcademicConfirmationPostgresPort implementa
AcademicConfirmationTransactionPort.

Contiene acceso parametrizado para:

- Bloqueo transaccional de id_operacion.
- Creacion concurrente de contador con ON CONFLICT.
- Bloqueo FOR UPDATE por cohorte y tipo C/I.
- Consulta de operaciones confirmadas.
- Lectura del estado del contador.

## Desactivacion obligatoria

transaction() rechaza toda llamada.

No debe modificarse este bloqueo ni registrarse
el adaptador en Laravel hasta implementar:

- Autorizacion institucional y permisos efectivos.
- Ambitos academicos y vigencias.
- Formula oficial de matricula.
- Orden inicial M09.
- Catalogos y transiciones.
- Registro atomico de matriculas, historial y auditoria.
- Idempotencia persistente real.
- Instalacion autorizada de C1 y C9.

assertAuthorized, assertIssuanceRulesReady,
assertBatchEligibleAndOrdered y
recordConfirmation tambien rechazan su uso.

## Concurrencia

El bloqueo de operacion utiliza
pg_advisory_xact_lock con una clave derivada
del UUID normalizado.

El bloqueo de contador utiliza FOR UPDATE.

La creacion del contador utiliza ON CONFLICT
sobre la clave unica compuesta.

Estas operaciones deben ejecutarse en una sola
transaccion y en un orden consistente.

No hay prueba real de carreras concurrentes.
La collision de claves hash de advisory lock puede
serializar solicitudes adicionales, no autoriza accesos.

## Integridad de la base

No se ejecutan sentencias PostgreSQL durante
las pruebas incluidas.

Las consultas se comprueban con mocks del objeto
Illuminate\Database\Connection.

La existencia fisica de tablas y funciones sigue
sin acreditarse mediante esta intervencion.

## Identidad institucional

system.users.id es BIGINT en la migracion base.

Persona y Usuario permanecen diferenciados.
Una matricula no autentica ni confiere permisos.

El futuro servicio debe reutilizar
PermissionResolver y los controles de acceso
sin permitir que la funcion academica implique
autorizacion automatica.

## Dictamen

Adaptador SQL parcial: PREPARADO.
Activacion: BLOQUEADA.
Persistencia de emisiones: PENDIENTE.
Pruebas transaccionales reales: PENDIENTES.
H4: ABIERTO.
