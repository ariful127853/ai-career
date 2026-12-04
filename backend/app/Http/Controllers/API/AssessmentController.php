<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\AssessmentResult;
use App\Models\SkillAssessment;
use App\Models\StudentSkill;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AssessmentController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $assessments = SkillAssessment::with('category')
            ->withCount('questions')
            ->where('is_active', true)
            ->get();

        $results = $request->user()->assessmentResults()->with('assessment')->latest('completed_at')->get();

        return response()->json([
            'assessments' => $assessments,
            'results' => $results,
        ]);
    }

    public function show(SkillAssessment $assessment): JsonResponse
    {
        return response()->json([
            'data' => $assessment->load(['questions.options', 'questions.skill']),
        ]);
    }

    public function submit(Request $request, SkillAssessment $assessment): JsonResponse
    {
        $validated = $request->validate([
            'answers' => ['required', 'array'],
            'answers.*.question_id' => ['required', 'integer'],
            'answers.*.option_id' => ['required', 'integer'],
        ]);

        $assessment->load('questions.options');
        $answerMap = collect($validated['answers'])->keyBy('question_id');

        $score = 0;
        $maxScore = 0;
        $skillStats = [];

        foreach ($assessment->questions as $question) {
            $maxScore += $question->points;
            $selectedOptionId = $answerMap->get($question->id)['option_id'] ?? null;
            $correctOption = $question->options->firstWhere('is_correct', true);
            $isCorrect = $correctOption && (int) $selectedOptionId === (int) $correctOption->id;

            if ($isCorrect) {
                $score += $question->points;
            }

            if ($question->skill_id) {
                $skillStats[$question->skill_id]['earned'] = ($skillStats[$question->skill_id]['earned'] ?? 0) + ($isCorrect ? $question->points : 0);
                $skillStats[$question->skill_id]['max'] = ($skillStats[$question->skill_id]['max'] ?? 0) + $question->points;
            }
        }

        $percentage = $maxScore > 0 ? round(($score / $maxScore) * 100, 2) : 0;

        $result = AssessmentResult::create([
            'user_id' => $request->user()->id,
            'skill_assessment_id' => $assessment->id,
            'score' => $score,
            'max_score' => $maxScore,
            'percentage' => $percentage,
            'answers' => $validated['answers'],
            'completed_at' => now(),
        ]);

        foreach ($skillStats as $skillId => $stat) {
            $level = $stat['max'] > 0 ? max(35, (int) round(($stat['earned'] / $stat['max']) * 100)) : 50;
            StudentSkill::updateOrCreate(
                ['user_id' => $request->user()->id, 'skill_id' => $skillId],
                [
                    'proficiency_level' => $level,
                    'source' => 'assessment',
                    'is_verified' => true,
                    'last_assessed_at' => now(),
                ]
            );
        }

        return response()->json(['data' => $result->load('assessment')], 201);
    }
}
