# SIGA - H4-ACEL-02A - Coordinador de confirmacion

Estado: IMPLEMENTACION LOCAL NO CONECTADA.
Objetivo: H4 - integridad Persona, Usuario e incorporacion.

## Componentes

- AcademicConfirmationTransactionPort:
  contrato de persistencia institucional.
- AcademicConfirmationCoordinator:
  coordinacion de autorizacion, bloqueo,
  reintento, elegibilidad, numeracion y registro.
- AcademicConfirmationCoordinatorTest:
  validaciones mediante simulador en memoria.

Se reutilizan los componentes C6, C7 y C12.

## Orden obligatorio

1. Comenzar transaccion.
2. Verificar autorizacion actual del operador.
3. Serializar globalmente el identificador de operacion.
4. Bloquear cohorte y tipo de participante.
5. Buscar una confirmacion anterior.
6. Resolver REPLAY o conflicto.
7. Para operacion nueva, exigir reglas aprobadas.
8. Verificar elegibilidad y orden oficial M09.
9. Verificar estado del contador.
10. Calcular asignaciones consecutivas.
11. Registrar todo mediante el adaptador transaccional.
12. Confirmar o revertir como unidad.

## Reglas de seguridad

La autorizacion es obligatoria tambien en REPLAY.

El coordinador no devuelve los datos persistidos
de una confirmacion anterior.

No acepta automaticamente identidad del actor,
matriculas, consecutivos ni orden suministrado por HTTP.

El puerto real debe resolver la autorizacion a partir
de la sesion institucional y verificar la relacion
Persona-Usuario, permisos, DENY, ambito y vigencia.

La aprobacion de reglas de emision debe estar
bloqueada mientras falten acuerdos institucionales.

## Lo que aun no esta implementado

- Adaptador PostgreSQL de produccion.
- INSERT ... ON CONFLICT del contador.
- Bloqueos reales de operacion y FOR UPDATE.
- Escritura de incorporaciones confirmadas.
- Generacion oficial de matriculas.
- Persistencia del libro de emisiones.
- Auditoria transaccional.
- Catalogos y transiciones oficiales.
- Orden M09 validado con datos institucionales.
- Pruebas reales de concurrencia.
- Ruta HTTP institucional autorizada.

Las pruebas de este paquete usan exclusivamente
un simulador que registra consecutivos sinteticos.
No generan matriculas institucionales.

## Dependencias de seguridad

Las propuestas C1 y C9 no estan instaladas.

Sus triggers tampoco estan instalados.

La clase y el puerto no se registran en el
contenedor Laravel para operaciones de produccion.

La futura implementacion del puerto no debe
activarse hasta conciliar la formula de matricula,
estados, autorizacion y privilegios efectivos.

H4: ABIERTO.
