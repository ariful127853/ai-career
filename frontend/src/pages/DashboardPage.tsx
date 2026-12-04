import React, { useEffect, useState } from 'react';
import { BarChart, Bar, XAxis, YAxis, Tooltip, ResponsiveContainer, CartesianGrid } from 'recharts';
import { Award, Brain, Briefcase, FolderGit2, TrendingUp } from 'lucide-react';
import { apiRequest } from '@/lib/api';

export const DashboardPage: React.FC = () => {
  const [data, setData] = useState<any>(null);
  const [loading, setLoading] = useState(true);

  useEffect(() => {
    apiRequest('/dashboard')
      .then(setData)
      .finally(() => setLoading(false));
  }, []);

  if (loading) return <div className="text-sm text-slate-400">Loading dashboard metrics...</div>;
  if (!data) return <div className="text-sm text-rose-400">Unable to load dashboard data.</div>;

  const stats = [
    { label: 'Verified Skills', value: data.stats.skills_count, icon: TrendingUp, color: 'text-indigo-400' },
    { label: 'Projects', value: data.stats.projects_count, icon: FolderGit2, color: 'text-emerald-400' },
    { label: 'Certificates', value: data.stats.certificates_count, icon: Award, color: 'text-amber-400' },
    { label: 'Confirmed Memories', value: data.stats.confirmed_memories_count, icon: Brain, color: 'text-purple-400' },
    { label: 'Applications', value: data.stats.applications_count, icon: Briefcase, color: 'text-sky-400' },
  ];

  return (
    <div className="space-y-6">
      <div className="flex flex-wrap items-center justify-between gap-4">
        <div>
          <h2 className="text-2xl font-bold text-white">Career Growth Dashboard</h2>
          <p className="text-sm text-slate-400">Real-time analytics from your Laravel + MySQL records</p>
        </div>
        <div className="rounded-xl border border-indigo-500/30 bg-indigo-500/10 px-4 py-2 text-xs font-semibold text-indigo-300">
          Profile Completeness: {data.stats.profile_completeness}%
        </div>
      </div>

      <div className="grid grid-cols-2 gap-4 md:grid-cols-5">
        {stats.map((s) => (
          <div key={s.label} className="card">
            <div className="flex items-center justify-between">
              <span className="text-xs text-slate-400">{s.label}</span>
              <s.icon className={`h-4 w-4 ${s.color}`} />
            </div>
            <p className="mt-2 text-2xl font-bold text-white">{s.value}</p>
          </div>
        ))}
      </div>

      <div className="grid gap-6 lg:grid-cols-3">
        <div className="card lg:col-span-2">
          <h3 className="mb-4 text-base font-semibold text-white">Skill Proficiency Matrix</h3>
          {data.skill_chart?.length > 0 ? (
            <div className="h-64 w-full">
              <ResponsiveContainer width="100%" height="100%">
                <BarChart data={data.skill_chart}>
                  <CartesianGrid strokeDasharray="3 3" stroke="#1e293b" />
                  <XAxis dataKey="name" stroke="#94a3b8" fontSize={12} />
                  <YAxis domain={[0, 100]} stroke="#94a3b8" fontSize={12} />
                  <Tooltip
                    contentStyle={{ backgroundColor: '#0f172a', borderColor: '#334155', color: '#f8fafc' }}
                  />
                  <Bar dataKey="proficiency" fill="#6366f1" radius={[6, 6, 0, 0]} />
                </BarChart>
              </ResponsiveContainer>
            </div>
          ) : (
            <p className="text-sm text-slate-400">Complete a skill assessment or confirm AI skill memories to populate your chart.</p>
          )}
        </div>

        <div className="card space-y-3">
          <h3 className="text-base font-semibold text-white">Career Timeline</h3>
          {data.recent_timeline?.length > 0 ? (
            data.recent_timeline.map((item: any) => (
              <div key={item.id} className="rounded-xl border border-slate-800 bg-slate-950/60 p-3">
                <div className="flex items-center justify-between text-xs">
                  <span className="rounded bg-indigo-500/20 px-2 py-0.5 font-medium text-indigo-300">
                    {item.event_type}
                  </span>
                  <span className="text-slate-500">{item.event_date?.slice(0, 10)}</span>
                </div>
                <p className="mt-1.5 text-sm font-semibold text-white">{item.title}</p>
                <p className="mt-0.5 text-xs text-slate-400 line-clamp-2">{item.description}</p>
              </div>
            ))
          ) : (
            <p className="text-sm text-slate-400">No timeline milestones yet.</p>
          )}
        </div>
      </div>
    </div>
  );
};
