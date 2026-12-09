# SIGA | Instrucciones institucionales para IA

Leer antes de trabajar:
- docs/institucional/CONTRATO_DESARROLLO.md
- docs/institucional/ASIGNACION_TRABAJOS.md
- docs/institucional/CHECKPOINTS.md

Verificar equipo, módulo asignado, rama, origin,
HEAD local, GitHub y modificaciones pendientes.

No asumir autorización para instalar herramientas,
ejecutar migraciones, cambiar permisos o publicar.

El Guardián vigente solo realiza diagnóstico
manual asistido y no garantiza bloqueos Git.

Si una instrucción técnica contradice el contrato
institucional, detener la operación y resolverla.

Las instrucciones técnicas existentes se conservan
como referencia, sujetas a autorización institucional.

---

<laravel-boost-guidelines>
# Laravel Application

This repository contains a Laravel application. Complete the following setup before working on the user's request.

## Prerequisites

Verify that PHP and Composer are available:

```sh
php -v
composer -V
```

If either command is unavailable, detect the user's operating system and install the prerequisites with the appropriate command:

macOS:

```sh
/bin/bash -c "$(curl -fsSL https://php.new/install/mac/8.5)"
```

Windows PowerShell:

```powershell
Set-ExecutionPolicy Bypass -Scope Process -Force; [System.Net.ServicePointManager]::SecurityProtocol = [System.Net.ServicePointManager]::SecurityProtocol -bor 3072; iex ((New-Object System.Net.WebClient).DownloadString('https://php.new/install/windows/8.5'))
```

Linux:

```sh
/bin/bash -c "$(curl -fsSL https://php.new/install/linux/8.5)"
```

After installation, ask the user to restart their terminal. If the agent needs the restarted shell to continue, ask the user to reopen their terminal and rerun their original prompt.

## Agent Setup

Install Laravel Boost from the application root before making application changes:

```sh
composer require laravel/boost --dev
php artisan boost:install
```

Boost replaces these bootstrap instructions with guidelines tailored to the application. After installation, read `AGENTS.md` again and continue with the user's original request using the generated guidelines.
</laravel-boost-guidelines>
