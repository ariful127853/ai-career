import React, { useEffect, useState } from 'react';
import { Download, Save, Trash2, Upload } from 'lucide-react';
import { apiDownload, apiRequest } from '@/lib/api';

export const ProfilePage: React.FC = () => {
  const [profileData, setProfileData] = useState<any>(null);
  const [form, setForm] = useState<any>({});
  const [files, setFiles] = useState<any[]>([]);
  const [statusMsg, setStatusMsg] = useState('');
  const [errorMsg, setErrorMsg] = useState('');
  const [saving, setSaving] = useState(false);

  const loadAll = async () => {
    try {
      const [profRes, filesRes] = await Promise.all([
        apiRequest('/profile'),
        apiRequest('/evidence-files'),
      ]);
      setProfileData(profRes.data);
      setForm({
        name: profRes.data.name || '',
        headline: profRes.data.student_profile?.headline || '',
        bio: profRes.data.student_profile?.bio || '',
        university: profRes.data.student_profile?.university || '',
        degree_program: profRes.data.student_profile?.degree_program || '',
        target_role: profRes.data.student_profile?.target_role || '',
        github_url: profRes.data.student_profile?.github_url || '',
        linkedin_url: profRes.data.student_profile?.linkedin_url || '',
      });
      setFiles(filesRes.data?.data ?? filesRes.data ?? []);
    } catch (err: any) {
      setErrorMsg(err.message || 'Failed to load profile.');
    }
  };

  useEffect(() => {
    loadAll();
  }, []);

  const handleSave = async (e: React.FormEvent) => {
    e.preventDefault();
    setErrorMsg('');
    setStatusMsg('');
    setSaving(true);
    try {
      await apiRequest('/profile', { method: 'PUT', body: JSON.stringify(form) });
      setStatusMsg('Profile saved.');
      await loadAll();
    } catch (err: any) {
      setErrorMsg(err.message || 'Failed to save profile.');
    } finally {
      setSaving(false);
    }
  };

  const handleFileUpload = async (e: React.ChangeEvent<HTMLInputElement>) => {
    const file = e.target.files?.[0];
    if (!file) return;
    setErrorMsg('');
    setStatusMsg('');
    try {
      const fd = new FormData();
      fd.append('file', file);
      fd.append('category', 'cv');
      await apiRequest('/evidence-files', { method: 'POST', body: fd });
      setStatusMsg('Private evidence file uploaded.');
      await loadAll();
    } catch (err: any) {
      setErrorMsg(err.message || 'File upload failed.');
    } finally {
      e.target.value = '';
    }
  };

  const handleDownload = async (file: any) => {
    setErrorMsg('');
    try {
      await apiDownload(`/evidence-files/${file.id}/download`, file.original_name);
    } catch (err: any) {
      setErrorMsg(err.message || 'Download failed.');
    }
  };

  const deleteFile = async (id: number) => {
    setErrorMsg('');
    try {
      await apiRequest(`/evidence-files/${id}`, { method: 'DELETE' });
      await loadAll();
    } catch (err: any) {
      setErrorMsg(err.message || 'Failed to delete file.');
    }
  };

  if (!profileData && !errorMsg) return <div className="text-sm text-slate-400">Loading profile...</div>;

  return (
    <div className="space-y-6">
      <div className="flex flex-wrap items-center justify-between gap-2">
        <h2 className="text-2xl font-bold text-white">Student Profile & Private Documents</h2>
        {statusMsg && <span className="text-xs font-medium text-emerald-400">{statusMsg}</span>}
      </div>

      {errorMsg && (
        <div className="rounded-xl border border-rose-500/40 bg-rose-500/10 p-3 text-xs text-rose-300">
          {errorMsg}
        </div>
      )}

      <form onSubmit={handleSave} className="card grid gap-4 md:grid-cols-2">
        <input className="input-field" placeholder="Full Name" value={form.name || ''} onChange={(e) => setForm({ ...form, name: e.target.value })} required />
        <input className="input-field" placeholder="Headline" value={form.headline || ''} onChange={(e) => setForm({ ...form, headline: e.target.value })} />
        <input className="input-field" placeholder="University" value={form.university || ''} onChange={(e) => setForm({ ...form, university: e.target.value })} />
        <input className="input-field" placeholder="Degree Program" value={form.degree_program || ''} onChange={(e) => setForm({ ...form, degree_program: e.target.value })} />
        <input className="input-field" placeholder="Target Role" value={form.target_role || ''} onChange={(e) => setForm({ ...form, target_role: e.target.value })} />
        <input className="input-field" placeholder="GitHub URL" value={form.github_url || ''} onChange={(e) => setForm({ ...form, github_url: e.target.value })} />
        <textarea className="input-field md:col-span-2" rows={3} placeholder="Bio" value={form.bio || ''} onChange={(e) => setForm({ ...form, bio: e.target.value })} />
        <div className="md:col-span-2">
          <button type="submit" disabled={saving} className="btn-primary">
            <Save className="h-4 w-4" /> {saving ? 'Saving...' : 'Save Profile'}
          </button>
        </div>
      </form>

      <div className="card space-y-4">
        <div className="flex flex-wrap items-center justify-between gap-3">
          <div>
            <h3 className="text-base font-semibold text-white">Private Evidence Storage</h3>
            <p className="text-xs text-slate-400">PDF, PNG, JPG, WEBP, or TXT up to 10 MB — accessible only to you</p>
          </div>
          <label className="btn-secondary cursor-pointer">
            <Upload className="h-4 w-4" /> Upload File
            <input type="file" accept=".pdf,.png,.jpg,.jpeg,.webp,.txt" className="hidden" onChange={handleFileUpload} />
          </label>
        </div>

        <div className="space-y-2">
          {files.map((f) => (
            <div key={f.id} className="flex items-center justify-between rounded-xl border border-slate-800 bg-slate-950/60 px-4 py-2.5 text-sm">
              <div className="min-w-0 truncate">
                <span className="font-medium text-white">{f.original_name}</span>
                <span className="ml-2 rounded bg-slate-800 px-2 py-0.5 text-xs text-slate-400">{f.category}</span>
              </div>
              <div className="flex items-center gap-3 shrink-0">
                <button type="button" onClick={() => handleDownload(f)} className="text-indigo-400 hover:text-indigo-300" title="Download">
                  <Download className="h-4 w-4" />
                </button>
                <button type="button" onClick={() => deleteFile(f.id)} className="text-rose-400 hover:text-rose-300" title="Delete">
                  <Trash2 className="h-4 w-4" />
                </button>
              </div>
            </div>
          ))}
          {files.length === 0 && <p className="text-xs text-slate-500">No private documents uploaded yet.</p>}
        </div>
      </div>
    </div>
  );
};
