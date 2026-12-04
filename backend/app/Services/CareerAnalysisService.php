<?php

namespace App\Services;

use App\Models\Career;
use App\Models\CareerRecommendation;
use App\Models\Roadmap;
use App\Models\RoadmapStep;
use App\Models\SkillGap;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class CareerAnalysisService
{
    /**
     * Compute career match recommendations and skill gaps from student's current skills.
     */
    public function analyzeForUser(User $user): array
    {
        $studentSkills = $user->studentSkills()->get()->keyBy('skill_id');
        $careers = Career::with('skills')->get();

        return DB::transaction(function () use ($user, $studentSkills, $careers) {
            $recommendations = [];

            foreach ($careers as $career) {
                $totalWeight = 0;
                $earnedWeight = 0;

                foreach ($career->skills as $requiredSkill) {
                    $requiredLevel = max(1, (int) $requiredSkill->pivot->required_level);
                    $weight = $requiredSkill->pivot->importance === 'core' ? 2 : 1;
                    $totalWeight += $weight;

                    $currentLevel = (int) ($studentSkills->get($requiredSkill->id)?->proficiency_level ?? 0);
                    $ratio = min(1, $currentLevel / $requiredLevel);
                    $earnedWeight += $weight * $ratio;

                    $gap = max(0, $requiredLevel - $currentLevel);
                    if ($gap > 0) {
                        SkillGap::updateOrCreate(
                            [
                                'user_id' => $user->id,
                                'career_id' => $career->id,
                                'skill_id' => $requiredSkill->id,
                            ],
                            [
                                'current_level' => $currentLevel,
                                'target_level' => $requiredLevel,
                                'gap_score' => $gap,
                                'priority' => $gap >= 50 ? 'critical' : ($gap >= 30 ? 'high' : 'medium'),
                                'status' => $currentLevel > 0 ? 'in_progress' : 'open',
                            ]
                        );
                    } else {
                        SkillGap::where('user_id', $user->id)
                            ->where('career_id', $career->id)
                            ->where('skill_id', $requiredSkill->id)
                            ->update(['current_level' => $currentLevel, 'gap_score' => 0, 'status' => 'resolved']);
                    }
                }

                $matchScore = $totalWeight > 0 ? round(($earnedWeight / $totalWeight) * 100, 2) : 0;

                $recommendations[] = CareerRecommendation::updateOrCreate(
                    ['user_id' => $user->id, 'career_id' => $career->id],
                    [
                        'match_score' => $matchScore,
                        'rationale' => "Calculated from {$career->skills->count()} required competencies against your verified & self-reported skills.",
                        'generated_at' => now(),
                    ]
                );
            }

            return $recommendations;
        });
    }

    /**
     * Generate a personalized learning roadmap from open skill gaps for a career.
     */
    public function generateRoadmap(User $user, Career $career): Roadmap
    {
        $this->analyzeForUser($user);

        return DB::transaction(function () use ($user, $career) {
            $roadmap = Roadmap::create([
                'user_id' => $user->id,
                'career_id' => $career->id,
                'title' => "{$career->title} Growth Roadmap",
                'description' => "Personalized step-by-step plan to close skill gaps for {$career->title}.",
                'progress_percentage' => 0,
                'status' => 'active',
            ]);

            $gaps = SkillGap::with('skill')
                ->where('user_id', $user->id)
                ->where('career_id', $career->id)
                ->where('gap_score', '>', 0)
                ->orderByDesc('gap_score')
                ->get();

            $order = 1;
            foreach ($gaps as $gap) {
                RoadmapStep::create([
                    'roadmap_id' => $roadmap->id,
                    'skill_id' => $gap->skill_id,
                    'title' => "Master {$gap->skill->name} (Target: {$gap->target_level}%)",
                    'description' => "Close {$gap->gap_score}-point gap from {$gap->current_level}% to {$gap->target_level}%.",
                    'step_order' => $order++,
                    'estimated_hours' => max(8, (int) ceil($gap->gap_score / 4)),
                    'status' => 'pending',
                ]);
            }

            return $roadmap->load('steps.skill', 'career');
        });
    }
}
