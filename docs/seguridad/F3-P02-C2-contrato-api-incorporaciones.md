# SIGA - F3-P02-C2 - Contrato API de incorporaciones

Estado: PROPUESTA TECNICA NO INTEGRADA.
Hallazgo: H4.
Dependencia: F3-P02-C1.

## Entrada

Operacion candidata:
POST /api/academico/incorporaciones

Campos admitidos:
- id_participante: UUID obligatorio.
- id_cohorte: UUID obligatorio.

No admitir desde el cliente:
- id_persona
- id_usuario o user_id
- matricula
- estado_documental
- situacion_academica
- confirmada_at
- roles o permisos

## Operaciones candidatas

- Crear propuesta de incorporacion.
- Consultar incorporacion autorizada.
- Consultar historial de incorporacion.
- Confirmar lote inicial atomicamente.
- Confirmar incorporacion posterior.

Estas operaciones no constituyen rutas Laravel activas.

## Seguridad requerida

Laravel debera comprobar:
- Usuario autenticado y elegible.
- Permiso efectivo con precedencia DENY.
- Participante existente y Persona ACTIVA.
- Cohorte valida.
- Ambito institucional y vigencia.
- Reautenticacion para operaciones sensibles.
- Auditoria del actor real.

## Reglas pendientes

- Catalogos oficiales de estado documental y academico.
- Reingreso y antecedentes.
- Emision inicial atomica e idempotente.
- Consecutivos protegidos por formula.
- Preservacion de matriculas historicas.
- Historial de adscripciones y cambios.
- Restricciones de concurrencia.
- Contratos de respuesta y errores.
- Autorizacion institucional de las migraciones.

AcademicEnrollmentDraftInput solo valida datos de entrada.
No consulta, autentica, autoriza, persiste ni emite matriculas.

No modificar system.users ni institutional.persons.

H4: ABIERTO.
Migraciones: NO AUTORIZADAS.
Permisos: NO CONCEDIDOS.
