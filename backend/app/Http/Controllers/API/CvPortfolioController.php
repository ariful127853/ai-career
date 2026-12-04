<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\CvProfile;
use App\Models\Portfolio;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class CvPortfolioController extends Controller
{
    public function cvIndex(Request $request): JsonResponse
    {
        return response()->json([
            'data' => $request->user()->cvProfiles()->with('versions')->latest()->get(),
        ]);
    }

    public function storeCv(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'template_name' => ['sometimes', 'string', 'max:60'],
            'professional_summary' => ['nullable', 'string', 'max:3000'],
            'target_role' => ['nullable', 'string', 'max:255'],
        ]);

        $user = $request->user()->load([
            'studentProfile', 'education', 'experiences', 'languages',
            'studentSkills.skill', 'projects.technologies', 'certificates',
        ]);

        $cv = $user->cvProfiles()->create([
            'title' => $validated['title'],
            'template_name' => $validated['template_name'] ?? 'modern-clean',
            'professional_summary' => $validated['professional_summary'] ?? $user->studentProfile?->bio,
            'is_default' => $user->cvProfiles()->count() === 0,
        ]);

        $cv->versions()->create([
            'version_number' => 1,
            'target_role' => $validated['target_role'] ?? $user->studentProfile?->target_role,
            'snapshot_data' => [
                'name' => $user->name,
                'email' => $user->email,
                'profile' => $user->studentProfile,
                'summary' => $cv->professional_summary,
                'education' => $user->education,
                'experiences' => $user->experiences,
                'skills' => $user->studentSkills->map(fn ($s) => [
                    'name' => $s->skill->name,
                    'level' => $s->proficiency_level,
                ]),
                'projects' => $user->projects,
                'certificates' => $user->certificates,
                'languages' => $user->languages,
            ],
        ]);

        return response()->json(['data' => $cv->load('versions')], 201);
    }

    public function generateCvVersion(Request $request, CvProfile $cvProfile): JsonResponse
    {
        Gate::authorize('update', $cvProfile);

        $user = $request->user()->load([
            'studentProfile', 'education', 'experiences', 'languages',
            'studentSkills.skill', 'projects.technologies', 'certificates',
        ]);

        $nextVersion = ($cvProfile->versions()->max('version_number') ?? 0) + 1;
        $version = $cvProfile->versions()->create([
            'version_number' => $nextVersion,
            'target_role' => $request->input('target_role', $user->studentProfile?->target_role),
            'snapshot_data' => [
                'name' => $user->name,
                'email' => $user->email,
                'profile' => $user->studentProfile,
                'summary' => $cvProfile->professional_summary,
                'education' => $user->education,
                'experiences' => $user->experiences,
                'skills' => $user->studentSkills->map(fn ($s) => [
                    'name' => $s->skill->name,
                    'level' => $s->proficiency_level,
                ]),
                'projects' => $user->projects,
                'certificates' => $user->certificates,
                'languages' => $user->languages,
            ],
        ]);

        return response()->json(['data' => $version], 201);
    }

    public function myPortfolio(Request $request): JsonResponse
    {
        $user = $request->user();
        $portfolio = $user->portfolio()->with('sections')->firstOrCreate(
            ['user_id' => $user->id],
            [
                'slug' => \Illuminate\Support\Str::slug($user->name).'-'.$user->id,
                'title' => "{$user->name} — Digital Portfolio",
                'tagline' => $user->studentProfile?->target_role ?? 'Software & AI Portfolio',
                'is_public' => true,
            ]
        );

        return response()->json([
            'portfolio' => $portfolio->load('sections'),
            'assets' => [
                'profile' => $user->studentProfile,
                'skills' => $user->studentSkills()->with('skill')->get(),
                'projects' => $user->projects()->with('technologies')->get(),
                'certificates' => $user->certificates()->get(),
                'experiences' => $user->experiences()->get(),
                'education' => $user->education()->get(),
            ],
        ]);
    }

    public function updatePortfolio(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'title' => ['sometimes', 'string', 'max:255'],
            'tagline' => ['nullable', 'string', 'max:255'],
            'theme' => ['sometimes', 'string', 'max:60'],
            'is_public' => ['sometimes', 'boolean'],
        ]);

        $portfolio = $request->user()->portfolio()->firstOrFail();
        $portfolio->update($validated);

        return response()->json(['data' => $portfolio->fresh('sections')]);
    }

    public function publicPortfolio(string $slug): JsonResponse
    {
        $portfolio = Portfolio::where('slug', $slug)
            ->where('is_public', true)
            ->with(['sections' => fn ($q) => $q->where('is_visible', true), 'user.studentProfile', 'user.projects.technologies', 'user.certificates', 'user.studentSkills.skill'])
            ->firstOrFail();

        return response()->json(['data' => $portfolio]);
    }
}
