<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Career;
use App\Models\CareerMemory;
use App\Models\Job;
use App\Models\JobApplication;
use App\Models\Skill;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class AdminController extends Controller
{
    public function overview(Request $request): JsonResponse
    {
        $perPage = min(50, max(5, (int) $request->query('per_page', 15)));

        $students = User::where('role', 'student')
            ->select(['id', 'name', 'email', 'role', 'is_active', 'created_at'])
            ->with('studentProfile:id,user_id,university,degree_program,target_role,profile_completeness')
            ->withCount(['projects', 'certificates', 'careerMemories'])
            ->latest()
            ->paginate($perPage);

        return response()->json([
            'stats' => [
                'total_students' => User::where('role', 'student')->count(),
                'active_students' => User::where('role', 'student')->where('is_active', true)->count(),
                'total_careers' => Career::count(),
                'total_skills' => Skill::count(),
                'total_jobs' => Job::count(),
                'total_applications' => JobApplication::count(),
                'confirmed_memories' => CareerMemory::where('status', 'confirmed')->count(),
            ],
            'students' => $students->items(),
            'students_meta' => [
                'current_page' => $students->currentPage(),
                'last_page' => $students->lastPage(),
                'total' => $students->total(),
            ],
            'careers' => Career::withCount('skills')->orderBy('title')->get(),
            'jobs' => Job::latest()->take(30)->get(),
        ]);
    }

    public function toggleUserStatus(User $user): JsonResponse
    {
        if ($user->role === 'admin') {
            return response()->json(['message' => 'Cannot deactivate an admin account.'], 422);
        }

        $user->update(['is_active' => ! $user->is_active]);

        return response()->json(['data' => $user->fresh(['studentProfile'])]);
    }

    public function storeCareer(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255', 'unique:careers,title'],
            'industry' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:3000'],
            'avg_salary_usd' => ['nullable', 'integer', 'min:0'],
            'demand_level' => ['required', 'in:low,moderate,high,very_high'],
        ]);

        $validated['slug'] = Str::slug($validated['title']);
        $career = Career::create($validated);

        return response()->json(['data' => $career], 201);
    }

    public function storeJob(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'company' => ['required', 'string', 'max:255'],
            'location' => ['required', 'string', 'max:255'],
            'employment_type' => ['required', 'in:full_time,part_time,contract,remote'],
            'salary_range' => ['nullable', 'string', 'max:120'],
            'description' => ['required', 'string', 'max:5000'],
            'apply_url' => ['nullable', 'url', 'max:255'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $job = Job::create($validated);

        return response()->json(['data' => $job], 201);
    }

    public function updateJob(Request $request, Job $job): JsonResponse
    {
        $validated = $request->validate([
            'title' => ['sometimes', 'string', 'max:255'],
            'company' => ['sometimes', 'string', 'max:255'],
            'location' => ['sometimes', 'string', 'max:255'],
            'employment_type' => ['sometimes', 'in:full_time,part_time,contract,remote'],
            'salary_range' => ['nullable', 'string', 'max:120'],
            'description' => ['sometimes', 'string', 'max:5000'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $job->update($validated);

        return response()->json(['data' => $job->fresh()]);
    }

    public function destroyJob(Job $job): JsonResponse
    {
        $job->delete();

        return response()->json(['message' => 'Job deleted.']);
    }
}
