<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $skills = $user->studentSkills()->with('skill.category')->get();
        $recommendations = $user->careerRecommendations()->with('career')->orderByDesc('match_score')->take(4)->get();
        $roadmaps = $user->roadmaps()->with('steps')->get();
        $confirmedMemories = $user->careerMemories()->where('status', 'confirmed')->count();
        $draftMemories = $user->careerMemories()->where('status', 'draft')->count();

        return response()->json([
            'stats' => [
                'skills_count' => $skills->count(),
                'projects_count' => $user->projects()->count(),
                'certificates_count' => $user->certificates()->count(),
                'confirmed_memories_count' => $confirmedMemories,
                'draft_memories_count' => $draftMemories,
                'applications_count' => $user->jobApplications()->count(),
                'assessments_completed' => $user->assessmentResults()->count(),
                'profile_completeness' => $user->studentProfile?->profile_completeness ?? 0,
            ],
            'skill_chart' => $skills->map(fn ($s) => [
                'name' => $s->skill->name,
                'proficiency' => $s->proficiency_level,
                'category' => $s->skill->category?->name ?? 'General',
            ])->values(),
            'top_recommendations' => $recommendations,
            'active_roadmaps' => $roadmaps,
            'recent_timeline' => $user->careerTimeline()->orderByDesc('event_date')->take(6)->get(),
            'unread_notifications' => $user->appNotifications()->whereNull('read_at')->latest()->take(5)->get(),
        ]);
    }
}
