<?php

namespace App\Services;

use App\Models\Client;
use App\Models\User;
use App\Models\UserApp;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class MasterAthleteAccountManagement
{
    public function update(UserApp $athlete, array $data, int $masterId): void
    {
        DB::transaction(function () use ($athlete, $data, $masterId) {
            $athlete = UserApp::whereKey($athlete->id)->lockForUpdate()->firstOrFail();
            $athlete->load(['athleteProfile', 'client']);
            if (DB::table('athlete_account_deletions')->where('user_app_id', $athlete->id)->where('status', '!=', 'completed')->exists()) {
                throw ValidationException::withMessages(['account_type' => 'La cuenta tiene una solicitud de eliminación pendiente.']);
            }
            $clientId = null;
            if ($data['account_type'] === 'linked') {
                $coach = User::role('coach')->whereKey($data['coach_id'])->lockForUpdate()->first();
                if (!$coach || $coach->hasRole('admin')) {
                    throw ValidationException::withMessages(['coach_id' => 'Selecciona un coach válido.']);
                }
                $clientId = $this->findClient($athlete, $coach)->id;
            }

            if ($athlete->client_id != $clientId) {
                $this->checkMembership($athlete);
                $athlete->client_id = $clientId;
                $athlete->stripe_customer_id = null;
                $athlete->stripe_customer_account_id = null;
            }
            $athlete->is_active = $data['is_active'];
            if ($data['account_type'] === 'coach') {
                $this->promote($athlete, $data, $masterId);
            } else {
                if ($athlete->isDirty()) {
                    $athlete->tokens()->delete();
                }
                $athlete->save();
            }
        });
    }

    private function findClient(UserApp $athlete, User $coach): Client
    {
        if ($athlete->client?->coach_id === $coach->id) {
            return $athlete->client;
        }
        $client = Client::withTrashed()->where('coach_id', $coach->id)
            ->whereRaw('LOWER(email) = ?', [mb_strtolower($athlete->email)])->lockForUpdate()->first();
        if ($client) {
            if ($client->trashed() || UserApp::withTrashed()->where('client_id', $client->id)->whereKeyNot($athlete->id)->exists()) {
                throw ValidationException::withMessages(['coach_id' => 'La ficha de ese correo está eliminada o asociada a otra cuenta. Revisa la ficha antes de vincularla.']);
            }
            return $client;
        }
        return Client::create([
            'coach_id' => $coach->id,
            'first_name' => $athlete->athleteProfile?->first_name ?? $athlete->client?->first_name ?? 'Atleta',
            'last_name' => $athlete->athleteProfile?->last_name ?? $athlete->client?->last_name,
            'email' => $athlete->email,
            'is_active' => true,
        ]);
    }

    private function promote(UserApp $athlete, array $data, int $masterId): void
    {
        if (User::whereRaw('LOWER(email) = ?', [mb_strtolower($athlete->email)])->exists()) {
            throw ValidationException::withMessages(['account_type' => 'Ya existe una cuenta web con ese correo.']);
        }
        $password = $athlete->getAuthPassword() ?: (isset($data['password']) ? Hash::make($data['password']) : null);
        if (!$password) {
            throw ValidationException::withMessages(['password' => 'Establece una contraseña para la cuenta de coach.']);
        }
        $name = trim(($athlete->athleteProfile?->first_name ?? $athlete->client?->first_name ?? '').' '.($athlete->athleteProfile?->last_name ?? $athlete->client?->last_name ?? '')) ?: $athlete->email;
        $coach = User::create(['name' => $name, 'email' => $athlete->email, 'password' => $password, 'email_verified_at' => $athlete->email_verified_at]);
        $coach->assignRole('coach');
        $coach->coachProfile()->create([
            'display_name' => $name, 'status' => $data['is_active'] ? 'active' : 'inactive',
            'created_by' => $masterId, 'updated_by' => $masterId,
        ]);
        $athlete->promoted_coach_id = $coach->id;
        $athlete->is_active = false;
        $athlete->save();
        $athlete->tokens()->delete();
        $athlete->delete();
    }

    public function delete(UserApp $athlete): bool
    {
        return DB::transaction(function () use ($athlete) {
            $athlete = UserApp::whereKey($athlete->id)->lockForUpdate()->firstOrFail();
            $this->checkMembership($athlete);
            $athlete->tokens()->delete();
            if (!$athlete->client_id && !$this->hasTrainingHistory($athlete)) {
                $athlete->athleteProfile()->delete();
                if (Schema::hasTable('user_devices')) $athlete->devices()->delete();
                if (Schema::hasTable('push_notifications')) DB::table('push_notifications')->where('user_id', $athlete->id)->delete();
                if (Schema::hasTable('notifications')) DB::table('notifications')->where('notifiable_type', $athlete->getMorphClass())->where('notifiable_id', $athlete->id)->delete();
                DB::table('athlete_email_actions')->where('email', mb_strtolower($athlete->email))->delete();
                DB::table('athlete_setup_tokens')->where('email', $athlete->email)->delete();
                $athlete->forceDelete();
                return true;
            }
            $athlete->is_active = false;
            $athlete->client_id = null;
            $athlete->save();
            $athlete->delete();
            return false;
        });
    }

    private function hasTrainingHistory(UserApp $athlete): bool
    {
        foreach (['workout_executions', 'workout_max_records', 'workout_exercise_goals', 'workout_load_suggestions'] as $table) {
            if (DB::table($table)->where('owner_user_app_id', $athlete->id)->exists()) return true;
        }
        foreach (['workout_sync_operations', 'workout_max_records', 'workout_exercise_goals', 'athlete_gym_preferences', 'workout_ownership_claims'] as $table) {
            if (DB::table($table)->where('user_app_id', $athlete->id)->exists()) return true;
        }
        return false;
    }

    private function checkMembership(UserApp $athlete): void
    {
        if ($athlete->client_id && Schema::hasColumn('client_memberships', 'stripe_subscription_id')
            && DB::table('client_memberships')->where('client_id', $athlete->client_id)->whereNotNull('stripe_subscription_id')
                ->where(fn ($query) => $query->whereNull('stripe_status')->orWhereNotIn('stripe_status', ['canceled', 'incomplete_expired']))->exists()) {
            throw ValidationException::withMessages(['account_type' => 'La membresía de Stripe debe finalizarse antes de desvincular o eliminar esta cuenta.']);
        }
    }
}
