<?php

namespace Database\Seeders;

use App\Models\WorkoutExercise;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class WorkoutExerciseDemoSeeder extends Seeder
{
    public function run(): void
    {
        $files = glob(database_path('data/gym-exercise-demos/*.gif'));
        if (!$files) {
            throw new RuntimeException('No se encontraron GIF para importar.');
        }

        $disk = Storage::disk('local');
        foreach ($files as $file) {
            $code = pathinfo($file, PATHINFO_FILENAME);
            $result = DB::transaction(function () use ($disk, $code, $file) {
                $exercise = WorkoutExercise::whereNull('coach_id')->where('code', $code)->lockForUpdate()->first();
                if (!$exercise) {
                    return "Ejercicio ausente: {$code}";
                }
                if ($exercise->demo_gif_path && $disk->exists($exercise->demo_gif_path)) {
                    return null;
                }

                $contents = file_get_contents($file);
                if ($contents === false) {
                    throw new RuntimeException("No se pudo leer el GIF: {$code}");
                }
                $path = 'gym-exercise-demos/'.$code.'-'.hash('sha256', $contents).'.gif';
                if (!$disk->exists($path) && !$disk->put($path, $contents)) {
                    throw new RuntimeException("No se pudo guardar el GIF: {$code}");
                }

                $exercise->demo_gif_path = $path;
                $exercise->save();

                return "GIF asignado: {$code}";
            });

            if ($result) {
                $this->command?->line($result);
            }
        }
    }
}
