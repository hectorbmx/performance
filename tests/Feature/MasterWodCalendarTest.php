<?php

namespace Tests\Feature;

use App\Models\DailyWorkoutPublication;
use App\Models\DailyWorkoutResult;
use App\Models\DailyWorkoutTemplate;
use App\Models\DailyWorkoutVersion;
use App\Models\Client;
use App\Models\Unit;
use App\Models\User;
use App\Models\UserApp;
use App\Models\WorkoutExercise;
use App\Services\DailyWorkoutPublishing;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Spatie\Permission\Models\Role;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MasterWodCalendarTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        config(['database.connections.wod_memory' => [
            'driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '', 'foreign_key_constraints' => true,
        ], 'cache.default' => 'array']);
        DB::setDefaultConnection('wod_memory');

        foreach ([
            '2014_10_12_000000_create_users_table.php',
            '2026_01_04_234242_create_permission_tables.php',
            '2026_01_05_044105_create_clients_table.php',
            '2026_01_05_230635_create_users_app.php',
            '2026_01_06_022715_rename_users_app_to_user_apps_table.php',
            '2026_02_09_033646_create_units_table.php',
            '2026_01_06_042508_create_training_sessions_table.php',
            '2026_01_06_042534_create_training_sections_table.php',
            '2026_07_28_120100_create_training_section_exercise_blocks_table.php',
            '2026_11_14_000001_create_workout_exercise_catalog.php',
            '2026_12_16_000005_create_daily_workout_publications.php',
            '2026_12_18_000002_allow_multiple_daily_workout_publications_per_slot.php',
            '2026_12_19_000001_create_daily_workout_results.php',
        ] as $migration) {
            (require database_path('migrations/'.$migration))->up();
        }

        Carbon::setTestNow(Carbon::parse('2026-12-18 12:00:00', 'America/Mexico_City'));
        $admin = User::factory()->create();
        $admin->assignRole(Role::findOrCreate('admin', 'web'));
        $this->actingAs($admin);
        $this->withSession(['_token' => 'master-wod-csrf'])
            ->withHeader('X-CSRF-TOKEN', 'master-wod-csrf');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        DB::purge('wod_memory');
        parent::tearDown();
    }

    public function test_calendar_modal_offers_crossfit_and_gym_without_a_second_channel(): void
    {
        $this->get('/admin/daily-workouts')
            ->assertOk()
            ->assertSee('Calendario mensual')
            ->assertSee('Crear rutina')
            ->assertSee('CrossFit')
            ->assertSee('Gym')
            ->assertDontSee('Nivel de acceso del atleta')
            ->assertSee('Generar con IA')
            ->assertDontSee('Rutina de respaldo');
    }

    public function test_master_can_publish_multiple_formats_on_the_same_day_and_withdraw_one(): void
    {
        $crossfit = $this->createVersion([
            'format' => 'training', 'training_mode' => 'amrap', 'title' => 'WOD CrossFit',
            'goal' => 'Acondicionamiento mixto', 'cover' => 'back-squat',
            'level' => 'beginner', 'duration_minutes' => 30,
            'sections' => [['name' => 'AMRAP', 'body_html' => '<p>10 burpees</p>']],
        ]);
        $this->publish($crossfit, '2026-12-19');

        $exercise = WorkoutExercise::create([
            'code' => 'back_squat', 'names' => ['es' => 'Sentadilla'],
            'load_mode' => 'barbell', 'fatigue' => 'moderate',
            'is_active' => true, 'review_status' => 'reviewed',
        ]);
        $gym = $this->createVersion([
            'format' => 'gym', 'title' => 'WOD Gym', 'goal' => 'Fuerza',
            'cover' => 'back-squat', 'level' => 'beginner', 'duration_minutes' => 35,
            'exercises' => [[
                'exercise_id' => $exercise->id, 'sets' => 3, 'reps_min' => 8,
                'reps_max' => 12, 'target_rir' => 2, 'rest_seconds' => 120,
            ]],
        ]);
        $this->publish($gym, '2026-12-19');

        $active = DailyWorkoutPublication::where('slot', '2026-12-19')->whereNull('withdrawn_at')->get();
        $this->assertCount(2, $active);
        $this->assertEqualsCanonicalizing([$crossfit->id, $gym->id], $active->pluck('daily_workout_version_id')->all());
        $daily = app(DailyWorkoutPublishing::class)->daily('training', '2026-12-19');
        $this->assertEqualsCanonicalizing(
            ['WOD CrossFit', 'WOD Gym'],
            array_column($daily['data'], 'title'),
        );
        $this->get('/admin/daily-workouts?date=2026-12-19')
            ->assertOk()->assertSee('WOD CrossFit')->assertSee('WOD Gym')
            ->assertSee('Copiar WOD CrossFit a otra fecha')
            ->assertSee('Quitar WOD CrossFit del 2026-12-19');

        $sourceId = $active->firstWhere('daily_workout_version_id', $crossfit->id)->id;
        $copy = ['source_publication_id' => $sourceId, 'date' => '2026-12-20'];
        $this->post('/admin/daily-workouts/publications/copy', $copy)
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseHas('daily_workout_publications', [
            'slot' => '2026-12-20', 'daily_workout_version_id' => $crossfit->id, 'withdrawn_at' => null,
        ]);
        $this->post('/admin/daily-workouts/publications/copy', $copy)
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame(1, DailyWorkoutPublication::where('slot', '2026-12-20')->count());
        $this->post('/admin/daily-workouts/publications/copy', [
            'source_publication_id' => $sourceId, 'date' => '2026-12-19',
        ])->assertRedirect()->assertSessionHasErrors('date');

        $this->delete('/admin/daily-workouts/publications/2026-12-19', [
            'publication_id' => $active->firstWhere('daily_workout_version_id', $crossfit->id)->id,
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseHas('daily_workout_publications', [
            'slot' => '2026-12-19', 'daily_workout_version_id' => $gym->id, 'withdrawn_at' => null,
        ]);
        $this->assertSame(1, DailyWorkoutPublication::where('slot', '2026-12-19')->whereNull('withdrawn_at')->count());
        $this->get('/admin/daily-workouts?date=2026-12-19')
            ->assertOk()->assertDontSee('Quitar WOD CrossFit del 2026-12-19')
            ->assertSee('Quitar WOD Gym del 2026-12-19');
        $this->assertSame(['WOD Gym'], array_column(
            app(DailyWorkoutPublishing::class)->daily('training', '2026-12-19')['data'], 'title',
        ));
    }

    public function test_free_athlete_can_record_typed_master_result_for_today(): void
    {
        $unit = Unit::create([
            'coach_id' => null, 'code' => 'min', 'name' => 'Minutos', 'symbol' => 'min',
            'result_type' => 'time', 'is_active' => true,
        ]);
        $version = $this->createVersion([
            'format' => 'training', 'training_mode' => 'for_time', 'title' => 'WOD del día',
            'goal' => 'Acondicionamiento mixto', 'cover' => 'back-squat',
            'level' => 'beginner', 'duration_minutes' => 30,
            'sections' => [
                ['name' => 'Warm-up', 'body_html' => '<p>Movilidad</p>'],
                ['name' => 'For time', 'body_html' => '<p>10 burpees</p>',
                    'score' => ['enabled' => 1, 'result_type' => 'time', 'unit_id' => $unit->id, 'leaderboard' => 1]],
            ],
        ]);
        $this->publish($version, '2026-12-18');
        $client = Client::create(['coach_id' => $this->app['auth']->id(), 'first_name' => 'Atleta', 'is_active' => true]);
        $athlete = UserApp::create(['client_id' => $client->id, 'email' => 'atleta@example.test', 'is_active' => true]);
        Sanctum::actingAs($athlete);

        $this->getJson("/api/v1/app/daily-workout/{$version->id}")
            ->assertOk()->assertJsonPath('workout.sections.1.score.unit', 'min');
        $this->postJson("/api/v1/app/daily-workout/{$version->id}/results", [
            'item_kind' => 'section', 'item_index' => 1, 'value' => '11:12',
        ])->assertOk()->assertJsonPath('result.value', 672);
        $this->assertSame(672, DailyWorkoutResult::firstOrFail()->value_time_seconds);
        $this->getJson("/api/v1/app/daily-workout/{$version->id}")
            ->assertOk()->assertJsonPath('results.0.value', 672);
        $this->postJson("/api/v1/app/daily-workout/{$version->id}/results", [
            'item_kind' => 'section', 'item_index' => 1, 'value' => '11:99',
        ])->assertUnprocessable();
        $this->postJson("/api/v1/app/daily-workout/{$version->id}/results", [
            'item_kind' => 'section', 'item_index' => 0, 'value' => '01:00',
        ])->assertUnprocessable();
    }

    public function test_gym_exercise_records_an_integer_result(): void
    {
        $unit = Unit::create([
            'coach_id' => null, 'code' => 'reps', 'name' => 'Repeticiones', 'symbol' => 'reps',
            'result_type' => 'reps', 'is_active' => true,
        ]);
        $exercise = WorkoutExercise::create([
            'code' => 'squat', 'names' => ['es' => 'Sentadilla'], 'load_mode' => 'barbell',
            'fatigue' => 'moderate', 'is_active' => true, 'review_status' => 'reviewed',
        ]);
        $version = $this->createVersion([
            'format' => 'gym', 'title' => 'Gym del día', 'goal' => 'Fuerza',
            'cover' => 'back-squat', 'level' => 'beginner', 'duration_minutes' => 30,
            'exercises' => [[
                'exercise_id' => $exercise->id, 'sets' => 3, 'reps_min' => 8, 'reps_max' => 12,
                'target_rir' => 2, 'rest_seconds' => 120,
                'score' => ['enabled' => 1, 'result_type' => 'reps', 'unit_id' => $unit->id],
            ]],
        ]);
        $this->publish($version, '2026-12-18');
        $client = Client::create(['coach_id' => $this->app['auth']->id(), 'first_name' => 'Atleta', 'is_active' => true]);
        $athlete = UserApp::create(['client_id' => $client->id, 'email' => 'gym@example.test', 'is_active' => true]);
        Sanctum::actingAs($athlete);

        $this->postJson("/api/v1/app/daily-workout/{$version->id}/results", [
            'item_kind' => 'exercise', 'item_index' => 0, 'value' => '12',
        ])->assertOk()->assertJsonPath('result.unit', 'reps');
        $this->postJson("/api/v1/app/daily-workout/{$version->id}/results", [
            'item_kind' => 'exercise', 'item_index' => 0, 'value' => '12.5',
        ])->assertUnprocessable();
        $this->assertSame(1, DailyWorkoutResult::count());
    }

    public function test_legacy_gym_version_can_be_edited_to_require_a_result(): void
    {
        $exercise = WorkoutExercise::create([
            'code' => 'legacy_squat', 'names' => ['es' => 'Sentadilla'], 'load_mode' => 'barbell',
            'fatigue' => 'moderate', 'is_active' => true, 'review_status' => 'reviewed',
        ]);
        $unit = Unit::create([
            'coach_id' => null, 'code' => 'reps', 'name' => 'Repeticiones', 'symbol' => 'reps',
            'result_type' => 'reps', 'is_active' => true,
        ]);
        $template = DailyWorkoutTemplate::create();
        DailyWorkoutVersion::create([
            'daily_workout_template_id' => $template->id, 'revision' => 1,
            'created_by' => $this->app['auth']->id(), 'created_at' => now(),
            'content' => [
                'title' => 'Gym antiguo', 'goal' => 'Fuerza y técnica', 'cover' => 'front-squat',
                'level' => 'intermediate', 'duration_minutes' => 35,
                'exercises' => [[
                    'exercise_id' => $exercise->id, 'sets' => 3, 'reps_min' => 8, 'reps_max' => 12,
                    'target_rir' => 2, 'rest_seconds' => 120, 'notes' => null,
                ]], 'sections' => [], 'equipment' => [],
            ],
        ]);
        $this->get("/admin/daily-workouts/{$template->id}/edit")
            ->assertOk()->assertSee('value="gym" selected', false)->assertSee('Fuerza y técnica');
        $this->patch("/admin/daily-workouts/{$template->id}", [
            'format' => 'gym', 'title' => 'Gym antiguo', 'goal' => 'Fuerza y técnica',
            'cover' => 'front-squat', 'level' => 'intermediate', 'duration_minutes' => 35,
            'exercises' => [[
                'exercise_id' => $exercise->id, 'sets' => 3, 'reps_min' => 8, 'reps_max' => 12,
                'target_rir' => 2, 'rest_seconds' => 120,
                'score' => ['enabled' => 1, 'result_type' => 'reps', 'unit_id' => $unit->id],
            ]],
        ])->assertRedirect()->assertSessionHasNoErrors();
        $latest = DailyWorkoutVersion::where('daily_workout_template_id', $template->id)->orderByDesc('revision')->firstOrFail();
        $this->assertSame('gym', $latest->content['format']);
        $this->assertSame('reps', $latest->content['exercises'][0]['score']['unit']);
    }

    private function createVersion(array $data): DailyWorkoutVersion
    {
        $this->post('/admin/daily-workouts', $data)->assertRedirect()->assertSessionHasNoErrors();
        return DailyWorkoutVersion::latest('id')->firstOrFail();
    }

    public function test_empty_day_has_no_fallback_and_ai_creates_only_a_draft(): void
    {
        $this->assertSame([], app(DailyWorkoutPublishing::class)->daily('training', '2026-12-18')['data']);
        config(['services.wod_ai.provider' => 'openai', 'services.openai.key' => 'test-key', 'services.openai.wod_model' => 'gpt-4o-mini']);
        Http::fake(['api.openai.com/v1/responses' => Http::response([
            'status' => 'completed',
            'output' => [['content' => [['type' => 'output_text', 'text' => json_encode($this->aiContent('WOD de prueba'))]]]],
        ], 200)]);

        $this->post('/admin/daily-workouts/generate', [
            'brief' => 'Trabajo aeróbico con sentadillas y remo',
            'training_mode' => 'amrap', 'level' => 'beginner',
            'duration_minutes' => 30, 'cover' => 'back-squat',
            'calendar_date' => '2026-12-19',
        ])->assertRedirect()->assertSessionHasNoErrors();

        Http::assertSentCount(1);
        $this->assertSame(1, DailyWorkoutVersion::count());
        $this->assertSame(0, DailyWorkoutPublication::count());
        $this->assertSame('WOD de prueba', DailyWorkoutVersion::firstOrFail()->content['title']);
        $this->assertSame([], app(DailyWorkoutPublishing::class)->daily('training', '2026-12-18')['data']);

        DailyWorkoutPublication::create([
            'slot' => 'fallback',
            'daily_workout_version_id' => DailyWorkoutVersion::firstOrFail()->id,
            'published_by' => $this->app['auth']->id(),
            'published_at' => now(),
        ]);
        $this->assertSame([], app(DailyWorkoutPublishing::class)->daily('training', '2026-12-18')['data']);
        $this->get('/admin/daily-workouts')->assertOk()->assertSee('WOD de prueba');
    }

    public function test_ai_generation_needs_a_server_key(): void
    {
        config(['services.wod_ai.provider' => 'openai', 'services.openai.key' => null]);
        Http::fake();

        $this->post('/admin/daily-workouts/generate', [
            'brief' => 'Trabajo aeróbico con sentadillas y remo',
            'training_mode' => 'amrap', 'level' => 'beginner',
            'duration_minutes' => 30, 'cover' => 'back-squat',
        ])->assertRedirect()->assertSessionHasErrors('ai');

        Http::assertNothingSent();
        $this->assertSame(0, DailyWorkoutVersion::count());
    }

    public function test_ai_generation_explains_exhausted_api_credit_without_saving_a_draft(): void
    {
        config(['services.wod_ai.provider' => 'openai', 'services.openai.key' => 'test-key']);
        Http::fake(['api.openai.com/v1/responses' => Http::response([
            'error' => ['code' => 'credit_balance_exhausted', 'type' => 'insufficient_quota'],
        ], 429)]);

        $this->post('/admin/daily-workouts/generate', [
            'brief' => 'Trabajo aeróbico con sentadillas y remo',
            'training_mode' => 'amrap', 'level' => 'beginner',
            'duration_minutes' => 30, 'cover' => 'back-squat',
        ])->assertRedirect()->assertSessionHasErrors('ai');

        $this->assertSame(0, DailyWorkoutVersion::count());
    }

    public function test_gemini_generates_an_editable_crossfit_draft_without_publishing(): void
    {
        config([
            'services.wod_ai.provider' => 'gemini',
            'services.gemini.key' => 'gemini-test-key',
            'services.gemini.wod_model' => 'gemini-3.1-flash-lite',
        ]);
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response([
            'candidates' => [[
                'finishReason' => 'STOP',
                'content' => ['parts' => [['text' => json_encode($this->aiContent('WOD Gemini'))]]],
            ]],
        ], 200)]);

        $this->post('/admin/daily-workouts/generate', [
            'brief' => 'Trabajo aeróbico con sentadillas y remo',
            'training_mode' => 'amrap', 'level' => 'beginner',
            'duration_minutes' => 30, 'cover' => 'back-squat',
        ])->assertRedirect()->assertSessionHasNoErrors();

        Http::assertSent(fn ($request) => $request->hasHeader('x-goog-api-key', 'gemini-test-key')
            && $request['generationConfig']['responseMimeType'] === 'application/json');
        $this->assertSame('WOD Gemini', DailyWorkoutVersion::firstOrFail()->content['title']);
        $this->assertSame('crossfit-v1', DailyWorkoutVersion::firstOrFail()->content['rules_version']);
        $this->assertStringContainsString('Sentadilla al aire', DailyWorkoutVersion::firstOrFail()->content['sections'][0]['body_html']);
        $this->assertSame(0, DailyWorkoutPublication::count());
    }

    public function test_gemini_requires_its_own_key(): void
    {
        config(['services.wod_ai.provider' => 'gemini', 'services.gemini.key' => null]);
        Http::fake();

        $this->post('/admin/daily-workouts/generate', [
            'brief' => 'Trabajo aeróbico con sentadillas y remo',
            'training_mode' => 'amrap', 'level' => 'beginner',
            'duration_minutes' => 30, 'cover' => 'back-squat',
        ])->assertRedirect()->assertSessionHasErrors('ai');

        Http::assertNothingSent();
    }

    public function test_crossfit_rules_reject_unknown_movement_and_bad_duration(): void
    {
        $rules = app(\App\Services\CrossfitWodRules::class);
        $content = $this->aiContent('Reglas');
        $content['sections'][0]['movements'][0]['code'] = 'invented_move';
        try {
            $rules->normalize($content, 'beginner', 30);
            $this->fail('Un movimiento inventado no debe pasar.');
        } catch (\Illuminate\Validation\ValidationException $exception) {
            $this->assertArrayHasKey('ai', $exception->errors());
        }

        $content = $this->aiContent('Reglas');
        $content['sections'][0]['minutes'] = 10;
        try {
            $rules->normalize($content, 'beginner', 30);
            $this->fail('La duración inconsistente no debe pasar.');
        } catch (\Illuminate\Validation\ValidationException $exception) {
            $this->assertArrayHasKey('ai', $exception->errors());
        }
    }

    private function aiContent(string $title): array
    {
        return [
            'title' => $title,
            'description' => 'Trabajo progresivo.',
            'stimulus' => 'Esfuerzo sostenido con técnica consistente',
            'sections' => [
                ['name' => 'Calentamiento', 'minutes' => 5, 'instructions' => 'Dos rondas tranquilas.',
                    'movements' => [['code' => 'air_squat', 'dose' => '10 repeticiones', 'scale_code' => '']]],
                ['name' => 'AMRAP', 'minutes' => 25, 'instructions' => 'Tantas rondas como sea posible.',
                    'movements' => [
                        ['code' => 'row', 'dose' => '200 m', 'scale_code' => ''],
                        ['code' => 'push_up', 'dose' => '8 repeticiones', 'scale_code' => 'incline_push_up'],
                    ]],
            ],
        ];
    }

    private function publish(DailyWorkoutVersion $version, string $date): void
    {
        $this->post('/admin/daily-workouts/publications', [
            'version_id' => $version->id, 'date' => $date,
        ])->assertRedirect()->assertSessionHasNoErrors();
    }
}
