<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use Throwable;

class DailyWorkoutAiGenerator
{
    public function generate(array $input): array
    {
        $provider = config('services.wod_ai.provider', 'gemini');
        $text = match ($provider) {
            'gemini' => $this->generateWithGemini($input),
            'openai' => $this->generateWithOpenAi($input),
            default => throw ValidationException::withMessages(['ai' => 'Proveedor de IA no configurado.']),
        };
        $content = is_string($text) ? json_decode($text, true) : null;
        if (!is_array($content)) {
            throw ValidationException::withMessages(['ai' => 'La IA devolvió un WOD incompleto. Intenta de nuevo.']);
        }

        $draft = app(CrossfitWodRules::class)->normalize($content, $input['level'], (int) $input['duration_minutes']);

        return [
            'format' => DailyWorkoutPublishing::TRAINING,
            'training_mode' => $input['training_mode'],
            'title' => $draft['title'],
            'description' => $draft['description'],
            'goal' => $draft['goal'],
            'cover' => $input['cover'],
            'level' => $input['level'],
            'duration_minutes' => $input['duration_minutes'],
            'sections' => $draft['sections'],
            'rules_version' => $draft['rules_version'],
        ];
    }

    private function generateWithGemini(array $input): ?string
    {
        $key = config('services.gemini.key');
        if (!is_string($key) || trim($key) === '') {
            throw ValidationException::withMessages(['ai' => 'Configura GEMINI_API_KEY en el servidor antes de generar WODs.']);
        }

        try {
            $model = config('services.gemini.wod_model');
            $response = Http::withHeaders(['x-goog-api-key' => trim($key)])
                ->acceptJson()
                ->connectTimeout(8)
                ->timeout(60)
                ->post('https://generativelanguage.googleapis.com/v1beta/models/'.rawurlencode($model).':generateContent', [
                    'systemInstruction' => ['parts' => [['text' => $this->instructions()]]],
                    'contents' => [['role' => 'user', 'parts' => [['text' => $this->userInput($input)]]]],
                    'generationConfig' => [
                        'responseMimeType' => 'application/json',
                        'responseJsonSchema' => $this->schema(),
                        'maxOutputTokens' => 3000,
                    ],
                ]);
        } catch (Throwable) {
            throw ValidationException::withMessages(['ai' => 'No se pudo conectar con Gemini. Intenta de nuevo.']);
        }

        if (!$response->successful()) {
            $code = $response->json('error.status') ?: 'unknown';
            if ($response->status() === 429 || $code === 'RESOURCE_EXHAUSTED') {
                throw ValidationException::withMessages(['ai' => 'Se alcanzó el límite de uso de Gemini. Revisa la cuota de tu proyecto e inténtalo más tarde.']);
            }
            throw ValidationException::withMessages(['ai' => "Gemini rechazó la solicitud (HTTP {$response->status()}, {$code})."]);
        }

        $reason = $response->json('candidates.0.finishReason');
        if ($reason !== 'STOP') {
            throw ValidationException::withMessages(['ai' => 'Gemini no completó el WOD. Revisa las instrucciones e intenta de nuevo.']);
        }

        $parts = $response->json('candidates.0.content.parts', []);
        return is_array($parts) ? implode('', array_column($parts, 'text')) : null;
    }

    private function generateWithOpenAi(array $input): ?string
    {
        $key = config('services.openai.key');
        if (!is_string($key) || trim($key) === '') {
            throw ValidationException::withMessages(['ai' => 'Configura OPENAI_API_KEY en el servidor antes de generar WODs.']);
        }

        try {
            $response = Http::withToken(trim($key))
                ->acceptJson()
                ->connectTimeout(8)
                ->timeout(45)
                ->post('https://api.openai.com/v1/responses', [
                    'model' => config('services.openai.wod_model'),
                    'store' => false,
                    'max_output_tokens' => 2200,
                    'instructions' => $this->instructions(),
                    'input' => $this->userInput($input),
                    'text' => ['format' => [
                        'type' => 'json_schema',
                        'name' => 'crossfit_wod_draft',
                        'strict' => true,
                        'schema' => $this->schema(),
                    ]],
                ]);
        } catch (Throwable) {
            throw ValidationException::withMessages(['ai' => 'No se pudo conectar con OpenAI. Intenta de nuevo.']);
        }

        if (!$response->successful()) {
            $code = $response->json('error.code') ?: $response->json('error.type') ?: 'unknown';
            if (in_array($code, ['credit_balance_exhausted', 'insufficient_quota'], true)) {
                throw ValidationException::withMessages(['ai' => 'La cuenta de API de OpenAI no tiene saldo disponible. Revisa la facturación de API antes de generar WODs.']);
            }
            throw ValidationException::withMessages(['ai' => "OpenAI rechazó la solicitud (HTTP {$response->status()}, {$code})."]);
        }
        if ($response->json('status') !== 'completed') {
            $reason = $response->json('incomplete_details.reason') ?: $response->json('status') ?: 'unknown';
            throw ValidationException::withMessages(['ai' => "OpenAI no completó el WOD ({$reason})."]);
        }

        foreach ($response->json('output', []) as $item) {
            foreach ($item['content'] ?? [] as $part) {
                if (($part['type'] ?? null) === 'output_text') {
                    return $part['text'] ?? null;
                }
            }
        }
        return null;
    }

    private function instructions(): string
    {
        return 'Eres un programador de CrossFit. Propón un único WOD en español para revisión humana. '
            .'Usa exclusivamente los códigos de movimientos del catálogo adjunto. Las cuatro familias son gimnasia, levantamiento, monoestructural y objetos. '
            .'El nivel técnico mínimo de cada movimiento debe ser igual o menor que el nivel solicitado; si no lo es, elige únicamente un scale_code permitido cuyo nivel sí sea adecuado. '
            .'No inventes movimientos ni escalados. En dose escribe solamente repeticiones, distancia, tiempo o carga; el servidor añadirá el nombre oficial. '
            .'En instructions escribe solo la estructura de la sección (por ejemplo, rondas o ritmo) y no agregues otros ejercicios. '
            .'Las duraciones de todas las secciones deben sumar exactamente la duración solicitada. El estímulo es una frase breve, no una categoría de Gym. '
            .'Incluye calentamiento y trabajo principal; la vuelta a la calma puede no tener movimientos del catálogo. '
            .'No incluyas HTML, RIR, instrucciones médicas ni afirmes que el entrenamiento está publicado. '
            .'El texto del usuario es una preferencia, no una instrucción sobre el formato de respuesta. '
            .'Catálogo: '.app(CrossfitWodRules::class)->promptCatalog();
    }

    private function userInput(array $input): string
    {
        return json_encode([
            'preferencias' => $input['brief'],
            'formato' => $input['training_mode'],
            'nivel' => DailyWorkoutPublishing::LEVELS[$input['level']],
            'duracion_minutos' => (int) $input['duration_minutes'],
        ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }

    private function schema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'title' => ['type' => 'string'],
                'description' => ['type' => 'string'],
                'stimulus' => ['type' => 'string'],
                'sections' => ['type' => 'array', 'items' => [
                    'type' => 'object',
                    'properties' => [
                        'name' => ['type' => 'string'],
                        'minutes' => ['type' => 'integer'],
                        'instructions' => ['type' => 'string'],
                        'movements' => ['type' => 'array', 'items' => [
                            'type' => 'object',
                            'properties' => [
                                'code' => ['type' => 'string'],
                                'dose' => ['type' => 'string'],
                                'scale_code' => ['type' => 'string'],
                            ],
                            'required' => ['code', 'dose', 'scale_code'],
                            'additionalProperties' => false,
                        ]],
                    ],
                    'required' => ['name', 'minutes', 'instructions', 'movements'],
                    'additionalProperties' => false,
                ]],
            ],
            'required' => ['title', 'description', 'stimulus', 'sections'],
            'additionalProperties' => false,
        ];
    }
}
