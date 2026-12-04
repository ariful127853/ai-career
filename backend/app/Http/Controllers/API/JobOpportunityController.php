<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Internship;
use App\Models\Job;
use App\Models\JobApplication;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class JobOpportunityController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $perPage = min(50, max(5, (int) $request->query('per_page', 15)));
        $studentSkillIds = $user->studentSkills()->pluck('proficiency_level', 'skill_id');

        $paginatedJobs = Job::with('skills')->where('is_active', true)->latest()->paginate($perPage);
        $jobs = collect($paginatedJobs->items())->map(function ($job) use ($studentSkillIds) {
            $required = $job->skills;
            $matched = [];
            $missing = [];
            foreach ($required as $skill) {
                if ($studentSkillIds->has($skill->id)) {
                    $matched[] = $skill->name;
                } else {
                    $missing[] = $skill->name;
                }
            }
            $matchPct = $required->count() > 0 ? round((count($matched) / $required->count()) * 100, 1) : 75;

            return [
                'id' => $job->id,
                'title' => $job->title,
                'company' => $job->company,
                'location' => $job->location,
                'employment_type' => $job->employment_type,
                'salary_range' => $job->salary_range,
                'description' => $job->description,
                'match_percentage' => $matchPct,
                'matched_skills' => $matched,
                'missing_skills' => $missing,
            ];
        });

        return response()->json([
            'jobs' => $jobs,
            'jobs_meta' => [
                'current_page' => $paginatedJobs->currentPage(),
                'last_page' => $paginatedJobs->lastPage(),
                'total' => $paginatedJobs->total(),
            ],
            'internships' => Internship::where('is_active', true)->latest()->take(20)->get(),
            'applications' => $user->jobApplications()->with(['job', 'internship'])->latest()->take(30)->get(),
            'interviews' => $user->interviewRecords()->latest('scheduled_at')->take(20)->get(),
        ]);
    }

    public function apply(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'job_id' => ['nullable', 'integer', 'exists:jobs,id'],
            'internship_id' => ['nullable', 'integer', 'exists:internships,id'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        if (empty($validated['job_id']) && empty($validated['internship_id'])) {
            return response()->json(['message' => 'Either job_id or internship_id is required.'], 422);
        }

        $exists = $request->user()->jobApplications()
            ->when(! empty($validated['job_id']), fn ($q) => $q->where('job_id', $validated['job_id']))
            ->when(! empty($validated['internship_id']), fn ($q) => $q->where('internship_id', $validated['internship_id']))
            ->exists();

        if ($exists) {
            return response()->json(['message' => 'You have already applied to this opportunity.'], 422);
        }

        $application = $request->user()->jobApplications()->create([
            'job_id' => $validated['job_id'] ?? null,
            'internship_id' => $validated['internship_id'] ?? null,
            'status' => 'applied',
            'notes' => $validated['notes'] ?? null,
            'applied_at' => now(),
        ]);

        return response()->json(['data' => $application->load(['job', 'internship'])], 201);
    }

    public function updateApplicationStatus(Request $request, JobApplication $application): JsonResponse
    {
        if ((int) $application->user_id !== (int) $request->user()->id) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        $validated = $request->validate([
            'status' => ['required', 'in:saved,applied,interviewing,offered,rejected'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $application->update($validated);

        return response()->json(['data' => $application->fresh(['job', 'internship'])]);
    }
}
