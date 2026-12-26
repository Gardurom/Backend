# SIGA | Instalacion, actualizacion y portabilidad

CID-SIGA-CONSOLIDACION-001-P08-R02

Contrato institucional CID-SIGA v1.4.

## 1. Objetivo

SIGA debe instalarse en equipos personales y servidores con recursos,
sistemas operativos compatibles y estructuras de comunicacion diferentes.

La version institucional define la arquitectura, las funcionalidades,
los contratos publicos y las garantias de seguridad.

Cada ambiente conserva sus propios recursos, rutas, dominios,
credenciales, certificados, claves privadas, sesiones y datos.

SIGA-C2 mantiene la referencia institucional.
SIGA-C1 reproduce la version publicada como espejo institucional.

## 2. Referencia de dependencias

Referencia Backend A54:
f24fffd4c0e9839d095fa5d5711cb35cad77f2a3

Referencia Frontend:
2fe0c9aa5cb785057a0dc269954150bccbf74223

| Componente | Requisito de la referencia |
|---|---|
| PHP | >=8.4.1 y <8.6.0 |
| Laravel | 13.34.0 |
| Sanctum | 4.3.3 |
| OpenSpout | 4.32.0 |
| PostgreSQL | 18.4, referencia institucional |
| Angular | 22.2.3 |
| Angular CLI | 22.2.4 |
| TypeScript | 6.0.2 |
| Node.js para compilacion | ^22.22.3, ^24.15.0 o >=26.0.0 |
| npm declarado por Frontend | 11.16.0 |

La fuente ejecutable de las versiones de dependencias es el conjunto
de manifiestos y archivos de bloqueo publicados.

El requisito efectivo de PHP resulta de las dependencias fijadas.
La declaracion general de composer.json por si sola es insuficiente.

Revisar el intervalo efectivo cuando cambie composer.lock.

La plataforma PHP requiere PDO y pdo_pgsql, ademas de las extensiones
exigidas por los paquetes bloqueados.

La version de Node.js se requiere en el ambiente de compilacion.
Un servidor que unicamente entregue los archivos Angular compilados
no necesita ejecutar Angular CLI.

## 3. Configuracion por ambiente

La plantilla .env.example contiene configuracion de desarrollo.
Nunca publicar el archivo .env ni copiar secretos entre instalaciones.

| Variable | Tratamiento |
|---|---|
| APP_ENV | local para desarrollo y production para produccion |
| APP_DEBUG | false obligatorio en produccion |
| APP_URL | URL propia del servicio |
| APP_KEY | Clave unica, protegida y persistente |
| DB_CONNECTION | pgsql |
| DB_HOST | Servidor PostgreSQL autorizado |
| DB_PORT | Puerto del ambiente |
| DB_DATABASE | Base institucional siga |
| DB_USERNAME | Rol de aplicacion autorizado |
| DB_PASSWORD | Secreto exclusivo del ambiente |
| DB_SSLMODE | Proteccion de transporte segun infraestructura |
| SESSION_DRIVER | Almacenamiento autorizado de sesiones |
| SESSION_DOMAIN | Dominio de sesion correspondiente |
| SESSION_SECURE_COOKIE | true en produccion HTTPS |
| SESSION_HTTP_ONLY | true |
| SESSION_SAME_SITE | lax o politica institucional compatible |
| CORS_ALLOWED_ORIGINS | Origenes web autorizados expresamente |
| SANCTUM_STATEFUL_DOMAINS | Dominios SPA autorizados con sus puertos |

En conexiones PostgreSQL remotas protegidas utilizar verify-full,
certificados vigentes, autoridad certificadora confiable y nombre
de servidor compatible con el certificado.

No exponer PostgreSQL directamente a Internet.

No utilizar el rol propietario o migrador como rol ordinario
de ejecucion de SIGA.

Conservar la seguridad de sesion, CSRF, permisos, restricciones,
reauthenticacion, auditoria y precedencia de reglas DENY.

No habilitar comodines de origen con solicitudes autenticadas.

## 4. Primera instalacion local

Partir de los repositorios institucionales y de archivos de bloqueo
correspondientes a la version seleccionada.

Ejecutar los procedimientos de instalacion solamente bajo la
autorizacion institucional correspondiente.

Desde Backend, el comando disponible para una instalacion local
nueva y sin archivo .env es

    composer run siga:inicializar-local

Este procedimiento comprueba el intervalo PHP de la referencia,
pdo_pgsql y los requisitos declarados por composer.lock.
Instala las dependencias PHP, prepara la plantilla local y solicita
a Laravel la generacion de una clave inicial.

El comando composer run setup incorpora ademas la construccion
de los recursos Vite del Backend.

Si existe un entorno, conservar su clave y utilizar el procedimiento
de actualizacion. No eliminar .env para forzar una reinstalacion.

Una instalacion interrumpida que ya tenga .env requiere comprobar
el aprovisionamiento de APP_KEY antes de habilitar el servicio.

La configuracion de PostgreSQL y los parametros institucionales
deben quedar establecidos antes de iniciar la aplicacion.

## 5. Primera instalacion en produccion

Preparar la configuracion protegida del ambiente y una APP_KEY
exclusiva generada mediante un procedimiento criptografico autorizado.

Establecer APP_ENV=production y APP_DEBUG=false.

Preparar certificados, dominios, sesiones y permisos del sistema
de archivos. El servidor web debe exponer solamente public del Backend.

Instalar las dependencias productivas desde el archivo de bloqueo.

    composer check-platform-reqs --lock --no-dev
    composer install --no-dev --prefer-dist --no-interaction --optimize-autoloader

Verificar pdo_pgsql y la disponibilidad de las extensiones del entorno
PHP que realmente atiende el servidor web.

No ejecutar composer run setup en produccion.

Las migraciones y los cambios estructurales de PostgreSQL requieren
su procedimiento y autorizacion institucional independientes.

No ejecutar automaticamente migraciones, cargas iniciales de datos,
creacion de usuarios, asignacion de roles o cambios de permisos.

## 6. Actualizacion de una instalacion existente

Preservar .env, APP_KEY, credenciales, certificados y datos.

En desarrollo, desde Backend, utilizar

    composer run siga:actualizar

En produccion, utilizar el procedimiento de dependencias productivas
del apartado anterior, conservando la configuracion existente.

No regenerar APP_KEY durante una actualizacion ordinaria.
No utilizar composer update como sustituto de composer install.

Los eventos post-create-project no deben rotar automaticamente
las claves existentes.

La regeneracion de configuraciones compiladas o reinicio de servicios
debe coordinarse con el procedimiento de despliegue del ambiente.

## 7. Construccion de Angular

Desde el repositorio Frontend utilizar la version compatible de Node.js
y el archivo package-lock.json publicado.

    npm ci
    npm run build -- --configuration production

Para una instalacion bajo un subdirectorio, adaptar la base publica
al prefijo autorizado. Ejemplo de publicacion bajo /siga/

    npm run build -- --configuration production --base-href /siga/

Configurar en el servidor web la entrega de index.html para rutas
internas de Angular que no correspondan a archivos ni servicios API.

Conservar el prefijo institucional de los servicios Backend.
El cambio de base-href no reescribe las llamadas absolutas a /api.

El servidor o proxy inverso debe enrutar correctamente

- /api
- /sanctum
- /login
- /logout
- /reauthenticate

No redirigir las respuestas de servicios Backend al index.html.

El archivo src/proxy.conf.json corresponde al servidor de desarrollo.
No utilizarlo como configuracion del servidor de produccion.

## 8. Recursos Vite del Backend

Los recursos Vite del Backend y la aplicacion Angular corresponden
a procesos de construccion independientes.

El Backend de la referencia A54 dispone de package.json y carece
de package-lock.json publicado.

Su procedimiento local conserva

    npm install --ignore-scripts
    npm run build

No ejecutar npm ci en ese directorio sin un archivo de bloqueo valido.

La reproducibilidad exacta de las dependencias Vite del Backend no
queda acreditada mientras no exista un bloqueo publicado correspondiente.

## 9. Infraestructura

SIGA admite configuraciones adaptadas a los recursos disponibles.

### Equipo personal

Aplicacion, servidor web y PostgreSQL pueden compartir equipo.
Los puertos y rutas se configuran localmente.

### Servidor institucional

Configurar servidor web, ejecucion PHP, Angular compilado,
PostgreSQL y los servicios institucionales necesarios.

### Infraestructura distribuida

Configurar direcciones de servicios, DNS, certificados, transporte
protegido, origenes permitidos y almacenamiento adecuado de sesiones.

La separacion entre equipos no autoriza relajar autenticacion,
autorizacion, auditoria ni integridad referencial.

El dimensionamiento de memoria, CPU, almacenamiento y concurrencia
depende de la carga institucional y de las caracteristicas del ambiente.

## 10. Equivalencia institucional

La referencia compartida comprende

- Version institucional publicada.
- Arquitectura y contratos publicos.
- Dependencias compatibles.
- Funcionalidades y reglas de negocio.
- Interfaz, navegacion y modulos correspondientes.
- Permisos y restricciones para cuentas equivalentes.
- Estructura autorizada de PostgreSQL.
- Seguridad y trazabilidad.

La equivalencia admite diferencias de hardware, rutas, puertos,
dominios y configuraciones propias de cada ambiente.

La verificacion debe concentrarse en procesos afectados por cambios.
Conservar las evidencias aprobadas y evitar la repeticion innecesaria.

La instalacion no autoriza copiar informacion personal,
bases de datos, claves, contrasenas, tokens o sesiones entre equipos.

La equivalencia funcional y visual se acredita en ejecucion
conforme al articulo 17.3 del contrato institucional.

## 11. Alcance de P08-R02

Se formalizan los requisitos de instalacion identificados en P08-R01.

No se instala software ni se modifica la base institucional
durante la incorporacion de esta guia.

La existencia de esta guia y de los controles de instalacion
no constituye por si sola una certificacion de despliegue.
