<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\User;
use App\Models\UserApp;
use App\Models\WorkoutExecution;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;
use Tests\Concerns\InstallsPersonalWorkoutSchema;
use Tests\TestCase;

class AdminAccountRegistryTest extends TestCase
{
    use InstallsPersonalWorkoutSchema;

    private User $master;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        config(['database.connections.registry_memory' => [
            'driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '', 'foreign_key_constraints' => true,
        ], 'cache.default' => 'array', 'hashing.bcrypt.rounds' => 4]);
        DB::setDefaultConnection('registry_memory');
        foreach ([
            '2014_10_12_000000_create_users_table.php',
            '2019_12_14_000001_create_personal_access_tokens_table.php',
            '2026_01_04_234242_create_permission_tables.php',
            '2026_01_04_234310_create_coach_profiles_table.php',
            '2026_01_05_005544_create_membership_plans_table.php',
            '2026_01_05_011049_create_coach_subscriptions_table.php',
            '2026_01_05_013853_add_billing_fields_to_coach_subscriptions_table.php',
            '2026_01_05_011342_create_payments_table.php',
            '2026_01_05_044105_create_clients_table.php',
            '2026_01_05_230635_create_users_app.php',
            '2026_01_06_022715_rename_users_app_to_user_apps_table.php',
            '2026_01_06_042508_create_training_sessions_table.php',
            '2026_01_06_042534_create_training_sections_table.php',
            '2026_07_28_120100_create_training_section_exercise_blocks_table.php',
            '2026_09_11_000001_create_tips_table.php',
            '2026_09_15_000001_add_expires_at_to_tips_table.php',
        ] as $migration) {
            (require database_path('migrations/'.$migration))->up();
        }
        $this->installPersonalWorkoutSchema();
        (require database_path('migrations/2026_02_17_052909_add_stripe_customer_id_to_user_apps_table.php'))->up();
        (require database_path('migrations/2026_05_28_000004_add_stripe_customer_account_to_user_apps.php'))->up();
        (require database_path('migrations/2026_12_18_000001_add_promoted_coach_id_to_user_apps.php'))->up();
        $this->master = User::factory()->create();
        $this->master->assignRole(Role::findOrCreate('admin', 'web'));
        $this->actingAs($this->master)->withSession(['_token' => 'registry-csrf'])->withHeader('X-CSRF-TOKEN', 'registry-csrf');
    }

    protected function tearDown(): void
    {
        DB::purge('registry_memory');
        parent::tearDown();
    }

    public function test_master_lists_accounts_and_converts_a_coach_preserving_credentials(): void
    {
        $coach = $this->coach('incorrect@example.test');
        $coach->createToken('old-coach');
        $this->get('/admin/accounts?type=coach')->assertOk()->assertSee($coach->email);
        $this->get('/admin/coaches/'.$coach->id.'/account-action?mode=convert')->assertOk();
        $this->postJson('/admin/coaches/'.$coach->id.'/convert', ['confirm_email' => 'wrong@example.test'])->assertJsonValidationErrors('confirm_email');
        $this->post('/admin/coaches/'.$coach->id.'/convert', ['confirm_email' => $coach->email])->assertRedirect('/admin/accounts?type=athlete');
        $athlete = UserApp::where('email', $coach->email)->firstOrFail();
        $this->assertTrue(Hash::check('Password123!', $athlete->password));
        $this->assertNull($athlete->client_id);
        $this->assertNotNull($athlete->email_verified_at);
        $this->assertNull($athlete->athleteProfile->privacy_accepted_at);
        $this->assertDatabaseMissing('users', ['id' => $coach->id]);
        $this->assertDatabaseCount('personal_access_tokens', 0);
        $this->get('/admin/accounts?type=athlete')->assertOk()->assertSee('Atleta general')->assertSee($athlete->email);
    }

    public function test_deleting_coach_cascades_tenant_rows_and_preserves_personal_workouts_and_other_coaches(): void
    {
        $coach = $this->coach('remove@example.test');
        $other = $this->coach('retain@example.test');
        $client = Client::create(['coach_id' => $coach->id, 'first_name' => 'Atleta', 'is_active' => true]);
        $athlete = UserApp::create(['client_id' => $client->id, 'email' => 'athlete@example.test', 'is_active' => true]);
        $training = DB::table('training_sessions')->insertGetId([
            'coach_id' => $coach->id, 'title' => 'Prueba', 'scheduled_at' => now()->toDateString(),
            'level' => 'beginner', 'goal' => 'strength', 'type' => 'fitness',
        ]);
        $plan = DB::table('membership_plans')->insertGetId(['name' => 'Prueba']);
        $subscription = DB::table('coach_subscriptions')->insertGetId([
            'coach_id' => $coach->id, 'membership_plan_id' => $plan, 'plan_name_snapshot' => 'Prueba',
            'starts_at' => now()->toDateString(), 'ends_at' => now()->addDays(14)->toDateString(),
        ]);
        $payment = DB::table('payments')->insertGetId([
            'coach_id' => $coach->id, 'coach_subscription_id' => $subscription, 'amount' => 0, 'paid_at' => now()->toDateString(),
        ]);
        $this->get('/admin/accounts?type=athlete&athlete_type=linked')->assertOk()->assertSee($athlete->email);
        $this->get('/admin/accounts?type=athlete&athlete_type=general')->assertOk()->assertDontSee($athlete->email);
        $personal = WorkoutExecution::create([
            'uuid' => (string) Str::uuid(), 'client_execution_id' => (string) Str::uuid(),
            'owner_user_app_id' => $athlete->id, 'data_scope' => 'personal_gym',
            'start_fingerprint' => hash('sha256', 'personal'), 'status' => 'in_progress', 'revision' => 1, 'started_at' => now(),
        ]);
        $assigned = WorkoutExecution::create([
            'uuid' => (string) Str::uuid(), 'client_execution_id' => (string) Str::uuid(),
            'client_id' => $client->id, 'coach_id' => $coach->id, 'data_scope' => 'coach_assigned',
            'start_fingerprint' => hash('sha256', 'assigned'), 'status' => 'in_progress', 'revision' => 1, 'started_at' => now(),
        ]);
        $this->postJson('/admin/coaches/'.$coach->id.'/convert', ['confirm_email' => $coach->email])->assertJsonValidationErrors('account');
        $this->delete('/admin/coaches/'.$coach->id, ['confirm_email' => $coach->email])->assertRedirect('/admin/coaches');
        $this->assertDatabaseMissing('users', ['id' => $coach->id]);
        $this->assertDatabaseMissing('clients', ['id' => $client->id]);
        $this->assertDatabaseMissing('training_sessions', ['id' => $training]);
        $this->assertDatabaseMissing('coach_subscriptions', ['id' => $subscription]);
        $this->assertDatabaseMissing('payments', ['id' => $payment]);
        $this->assertDatabaseHas('membership_plans', ['id' => $plan]);
        $this->assertDatabaseMissing('workout_executions', ['id' => $assigned->id]);
        $this->assertDatabaseHas('workout_executions', ['id' => $personal->id, 'owner_user_app_id' => $athlete->id]);
        $this->assertNull($athlete->fresh()->client_id);
        $this->assertDatabaseHas('users', ['id' => $other->id]);
        $this->actingAs($other)->deleteJson('/admin/coaches/'.$other->id, ['confirm_email' => $other->email])->assertForbidden();
    }

    public function test_master_manages_athlete_roles_status_and_removal(): void
    {
        $coach = $this->coach('assign@example.test');
        $athlete = UserApp::create(['email' => 'new@example.test', 'password' => Hash::make('Password123!'), 'is_active' => true]);
        $athlete->athleteProfile()->create(['first_name' => 'Test']);
        $athlete->createToken('old');
        $url = '/admin/accounts/athletes/'.$athlete->id;
        $this->get($url.'/edit')->assertOk()->assertSee('Atleta con coach');
        $this->patch($url, ['account_type' => 'linked', 'coach_id' => $coach->id, 'is_active' => 1])->assertRedirect();
        $this->assertEquals($coach->id, $athlete->fresh()->client->coach_id);
        $this->assertDatabaseCount('personal_access_tokens', 0);
        $this->patch($url, ['account_type' => 'general', 'is_active' => 0])->assertRedirect();
        $this->assertFalse($athlete->fresh()->is_active);
        $this->assertNull($athlete->fresh()->client_id);
        $this->patch($url, ['account_type' => 'coach', 'is_active' => 1])->assertRedirect();
        $promoted = User::where('email', $athlete->email)->firstOrFail();
        $this->assertTrue($promoted->hasRole('coach'));
        $this->assertTrue(Hash::check('Password123!', $promoted->password));
        $this->assertSoftDeleted('user_apps', ['id' => $athlete->id]);
        $this->post('/admin/coaches/'.$promoted->id.'/convert', ['confirm_email' => $promoted->email])->assertRedirect();
        $this->assertNotNull($athlete->fresh());
        $this->assertNull($athlete->fresh()->promoted_coach_id);
        $this->deleteJson($url, ['confirm_email' => 'wrong@example.test'])->assertJsonValidationErrors('confirm_email');
        $this->delete($url, ['confirm_email' => $athlete->email])->assertRedirect();
        $this->assertDatabaseMissing('user_apps', ['id' => $athlete->id]);
    }

    public function test_master_archives_linked_athletes_without_deleting_the_coach_client(): void
    {
        $coach = $this->coach('linked-coach@example.test');
        $client = Client::create(['coach_id' => $coach->id, 'first_name' => 'Atleta', 'is_active' => true]);
        $athlete = UserApp::create(['client_id' => $client->id, 'email' => 'linked@example.test', 'is_active' => true]);
        $athlete->createToken('old');
        $url = '/admin/accounts/athletes/'.$athlete->id;
        $this->delete($url, ['confirm_email' => $athlete->email])->assertRedirect();
        $this->assertSoftDeleted('user_apps', ['id' => $athlete->id, 'is_active' => false, 'client_id' => null]);
        $this->assertDatabaseHas('clients', ['id' => $client->id, 'coach_id' => $coach->id, 'deleted_at' => null]);
        $this->assertDatabaseCount('personal_access_tokens', 0);
        $this->get('/admin/accounts?type=athlete')->assertOk()->assertDontSee($athlete->email);
    }

    private function coach(string $email): User
    {
        $coach = User::factory()->create(['email' => $email, 'password' => Hash::make('Password123!')]);
        $coach->assignRole(Role::findOrCreate('coach', 'web'));
        $coach->coachProfile()->create(['display_name' => 'Coach', 'status' => 'trial']);

        return $coach;
    }
}
