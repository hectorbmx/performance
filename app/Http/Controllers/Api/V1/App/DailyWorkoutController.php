<?php

namespace App\Http\Controllers\Api\V1\App;

use App\Http\Controllers\Controller;
use App\Models\DailyWorkoutResult;
use App\Services\DailyWorkoutPublishing;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class DailyWorkoutController extends Controller
{
    public function index(DailyWorkoutPublishing $workouts): JsonResponse
    {
        return response()->json($workouts->daily())
            ->header('Cache-Control', 'private, no-store');
    }

    public function show(Request $request, int $version, DailyWorkoutPublishing $workouts): JsonResponse
    {
        [$daily, $workout] = $this->currentWorkout($version, $workouts);
        $results = DailyWorkoutResult::query()
            ->where('daily_workout_version_id', $version)
            ->where('user_app_id', $request->user()->id)
            ->whereDate('workout_date', $daily['date'])
            ->orderBy('item_index')->get()->map(fn (DailyWorkoutResult $result) => $this->presentResult($result));

        return response()->json([
            'date' => $daily['date'],
            'timezone' => $daily['timezone'],
            'workout' => $workout,
            'results' => $results,
        ])->header('Cache-Control', 'private, no-store');
    }

    public function storeResult(Request $request, int $version, DailyWorkoutPublishing $workouts): JsonResponse
    {
        [$daily, $workout] = $this->currentWorkout($version, $workouts);
        $data = $request->validate([
            'item_kind' => ['required', 'in:section,exercise'],
            'item_index' => ['required', 'integer', 'min:0', 'max:7'],
            'value' => ['required', 'string', 'max:2000'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);
        $kind = $workout['format'] === DailyWorkoutPublishing::TRAINING ? 'section' : 'exercise';
        if ($data['item_kind'] !== $kind) {
            throw ValidationException::withMessages(['item_kind' => 'Esta parte no corresponde al entrenamiento.']);
        }
        $items = $kind === 'section' ? ($workout['sections'] ?? []) : ($workout['exercises'] ?? []);
        $item = $items[$data['item_index']] ?? null;
        $score = $item['score'] ?? [];
        if (!$item || !($score['enabled'] ?? false)) {
            throw ValidationException::withMessages(['item_index' => 'Esta parte no requiere resultado.']);
        }

        $type = $score['result_type'];
        $value = trim($data['value']);
        $number = null;
        $seconds = null;
        $text = null;
        if ($type === 'time') {
            if (!preg_match('/^\d+:[0-5]\d(?::[0-5]\d)?$/', $value)) {
                throw ValidationException::withMessages(['value' => 'Escribe el tiempo como mm:ss o hh:mm:ss.']);
            }
            $parts = array_map('intval', explode(':', $value));
            $seconds = count($parts) === 2
                ? $parts[0] * 60 + $parts[1]
                : $parts[0] * 3600 + $parts[1] * 60 + $parts[2];
            if ($seconds > 4294967295) {
                throw ValidationException::withMessages(['value' => 'El tiempo es demasiado grande.']);
            }
        } elseif (in_array($type, ['reps', 'rounds', 'sets'], true)) {
            if (!preg_match('/^(0|[1-9]\d{0,8})$/', $value)) {
                throw ValidationException::withMessages(['value' => 'Escribe un entero igual o mayor que cero.']);
            }
            $number = $value;
        } elseif (in_array($type, ['weight', 'distance', 'calories', 'points'], true)) {
            $value = str_replace(',', '.', $value);
            if (!preg_match('/^\d{1,9}(?:\.\d{1,3})?$/', $value)) {
                throw ValidationException::withMessages(['value' => 'Escribe un número positivo con hasta tres decimales.']);
            }
            $number = $value;
        } elseif ($type === 'note') {
            if ($value === '') {
                throw ValidationException::withMessages(['value' => 'Escribe tu resultado.']);
            }
            $text = $value;
        } else {
            throw ValidationException::withMessages(['value' => 'Tipo de resultado no disponible.']);
        }

        $result = DailyWorkoutResult::query()->updateOrCreate([
            'daily_workout_version_id' => $version,
            'user_app_id' => $request->user()->id,
            'workout_date' => $daily['date'],
            'item_kind' => $kind,
            'item_index' => $data['item_index'],
        ], [
            'result_type' => $type,
            'value_number' => $number,
            'value_time_seconds' => $seconds,
            'value_text' => $text,
            'unit' => $score['unit'] ?? null,
            'notes' => $data['notes'] ?? null,
            'recorded_at' => now(),
        ]);

        return response()->json(['result' => $this->presentResult($result)])
            ->header('Cache-Control', 'private, no-store');
    }

    private function currentWorkout(int $version, DailyWorkoutPublishing $workouts): array
    {
        $daily = $workouts->daily();
        $workout = collect($daily['data'])->firstWhere('version_id', $version);
        abort_unless($workout, 404, 'Este entrenamiento no está publicado para hoy.');
        return [$daily, $workout];
    }

    private function presentResult(DailyWorkoutResult $result): array
    {
        return [
            'item_kind' => $result->item_kind,
            'item_index' => $result->item_index,
            'result_type' => $result->result_type,
            'value' => $result->value(),
            'unit' => $result->unit,
            'notes' => $result->notes,
            'recorded_at' => $result->recorded_at?->toISOString(),
        ];
    }
}
