<?php

namespace App\Http\Controllers;

use App\Models\Interest;
use App\Models\Portfolio;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        // Fetch all available interests for the checkboxes/tags
        $allInterests = Interest::all();
        
        // Ensure user profile exists
        $profile = $request->user()->profile ?? $request->user()->profile()->create();

        return view('profile.edit', [
            'user' => $request->user(),
            'profile' => $profile,
            'portfolios' => $request->user()->portfolios()->latest()->get(),
            'allInterests' => $allInterests,
            'userInterests' => $request->user()->interests()->pluck('interests.id')->toArray(),
        ]);
    }

    public function storePortfolios(Request $request): RedirectResponse
    {
        $items = $request->input('portfolios', []);
        $items = is_array($items) ? $items : [];
        $rules = [
            'portfolios' => ['required', 'array', 'min:1'],
            'portfolios.*' => ['required', 'array'],
        ];

        foreach ($items as $index => $item) {
            $item = is_array($item) ? $item : [];
            $rules["portfolios.$index.title"] = ['required', 'string', 'max:255'];
            $rules["portfolios.$index.type"] = ['required', Rule::in(['pdf', 'github'])];
            $rules["portfolios.$index.file"] = ['nullable', 'file', 'mimes:pdf', 'max:10240'];
            $rules["portfolios.$index.github_url"] = [
                'nullable',
                'url',
                'regex:/^https?:\/\/(www\.)?github\.com\/.+$/i',
                'max:2048',
            ];

            if (($item['type'] ?? null) === 'pdf') {
                $rules["portfolios.$index.file"][] = 'required';
            } elseif (($item['type'] ?? null) === 'github') {
                $rules["portfolios.$index.github_url"][] = 'required';
            }
        }

        $validated = $request->validate($rules);
        $user = $request->user();

        foreach ($validated['portfolios'] as $index => $item) {
            $portfolioData = [
                'title' => $item['title'],
                'type' => $item['type'],
            ];

            if ($item['type'] === 'pdf') {
                $portfolioData['file_path'] = $request->file("portfolios.$index.file")
                    ->store('portfolios', 'public');
            } else {
                $portfolioData['github_url'] = $item['github_url'];
            }

            $user->portfolios()->create($portfolioData);
        }

        return Redirect::route('profile.edit')->with('success', 'Portfolios added successfully.');
    }

    public function destroyPortfolio(Request $request, Portfolio $portfolio): RedirectResponse
    {
        abort_unless($portfolio->user_id === $request->user()->id, 404);

        if ($portfolio->file_path) {
            Storage::disk('public')->delete($portfolio->file_path);
        }

        $portfolio->delete();

        return Redirect::route('profile.edit')->with('success', 'Portfolio removed successfully.');
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();
        
        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:users,email,'.$user->id],
            'bio' => ['nullable', 'string', 'max:1000'],
            'skills' => ['nullable', 'string', 'max:500'],
            'interests' => ['required', 'array', 'min:3', 'max:5'], // Force 3-5 interests
            'avatar' => 'nullable|image|mimes:jpeg,png,webp|max:4096', // 4MB max
        ]);

        // Update User credentials
        $user->update($request->only('name', 'email'));

        // Update Profile details
        $profileData = $request->only('bio', 'skills');

        // Handle Avatar file upload safely
        if ($request->hasFile('avatar')) {
            $profileData['avatar_path'] = $request->file('avatar')->store('avatars', 'public');
        }

        $user->profile()->updateOrCreate(['user_id' => $user->id], $profileData);

        // Sync interests using the pivot table
        $user->interests()->sync($request->input('interests'));

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        Auth::logout();
        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }

    public function updateAvatar(Request $request): RedirectResponse
    {
        $request->validate([
            'avatar' => ['nullable', 'image', 'mimes:jpeg,png,webp', 'max:2048'],
        ]);

        if ($request->hasFile('avatar')) {
            $request->user()->profile()->updateOrCreate(
                ['user_id' => $request->user()->id],
                ['avatar_path' => $request->file('avatar')->store('avatars', 'public')]
            );
        }

        return back()->with('success', 'Profile updated successfully.');
    }
}