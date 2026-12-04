import React, { useEffect, useState } from 'react';
import { Award, FileText, FolderGit2, Globe, Plus, Trash2 } from 'lucide-react';
import { apiRequest } from '@/lib/api';
import { CertificateItem, ProjectItem } from '@/types';

export const PortfolioAndCvPage: React.FC = () => {
  const [projects, setProjects] = useState<ProjectItem[]>([]);
  const [certificates, setCertificates] = useState<CertificateItem[]>([]);
  const [cvs, setCvs] = useState<any[]>([]);
  const [portfolio, setPortfolio] = useState<any>(null);
  const [error, setError] = useState('');
  const [notice, setNotice] = useState('');

  const [projTitle, setProjTitle] = useState('');
  const [projDesc, setProjDesc] = useState('');
  const [projTech, setProjTech] = useState('');

  const [certTitle, setCertTitle] = useState('');
  const [certIssuer, setCertIssuer] = useState('');
  const [certDate, setCertDate] = useState('');

  const [cvTitle, setCvTitle] = useState('');

  const loadAll = async () => {
    try {
      const [p, c, cvRes, portRes] = await Promise.all([
        apiRequest('/projects'),
        apiRequest('/certificates'),
        apiRequest('/cvs'),
        apiRequest('/portfolio'),
      ]);
      setProjects(p.data || []);
      setCertificates(c.data || []);
      setCvs(cvRes.data || []);
      setPortfolio(portRes.portfolio);
    } catch (err: any) {
      setError(err.message || 'Failed to load portfolio assets.');
    }
  };

  useEffect(() => {
    loadAll();
  }, []);

  const addProject = async (e: React.FormEvent) => {
    e.preventDefault();
    setError('');
    try {
      await apiRequest('/projects', {
        method: 'POST',
        body: JSON.stringify({
          title: projTitle,
          description: projDesc,
          technologies: projTech.split(',').map((t) => t.trim()).filter(Boolean),
        }),
      });
      setProjTitle('');
      setProjDesc('');
      setProjTech('');
      setNotice('Project added.');
      await loadAll();
    } catch (err: any) {
      setError(err.message || 'Failed to add project.');
    }
  };

  const addCert = async (e: React.FormEvent) => {
    e.preventDefault();
    setError('');
    try {
      await apiRequest('/certificates', {
        method: 'POST',
        body: JSON.stringify({ title: certTitle, issuer: certIssuer, issue_date: certDate }),
      });
      setCertTitle('');
      setCertIssuer('');
      setCertDate('');
      setNotice('Certificate added.');
      await loadAll();
    } catch (err: any) {
      setError(err.message || 'Failed to add certificate.');
    }
  };

  const createCv = async (e: React.FormEvent) => {
    e.preventDefault();
    setError('');
    try {
      await apiRequest('/cvs', {
        method: 'POST',
        body: JSON.stringify({ title: cvTitle }),
      });
      setCvTitle('');
      setNotice('CV snapshot generated.');
      await loadAll();
    } catch (err: any) {
      setError(err.message || 'Failed to generate CV snapshot.');
    }
  };

  return (
    <div className="space-y-6">
      <div className="flex flex-wrap items-center justify-between gap-3">
        <h2 className="text-2xl font-bold text-white">CV Builder & Digital Portfolio</h2>
        {portfolio && (
          <div className="flex items-center gap-2 rounded-xl border border-indigo-500/30 bg-indigo-500/10 px-3 py-1.5 text-xs text-indigo-300">
            <Globe className="h-4 w-4" /> Public Slug: /portfolios/public/{portfolio.slug}
          </div>
        )}
      </div>

      {error && <div className="rounded-xl border border-rose-500/40 bg-rose-500/10 p-3 text-xs text-rose-300">{error}</div>}
      {notice && <div className="rounded-xl border border-emerald-500/40 bg-emerald-500/10 p-3 text-xs text-emerald-300">{notice}</div>}

      <div className="grid gap-6 lg:grid-cols-2">
        <div className="card space-y-4">
          <h3 className="flex items-center gap-2 text-base font-semibold text-white">
            <FolderGit2 className="h-4 w-4 text-emerald-400" /> Projects
          </h3>
          <form onSubmit={addProject} className="space-y-2">
            <input className="input-field" placeholder="Project Title" value={projTitle} onChange={(e) => setProjTitle(e.target.value)} required />
            <input className="input-field" placeholder="Technologies (e.g. React, Laravel, MySQL)" value={projTech} onChange={(e) => setProjTech(e.target.value)} />
            <textarea className="input-field" rows={2} placeholder="Description" value={projDesc} onChange={(e) => setProjDesc(e.target.value)} required />
            <button type="submit" className="btn-primary text-xs"><Plus className="h-3.5 w-3.5" /> Add Project</button>
          </form>
          <div className="space-y-2">
            {projects.map((p) => (
              <div key={p.id} className="flex items-start justify-between rounded-xl border border-slate-800 bg-slate-950/60 p-3">
                <div>
                  <p className="font-semibold text-white">{p.title}</p>
                  <p className="text-xs text-slate-400">{p.description}</p>
                  <div className="mt-1.5 flex flex-wrap gap-1">
                    {p.technologies?.map((t) => (
                      <span key={t} className="rounded bg-slate-800 px-2 py-0.5 text-[11px] text-indigo-300">{t}</span>
                    ))}
                  </div>
                </div>
                <button
                  onClick={async () => {
                    try {
                      await apiRequest(`/projects/${p.id}`, { method: 'DELETE' });
                      await loadAll();
                    } catch (err: any) {
                      setError(err.message);
                    }
                  }}
                  className="text-rose-400"
                >
                  <Trash2 className="h-4 w-4" />
                </button>
              </div>
            ))}
          </div>
        </div>

        <div className="card space-y-4">
          <h3 className="flex items-center gap-2 text-base font-semibold text-white">
            <Award className="h-4 w-4 text-amber-400" /> Certificates
          </h3>
          <form onSubmit={addCert} className="space-y-2">
            <input className="input-field" placeholder="Certificate Title" value={certTitle} onChange={(e) => setCertTitle(e.target.value)} required />
            <div className="grid grid-cols-2 gap-2">
              <input className="input-field" placeholder="Issuer" value={certIssuer} onChange={(e) => setCertIssuer(e.target.value)} required />
              <input className="input-field" type="date" value={certDate} onChange={(e) => setCertDate(e.target.value)} required />
            </div>
            <button type="submit" className="btn-primary text-xs"><Plus className="h-3.5 w-3.5" /> Add Certificate</button>
          </form>
          <div className="space-y-2">
            {certificates.map((c) => (
              <div key={c.id} className="flex items-center justify-between rounded-xl border border-slate-800 bg-slate-950/60 p-3">
                <div>
                  <p className="font-semibold text-white">{c.title}</p>
                  <p className="text-xs text-slate-400">{c.issuer} · {c.issue_date?.slice(0, 10)}</p>
                </div>
                <button
                  onClick={async () => {
                    try {
                      await apiRequest(`/certificates/${c.id}`, { method: 'DELETE' });
                      await loadAll();
                    } catch (err: any) {
                      setError(err.message);
                    }
                  }}
                  className="text-rose-400"
                >
                  <Trash2 className="h-4 w-4" />
                </button>
              </div>
            ))}
          </div>
        </div>
      </div>

      <div className="card space-y-4">
        <div className="flex flex-wrap items-center justify-between gap-3">
          <h3 className="flex items-center gap-2 text-base font-semibold text-white">
            <FileText className="h-4 w-4 text-sky-400" /> CV Profiles & Version Snapshots
          </h3>
          <form onSubmit={createCv} className="flex gap-2">
            <input className="input-field w-56" placeholder="CV Title (e.g. Backend CV)" value={cvTitle} onChange={(e) => setCvTitle(e.target.value)} required />
            <button type="submit" className="btn-primary text-xs">Generate CV Snapshot</button>
          </form>
        </div>
        <div className="grid gap-3 md:grid-cols-2">
          {cvs.map((cv) => (
            <div key={cv.id} className="rounded-xl border border-slate-800 bg-slate-950/60 p-4">
              <p className="font-semibold text-white">{cv.title}</p>
              <p className="text-xs text-slate-400">Template: {cv.template_name} · Versions: {cv.versions?.length || 0}</p>
              <button
                onClick={async () => {
                  try {
                    await apiRequest(`/cvs/${cv.id}/versions`, { method: 'POST' });
                    setNotice('New CV version saved.');
                    await loadAll();
                  } catch (err: any) {
                    setError(err.message);
                  }
                }}
                className="btn-secondary mt-3 py-1.5 text-xs"
              >
                Save New Version Snapshot
              </button>
            </div>
          ))}
        </div>
      </div>
    </div>
  );
};
