<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateProfileRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProfileController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $user = $request->user()->load([
            'studentProfile',
            'education',
            'experiences',
            'languages',
            'studentSkills.skill.category',
        ]);

        return response()->json(['data' => $user]);
    }

    public function update(UpdateProfileRequest $request): JsonResponse
    {
        $user = $request->user();
        if ($request->filled('name')) {
            $user->update(['name' => $request->string('name')]);
        }

        $profile = $user->studentProfile()->firstOrCreate(['user_id' => $user->id]);
        $profileData = $request->safe()->except(['name']);
        $profile->fill($profileData);

        $filledFields = collect(['headline', 'bio', 'university', 'degree_program', 'target_role', 'github_url', 'linkedin_url'])
            ->filter(fn ($field) => ! empty($profile->{$field}))
            ->count();
        $profile->profile_completeness = min(100, (int) round(($filledFields / 7) * 100));
        $profile->save();

        return response()->json(['data' => $profile->fresh()]);
    }

    public function storeEducation(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'institution' => ['required', 'string', 'max:255'],
            'degree' => ['required', 'string', 'max:255'],
            'field_of_study' => ['nullable', 'string', 'max:255'],
            'start_date' => ['required', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'is_current' => ['sometimes', 'boolean'],
            'grade' => ['nullable', 'string', 'max:30'],
            'description' => ['nullable', 'string', 'max:2000'],
        ]);

        $record = $request->user()->education()->create($validated);

        return response()->json(['data' => $record], 201);
    }

    public function destroyEducation(Request $request, int $id): JsonResponse
    {
        $record = $request->user()->education()->findOrFail($id);
        $record->delete();

        return response()->json(['message' => 'Education record deleted.']);
    }

    public function storeExperience(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'company' => ['required', 'string', 'max:255'],
            'role_title' => ['required', 'string', 'max:255'],
            'employment_type' => ['required', 'in:internship,part_time,full_time,freelance,volunteer'],
            'location' => ['nullable', 'string', 'max:255'],
            'start_date' => ['required', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'is_current' => ['sometimes', 'boolean'],
            'description' => ['nullable', 'string', 'max:3000'],
        ]);

        $record = $request->user()->experiences()->create($validated);

        return response()->json(['data' => $record], 201);
    }

    public function destroyExperience(Request $request, int $id): JsonResponse
    {
        $record = $request->user()->experiences()->findOrFail($id);
        $record->delete();

        return response()->json(['message' => 'Experience record deleted.']);
    }

    public function storeLanguage(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'proficiency' => ['required', 'in:elementary,limited_working,professional_working,full_professional,native'],
        ]);

        $record = $request->user()->languages()->updateOrCreate(
            ['name' => $validated['name']],
            ['proficiency' => $validated['proficiency']]
        );

        return response()->json(['data' => $record], 201);
    }

    public function destroyLanguage(Request $request, int $id): JsonResponse
    {
        $record = $request->user()->languages()->findOrFail($id);
        $record->delete();

        return response()->json(['message' => 'Language deleted.']);
    }
}
