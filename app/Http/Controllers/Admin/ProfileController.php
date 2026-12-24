<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdatePasswordRequest;
use App\Http\Requests\Admin\UpdateProfileRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Show the authenticated staff member's profile and password settings.
     */
    public function edit(): View
    {
        Gate::authorize('access-admin');

        $user = Auth::user()->load(['roles', 'profile']);

        return view('admin.pages.profile.edit')->with([
            'user' => $user,
        ]);
    }

    /**
     * Update the authenticated staff member's personal profile information.
     */
    public function update(UpdateProfileRequest $request): RedirectResponse
    {
        Gate::authorize('access-admin');

        $user = Auth::user();

        DB::transaction(function () use ($request, $user): void {
            $user->name = $request->validated('name');
            $user->email = $request->validated('email');
            $user->phone = $request->validated('phone');

            if ($request->hasFile('avatar')) {
                if ($user->avatar) {
                    Storage::disk('public')->delete($user->avatar);
                }
                $user->avatar = $request->file('avatar')->store('avatars', 'public');
            }

            $user->save();

            $user->profile()->updateOrCreate(
                ['user_id' => $user->id],
                [
                    'designation' => $request->validated('designation'),
                    'short_bio' => $request->validated('short_bio'),
                    'social_links' => $request->validated('social_links'),
                ]
            );
        });

        return redirect()->route('admin.profile.edit')->with('success', 'Your profile has been updated successfully.');
    }

    /**
     * Update the authenticated staff member's password.
     */
    public function updatePassword(UpdatePasswordRequest $request): RedirectResponse
    {
        Gate::authorize('access-admin');

        $user = Auth::user();
        $user->password = Hash::make($request->validated('password'));
        $user->save();

        return redirect()->to(route('admin.profile.edit').'#password')->with('password_success', 'Your password has been updated successfully.');
    }
}
