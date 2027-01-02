<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\Person;
use App\Models\User;
use App\Modules\Acceso\Application\PublicApi\PermissionChecks;
use Illuminate\Support\Facades\DB;

final class InstitutionalAssistantTasks
{
    public function administrativeQuery(string $input, User $actor): ?array
    {
        $message = strtolower(\Illuminate\Support\Str::ascii($input));
        $message = trim(preg_replace('/[^a-z ]+/', ' ', $message) ?? '');
        $message = preg_replace('/\s+/', ' ', $message);

        $resolver = app(PermissionChecks::class);

        $require = function (array $permissions) use ($resolver, $actor) {
            foreach ($permissions as $permission) {
                abort_unless($resolver->allowsFor($actor, $permission), 403);
            }
        };

        $reply = static fn (string $answer) => [
            'estado' => 'RESUELTA',
            'intencion' => 'CONSULTA_ADMINISTRATIVA',
            'respuesta' => $answer,
            'data' => null,
        ];

        $message = preg_replace(
            '/^(?:por favor |dime |saber |quiero saber |necesito saber )+/',
            '', $message
        );

        if (preg_match(
            '/^(?:cuantos usuarios(?: tenemos| hay| existen)?(?: registrados)?|total de usuarios|resumen de usuarios|estadisticas de usuarios)$/D',
            $message
        )) {
            $require(['usuarios.ver']);

            $rows = User::query()
                ->selectRaw('access_status, COUNT(*) AS total')
                ->groupBy('access_status')->toBase()->get();

            $lines = ['Total de usuarios: '.$rows->sum('total')];

            foreach ($rows as $row) {
                $lines[] = $row->access_status.': '.$row->total;
            }

            $lines[] = 'Distribución por estatus administrativo de cuenta.';
            return $reply(implode("\n", $lines));
        }

        if (preg_match(
            '/^cuantos usuarios (habilitados|deshabilitados|pendientes)(?: tenemos| hay)?$/D',
            $message, $m
        )) {
            $require(['usuarios.ver']);

            $status = match ($m[1]) {
                'habilitados' => 'HABILITADO',
                'deshabilitados' => 'DESHABILITADO',
                'pendientes' => 'PENDIENTE',
            };

            $total = User::query()->where('access_status', $status)->count();

            return $reply("Usuarios con estatus {$status}: {$total}.");
        }

        if (preg_match(
            '/^cuantas personas (activas|en baja)(?: tenemos| hay)?$/D',
            $message, $m
        )) {
            $require(['personas.ver']);

            $status = $m[1] === 'activas' ? 'ACTIVO' : 'BAJA';
            $total = Person::query()->where('estatus', $status)->count();

            return $reply("Personas con estatus {$status}: {$total}.");
        }

        if (preg_match(
            '/^(?:cuantas personas|personas) (con|sin) (?:cuenta|usuario)(?: de usuario)?(?: tenemos| hay)?$/D',
            $message, $m
        )) {
            $require(['personas.ver','usuarios.ver']);

            $total = $m[1] === 'con'
                ? Person::query()->whereHas('user')->count()
                : Person::query()->whereDoesntHave('user')->count();

            return $reply("Personas {$m[1]} cuenta vinculada: {$total}.");
        }

        $name = null;
        $kind = null;

        $patterns = [
            'modulos' => '/^(?:(?:cuantos|que|cuales) modulos(?: activos| activados| habilitados| mactivos)? tiene|a que modulos tiene acceso|modulos de) (.+)$/D',
            'roles' => '/^(?:que roles tiene|roles de|cuantos roles tiene) (.+)$/D',
            'perfiles' => '/^(?:que perfiles tiene|perfiles de|cuantos perfiles tiene) (.+)$/D',
            'cuenta' => '/^(?:estado de la cuenta de|estatus del usuario|puede acceder a siga) (.+)$/D',
        ];

        foreach ($patterns as $type => $pattern) {
            if (preg_match($pattern, $message, $m)) {
                $kind = $type;
                $name = $m[1];
                break;
            }
        }

        if ($name === null) return null;

        $require(['personas.ver','usuarios.ver']);

        if (in_array($kind, ['modulos','roles'], true)) {
            $require(['roles.ver']);
        }

        if ($kind === 'perfiles') {
            $require(['perfiles.ver']);
        }

        if (strlen($name) > 150 ||
            !preg_match('/^[a-z]+(?: [a-z]+){1,9}$/D', $name)) {
            return $reply('Indícame el nombre completo del usuario.');
        }

        $expression = "trim(regexp_replace(translate(
            lower(concat_ws(' ', nombres, apellido_paterno, apellido_materno)),
            'áéíóúüñ', 'aeiouun'
        ), '[[:space:]]+', ' ', 'g'))";

        $matches = Person::query()
            ->whereRaw("$expression = ?", [$name])->limit(2)->get();

        if ($matches->isEmpty()) {
            return $reply('No encontré una coincidencia exacta en SIGA.');
        }

        if ($matches->count() !== 1) {
            return $reply('Existen homónimos. Confirma la identidad en Personas.');
        }

        $person = $matches->first();
        $accounts = $person->user()->limit(2)->get();

        if ($accounts->isEmpty()) {
            return $reply('La persona no tiene cuenta de usuario vinculada.');
        }

        if ($accounts->count() !== 1) {
            return $reply('Se requiere revisar las cuentas vinculadas.');
        }

        $user = $accounts->first();

        $fullName = trim(implode(' ', [
            $person->nombres,
            $person->apellido_paterno,
            $person->apellido_materno,
        ]));

        $eligible = app(\App\Modules\Identidad\Application\PublicApi\AccessEligibilityContract::class)->allows($user);

        $lines = [
            $fullName,
            'Estatus de cuenta: '.$user->access_status,
            'Acceso general permitido: '.($eligible ? 'Sí' : 'No'),
        ];

        if ($kind === 'roles' || $kind === 'perfiles') {
            $items = $kind === 'roles'
                ? $user->roles()->pluck('system.roles.name')->all()
                : $user->profiles()->pluck('system.profiles.name')->all();

            $lines[] = ucfirst($kind).' asignados: '.count($items);

            foreach ($items as $item) {
                $lines[] = '- '.$item;
            }
        }

        if ($kind === 'modulos') {
            $permissions = $resolver->effectivePermissionsFor($user);
            $has = fn ($p) => in_array($p, $permissions, true);

            $catalog = [
                'Personas' => $has('personas.ver'),
                'Usuarios' => $has('usuarios.ver'),
                'Credencialización' =>
                    ($has('credenciales.emitir') && $has('personas.ver'))
                    || $has('credenciales.validar'),
                'Eventos' => $has('eventos.ver'),
                'Organización académica' => $has('academico.organizacion.ver'),
                'Horarios académicos' =>
                    $has('academico.horarios.ver') &&
                    $has('academico.organizacion.ver'),
                'Formadores' => $has('academico.formadores.ver'),
                'Evaluación docente administrativa' =>
                    $has('academico.organizacion.ver') &&
                    $has('academico.formadores.ver'),
                'Contexto del cadete' => $has('academico.cadete.contexto.ver'),
                'Contexto docente' => $has('academico.formador.contexto.ver'),
            ];

            $assigned = array_keys(array_filter($catalog));
            $active = $eligible ? $assigned : [];

            $lines[] = 'Módulos autorizados: '.count($assigned);
            $lines[] = 'Módulos accesibles: '.count($active);
            $lines[] = $eligible
                ? 'Listado de módulos accesibles:'
                : 'Módulos autorizados pero inaccesibles:';

            foreach ($assigned as $index => $module) {
                $lines[] = ($index + 1).'. '.$module;
            }

            $lines[] = 'Conteo de áreas funcionales, sin incluir submenús.';
        }

        $lines[] = 'Fuente: permisos y registros institucionales de SIGA.';

        return $reply(implode("\n", $lines));
    }

    public function personProfile(string $input, User $user): ?array
    {
        $raw = trim($input);
        $text = strtolower(\Illuminate\Support\Str::ascii($raw));
        $text = trim(preg_replace('/[^a-z ]+/', ' ', $text) ?? '');
        $text = preg_replace('/\s+/', ' ', $text);

        $explicit = preg_match(
            '/^(?:busca a|buscar a|busca|buscar persona|localiza a|encuentra a|quien es|que sabes de|dime todo sobre|dame toda la informacion de|dame la informacion de|informacion de|genera una ficha institucional de|ficha de|todo sobre) (.+)$/D',
            $text, $match
        );

        $bareName = preg_match(
            '/^[\p{Lu}][\p{Lu}\p{M}]+(?: +[\p{Lu}][\p{Lu}\p{M}]+){2,7}$/uD',
            $raw
        ) && !preg_match(
            '/\b(?:hola|gracias|genera|personas|eventos|cuantos|cuantas|que|como|reporte|resumen|abrir)\b/',
            $text
        );

        if (!$explicit && !$bareName) return null;

        $name = $explicit ? $match[1] : $text;

        $reply = static fn (
            string $answer,
            string $intent = 'BUSCAR_PERSONA',
            bool $resolved = true
        ) => [
            'estado' => $resolved ? 'RESUELTA' : 'NO_RECONOCIDA',
            'intencion' => $resolved ? $intent : null,
            'respuesta' => $answer,
            'ruta' => $resolved ? '/personas' : null,
            'data' => null,
        ];

        $resolver = app(PermissionChecks::class);
        abort_unless($resolver->allowsFor($user, 'personas.ver'), 403);

        if (strlen($name) > 150 ||
            !preg_match('/^[a-z]+(?: [a-z]+){1,7}$/D', $name)) {
            return $reply(
                'Indícame al menos dos componentes del nombre de la persona.',
                resolved: false
            );
        }

        $expression = "trim(regexp_replace(translate(
            lower(concat_ws(' ', nombres, apellido_paterno, apellido_materno)),
            'áéíóúüñ', 'aeiouun'
        ), '[[:space:]]+', ' ', 'g'))";

        $matches = Person::query()
            ->whereRaw("$expression = ?", [$name])
            ->orderBy('num_expediente')->limit(6)->get();

        $exact = $matches->isNotEmpty();

        if (!$exact) {
            $matches = Person::query()
                ->whereRaw("strpos($expression, ?) > 0", [$name])
                ->orderBy('num_expediente')->limit(6)->get();
        }

        if ($matches->isEmpty()) {
            return $reply(
                'No encontré coincidencias con ese nombre en SIGA. '
                .'Comprueba los nombres y apellidos.',
                resolved: false
            );
        }

        $fullName = static fn ($person) => trim(implode(' ', [
            $person->nombres,
            $person->apellido_paterno,
            $person->apellido_materno,
        ]));

        if (!$exact || $matches->count() !== 1) {
            $lines = ['Encontré posibles coincidencias. Confirma la identidad:'];

            foreach ($matches->take(5) as $person) {
                $lines[] = '- '.$fullName($person)
                    .' | Expediente: '.$person->num_expediente;
            }

            if ($matches->count() > 5) {
                $lines[] = 'Hay más coincidencias. Precisa el nombre.';
            }

            $lines[] = 'Si existen homónimos, consulta su expediente en Personas.';

            return $reply(implode("\n", $lines));
        }

        $person = $matches->first();

        $origin = app(
            \App\Actions\Persona\FindPersonRegistrationOrigin::class
        )->execute($person->id_persona);

        $lines = [
            'Ficha institucional de '.$fullName($person),
            '',
            'IDENTIFICACIÓN INSTITUCIONAL',
            'Expediente: '.($person->num_expediente ?? 'No registrado'),
            'Estatus: '.($person->estatus ?? 'No registrado'),
            'Fecha de alta: '.($person->fecha_alta?->toDateString() ?? 'No registrada'),
            'Fecha de baja: '.($person->fecha_baja?->toDateString() ?? 'No registrada'),
            'Forma de registro: '.($origin['forma_registro'] ?? 'No determinada'),
        ];

        if ($resolver->allowsFor($user, 'usuarios.ver')) {
            $lines[] = '';
            $lines[] = 'CUENTA INSTITUCIONAL';
            $lines[] = $person->user()->exists()
                ? 'Cuenta de usuario vinculada: Sí.'
                : 'Cuenta de usuario vinculada: No.';
        }

        if ($resolver->allowsFor($user, 'credenciales.emitir')) {
            $request = \Illuminate\Http\Request::create('/', 'GET');
            $request->setUserResolver(fn () => $user);

            $result = app(
                \App\Http\Controllers\Api\InstitutionalCredentialManagementController::class
            )->currentForPerson($request, $person->id_persona);

            abort_unless($result->getStatusCode() === 200, 503);

            $credential = $result->getData(true)['credencial'] ?? null;

            $lines[] = '';
            $lines[] = 'CREDENCIALIZACIÓN';

            if ($credential === null) {
                $lines[] = 'No se encontró una credencial con estado VIGENTE.';
            } else {
                foreach ([
                    'categoria'=>'Categoría',
                    'estado'=>'Estado registrado',
                    'vigente_desde'=>'Vigente desde',
                    'vigente_hasta'=>'Vigente hasta',
                ] as $key => $label) {
                    $lines[] = $label.': '.($credential[$key] ?? 'No registrado');
                }
            }
        }

        $lines[] = '';
        $lines[] = 'Fuente: registros institucionales autorizados de SIGA.';
        $lines[] = 'La información académica y de eventos individuales aún no está integrada a esta ficha.';

        return $reply(
            implode("\n", $lines),
            'FICHA_PERSONA'
        );
    }

    public function artifact(string $message, User $user): ?array
    {
        if (!preg_match(
            '/^(?:(?:genera|elabora|prepara|haz|crea|redacta|dame|muestrame) )?(?:un |una )?(lista|enunciado|grafica|grafico|reporte|informe|imagen|infografia)(?: (?:de|sobre|del) (.+))?$/D',
            $message, $match
        )) return null;

        $format = match ($match[1]) {
            'lista' => 'lista',
            'enunciado' => 'enunciado',
            'grafica', 'grafico' => 'grafica',
            'reporte', 'informe' => 'reporte',
            'imagen', 'infografia' => 'imagen',
        };

        $scope = $match[2] ?? '';
        $scope = preg_replace('/^(?:las|los) /', '', $scope);
        $scope = preg_replace('/ por (?:estado|estatus)$/', '', $scope);

        $domains = match ($scope) {
            'personas', 'personas registradas' => ['personas'],
            'eventos', 'eventos registrados' => ['eventos'],
            'personas y eventos', 'personas y eventos registrados'
                => ['personas', 'eventos'],
            default => [],
        };

        if (!$domains) {
            return [
                'estado' => 'NO_RECONOCIDA',
                'intencion' => null,
                'respuesta' => '¿Sobre qué información necesitas generar el contenido? Actualmente puedo preparar indicadores de Personas y Eventos, según tus permisos.',
                'data' => null,
            ];
        }

        $resolver = app(PermissionChecks::class);
        foreach ($domains as $domain) {
            abort_unless($resolver->allowsFor($user, $domain.'.ver'), 403);
        }

        $rows = [];
        $totals = [];

        foreach ($domains as $domain) {
            $people = $domain === 'personas';
            $label = $people ? 'Personas' : 'Eventos';
            $column = $people ? 'estatus' : 'estado';

            $query = $people
                ? Person::query()->toBase()
                : DB::table('institutional.events');

            $groups = $query
                ->selectRaw($column.' AS estado, COUNT(*) AS total')
                ->groupBy($column)->orderBy($column)->get();

            $totals[] = $label.': '.(int)$groups->sum('total');

            foreach ($groups as $group) {
                $rows[] = [
                    'label' => $label.' - '.($group->estado ?? 'Sin estado'),
                    'value' => (int)$group->total,
                ];
            }

            if ($groups->isEmpty()) {
                $rows[] = ['label' => $label.' - Sin registros', 'value' => 0];
            }
        }

        $title = 'Distribución institucional por estado';
        $details = array_map(
            fn ($row) => $row['label'].': '.$row['value'],
            $rows
        );

        $answer = 'Datos actuales de SIGA: '.implode('; ', $totals).'.';

        if (in_array($format, ['enunciado','reporte'], true)) {
            $answer .= "\n".implode("\n", $details);
        }

        $answer .= "\nFuente: registros institucionales autorizados.";

        return [
            'estado' => 'RESUELTA',
            'intencion' => 'GENERAR_CONTENIDO',
            'respuesta' => $answer,
            'data' => null,
            'artefacto' => [
                'format' => $format,
                'title' => $title,
                'rows' => $rows,
                'max' => max([1, ...array_column($rows,'value')]),
            ],
        ];
    }

    public function diagnostic(User $user): string
    {
        $resolver = app(PermissionChecks::class);

        abort_unless(
            $resolver->allowsFor($user, 'personas.ver') &&
            $resolver->allowsFor($user, 'eventos.ver'), 403
        );

        $now = now();

        $people = Person::query()
            ->selectRaw('estatus, COUNT(*) AS total')
            ->groupBy('estatus')->toBase()->get();

        $events = DB::table('institutional.events')
            ->selectRaw(
                "estado, COUNT(*) AS total,
                COUNT(*) FILTER (
                    WHERE fecha_fin < ?
                    AND estado IN ('PLANEADO','PUBLICADO','EN_CURSO')
                ) AS revisar,
                COUNT(*) FILTER (
                    WHERE fecha_inicio >= ?
                    AND estado IN ('PLANEADO','PUBLICADO')
                ) AS futuros",
                [$now, $now]
            )->groupBy('estado')->get();

        $personTotal = (int) $people->sum('total');
        $eventTotal = (int) $events->sum('total');
        $review = (int) $events->sum('revisar');
        $future = (int) $events->sum('futuros');

        $personStates = $people->map(
            fn ($row) => ($row->estatus ?? 'Sin estado').': '.$row->total
        )->implode(', ');

        $eventStates = $events->map(
            fn ($row) => $row->estado.': '.$row->total
        )->implode(', ');

        $tasks = [];

        if ($review > 0) {
            $tasks[] = "Prioridad alta: revisar {$review} eventos cuya fecha final ya pasó y que permanecen abiertos o planeados.";
        }

        if ($future > 0) {
            $tasks[] = "Prioridad operativa: verificar logística, responsables e inscripciones de {$future} eventos futuros.";
        }

        if ($eventTotal === 0) {
            $tasks[] = 'Confirmar si existe una programación de eventos pendiente de incorporar a SIGA.';
        }

        if ($personTotal === 0) {
            $tasks[] = 'Verificar si falta incorporar el padrón institucional.';
        } else {
            $tasks[] = 'Revisar la vigencia y consistencia del padrón de personas.';
        }

        $tasks[] = 'Definir responsables y fechas para las actividades que resulten necesarias.';

        $lines = [
            'Diagnóstico institucional de Personas y Eventos.',
            'Consulta realizada: '.$now->toDateTimeString().'.',
            "Personas registradas: {$personTotal}.",
            'Distribución: '.($personStates ?: 'Sin registros').'.',
            "Eventos registrados: {$eventTotal}.",
            'Distribución: '.($eventStates ?: 'Sin registros').'.',
            "Eventos futuros planeados o publicados: {$future}.",
            "Eventos con fecha final vencida por revisar: {$review}.",
            'Plan de trabajo recomendado:',
        ];

        foreach ($tasks as $index => $task) {
            $lines[] = ($index + 1).'. '.$task;
        }

        $lines[] = 'Las actividades son recomendaciones, no tareas asignadas ni registros modificados.';
        $lines[] = 'Fuentes: padrón institucional de personas y gestión de eventos.';

        return implode("\n", $lines);
    }
}
