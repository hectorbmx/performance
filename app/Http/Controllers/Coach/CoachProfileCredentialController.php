<?php

namespace App\Http\Controllers\Coach;

use App\Http\Controllers\Controller;
use App\Models\CoachProfileCredential;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CoachProfileCredentialController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()->hasRole('coach'), 403);
        $data = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'issuer' => ['nullable', 'string', 'max:150'],
            'issued_on' => ['nullable', 'date', 'before_or_equal:today'],
            'document' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ]);
        $profile = $request->user()->coachProfile;
        abort_unless($profile, 404);
        $file = $data['document'];
        $path = $file->storeAs('coach-credentials/'.$profile->id, Str::uuid().'.'.$file->extension(), 'local');
        $profile->credentials()->create([
            'title' => $data['title'],
            'issuer' => $data['issuer'] ?? null,
            'issued_on' => $data['issued_on'] ?? null,
            'file_path' => $path,
            'original_name' => $file->getClientOriginalName(),
            'review_status' => 'pending',
        ]);
        return back()->with('status', 'credential-uploaded');
    }

    public function download(Request $request, CoachProfileCredential $credential): StreamedResponse
    {
        abort_unless($request->user()->hasRole('coach') && $credential->coachProfile?->user_id === $request->user()->id, 403);
        abort_unless(Storage::disk('local')->exists($credential->file_path), 404);
        return Storage::disk('local')->download($credential->file_path, $credential->original_name);
    }

    public function destroy(Request $request, CoachProfileCredential $credential): RedirectResponse
    {
        abort_unless($request->user()->hasRole('coach') && $credential->coachProfile?->user_id === $request->user()->id, 403);
        abort_unless($credential->review_status === 'pending', 403);
        Storage::disk('local')->delete($credential->file_path);
        $credential->delete();
        return back()->with('status', 'credential-deleted');
    }
}
