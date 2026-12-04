import React, { useEffect, useState } from 'react';
import { CheckSquare, Compass, RefreshCw, Target } from 'lucide-react';
import { apiRequest } from '@/lib/api';

export const AssessmentAndCareerPage: React.FC = () => {
  const [assessments, setAssessments] = useState<any[]>([]);
  const [activeQuiz, setActiveQuiz] = useState<any>(null);
  const [answers, setAnswers] = useState<Record<number, number>>({});
  const [recommendations, setRecommendations] = useState<any[]>([]);
  const [skillGaps, setSkillGaps] = useState<any[]>([]);
  const [roadmaps, setRoadmaps] = useState<any[]>([]);
  const [message, setMessage] = useState('');

  const loadAll = async () => {
    const [assessRes, recRes, roadRes] = await Promise.all([
      apiRequest('/assessments'),
      apiRequest('/careers/recommendations'),
      apiRequest('/roadmaps'),
    ]);
    setAssessments(assessRes.assessments || []);
    setRecommendations(recRes.recommendations || []);
    setSkillGaps(recRes.skill_gaps || []);
    setRoadmaps(roadRes.roadmaps || []);
  };

  useEffect(() => {
    loadAll();
  }, []);

  const startQuiz = async (id: number) => {
    const res = await apiRequest(`/assessments/${id}`);
    setActiveQuiz(res.data);
    setAnswers({});
  };

  const submitQuiz = async () => {
    if (!activeQuiz) return;
    const payload = Object.entries(answers).map(([qId, optId]) => ({
      question_id: Number(qId),
      option_id: Number(optId),
    }));
    const res = await apiRequest(`/assessments/${activeQuiz.id}/submit`, {
      method: 'POST',
      body: JSON.stringify({ answers: payload }),
    });
    setMessage(`Assessment completed! Score: ${res.data.percentage}%`);
    setActiveQuiz(null);
    loadAll();
  };

  const generateRoadmap = async (careerId: number) => {
    await apiRequest('/roadmaps/generate', {
      method: 'POST',
      body: JSON.stringify({ career_id: careerId }),
    });
    setMessage('Personalized learning roadmap generated.');
    loadAll();
  };

  const toggleStep = async (stepId: number, currentStatus: string) => {
    const next = currentStatus === 'completed' ? 'pending' : 'completed';
    await apiRequest(`/roadmap-steps/${stepId}`, {
      method: 'PATCH',
      body: JSON.stringify({ status: next }),
    });
    loadAll();
  };

  return (
    <div className="space-y-6">
      <div className="flex flex-wrap items-center justify-between gap-3">
        <h2 className="text-2xl font-bold text-white">Assessments, Recommendations & Roadmaps</h2>
        <button
          onClick={async () => {
            await apiRequest('/careers/analyze', { method: 'POST' });
            setMessage('Career match scores & skill gaps recalculated.');
            loadAll();
          }}
          className="btn-secondary"
        >
          <RefreshCw className="h-4 w-4" /> Recalculate Career Fit
        </button>
      </div>

      {message && (
        <div className="rounded-xl border border-emerald-500/30 bg-emerald-500/10 px-4 py-2.5 text-sm text-emerald-300">
          {message}
        </div>
      )}

      {activeQuiz ? (
        <div className="card space-y-4">
          <h3 className="text-lg font-bold text-white">{activeQuiz.title}</h3>
          {activeQuiz.questions?.map((q: any, idx: number) => (
            <div key={q.id} className="rounded-xl border border-slate-800 bg-slate-950/60 p-4 space-y-2">
              <p className="text-sm font-medium text-white">
                {idx + 1}. {q.question_text}
              </p>
              <div className="space-y-1.5">
                {q.options?.map((opt: any) => (
                  <label key={opt.id} className="flex items-center gap-2 text-sm text-slate-300 cursor-pointer">
                    <input
                      type="radio"
                      name={`q-${q.id}`}
                      checked={answers[q.id] === opt.id}
                      onChange={() => setAnswers({ ...answers, [q.id]: opt.id })}
                    />
                    {opt.option_text}
                  </label>
                ))}
              </div>
            </div>
          ))}
          <div className="flex gap-2">
            <button onClick={submitQuiz} className="btn-primary">Submit Assessment</button>
            <button onClick={() => setActiveQuiz(null)} className="btn-secondary">Cancel</button>
          </div>
        </div>
      ) : (
        <div className="grid gap-6 lg:grid-cols-2">
          <div className="card space-y-3">
            <h3 className="flex items-center gap-2 text-base font-semibold text-white">
              <CheckSquare className="h-4 w-4 text-indigo-400" /> Skill Assessments
            </h3>
            {assessments.map((a) => (
              <div key={a.id} className="flex items-center justify-between rounded-xl border border-slate-800 bg-slate-950/60 p-3">
                <div>
                  <p className="text-sm font-semibold text-white">{a.title}</p>
                  <p className="text-xs text-slate-400">{a.difficulty} · {a.questions_count} questions</p>
                </div>
                <button onClick={() => startQuiz(a.id)} className="btn-primary py-1.5 text-xs">
                  Start
                </button>
              </div>
            ))}
          </div>

          <div className="card space-y-3">
            <h3 className="flex items-center gap-2 text-base font-semibold text-white">
              <Compass className="h-4 w-4 text-emerald-400" /> Career Recommendations
            </h3>
            {recommendations.map((r) => (
              <div key={r.id} className="flex items-center justify-between rounded-xl border border-slate-800 bg-slate-950/60 p-3">
                <div>
                  <p className="text-sm font-semibold text-white">{r.career?.title}</p>
                  <p className="text-xs text-emerald-400">Match Score: {r.match_score}%</p>
                </div>
                <button onClick={() => generateRoadmap(r.career_id)} className="btn-secondary py-1.5 text-xs">
                  Generate Roadmap
                </button>
              </div>
            ))}
          </div>
        </div>
      )}

      <div className="grid gap-6 lg:grid-cols-2">
        <div className="card space-y-3">
          <h3 className="flex items-center gap-2 text-base font-semibold text-white">
            <Target className="h-4 w-4 text-rose-400" /> Skill Gap Analysis
          </h3>
          {skillGaps.slice(0, 6).map((g) => (
            <div key={g.id} className="rounded-xl border border-slate-800 bg-slate-950/60 p-3">
              <div className="flex justify-between text-sm">
                <span className="font-medium text-white">{g.skill?.name} ({g.career?.title})</span>
                <span className="text-xs text-amber-300">Gap: {g.gap_score} pts</span>
              </div>
              <div className="mt-2 h-2 w-full rounded-full bg-slate-800">
                <div
                  className="h-2 rounded-full bg-indigo-500"
                  style={{ width: `${Math.min(100, g.current_level)}%` }}
                />
              </div>
            </div>
          ))}
        </div>

        <div className="card space-y-3">
          <h3 className="text-base font-semibold text-white">Learning Roadmaps</h3>
          {roadmaps.map((rm) => (
            <div key={rm.id} className="rounded-xl border border-slate-800 bg-slate-950/60 p-4 space-y-2">
              <div className="flex justify-between">
                <p className="font-semibold text-white">{rm.title}</p>
                <span className="text-xs font-semibold text-indigo-400">{rm.progress_percentage}%</span>
              </div>
              <div className="space-y-1.5">
                {rm.steps?.map((st: any) => (
                  <label key={st.id} className="flex items-center gap-2 text-xs text-slate-300 cursor-pointer">
                    <input
                      type="checkbox"
                      checked={st.status === 'completed'}
                      onChange={() => toggleStep(st.id, st.status)}
                    />
                    <span className={st.status === 'completed' ? 'line-through text-slate-500' : ''}>
                      {st.title}
                    </span>
                  </label>
                ))}
              </div>
            </div>
          ))}
        </div>
      </div>
    </div>
  );
};
