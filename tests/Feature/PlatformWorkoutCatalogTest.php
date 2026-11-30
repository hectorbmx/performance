<?php
namespace Tests\Feature;
use App\Models\User;
use App\Models\WorkoutExercise;
use App\Services\PlatformWorkoutCatalog;
use Database\Seeders\WorkoutExerciseCatalogSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Role;
use Tests\TestCase;
class PlatformWorkoutCatalogTest extends TestCase {
    private User $admin;
    protected function setUp():void {
        parent::setUp();$this->withoutMiddleware(\App\Http\Middleware\VerifyCsrfToken::class);config(['database.connections.platform_memory'=>['driver'=>'sqlite','database'=>':memory:','prefix'=>'','foreign_key_constraints'=>true],'cache.default'=>'array']);
        DB::setDefaultConnection('platform_memory');$this->assertSame(':memory:',DB::connection()->getDatabaseName());
        foreach(['2014_10_12_000000_create_users_table.php','2026_01_04_234242_create_permission_tables.php','2026_01_06_042508_create_training_sessions_table.php','2026_01_06_042534_create_training_sections_table.php','2026_07_28_120100_create_training_section_exercise_blocks_table.php','2026_11_14_000001_create_workout_exercise_catalog.php','2026_11_16_000003_create_workout_catalog_reviews.php'] as $f)(require database_path('migrations/'.$f))->up();
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();Role::create(['name'=>'admin','guard_name'=>'web']);
        $this->admin=User::factory()->create();$this->admin->assignRole('admin');(new WorkoutExerciseCatalogSeeder)->run();$this->withoutVite();
    }
    protected function tearDown():void {DB::purge('platform_memory');parent::tearDown();}
    public function test_admin_creates_a_draft_and_manages_its_demo_independently(): void
    {
        (require database_path('migrations/2026_11_30_000001_add_demo_gif_to_workout_exercises.php'))->up();
        config(['filesystems.disks.local.root' => sys_get_temp_dir().'/gym-demo-test-'.\Illuminate\Support\Str::uuid()]);
        $this->actingAs($this->admin)->post(route('admin.workout-catalog.store'), [
            'code' => 'curl_de_prueba',
            'names' => ['es' => 'Curl de prueba'],
        ])->assertRedirect();
        $exercise = WorkoutExercise::where('code', 'curl_de_prueba')->firstOrFail();
        $this->assertFalse($exercise->is_active);
        $this->assertSame('pending', $exercise->review_status);

        $gif = base64_decode('R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7');
        $this->post(route('admin.workout-catalog.demo.store', $exercise), [
            'gif' => \Illuminate\Http\UploadedFile::fake()->createWithContent('demo.gif', $gif),
        ])->assertRedirect()->assertSessionHas('success', 'GIF demostrativo guardado.');

        $exercise->refresh();
        $demo = $exercise->demoGifUrl();
        $this->assertNotNull($demo);
        \Illuminate\Support\Facades\Storage::disk('local')->assertExists($exercise->demo_gif_path);
        $this->get($demo)->assertOk()->assertHeader('Content-Type', 'image/gif');
        auth()->guard('web')->logout();
        $this->get($demo)->assertNotFound();
        $exercise->update(['is_active' => true, 'review_status' => 'reviewed']);
        $this->get($demo)->assertOk();

        $this->actingAs($this->admin)->delete(route('admin.workout-catalog.demo.destroy', $exercise))->assertRedirect();
        \Illuminate\Support\Facades\Storage::disk('local')->assertMissing($exercise->demo_gif_path);
        $this->assertNull($exercise->fresh()->demoGifUrl());
        $this->assertSame('reviewed', $exercise->fresh()->review_status);
    }
    private function body(WorkoutExercise $e):array {
        $e->load('terms');$body=['fingerprint'=>app(PlatformWorkoutCatalog::class)->fingerprint($e),'action'=>'publish','review_confirmed'=>true,'reason'=>'Datos revisados por plataforma','names'=>$e->names,'load_mode'=>$e->load_mode,'fatigue'=>$e->fatigue,'unilateral'=>$e->unilateral,'is_active'=>true];
        foreach(PlatformWorkoutCatalog::FIELDS as $field=>$kind)$body[$field]=$e->terms->where('kind',$kind)->filter(fn($t)=>$field==='primary_muscles'?$t->pivot->role==='primary':($field==='secondary_muscles'?$t->pivot->role==='secondary':true))->pluck('code')->all();return $body;
    }
    public function test_catalog_pagination_respects_page_size_and_keeps_filters(): void
    {
        $this->actingAs($this->admin)->get(route('admin.workout-catalog.index', [
            'region' => 'lower_body', 'per_page' => 10, 'page' => 2,
        ]))->assertOk()
            ->assertSee('11–20 de 50 ejercicios')
            ->assertSee('aria-current="page"', false)
            ->assertSee('region=lower_body&per_page=10&page=3');
    }

    public function test_body_map_filters_by_primary_muscle_and_combines_with_other_filters(): void
    {
        (new \Database\Seeders\WorkoutUpperBodyCatalogSeeder)->run();
        $curl = WorkoutExercise::where('code', 'upper_body_barbell_curl')->firstOrFail();
        $pull = WorkoutExercise::where('code', 'upper_body_lat_pulldown')->firstOrFail();
        $curl->update(['is_active' => false]);

        $this->actingAs($this->admin)->get(route('admin.workout-catalog.index', [
            'muscle' => 'biceps', 'region' => 'upper_body', 'q' => 'curl', 'status' => 'inactive',
        ]))->assertOk()->assertSee('Quitar filtro de Bíceps')->assertSee($curl->code);

        $this->get(route('admin.workout-catalog.index', ['muscle' => 'biceps']))
            ->assertOk()->assertSee($curl->code)->assertDontSee($pull->code)
            ->assertSee('Sin ejercicios disponibles');
    }

    public function test_index_filters_and_bulk_activation_preserve_review_status(): void
    {
        [$reviewed, $pending] = WorkoutExercise::orderBy('id')->take(2)->get();
        $reviewed->update(['review_status' => 'reviewed', 'is_active' => true]);
        $pending->update(['review_status' => 'pending', 'is_active' => true]);
        $index = route('admin.workout-catalog.index');
        $activation = route('admin.workout-catalog.activation');

        $this->actingAs($this->admin)->get(route('admin.workout-catalog.index', [
            'q' => $reviewed->names['es'], 'region' => 'lower_body', 'status' => 'active',
        ]))->assertOk()->assertSee($reviewed->code);

        $ids = [$reviewed->id, $pending->id];
        $this->patchJson($activation, ['ids' => [$reviewed->id, 999999], 'is_active' => false])->assertNotFound();
        $this->assertTrue($reviewed->fresh()->is_active);
        $this->from($index)->patch($activation, ['ids' => $ids, 'is_active' => '0'])->assertRedirect($index);
        $this->assertFalse($reviewed->fresh()->is_active);
        $this->assertFalse($pending->fresh()->is_active);
        $this->from($index)->patch($activation, ['ids' => $ids, 'is_active' => '1'])->assertRedirect($index);
        $this->assertTrue($reviewed->fresh()->is_active);
        $this->assertTrue($pending->fresh()->is_active);
        $this->assertSame('reviewed', $reviewed->fresh()->review_status);
        $this->assertSame('pending', $pending->fresh()->review_status);
        $this->assertDatabaseCount('workout_catalog_reviews', 4);
    }

    public function test_admin_can_activate_and_publish_from_the_index(): void
    {
        $exercise = WorkoutExercise::firstOrFail();
        $exercise->update(['is_active' => false]);
        $exercise->refresh();
        $index = route('admin.workout-catalog.index');
        $publish = route('admin.workout-catalog.publish', $exercise);
        $input = [
            'fingerprint' => app(PlatformWorkoutCatalog::class)->fingerprint($exercise),
            'reason' => 'Datos revisados en el catálogo',
        ];

        $this->actingAs($this->admin)->get($index)->assertOk()
            ->assertSee('Inactivo')->assertSee('Activar y publicar')->assertSee($publish);
        $this->patchJson($publish, $input)->assertUnprocessable();
        $this->from($index)->patch($publish, $input + ['review_confirmed' => '1'])
            ->assertRedirect($index);

        $this->assertTrue($exercise->fresh()->is_active);
        $this->assertSame('reviewed', $exercise->fresh()->review_status);
        $this->assertDatabaseHas('workout_catalog_reviews', [
            'workout_exercise_id' => $exercise->id,
            'reviewer_id' => $this->admin->id,
            'action' => 'publish',
            'reason' => $input['reason'],
        ]);
        $this->patchJson($publish, $input + ['review_confirmed' => '1'])->assertConflict();
    }

    public function test_admin_can_review_publish_withdraw_and_audit_without_changing_identity():void {
        $e=WorkoutExercise::first();$this->actingAs($this->admin)->get('/admin/workout-catalog/'.$e->id.'/edit')->assertOk()->assertSee('Guardar y publicar');
        $body=$this->body($e);$url='/admin/workout-catalog/'.$e->id;
        $this->patch($url,$body)->assertRedirect();$this->assertSame('reviewed',$e->fresh()->review_status);
        $this->patchJson($url,$body)->assertConflict();$body=$this->body($e->fresh());$body['action']='withdraw';unset($body['review_confirmed']);
        $this->patch($url,$body)->assertRedirect();$this->assertSame('pending',$e->fresh()->review_status);
        $this->assertSame(2,DB::table('workout_catalog_reviews')->count());$this->assertSame($e->code,$e->fresh()->code);
    }
    public function test_coach_cannot_publish_and_admin_cannot_promote_private_catalog():void {
        $e=WorkoutExercise::first();$coach=User::factory()->create();$this->actingAs($coach)->patchJson('/admin/workout-catalog/'.$e->id,$this->body($e))->assertForbidden();
        $private=$e->replicate();$private->code='private_test';$private->coach_id=$coach->id;$private->save();
        $this->actingAs($this->admin)->get('/admin/workout-catalog/'.$private->id.'/edit')->assertNotFound();$this->assertSame(0,DB::table('workout_catalog_reviews')->count());
    }
    public function test_explicit_review_and_complete_equipment_are_required():void {
        $e=WorkoutExercise::first();$body=$this->body($e);unset($body['review_confirmed']);
        $this->actingAs($this->admin)->patchJson('/admin/workout-catalog/'.$e->id,$body)->assertUnprocessable();
        $body=$this->body($e);$body['equipment']=[];$this->patchJson('/admin/workout-catalog/'.$e->id,$body)->assertUnprocessable();
        $this->assertSame('pending',$e->fresh()->review_status);
    }
}
