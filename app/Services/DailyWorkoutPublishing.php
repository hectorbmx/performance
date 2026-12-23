<?php

namespace App\Services;

use App\Models\DailyWorkoutPublication;
use App\Models\DailyWorkoutTemplate;
use App\Models\DailyWorkoutVersion;
use App\Models\User;
use App\Models\Unit;
use App\Models\WorkoutExercise;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class DailyWorkoutPublishing
{
    public const TIMEZONE = 'America/Mexico_City';
    public const FALLBACK = 'fallback';
    public const TRAINING = 'training';
    public const GYM = 'gym';
    public const COVERS = [
        'back-squat' => 'Sentadilla trasera', 'front-squat' => 'Sentadilla frontal',
        'clean' => 'Cargada', 'snatch' => 'Arranque',
    ];
    public const LEVELS = ['beginner' => 'Principiante', 'intermediate' => 'Intermedio', 'advanced' => 'Avanzado'];

    public function today(): string
    {
        return now(self::TIMEZONE)->toDateString();
    }

    public function eligibleExercises(): Builder
    {
        return WorkoutExercise::query()->whereNull('coach_id')->where('is_active', true)->where('review_status', 'reviewed');
    }

    public function save(User $admin, array $input, ?DailyWorkoutTemplate $template = null, ?array $availableEquipment = null): DailyWorkoutVersion
    {
        $format = $input['format'] ?? self::GYM;
        $rules = [
            'format' => ['sometimes', 'required', Rule::in([self::TRAINING, self::GYM])],
            'training_mode' => ['sometimes', 'nullable', Rule::in(['amrap', 'emom', 'for_time', 'rft', 'custom'])],
            'title' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:1500'],
            'goal' => ['required', 'string', 'max:100'],
            'cover' => ['required', Rule::in(array_keys(self::COVERS))],
            'level' => ['required', Rule::in(array_keys(self::LEVELS))],
            'duration_minutes' => ['required', 'integer', 'min:5', 'max:180'],
        ];
        $rules += $format === self::TRAINING ? [
            'sections' => ['required', 'array', 'min:1', 'max:8'],
            'sections.*' => ['required', 'array:name,body_html,score'],
            'sections.*.name' => ['required', 'string', 'max:100'],
            'sections.*.body_html' => ['required', 'string', 'max:15000'],
            'sections.*.score' => ['sometimes', 'array:enabled,result_type,unit_id,leaderboard'],
            'sections.*.score.enabled' => ['sometimes', 'boolean'],
            'sections.*.score.result_type' => ['sometimes', 'nullable', Rule::in(['time', 'weight', 'distance', 'reps', 'rounds', 'sets', 'calories', 'points', 'note'])],
            'sections.*.score.unit_id' => ['sometimes', 'nullable', 'integer'],
            'sections.*.score.leaderboard' => ['sometimes', 'boolean'],
        ] : [
            'exercises' => ['required', 'array', 'min:1', 'max:6'],
            'exercises.*' => ['required', 'array:exercise_id,sets,reps_min,reps_max,target_rir,rest_seconds,notes,score'],
            'exercises.*.exercise_id' => ['required', 'integer', 'min:1', 'distinct'],
            'exercises.*.sets' => ['required', 'integer', 'min:1', 'max:6'],
            'exercises.*.reps_min' => ['required', 'integer', 'min:1', 'max:30'],
            'exercises.*.reps_max' => ['required', 'integer', 'min:1', 'max:30', 'gte:exercises.*.reps_min'],
            'exercises.*.target_rir' => ['required', 'numeric', 'min:0', 'max:5', 'regex:/^\d(?:\.\d)?$/'],
            'exercises.*.rest_seconds' => ['required', 'integer', 'min:15', 'max:600'],
            'exercises.*.notes' => ['nullable', 'string', 'max:500'],
            'exercises.*.score' => ['sometimes', 'array:enabled,result_type,unit_id,leaderboard'],
            'exercises.*.score.enabled' => ['sometimes', 'boolean'],
            'exercises.*.score.result_type' => ['sometimes', 'nullable', Rule::in(['time', 'weight', 'distance', 'reps', 'rounds', 'sets', 'calories', 'points', 'note'])],
            'exercises.*.score.unit_id' => ['sometimes', 'nullable', 'integer'],
            'exercises.*.score.leaderboard' => ['sometimes', 'boolean'],
        ];
        $data = validator($input, $rules, ['exercises.*.reps_max.gte' => 'El máximo de repeticiones debe ser igual o mayor que el mínimo.'])->validate();
        $data['format'] = $format;
        if ($format === self::TRAINING) {
            foreach ($data['sections'] as $index => &$section) {
                $section['body_html'] = app(CrossfitMarkup::class)->clean($section['body_html']);
                if (trim(strip_tags($section['body_html'])) === '') {
                    throw ValidationException::withMessages(["sections.$index.body_html" => 'Escribe el contenido de esta sección.']);
                }
                $section['score'] = $this->normalizeScore($section['score'] ?? [], "sections.$index.score");
            }
            unset($section);
        } else {
            foreach ($data['exercises'] as $index => &$exercise) {
                $exercise['score'] = $this->normalizeScore($exercise['score'] ?? [], "exercises.$index.score");
            }
            unset($exercise);
        }
        $items = $format === self::TRAINING ? $data['sections'] : $data['exercises'];
        if (collect($items)->where('score.leaderboard', true)->count() > 1) {
            throw ValidationException::withMessages(['score' => 'Elige solo una parte para el leaderboard.']);
        }

        return DB::transaction(function () use ($admin, $data, $template, $availableEquipment) {
            $equipment = [];
            $exercises = [];
            if ($data['format'] === self::GYM) {
                $catalog = $this->eligibleExercises()->with('terms')
                    ->whereIn('id', array_column($data['exercises'], 'exercise_id'))->orderBy('id')->lockForUpdate()->get()->keyBy('id');
                foreach ($data['exercises'] as $index => $row) {
                $exercise = $catalog->get((int) $row['exercise_id']);
                if (!$exercise) {
                    throw ValidationException::withMessages(["exercises.$index.exercise_id" => 'Selecciona un ejercicio activo y publicado del catálogo de plataforma.']);
                }
                foreach ($exercise->terms->where('kind', 'equipment') as $term) {
                    if ($availableEquipment !== null && !in_array($term->code, $availableEquipment, true)) {
                        throw ValidationException::withMessages(["exercises.$index.exercise_id" => 'El ejercicio requiere equipo fuera de la selección.']);
                    }
                    $equipment[$term->code] = ['code' => $term->code, 'name' => $term->names['es'] ?? $term->code];
                }
                $exercises[] = [
                    'exercise_id' => (int) $exercise->id,
                    'name' => $exercise->names['es'] ?? $exercise->code,
                    'demo_url' => $exercise->demoGifUrl(),
                    'sets' => (int) $row['sets'],
                    'reps_min' => (int) $row['reps_min'],
                    'reps_max' => (int) $row['reps_max'],
                    'target_rir' => (float) $row['target_rir'],
                    'rest_seconds' => (int) $row['rest_seconds'],
                    'notes' => $row['notes'] ?? null,
                    'score' => $row['score'],
                ];
                }
            }

            $template = $template ? DailyWorkoutTemplate::whereKey($template->id)->lockForUpdate()->firstOrFail() : DailyWorkoutTemplate::create();
            $revision = DailyWorkoutVersion::where('daily_workout_template_id', $template->id)->max('revision') + 1;
            $content = array_replace($data, [
                'description' => $data['description'] ?? null,
                'duration_minutes' => (int) $data['duration_minutes'],
                'equipment' => array_values($equipment),
                'exercises' => $exercises,
                'sections' => $data['sections'] ?? [],
            ]);
            $template->touch();

            return DailyWorkoutVersion::create([
                'daily_workout_template_id' => $template->id, 'revision' => $revision, 'content' => $content,
                'created_by' => $admin->id, 'created_at' => now(),
            ]);
        }, 3);
    }

    private function normalizeScore(array $input, string $path): array
    {
        if (!($input['enabled'] ?? false)) {
            return ['enabled' => false];
        }
        $type = $input['result_type'] ?? null;
        if (!$type || !in_array($type, ['time', 'weight', 'distance', 'reps', 'rounds', 'sets', 'calories', 'points', 'note'], true)) {
            throw ValidationException::withMessages(["$path.result_type" => 'Selecciona un tipo de resultado.']);
        }
        $unit = null;
        if ($type !== 'note') {
            $unit = Unit::query()->whereKey($input['unit_id'] ?? 0)
                ->whereNull('coach_id')->where('is_active', true)->where('result_type', $type)->first();
            if (!$unit) {
                throw ValidationException::withMessages(["$path.unit_id" => 'Selecciona una unidad válida para este resultado.']);
            }
        }

        return [
            'enabled' => true,
            'result_type' => $type,
            'unit_id' => $unit?->id,
            'unit' => $unit?->symbol,
            'leaderboard' => $type !== 'note' && (bool) ($input['leaderboard'] ?? false),
        ];
    }

    public function slot(string $date, string $channel): string
    {
        return $channel === self::GYM ? 'g:'.$date : $date;
    }

    public function publish(User $admin, DailyWorkoutVersion $version, string $date, string $channel = self::TRAINING): void
    {
        if ($date !== self::FALLBACK && $date < $this->today()) {
            throw ValidationException::withMessages(['date' => 'Elige hoy o una fecha futura.']);
        }

        DB::transaction(function () use ($admin, $version, $date, $channel) {
            $this->assertEligible($version);
            if ($date !== self::FALLBACK && !$this->usable($this->publication($this->slot(self::FALLBACK, $channel)))) {
                throw ValidationException::withMessages(['version_id' => 'Publica primero una rutina de respaldo válida.']);
            }
            $slot = $this->slot($date, $channel);
            $existing = DailyWorkoutPublication::where('slot', $slot)
                ->where('daily_workout_version_id', $version->id)
                ->first();

            if ($existing) {
                $existing->forceFill([
                    'published_by' => $admin->id,
                    'published_at' => now(),
                    'withdrawn_at' => null,
                    'withdrawn_by' => null,
                ])->save();
            } else {
                DailyWorkoutPublication::create([
                    'slot' => $slot,
                    'daily_workout_version_id' => $version->id,
                    'published_by' => $admin->id,
                    'published_at' => now(),
                    'withdrawn_at' => null,
                    'withdrawn_by' => null,
                ]);
            }
        }, 3);
    }

    public function withdraw(User $admin, string $date, int $publicationId, string $channel = self::TRAINING): void
    {
        abort_if($date === self::FALLBACK, 422, 'El respaldo se reemplaza por otra rutina válida.');
        $publication = DailyWorkoutPublication::whereKey($publicationId)
            ->where('slot', $this->slot($date, $channel))
            ->whereNull('withdrawn_at')
            ->firstOrFail();
        $publication->forceFill([
            'withdrawn_by' => $admin->id,
            'withdrawn_at' => now(),
        ])->save();
    }

    public function publication(string $slot): ?DailyWorkoutPublication
    {
        return DailyWorkoutPublication::with('version')
            ->where('slot', $slot)
            ->whereNull('withdrawn_at')
            ->latest('id')
            ->first();
    }

    public function usable(?DailyWorkoutPublication $publication): bool
    {
        if (!$publication || $publication->withdrawn_at) {
            return false;
        }
        if (($publication->version->content['format'] ?? self::GYM) === self::TRAINING) {
            return count($publication->version->content['sections'] ?? []) > 0;
        }
        $ids = array_column($publication->version->content['exercises'] ?? [], 'exercise_id');

        return $ids && $this->eligibleExercises()->whereIn('id', $ids)->count() === count($ids);
    }

    public function daily(string $channel = self::TRAINING, ?string $date = null): array
    {
        $date ??= $this->today();
        $fallbackSlot = $this->slot(self::FALLBACK, $channel);

        return [
            'date' => $date,
            'timezone' => self::TIMEZONE,
            'data' => $this->resolve($date, $channel)->map(fn (DailyWorkoutPublication $publication) =>
                $this->present($publication->version) + [
                    'source' => $publication->slot === $fallbackSlot ? 'fallback' : 'scheduled',
                ]
            )->all(),
        ];
    }

    public function resolve(string $date, string $channel): \Illuminate\Support\Collection
    {
        $scheduled = DailyWorkoutPublication::with('version')
            ->where('slot', $this->slot($date, $channel))
            ->whereNull('withdrawn_at')
            ->orderBy('id')
            ->get()
            ->filter(fn (DailyWorkoutPublication $publication) => $this->usable($publication))
            ->values();
        if ($scheduled->isNotEmpty()) {
            return $scheduled;
        }

        $fallback = $this->publication($this->slot(self::FALLBACK, $channel));
        return $this->usable($fallback) ? collect([$fallback]) : collect();
    }

    public function present(DailyWorkoutVersion $version): array
    {
        return $version->content + [
            'version_id' => $version->id, 'revision' => $version->revision,
            'cover_url' => asset('images/daily-workouts/'.$version->content['cover'].'.jpg'),
        ];
    }

    public function archive(string $before, ?string $firstDate, int $limit): array
    {
        $items = DailyWorkoutPublication::with('version')
            ->where('slot', '>=', $firstDate ?? '0001-01-01')
            ->where('slot', '<', $before)
            ->whereNull('withdrawn_at')
            ->lazyByIdDesc(24, 'slot')
            ->filter(fn (DailyWorkoutPublication $publication) => $this->usable($publication))
            ->take($limit + 1)
            ->values()->collect();

        return [
            'data' => $items->take($limit)->map(fn (DailyWorkoutPublication $publication) => [
                'date' => $publication->slot,
                'title' => $publication->version->content['title'],
                'level' => $publication->version->content['level'],
                'duration_minutes' => $publication->version->content['duration_minutes'],
            ])->values(),
            'next_before' => $items->count() > $limit ? $items->get($limit - 1)->slot : null,
        ];
    }

    private function assertEligible(DailyWorkoutVersion $version): void
    {
        if (($version->content['format'] ?? self::GYM) === self::TRAINING) {
            abort_unless(count($version->content['sections'] ?? []) > 0, 422, 'Agrega una sección de CrossFit.');
            return;
        }
        $ids = array_column($version->content['exercises'] ?? [], 'exercise_id');
        $available = $this->eligibleExercises()->whereIn('id', $ids)->orderBy('id')->lockForUpdate()->pluck('id');
        if ($available->count() !== count($ids)) {
            throw ValidationException::withMessages(['version_id' => 'Revisa los ejercicios de esta versión. Al menos uno dejó de estar disponible.']);
        }
    }
}
