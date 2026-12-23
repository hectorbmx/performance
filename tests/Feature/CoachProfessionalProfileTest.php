<?php

namespace Tests\Feature;

use App\Models\CoachProfile;
use App\Models\CoachProfileCredential;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CoachProfessionalProfileTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        config(['database.connections.coach_profile_memory' => [
            'driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '', 'foreign_key_constraints' => true,
        ], 'cache.default' => 'array']);
        DB::setDefaultConnection('coach_profile_memory');
        foreach ([
            '2014_10_12_000000_create_users_table.php',
            '2026_01_04_234242_create_permission_tables.php',
            '2026_01_04_234310_create_coach_profiles_table.php',
            '2026_12_22_000001_add_directory_details_to_coach_profiles.php',
            '2026_12_22_000002_create_coach_profile_credentials.php',
            '2026_12_22_000003_add_social_links_to_coach_profiles.php',
            '2026_12_22_000004_add_avatar_to_users.php',
        ] as $migration) {
            (require database_path('migrations/'.$migration))->up();
        }
        Storage::fake('local');
        $this->withSession(['_token' => 'coach-profile-csrf'])
            ->withHeader('X-CSRF-TOKEN', 'coach-profile-csrf');
    }

    protected function tearDown(): void
    {
        DB::purge('coach_profile_memory');
        parent::tearDown();
    }

    private function coach(): User
    {
        $user = User::factory()->create();
        $user->assignRole(Role::findOrCreate('coach', 'web'));
        CoachProfile::create(['user_id' => $user->id, 'display_name' => $user->name, 'status' => 'active']);
        return $user;
    }

    public function test_coach_can_save_a_private_directory_draft(): void
    {
        $coach = $this->coach();
        $this->actingAs($coach)->get('/profile')->assertOk()
            ->assertSee('Perfil profesional')
            ->assertSee('Expediente profesional');
        $this->actingAs($coach)->patch('/profile/coach', [
            'display_name' => 'Coach Ana',
            'headline' => 'Entrenadora de fuerza',
            'bio' => 'Entreno a atletas de todos los niveles.',
            'specialties' => ['strength', 'mobility'],
            'city' => 'Guadalajara',
            'service_mode' => 'both',
            'years_experience' => 8,
            'wants_directory_listing' => '1',
            'facebook_url' => 'https://www.facebook.com/coach.ana',
            'instagram_url' => 'https://www.instagram.com/coach.ana',
            'youtube_url' => 'https://www.youtube.com/@coachana',
        ])->assertSessionHasNoErrors()->assertRedirect('/profile');

        $profile = $coach->coachProfile()->firstOrFail();
        $this->assertSame(['strength', 'mobility'], $profile->specialties);
        $this->assertSame('draft', $profile->directory_status);
        $this->assertTrue($profile->wants_directory_listing);
        $this->assertSame('Guadalajara', $profile->city);
        $this->assertSame('https://www.facebook.com/coach.ana', $profile->facebook_url);
        $this->assertSame('https://www.instagram.com/coach.ana', $profile->instagram_url);
        $this->assertSame('https://www.youtube.com/@coachana', $profile->youtube_url);
    }

    public function test_social_links_reject_other_sites(): void
    {
        $coach = $this->coach();
        $this->actingAs($coach)->patch('/profile/coach', [
            'display_name' => 'Coach Ana',
            'instagram_url' => 'https://instagram.com.example.test/coach.ana',
        ])->assertSessionHasErrors('instagram_url');
        $this->assertNull($coach->coachProfile()->firstOrFail()->instagram_url);
    }

    public function test_credentials_are_private_to_their_coach(): void
    {
        $owner = $this->coach();
        $other = $this->coach();
        $this->actingAs($owner)->post('/profile/coach/credentials', [
            'title' => 'CrossFit Level 1',
            'issuer' => 'CrossFit',
            'document' => UploadedFile::fake()->create('constancia.pdf', 20, 'application/pdf'),
        ])->assertSessionHasNoErrors()->assertRedirect();

        $credential = CoachProfileCredential::firstOrFail();
        $this->assertSame('pending', $credential->review_status);
        Storage::disk('local')->assertExists($credential->file_path);
        $this->actingAs($other)->get('/profile/coach/credentials/'.$credential->id)->assertForbidden();
        $this->actingAs($owner)->get('/profile/coach/credentials/'.$credential->id)->assertOk();
    }

    public function test_coach_photo_is_private_until_directory_review(): void
    {
        $coach = $this->coach();
        $this->actingAs($coach)->patch('/profile/coach', [
            'display_name' => 'Coach Ana',
            'photo' => UploadedFile::fake()->image('coach.jpg'),
        ])->assertSessionHasNoErrors()->assertRedirect('/profile');

        $profile = $coach->coachProfile()->firstOrFail();
        Storage::disk('local')->assertExists($profile->photo_path);
        $this->actingAs($coach)->get('/profile/coach/photo')->assertOk();
        $this->get('/profile/avatar')->assertOk();
        $this->actingAs(User::factory()->create())->get('/profile/coach/photo')->assertForbidden();
    }

    public function test_master_can_upload_a_private_photo_for_the_account_menu(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole(Role::findOrCreate('admin', 'web'));
        $this->actingAs($admin)->post('/profile/avatar', [
            'avatar' => UploadedFile::fake()->image('master.jpg'),
        ])->assertSessionHasNoErrors()->assertRedirect('/profile');

        $path = $admin->fresh()->avatar_path;
        $this->assertNotNull($path);
        Storage::disk('local')->assertExists($path);
        $this->get('/profile/avatar')->assertOk();
        $this->get('/profile')->assertOk()->assertSee('Foto actual de perfil');
        $this->actingAs($this->coach())->post('/profile/avatar', [
            'avatar' => UploadedFile::fake()->image('coach.jpg'),
        ])->assertForbidden();
    }
}
