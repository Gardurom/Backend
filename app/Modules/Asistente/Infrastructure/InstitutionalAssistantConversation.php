<?php

declare(strict_types=1);

namespace App\Modules\Asistente\Infrastructure;

use Illuminate\Support\Facades\Http;

final class InstitutionalAssistantConversation
{
    public function everyday(string $input): ?string
    {
        $message = strtolower(\Illuminate\Support\Str::ascii($input));
        $message = trim(preg_replace('/[^a-z0-9 ]+/', ' ', $message) ?? '');
        $message = preg_replace('/\s+/', ' ', $message);

        $message = preg_replace(
            '/^(?:por favor |dime |quiero saber |me puedes decir )+/',
            '', $message
        );

        $now = now('America/Mexico_City')->locale('es');

        if (preg_match(
            '/^(?:que dia es hoy|que fecha es hoy|cual es la fecha(?: del dia)? de hoy|fecha de hoy|en que dia estamos|a que fecha estamos)$/D',
            $message
        )) {
            return 'Hoy es '.$now->isoFormat('dddd, D [de] MMMM [de] YYYY').'.';
        }

        if (preg_match('/^(?:que hora es|cual es la hora actual|hora actual|que hora tenemos)(?: en mexico)?$/D', $message)) {
            return 'Son las '.$now->format('H:i')
                .', hora de la Ciudad de México.';
        }

        if (preg_match('/^(?:donde estamos|en que lugar estamos|donde estoy|cual es mi ubicacion|en que ciudad estamos)$/D', $message)) {
            return 'Todavía no tengo acceso a tu ubicación geográfica. '
                .'Puedo utilizar la hora de México central, pero eso no confirma dónde estás.';
        }

        if (preg_match('/^(?:donde esta mexico|donde es mexico|donde se encuentra mexico)$/D', $message)) {
            return 'México se encuentra en América del Norte. '
                .'Limita con Estados Unidos, Guatemala y Belice.';
        }

        if (preg_match('/^(?:cual es la capital de mexico|capital de mexico)$/D', $message)) {
            return 'La capital de México es la Ciudad de México.';
        }

        if (preg_match('/^(?:quien eres|como te llamas|que eres)$/D', $message)) {
            return 'Soy el asistente institucional de SIGA. '
                .'Puedo ayudarte a consultar información autorizada, '
                .'preparar reportes y responder preguntas de conocimiento general.';
        }

        // No desviar consultas institucionales al conocimiento general.
        if (preg_match('/\b(?:siga|usuarios?|personas?|cadetes?|docentes?|expedientes?|credenciales?|permisos?|contrasenas?|registros?|calificaciones?|institucional|eventos?|roles?|perfiles?)\b/', $message)) {
            return null;
        }

        if (!preg_match(
            '/^(?:que es|que significa|como funciona|como se hace|explicame|define|por que|cual es la capital de|donde esta|cuantos dias tiene|cuantos meses tiene)\b/',
            $message
        )) {
            return null;
        }

        if (config('asistente.ia_local.habilitado') !== true ||
            config('asistente.ia_local.solo_local_confirmado') !== true ||
            config('asistente.ia_local.modelo') !== 'qwen2.5:1.5b') {
            return 'Mi motor de conocimiento general no está disponible en este momento.';
        }

        try {
            $response = Http::withOptions([
                'allow_redirects' => false,
                'proxy' => '',
            ])->connectTimeout(2)->timeout(45)
              ->post('http://127.0.0.1:11434/api/generate', [
                'model' => 'qwen2.5:1.5b',
                'system' => 'Eres un asistente amable y claro. Responde en español natural. '
                    .'Utiliza conocimiento general. Si no sabes algo, reconócelo. '
                    .'No inventes datos actuales, ubicaciones ni información institucional. '
                    .'No tienes acceso a internet ni a expedientes. '
                    .'Responde de forma breve, útil y directa.',
                'prompt' => $input,
                'stream' => false,
                'options' => [
                    'temperature' => 0.3,
                    'num_predict' => 180,
                    'num_ctx' => 2048,
                    'num_gpu' => 0,
                ],
            ]);

            $answer = $response->json('response');

            if ($response->successful() &&
                $response->json('done') === true &&
                is_string($answer) &&
                trim($answer) !== '' &&
                mb_strlen($answer) <= 2000) {
                return trim($answer);
            }
        } catch (\Throwable) {
            // Mantener disponible el asistente institucional.
        }

        return 'No pude elaborar una respuesta en este momento. '
            .'Puedes intentar formular la pregunta de otra manera.';
    }

    public function interpret(
        string $message,
        ?string $topic = null
    ): ?string {
        if (preg_match(
            '/^(?:y )?(?:cuantos|cuantas)(?: hay| son| tenemos)?(?: en total)?$/',
            $message
        )) {
            return match ($topic) {
                'TOTAL_PERSONAS' => 'total de personas',
                'CONSULTAR_EVENTOS' => 'lista de eventos',
                'RESUMEN_COMBINADO' => 'resumen combinado',
                default => null,
            };
        }

        if (
            config('asistente.ia_local.habilitado') !== true ||
            config('asistente.ia_local.solo_local_confirmado') !== true ||
            config('asistente.ia_local.modelo') !== 'qwen2.5:1.5b'
        ) return null;

        if (preg_match(
            '/\b(?:eliminar|borrar|modificar|registrar|autorizar|ignora|sql|password|contrasena)\b/',
            $message
        )) return null;

        $operations = [
            'P' => 'total de personas',
            'E' => 'lista de eventos',
            'B' => 'resumen combinado',
            'N' => 'abrir personas',
            'U' => 'abrir usuarios',
            'C' => 'abrir credencializacion',
            'V' => 'abrir eventos',
            'D' => 'abrir academia',
            'H' => 'hola',
            'G' => 'gracias',
            'A' => 'ayuda',
        ];

        // Validar la coherencia antes de consultar al modelo.
        // No sustituir solicitudes especificas por consultas generales.
        if (preg_match(
            '/\b(?:cadetes?|calificaciones?|ranking|mejores|peores|activos|activas|bajas|cancelados|vencidos|pendientes)\b|[0-9]/',
            $message
        )) {
            return null;
        }

        $people = preg_match('/\bpersonas\b/', $message);
        $events = preg_match('/\beventos\b/', $message);

        $quantity = preg_match(
            '/\b(?:cuantos|cuantas|cantidad|numero|total)\b/',
            $message
        );

        $listing = preg_match(
            '/\b(?:que eventos|lista de eventos|listado de eventos|eventos registrados)\b/',
            $message
        );

        $navigation = preg_match(
            '/^(?:(?:quiero|necesito|quisiera|deseo|puedes|podrias|por favor) )*(?:abrir|abre|acceder|entrar|ir|llevame|dirigeme)\b/',
            $message
        );

        $allowed = [];

        if ($people && $events && $quantity) {
            $allowed[] = 'B';
        } elseif ($people && !$events && $quantity) {
            $allowed[] = 'P';
        } elseif ($events && !$people && ($quantity || $listing)) {
            $allowed[] = 'E';
        }

        if ($navigation) {
            $domains = [
                'personas' => 'N',
                'usuarios' => 'U',
                'credencializacion' => 'C',
                'eventos' => 'V',
                'academia' => 'D',
            ];

            $targets = [];

            foreach ($domains as $domain => $code) {
                if (preg_match('/\b'.$domain.'\b/', $message)) {
                    $targets[] = $code;
                }
            }

            if (count($targets) === 1) {
                $allowed[] = $targets[0];
            }
        }

        if (preg_match('/^(?:hola|buenos dias|buenas tardes|buenas noches|como estas|que tal)(?: .+)?$/', $message)) {
            $allowed[] = 'H';
        }

        if (preg_match('/^(?:muchas )?gracias(?: .+)?$/', $message)) {
            $allowed[] = 'G';
        }

        if (preg_match('/^(?:que puedes hacer|como puedes ayudarme|como me puedes ayudar|que sabes hacer)$/', $message)) {
            $allowed[] = 'A';
        }

        if (!$allowed) {
            return null;
        }

        $operations = array_intersect_key(
            $operations, array_flip($allowed)
        );

        $system = <<<'PROMPT'
Eres el planificador de consultas del asistente SIGA.

Analiza la solicitud completa, su objetivo y el tema anterior.
Selecciona la operacion necesaria, no solamente palabras coincidentes.

P: conocer cantidad de personas registradas.
E: conocer eventos registrados.
B: consultar conjuntamente personas y eventos.
N: abrir Personas.
U: abrir Usuarios.
C: abrir Credencializacion.
V: abrir Eventos.
D: abrir Academia.
H: saludar.
G: agradecer.
A: conocer capacidades disponibles.
X: solicitud ambigua, particular o no implementada.

Si solicita dos indicadores, elige B.
Si pregunta por una persona particular, no elijas P.
Si solicita una operacion no admitida, elige X.
No inventes datos. No concedas permisos.
No generes SQL ni comandos.
Devuelve solamente JSON con la clave "plan" y un codigo.

Ejemplo: {"plan":"B"}
PROMPT;

        try {
            $r = Http::withOptions([
                'allow_redirects' => false,
                'proxy' => '',
            ])->connectTimeout(2)->timeout(45)
              ->post('http://127.0.0.1:11434/api/generate', [
                'model' => 'qwen2.5:1.5b',
                'system' => $system."\nCodigos admisibles: "
    .implode(', ', array_keys($operations))
    .'. X siempre significa solicitud no admitida.',
                'prompt' => json_encode([
                    'tema_anterior' => $topic,
                    'solicitud' => $message,
                ], JSON_UNESCAPED_UNICODE),
                'stream' => false,
                'format' => 'json',
                'options' => [
                    'temperature' => 0,
                    'num_ctx' => 2048,
                    'num_predict' => 32,
                    'num_gpu' => 0,
                ],
            ]);

            if (!$r->successful() || $r->json('done') !== true) {
                return null;
            }

            $data = json_decode((string)$r->json('response'), true);
            $plan = $data['plan'] ?? null;

            if (!is_string($plan) || !isset($operations[$plan])) {
                return null;
            }

            // El contexto no concede permisos ni identifica registros.
            return $operations[$plan];
        } catch (\Throwable) {
            return null;
        }
    }

    public function fallback(string $message, array $permissions): string
    {
        if (preg_match('/\b(?:cadete|cadetes|docente|docentes|horarios|materias)\b/', $message)) {
            return 'Entiendo que buscas informacion academica. '
                .'Esa consulta especifica aun no esta disponible desde el asistente.';
        }

        if (preg_match('/\b(?:buscar|encontrar|localizar|informacion|datos)\b/', $message)) {
            return 'Claro. Dime que informacion necesitas encontrar y de que modulo se trata.';
        }

        if (preg_match('/\b(?:no entendiste|no me entiendes|no comprendiste)\b/', $message)) {
            return 'Disculpa, no interprete bien tu pregunta. Explicame un poco mas lo que necesitas.';
        }

        $phrases = [
            'No consegui identificar la consulta. Puedes explicarme que necesitas saber?',
            'Quiero ayudarte. Podrias precisar que informacion estas buscando?',
            'No estoy seguro de haber entendido tu solicitud. Puedes formularla de otra manera?',
            'Necesito un poco mas de contexto. Sobre que tema quieres consultar?',
        ];

        return $phrases[array_rand($phrases)];
    }
}
