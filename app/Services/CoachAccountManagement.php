<?php

namespace App\Services;

use App\Models\User;
use App\Models\UserApp;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class CoachAccountManagement
{
    public function summary(User $coach): array
    {
        $coachId = $coach->id;

        return [
            'clients' => DB::table('clients')->where('coach_id', $coachId)->count(),
            'athletes' => DB::table('user_apps')->whereIn('client_id', DB::table('clients')->where('coach_id', $coachId)->select('id'))->count(),
            'trainings' => DB::table('training_sessions')->where('coach_id', $coachId)->count(),
            'subscriptions' => DB::table('coach_subscriptions')->where('coach_id', $coachId)->count(),
            'payments' => DB::table('payments')->where('coach_id', $coachId)->count(),
            'existing_athlete' => UserApp::withTrashed()->whereRaw('LOWER(email) = ?', [mb_strtolower($coach->email)])
                ->where(fn ($query) => $query->whereNull('promoted_coach_id')->orWhere('promoted_coach_id', '!=', $coachId))->exists(),
        ];
    }

    public function manage(User $coach, bool $convert): ?UserApp
    {
        try {
            return DB::transaction(function () use ($coach, $convert) {
                $coach = User::whereKey($coach->id)->lockForUpdate()->firstOrFail();
                abort_unless($coach->hasRole('coach') && !$coach->hasRole('admin'), 404);
                $summary = $this->summary($coach);
                $this->checkExternalSubscriptions($coach->id);
                $athlete = null;

                if ($convert) {
                    if ($summary['clients'] || $summary['trainings'] || $summary['payments'] || $summary['existing_athlete']) {
                        throw ValidationException::withMessages(['account' => 'La conversión requiere una cuenta sin clientes, entrenamientos, pagos ni otra cuenta de atleta con ese correo.']);
                    }
                    $names = preg_split('/\s+/u', trim($coach->name), 2);
                    $athlete = UserApp::withTrashed()->where('promoted_coach_id', $coach->id)->lockForUpdate()->first() ?? new UserApp();
                    $athlete->fill([
                        'email' => mb_strtolower($coach->email),
                        'password' => $coach->getAuthPassword(),
                        'client_id' => null,
                        'is_active' => true,
                        'self_registered_at' => $athlete->self_registered_at ?? $coach->created_at ?? now(),
                        'email_verified_at' => $coach->email_verified_at,
                        'activated_at' => $coach->email_verified_at,
                    ]);
                    $athlete->promoted_coach_id = null;
                    $athlete->save();
                    if ($athlete->trashed()) {
                        $athlete->restore();
                    }
                    $athlete->athleteProfile()->firstOrCreate([], [
                        'first_name' => mb_substr($names[0] ?: 'Atleta', 0, 100),
                        'last_name' => isset($names[1]) ? mb_substr($names[1], 0, 100) : null,
                    ]);
                }

                $this->removeCoachData($coach);

                return $athlete;
            }, 3);
        } catch (QueryException $error) {
            if (in_array((string) $error->getCode(), ['23000', '23503'], true)) {
                throw ValidationException::withMessages(['account' => 'La cuenta tiene dependencias que deben revisarse antes de eliminarla. La operación no se aplicó.']);
            }
            throw $error;
        }
    }

    private function checkExternalSubscriptions(int $coachId): void
    {
        foreach (['coach_subscriptions', 'client_memberships'] as $table) {
            if (Schema::hasColumn($table, 'stripe_subscription_id') && DB::table($table)->where('coach_id', $coachId)
                ->whereNotNull('stripe_subscription_id')
                ->where(fn ($query) => $query->whereNull('stripe_status')->orWhereNotIn('stripe_status', ['canceled', 'incomplete_expired']))->exists()) {
                throw ValidationException::withMessages(['account' => 'Hay suscripciones vinculadas a Stripe. Deben finalizarse allí antes de borrar esta cuenta.']);
            }
        }
    }

    private function removeCoachData(User $coach): void
    {
        $id = $coach->id;
        $clients = DB::table('clients')->where('coach_id', $id)->pluck('id');
        // Personal athlete identities and their own workout histories survive removal of the coaching tenant.
        DB::table('user_apps')->whereIn('client_id', $clients)->update(['client_id' => null]);

        if (Schema::hasTable('workout_executions')) {
            $executions = DB::table('workout_executions')->where('coach_id', $id)->pluck('id');
            $sets = DB::table('workout_execution_sets')->whereIn('workout_execution_id', $executions)->pluck('id');
            $operations = DB::table('workout_sync_operations')->whereIn('workout_execution_id', $executions)->pluck('id');
            $maxes = DB::table('workout_max_records')->where('coach_id', $id)->pluck('id');
            DB::table('workout_max_records')->whereIn('id', $maxes)->update(['supersedes_id' => null]);
            DB::table('workout_max_records')->whereIn('id', $maxes)->delete();
            foreach (['workout_exercise_goals', 'workout_load_suggestions', 'workout_athlete_settings'] as $table) {
                DB::table($table)->where('coach_id', $id)->delete();
            }
            foreach (['workout_max_records', 'workout_exercise_goals'] as $table) {
                DB::table($table)->where('recorded_by_coach_id', $id)->update(['recorded_by_coach_id' => null]);
            }
            DB::table('workout_set_revisions')->whereIn('workout_execution_set_id', $sets)->delete();
            DB::table('workout_prescription_revisions')->whereIn('workout_execution_id', $executions)->delete();
            DB::table('workout_sync_operations')->whereIn('id', $operations)->delete();
            DB::table('workout_execution_sets')->whereIn('id', $sets)->delete();
            DB::table('workout_execution_prescriptions')->whereIn('workout_execution_id', $executions)->delete();
            DB::table('workout_executions')->whereIn('id', $executions)->delete();
        }
        if (Schema::hasTable('workout_exercises')) {
            $exercises = DB::table('workout_exercises')->where('coach_id', $id)->pluck('id');
            if (Schema::hasTable('workout_catalog_reviews')) {
                DB::table('workout_catalog_reviews')->whereIn('workout_exercise_id', $exercises)->delete();
            }
            DB::table('workout_exercise_terms')->whereIn('workout_exercise_id', $exercises)->delete();
            DB::table('workout_exercises')->whereIn('id', $exercises)->delete();
        }
        if (Schema::hasTable('tips')) {
            DB::table('tips')->where('coach_id', $id)->orWhere('author_id', $id)->delete();
        }
        DB::table('training_sessions')->where('coach_id', $id)->delete();
        foreach (['library_videos', 'units', 'training_metrics'] as $table) {
            if (Schema::hasColumn($table, 'coach_id')) {
                DB::table($table)->where('coach_id', $id)->delete();
            }
        }
        $coach->tokens()->delete();
        $coach->roles()->detach();
        $coach->permissions()->detach();
        if (Schema::hasTable('notifications')) {
            DB::table('notifications')->where('notifiable_type', $coach->getMorphClass())->where('notifiable_id', $id)->delete();
        }
        // The remaining tenant tables have database cascade relations to users/clients.
        $coach->delete();
    }
}
