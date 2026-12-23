<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): View
    {
        return view('profile.edit', [
            'user' => $request->user(),
            'coachProfile' => $request->user()->hasRole('coach') ? $request->user()->coachProfile?->load('credentials') : null,
        ]);
    }

    public function updateCoach(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->hasRole('coach'), 403);

        $data = $request->validate([
            'display_name' => ['required', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:50'],
            'headline' => ['nullable', 'string', 'max:120'],
            'bio' => ['nullable', 'string', 'max:3000'],
            'specialties' => ['nullable', 'array', 'max:5'],
            'specialties.*' => ['string', 'distinct', Rule::in(['crossfit', 'strength', 'weightlifting', 'conditioning', 'mobility'])],
            'city' => ['nullable', 'string', 'max:120'],
            'state' => ['nullable', 'string', 'max:120'],
            'service_mode' => ['nullable', Rule::in(['online', 'in_person', 'both'])],
            'years_experience' => ['nullable', 'integer', 'min:0', 'max:60'],
            'facebook_url' => $this->socialUrlRules(['facebook.com', 'www.facebook.com', 'm.facebook.com'], 'Facebook'),
            'instagram_url' => $this->socialUrlRules(['instagram.com', 'www.instagram.com'], 'Instagram'),
            'youtube_url' => $this->socialUrlRules(['youtube.com', 'www.youtube.com', 'm.youtube.com'], 'YouTube'),
            'whatsapp_phone' => ['nullable', 'string', 'regex:/^\+[1-9][0-9]{7,14}$/'],
            'photo' => ['nullable', 'image', 'mimes:jpeg,png,webp', 'max:3072'],
            'wants_directory_listing' => ['sometimes', 'boolean'],
        ]);

        $profile = $user->coachProfile()->firstOrCreate(['user_id' => $user->id], [
            'display_name' => $user->name,
            'status' => 'active',
        ]);
        $previousPhoto = $profile->photo_path;
        $photo = $data['photo'] ?? null;
        unset($data['photo']);
        $data['specialties'] = $data['specialties'] ?? [];
        $data['wants_directory_listing'] = $request->boolean('wants_directory_listing');
        $data['directory_status'] = 'draft';
        $data['updated_by'] = $user->id;
        if ($photo) {
            $data['photo_path'] = $photo->store('coach-photos/'.$user->id, 'local');
        }
        $profile->update($data);
        if ($photo && $previousPhoto) {
            Storage::disk('local')->delete($previousPhoto);
        }

        return Redirect::route('profile.edit')->with('status', 'coach-profile-updated');
    }

    private function socialUrlRules(array $hosts, string $network): array
    {
        return ['nullable', 'url', 'max:500', function (string $attribute, mixed $value, $fail) use ($hosts, $network) {
            $scheme = strtolower((string) parse_url((string) $value, PHP_URL_SCHEME));
            $host = strtolower((string) parse_url((string) $value, PHP_URL_HOST));
            if ($scheme !== 'https' || !in_array($host, $hosts, true)) {
                $fail("Ingresa un enlace HTTPS válido de {$network}.");
            }
        }];
    }

    public function coachPhoto(Request $request): StreamedResponse
    {
        abort_unless($request->user()->hasRole('coach'), 403);
        $path = $request->user()->coachProfile?->photo_path;
        abort_unless($path && Storage::disk('local')->exists($path), 404);
        return Storage::disk('local')->response($path);
    }

    public function avatar(Request $request): StreamedResponse
    {
        $user = $request->user();
        $path = $user->hasRole('admin') ? $user->avatar_path
            : ($user->hasRole('coach') ? $user->coachProfile?->photo_path : null);
        abort_unless($path && Storage::disk('local')->exists($path), 404);
        $response = Storage::disk('local')->response($path);
        $response->headers->set('Cache-Control', 'private, no-store');
        return $response;
    }

    public function updateAvatar(Request $request): RedirectResponse
    {
        abort_unless($request->user()->hasRole('admin'), 403);
        $data = $request->validate([
            'avatar' => ['required', 'image', 'mimes:jpeg,png,webp', 'max:3072'],
        ]);
        $user = $request->user();
        $previous = $user->avatar_path;
        $user->avatar_path = $data['avatar']->store('user-avatars/'.$user->id, 'local');
        $user->save();
        if ($previous) {
            Storage::disk('local')->delete($previous);
        }
        return Redirect::route('profile.edit')->with('status', 'avatar-updated');
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $request->user()->fill($request->validated());

        if ($request->user()->isDirty('email')) {
            $request->user()->email_verified_at = null;
        }

        $request->user()->save();

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        // Tips retain their authors, including when archived.
        if (\Illuminate\Support\Facades\Schema::hasTable('tips') &&
            \App\Models\Tip::where('author_id', $user->id)->orWhere('coach_id', $user->id)->exists()) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'password' => 'No puedes eliminar una cuenta vinculada a Tips. Contacta al administrador para gestionar la baja de la cuenta.',
            ])->errorBag('userDeletion');
        }

        $user->delete();

        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
