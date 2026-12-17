<?php

namespace App\Http\Controllers\Api\V1\Coach;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\TrainingAssignment;
use App\Models\TrainingSection;
use App\Models\TrainingSectionResult;
use App\Models\UserApp;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Support\Str;

class ClientController extends Controller
{
    public function index(Request $request)
    {
        $coachId = $request->user()->id;
        $q = trim((string) $request->query('q', ''));
        $perPage = min((int) $request->query('per_page', 15), 50);

        $clients = Client::query()
            ->where('coach_id', $coachId)
            ->with(['activeMembership', 'futureMembership', 'userApp:id,client_id,email,activated_at,is_active'])
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($sub) use ($q) {
                    $sub->where('first_name', 'like', "%{$q}%")
                        ->orWhere('last_name', 'like', "%{$q}%")
                        ->orWhere('email', 'like', "%{$q}%")
                        ->orWhere('phone', 'like', "%{$q}%");
                });
            })
            ->orderBy('first_name')
            ->paginate($perPage);

        return response()->json([
            'ok' => true,
            'data' => $clients->through(fn (Client $client) => $this->clientPayload($client)),
        ]);
    }

    public function store(Request $request)
    {
        $coachId = $request->user()->id;
        $data = $this->validatedClientData($request);

        if (!empty($data['email'])) {
            $this->validateClientEmailIsAvailable($coachId, $data['email']);
        }

        $setupPasswordUrl = null;

        $client = DB::transaction(function () use ($coachId, $data, &$setupPasswordUrl) {
            $client = Client::create([
                'coach_id' => $coachId,
                'first_name' => $data['first_name'],
                'last_name' => $data['last_name'] ?? null,
                'email' => $data['email'] ?? null,
                'phone' => $data['phone'] ?? null,
                'is_active' => $data['is_active'] ?? true,
            ]);

            if (!empty($data['email'])) {
                $userApp = UserApp::create([
                    'client_id' => $client->id,
                    'email' => $client->email,
                    'password' => null,
                    'is_active' => true, // Platform identity is independent of the commercial client status.
                    'activation_code' => null,
                    'activation_expires_at' => null,
                    'activated_at' => null,
                ]);

                $setupPasswordUrl = $this->createPasswordSetupUrl($userApp);
            }

            return $client;
        });

        $client->load(['activeMembership', 'futureMembership', 'userApp:id,client_id,email,activated_at,is_active']);

        return response()->json([
            'ok' => true,
            'message' => !empty($data['email'])
                ? 'Atleta creado correctamente. Comparte el enlace para que configure su contrasena.'
                : 'Atleta creado correctamente.',
            'data' => $this->clientPayload($client),
            'setup_password_url' => $setupPasswordUrl,
        ], 201);
    }

    public function show(Request $request, Client $client)
    {
        $this->authorizeClient($request, $client);

        $client->load([
            'activeMembership',
            'futureMembership',
            'latestMembership',
            'userApp:id,client_id,email,activated_at,is_active',
            'healthProfile',
        ]);

        return response()->json([
            'ok' => true,
            'data' => $this->clientPayload($client, true),
        ]);
    }

    public function update(Request $request, Client $client)
    {
        $this->authorizeClient($request, $client);

        $coachId = $request->user()->id;
        $data = $this->validatedClientData($request, $client->id);

        if (!empty($data['email']) && $data['email'] !== $client->email) {
            $this->validateClientEmailIsAvailable($coachId, $data['email'], $client->id);
        }

        DB::transaction(function () use ($client, $data) {
            $client->update([
                'first_name' => $data['first_name'],
                'last_name' => $data['last_name'] ?? null,
                'email' => $data['email'] ?? null,
                'phone' => $data['phone'] ?? null,
                'is_active' => $data['is_active'] ?? false,
            ]);

            // Client contact/status belong to the coach; account credentials/status belong to the athlete.
        });

        $client->refresh()->load(['activeMembership', 'futureMembership', 'latestMembership', 'userApp:id,client_id,email,activated_at,is_active']);

        return response()->json([
            'ok' => true,
            'message' => 'Cliente actualizado correctamente.',
            'data' => $this->clientPayload($client),
        ]);
    }

    public function destroy(Request $request, Client $client)
    {
        $this->authorizeClient($request, $client);

        $client->delete();

        return response()->json([
            'ok' => true,
            'message' => 'Cliente eliminado correctamente.',
        ]);
    }

    public function trainings(Request $request, Client $client)
    {
        $this->authorizeClient($request, $client);

        $query = TrainingAssignment::query()
            ->where('client_id', $client->id)
            ->whereHas('trainingSession', fn ($query) => $query->where('coach_id', $request->user()->id));

        $counts = (clone $query)->whereIn('status', ['scheduled', 'completed'])
            ->selectRaw('status, COUNT(*) AS total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $assignments = $query
            ->with(['trainingSession' => fn ($query) => $query->withCount('sections')])
            ->orderByDesc('scheduled_for')
            ->orderByDesc('id')
            ->paginate(min((int) $request->query('per_page', 25), 50));

        return response()->json([
            'ok' => true,
            'summary' => [
                'scheduled' => (int) ($counts['scheduled'] ?? 0),
                'completed' => (int) ($counts['completed'] ?? 0),
            ],
            'data' => $assignments->through(fn (TrainingAssignment $assignment) => [
                'assignment_id' => $assignment->id,
                'status' => $assignment->status,
                'status_label' => $this->trainingStatusLabel($assignment->status),
                'scheduled_for' => optional($assignment->scheduled_for)->toDateString(),
                'training' => $assignment->trainingSession ? [
                    'id' => $assignment->trainingSession->id,
                    'title' => $assignment->trainingSession->title,
                    'duration_minutes' => $assignment->trainingSession->duration_minutes,
                    'level' => $assignment->trainingSession->level,
                    'goal' => $assignment->trainingSession->goal,
                    'type' => $assignment->trainingSession->type,
                    'sections_count' => $assignment->trainingSession->sections_count,
                ] : null,
            ]),
        ]);
    }

    public function trainingRecords(Request $request, Client $client, TrainingAssignment $assignment)
    {
        $this->authorizeClient($request, $client);

        abort_unless(
            (int) $assignment->client_id === (int) $client->id
                && (int) $assignment->trainingSession()->value('coach_id') === (int) $request->user()->id,
            404
        );

        $sections = TrainingSection::query()
            ->where('training_session_id', $assignment->training_session_id)
            ->with(['liftingBlocks.rows'])
            ->orderBy('order')
            ->get();
        $results = TrainingSectionResult::query()
            ->where('training_assignment_id', $assignment->id)
            ->get()
            ->keyBy('training_section_id');
        $logs = $assignment->liftingSetLogs()->get()->groupBy('lifting_row_id');

        return response()->json([
            'ok' => true,
            'data' => [
                'assignment' => [
                    'id' => $assignment->id,
                    'status' => $assignment->status,
                    'scheduled_for' => optional($assignment->scheduled_for)->toDateString(),
                    'completed_at' => optional($assignment->completed_at)->toIso8601String(),
                ],
                'training' => [
                    'id' => $assignment->trainingSession->id,
                    'title' => $assignment->trainingSession->title,
                ],
                'sections' => $sections->map(function (TrainingSection $section) use ($results, $logs) {
                    $result = $results->get($section->id);

                    return [
                        'id' => $section->id,
                        'name' => $section->name,
                        'result' => $result ? [
                            'value' => $result->normalizedValue(),
                            'unit' => $result->unit,
                            'notes' => $result->notes,
                            'recorded_at' => optional($result->recorded_at)->toIso8601String(),
                        ] : null,
                        'lifting_blocks' => $section->liftingBlocks->map(fn ($block) => [
                            'exercise_name' => $block->exercise_name,
                            'rows' => $block->rows->map(function ($row) use ($logs) {
                                $rowLogs = $logs->get($row->id, collect())->keyBy('set_number');

                                return [
                                    'percentage' => $row->percentage !== null ? (float) $row->percentage : null,
                                    'reps' => $row->reps,
                                    'sets' => $row->sets,
                                    'rest_seconds' => $row->rest_seconds,
                                    'set_statuses' => collect(range(1, max(1, (int) $row->sets)))->map(function ($setNumber) use ($rowLogs) {
                                        $log = $rowLogs->get($setNumber);

                                        return [
                                            'set_number' => $setNumber,
                                            'status' => $log?->status,
                                            'actual_reps' => $log?->actual_reps,
                                            'actual_rest_seconds' => $log?->actual_rest_seconds,
                                            'failure_reason' => $log?->failure_reason,
                                            'notes' => $log?->notes,
                                        ];
                                    })->values(),
                                ];
                            })->values(),
                        ])->values(),
                    ];
                })->values(),
            ],
        ]);
    }

    private function validatedClientData(Request $request): array
    {
        return $request->validate([
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['nullable', 'string', 'max:100'],
            'email' => ['nullable', 'email', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
            'is_active' => ['sometimes', 'boolean'],
        ]);
    }

    private function validateClientEmailIsAvailable(int $coachId, string $email, ?int $exceptClientId = null): void
    {
        validator(
            ['email' => $email],
            [
                'email' => [
                    Rule::unique('clients', 'email')
                        ->where(fn ($query) => $query->where('coach_id', $coachId))
                        ->ignore($exceptClientId),
                    Rule::unique('user_apps', 'email'),
                ],
            ],
            [
                'email.unique' => 'Este email ya esta registrado.',
            ]
        )->validate();
    }

    private function authorizeClient(Request $request, Client $client): void
    {
        abort_unless((int) $client->coach_id === (int) $request->user()->id, 403);
    }

    private function clientPayload(Client $client, bool $includeDetails = false): array
    {
        $payload = [
            'id' => $client->id,
            'first_name' => $client->first_name,
            'last_name' => $client->last_name,
            'full_name' => $client->full_name,
            'email' => $client->email,
            'phone' => $client->phone,
            'avatar_url' => $client->avatar ? url(Storage::disk('public')->url($client->avatar)) : null,
            'is_active' => (bool) $client->is_active,
            'app_account' => $client->userApp ? [
                'id' => $client->userApp->id,
                'email' => $client->userApp->email,
                'is_active' => (bool) $client->userApp->is_active,
                'activated_at' => optional($client->userApp->activated_at)->toISOString(),
            ] : null,
            'active_membership' => $this->membershipSummary($client->activeMembership),
            'future_membership' => $this->membershipSummary($client->futureMembership),
        ];

        if ($client->relationLoaded('latestMembership')) {
            $payload['latest_membership'] = $this->membershipSummary($client->latestMembership);
        }

        if ($includeDetails) {
            $payload['health_profile'] = $client->healthProfile;
        }

        return $payload;
    }

    private function membershipSummary($membership): ?array
    {
        if (!$membership) {
            return null;
        }

        return [
            'id' => $membership->id,
            'plan_name' => $membership->plan_name_snapshot,
            'price' => (float) $membership->price_snapshot,
            'status' => $membership->status,
            'billing_status' => $membership->billing_status,
            'starts_at' => optional($membership->starts_at)->toDateString(),
            'ends_at' => optional($membership->ends_at)->toDateString(),
        ];
    }

    private function trainingStatusLabel(string $status): string
    {
        return match ($status) {
            'scheduled' => 'Programado',
            'in_progress' => 'En progreso',
            'completed' => 'Completado',
            'skipped' => 'Saltado',
            'cancelled' => 'Cancelado',
            default => $status,
        };
    }

    private function createPasswordSetupUrl(UserApp $userApp): string
    {
        $token = Str::random(64);

        DB::table('athlete_setup_tokens')->updateOrInsert(
            ['email' => $userApp->email],
            [
                'token' => Hash::make($token),
                'created_at' => now(),
            ]
        );

        return route('app.password-setup.show', [
            'token' => $token,
            'email' => $userApp->email,
        ]);
    }
}
