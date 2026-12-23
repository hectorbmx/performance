<?php

namespace App\Http\Controllers\Api\V1\App;

use App\Http\Controllers\Controller;
use App\Models\CoachProfile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CoachDirectoryController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:24'],
        ]);
        $search = trim($filters['q'] ?? '');
        $profiles = $this->visible()
            ->when($search !== '', fn ($query) => $query->where(function ($query) use ($search) {
                $term = '%'.str_replace(['%', '_'], ['\\%', '\\_'], $search).'%';
                $query->where('display_name', 'like', $term)
                    ->orWhere('headline', 'like', $term)
                    ->orWhere('bio', 'like', $term)
                    ->orWhere('specialties', 'like', $term)
                    ->orWhere('city', 'like', $term);
            }))
            ->orderBy('is_demo')
            ->orderBy('display_name')
            ->paginate($filters['per_page'] ?? 12);

        return response()->json([
            'data' => $profiles->getCollection()->map(fn ($profile) => $this->card($profile))->values(),
            'meta' => [
                'current_page' => $profiles->currentPage(),
                'last_page' => $profiles->lastPage(),
                'per_page' => $profiles->perPage(),
                'total' => $profiles->total(),
            ],
        ])->header('Cache-Control', 'private, no-store');
    }

    public function photo(int $coach): StreamedResponse
    {
        $profile = $this->visible()->findOrFail($coach);
        abort_unless($profile->photo_path && Storage::disk('local')->exists($profile->photo_path), 404);
        $response = Storage::disk('local')->response($profile->photo_path);
        $response->headers->set('Cache-Control', 'private, no-store');
        return $response;
    }

    private function visible()
    {
        return CoachProfile::query()
            ->where('status', 'active')
            ->where('wants_directory_listing', true)
            ->where('directory_status', 'approved')
            ->whereHas('user', fn ($query) => $query->role('coach')->whereNotNull('email_verified_at'));
    }

    private function card(CoachProfile $profile): array
    {
        return [
            'id' => $profile->id,
            'display_name' => $profile->display_name,
            'headline' => $profile->headline,
            'bio' => Str::limit(trim($profile->bio ?? ''), 300),
            'specialties' => $profile->specialties ?? [],
            'city' => $profile->city,
            'state' => $profile->state,
            'service_mode' => $profile->service_mode,
            'years_experience' => $profile->years_experience,
            'has_photo' => (bool) $profile->photo_path,
            'facebook_url' => $profile->facebook_url,
            'instagram_url' => $profile->instagram_url,
            'youtube_url' => $profile->youtube_url,
            'whatsapp_url' => $profile->whatsapp_phone
                ? 'https://wa.me/'.preg_replace('/\D/', '', $profile->whatsapp_phone) : null,
            'is_demo' => $profile->is_demo,
        ];
    }
}
