# SIGA — Aspirantes: dominio y Backend

**Corte de evidencia:** 8 de diciembre de 2026.

**Estado:** incorporación documental local autorizada por el responsable el 8 de diciembre de 2026; describe el desarrollo de la rama `feature/c82-integracion-conjunta`. No acredita publicación en `main`, despliegue ni liberación a producción.

**Ubicación:** `docs/ASPIRANTES.md` del repositorio Backend.

## 1. Propósito y alcance

Aspirantes apoya a Administración Académica en la recepción de expedientes de Reclutamiento, su conciliación con la identidad institucional, la aceptación integral y la consulta posterior. Es un componente de la preparación académica que apoya el primer entregable institucional (Evaluación Docente); no equivale al módulo completo de Alumnos. La aceptación de un aspirante no constituye incorporación como cadete, asignación de matrícula académica ni creación de una cuenta de Usuario.

El núcleo Persona es la referencia de identidad. El Folio de Reclutamiento y el expediente institucional tienen funciones distintas y deben conservarse. No se acepta automáticamente una equivalencia dudosa de identidades. Una coincidencia de Persona no autoriza por sí sola una nueva participación en el mismo proceso. Las discrepancias se resuelven mediante los procedimientos institucionales correspondientes; no se corrigen datos de origen silenciosamente. Se conserva la trazabilidad de contactos anteriores y vigentes.

Referencias rectoras: `DECISIONES_TECNICAS.md`, `ACADEMICO.md`, `PERSONA.md`, `ARQUITECTURA_TECNICA.md`, `BASE_DATOS.md`, `AUTENTICACION_SEGURIDAD.md`, `AUDITORIA.md` y `PRUEBAS_Y_CALIDAD.md`. En caso de discrepancia entre requisitos, código y documentos, reconciliarla antes de ampliar la funcionalidad. Este documento no sustituye las decisiones compartidas.

## 2. Operación y estados

1. Selección de un proceso de Reclutamiento activo y expresamente autorizado para el despliegue.
2. Inspección de XLSX: validación estructural en el navegador y revisión protegida en servidor. Es posible la inspección independiente de identidades sin seleccionar proceso. No constituye registro ni aceptación.
3. Preparación de recepción por usuario e inicio con XLSX. Incorporación individual de PDF asociados por Folio, aun cuando el operador seleccione varios a la vez.
4. Cierre de correspondencia documental. Una recepción íntegra queda pendiente de conciliación con custodia temporal privada.
5. Conciliación preliminar de identidad, Folio, participación, reenvíos, estatus y contactos. Las inconsistencias bloqueantes impiden aceptación. Un reenvío idéntico de una entrega ya aceptada no debe originar otro registro.
6. Registro para revisión institucional: el lote y el intento se relacionan con los documentos privados; se protege la entrega del descarte directo.
7. Aceptación integral autorizada: nueva comprobación de identidad, reglas del proceso, datos, integridad y custodia. No se permite aceptación parcial. Registro de Personas cuando proceda, participaciones, contactos y documentos relacionados; auditoría y custodia definitiva.
8. Conclusión de la recepción mediante «Recibir nueva entrega»: archiva el estado de trabajo y conserva los registros y documentos definitivos. El procedimiento ordinario concluye la entrega antes de recibir otra. Recuperar una entrega incompleta es una contingencia, no un paso normal de fin de turno.

| Estado local o indicador | Significado operativo |
|---|---|
| `SIN_ENTREGA` | No existe una recepción local activa; puede haber restricciones relacionales adicionales. |
| `RECIBIENDO` | Incorporación de PDF en curso. |
| `PENDIENTE_CONCILIACION` | Correspondencia documental correcta; debe interpretarse junto con `registrada` y `es_aceptacion`. |
| `RECHAZADA` | Recepción local rechazada. |
| `RECHAZO_PENDIENTE` | Limpieza de rechazo previamente iniciada; impide comenzar otra entrega hasta concluir. |
| `ERROR_TECNICO` | Bloqueo que requiere resolver la incidencia antes de continuar. |
| `registrada` | Existe registro relacional del intento propio. |
| `es_aceptacion` | Aceptación integral comprobada; puede coexistir con `PENDIENTE_CONCILIACION` local antes de archivar. |
| `proceso_operable` | El proceso de la entrega está autorizado y activo; falso cuando no hay entrega. No es un permiso. |

Una revisión corregida de una entrega rechazada conserva la relación con el antecedente y el número de revisión. Un rechazo registrado emplea fases durables de inicio y finalización; la limpieza no debe eliminar custodia definitiva. La auditoría del rechazo conserva trazabilidad mínima, sin reproducir innecesariamente los datos del XLSX.

### Retirada de autorización de un proceso

Con el módulo habilitado, se comprueba el proceso asociado al estado de recepción dentro del bloqueo antes de iniciar, añadir PDF, cerrar ordinariamente, revisar, registrar, aceptar o iniciar un rechazo nuevo. Si deja de estar autorizado o activo, se bloquean esas operaciones. Se permite consultar el estado propio bajo los permisos vigentes, descartar únicamente una entrega temporal no registrada, completar una limpieza de rechazo ya iniciada y archivar una entrega ya aceptada bajo sus controles de integridad. Una entrega registrada pendiente de aceptación se conserva hasta resolver su situación; no se elimina para desbloquear el flujo. Con el módulo globalmente deshabilitado se mantiene el cierre seguro de acceso; no existe una excepción general de autorización. La retirada real de alcance durante una recepción aún requiere validación integral en laboratorio (véase §8).

## 3. Componentes y responsabilidades

Los controladores se ubican en `app/Http/Controllers/Api/`; los servicios del dominio en `app/Importing/Aspirantes/`.

| Componente | Responsabilidad |
|---|---|
| `AspiranteProcesosPruebaController` | Catálogo de procesos activos autorizados; conserva su nombre histórico. |
| `AspiranteInspeccionExcelController` | Guarda de entorno y, cuando aplica, de proceso antes de la inspección; validación de la carga y respuesta JSON. |
| `AspiranteInspeccionExcelServicio`, `AspiranteSoloExcelServicio`, inspectores XLSX | Límites, preflight, lectura restringida, validación estructural y conciliación preliminar. |
| `AspiranteRecepcionLotesController` | Orquestación HTTP; identidad de usuario, guardas, estado y capacidades. |
| `AspiranteRecepcionLotes` | Estado durable por usuario, bloqueo exclusivo, verificación de intento, operaciones de recepción y limpieza. |
| `AspiranteRecepcionCoordinador`, `AspiranteAlmacenDocumental` | Correspondencia, copias verificadas, custodia temporal y limpieza controlada. |
| `AspiranteEntornoInstitucional`, `AspiranteContextoInstitucional` | Destino PostgreSQL autorizado, almacenamiento privado, alcance de procesos e identidad institucional. |
| `AspiranteConciliacionPreliminar`, `AspiranteRevisionEntrega` | Conciliación, revisión de identidad y detección de reenvíos. |
| `AspirantePersistenciaRecepcion` | Registro relacional preliminar y comprobación de integridad. |
| `AspiranteRechazoRevision` | Antecedentes, revisión, protección del rechazo y fases de conclusión. |
| `AspiranteAceptacionIntegral` | Revalidación y aceptación integral, custodia y resumen comprobado. |
| `AspirantesAceptadosController` | Consulta de ficha, búsqueda, consulta y descarga de PDF; autorización diferenciada y auditoría. |

Los componentes históricos exclusivos del piloto no son una vía alternativa para habilitar producción. No retirar sus guardas ni exponer nuevas rutas por analogía.

## 4. Autenticación, autorización y contrato HTTP

Se reutilizan Sanctum stateful, elegibilidad de cuenta y `PermissionResolver`. Roles y permisos determinan autorización efectiva (DENY prevalece; sin regla se deniega); perfiles y contextos apoyan navegación, no sustituyen controles de servidor. Administración Académica utiliza el rol `ROL_ADMIN_ACADEMICO`, con seis permisos académicos existentes y siete de Aspirantes concedidos en la adecuación local. La asignación a usuarios se realiza por los procedimientos autorizados; no se traslada el rol de acceso total de laboratorio.

Rutas bajo `/api/aspirantes` (nombres históricos preservados). Las cargas usan un único archivo con campo `archivo`.

| Método y sufijo | Permisos de Aspirantes requeridos |
|---|---|
| POST `/inspecciones/excel` | `aspirantes.inspeccionar_excel` |
| GET `/procesos-prueba` | `aspirantes.consultar_recepcion` |
| POST `/procesos/{proceso}/inspecciones/excel` | `aspirantes.inspeccionar_excel` + `aspirantes.consultar_recepcion` |
| GET `/recepcion-lotes` (opcional `?revision={intento}`) y `/recepcion-lotes/historial` | `aspirantes.consultar_recepcion` |
| POST `/recepcion-lotes/procesos/{proceso}` y `/recepcion-lotes/procesos/{proceso}/revision/{anterior}` | `aspirantes.consultar_recepcion` + `aspirantes.recibir_entregas` |
| POST `/recepcion-lotes/{intento}/pdf`, `/cerrar`, `/persistir`, `/rechazar`, `/descartar`, `/archivar` | `aspirantes.consultar_recepcion` + `aspirantes.recibir_entregas` |
| POST `/recepcion-lotes/{intento}/aceptar` | `aspirantes.consultar_recepcion` + `aspirantes.aceptar_entregas` |
| GET `/aceptados/capacidades` | Sesión protegida; informa capacidades efectivas diferenciadas. |
| POST `/aceptados/buscar` y GET `/aceptados/{persona}` | `aspirantes.consultar_aspirantes` |
| GET `/aceptados/documentos/{documento}/consultar` | `aspirantes.consultar_aspirantes` + `aspirantes.consultar_documentos` |
| GET `/aceptados/documentos/{documento}/descargar` | `aspirantes.consultar_aspirantes` + `aspirantes.descargar_documentos` (ver controles efectivos del controlador). |

Las respuestas del servidor son la autoridad. Las operaciones verifican propiedad/estado de la recepción, integridad y alcance según corresponda. Consulta documental y descarga no son el mismo permiso. La búsqueda institucional se limita al alcance autorizado; el historial de recepción lista hasta veinte entregas aceptadas del usuario y se filtra por claves autorizadas. No se debe asumir que cambiar un UUID permite acceder a otro intento o documento. Los errores 401 y 403 corresponden a sesión/autorización; 409 a conflictos de estado o integridad según operación; 413 a límites de carga; 422 a validación o proceso no disponible; 503 a indisponibilidad. No exponer excepciones internas ni datos privados en errores.

## 5. Configuración institucional y separación de entornos

`config/aspirantes.php` consume estas variables (no introducir contraseñas en el repositorio):

| Variable | Condición |
|---|---|
| `SIGA_ASPIRANTES_HABILITADO` | Falso por defecto. Habilitación expresa del despliegue. |
| `SIGA_ASPIRANTES_DIRECCION_BD` | IP literal autorizada, sin nombre DNS. |
| `SIGA_ASPIRANTES_PUERTO_BD` | Puerto PostgreSQL autorizado, 1–65535. |
| `SIGA_ASPIRANTES_PROCESOS_AUTORIZADOS` | Claves institucionales separadas por comas, válidas y sin duplicados. Sin claves predefinidas de laboratorio o producción. |

La conexión de aplicación debe ser `pgsql`, base `siga`, usuario `siga_app`, IP y puerto coincidentes con los autorizados; no emplear conexiones divididas lectura/escritura. La guarda comprueba la configuración antes de las consultas propias del módulo y contrasta posteriormente base, usuario efectivo y de sesión, IP y puerto efectivos. Las consultas que exigen transacción de solo lectura comprueban esa condición. La guarda no sustituye la seguridad global de conexión, autenticación, configuración Laravel ni los controles de red. Verificar también cómo el despliegue resuelve URLs de conexión, configuración cacheada y credenciales. No prometer que ninguna conexión de otra capa puede ocurrir antes de esta guarda.

La única base institucional es `siga`. El laboratorio autorizado `pruebas_c77` mantiene su instancia aislada con datos inventados representativos; nunca se trasladan sus claves de procesos, usuarios, credenciales, puertos o documentos a producción. Las instrucciones de arranque del laboratorio no son instrucciones de despliegue institucional.

## 6. Esquemas, integridad, almacenamiento y auditoría

Se reutiliza la separación PostgreSQL de SIGA: `institutional` para dominio, `system` para usuarios, importaciones y auditoría. Principales relaciones: `institutional.admission_processes`, `admission_import_attempts`, `admission_participations`, `admission_documents`, `admission_review_events`, `persons`, `person_contacts`; `system.import_batches`, `import_rows`, `activities`, usuarios, roles y permisos existentes. Los identificadores de intento, proceso, Persona y documento relacionan las evidencias; la cuenta que opera se obtiene del usuario autenticado, no de un campo arbitrario de la solicitud.

`siga_owner` es propietario sin login; `siga_migrator` es el rol previsto para migraciones con asunción controlada de propietario; `siga_app` es la cuenta de operación con privilegios mínimos. Mantener separados los roles de consulta y geoespaciales. No conceder privilegios indiscriminados a PUBLIC ni ejecutar el servicio como propietario. En el laboratorio se verificaron privilegios sobre las tablas y secuencias examinadas y la función institucional `siga_aspirante_rechazo(uuid,bigint,text)` con ejecución controlada. Esto no es una auditoría exhaustiva de todas las funciones compartidas.

El almacenamiento privado debe coincidir con `storage/app/private` resuelto por el disco local; se rechazan enlaces o solapamiento incompatible con el directorio público. Los nombres históricos de almacenamiento (`aspirantes_c81_lotes/u<usuario>/...`, `aspirantes_c81_aceptadas/u<usuario>/...`) forman parte de la compatibilidad de la custodia existente: no renombrar sin plan autorizado. La recepción mantiene un estado por usuario y bloqueo local exclusivo; la custodia definitiva conserva XLSX, PDF y manifiesto con hashes. El cierre administrativo no elimina los documentos definitivos. La gestión distribuida y LibreFS requieren revisión específica, no se presuponen implementadas.

Límites: XLSX de hasta 5 MiB, hasta 1000 filas útiles; una hoja, diez encabezados, campos de texto sin fórmulas conforme a contrato. PDF hasta 10 MiB por documento, sujeto al límite HTTP efectivo; nombre `FOLIO.pdf` con Folio en mayúsculas, extensión minúscula. La validación de nombre, MIME, cabecera, fin de archivo e integridad de copia no acredita autenticidad documental. No duplicar datos personales en registros técnicos si no son necesarios. Los accesos documentales autorizados y denegados quedan auditados en el alcance implementado; conservar la evidencia sin divulgar archivos o credenciales.

La protección contra asignación masiva (Mass Assignment) debe revisarse con Marco como tema específico pendiente de confirmar. Las inserciones explícitas mediante Query Builder no adquieren automáticamente protección de Eloquent; revisar listas de campos, datos derivados del servidor y validación de entradas. No afirmar que exista una vulnerabilidad ni que se haya concluido una auditoría global.

## 7. Migraciones y despliegue: coordinación obligatoria

El laboratorio registró 90 migraciones después de la adecuación. Tres archivos históricos fueron conciliados y se añadió uno nuevo:

- `2026_11_19_180000_add_user_access_restriction_columns.php`: compatibilidad con columnas existentes y restricción de ventana de acceso.
- `2026_11_19_190000_grant_credential_permissions_to_system_admin.php`: provisión compatible de permisos de credenciales, conservando reglas existentes; conflicto DENY requiere revisión.
- `2026_11_30_090000_register_aspirantes_excel_inspection_permission.php`: corrección de controles de identidad y bloqueo de la migración histórica ya registrada en laboratorio; no se reejecutó allí.
- `2026_12_07_110000_provision_admission_academic_administrator_permissions.php`: provisión de los siete permisos de Aspirantes para el rol académico, sin asignar usuarios.

Antes de desplegar: comparar historial y esquema de destino, revisar con Marco las migraciones históricas, probar instalación limpia y actualización en ambiente autorizado, acordar tratamiento de migraciones ya registradas sin reejecución manual, verificar mínimos privilegios y respaldo/restauración de base y documentos. No ejecutar comandos de migración en la base institucional a partir de este documento. La estrategia de actualización y la liberación requieren aprobación. Revisar también los controles generales preproducción exigidos por `AUTENTICACION_SEGURIDAD.md` y `README.md`, incluyendo HTTPS/HSTS, encabezados defensivos, auditoría de autenticación, MFA y Passkeys/WebAuthn según decisiones vigentes.

## 8. Evidencia y limitaciones al corte

| Evidencia local | Resultado |
|---|---|
| C85-02D, 7–8 dic | 26/26 comprobaciones funcionales positivas; rol académico exclusivo, recepción/aceptación sintética, custodia, consulta y conclusión. 11/11 negativas HTTP sin roles; auditoría autorizada y denegada. |
| C85-02E.1C.1 | 10/10 pruebas nuevas de guarda y continuidad, 32 aserciones. |
| C85-02E.1C.3-R2 | 184/184 pruebas Backend, 902 aserciones, cero errores y fallos; corrección exclusiva del host simulado de una prueba histórica. |
| C85-02E.1C.4 | 10/10 comprobaciones HTTP y 4/4 visuales reportadas; sin nuevas cargas ni entregas. |
| C85-02E.2C-R1/R2 y E.2D | 19/19 pruebas Angular, compilación de producción y 6/6 comprobaciones visuales reportadas; presentación institucional adecuada. |

No sumar pruebas unitarias, HTTP y visuales como si fueran equivalentes. Las comprobaciones HTTP E.1C.4 se realizaron con Administrador del laboratorio, no con rol académico exclusivo; la exclusividad se probó anteriormente en D. La retirada de un proceso durante una entrega está cubierta por pruebas simuladas, no por una retirada efectiva en una recepción real. Pendientes: escenario real extraordinario, negativas HTTP de rechazo pendiente, recuperación de estado local perdido, concurrencia, volumen e interrupción abrupta; vínculo de rechazos previos con registro institucional, discrepancias y diferencia de correo sin historial entre conciliación y aceptación. No declarar aptitud de producción, cobertura total ni cumplimiento integral de todos los estándares por los resultados indicados.

Trazabilidad de evidencias: PCP 0069 y registros locales C85-02E.1C.1, E.1C.2, E.1C.3-R2, E.1C.4, E.2C-R1/R2 y E.2D; resguardos e inventarios SHA-256 en custodia C/D del responsable. No incorporar esos respaldos, datos personales, archivos de expedientes ni rutas privadas de su equipo al repositorio. Backend HEAD local previo a consolidación `56159ad716db424915a8e31823dfd616c8df265f` con 20 archivos pendientes; referencia publicada de integración 04-dic `8e051882e28f4747934fbda2e2b6912fe57ca2cb`. La última verificación remota acreditada corresponde al 08-dic por la mañana; comprobar nuevamente antes de publicar.
