<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Actions\InstitutionalAssistantInterpreter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class InstitutionalAssistantController
{
    public function __invoke(
        Request $request,
        InstitutionalAssistantInterpreter $interpreter,
        AcademicCadetTeacherEvaluationsController $evaluations
    ): JsonResponse {
        $input = $request->validate([
            'mensaje' => ['required', 'string', 'max:300'],
            'contexto' => ['nullable', 'string', 'in:TOTAL_PERSONAS,CONSULTAR_EVENTOS,RESUMEN_COMBINADO'],
        ]);

        $user = $request->user();
        abort_unless(
            app(\App\Modules\Identidad\Application\PublicApi\AccountModelType::class)
                ->acceptsActor($user),
            403
        );

        $permissions = app(\App\Modules\Acceso\Application\PublicApi\PermissionChecks::class)
            ->effectivePermissionsFor($user);

        $academic = in_array(
            'academico.cadete.contexto.ver', $permissions, true
        );

        $message = strtolower(\Illuminate\Support\Str::ascii($input['mensaje']));
        $message = trim(preg_replace('/[^a-z0-9]+/', ' ', $message) ?? '');

        $catalog = [
            'personas' => [
                'Personas', '/personas', ['personas.ver']
            ],
            'usuarios' => [
                'Usuarios', '/usuarios', ['usuarios.ver']
            ],
            'credencializacion' => [
                'Credencializacion', '/credenciales/institucionales/emitir',
                ['credenciales.emitir', 'personas.ver']
            ],
            'eventos' => [
                'Eventos', '/eventos/gestion', ['eventos.ver']
            ],
            'academia' => [
                'Organizacion academica', '/academico/organizacion',
                ['academico.organizacion.ver']
            ],
            'inicio' => [
                'Inicio', '/inicio', []
            ],
        ];

        $available = array_filter(
            $catalog,
            fn ($item) => !array_diff($item[2], $permissions)
        );

        $help = 'Puedo orientarte y abrir los modulos autorizados: '
            . implode(', ', array_column($available, 0)) . '.';

        if ($academic) {
            $help .= ' Tambien puedo consultar tus evaluaciones propias.';
        }

        $everyday = app(
            \App\Actions\InstitutionalAssistantConversation::class
        )->everyday($input['mensaje']);

        if ($everyday !== null) {
            return response()->json([
                'estado' => 'RESUELTA',
                'intencion' => 'CONVERSACION_COTIDIANA',
                'respuesta' => $everyday,
                'data' => null,
            ]);
        }

        $administrative = app(
            \App\Actions\InstitutionalAssistantTasks::class
        )->administrativeQuery($input['mensaje'], $user);

        if ($administrative !== null) {
            return response()->json($administrative);
        }

        $profile = app(
            \App\Actions\InstitutionalAssistantTasks::class
        )->personProfile($input['mensaje'], $user);

        if ($profile !== null) {
            return response()->json($profile);
        }

        $artifact = app(
            \App\Actions\InstitutionalAssistantTasks::class
        )->artifact($message, $user);

        if ($artifact !== null) {
            return response()->json($artifact);
        }

        // REC-10-R06A: tarea institucional de varios pasos.
        if (preg_match(
            '/^(?:(?:genera|elabora|prepara|realiza|haz|dame|crea) (?:un )?)?(?:diagnostico institucional(?: y (?:proponme|genera|elabora) (?:un )?plan de trabajo)?|plan de trabajo institucional|analisis de personas y eventos)$/',
            $message
        )) {
            return response()->json([
                'estado' => 'RESUELTA',
                'intencion' => 'DIAGNOSTICO_INSTITUCIONAL',
                'respuesta' => app(
                    \App\Actions\InstitutionalAssistantTasks::class
                )->diagnostic($user),
                'data' => null,
            ]);
        }

        // REC-10-R03D: capacidades y resumen institucional.
        $academic = $academic && $user->id_persona !== null;
        $reports = [];

        if (in_array('personas.ver', $permissions, true)) {
            $reports[] = 'personas activas y en baja';
        }

        if (in_array('usuarios.ver', $permissions, true)) {
            $reports[] = 'estadísticas y estatus de cuentas de usuario';
        }

        if (!array_diff(['personas.ver','usuarios.ver'], $permissions)) {
            $reports[] = 'personas con o sin cuenta y acceso de usuarios';
        }

        if (!array_diff(['personas.ver','usuarios.ver','roles.ver'], $permissions)) {
            $reports[] = 'módulos autorizados y roles por usuario';
        }

        if (!array_diff(['personas.ver','usuarios.ver','perfiles.ver'], $permissions)) {
            $reports[] = 'perfiles institucionales por usuario';
        }

        if (in_array('personas.ver', $permissions, true)) {
            $reports[] = 'búsqueda por nombre y ficha institucional de personas';
        }

        if (in_array('personas.ver', $permissions, true) &&
            in_array('eventos.ver', $permissions, true)) {
            $reports[] = 'diagnóstico institucional y plan de trabajo de Personas y Eventos';
        }
        $summary = [];

        if (in_array('personas.ver', $permissions, true)) {
            $reports[] = 'cantidad total de personas registradas';
        }

        if (in_array('eventos.ver', $permissions, true)) {
            $reports[] = 'cantidad, nombres y estados de eventos registrados';
        }

        if ($academic) {
            $reports[] = 'tus propias evaluaciones y evaluaciones pendientes';
        }

        $help = $reports
            ? 'Puedo proporcionarte información sobre: '
                .implode('; ', $reports).'.'
            : 'Actualmente no tengo consultas de datos integradas para tus permisos.';

        $help .= ' Puedo ayudarte a abrir estos módulos: '
            .implode(', ', array_column($available, 0)).'.';

        $help .= ' Si lo deseas, solicita un resumen de información disponible.';

        $capabilityQuestion = preg_match(
            '/^(?:(?:hola|dime|por favor|quiero saber|necesito saber) )*(?:(?:que|cual|cuales) (?:tipo de )?(?:informacion|datos|reportes|consultas|capacidades|funciones|informacion disponible)(?: .+)?|que puedes (?:hacer|reportar|consultar|informar|mostrar|decirme)|que tienes autorizado(?: .+)?|resumen de (?:la |tu )?informacion disponible|catalogo de (?:informacion|consultas|capacidades)|como me puedes ayudar)$/',
            $message
        );

        if ($capabilityQuestion) {
            return response()->json([
                'estado' => 'RESUELTA',
                'intencion' => 'CAPACIDADES_DISPONIBLES',
                'respuesta' => $help,
                'data' => null,
            ]);
        }

        if (preg_match(
            '/^(?:(?:dame|genera|muestrame|quiero|necesito) (?:un )?)?(?:resumen general|resumen de datos|resumen institucional|resumen de datos disponibles|resumen de la informacion registrada)$/',
            $message
        )) {
            if (in_array('personas.ver', $permissions, true)) {
                $data = app(PersonController::class)->index()->getData(true);
                $total = $data['meta']['total'] ?? null;
                abort_unless(is_int($total) && $total >= 0, 503);
                $summary[] = "Personas registradas: {$total}";
            }

            if (in_array('eventos.ver', $permissions, true)) {
                $data = app(EventManagementController::class)
                    ->index(Request::create('/api/eventos', 'GET'))
                    ->getData(true);

                $total = $data['total'] ?? null;
                abort_unless(is_int($total) && $total >= 0, 503);
                $summary[] = "Eventos registrados: {$total}";
            }

            $answer = $summary
                ? 'Resumen actual de los datos consultados en SIGA: '
                    .implode('; ', $summary).'.'
                : 'No hay indicadores consolidados disponibles para tus permisos.';

            if ($academic) {
                $answer .= ' También puedes solicitar por separado el resumen de tus evaluaciones.';
            }

            $answer .= ' Este resumen incluye únicamente las consultas integradas y autorizadas.';

            return response()->json([
                'estado' => 'RESUELTA',
                'intencion' => 'RESUMEN_INSTITUCIONAL',
                'respuesta' => $answer,
                'data' => null,
            ]);
        }

        $conversation = app(\App\Actions\InstitutionalAssistantConversation::class);

        $dispatch = function (string $message) use (
            $permissions, $academic, $available, $help
        ): ?JsonResponse {
        // REC-10-R03B: respuestas institucionales ampliadas.
        $reply = static fn (
            string $intent,
            string $answer,
            ?string $route = null
        ) => response()->json([
            'estado' => 'RESUELTA',
            'intencion' => $intent,
            'respuesta' => $answer,
            'ruta' => $route,
            'data' => null,
        ]);

        $message = preg_replace(
            '/^(?:hola|buenos dias|buenas tardes|buenas noches) +/',
            '', $message
        ) ?? $message;

        $message = trim(preg_replace(
            '/^por favor +| +por favor$/', '', $message
        ) ?? $message);





        if (preg_match('/^(?:muchas )?gracias(?: por .+)?$/', $message)) {
            return $reply('CORTESIA',
                                ['Con gusto. Necesitas algo mas?',
                 'Para eso estoy. Como mas puedo ayudarte?',
                 'Ha sido un placer ayudarte.'][random_int(0, 2)]);
        }

        if (in_array($message, [
            'hola', 'buenos dias', 'buenas tardes', 'buenas noches',
            'como me puedes ayudar', 'como puedes ayudarme',
            'que puedes hacer', 'en que me puedes ayudar',
            'que sabes hacer', 'que es siga',
            'que modulos tengo disponibles'
        ], true)) {
            return $reply('ORIENTACION',
                                in_array($message, ['hola','buenos dias','buenas tardes','buenas noches'], true)
                    ? 'Hola. Estoy listo para ayudarte. Que necesitas consultar?'
                    : $help);
        }

        if (preg_match(
            '/^(?:(?:dime|quiero saber|necesito saber|me puedes decir) )?(?:cuantas personas (?:hay|tenemos|existen|estan registradas|hay registradas|tenemos registradas|tenemos en total)|(?:total|numero|cantidad) de personas(?: registradas)?)(?: en (?:siga|el sistema))?$/',
            $message
        )) {
            abort_unless(in_array('personas.ver', $permissions, true), 403);

            $result = app(PersonController::class)->index()->getData(true);
            $total = $result['meta']['total'] ?? null;
            abort_unless(is_int($total) && $total >= 0, 503);

            return $reply('TOTAL_PERSONAS',
                "Actualmente SIGA tiene {$total} personas registradas. "
                .'Puedes consultar su información en el módulo Personas.',
                '/personas');
        }

        if (preg_match(
            '/^(?:(?:dime|quiero saber|necesito saber|muestrame|me puedes decir) )?(?:(?:que|cuantos) eventos (?:hay|tenemos|existen|hay registrados|tenemos registrados|estan registrados)|eventos registrados|lista de eventos|total de eventos)(?: en (?:siga|el sistema))?$/',
            $message
        )) {
            abort_unless(in_array('eventos.ver', $permissions, true), 403);

            $result = app(EventManagementController::class)
                ->index(Request::create('/api/eventos', 'GET'))
                ->getData(true);

            $total = $result['total'] ?? null;
            $items = $result['data'] ?? null;

            abort_unless(is_int($total) && $total >= 0 && is_array($items), 503);

            $answer = "Actualmente hay {$total} eventos registrados en SIGA.";

            if ($total > 0) {
                $details = [];
                foreach (array_slice($items, 0, 3) as $item) {
                    $details[] = $item['nombre'].' — '.$item['estado'];
                }
                $answer .= ' Primeros eventos del listado: '
                    .implode('; ', $details).'.';
            }

            return $reply('CONSULTAR_EVENTOS', $answer, '/eventos/gestion');
        }

        $message = preg_replace(
            '/^(?:(?:quiero|necesito|deseo) (?:ir|acceder|entrar|abrir|consultar|ver)|puedes (?:abrir|mostrar)|llevame) (?:al modulo de |a la |al |a )?/',
            'abrir ', $message
        ) ?? $message;

        $message = match ($message) {
            'abrir el modulo de personas' => 'abrir personas',
            'abrir el modulo de usuarios' => 'abrir usuarios',
            'abrir el modulo de eventos' => 'abrir eventos',
            'abrir el modulo de credencializacion' => 'abrir credencializacion',
            'abrir organizacion academica' => 'abrir academia',
            'abrir inicio' => 'inicio',
            default => $message,
        };

        $target = match ($message) {
            'personas', 'buscar personas', 'abrir personas',
            'llevame a personas' => 'personas',

            'usuarios', 'abrir usuarios',
            'llevame a usuarios' => 'usuarios',

            'credencializacion', 'abrir credencializacion',
            'llevame a credencializacion' => 'credencializacion',

            'eventos', 'abrir eventos',
            'llevame a eventos' => 'eventos',

            'academia', 'organizacion academica',
            'abrir academia' => 'academia',

            'inicio', 'ir al inicio' => 'inicio',

            default => null,
        };

        if ($target !== null) {
            abort_unless(isset($available[$target]), 403);
            $item = $available[$target];

            return response()->json([
                'estado' => 'RESUELTA',
                'intencion' => 'NAVEGAR',
                'respuesta' => 'Puedes abrir el modulo de '.$item[0].'.',
                'ruta' => $item[1],
                'data' => null,
            ]);
        }

        if (in_array($message, [
            'hola', 'buenos dias', 'buenas tardes',
            'que puedes hacer', 'como me puedes ayudar', 'ayuda',
            'que modulos tengo disponibles',
        ], true)) {
            return response()->json([
                'estado' => 'RESUELTA',
                'intencion' => 'ORIENTACION',
                'respuesta' => $help,
                'data' => null,
            ]);
        }

            return null;
        };

        $direct = $dispatch($message);
        if ($direct !== null) return $direct;

        $intent = $interpreter->interpret($input['mensaje']);

        // Las consultas conocidas no necesitan IA.
        // El modelo solo puede seleccionar intenciones autorizadas.
        // No recibe resultados institucionales ni identificadores.
        if (
            $intent === null && $academic &&
            $request->user()?->id_persona !== null
        ) {
            $intent = app(
                \App\Actions\InstitutionalAssistantLocalClassifier::class
            )->classify($input['mensaje']);
        }

        if ($intent === null) {
            $natural = $conversation->interpret(
                $message, $input['contexto'] ?? null
            );

            if ($natural === 'resumen combinado') {
                abort_unless(
                    in_array('personas.ver', $permissions, true) &&
                    in_array('eventos.ver', $permissions, true), 403
                );

                $people = $dispatch('total de personas');
                $events = $dispatch('lista de eventos');

                abort_unless($people !== null && $events !== null, 503);

                $p = $people->getData(true);
                $e = $events->getData(true);

                return response()->json([
                    'estado' => 'RESUELTA',
                    'intencion' => 'RESUMEN_COMBINADO',
                    'respuesta' => 'He consultado ambas fuentes de SIGA. '
                        .$p['respuesta'].' '.$e['respuesta'],
                    'data' => null,
                ]);
            }

            if ($natural !== null) {
                $answer = $dispatch($natural);
                if ($answer !== null) return $answer;
            }
        }

        if ($intent === null) {
            return response()->json([
                'estado' => 'NO_RECONOCIDA',
                'intencion' => null,
                                'respuesta' => $conversation->fallback($message, $permissions),
                'data' => null,
            ]);
        }

        // Reutilizar exclusivamente el contrato academico existente.
        // La ruta mantiene los mismos permisos institucionales.
        // No utilizar identificadores enviados por el solicitante.
        abort_unless($academic && $user->id_persona !== null, 403);
        $response = $evaluations($request);

        if ($response->getStatusCode() !== 200) {
            return $response;
        }

        $payload = $response->getData(true);

        abort_unless(
            is_array($payload['data']['evaluaciones'] ?? null),
            503,
            'Consulta institucional no disponible.'
        );

        return response()->json(
            $interpreter->format($intent, $payload['data'])
        );
    }
}
