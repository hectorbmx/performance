<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;
use RuntimeException;

class DemoCoachDirectorySeeder extends Seeder
{
    public function run(): void
    {
        $role = Role::findOrCreate('coach', 'web');
        $examples = [
            ['Ana Morales', 'Fuerza para todos los niveles', 'Acompaño a personas que quieren ganar fuerza con técnica y constancia.', ['strength', 'mobility'], 'Guadalajara', 'Jalisco', 'both', 8, '#566bd6'],
            ['Bruno Salazar', 'CrossFit y acondicionamiento', 'Diseño sesiones de CrossFit adaptables para mejorar tu capacidad física día a día.', ['crossfit', 'conditioning'], 'Ciudad de México', 'Ciudad de México', 'both', 10, '#d26a54'],
            ['Carla Méndez', 'Levantamiento olímpico', 'Trabajo cargada, arranque y fuerza con progresiones claras para cada atleta.', ['weightlifting', 'strength'], 'Monterrey', 'Nuevo León', 'in_person', 9, '#9368b8'],
            ['Diego Navarro', 'Movimiento y movilidad', 'Mi enfoque combina movilidad, control corporal y entrenamiento sostenible.', ['mobility', 'conditioning'], 'Querétaro', 'Querétaro', 'online', 7, '#478f9b'],
            ['Elena Ruiz', 'CrossFit para principiantes', 'Te ayudo a iniciar en CrossFit a tu ritmo, con buena técnica y objetivos realistas.', ['crossfit', 'strength'], 'Puebla', 'Puebla', 'both', 6, '#be6f91'],
            ['Fernando Ibarra', 'Fuerza y rendimiento', 'Programo fuerza y acondicionamiento para atletas recreativos y competitivos.', ['strength', 'conditioning'], 'Mérida', 'Yucatán', 'online', 12, '#5a8c63'],
            ['Gabriela Torres', 'Acondicionamiento funcional', 'Entrenamientos funcionales para mejorar resistencia, energía y confianza.', ['conditioning', 'mobility'], 'León', 'Guanajuato', 'both', 5, '#cb8d44'],
            ['Hugo Castillo', 'Técnica de halterofilia', 'Enseño fundamentos de levantamiento olímpico y progresiones de fuerza.', ['weightlifting', 'strength'], 'Tijuana', 'Baja California', 'in_person', 11, '#567ba8'],
            ['Isabel Vega', 'CrossFit y movilidad', 'Combino WODs escalables con trabajo de movilidad para entrenar mejor cada semana.', ['crossfit', 'mobility'], 'Oaxaca', 'Oaxaca', 'online', 7, '#b66d60'],
            ['Javier Luna', 'Entrenamiento de fuerza', 'Planes de fuerza sencillos y medibles para avanzar de forma constante.', ['strength', 'conditioning'], 'Zapopan', 'Jalisco', 'both', 9, '#6770aa'],
        ];

        foreach ($examples as $index => [$name, $headline, $bio, $specialties, $city, $state, $mode, $years, $color]) {
            $email = sprintf('coach-demo-%02d@example.test', $index + 1);
            $user = User::firstOrCreate(['email' => $email], [
                'name' => $name,
                'password' => Hash::make(Str::random(48)),
                'email_verified_at' => now(),
            ]);
            $profile = $user->coachProfile;
            if (!$user->wasRecentlyCreated && (!$profile || !$profile->is_demo)) {
                throw new RuntimeException("El correo {$email} pertenece a un perfil real. No se modificó.");
            }
            $user->assignRole($role);
            $path = sprintf('coach-directory-demo/%02d.svg', $index + 1);
            $initials = collect(explode(' ', $name))->take(2)->map(fn ($part) => mb_substr($part, 0, 1))->implode('');
            Storage::disk('local')->put($path, '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 480 480"><rect width="480" height="480" fill="'
                .$color.'"/><circle cx="240" cy="193" r="92" fill="#fff" fill-opacity=".23"/><path d="M73 480c15-118 73-172 167-172s152 54 167 172" fill="#fff" fill-opacity=".23"/><text x="240" y="253" text-anchor="middle" fill="#fff" font-size="88" font-family="Arial,sans-serif" font-weight="700">'
                .$initials.'</text></svg>');
            $user->coachProfile()->updateOrCreate(['user_id' => $user->id], [
                'display_name' => $name,
                'headline' => $headline,
                'bio' => $bio,
                'specialties' => $specialties,
                'city' => $city,
                'state' => $state,
                'service_mode' => $mode,
                'years_experience' => $years,
                'photo_path' => $path,
                'wants_directory_listing' => true,
                'directory_status' => 'approved',
                'is_demo' => true,
                'status' => 'active',
            ]);
        }
    }
}
