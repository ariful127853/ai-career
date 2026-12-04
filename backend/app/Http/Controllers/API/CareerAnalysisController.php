<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Career;
use App\Models\Course;
use App\Models\Roadmap;
use App\Models\RoadmapStep;
use App\Services\CareerAnalysisService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class CareerAnalysisController extends Controller
{
    public function __construct(private readonly CareerAnalysisService $analysisService) {}

    public function recommendations(Request $request): JsonResponse
    {
        $recs = $request->user()
            ->careerRecommendations()
            ->with('career.skills')
            ->orderByDesc('match_score')
            ->get();

        if ($recs->isEmpty()) {
            $this->analysisService->analyzeForUser($request->user());
            $recs = $request->user()
                ->careerRecommendations()
                ->with('career.skills')
                ->orderByDesc('match_score')
                ->get();
        }

        return response()->json([
            'recommendations' => $recs,
            'skill_gaps' => $request->user()->skillGaps()->with(['skill', 'career'])->orderByDesc('gap_score')->get(),
        ]);
    }

    public function analyze(Request $request): JsonResponse
    {
        $this->analysisService->analyzeForUser($request->user());

        return $this->recommendations($request);
    }

    public function roadmaps(Request $request): JsonResponse
    {
        return response()->json([
            'roadmaps' => $request->user()->roadmaps()->with(['career', 'steps.skill'])->latest()->get(),
            'courses' => Course::with('skill')->get(),
            'student_courses' => $request->user()->studentCourses()->with('course.skill')->get(),
        ]);
    }

    public function generateRoadmap(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'career_id' => ['required', 'integer', 'exists:careers,id'],
        ]);

        $career = Career::findOrFail($validated['career_id']);
        $roadmap = $this->analysisService->generateRoadmap($request->user(), $career);

        return response()->json(['data' => $roadmap], 201);
    }

    public function updateStepStatus(Request $request, RoadmapStep $step): JsonResponse
    {
        $roadmap = $step->roadmap;
        Gate::authorize('update', $roadmap);

        $validated = $request->validate([
            'status' => ['required', 'in:pending,in_progress,completed'],
        ]);

        $step->update([
            'status' => $validated['status'],
            'completed_at' => $validated['status'] === 'completed' ? now() : null,
        ]);

        $total = $roadmap->steps()->count();
        $completed = $roadmap->steps()->where('status', 'completed')->count();
        $progress = $total > 0 ? (int) round(($completed / $total) * 100) : 0;

        $roadmap->update([
            'progress_percentage' => $progress,
            'status' => $progress === 100 ? 'completed' : 'active',
        ]);

        return response()->json(['data' => $roadmap->fresh()->load('steps.skill', 'career')]);
    }

    public function enrollCourse(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'course_id' => ['required', 'integer', 'exists:courses,id'],
            'status' => ['sometimes', 'in:saved,in_progress,completed'],
            'progress_percentage' => ['sometimes', 'integer', 'min:0', 'max:100'],
        ]);

        $record = $request->user()->studentCourses()->updateOrCreate(
            ['course_id' => $validated['course_id']],
            [
                'status' => $validated['status'] ?? 'in_progress',
                'progress_percentage' => $validated['progress_percentage'] ?? 0,
                'completed_at' => ($validated['status'] ?? null) === 'completed' ? now() : null,
            ]
        );

        return response()->json(['data' => $record->load('course.skill')], 201);
    }
}
