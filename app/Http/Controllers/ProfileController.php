<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): View
    {
        return view('profile.edit', [
            'user' => $request->user(),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        try {
            // Lindungi akun admin utama dari perubahan data
            if ($request->user()->email === 'admin@wedding.com') {
                return Redirect::route('profile.edit')->with('error', 'Akun Administrator utama tidak dapat diubah!');
            }

            $request->user()->fill($request->validated());

            if ($request->hasFile('layar_sapa_photo')) {
                $file = $request->file('layar_sapa_photo');
                $filename = time() . '_sapa.' . $file->getClientOriginalExtension();
                if (!file_exists(public_path('uploads/users'))) {
                    mkdir(public_path('uploads/users'), 0777, true);
                }
                $file->move(public_path('uploads/users'), $filename);
                $request->user()->layar_sapa_photo = $filename;
            }

            if ($request->user()->isDirty('email')) {
                $request->user()->email_verified_at = null;
            }

            $request->user()->save();

            return Redirect::route('profile.edit')->with('status', 'profile-updated');
        } catch (\Exception $e) {
            return Redirect::route('profile.edit')->with('error', 'Gagal memperbarui profil: ' . $e->getMessage());
        }
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        try {
            // Lindungi akun admin utama dari penghapusan
            if ($request->user()->email === 'admin@wedding.com') {
                return Redirect::route('profile.edit')->with('error', 'Akun Administrator utama tidak dapat dihapus!');
            }

            $request->validateWithBag('userDeletion', [
                'password' => ['required', 'current_password'],
            ]);

            $user = $request->user();

            Auth::logout();

            $user->delete();

            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return Redirect::to('/');
        } catch (\Illuminate\Validation\ValidationException $e) {
            throw $e;
        } catch (\Exception $e) {
            return Redirect::route('profile.edit')->with('error', 'Gagal menghapus akun: ' . $e->getMessage());
        }
    }
}
