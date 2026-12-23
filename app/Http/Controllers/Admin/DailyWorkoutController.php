<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DailyWorkoutPublication;
use App\Models\DailyWorkoutTemplate;
use App\Models\DailyWorkoutVersion;
use App\Services\DailyWorkoutPublishing;
use App\Services\DailyWorkoutAiGenerator;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Validator;

class DailyWorkoutController extends Controller
{
    public function __construct(private DailyWorkoutPublishing $workouts)
    {
    }

    public function index(Request $request)
    {
        $today = $this->workouts->today();
        $filters = $request->validate([
            'month' => 'sometimes|required|date_format:Y-m',
            'date' => 'sometimes|required|date_format:Y-m-d',
            'view' => 'sometimes|required|in:month,week,list',
        ]);
        $calendarView = $filters['view'] ?? 'month';
        $channel = DailyWorkoutPublishing::TRAINING;
        $anchor = Carbon::parse($filters['date'] ?? (isset($filters['month']) ? $filters['month'].'-01' : $today), DailyWorkoutPublishing::TIMEZONE);
        $month = $anchor->format('Y-m');
        $monthStart = $anchor->copy()->startOfMonth();
        $monthEnd = $anchor->copy()->endOfMonth();
        $start = $calendarView === 'week' ? $anchor->copy()->startOfWeek(Carbon::MONDAY) : $monthStart->copy();
        $end = $calendarView === 'week' ? $anchor->copy()->endOfWeek(Carbon::SUNDAY) : $monthEnd->copy();
        if ($calendarView === 'month') {
            $start->startOfWeek(Carbon::MONDAY);
            $end->endOfWeek(Carbon::SUNDAY);
        }
        $previousDate = $calendarView === 'week' ? $anchor->copy()->subWeek() : $monthStart->copy()->subMonth();
        $nextDate = $calendarView === 'week' ? $anchor->copy()->addWeek() : $monthStart->copy()->addMonth();
        $calendarDays = [];
        if ($calendarView !== 'list') {
            for ($day = $start->copy(); $day->lte($end); $day->addDay()) {
                $calendarDays[] = $day->copy();
            }
        }
        $publications = DailyWorkoutPublication::with('version')
            ->whereBetween('slot', [$this->workouts->slot($start->toDateString(), $channel), $this->workouts->slot($end->toDateString(), $channel)])
            ->whereNull('withdrawn_at')
            ->orderBy('slot')->get();
        $activePublishedVersionIds = DailyWorkoutPublication::query()
            ->whereNull('withdrawn_at')
            ->whereNotIn('slot', ['fallback', 'g:fallback'])
            ->pluck('daily_workout_version_id');
        $templates = DailyWorkoutTemplate::with('latestVersion')
            ->whereDoesntHave('latestVersion', fn ($query) => $query->whereIn('id', $activePublishedVersionIds))
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->paginate(12)
            ->withQueryString();

        return view('admin.daily-workouts.index', [
            'month' => $month,
            'today' => $today,
            'channel' => $channel,
            'calendarView' => $calendarView,
            'calendarDate' => $anchor->toDateString(),
            'calendarStart' => $start,
            'calendarEnd' => $end,
            'calendarDays' => $calendarDays,
            'previousDate' => $previousDate->toDateString(),
            'nextDate' => $nextDate->toDateString(),
            'newRoutineDate' => max($today, $anchor->toDateString()),
            'openCreateDialog' => $request->boolean('create'),
            'templates' => $templates,
            'publications' => $publications,
            'publicationsBySlot' => $publications->groupBy('slot'),
            'unavailablePublicationIds' => $publications->reject(fn ($publication) => $publication->withdrawn_at || $this->workouts->usable($publication))->pluck('id')->all(),
        ] + $this->editorData());
    }

    public function create(Request $request)
    {
        $request->merge(['create' => true]);
        return $this->index($request);
    }

    public function edit(DailyWorkoutTemplate $dailyWorkout)
    {
        $versions = DailyWorkoutVersion::where('daily_workout_template_id', $dailyWorkout->id)->orderByDesc('revision')->get();

        return $this->editor($versions->firstOrFail()->content, $dailyWorkout, $versions);
    }

    public function duplicate(DailyWorkoutVersion $version)
    {
        $content = $version->content;
        $content['title'] = mb_substr('Copia de '.$content['title'], 0, 150);

        return $this->editor($content);
    }

    public function store(Request $request)
    {
        $calendar = $request->validate([
            'calendar_view' => 'sometimes|required|in:month,week,list',
            'calendar_date' => 'sometimes|required|date_format:Y-m-d',
        ]);
        $version = $this->workouts->save($request->user(), $request->all());

        return redirect()->route('admin.daily-workouts.preview', ['version' => $version] + $calendar)->with('status', 'Borrador guardado.');
    }

    public function generate(Request $request, DailyWorkoutAiGenerator $generator)
    {
        $data = $request->validate([
            'brief' => 'required|string|min:10|max:1000',
            'training_mode' => 'required|in:amrap,emom,for_time,rft,custom',
            'level' => 'required|in:beginner,intermediate,advanced',
            'duration_minutes' => 'required|integer|min:5|max:180',
            'cover' => 'required|in:back-squat,front-squat,clean,snatch',
            'calendar_view' => 'sometimes|required|in:month,week,list',
            'calendar_date' => 'sometimes|required|date_format:Y-m-d',
        ]);

        $draft = $generator->generate($data);
        $version = $this->workouts->save($request->user(), $draft);

        return redirect()->route('admin.daily-workouts.preview', ['version' => $version] + array_intersect_key($data, array_flip(['calendar_view', 'calendar_date'])))
            ->with('status', 'Borrador generado con IA. Revísalo y edítalo antes de publicarlo.');
    }

    public function update(Request $request, DailyWorkoutTemplate $dailyWorkout)
    {
        $version = $this->workouts->save($request->user(), $request->all(), $dailyWorkout);

        return redirect()->route('admin.daily-workouts.preview', $version)->with('status', 'Nueva versión guardada.');
    }

    public function destroy(DailyWorkoutTemplate $dailyWorkout)
    {
        $publicationReferences = DailyWorkoutVersion::where('daily_workout_template_id', $dailyWorkout->id)
            ->whereHas('publications')
            ->exists();
        if ($publicationReferences) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'draft' => 'No puedes eliminar un borrador que ya tuvo una publicación.',
            ]);
        }

        DailyWorkoutVersion::where('daily_workout_template_id', $dailyWorkout->id)->delete();
        $dailyWorkout->delete();

        return redirect()->route('admin.daily-workouts.index')
            ->with('status', 'Borrador eliminado.');
    }

    public function preview(Request $request, DailyWorkoutVersion $version)
    {
        $calendar = $request->validate([
            'calendar_view' => 'sometimes|required|in:month,week,list',
            'calendar_date' => 'sometimes|required|date_format:Y-m-d',
        ]);
        $today = $this->workouts->today();
        return view('admin.daily-workouts.preview', [
            'version' => $version,
            'workout' => $this->workouts->present($version),
            'today' => $today,
            'calendarView' => $calendar['calendar_view'] ?? 'month',
            'calendarDate' => $calendar['calendar_date'] ?? $today,
            'publicationDate' => max($today, $calendar['calendar_date'] ?? $today),
            'channel' => DailyWorkoutPublishing::TRAINING,
            'level' => DailyWorkoutPublishing::LEVELS[$version->content['level']],
        ]);
    }

    public function publish(Request $request)
    {
        $data = $request->validate([
            'version_id' => 'required|integer|exists:daily_workout_versions,id',
            'date' => 'required|date_format:Y-m-d',
            'calendar_view' => 'sometimes|required|in:month,week,list',
            'calendar_date' => 'sometimes|required|date_format:Y-m-d',
        ]);
        $channel = DailyWorkoutPublishing::TRAINING;
        $this->workouts->publish(
            $request->user(),
            DailyWorkoutVersion::findOrFail($data['version_id']),
            $data['date'],
            $channel,
        );

        return redirect()->route('admin.daily-workouts.index', [
            'channel' => $channel,
            'view' => $data['calendar_view'] ?? 'month',
            'date' => $data['date'],
        ])
            ->with('status', 'Entrenamiento programado.');
    }

    public function copy(Request $request)
    {
        $data = $request->validate([
            'source_publication_id' => 'required|integer|exists:daily_workout_publications,id',
            'date' => 'required|date_format:Y-m-d',
            'calendar_view' => 'sometimes|required|in:month,week,list',
        ]);
        $source = DailyWorkoutPublication::with('version')->findOrFail($data['source_publication_id']);
        abort_unless(!$source->withdrawn_at && !in_array($source->slot, ['fallback', 'g:fallback'], true), 409, 'La publicación ya no está disponible.');
        if ($source->slot === $data['date']) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'date' => 'Elige una fecha distinta a la publicación original.',
            ]);
        }

        $this->workouts->publish($request->user(), $source->version, $data['date']);

        return redirect()->route('admin.daily-workouts.index', [
            'view' => $data['calendar_view'] ?? 'month',
            'date' => $data['date'],
        ])->with('status', 'Entrenamiento copiado a la nueva fecha.');
    }

    public function withdraw(Request $request, string $date)
    {
        Validator::validate(['date' => $date], ['date' => 'required|date_format:Y-m-d']);
        $calendar = $request->validate([
            'calendar_view' => 'sometimes|required|in:month,week,list',
            'calendar_date' => 'sometimes|required|date_format:Y-m-d',
            'publication_id' => 'required|integer|min:1',
        ]);
        $channel = DailyWorkoutPublishing::TRAINING;
        $this->workouts->withdraw($request->user(), $date, $calendar['publication_id'], $channel);

        return redirect()->route('admin.daily-workouts.index', [
            'date' => $calendar['calendar_date'] ?? $date,
            'view' => $calendar['calendar_view'] ?? 'month',
            'channel' => $channel,
        ])
            ->with('status', 'Publicación retirada.');
    }

    private function editor(array $content = [], ?DailyWorkoutTemplate $template = null, $versions = [])
    {
        return view('admin.daily-workouts.editor', [
            'content' => $content,
            'template' => $template,
            'versions' => $versions,
        ] + $this->editorData());
    }

    private function editorData(): array
    {
        return [
            'covers' => DailyWorkoutPublishing::COVERS,
            'levels' => DailyWorkoutPublishing::LEVELS,
            'units' => \App\Models\Unit::query()->whereNull('coach_id')->where('is_active', true)
                ->orderBy('result_type')->orderBy('name')->get(['id', 'result_type', 'name', 'symbol']),
            'exercises' => $this->workouts->eligibleExercises()->get(['id', 'code', 'names'])
                ->sortBy(fn ($exercise) => $exercise->names['es'] ?? $exercise->code, SORT_NATURAL | SORT_FLAG_CASE),
        ];
    }
}
