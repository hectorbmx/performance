<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\User;
use App\Models\UserApp;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CoachClientRecreationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(\App\Http\Middleware\VerifyCsrfToken::class);
        $this->withoutMiddleware(\App\Http\Middleware\EnsureCoachSubscriptionIsActive::class);
        config(['database.connections.client_recreation_test' => [
            'driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '', 'foreign_key_constraints' => true,
        ]]);
        DB::setDefaultConnection('client_recreation_test');

        foreach ([
            '2014_10_12_000000_create_users_table.php',
            '2026_01_05_044105_create_clients_table.php',
            '2026_01_05_230635_create_users_app.php',
            '2026_01_06_022715_rename_users_app_to_user_apps_table.php',
        ] as $file) {
            (require database_path('migrations/'.$file))->up();
        }
        foreach (['client_memberships', 'client_payments', 'client_metric_records', 'client_body_records'] as $table) {
            Schema::create($table, function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('client_id');
                $table->softDeletes();
            });
        }
        Schema::create('athlete_profiles', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_app_id');
        });
        Schema::create('personal_access_tokens', function (Blueprint $table): void {
            $table->id();
            $table->morphs('tokenable');
        });
        Schema::create('user_devices', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_id');
        });
        Schema::create('athlete_email_actions', function (Blueprint $table): void {
            $table->string('email');
            $table->string('purpose');
            $table->primary(['email', 'purpose']);
        });
        Schema::create('athlete_setup_tokens', function (Blueprint $table): void {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });
    }

    protected function tearDown(): void
    {
        DB::purge('client_recreation_test');
        parent::tearDown();
    }

    public function test_deleted_unactivated_client_can_be_created_again_with_a_new_account(): void
    {
        $coach = $this->coach();
        $oldClient = Client::create([
            'coach_id' => $coach->id, 'first_name' => 'Anterior', 'email' => 'athlete@example.test',
        ]);
        $oldAccount = UserApp::create([
            'client_id' => $oldClient->id, 'email' => $oldClient->email, 'is_active' => true,
        ]);
        $oldClient->delete();

        $this->actingAs($coach)->post(route('coach.clients.store'), [
            'first_name' => 'Nuevo', 'last_name' => 'Atleta', 'email' => 'athlete@example.test',
        ])->assertRedirect(route('coach.clients.index'))->assertSessionHas('setup_password_url');

        $newClient = Client::where('email', 'athlete@example.test')->firstOrFail();
        $this->assertNotSame($oldClient->id, $newClient->id);
        $this->assertSame('Nuevo', $newClient->first_name);
        $this->assertNull(Client::withTrashed()->find($oldClient->id));
        $this->assertNull(UserApp::withTrashed()->find($oldAccount->id));
        $this->assertSame($newClient->id, UserApp::where('email', $newClient->email)->firstOrFail()->client_id);
    }

    public function test_deleted_client_with_activated_account_cannot_be_replaced(): void
    {
        $coach = $this->coach();
        $client = Client::create([
            'coach_id' => $coach->id, 'first_name' => 'Anterior', 'email' => 'active@example.test',
        ]);
        UserApp::create([
            'client_id' => $client->id, 'email' => $client->email,
            'password' => bcrypt('already-active'), 'is_active' => true,
        ]);
        $client->delete();

        $this->actingAs($coach)->post(route('coach.clients.store'), [
            'first_name' => 'Nuevo', 'email' => 'active@example.test',
        ])->assertSessionHasErrors('email');

        $this->assertNotNull(Client::withTrashed()->find($client->id));
        $this->assertSame(1, UserApp::where('email', 'active@example.test')->count());
    }

    public function test_deleted_client_with_payment_history_cannot_be_replaced(): void
    {
        $coach = $this->coach();
        $client = Client::create([
            'coach_id' => $coach->id, 'first_name' => 'Anterior', 'email' => 'paid@example.test',
        ]);
        UserApp::create(['client_id' => $client->id, 'email' => $client->email, 'is_active' => true]);
        DB::table('client_payments')->insert(['client_id' => $client->id]);
        $client->delete();

        $this->actingAs($coach)->post(route('coach.clients.store'), [
            'first_name' => 'Nuevo', 'email' => 'paid@example.test',
        ])->assertSessionHasErrors('email');

        $this->assertNotNull(Client::withTrashed()->find($client->id));
        $this->assertSame(1, DB::table('client_payments')->where('client_id', $client->id)->count());
    }

    private function coach(): User
    {
        $coach = User::factory()->create();
        $coach->setRelation('roles', new \Illuminate\Database\Eloquent\Collection([
            new \Spatie\Permission\Models\Role(['name' => 'coach', 'guard_name' => 'web']),
        ]));

        return $coach;
    }
}
