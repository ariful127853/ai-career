import React, { useEffect, useState } from 'react';
import { Brain, CheckCircle2, XCircle, Sparkles } from 'lucide-react';
import { apiRequest } from '@/lib/api';
import { CareerMemory } from '@/types';

export const CareerMemoryPage: React.FC = () => {
  const [memories, setMemories] = useState<CareerMemory[]>([]);
  const [narrative, setNarrative] = useState('');
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState('');

  const loadMemories = async () => {
    try {
      const res = await apiRequest<{ data: CareerMemory[] }>('/career-memories');
      setMemories(res.data || []);
    } catch (err: any) {
      setError(err.message || 'Failed to load career memories.');
    }
  };

  useEffect(() => {
    loadMemories();
  }, []);

  const handleExtract = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!narrative.trim()) return;
    setError('');
    setLoading(true);
    try {
      await apiRequest('/career-memories/extract', {
        method: 'POST',
        body: JSON.stringify({ input: narrative, source_type: 'manual_input' }),
      });
      setNarrative('');
      await loadMemories();
    } catch (err: any) {
      setError(err.message || 'AI extraction failed. Please try again later.');
    } finally {
      setLoading(false);
    }
  };

  const handleConfirm = async (id: number, action: 'confirmed' | 'rejected') => {
    setError('');
    try {
      await apiRequest(`/career-memories/${id}/confirm`, {
        method: 'POST',
        body: JSON.stringify({ action }),
      });
      await loadMemories();
    } catch (err: any) {
      setError(err.message || 'Failed to update memory.');
    }
  };

  const drafts = memories.filter((m) => m.status === 'draft');
  const confirmed = memories.filter((m) => m.status === 'confirmed');

  return (
    <div className="space-y-6">
      <div>
        <h2 className="text-2xl font-bold text-white">AI Career Memory</h2>
        <p className="text-sm text-slate-400">
          AI extracts skills, projects & certificates into Drafts — only saved as official Career Memory after your confirmation.
        </p>
      </div>

      {error && (
        <div className="rounded-xl border border-rose-500/40 bg-rose-500/10 p-3 text-xs text-rose-300">
          {error}
        </div>
      )}

      <form onSubmit={handleExtract} className="card space-y-3">
        <label className="text-sm font-medium text-slate-300">
          Describe a recent project, skill, or certificate (min 10 characters)
        </label>
        <textarea
          className="input-field"
          rows={3}
          minLength={10}
          placeholder="Example: I built a React and Laravel e-commerce platform with MySQL and earned an AWS Cloud Practitioner certificate."
          value={narrative}
          onChange={(e) => setNarrative(e.target.value)}
          required
        />
        <button type="submit" disabled={loading} className="btn-primary">
          <Sparkles className="h-4 w-4" />
          {loading ? 'Extracting Drafts...' : 'Extract Career Memories'}
        </button>
      </form>

      <div className="grid gap-6 lg:grid-cols-2">
        <div className="card space-y-3">
          <h3 className="flex items-center gap-2 text-base font-semibold text-amber-300">
            <Brain className="h-4 w-4" /> Pending Drafts ({drafts.length})
          </h3>
          {drafts.map((d) => (
            <div key={d.id} className="rounded-xl border border-amber-500/20 bg-slate-950/70 p-4">
              <div className="flex items-center justify-between">
                <span className="rounded bg-amber-500/20 px-2 py-0.5 text-xs font-semibold text-amber-300">
                  {d.memory_type}
                </span>
                <span className="text-xs text-slate-500">Confidence: {Math.round(Number(d.confidence_score) * 100)}%</span>
              </div>
              <p className="mt-2 font-semibold text-white">{d.title}</p>
              <p className="mt-1 text-xs text-slate-400">{d.summary}</p>
              <div className="mt-3 flex gap-2">
                <button onClick={() => handleConfirm(d.id, 'confirmed')} className="btn-primary py-1.5 text-xs">
                  <CheckCircle2 className="h-3.5 w-3.5" /> Confirm Memory
                </button>
                <button onClick={() => handleConfirm(d.id, 'rejected')} className="btn-secondary py-1.5 text-xs text-rose-300">
                  <XCircle className="h-3.5 w-3.5" /> Reject
                </button>
              </div>
            </div>
          ))}
          {drafts.length === 0 && <p className="text-xs text-slate-500">No draft extractions awaiting confirmation.</p>}
        </div>

        <div className="card space-y-3">
          <h3 className="flex items-center gap-2 text-base font-semibold text-emerald-300">
            <CheckCircle2 className="h-4 w-4" /> Official Confirmed Memories ({confirmed.length})
          </h3>
          {confirmed.map((c) => (
            <div key={c.id} className="rounded-xl border border-emerald-500/20 bg-slate-950/70 p-4">
              <div className="flex items-center justify-between">
                <span className="rounded bg-emerald-500/20 px-2 py-0.5 text-xs font-semibold text-emerald-300">
                  {c.memory_type}
                </span>
                <span className="text-xs text-slate-500">Confirmed</span>
              </div>
              <p className="mt-2 font-semibold text-white">{c.title}</p>
              <p className="mt-1 text-xs text-slate-400">{c.summary}</p>
            </div>
          ))}
          {confirmed.length === 0 && <p className="text-xs text-slate-500">Confirm drafts to build your official Career Memory.</p>}
        </div>
      </div>
    </div>
  );
};
