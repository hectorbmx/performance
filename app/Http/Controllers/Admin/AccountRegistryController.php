<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\UserApp;
use Illuminate\Http\Request;

class AccountRegistryController extends Controller
{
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
