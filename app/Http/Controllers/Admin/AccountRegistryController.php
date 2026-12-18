<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\UserApp;
use App\Services\MasterAthleteAccountManagement;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class AccountRegistryController extends Controller
{
    public function edit(UserApp $athlete)
    {
        $athlete->load(['athleteProfile', 'client.coach']);
        $availableCoaches = User::role('coach')->orderBy('name')->get(['id', 'name', 'email']);
        return view('admin.accounts.athlete-edit', compact('athlete', 'availableCoaches'));
    }

    public function update(Request $request, UserApp $athlete, MasterAthleteAccountManagement $accounts)
    {
        $data = $request->validate([
            'account_type' => 'required|in:general,linked,coach',
            'coach_id' => 'required_if:account_type,linked|nullable|integer',
            'is_active' => 'required|boolean',
            'password' => 'nullable|string|min:8|max:255',
        ]);
        $accounts->update($athlete, $data, $request->user()->id);
        return redirect()->route('admin.accounts.index', ['type' => $data['account_type'] === 'coach' ? 'coach' : 'athlete'])
            ->with('success', 'Cuenta actualizada correctamente.');
    }

    public function destroy(Request $request, UserApp $athlete, MasterAthleteAccountManagement $accounts)
    {
        $request->validate(['confirm_email' => 'required|string']);
        if (mb_strtolower(trim($request->confirm_email)) !== mb_strtolower($athlete->email)) {
            throw ValidationException::withMessages(['confirm_email' => 'El correo no coincide con la cuenta.']);
        }
        $deleted = $accounts->delete($athlete);
        return redirect()->route('admin.accounts.index', ['type' => 'athlete'])
            ->with('success', $deleted ? 'Cuenta de atleta eliminada definitivamente.' : 'Cuenta de atleta eliminada del registro activo. Se conserva su historial.');
    }

    public function index(Request $request)
    {
        $filters = $request->validate(['type' => 'sometimes|in:coach,athlete', 'search' => 'nullable|string|max:100',
            'athlete_type' => 'sometimes|nullable|in:general,linked']);
        $type = $filters['type'] ?? 'athlete';
        $search = trim($filters['search'] ?? '');
        $athleteType = $filters['athlete_type'] ?? '';
        $coaches = $type === 'coach'
            ? User::role('coach')->with(['coachProfile', 'latestSubscription'])
                ->when($search !== '', fn ($query) => $query->where(fn ($row) => $row->where('name', 'like', '%'.$search.'%')->orWhere('email', 'like', '%'.$search.'%')))
                ->latest('id')->paginate(20)->withQueryString()
            : null;
        $athletes = $type === 'athlete'
            ? UserApp::with(['athleteProfile', 'client.coach'])
                ->when($athleteType === 'general', fn ($query) => $query->whereNull('client_id'))
                ->when($athleteType === 'linked', fn ($query) => $query->whereNotNull('client_id'))
                ->when($search !== '', fn ($query) => $query
                ->where(fn ($row) => $row->where('email', 'like', '%'.$search.'%')
                    ->orWhereHas('athleteProfile', fn ($profile) => $profile->where('first_name', 'like', '%'.$search.'%')->orWhere('last_name', 'like', '%'.$search.'%'))))
                ->latest('id')->paginate(20)->withQueryString()
            : null;

        return view('admin.accounts.index', compact('type', 'search', 'athleteType', 'coaches', 'athletes'));
    }
}
