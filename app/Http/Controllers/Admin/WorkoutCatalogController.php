<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Models\WorkoutExercise;
use App\Models\WorkoutTaxonomyTerm;
use App\Services\PlatformWorkoutCatalog;
use App\Services\WorkoutExerciseCatalog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
class WorkoutCatalogController extends Controller
{
    private const PAGE_SIZES = [10, 30, 50, 100];

    private const MUSCLE_GROUPS = [
        'pecho' => ['Pecho', ['pectorals']],
        'hombro' => ['Hombros', ['anterior_deltoids', 'lateral_deltoids', 'posterior_deltoids']],
        'biceps' => ['Bíceps', ['biceps']],
        'triceps' => ['Tríceps', ['triceps']],
        'antebrazo' => ['Antebrazo', ['brachioradialis']],
        'trapecio' => ['Trapecio', ['upper_trapezius']],
        'dorsal' => ['Dorsal ancho', ['latissimus_dorsi']],
        'abdomen' => ['Abdomen', ['abdominals']],
        'oblicuos' => ['Oblicuos', ['obliques']],
        'lumbar' => ['Lumbar', ['erectors']],
        'gluteo' => ['Glúteos', ['glutes']],
        'cuadriceps' => ['Cuádriceps', ['quadriceps']],
        'isquios' => ['Isquiotibiales', ['hamstrings']],
        'pantorrilla' => ['Pantorrillas', ['gastrocnemius', 'soleus']],
        'espalda-alta' => ['Espalda alta', ['upper_back']],
        'aductores' => ['Aductores', ['adductors']],
        'abductores' => ['Abductores de cadera', ['hip_abductors']],
    ];

    public function index(Request $request, PlatformWorkoutCatalog $service)
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:160'],
            'region' => ['nullable', 'string', 'max:80'],
            'status' => ['nullable', 'in:active,inactive'],
            'muscle' => ['nullable', 'string', Rule::in(array_keys(self::MUSCLE_GROUPS))],
            'per_page' => ['nullable', 'integer', Rule::in(self::PAGE_SIZES)],
        ]);
        $query = WorkoutExercise::whereNull('coach_id')->with('terms');
        if ($search = trim($filters['q'] ?? '')) {
            $query->where(function ($query) use ($search) {
                $pattern = '%'.$search.'%';
                $query->where('code', 'like', $pattern)
                    ->orWhere('names->es', 'like', $pattern)
                    ->orWhere('names->en', 'like', $pattern);
            });
        }
        if (!empty($filters['region'])) {
            $query->whereHas('terms', fn ($terms) => $terms->where('kind', 'region')->where('code', $filters['region']));
        }
        if (!empty($filters['status'])) {
            $query->where('is_active', $filters['status'] === 'active');
        }
        $muscle = self::MUSCLE_GROUPS[$filters['muscle'] ?? ''] ?? null;
        if ($muscle) {
            $query->whereHas('terms', fn ($terms) => $terms->where('kind', 'muscle')
                ->where('workout_exercise_terms.role', 'primary')->whereIn('code', $muscle[1]));
        }

        $primaryCodes = DB::table('workout_exercise_terms')
            ->join('workout_exercises', 'workout_exercises.id', '=', 'workout_exercise_terms.workout_exercise_id')
            ->join('workout_taxonomy_terms', 'workout_taxonomy_terms.id', '=', 'workout_exercise_terms.workout_taxonomy_term_id')
            ->whereNull('workout_exercises.coach_id')->where('workout_exercise_terms.role', 'primary')
            ->where('workout_taxonomy_terms.kind', 'muscle')->distinct()->pluck('workout_taxonomy_terms.code')->all();

        return view('admin.workout-catalog.index', [
            'exercises' => $query->orderBy('code')->paginate((int) ($filters['per_page'] ?? 30))->withQueryString(),
            'catalog' => $service,
            'filters' => $filters,
            'pageSizes' => self::PAGE_SIZES,
            'muscle' => $muscle,
            'muscleGroups' => self::MUSCLE_GROUPS,
            'primaryCodes' => $primaryCodes,
            'regions' => WorkoutTaxonomyTerm::where('kind', 'region')->orderBy('code')->get(),
        ]);
    }

    public function activation(Request $request, PlatformWorkoutCatalog $service)
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1', 'max:'.max(self::PAGE_SIZES)],
            'ids.*' => ['required', 'integer', 'distinct', 'min:1'],
            'is_active' => ['required', 'boolean'],
        ]);
        $count = $service->setActivation($request->user(), $data['ids'], (bool) $data['is_active']);

        return back()->with('success', "Ejercicios actualizados: {$count}.");
    }

    public function store(Request $request)
    {
        $data = $request->validateWithBag('newExercise', [
            'code' => ['required', 'string', 'max:80', 'regex:/^[a-z][a-z0-9_]*$/', Rule::unique('workout_exercises', 'code')],
            'names.es' => ['required', 'string', 'max:160'],
        ]);
        $exercise = WorkoutExercise::create([
            'code' => $data['code'],
            'names' => $data['names'],
            'coach_id' => null,
            'load_mode' => 'bodyweight',
            'fatigue' => 'moderate',
            'is_active' => false,
            'review_status' => 'pending',
        ]);

        return redirect()->route('admin.workout-catalog.edit', $exercise)
            ->with('success', 'Borrador creado. Completa la clasificación antes de publicar.');
    }

    public function demo(Request $request, WorkoutExercise $exercise)
    {
        abort_unless($exercise->demoGifUrl() && (
            ($exercise->is_active && $exercise->review_status === 'reviewed')
            || $request->user()?->hasRole('admin')
        ), 404);

        $disk = Storage::disk('local');
        abort_unless($disk->exists($exercise->demo_gif_path), 404);

        return $disk->response($exercise->demo_gif_path, null, [
            'Content-Type' => 'image/gif',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function saveDemo(Request $request, WorkoutExercise $exercise)
    {
        abort_unless($exercise->coach_id === null, 404);
        $request->validateWithBag('demo', ['gif' => ['required', 'file', 'mimes:gif', 'max:10240']]);
        try {
            $path = $request->file('gif')->store('gym-exercise-demos', 'local');
        } catch (\League\Flysystem\FilesystemException $exception) {
            report($exception);
            $path = false;
        }
        if (!$path) {
            return back()->withErrors(['gif' => 'No se pudo guardar el GIF. Vuelve a intentar.'], 'demo');
        }

        $this->replaceDemo($exercise, $path);

        return back()->with('success', 'GIF demostrativo guardado.');
    }

    public function removeDemo(WorkoutExercise $exercise)
    {
        $this->replaceDemo($exercise, null);

        return back()->with('success', 'GIF demostrativo retirado.');
    }

    private function replaceDemo(WorkoutExercise $exercise, ?string $path): void
    {
        try {
            $previous = DB::transaction(function () use ($exercise, $path) {
                $current = WorkoutExercise::whereNull('coach_id')->lockForUpdate()->findOrFail($exercise->id);
                $previous = $current->demo_gif_path;
                $current->demo_gif_path = $path;
                $current->save();

                return $previous;
            });
        } catch (\Throwable $exception) {
            if ($path) {
                Storage::disk('local')->delete($path);
            }
            throw $exception;
        }

        if ($previous && $previous !== $path) {
            Storage::disk('local')->delete($previous);
        }
    }

    public function publish(Request $request, WorkoutExercise $exercise, PlatformWorkoutCatalog $service)
    {
        $service->publishFromIndex($request, $exercise);

        return back()->with('success', 'Ejercicio activado y publicado en GYM.');
    }
    public function edit(WorkoutExercise $exercise,PlatformWorkoutCatalog $service){
        abort_unless($exercise->coach_id===null,404);
        return view('admin.workout-catalog.edit',['exercise'=>$exercise,'fingerprint'=>$service->fingerprint($exercise),
            'taxonomy'=>app(WorkoutExerciseCatalog::class)->meta(),'fields'=>PlatformWorkoutCatalog::FIELDS,
            'reviews'=>DB::table('workout_catalog_reviews')->where('workout_exercise_id',$exercise->id)->latest('id')->limit(10)->get()]);
    }
    public function update(Request $request,WorkoutExercise $exercise,PlatformWorkoutCatalog $service){
        $service->save($request,$exercise);
        return redirect()->route('admin.workout-catalog.edit',$exercise)->with('success',$request->input('action')==='publish'?'Ejercicio revisado y publicado en GYM.':'Catálogo guardado sin publicación.');
    }
}
