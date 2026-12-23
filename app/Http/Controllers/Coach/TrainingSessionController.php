<?php

namespace App\Http\Controllers\Coach;
use App\Models\TrainingSession;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Client;
use App\Models\Group;
use App\Models\Unit;
use App\Models\TrainingGoalCatalog;
use App\Models\TrainingSection;
use App\Models\GroupTrainingAssignment;
use Carbon\Carbon;
use Illuminate\Support\Facades\Storage;
use App\Models\TrainingTypeCatalog;
use App\Models\LibraryVideo;
use Illuminate\Validation\Rule;
use App\Enums\TrainingSectionResultType;
use App\Services\AppNotificationService;

class TrainingSessionController extends Controller
{
    /**
     * Display a listing of the resource.
     */
  public function index(Request $request)
{
    $coachId = auth()->id();
    $view = $request->get('view', 'calendar');

    if ($view === 'calendar') {
        
        // month: YYYY-MM (default: mes actual)
        $month = $request->get('month', now()->format('Y-m'));
        $current = Carbon::createFromFormat('Y-m-d', $month . '-01')->startOfMonth();

        // grid: inicia lunes y termina domingo (6 semanas típicas)
        $start = $current->copy()->startOfMonth()->startOfWeek(Carbon::MONDAY);
        $end   = $current->copy()->endOfMonth()->endOfWeek(Carbon::SUNDAY);

        $items = TrainingSession::query()
            ->where('coach_id', $coachId)
            ->whereBetween('scheduled_at', [$start->toDateString(), $end->toDateString()])
            ->with([
                'assignments.client:id,first_name,last_name,email',
            ])
            ->orderBy('scheduled_at')
            ->orderBy('id')
            ->get(['id','title','tag_color','scheduled_at','visibility','level','type']);

        $byDate = $items->groupBy(fn ($t) => $t->scheduled_at->format('Y-m-d'));
        $trainingIds = $items->pluck('id')->all();
        $groupAssignments = GroupTrainingAssignment::query()
            ->with('group:id,name')
            ->whereIn('training_session_id', $trainingIds)
            ->get()
            ->groupBy('training_session_id');

        $copyClients = Client::query()
            ->where('coach_id', $coachId)
            ->where('is_active', true)
            ->orderBy('first_name')
            ->orderBy('last_name')
            ->get(['id', 'first_name', 'last_name', 'email']);

        $copyGroups = Group::query()
            ->where('coach_id', $coachId)
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name']);
// dd($items->take(10)->toArray());
        // Pasamos al blade lo necesario
        return view('coach.trainings.index', [
            'view' => $view,
            'trainings' => null, // en calendar no usamos paginate
            'date' => null,
            'month' => $month,
            'currentMonth' => $current,
            'start' => $start,
            'end' => $end,
            'byDate' => $byDate,
            'groupAssignments' => $groupAssignments,
            'copyClients' => $copyClients,
            'copyGroups' => $copyGroups,
        ]);
    }

    // ---- LIST VIEW (lo que ya tenías) ----
    $date = $request->get('date');

    $query = TrainingSession::query()
        ->where('coach_id', $coachId)
        ->withCount('sections')
        ->orderBy('scheduled_at', 'desc')
        ->orderBy('id', 'desc');

    if ($date) {
        $query->whereDate('scheduled_at', $date);
    }

    $trainings = $query->paginate(15)->withQueryString();

    return view('coach.trainings.index', compact('trainings', 'view', 'date'));
}

    /**
     * Show the form for creating a new resource.
     */


public function create(Request $request)
{
    $date = $request->get('date');
    $coachId = $request->user()->id;
    $presetClient = null;
    $presetGroup = null;

    if ($request->filled('client_id')) {
        $presetClient = Client::query()
            ->where('coach_id', $coachId)
            ->where('is_active', true)
            ->findOrFail((int) $request->input('client_id'));
    }

    if ($request->filled('group_id')) {
        $presetGroup = Group::query()
            ->where('coach_id', $coachId)
            ->findOrFail((int) $request->input('group_id'));
    }

    $clients = Client::where('coach_id', auth()->id())
        ->where('is_active', 1)
        ->orderBy('first_name')
        ->get(['id','first_name','last_name','email']);


    $assignedGroups = Group::query()
        ->where('coach_id', $coachId)
        ->whereIn('id', collect(old('assigned_groups', $presetGroup ? [$presetGroup->id] : []))->map(fn ($id) => (int) $id)->all())
        ->orderBy('name')
        ->get(['id','name']);
    $types = TrainingTypeCatalog::query()
        ->where('coach_id', $coachId)
        ->where('is_active', true)
        ->orderBy('name')
        ->get(['id','name','behavior']);
         // ✅ NUEVO: Goals (catálogo) por coach
    $goals = TrainingGoalCatalog::query()
        ->where('coach_id', $coachId)
        ->where('is_active', true)
        ->orderBy('name')
        ->get(['id','name']);
    $units = Unit::query()
        ->whereNull('coach_id')                 // por ahora solo globales
        ->where('is_active', true)
        ->orderBy('result_type')
        ->orderBy('name')
        ->get(['id','result_type','name','symbol','code']);

    $libraryVideos = LibraryVideo::query()
        ->visibleForCoach($coachId)
        ->where('is_active', true)
        ->orderByDesc('id')
        ->limit(3)
        ->get(['id','name','thumbnail_url','youtube_id','training_type_catalog_id']);


return view('coach.trainings.create', compact('date','types','goals','clients','assignedGroups','units','libraryVideos','presetClient','presetGroup'));

}


    /**
     * Store a newly created resource in storage.
     */
//  public function store(Request $request)
// {
//     $coachId = auth()->id();
    
//     $data = $request->validate([
//         'title'            => ['required','string','max:150'],
//         'scheduled_at'     => ['required','date'],
//         'duration_minutes' => ['nullable','integer','min:1','max:600'],

//         'level'            => ['required','in:beginner,intermediate,advanced'],
//         'goal'             => ['required','in:strength,cardio,technique,mobility,mixed'],
//         // 'type'             => ['required','in:fitness,functional_fitness,weightlifting,home_training'],
//         'training_type_catalog_id' => ['nullable','integer'],


//         'visibility'       => ['required','in:free,assigned'],
//         'notes'            => ['nullable','string'],
//         'tag_color'        => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
//         'cover_image' => ['nullable','image','mimes:jpg,jpeg,png,webp','max:4096'],
        

//         // sections[]
//         'sections'                         => ['required','array','min:1'],
//         'sections.*.name'                  => ['required','string','max:100'],
//         'sections.*.description'           => ['nullable','string'],
//         'sections.*.video_url'             => ['nullable','url','max:255'],

//         'sections.*.accepts_results'       => ['nullable','boolean'],
//         'sections.*.result_type'           => ['nullable','string','max:30'],
//     ]);
//             if (!empty($data['training_type_catalog_id'])) {
//             $exists = \App\Models\TrainingTypeCatalog::query()
//                 ->where('id', $data['training_type_catalog_id'])
//                 ->where('coach_id', $coachId)
//                 ->exists();

//             if (!$exists) {
//                 return back()
//                     ->withErrors(['training_type_catalog_id' => 'El tipo seleccionado no es válido.'])
//                     ->withInput();
//             }
//         }


//     return DB::transaction(function () use ($data, $coachId,$request) {
//     $coverPath = null;
//         if ($request->hasFile('cover_image')) {
//             $coverPath = $request->file('cover_image')->store('training-covers', 'public');
//         }
//             $training = TrainingSession::create([
//                 'coach_id'                 => $coachId,
//                 'title'                    => $data['title'],
//                 'scheduled_at'             => $data['scheduled_at'],
//                 'duration_minutes'         => $data['duration_minutes'] ?? null,
//                 'level'                    => $data['level'],
//                 'goal'                     => $data['goal'],
//                 // 'type'                     => $data['type'],
//                 'training_type_catalog_id' => ['nullable','integer'],
//                 'training_type_catalog_id' => $data['training_type_catalog_id'] ?? null,
//                 // 'type' => $data['type'] ?? $training->type, // fallback

//                 'training_type_catalog_id' => $data['training_type_catalog_id'] ?? null,
//                 'visibility'               => $data['visibility'],
//                 'notes'                    => $data['notes'] ?? null,
//                 'tag_color'                => $data['tag_color'] ?? null,
//                 'cover_image'              => $coverPath,
//             ]);

//         // Guardar secciones con order
//         $order = 1;
//         foreach ($data['sections'] as $s) {
//             $accepts = !empty($s['accepts_results']);

//             $training->sections()->create([
//                 'order'           => $order++,
//                 'name'            => $s['name'],
//                 'description'     => $s['description'] ?? null,
//                 'video_url' => $s['video_url'] ?? null,

//                 'accepts_results' => $accepts,
//                 'result_type'     => $accepts ? ($s['result_type'] ?? null) : null,
//             ]);
//         }

//         return redirect()
//             ->route('coach.trainings.index')
//             ->with('success', 'Entrenamiento creado correctamente.');
//     });
// }
public function store(Request $request, AppNotificationService $notifications)
{
    $coachId = auth()->id();

    \Log::info('TRAINING STORE RAW', [
    'all' => $request->all(),
]);

\Log::info('TRAINING STORE INPUT NAMES', [
    'input_names' => array_keys($request->all()),
]);

    if ($request->has('sections')) {
        $sections = $request->input('sections');
        foreach ($sections as $i => $s) {
            if (isset($s['library_video_ids'])) {
                // Filtra valores nulos o vacíos y convierte a int
                $sections[$i]['library_video_ids'] = array_filter(array_map('intval', $s['library_video_ids']));
            }
        }
        $request->merge(['sections' => $sections]);
    }
    $data = $request->validate([
        'title'            => ['required','string','max:150'],
        'scheduled_at'     => ['required','date'],
        'duration_minutes' => ['nullable','integer','min:1','max:600'],
        'level'            => ['required','in:beginner,intermediate,advanced'],
        // 'goal'             => ['required','in:strength,cardio,technique,mobility,mixed'],
        'training_goal_catalog_id' => ['required','integer','exists:training_goal_catalogs,id'],
        'training_type_catalog_id' => [
            'nullable',
            'integer',
            Rule::exists('training_type_catalogs', 'id')->where(fn ($q) => $q->where('coach_id', $coachId)),
        ],


        'visibility'       => ['required','in:free,assigned'],
        'notes'            => ['nullable','string'],
        'tag_color'        => ['nullable','regex:/^#[0-9A-Fa-f]{6}$/'],
        'cover_image'      => ['nullable','image','mimes:jpg,jpeg,png,webp','max:4096'],
        'return_client_id' => ['nullable','integer'],
        'return_group_id' => ['nullable','integer'],

        // ✅ asignaciones (vienen del blade)
        'assigned_clients'   => ['nullable','array'],
        'assigned_clients.*' => ['integer'],

        'assigned_groups'    => ['nullable','array'],
        'assigned_groups.*'  => ['integer', Rule::exists('groups', 'id')->where(fn ($q) => $q->where('coach_id', $coachId))],

        // sections[]
        'sections'                         => ['required','array','min:1'],
        'sections.*.name'                  => ['required','string','max:100'],
        'sections.*.description'           => ['nullable','string'],
        'sections.*.video_url'             => ['nullable','url','max:255'],
        'sections.*.video_file'            => ['nullable','file','mimetypes:video/mp4','max:10240'],
        'sections.*.library_video_ids'     => ['nullable','array'],
        // 'sections.*.library_video_ids.*'   => ['integer','exists:library_videos,id'],
        'sections.*.library_video_ids.*' => ['nullable', 'integer', 'exists:library_videos,id'],


        // 'sections.*.accepts_results'       => ['nullable','boolean'],
        // 'sections.*.result_type'           => ['nullable','string','max:30'],
        // 'sections.*.result_type' => [
        //             'required',
        //             Rule::in(TrainingSectionResultType::values()),
        //         ],
        'sections.*.result_type' => [
            'nullable',
            Rule::in(array_merge(['none'], TrainingSectionResultType::values())),
            ],
        'sections.*.unit_id' => ['nullable','integer','exists:units,id'],
        'sections.*.lifting_blocks' => ['nullable','array'],
        'sections.*.lifting_blocks.*.id' => ['nullable','integer','exists:training_section_exercise_blocks,id'],
        'sections.*.lifting_blocks.*.exercise_catalog_id' => ['nullable','integer'],
        'sections.*.lifting_blocks.*.workout_exercise_id' => ['nullable', 'integer', Rule::exists('workout_exercises', 'id')->where(fn ($q) => $q->where('is_active', true)->where(fn ($visible) => $visible->whereNull('coach_id')->orWhere('coach_id', $request->user()->id)))],
        'sections.*.lifting_blocks.*.exercise_name' => ['required_with:sections.*.lifting_blocks','string','max:160'],
        'sections.*.lifting_blocks.*.notes' => ['nullable','string'],
        'sections.*.lifting_blocks.*.rows' => ['nullable','array'],
        'sections.*.lifting_blocks.*.rows.*.id' => ['nullable','integer','exists:training_section_lifting_rows,id'],
        'sections.*.lifting_blocks.*.rows.*.percentage' => ['nullable','numeric','min:0','max:100'],
        'sections.*.lifting_blocks.*.rows.*.reps' => ['required_with:sections.*.lifting_blocks.*.rows','integer','min:1','max:1000'],
        'sections.*.lifting_blocks.*.rows.*.sets' => ['required_with:sections.*.lifting_blocks.*.rows','integer','min:1','max:1000'],
        'sections.*.lifting_blocks.*.rows.*.rest_seconds' => ['nullable','integer','min:0','max:86400'],
        'sections.*.lifting_blocks.*.rows.*.notes' => ['nullable','string'],

    ]);
    foreach ($data['sections'] as &$s) {
    $s['library_video_ids'] = array_map('intval', $s['library_video_ids'] ?? []);
}
unset($s);
foreach (($data['sections'] ?? []) as $idx => $s) {
    $rt = $s['result_type'] ?? 'none';
    $unitId = $s['unit_id'] ?? null;

    if ($rt === 'none' && !empty($unitId)) {
        return back()
            ->withErrors(["sections.$idx.unit_id" => 'No se permite unidad si la sección es "Sin resultados".'])
            ->withInput();
    }

    // Para estos tipos, la unidad es requerida
    $requiresUnit = in_array($rt, ['weight','time','distance','reps','rounds','sets','calories','points'], true);

    if ($requiresUnit && empty($unitId)) {
        return back()
            ->withErrors(["sections.$idx.unit_id" => 'Selecciona una unidad para este tipo de resultado.'])
            ->withInput();
    }
}

    // Validar que el type catalog pertenezca al coach
    if (!empty($data['training_type_catalog_id'])) {
        $exists = \App\Models\TrainingTypeCatalog::query()
            ->where('id', $data['training_type_catalog_id'])
            ->where('coach_id', $coachId)
            ->exists();

        if (!$exists) {
            return back()
                ->withErrors(['training_type_catalog_id' => 'El tipo seleccionado no es válido.'])
                ->withInput();
        }
    }

    $returnClient = null;
    if (!empty($data['return_client_id'])) {
        $returnClient = Client::query()
            ->where('coach_id', $coachId)
            ->findOrFail((int) $data['return_client_id']);
    }

    $returnGroup = null;
    if (!empty($data['return_group_id'])) {
        $returnGroup = Group::query()
            ->where('coach_id', $coachId)
            ->findOrFail((int) $data['return_group_id']);
    }

    // ✅ regla: si es assigned debe traer al menos 1 atleta o 1 grupo
    $clientIds = $data['assigned_clients'] ?? [];
    $groupIds  = $data['assigned_groups'] ?? [];

    if ($returnGroup && (($data['visibility'] ?? null) !== 'assigned' || !in_array($returnGroup->id, array_map('intval', $groupIds), true))) {
        return back()
            ->withErrors(['assigned_groups' => 'Mantén seleccionado el grupo para crearle este entrenamiento.'])
            ->withInput();
    }

    if (($data['visibility'] ?? 'free') === 'assigned' && count($clientIds) === 0 && count($groupIds) === 0) {
        return back()
            ->withErrors(['visibility' => 'Si el entrenamiento es Asignado, debes asignar al menos 1 atleta o 1 grupo.'])
            ->withInput();
    }

    $training = DB::transaction(function () use ($data, $coachId, $request, $clientIds, $groupIds) {

        $coverPath = null;
        if ($request->hasFile('cover_image')) {
            $coverPath = $request->file('cover_image')->store('training-covers', 'public');
        }

        $training = TrainingSession::create([
            'coach_id'                 => $coachId,
            'title'                    => $data['title'],
            'scheduled_at'             => $data['scheduled_at'],
            'duration_minutes'         => $data['duration_minutes'] ?? null,
            'level'                    => $data['level'],
            'training_goal_catalog_id' => $data['training_goal_catalog_id'],
            'training_type_catalog_id' => $data['training_type_catalog_id'] ?? null,
            'visibility'               => $data['visibility'],
            'notes'                    => $data['notes'] ?? null,
            'tag_color'                => $data['tag_color'] ?? null,
            'cover_image'              => $coverPath,
        ]);

        // Secciones
$order = 1;
foreach ($data['sections'] as $idx => $s) {

    $rt = $s['result_type'] ?? null;
    $unitId = $s['unit_id'] ?? null;

    // "none" => sin resultados
    $accepts = !empty($rt) && $rt !== 'none';

    $videoPath = null;
    if ($request->hasFile("sections.$idx.video_file")) {
        $videoPath = $request->file("sections.$idx.video_file")
            ->store("training-section-videos/coach-{$coachId}", 'public');
    }

    // $training->sections()->create([
    //     'order'           => $order++,
    //     'name'            => $s['name'],
    //     'description'     => $s['description'] ?? null,
    //     'video_url'       => $videoPath ? null : ($s['video_url'] ?? null),
    //     'video_path'      => $videoPath,
    //     'accepts_results' => $accepts ? 1 : 0,
    //     'result_type'     => $accepts ? $rt : null,
    //     'unit_id' => $accepts ? $unitId : null,
    // ]);
    $section = $training->sections()->create([
    'order'           => $order++,
    'name'            => $s['name'],
    'description'     => $s['description'] ?? null,
    'video_url'       => $videoPath ? null : ($s['video_url'] ?? null),
    'video_path'      => $videoPath,
    'accepts_results' => $accepts ? 1 : 0,
    'result_type'     => $accepts ? $rt : null,
    'unit_id'         => $accepts ? $unitId : null,
]);

// ✅ Attach videos de biblioteca (si vienen)
$ids = array_values(array_unique($s['library_video_ids'] ?? []));

if (!empty($ids)) {
    // (Opcional recomendado) autorizar que sean globales o del coach
    $allowed = \App\Models\LibraryVideo::query()
        ->whereIn('id', $ids)
        ->where('is_active', 1)
        ->where(function ($q) use ($coachId) {
            $q->whereNull('coach_id')->orWhere('coach_id', $coachId);
        })
        ->pluck('id')
        ->all();

    // order incremental dentro de la sección
    $pivot = [];
    $o = 1;
    foreach ($allowed as $vid) {
        $pivot[$vid] = ['order' => $o++]; // notes opcional si luego lo usas
    }

    $section->libraryVideos()->syncWithoutDetaching($pivot);
}

$this->syncLiftingBlocks($section, $s['lifting_blocks'] ?? null);

}


        // ✅ Asignaciones (ESTO era lo que ya no existía)
       // ✅ Asignaciones (según tu modelo real)
if ($training->visibility === 'assigned') {

    // Clientes
    foreach (array_unique($clientIds) as $clientId) {
        $training->assignments()->create([
            'client_id'     => $clientId,
            'scheduled_for' => $training->scheduled_at, // ✅
            'status'        => 'scheduled',             // ✅ recomendado
        ]);
    }

    // Grupos -> OJO: es otra tabla
    foreach (array_unique($groupIds) as $groupId) {
        \App\Models\GroupTrainingAssignment::create([
            'group_id'           => $groupId,
            'training_session_id'=> $training->id,
            'scheduled_for'      => $training->scheduled_at, // ✅
            'notes'              => null,
        ]);
    }

} else {
    $training->assignments()->delete();
    \App\Models\GroupTrainingAssignment::where('training_session_id', $training->id)->delete();
}
        return $training;
    });

    $notifications->notifyTrainingCreated($training, $coachId, $clientIds, $groupIds);

    $draftRevision = $request->input('browser_draft_revision');
    if (is_string($draftRevision) && preg_match('/\A[a-f0-9]{32}\z/', $draftRevision)) {
        $request->session()->flash('saved_training_browser_draft', [
            'key' => $returnGroup
                ? 'coach-training-draft:v1:'.$coachId.':group-'.$returnGroup->id
                : 'coach-training-draft:v1:'.$coachId.':'.($returnClient?->id ?? 0),
            'revision' => $draftRevision,
        ]);
    }

    if ($returnClient) {
        return redirect()
            ->route('coach.clients.trainings.index', [
                'client' => $returnClient->id,
                'view' => 'calendar',
                'month' => Carbon::parse($training->scheduled_at)->format('Y-m'),
            ])
            ->with('success', 'Entrenamiento creado correctamente.');
    }

    if ($returnGroup) {
        return redirect()
            ->route('coach.groups.show', [
                'group' => $returnGroup->id,
                'month' => Carbon::parse($training->scheduled_at)->format('Y-m'),
            ])
            ->with('success', 'Entrenamiento creado y asignado al grupo.');
    }

    return redirect()
        ->route('coach.trainings.index')
        ->with('success', 'Entrenamiento creado correctamente.');
}


// public function edit(TrainingSession $training)
//         {
//             if ($training->coach_id !== auth()->id()) {
//                 abort(403);
//             }

//             $training->load(['sections' => fn($q) => $q->orderBy('order')]);

//             $clients = Client::where('coach_id', auth()->id())
//                 ->where('is_active', 1)
//                 ->orderBy('first_name')
//                 ->get(['id','first_name','last_name','email']);

//             $assignedClientIds = $training->assignedClients()->pluck('clients.id')->all();

//             $assignedGroupIds = GroupTrainingAssignment::where('training_session_id', $training->id)
//                 ->pluck('group_id')
//                 ->all();

//             $assignedGroups = \App\Models\Group::where('coach_id', auth()->id())
//                 ->whereIn('id', $assignedGroupIds)
//                 ->orderBy('name')
//                 ->get(['id','name']);

//             // ✅ NUEVO: tipos del coach
//             $types = TrainingTypeCatalog::query()
//                 ->where('coach_id', auth()->id())
//                 ->where('is_active', true)
//                 ->orderBy('name')
//                 ->get(['id','name']);
//             $goals = TrainingGoalCatalog::query()
//                 ->where('coach_id', auth()->id())
//                 ->where('is_active', true)
//                 ->orderBy('name')
//                 ->get(['id','name']);
//             $units = Unit::query()
//                 ->whereNull('coach_id')                 // por ahora solo globales
//                 ->where('is_active', true)
//                 ->orderBy('result_type')
//                 ->orderBy('name')
//                 ->get(['id','result_type','name','symbol','code']);

//             return view('coach.trainings.edit', compact(
//                 'training',
//                 'clients',
//                 'assignedClientIds',
//                 'assignedGroups',
//                 'goals',
//                 'types', // ✅ NUEVO
//                 'units'
//             ));
//         }

public function edit(TrainingSession $training)
{
    if ($training->coach_id !== auth()->id()) {
        abort(403);
    }

    $coachId = auth()->id();
    $libraryVideos = \App\Models\LibraryVideo::query()
    ->where('coach_id', $coachId)
    ->where('is_active', true)
    ->orderBy('name')
    ->get(['id','name','youtube_url','youtube_id','thumbnail_url','training_type_catalog_id']);

    // ✅ Secciones + videos de biblioteca ya guardados (ordenados por pivot.order)
    $training->load([
        'sections' => function ($q) {
            $q->orderBy('order')
              ->with(['libraryVideos' => function ($qq) {
                  $qq->select([
                      'library_videos.id',
                      'library_videos.coach_id',
                      'library_videos.name',
                      'library_videos.youtube_url',
                      'library_videos.youtube_id',
                      'library_videos.thumbnail_url',
                      'library_videos.training_type_catalog_id',
                      'library_videos.is_active',
                  ]);
                  // el orderBy del pivot ya lo tienes en la relación ->orderBy(...)
              }, 'liftingBlocks.rows']);
        },
    ]);

    $clients = Client::where('coach_id', $coachId)
        ->where('is_active', 1)
        ->orderBy('first_name')
        ->get(['id','first_name','last_name','email']);

    $assignedClientIds = $training->assignedClients()->pluck('clients.id')->all();

    $assignedGroupIds = GroupTrainingAssignment::where('training_session_id', $training->id)
        ->pluck('group_id')
        ->all();

    $assignedGroups = \App\Models\Group::where('coach_id', $coachId)
        ->whereIn('id', $assignedGroupIds)
        ->orderBy('name')
        ->get(['id','name']);

    $types = TrainingTypeCatalog::query()
        ->where('coach_id', $coachId)
        ->where('is_active', true)
        ->orderBy('name')
        ->get(['id','name','behavior']);

    $goals = TrainingGoalCatalog::query()
        ->where('coach_id', $coachId)
        ->where('is_active', true)
        ->orderBy('name')
        ->get(['id','name']);

    $units = Unit::query()
        ->whereNull('coach_id')
        ->where('is_active', true)
        ->orderBy('result_type')
        ->orderBy('name')
        ->get(['id','result_type','name','symbol','code']);

   $libraryVideos = $libraryVideos->map(function ($video) {
    return [
        'id' => $video->id,
        'name' => $video->name,
        'youtube_url' => $video->youtube_url,
        'youtube_id' => $video->youtube_id,
        'thumbnail_url' => $video->thumbnail_url,
        'training_type_catalog_id' => $video->training_type_catalog_id,
    ];
})->values();

    // ✅ Mapa para hidratar pills por sección desde JS (si lo necesitas)
    $preselectedLibraryBySection = $training->sections
        ->mapWithKeys(function ($section) {
            return [
                (string) $section->id => $section->libraryVideos->map(function ($v) {
                    return [
                        'id'            => $v->id,
                        'name'          => $v->name,
                        'thumbnail_url' => $v->thumbnail_url,
                        'youtube_id'    => $v->youtube_id,
                        'youtube_url'   => $v->youtube_url,
                        // pivot disponible si quieres mostrar orden/notes:
                        'order'         => $v->pivot->order ?? null,
                        'notes'         => $v->pivot->notes ?? null,
                    ];
                })->values()->all()
            ];
        });

    return view('coach.trainings.edit', compact(
        'training',
        'clients',
        'assignedClientIds',
        'assignedGroups',
        'goals',
        'types',
        'units',
        'libraryVideos',
        'preselectedLibraryBySection'
    ));
}
public function update(Request $request, TrainingSession $training)
{
    abort_unless($training->coach_id === auth()->id(), 403);

    $coachId = auth()->id();

    $data = $request->validate([
        'title'            => ['required','string','max:150'],
        'scheduled_at'     => ['required','date'],
        'duration_minutes' => ['nullable','integer','min:1','max:600'],
        'level'      => ['required','in:beginner,intermediate,advanced'],
        // 'goal'       => ['required','in:strength,cardio,technique,mobility,mixed'],
        'training_goal_catalog_id' => ['required','integer','exists:training_goal_catalogs,id'],
        'training_type_catalog_id' => [
            'nullable',
            'integer',
            Rule::exists('training_type_catalogs', 'id')->where(fn ($q) => $q->where('coach_id', $coachId)),
        ],

        'visibility' => ['required','in:free,assigned'],
        'notes'      => ['nullable','string'],
        'tag_color'  => ['nullable','regex:/^#[0-9A-Fa-f]{6}$/'],
        'cover_image' => ['nullable','image','mimes:jpg,jpeg,png,webp','max:5120'],
        // --- SECCIONES ---
        'sections'                   => ['required','array','min:1'],
        'sections.*.id'              => ['nullable','integer'],
        'sections.*.name'            => ['required','string','max:100'],
        'sections.*.description'     => ['nullable','string'],
        'sections.*.video_url'       => ['nullable','url','max:255'],
        'sections.*.video_file'      => ['nullable','file','mimetypes:video/mp4','max:10240'],
        'sections.*.library_video_ids'   => ['nullable','array'],
        'sections.*.library_video_ids.*' => ['integer','exists:library_videos,id'],
        // 'sections.*.accepts_results' => ['nullable','boolean'],
        // 'sections.*.result_type'     => ['nullable','string','max:30'],
         'sections.*.result_type' => [
            'required',
            Rule::in(array_merge(['none'], TrainingSectionResultType::values())),
        ],
        'sections.*.unit_id' => ['nullable','integer','exists:units,id'],
        'sections.*.lifting_blocks' => ['nullable','array'],
        'sections.*.lifting_blocks.*.id' => ['nullable','integer','exists:training_section_exercise_blocks,id'],
        'sections.*.lifting_blocks.*.exercise_catalog_id' => ['nullable','integer'],
        'sections.*.lifting_blocks.*.workout_exercise_id' => ['nullable', 'integer', Rule::exists('workout_exercises', 'id')->where(fn ($q) => $q->where('is_active', true)->where(fn ($visible) => $visible->whereNull('coach_id')->orWhere('coach_id', $request->user()->id)))],
        'sections.*.lifting_blocks.*.exercise_name' => ['required_with:sections.*.lifting_blocks','string','max:160'],
        'sections.*.lifting_blocks.*.notes' => ['nullable','string'],
        'sections.*.lifting_blocks.*.rows' => ['nullable','array'],
        'sections.*.lifting_blocks.*.rows.*.id' => ['nullable','integer','exists:training_section_lifting_rows,id'],
        'sections.*.lifting_blocks.*.rows.*.percentage' => ['nullable','numeric','min:0','max:100'],
        'sections.*.lifting_blocks.*.rows.*.reps' => ['required_with:sections.*.lifting_blocks.*.rows','integer','min:1','max:1000'],
        'sections.*.lifting_blocks.*.rows.*.sets' => ['required_with:sections.*.lifting_blocks.*.rows','integer','min:1','max:1000'],
        'sections.*.lifting_blocks.*.rows.*.rest_seconds' => ['nullable','integer','min:0','max:86400'],
        'sections.*.lifting_blocks.*.rows.*.notes' => ['nullable','string'],
                
        'video_url' => ['nullable','url','max:255'],
        // --- ASIGNACIONES ---
        'assigned_clients'   => ['nullable','array'],
        'assigned_clients.*' => ['integer'],
        'assigned_groups'    => ['nullable','array'],
        'assigned_groups.*'  => ['integer','exists:groups,id'],
    ]);
    foreach (($data['sections'] ?? []) as $idx => $s) {
        $rt = $s['result_type'] ?? 'none';
        $unitId = $s['unit_id'] ?? null;

        if ($rt === 'none' && !empty($unitId)) {
            return back()
                ->withErrors(["sections.$idx.unit_id" => 'No se permite unidad si la sección es "Sin resultados".'])
                ->withInput();
        }

        // Para estos tipos, la unidad es requerida
        $requiresUnit = in_array($rt, ['weight','time','distance','reps','rounds','sets','calories','points'], true);

        if ($requiresUnit && empty($unitId)) {
            return back()
                ->withErrors(["sections.$idx.unit_id" => 'Selecciona una unidad para este tipo de resultado.'])
                ->withInput();
        }
    }


    $visibility = $data['visibility'];

    // Si es ASSIGNED, exige al menos 1 asignación
    if ($visibility === 'assigned') {
        $hasClients = !empty($request->input('assigned_clients', []));
        $hasGroups  = !empty($request->input('assigned_groups', []));

        if (!$hasClients && !$hasGroups) {
            return back()
                ->withErrors(['assigned_clients' => 'Debes seleccionar al menos 1 atleta o 1 grupo si el entrenamiento es "Asignado".'])
                ->withInput();
        }
    }

    DB::transaction(function () use ($training, $data, $request, $visibility, $coachId) {
    $scheduledFor = \Carbon\Carbon::parse($data['scheduled_at'])->toDateString();

        // Cover image
        if ($request->hasFile('cover_image')) {
            $path = $request->file('cover_image')->store('training-covers', 'public');

            if (!empty($training->cover_image)) {
                Storage::disk('public')->delete($training->cover_image);
            }

            $data['cover_image'] = $path;
        }

        // 1) Cabecera
        $training->update([
            'title'                    => $data['title'],
            'scheduled_at'             => $data['scheduled_at'],
            'duration_minutes'         => $data['duration_minutes'] ?? null,
            'level'                    => $data['level'],
            'training_goal_catalog_id' => $data['training_goal_catalog_id'],
            'training_type_catalog_id' => $data['training_type_catalog_id'] ?? null,
            // 'type' legacy: no lo tocamos si no viene en el request
            'visibility'               => $data['visibility'],
            'notes'                    => $data['notes'] ?? null,
            'tag_color'                => $data['tag_color'] ?? null,
            ...(isset($data['cover_image']) ? ['cover_image' => $data['cover_image']] : []),
        ]);

        // 2) Asignaciones (regla definitiva)
        if ($visibility === 'free') {
            // limpiar SIEMPRE
            $training->assignedClients()->sync([]);
            GroupTrainingAssignment::where('training_session_id', $training->id)->delete();
        } else {
            // = assigned: sync clients
            $selectedClientIds = $request->input('assigned_clients', []);

            $selectedClientIds = \App\Models\Client::where('coach_id', $coachId)
                ->whereIn('id', $selectedClientIds)
                ->pluck('id')
                ->all();

            // sync groups via group_training_assignments
            $rawGroupIds = $request->input('assigned_groups', []);

            $groupIds = \App\Models\Group::where('coach_id', $coachId)
                ->whereIn('id', $rawGroupIds)
                ->pluck('id')
                ->all();

            $training->assignedClients()->sync(
                    collect($selectedClientIds)->mapWithKeys(fn($id) => [
                        $id => [
                            'status'        => 'scheduled',
                            'scheduled_for' => $scheduledFor,
                        ]
                    ])->all()
                );

            $existingGroupIds = GroupTrainingAssignment::where('training_session_id', $training->id)
                ->pluck('group_id')
                ->all();

            $toDeleteGroups = array_values(array_diff($existingGroupIds, $groupIds));
            if (!empty($toDeleteGroups)) {
                GroupTrainingAssignment::where('training_session_id', $training->id)
                    ->whereIn('group_id', $toDeleteGroups)
                    ->delete();
            }

            $toCreateGroups = array_values(array_diff($groupIds, $existingGroupIds));
            foreach ($toCreateGroups as $gid) {
                GroupTrainingAssignment::create([
                    'group_id'            => $gid,
                    'training_session_id' => $training->id,
                    'scheduled_for'       => $scheduledFor,
                    'notes'               => null,
                ]);
            }

            // Si cambió la fecha: actualizar todos
            GroupTrainingAssignment::where('training_session_id', $training->id)
                ->update(['scheduled_for' => $scheduledFor]);
        }

        // 3) Secciones: eliminar quitadas
        $existingIds = $training->sections()->pluck('id')->all();
        $sentIds     = collect($data['sections'])->pluck('id')->filter()->all();

        $toDelete = array_diff($existingIds, $sentIds);
        if (!empty($toDelete)) {
            $sectionsToDelete = \App\Models\TrainingSection::whereIn('id', $toDelete)->get();
            foreach ($sectionsToDelete as $sectionToDelete) {
                if (!empty($sectionToDelete->video_path)) {
                    Storage::disk('public')->delete($sectionToDelete->video_path);
                }
            }
            \App\Models\TrainingSection::whereIn('id', $toDelete)->delete();
        }

        // 4) Secciones: crear/actualizar (manteniendo orden)
        $order = 1;
        foreach ($data['sections'] as $idx => $s) {

            $rt = $s['result_type'] ?? null;
            $unitId = $s['unit_id'] ?? null;

            // $accepts = !empty($s['accepts_results']);
            $accepts = ($rt !== 'none');

            $existingSection = null;
            if (!empty($s['id'])) {
                $existingSection = \App\Models\TrainingSection::query()
                    ->where('id', $s['id'])
                    ->where('training_session_id', $training->id)
                    ->first();
            }

            $videoPath = $existingSection?->video_path;
            $videoUrl = $s['video_url'] ?? null;

            if ($request->hasFile("sections.$idx.video_file")) {
                $videoPath = $request->file("sections.$idx.video_file")
                    ->store("training-section-videos/coach-{$coachId}", 'public');
                $videoUrl = null;

                if (!empty($existingSection?->video_path)) {
                    Storage::disk('public')->delete($existingSection->video_path);
                }
            }

            $payload = [
                'order'           => $order++,
                'name'            => $s['name'],
                'description'     => $s['description'] ?? null,
                'video_url'       => $videoPath ? null : $videoUrl,
                'video_path'      => $videoPath,
                'accepts_results' => $accepts ? 1 : 0,
                'result_type'     => $accepts ? $rt : null,
                'unit_id'         => $accepts ? $unitId : null,
            ];

            $section = $existingSection;
            if ($section) {
                $section->update($payload);
            } else {
                $section = $training->sections()->create($payload);
            }

            $libraryVideoIds = collect($s['library_video_ids'] ?? [])->map(fn($id) => (int) $id)->filter()->unique()->values();

            $allowedLibraryVideoIds = LibraryVideo::query()
                ->visibleForCoach($coachId)
                ->where('is_active', 1)
                ->whereIn('id', $libraryVideoIds)
                ->pluck('id')
                ->all();

            $syncPayload = collect($allowedLibraryVideoIds)
                ->values()
                ->mapWithKeys(fn ($videoId, $order) => [$videoId => ['order' => $order + 1]])
                ->all();

            $section->libraryVideos()->sync($syncPayload);

            $this->syncLiftingBlocks($section, $s['lifting_blocks'] ?? null);
        }
    });

    // Mensaje distinto si quedó FREE (opcional)
    $msg = ($data['visibility'] === 'free')
        ? 'Entrenamiento actualizado. Se cambió a "Libre" y se eliminaron las asignaciones.'
        : 'Entrenamiento actualizado correctamente.';

    return redirect()
        ->route('coach.trainings.index')
        ->with('success', $msg);
}



private function syncLiftingBlocks(TrainingSection $section, ?array $blocks): void
{
    if ($blocks === null) {
        return;
    }

    $existingBlockIds = $section->liftingBlocks()->pluck('id')->all();
    $sentBlockIds = collect($blocks)->pluck('id')->filter()->map(fn ($id) => (int) $id)->all();
    $blockIdsToDelete = array_diff($existingBlockIds, $sentBlockIds);

    if (!empty($blockIdsToDelete)) {
        $section->liftingBlocks()->whereIn('id', $blockIdsToDelete)->delete();
    }

    foreach (array_values($blocks) as $blockIndex => $blockData) {
        $block = null;

        if (!empty($blockData['id'])) {
            $block = $section->liftingBlocks()
                ->where('id', (int) $blockData['id'])
                ->first();
        }

        $payload = [
            'exercise_catalog_id' => $blockData['exercise_catalog_id'] ?? null,
            'workout_exercise_id' => array_key_exists('workout_exercise_id', $blockData) ? $blockData['workout_exercise_id'] : $block?->workout_exercise_id,
            'exercise_name' => $blockData['exercise_name'],
            'notes' => $blockData['notes'] ?? null,
            'order' => $blockIndex + 1,
        ];

        if ($block) {
            $block->update($payload);
        } else {
            $block = $section->liftingBlocks()->create($payload);
        }

        $this->syncLiftingRows($block, $blockData['rows'] ?? []);
    }
}

private function syncLiftingRows(\App\Models\TrainingSectionExerciseBlock $block, array $rows): void
{
    $existingRowIds = $block->rows()->pluck('id')->all();
    $sentRowIds = collect($rows)->pluck('id')->filter()->map(fn ($id) => (int) $id)->all();
    $rowIdsToDelete = array_diff($existingRowIds, $sentRowIds);

    if (!empty($rowIdsToDelete)) {
        $block->rows()->whereIn('id', $rowIdsToDelete)->delete();
    }

    foreach (array_values($rows) as $rowIndex => $rowData) {
        $row = null;

        if (!empty($rowData['id'])) {
            $row = $block->rows()
                ->where('id', (int) $rowData['id'])
                ->first();
        }

        $payload = [
            'percentage' => $rowData['percentage'] ?? null,
            'reps' => $rowData['reps'],
            'sets' => $rowData['sets'],
            'rest_seconds' => $rowData['rest_seconds'] ?? null,
            'notes' => $rowData['notes'] ?? null,
            'order' => $rowIndex + 1,
        ];

        if ($row) {
            $row->update($payload);
        } else {
            $block->rows()->create($payload);
        }
    }
}


public function copy(Request $request, TrainingSession $training, AppNotificationService $notifications)
{
    abort_unless($training->coach_id === auth()->id(), 403);

    $data = $request->validate([
        'scheduled_at' => ['required', 'date'],
        'title' => ['required', 'string', 'max:255'],
        'tag_color' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
        'assigned_clients' => ['nullable', 'array'],
        'assigned_clients.*' => ['integer'],
        'assigned_groups' => ['nullable', 'array'],
        'assigned_groups.*' => ['integer'],
        'return_client_id' => ['nullable', 'integer'],
    ]);

    $targetDate = Carbon::parse($data['scheduled_at'])->toDateString();
    $clientIds = collect($data['assigned_clients'] ?? [])
        ->map(fn ($id) => (int) $id)
        ->unique()
        ->values();
    $groupIds = collect($data['assigned_groups'] ?? [])
        ->map(fn ($id) => (int) $id)
        ->unique()
        ->values();

    $validClientIds = Client::query()
        ->where('coach_id', $training->coach_id)
        ->whereIn('id', $clientIds)
        ->pluck('id')
        ->all();

    $validGroupIds = Group::query()
        ->where('coach_id', $training->coach_id)
        ->whereIn('id', $groupIds)
        ->pluck('id')
        ->all();
    $returnClient = null;

    if (!empty($data['return_client_id'])) {
        $returnClient = Client::query()
            ->where('coach_id', $training->coach_id)
            ->find((int) $data['return_client_id']);
    }

    if ($training->visibility === 'assigned' && empty($validClientIds) && empty($validGroupIds)) {
        return back()
            ->withErrors(['assigned_clients' => 'Debes seleccionar al menos 1 atleta o 1 grupo para copiar un entrenamiento asignado.'])
            ->withInput();
    }

    $training->load([
        'sections.libraryVideos',
        'sections.liftingBlocks.rows',
        'assignments',
    ]);

    $newTraining = DB::transaction(function () use ($training, $targetDate, $data, $validClientIds, $validGroupIds) {
        $newTraining = TrainingSession::create([
            'coach_id' => $training->coach_id,
            'title' => $data['title'],
            'scheduled_at' => $targetDate,
            'duration_minutes' => $training->duration_minutes,
            'level' => $training->level,
            'goal' => $training->goal,
            'training_goal_catalog_id' => $training->training_goal_catalog_id,
            'type' => $training->type,
            'training_type_catalog_id' => $training->training_type_catalog_id,
            'visibility' => $training->visibility,
            'notes' => $training->notes,
            'tag_color' => $data['tag_color'] ?? null,
            'cover_image' => $training->cover_image,
        ]);

        foreach ($training->sections as $section) {
            $newSection = $newTraining->sections()->create([
                'order' => $section->order,
                'name' => $section->name,
                'description' => $section->description,
                'video_url' => $section->video_url,
                'video_path' => $section->video_path,
                'accepts_results' => $section->accepts_results,
                'result_type' => $section->result_type,
                'unit_id' => $section->unit_id,
            ]);

            $libraryPivot = $section->libraryVideos
                ->mapWithKeys(fn ($video) => [
                    $video->id => [
                        'order' => $video->pivot->order,
                        'notes' => $video->pivot->notes,
                    ],
                ])
                ->all();

            if (!empty($libraryPivot)) {
                $newSection->libraryVideos()->sync($libraryPivot);
            }

            foreach ($section->liftingBlocks as $block) {
                $newBlock = $newSection->liftingBlocks()->create([
                    'exercise_catalog_id' => $block->exercise_catalog_id,
                    'workout_exercise_id' => $block->workout_exercise_id,
                    'exercise_name' => $block->exercise_name,
                    'notes' => $block->notes,
                    'order' => $block->order,
                ]);

                foreach ($block->rows as $row) {
                    $newBlock->rows()->create([
                        'percentage' => $row->percentage,
                        'reps' => $row->reps,
                        'sets' => $row->sets,
                        'rest_seconds' => $row->rest_seconds,
                        'notes' => $row->notes,
                        'order' => $row->order,
                    ]);
                }
            }
        }

        if ($training->visibility === 'assigned') {
            foreach ($validClientIds as $clientId) {
                $newTraining->assignments()->create([
                    'client_id' => $clientId,
                    'scheduled_for' => $targetDate,
                    'status' => 'scheduled',
                ]);
            }

            foreach ($validGroupIds as $groupId) {
                GroupTrainingAssignment::create([
                    'group_id' => $groupId,
                    'training_session_id' => $newTraining->id,
                    'scheduled_for' => $targetDate,
                ]);
            }
        }

        return $newTraining;
    });

    $notifications->notifyTrainingCreated(
        $newTraining,
        (int) $training->coach_id,
        $validClientIds,
        $validGroupIds
    );

    $redirectRoute = $returnClient
        ? route('coach.clients.trainings.index', [
            'client' => $returnClient->id,
            'view' => 'calendar',
            'month' => Carbon::parse($targetDate)->format('Y-m'),
        ])
        : route('coach.trainings.index', [
            'view' => 'calendar',
            'month' => Carbon::parse($targetDate)->format('Y-m'),
        ]);

    return redirect($redirectRoute)
        ->with('success', 'Entrenamiento copiado correctamente.');
}

   public function destroy(Request $request, TrainingSession $training)
        {
            abort_unless($training->coach_id === auth()->id(), 403);

            $returnClient = null;

            if ($request->filled('return_client_id')) {
                $returnClient = Client::query()
                    ->where('coach_id', $training->coach_id)
                    ->find((int) $request->input('return_client_id'));
            }

            $training->delete(); // si usas SoftDeletes, queda en papelera

            $redirectRoute = $returnClient
                ? route('coach.clients.trainings.index', [
                    'client' => $returnClient->id,
                    'view' => $request->input('return_view', 'calendar'),
                    'month' => $request->input('return_month', now()->format('Y-m')),
                ])
                : route('coach.trainings.index', $request->query());

            return redirect($redirectRoute)
                ->with('success', 'Entrenamiento eliminado correctamente.');
        }

}
