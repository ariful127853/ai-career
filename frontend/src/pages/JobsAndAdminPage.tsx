import React, { useEffect, useState } from 'react';
import { Briefcase, Plus, ShieldCheck, Trash2 } from 'lucide-react';
import { apiRequest } from '@/lib/api';
import { User } from '@/types';

export const JobsAndAdminPage: React.FC<{ user: User }> = ({ user }) => {
  const [data, setData] = useState<any>(null);
  const [adminData, setAdminData] = useState<any>(null);
  const [msg, setMsg] = useState('');
  const [error, setError] = useState('');

  const [jobTitle, setJobTitle] = useState('');
  const [jobCompany, setJobCompany] = useState('');
  const [jobLocation, setJobLocation] = useState('');
  const [jobDesc, setJobDesc] = useState('');

  const loadAll = async () => {
    try {
      const oppRes = await apiRequest('/opportunities');
      setData(oppRes);
      if (user.role === 'admin') {
        const admRes = await apiRequest('/admin/overview');
        setAdminData(admRes);
      }
    } catch (err: any) {
      setError(err.message || 'Failed to load opportunities.');
    }
  };

  useEffect(() => {
    loadAll();
  }, [user.role]);

  const applyJob = async (jobId: number) => {
    setError('');
    setMsg('');
    try {
      await apiRequest('/opportunities/apply', { method: 'POST', body: JSON.stringify({ job_id: jobId }) });
      setMsg('Application submitted.');
      await loadAll();
    } catch (err: any) {
      setError(err.message || 'Failed to submit application.');
    }
  };

  const createJob = async (e: React.FormEvent) => {
    e.preventDefault();
    setError('');
    setMsg('');
    try {
      await apiRequest('/admin/jobs', {
        method: 'POST',
        body: JSON.stringify({
          title: jobTitle,
          company: jobCompany,
          location: jobLocation,
          employment_type: 'full_time',
          description: jobDesc,
        }),
      });
      setJobTitle('');
      setJobCompany('');
      setJobLocation('');
      setJobDesc('');
      setMsg('Job posting created.');
      await loadAll();
    } catch (err: any) {
      setError(err.message || 'Failed to create job.');
    }
  };

  const deleteJob = async (jobId: number) => {
    setError('');
    try {
      await apiRequest(`/admin/jobs/${jobId}`, { method: 'DELETE' });
      setMsg('Job removed.');
      await loadAll();
    } catch (err: any) {
      setError(err.message || 'Failed to delete job.');
    }
  };

  const toggleStudentStatus = async (studentId: number) => {
    setError('');
    setMsg('');
    try {
      const res = await apiRequest<{ data: { is_active: boolean; name: string } }>(
        `/admin/users/${studentId}/toggle-status`,
        { method: 'PATCH' }
      );
      setMsg(`${res.data.name} is now ${res.data.is_active ? 'Active' : 'Deactivated'}.`);
      await loadAll();
    } catch (err: any) {
      setError(err.message || 'Failed to update student status.');
    }
  };

  return (
    <div className="space-y-6">
      <h2 className="text-2xl font-bold text-white">
        {user.role === 'admin' ? 'Admin Console & Opportunities' : 'Job & Internship Matching'}
      </h2>

      {msg && <div className="rounded-xl bg-emerald-500/15 px-4 py-2 text-sm text-emerald-300">{msg}</div>}
      {error && <div className="rounded-xl border border-rose-500/40 bg-rose-500/10 px-4 py-2 text-sm text-rose-300">{error}</div>}

      {user.role === 'admin' && adminData && (
        <div className="space-y-6">
          <div className="card space-y-4">
            <h3 className="flex items-center gap-2 text-base font-semibold text-emerald-300">
              <ShieldCheck className="h-4 w-4" /> Platform Admin Overview
            </h3>
            <div className="grid grid-cols-2 gap-3 md:grid-cols-5">
              <div className="rounded-xl bg-slate-950/70 p-3">
                <span className="text-xs text-slate-400">Total Students</span>
                <p className="text-xl font-bold text-white">{adminData.stats.total_students}</p>
              </div>
              <div className="rounded-xl bg-slate-950/70 p-3">
                <span className="text-xs text-slate-400">Active Students</span>
                <p className="text-xl font-bold text-white">{adminData.stats.active_students}</p>
              </div>
              <div className="rounded-xl bg-slate-950/70 p-3">
                <span className="text-xs text-slate-400">Careers</span>
                <p className="text-xl font-bold text-white">{adminData.stats.total_careers}</p>
              </div>
              <div className="rounded-xl bg-slate-950/70 p-3">
                <span className="text-xs text-slate-400">Jobs</span>
                <p className="text-xl font-bold text-white">{adminData.stats.total_jobs}</p>
              </div>
              <div className="rounded-xl bg-slate-950/70 p-3">
                <span className="text-xs text-slate-400">Confirmed Memories</span>
                <p className="text-xl font-bold text-white">{adminData.stats.confirmed_memories}</p>
              </div>
            </div>
          </div>

          <form onSubmit={createJob} className="card space-y-3">
            <h3 className="text-base font-semibold text-white">Post New Job (Admin)</h3>
            <div className="grid gap-3 md:grid-cols-3">
              <input className="input-field" placeholder="Job Title" value={jobTitle} onChange={(e) => setJobTitle(e.target.value)} required />
              <input className="input-field" placeholder="Company" value={jobCompany} onChange={(e) => setJobCompany(e.target.value)} required />
              <input className="input-field" placeholder="Location" value={jobLocation} onChange={(e) => setJobLocation(e.target.value)} required />
            </div>
            <textarea className="input-field" rows={2} placeholder="Description" value={jobDesc} onChange={(e) => setJobDesc(e.target.value)} required />
            <button type="submit" className="btn-primary text-xs">
              <Plus className="h-3.5 w-3.5" /> Create Job Posting
            </button>
          </form>

          <div className="card space-y-3">
            <h3 className="text-base font-semibold text-white">
              Student Accounts ({adminData.students?.length || 0})
            </h3>
            <div className="space-y-2">
              {adminData.students?.map((s: any) => (
                <div
                  key={s.id}
                  className="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-800 bg-slate-950/60 px-4 py-3 text-sm"
                >
                  <div className="min-w-0">
                    <p className="font-semibold text-white">{s.name}</p>
                    <p className="text-xs text-slate-400">
                      {s.email} · {s.student_profile?.university || 'University not set'} · Projects: {s.projects_count ?? 0} · Memories: {s.career_memories_count ?? 0}
                    </p>
                  </div>
                  <div className="flex items-center gap-3">
                    <span
                      className={`rounded-full px-2.5 py-0.5 text-xs font-semibold ${
                        s.is_active ? 'bg-emerald-500/15 text-emerald-300' : 'bg-rose-500/15 text-rose-300'
                      }`}
                    >
                      {s.is_active ? 'Active' : 'Deactivated'}
                    </span>
                    <button
                      type="button"
                      onClick={() => toggleStudentStatus(s.id)}
                      className="btn-secondary py-1.5 text-xs"
                    >
                      {s.is_active ? 'Deactivate' : 'Activate'}
                    </button>
                  </div>
                </div>
              ))}
              {(!adminData.students || adminData.students.length === 0) && (
                <p className="text-xs text-slate-500">No student accounts registered yet.</p>
              )}
            </div>
          </div>
        </div>
      )}

      {data && (
        <div className="grid gap-6 lg:grid-cols-2">
          <div className="card space-y-3">
            <h3 className="flex items-center gap-2 text-base font-semibold text-white">
              <Briefcase className="h-4 w-4 text-indigo-400" /> Matched Jobs
            </h3>
            {data.jobs?.map((j: any) => (
              <div key={j.id} className="rounded-xl border border-slate-800 bg-slate-950/60 p-4">
                <div className="flex items-center justify-between">
                  <p className="font-semibold text-white">{j.title}</p>
                  <span className="rounded bg-indigo-500/20 px-2 py-0.5 text-xs font-semibold text-indigo-300">
                    {j.match_percentage}% Match
                  </span>
                </div>
                <p className="text-xs text-slate-400">{j.company} · {j.location} {j.salary_range ? `· ${j.salary_range}` : ''}</p>
                <div className="mt-3 flex items-center gap-2">
                  <button onClick={() => applyJob(j.id)} className="btn-primary py-1.5 text-xs">
                    Apply Now
                  </button>
                  {user.role === 'admin' && (
                    <button onClick={() => deleteJob(j.id)} className="btn-secondary py-1.5 text-xs text-rose-300">
                      <Trash2 className="h-3.5 w-3.5" /> Delete
                    </button>
                  )}
                </div>
              </div>
            ))}
            {(!data.jobs || data.jobs.length === 0) && (
              <p className="text-xs text-slate-500">No active job postings available right now.</p>
            )}
          </div>

          <div className="card space-y-3">
            <h3 className="text-base font-semibold text-white">My Applications ({data.applications?.length || 0})</h3>
            {data.applications?.map((app: any) => (
              <div key={app.id} className="rounded-xl border border-slate-800 bg-slate-950/60 p-3">
                <p className="font-semibold text-white">{app.job?.title || app.internship?.title}</p>
                <p className="text-xs text-slate-400">Status: <span className="uppercase text-emerald-400">{app.status}</span></p>
              </div>
            ))}
            {(!data.applications || data.applications.length === 0) && (
              <p className="text-xs text-slate-500">You have not submitted any applications yet.</p>
            )}
          </div>
        </div>
      )}
    </div>
  );
};
