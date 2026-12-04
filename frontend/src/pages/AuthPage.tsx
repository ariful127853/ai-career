import React, { useState } from 'react';
import { Sparkles, KeyRound } from 'lucide-react';
import { apiRequest, setToken } from '@/lib/api';
import { User } from '@/types';

interface AuthPageProps {
  onSuccess: (user: User) => void;
  sessionNotice?: string;
}

export const AuthPage: React.FC<AuthPageProps> = ({ onSuccess, sessionNotice }) => {
  const [mode, setMode] = useState<'login' | 'register' | 'admin' | 'forgot'>('login');
  const [name, setName] = useState('');
  const [email, setEmail] = useState('');
  const [password, setPassword] = useState('');
  const [passwordConfirmation, setPasswordConfirmation] = useState('');
  const [university, setUniversity] = useState('');
  const [targetRole, setTargetRole] = useState('');
  const [error, setError] = useState('');
  const [notice, setNotice] = useState(sessionNotice || '');
  const [loading, setLoading] = useState(false);

  const switchMode = (next: 'login' | 'register' | 'admin' | 'forgot') => {
    setMode(next);
    setError('');
    setNotice('');
    setPassword('');
    setPasswordConfirmation('');
  };

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    setError('');
    setNotice('');
    setLoading(true);
    try {
      if (mode === 'forgot') {
        const res = await apiRequest<{ message: string }>('/auth/forgot-password', {
          method: 'POST',
          body: JSON.stringify({ email }),
        });
        setNotice(res.message);
        return;
      }

      const endpoint =
        mode === 'register'
          ? '/auth/register'
          : mode === 'admin'
            ? '/auth/admin/login'
            : '/auth/login';

      const payload =
        mode === 'register'
          ? {
              name,
              email,
              password,
              password_confirmation: passwordConfirmation,
              university,
              target_role: targetRole,
            }
          : { email, password };

      const res = await apiRequest<{ user: User; token: string }>(endpoint, {
        method: 'POST',
        body: JSON.stringify(payload),
      });

      setToken(res.token);
      onSuccess(res.user);
    } catch (err: any) {
      setError(err.message || 'Authentication failed');
    } finally {
      setLoading(false);
    }
  };

  return (
    <div className="flex min-h-screen items-center justify-center bg-gradient-to-br from-slate-950 via-slate-900 to-indigo-950 p-4">
      <div className="w-full max-w-md space-y-6 rounded-3xl border border-slate-800 bg-slate-900/90 p-8 shadow-2xl">
        <div className="text-center">
          <div className="mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-2xl bg-indigo-600/20 text-indigo-400">
            <Sparkles className="h-6 w-6" />
          </div>
          <h1 className="text-2xl font-bold text-white">AI Career Platform</h1>
          <p className="mt-1 text-sm text-slate-400">
            Personal Career Growth & Digital Portfolio
          </p>
        </div>

        <div className="grid grid-cols-3 gap-2 rounded-xl bg-slate-950 p-1">
          <button
            type="button"
            onClick={() => switchMode('login')}
            className={`rounded-lg py-2 text-xs font-semibold transition ${
              mode === 'login' ? 'bg-indigo-600 text-white' : 'text-slate-400 hover:text-white'
            }`}
          >
            Student Login
          </button>
          <button
            type="button"
            onClick={() => switchMode('register')}
            className={`rounded-lg py-2 text-xs font-semibold transition ${
              mode === 'register' ? 'bg-indigo-600 text-white' : 'text-slate-400 hover:text-white'
            }`}
          >
            Register
          </button>
          <button
            type="button"
            onClick={() => switchMode('admin')}
            className={`rounded-lg py-2 text-xs font-semibold transition ${
              mode === 'admin' ? 'bg-indigo-600 text-white' : 'text-slate-400 hover:text-white'
            }`}
          >
            Admin Login
          </button>
        </div>

        {notice && (
          <div className="rounded-xl border border-emerald-500/40 bg-emerald-500/10 p-3 text-xs text-emerald-300">
            {notice}
          </div>
        )}

        {error && (
          <div className="rounded-xl border border-rose-500/40 bg-rose-500/10 p-3 text-xs text-rose-300">
            {error}
          </div>
        )}

        <form onSubmit={handleSubmit} className="space-y-4">
          {mode === 'register' && (
            <>
              <input
                className="input-field"
                placeholder="Full Name"
                value={name}
                onChange={(e) => setName(e.target.value)}
                required
              />
              <input
                className="input-field"
                placeholder="University (Optional)"
                value={university}
                onChange={(e) => setUniversity(e.target.value)}
              />
              <input
                className="input-field"
                placeholder="Target Role (e.g., Full-Stack AI Engineer)"
                value={targetRole}
                onChange={(e) => setTargetRole(e.target.value)}
              />
            </>
          )}

          <input
            className="input-field"
            type="email"
            placeholder="Email address"
            autoComplete="email"
            value={email}
            onChange={(e) => setEmail(e.target.value)}
            required
          />

          {mode !== 'forgot' && (
            <input
              className="input-field"
              type="password"
              placeholder="Password"
              autoComplete={mode === 'register' ? 'new-password' : 'current-password'}
              value={password}
              onChange={(e) => setPassword(e.target.value)}
              required
            />
          )}

          {mode === 'register' && (
            <input
              className="input-field"
              type="password"
              placeholder="Confirm Password"
              autoComplete="new-password"
              value={passwordConfirmation}
              onChange={(e) => setPasswordConfirmation(e.target.value)}
              required
            />
          )}

          <button type="submit" disabled={loading} className="btn-primary w-full py-2.5">
            {loading
              ? 'Please wait...'
              : mode === 'register'
                ? 'Create Student Account'
                : mode === 'admin'
                  ? 'Sign In as Admin'
                  : mode === 'forgot'
                    ? 'Request Password Reset'
                    : 'Sign In as Student'}
          </button>
        </form>

        <div className="flex items-center justify-between text-xs text-slate-400">
          {mode !== 'forgot' ? (
            <button
              type="button"
              onClick={() => switchMode('forgot')}
              className="inline-flex items-center gap-1 text-indigo-400 hover:text-indigo-300"
            >
              <KeyRound className="h-3.5 w-3.5" /> Forgot password?
            </button>
          ) : (
            <button
              type="button"
              onClick={() => switchMode('login')}
              className="text-indigo-400 hover:text-indigo-300"
            >
              Back to Sign In
            </button>
          )}
        </div>
      </div>
    </div>
  );
};
