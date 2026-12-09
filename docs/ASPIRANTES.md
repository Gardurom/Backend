# SIGA — Aspirantes: dominio y Backend

**Corte de evidencia:** 9 de diciembre de 2026.

**Estado:** actualización documental propuesta tras C85-05C.4B-R1; describe la base publicada de `feature/c82-integracion-conjunta` y la protección extraordinaria implementada y probada localmente el 9 de diciembre. Pendiente de aprobación documental, consolidación y publicación de los nuevos cambios. No acredita publicación en `main`, despliegue ni liberación a producción.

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

### Recuperación extraordinaria del estado local

La recepción por usuario mantiene `actual.json` bajo el bloqueo exclusivo. La ausencia de ese archivo ya no basta para declarar `SIN_ENTREGA`: se enumeran las zonas de recepción y custodia temporal propias del usuario. Se permite la ausencia legítima, incluidos padres vacíos de intentos anteriores. Un intento de recepción sin puntero, un temporal sin constancia local de archivo compatible, un residuo de escritura de estado reconocido o una anomalía de las rutas examinadas impiden continuar. Los temporales vinculados con una constancia local compatible de `historial/{intento}.json` no bloquean por sí mismos una nueva recepción. Dicha constancia no es una nueva certificación relacional ni documental de aceptación.

Cuando se detecta la inconsistencia, el controlador devuelve HTTP 409 con `codigo_error: RECUPERACION_PENDIENTE` y `es_aceptacion: false`. Es un código de contingencia, no un nuevo estado persistido. No se modifica automáticamente el estado ni se reconstruyen o eliminan documentos. La operación ordinaria se reanuda únicamente cuando la inconsistencia se resuelve por intervención autorizada. Ante la incidencia, conservar el almacenamiento, obtener respaldo consistente con las operaciones detenidas y contrastar el estado, las constancias, los hashes, los manifiestos y los registros relacionales pertinentes. No inventar un `actual.json` ni considerar la ausencia de documentos como prueba de que no existen registros pendientes. Cualquier restitución debe corresponder al usuario e intento comprobados y contar con autorización; si falta evidencia suficiente, mantener el bloqueo y escalar. No se ofrece un restaurador automático ni un procedimiento de recuperación integral de desastres. La protección focalizada no garantiza detectar toda corrupción, pérdida simultánea de estado y archivos o modificación de constancias. Las guardas relacionales existentes siguen vigentes.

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

Marco confirmó el término Mass Assignment. La revisión focalizada C85-05A acreditó 20/20 comprobaciones: ocho iniciales, cinco de persistencia real con reversión y siete HTTP/conservación. Los flujos examinados restringen el esquema XLSX, los campos de carga, los atributos permitidos de Persona, los mapas de escritura y el origen del actor y los estados administrativos. Query Builder no hereda automáticamente las protecciones de Eloquent; las acciones de Persona filtran expresamente los atributos y los flujos de Aspirantes emplean mapas explícitos. No se detectó una vulnerabilidad de asignación masiva en esos escenarios. No se modificó el código funcional por este diagnóstico. La aceptación HTTP reiterada comprobó idempotencia de una entrega previamente aceptada, no una nueva aceptación integral con atributos extra. No constituye certificación de seguridad global.

## 7. Migraciones y despliegue: coordinación obligatoria

El laboratorio registró 90 migraciones después de la adecuación. Tres archivos históricos fueron conciliados y se añadió uno nuevo:

- `2026_11_19_180000_add_user_access_restriction_columns.php`: compatibilidad con columnas existentes y restricción de ventana de acceso.
- `2026_11_19_190000_grant_credential_permissions_to_system_admin.php`: provisión compatible de permisos de credenciales, conservando reglas existentes; conflicto DENY requiere revisión.
- `2026_11_30_090000_register_aspirantes_excel_inspection_permission.php`: corrección de controles de identidad y bloqueo de la migración histórica ya registrada en laboratorio; no se reejecutó allí.
- `2026_12_07_110000_provision_admission_academic_administrator_permissions.php`: provisión de los siete permisos de Aspirantes para el rol académico, sin asignar usuarios.

Inventario C85-05B.1: 90 archivos y 90 migraciones registradas, sin pendientes, duplicadas ni registros sin archivo. Respecto a la base `main` de referencia (80 archivos), hay diez incorporaciones y dos migraciones compartidas modificadas. Las diez incorporaciones comprenden la inscripción de permiso de inspección (30-nov), las siete creaciones del 2-dic (`admission_processes`, `admission_import_attempts`, `admission_documents`, `admission_participations`, `person_contacts`, `admission_review_events`, `system.document_access_events`), la función y controles de rechazo (3-dic) y los permisos académicos (7-dic). Las primeras seis tablas enumeradas pertenecen a `institutional`. Las siete tablas son de finalidad operativa, no tablas experimentales. Propietario `siga_owner` 7/7; `siga_app` SELECT/INSERT en las siete, UPDATE en cinco, sin UPDATE en las dos de auditoría, sin DELETE/TRUNCATE y sin privilegios de tabla para PUBLIC. Función de rechazo SECURITY DEFINER con `search_path=pg_catalog, pg_temp`, ejecución para `siga_app` y no PUBLIC. Se comprobaron cuatro columnas de restricciones de usuarios, CHECK validado, cero ventanas inválidas y permisos ALLOW 7/7 académicos y 3/3 de credenciales del Administrador del Sistema. La función compartida `reject_credential_event_changes` es un trigger sin SECURITY DEFINER que rechaza cambios; su EXECUTE para PUBLIC queda como observación de revisión con Marco, no vulnerabilidad acreditada.

La coincidencia del historial no prueba por sí sola que todas las definiciones coincidan en otro entorno. Las migraciones ya registradas no se reejecutan por cambiar su fuente; no borrar filas del historial, forzar reejecuciones ni corregir componentes compartidos sin coordinación. Si sus efectos ya son compatibles, no se requiere una nueva corrección de esas migraciones. Si no lo son, acordar una intervención documentada y, cuando proceda, una nueva migración correctiva. El estado de la base de Marco no está acreditado.

Antes de desplegar: comparar historial y esquema de destino, revisar con Marco las migraciones históricas, probar instalación limpia y actualización en ambiente autorizado, acordar tratamiento de migraciones ya registradas sin reejecución manual, verificar mínimos privilegios y respaldo/restauración de base y documentos. No ejecutar comandos de migración en la base institucional a partir de este documento. La estrategia de actualización y la liberación requieren aprobación. Revisar también los controles generales preproducción exigidos por `AUTENTICACION_SEGURIDAD.md` y `README.md`, incluyendo HTTPS/HSTS, encabezados defensivos, auditoría de autenticación, MFA y Passkeys/WebAuthn según decisiones vigentes.

## 8. Evidencia y limitaciones al corte

| Evidencia local | Resultado |
|---|---|
| C85-02D, 7–8 dic | 26/26 comprobaciones funcionales positivas; rol académico exclusivo, recepción/aceptación sintética, custodia, consulta y conclusión. 11/11 negativas HTTP sin roles; auditoría autorizada y denegada. |
| C85-02E.1C.1 | 10/10 pruebas nuevas de guarda y continuidad, 32 aserciones. |
| C85-02E.1C.3-R2 | 184/184 pruebas Backend, 902 aserciones, cero errores y fallos; corrección exclusiva del host simulado de una prueba histórica. |
| C85-02E.1C.4 | 10/10 comprobaciones HTTP y 4/4 visuales reportadas; sin nuevas cargas ni entregas. |
| C85-02E.2C-R1/R2 y E.2D | 19/19 pruebas Angular, compilación de producción y 6/6 comprobaciones visuales reportadas; presentación institucional adecuada. |

| C85-05A | 20/20 pruebas focalizadas de Mass Assignment; un evento documental autorizado de prueba conservado; sin nueva aceptación. |
| C85-05B.1 | Inventario local de 90/90 migraciones, siete tablas y permisos comprobados mediante lectura. |
| C85-05C.1 | 7/7 pruebas de interrupción, bloqueo y recuperación local; RE08 diagnóstico de pérdida de puntero, sin reconstrucción automática. Rechazo interrumpido con respuestas de BD simuladas. |
| C85-05C.3 y R1 | 196/196 pruebas Backend, 944 aserciones (incluidas 12 nuevas); 21/21 Frontend, compilación satisfactoria. Corrección de espera asíncrona de una prueba Frontend, sin cambios funcionales adicionales. |
| C85-05C.4A | 7/7: 1000 filas, 1000 PDF, bloqueo y restitución del estado, cierre, verificación de integridad, archivo simulado y rechazo de 1001 filas. |
| C85-05C.4B-R1 | 6/6 HTTP y conservación: sesión autenticada, inicio/carga, GET y POST bloqueados con 409, restitución, descarte y disponibilidad posterior. Almacenamiento experimental independiente; registros seleccionados y auditoría documental conservados; sin nueva aceptación. |

Volumen C85-05C.4A: XLSX 49 025 bytes; 1000 copias del mismo PDF ficticio de 1867 bytes, con folios distintos (1 867 000 bytes en total). Lectura XLSX 0.489 s, recepción de PDF 4.408 s, cierre 3.624 s, verificación anterior a persistir 0.732 s, ensayo completo 10.490 s y memoria pico PHP 18 MiB. No son métricas de transferencia HTTP, documentos grandes, aceptación de 1000 Personas en PostgreSQL, carga distribuida ni concurrencia multiusuario de producción. La prueba de persistencia del volumen usó un callback de verificación, y el archivo una confirmación simulada. El ensayo HTTP se realizó con Administrador del laboratorio, no con rol académico exclusivo. No sumar pruebas unitarias, HTTP y visuales como si fueran equivalentes. Las comprobaciones HTTP E.1C.4 se realizaron con Administrador del laboratorio, no con rol académico exclusivo; la exclusividad se probó anteriormente en D. La retirada de un proceso durante una entrega está cubierta por pruebas simuladas, no por una retirada efectiva en una recepción real. Pendientes: recuperación integral de rechazo interrumpido con PostgreSQL real y negativas HTTP de rechazo pendiente, interrupción durante escritura efectiva, concurrencia multiusuario/distribuida, aceptación integral a volumen y documentos representativos de tamaño real cuando se autoricen; vínculo de rechazos previos con registro institucional, discrepancias y diferencia de correo sin historial entre conciliación y aceptación. La protección ante pérdida de puntero se acreditó por separado, no una recuperación general de desastres. La instalación limpia y la actualización coordinada con Marco siguen pendientes. No declarar aptitud de producción, cobertura total ni cumplimiento integral de todos los estándares por los resultados indicados.

Trazabilidad de evidencias: PCP 0069 y registros locales C85-02E.1C.1, E.1C.2, E.1C.3-R2, E.1C.4, E.2C-R1/R2 y E.2D; resguardos e inventarios SHA-256 en custodia C/D del responsable. No incorporar esos respaldos, datos personales, archivos de expedientes ni rutas privadas de su equipo al repositorio. Backend HEAD base local y publicado de integración `2d9721bfcf9fa6a74efccb0538b0fd77291b8af4`; main de referencia `a3ad1a00f10591b57de402b1170e4eabfe401769`. Dos archivos funcionales modificados y una prueba nueva locales al corte, sin commit. Evidencias del 9-dic: PCP 0076/0077, C85-05B.1 y C85-05C.1, .3, .3-R1, .4A y .4B-R1. Comprobar referencias antes de consolidar/publicar.
