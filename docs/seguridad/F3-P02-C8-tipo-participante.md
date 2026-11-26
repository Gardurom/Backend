# SIGA - F3-P02-C8 - Conciliacion del tipo de participante

Estado: PROPUESTA LOCAL NO INSTALADA.
Hallazgo: H4.
Dependencia: F3-P02-C1 a C7.

## 1. Correccion propuesta

La incorporacion academica incluye tipo_participante:

- C: cadete.
- I: integrante de mandos.

El tipo G/E corresponde a la cohorte y no debe
confundirse con el tipo de participante C/I.

La incorporacion mantiene referencias a participante
y cohorte existentes.

## 2. Integridad

Se propone:

- tipo_participante obligatorio.
- Restriccion SQL C/I.
- Clave unica compuesta por incorporacion,
  cohorte y tipo de participante.
- Proteccion de esos tres identificadores cuando
  la incorporacion ya esta confirmada.
- Conservacion de la matricula y fecha originales.

La clave compuesta permitira referenciar desde
el futuro libro de emisiones el ambito exacto
de la incorporacion.

## 3. Conciliacion con C7

El documento C7 identificaba la ausencia
de tipo_participante en la propuesta C1.

C8 aborda esa ausencia en el codigo local.
No declara instalada la correccion.

El tipo sera determinado y validado por la
logica institucional del servidor.

No se aceptara automaticamente el tipo
suministrado desde una solicitud HTTP.

## 4. Restricciones todavia pendientes

- Reglas oficiales para determinar C o I.
- Catalogos documental y academico.
- Transiciones y reingresos.
- Orden alfabetico M09.
- Formula final y antecedentes historicos.
- Contadores y libro de emisiones reales.
- Idempotencia y transacciones PostgreSQL.
- Auditoria y autorizacion contextual.
- Pruebas de integridad en entorno autorizado.

La prueba C8 inspecciona el codigo fuente;
no ejecuta restricciones PostgreSQL.

## 5. Dictamen

B3: DISENO EN DESARROLLO.
Migracion institucional: NO AUTORIZADA.
Publicacion: PENDIENTE.
H4: ABIERTO.
