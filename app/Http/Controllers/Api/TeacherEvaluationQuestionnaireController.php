<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

final class TeacherEvaluationQuestionnaireController extends Controller
{
    private const QUESTIONS = [
        1 => 'El docente explicó el programa y los criterios de evaluación al inicio del curso.',
        2 => 'Demuestra dominio y seguridad sobre el contenido de la materia.',
        3 => 'Relaciona los temas de la clase con situaciones de la función policial/práctica.',
        4 => 'Utiliza ejemplos claros y casos prácticos en su enseñanza.',
        5 => 'Resuelve dudas de manera clara y con actitud de respeto.',
        6 => 'Las clases son dinámicas y mantienen el interés del grupo.',
        7 => 'El material de apoyo (presentaciones, videos) facilita el aprendizaje.',
        8 => 'Promueve la participación activa de los cadetes/alumnos.',
        9 => 'Se respeta el tiempo de clase (inicia y termina a la hora acordada).',
        10 => 'Fomenta un ambiente de respeto y disciplina en el aula.',
        11 => 'Las evaluaciones parciales corresponden a los temas vistos en clase.',
        12 => 'Retroalimenta al grupo sobre el resultado de sus exámenes/trabajos.',
        13 => 'Adapta el lenguaje técnico para la correcta comprensión del grupo.',
        14 => 'Fomenta el análisis y el pensamiento crítico en la materia.',
        15 => 'Asiste regularmente y no presenta inasistencias injustificadas.',
        16 => 'Es accesible y muestra disposición para apoyar académicamente.',
        17 => 'Mantiene una apariencia y postura profesional dentro del aula.',
        18 => 'Los trabajos encargados fortalecen realmente el aprendizaje.',
        19 => 'El nivel de exigencia de la materia es el adecuado.',
        20 => 'El curso cumplió mis expectativas formativas.',
        21 => 'En general, considero que el desempeño de este docente fue excelente.',
    ];

    public function show(): JsonResponse
    {
        $questions = [];

        foreach (self::QUESTIONS as $number => $text) {
            $questions[] = [
                'numero' => $number,
                'texto' => $text,
            ];
        }

        return response()->json([
            'data' => [
                'codigo' => 'EVALUACION_DOCENTE',
                'version' => 1,
                'titulo' => 'Evaluación Docente',
                'instrucciones' =>
                    'Lea cada afirmación y seleccione una calificación del 1 al 5, '
                    .'donde 1 es Totalmente en Desacuerdo (Malo) '
                    .'y 5 es Totalmente de Acuerdo (Excelente).',
                'escala' => [
                    'minimo' => 1,
                    'maximo' => 5,
                    'etiqueta_minimo' =>
                        'Totalmente en Desacuerdo (Malo)',
                    'etiqueta_maximo' =>
                        'Totalmente de Acuerdo (Excelente)',
                ],
                'preguntas' => $questions,
                'comentarios' => [
                    'titulo' => 'Comentarios Generales',
                    'opcional' => true,
                ],
                'envio_habilitado' => false,
            ],
        ]);
    }
}