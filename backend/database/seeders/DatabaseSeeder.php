<?php

namespace Database\Seeders;

use App\Models\Admin;
use App\Models\AssessmentQuestion;
use App\Models\Career;
use App\Models\CareerMemory;
use App\Models\CareerTimeline;
use App\Models\Certificate;
use App\Models\Course;
use App\Models\Education;
use App\Models\Internship;
use App\Models\Job;
use App\Models\Portfolio;
use App\Models\Project;
use App\Models\QuestionOption;
use App\Models\Skill;
use App\Models\SkillAssessment;
use App\Models\SkillCategory;
use App\Models\StudentProfile;
use App\Models\StudentSkill;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Admin Account
        $adminUser = User::updateOrCreate(
            ['email' => 'admin@aicareer.edu'],
            [
                'name' => 'Dr. Elena Vance (Admin)',
                'password' => 'Admin@12345',
                'role' => 'admin',
                'is_active' => true,
            ]
        );
        Admin::updateOrCreate(
            ['user_id' => $adminUser->id],
            ['department' => 'Career Development Center', 'title' => 'Platform Administrator']
        );

        // 2. Demo Student Account
        $student = User::updateOrCreate(
            ['email' => 'student@aicareer.edu'],
            [
                'name' => 'Alex Rivera',
                'password' => 'Student@12345',
                'role' => 'student',
                'is_active' => true,
            ]
        );
        StudentProfile::updateOrCreate(
            ['user_id' => $student->id],
            [
                'headline' => 'Final-Year CS Student | Full-Stack & AI Engineering',
                'bio' => 'Passionate about building scalable Laravel + React web applications and applied AI systems.',
                'university' => 'State University of Technology',
                'degree_program' => 'B.Sc. in Computer Science',
                'graduation_year' => 2027,
                'gpa' => 3.82,
                'target_role' => 'Full-Stack AI Engineer',
                'location' => 'San Francisco, CA',
                'github_url' => 'https://github.com/alexrivera-dev',
                'linkedin_url' => 'https://linkedin.com/in/alexrivera-dev',
                'profile_completeness' => 86,
            ]
        );

        Portfolio::updateOrCreate(
            ['user_id' => $student->id],
            [
                'slug' => 'alex-rivera-'.$student->id,
                'title' => 'Alex Rivera — Digital Portfolio',
                'tagline' => 'Full-Stack AI Engineer | Laravel, React & MySQL',
                'is_public' => true,
            ]
        );

        Education::firstOrCreate(
            ['user_id' => $student->id, 'institution' => 'State University of Technology'],
            [
                'degree' => 'B.Sc. in Computer Science',
                'field_of_study' => 'Software Engineering & AI',
                'start_date' => '2023-09-01',
                'is_current' => true,
                'grade' => '3.82 / 4.00',
            ]
        );

        // 3. Skill Categories & Skills
        $categories = [
            'Frontend Engineering' => ['React', 'TypeScript', 'Tailwind CSS'],
            'Backend & Databases' => ['Laravel', 'PHP', 'MySQL', 'REST APIs'],
            'AI & Data Science' => ['Python', 'Machine Learning', 'Prompt Engineering'],
            'Cloud & DevOps' => ['Docker', 'Git'],
        ];

        $skillsByName = [];
        foreach ($categories as $catName => $skillNames) {
            $cat = SkillCategory::firstOrCreate(['slug' => Str::slug($catName)], ['name' => $catName]);
            foreach ($skillNames as $skillName) {
                $skillsByName[$skillName] = Skill::firstOrCreate(
                    ['slug' => Str::slug($skillName)],
                    ['skill_category_id' => $cat->id, 'name' => $skillName, 'is_technical' => true]
                );
            }
        }

        // Seed Student Skills
        $studentSkillLevels = [
            'React' => 84,
            'TypeScript' => 78,
            'Laravel' => 80,
            'MySQL' => 76,
            'Python' => 70,
            'Git' => 85,
        ];
        foreach ($studentSkillLevels as $name => $level) {
            StudentSkill::updateOrCreate(
                ['user_id' => $student->id, 'skill_id' => $skillsByName[$name]->id],
                ['proficiency_level' => $level, 'source' => 'assessment', 'is_verified' => true, 'last_assessed_at' => now()]
            );
        }

        // 4. Careers & Required Skills
        $careersData = [
            [
                'title' => 'Full-Stack AI Engineer',
                'industry' => 'Software & AI',
                'description' => 'Builds end-to-end web platforms integrating LLM workflows, REST APIs, and relational databases.',
                'avg_salary_usd' => 128000,
                'demand_level' => 'very_high',
                'skills' => ['React' => 80, 'TypeScript' => 75, 'Laravel' => 80, 'MySQL' => 80, 'Python' => 75, 'Prompt Engineering' => 75],
            ],
            [
                'title' => 'Backend Laravel Architect',
                'industry' => 'Web Engineering',
                'description' => 'Designs high-throughput REST APIs, Eloquent data models, and MySQL schemas.',
                'avg_salary_usd' => 115000,
                'demand_level' => 'high',
                'skills' => ['Laravel' => 90, 'PHP' => 85, 'MySQL' => 85, 'REST APIs' => 85, 'Docker' => 70],
            ],
            [
                'title' => 'Frontend React Developer',
                'industry' => 'Product Engineering',
                'description' => 'Crafts accessible, data-rich TypeScript and React interfaces with modern design systems.',
                'avg_salary_usd' => 108000,
                'demand_level' => 'high',
                'skills' => ['React' => 90, 'TypeScript' => 85, 'Tailwind CSS' => 85, 'REST APIs' => 75],
            ],
        ];

        foreach ($careersData as $c) {
            $career = Career::updateOrCreate(
                ['slug' => Str::slug($c['title'])],
                [
                    'title' => $c['title'],
                    'industry' => $c['industry'],
                    'description' => $c['description'],
                    'avg_salary_usd' => $c['avg_salary_usd'],
                    'demand_level' => $c['demand_level'],
                ]
            );
            foreach ($c['skills'] as $skillName => $reqLevel) {
                $career->skills()->syncWithoutDetaching([
                    $skillsByName[$skillName]->id => ['required_level' => $reqLevel, 'importance' => 'core'],
                ]);
            }
        }

        // 5. Skill Assessment & Questions
        $assessment = SkillAssessment::firstOrCreate(
            ['title' => 'Full-Stack & MySQL Readiness Check'],
            [
                'skill_category_id' => SkillCategory::where('slug', 'backend-databases')->first()?->id,
                'description' => 'Evaluates core React, Laravel, and MySQL architecture knowledge.',
                'difficulty' => 'intermediate',
                'duration_minutes' => 10,
                'is_active' => true,
            ]
        );

        if ($assessment->questions()->count() === 0) {
            $q1 = AssessmentQuestion::create([
                'skill_assessment_id' => $assessment->id,
                'skill_id' => $skillsByName['Laravel']->id,
                'question_text' => 'Which Laravel feature enforces ownership checks before modifying a student resource?',
                'points' => 10,
                'sort_order' => 1,
            ]);
            QuestionOption::insert([
                ['assessment_question_id' => $q1->id, 'option_text' => 'Authorization Policies & Gates', 'is_correct' => true, 'created_at' => now(), 'updated_at' => now()],
                ['assessment_question_id' => $q1->id, 'option_text' => 'Database Seeders', 'is_correct' => false, 'created_at' => now(), 'updated_at' => now()],
                ['assessment_question_id' => $q1->id, 'option_text' => 'CSS Modules', 'is_correct' => false, 'created_at' => now(), 'updated_at' => now()],
            ]);

            $q2 = AssessmentQuestion::create([
                'skill_assessment_id' => $assessment->id,
                'skill_id' => $skillsByName['MySQL']->id,
                'question_text' => 'In MySQL 8+, which constraint prevents duplicate skill entries per student?',
                'points' => 10,
                'sort_order' => 2,
            ]);
            QuestionOption::insert([
                ['assessment_question_id' => $q2->id, 'option_text' => 'Composite UNIQUE index on (user_id, skill_id)', 'is_correct' => true, 'created_at' => now(), 'updated_at' => now()],
                ['assessment_question_id' => $q2->id, 'option_text' => 'VARCHAR(255)', 'is_correct' => false, 'created_at' => now(), 'updated_at' => now()],
                ['assessment_question_id' => $q2->id, 'option_text' => 'AUTO_INCREMENT', 'is_correct' => false, 'created_at' => now(), 'updated_at' => now()],
            ]);
        }

        // 6. Courses, Projects, Certificates, Career Memories, Jobs, Internships
        Course::firstOrCreate(['title' => 'Laravel 11 & Eloquent Deep Dive'], ['skill_id' => $skillsByName['Laravel']->id, 'provider' => 'Laracasts', 'level' => 'intermediate', 'duration_hours' => 14, 'is_free' => false]);
        Course::firstOrCreate(['title' => 'Applied Prompt Engineering for Developers'], ['skill_id' => $skillsByName['Prompt Engineering']->id, 'provider' => 'DeepLearning.AI', 'level' => 'beginner', 'duration_hours' => 6, 'is_free' => true]);

        $project = Project::firstOrCreate(
            ['user_id' => $student->id, 'title' => 'AI Career Growth Platform'],
            ['description' => 'Capstone platform built with React, TypeScript, Laravel REST API, and MySQL.', 'role' => 'Lead Full-Stack Developer', 'is_featured' => true]
        );
        $project->technologies()->firstOrCreate(['technology_name' => 'Laravel']);
        $project->technologies()->firstOrCreate(['technology_name' => 'React']);
        $project->technologies()->firstOrCreate(['technology_name' => 'MySQL']);

        Certificate::firstOrCreate(
            ['user_id' => $student->id, 'title' => 'AWS Cloud Practitioner'],
            ['issuer' => 'Amazon Web Services', 'issue_date' => '2026-03-15', 'credential_id' => 'AWS-CP-99210']
        );

        $mem = CareerMemory::firstOrCreate(
            ['user_id' => $student->id, 'title' => 'Built AI Career Capstone Backend'],
            ['memory_type' => 'project', 'summary' => 'Designed 48-table MySQL schema and Laravel Sanctum API.', 'status' => 'confirmed', 'confidence_score' => 0.95, 'confirmed_at' => now()]
        );
        CareerTimeline::firstOrCreate(
            ['user_id' => $student->id, 'career_memory_id' => $mem->id],
            ['event_type' => 'project', 'title' => $mem->title, 'description' => $mem->summary, 'event_date' => now()->toDateString()]
        );

        $job = Job::firstOrCreate(
            ['title' => 'Junior Full-Stack Engineer (Laravel + React)', 'company' => 'NovaTech Labs'],
            ['location' => 'Remote / Hybrid', 'employment_type' => 'full_time', 'salary_range' => '$85k - $105k', 'description' => 'Build modern SaaS modules with React, TypeScript, Laravel, and MySQL.']
        );
        $job->skills()->syncWithoutDetaching([
            $skillsByName['React']->id => ['required_level' => 75],
            $skillsByName['Laravel']->id => ['required_level' => 75],
            $skillsByName['MySQL']->id => ['required_level' => 70],
        ]);

        Internship::firstOrCreate(
            ['title' => 'AI Product Engineering Intern', 'company' => 'Vanguard AI'],
            ['location' => 'San Francisco, CA', 'duration_months' => 3, 'stipend' => '$3,200/mo', 'description' => 'Work with LLM pipelines and React dashboards.', 'deadline' => '2027-02-15']
        );
    }
}
