<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreAvatarRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AvatarController extends Controller
{
    public function store(StoreAvatarRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $disk = (string) config('uploads.documents_disk', 'local');
        $file = $request->file('avatar');
        $ext = $file->getClientOriginalExtension() ?: ($file->guessExtension() ?: 'png');
        $filename = Str::ulid()->toBase32().'.'.$ext;
        $path = Storage::disk($disk)->putFileAs("avatars/{$user->id}", $file, $filename);

        $this->cleanupExisting($user);

        $user->update([
            'avatar_disk' => $disk,
            'avatar_path' => $path,
        ]);

        return back()->with('success', 'Avatar updated.');
    }

    public function destroy(): RedirectResponse
    {
        /** @var User $user */
        $user = request()->user();
        $this->cleanupExisting($user);
        $user->update(['avatar_disk' => null, 'avatar_path' => null]);

        return back()->with('success', 'Avatar removed.');
    }

    public function show(User $user): StreamedResponse
    {
        abort_if(empty($user->avatar_path) || empty($user->avatar_disk), 404);

        return Storage::disk((string) $user->avatar_disk)->response(
            (string) $user->avatar_path,
            'avatar',
            ['Content-Type' => 'image/jpeg'],
        );
    }

    private function cleanupExisting(User $user): void
    {
        if (! empty($user->avatar_path) && ! empty($user->avatar_disk)) {
            Storage::disk((string) $user->avatar_disk)->delete((string) $user->avatar_path);
        }
    }
}
