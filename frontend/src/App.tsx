import React, { useEffect, useState } from 'react';
import {
  Brain,
  Briefcase,
  Compass,
  FileText,
  LayoutDashboard,
  LogOut,
  Menu,
  MessageSquare,
  Sparkles,
  User as UserIcon,
  X,
} from 'lucide-react';
import { apiRequest, getToken, setToken } from '@/lib/api';
import { User } from '@/types';
import { AuthPage } from '@/pages/AuthPage';
import { DashboardPage } from '@/pages/DashboardPage';
import { ProfilePage } from '@/pages/ProfilePage';
import { CareerMemoryPage } from '@/pages/CareerMemoryPage';
import { ChatAdvisorPage } from '@/pages/ChatAdvisorPage';
import { AssessmentAndCareerPage } from '@/pages/AssessmentAndCareerPage';
import { PortfolioAndCvPage } from '@/pages/PortfolioAndCvPage';
import { JobsAndAdminPage } from '@/pages/JobsAndAdminPage';

type TabId = 'dashboard' | 'profile' | 'memory' | 'chat' | 'assessments' | 'portfolio' | 'jobs';

export default function App() {
  const [user, setUser] = useState<User | null>(null);
  const [checkingAuth, setCheckingAuth] = useState(true);
  const [sessionNotice, setSessionNotice] = useState('');
  const [tab, setTab] = useState<TabId>('dashboard');
  const [mobileMenuOpen, setMobileMenuOpen] = useState(false);

  useEffect(() => {
    const handleUnauthorized = () => {
      setToken(null);
      setUser(null);
      setSessionNotice('Your session expired. Please sign in again.');
    };
    window.addEventListener('ai-career:unauthorized', handleUnauthorized);
    return () => window.removeEventListener('ai-career:unauthorized', handleUnauthorized);
  }, []);

  useEffect(() => {
    if (!getToken()) {
      setCheckingAuth(false);
      return;
    }
    apiRequest<{ user: User }>('/auth/me')
      .then((res) => setUser(res.user))
      .catch(() => setToken(null))
      .finally(() => setCheckingAuth(false));
  }, []);

  const handleLogout = async () => {
    await apiRequest('/auth/logout', { method: 'POST' }).catch(() => {});
    setToken(null);
    setUser(null);
    setSessionNotice('');
  };

  if (checkingAuth) {
    return (
      <div className="flex min-h-screen items-center justify-center bg-slate-950 text-sm text-slate-400">
        Initializing AI Career...
      </div>
    );
  }

  if (!user) {
    return (
      <AuthPage
        sessionNotice={sessionNotice}
        onSuccess={(u) => {
          setSessionNotice('');
          setUser(u);
          setTab('dashboard');
        }}
      />
    );
  }

  const navItems: { id: TabId; label: string; icon: any }[] = [
    { id: 'dashboard', label: 'Dashboard', icon: LayoutDashboard },
    { id: 'profile', label: 'Profile & Files', icon: UserIcon },
    { id: 'memory', label: 'AI Career Memory', icon: Brain },
    { id: 'chat', label: 'AI Advisor Chat', icon: MessageSquare },
    { id: 'assessments', label: 'Assessments & Roadmaps', icon: Compass },
    { id: 'portfolio', label: 'CV & Portfolio', icon: FileText },
    { id: 'jobs', label: user.role === 'admin' ? 'Admin & Jobs' : 'Jobs & Internships', icon: Briefcase },
  ];

  const selectTab = (id: TabId) => {
    setTab(id);
    setMobileMenuOpen(false);
  };

  return (
    <div className="flex min-h-screen flex-col bg-slate-950 text-slate-100 md:flex-row">
      {/* Mobile Header */}
      <header className="flex items-center justify-between border-b border-slate-800 bg-slate-900/90 px-4 py-3 md:hidden">
        <div className="flex items-center gap-2">
          <div className="flex h-8 w-8 items-center justify-center rounded-lg bg-indigo-600 text-white">
            <Sparkles className="h-4 w-4" />
          </div>
          <span className="text-sm font-bold text-white">AI Career</span>
        </div>
        <button
          type="button"
          aria-label="Toggle navigation"
          onClick={() => setMobileMenuOpen((v) => !v)}
          className="rounded-lg border border-slate-700 p-2 text-slate-300"
        >
          {mobileMenuOpen ? <X className="h-4 w-4" /> : <Menu className="h-4 w-4" />}
        </button>
      </header>

      {/* Sidebar */}
      <aside
        className={`${
          mobileMenuOpen ? 'flex' : 'hidden'
        } w-full shrink-0 flex-col justify-between border-b border-slate-800 bg-slate-900/80 p-4 md:flex md:w-64 md:border-b-0 md:border-r`}
      >
        <div className="space-y-6">
          <div className="hidden items-center gap-2.5 px-2 md:flex">
            <div className="flex h-9 w-9 items-center justify-center rounded-xl bg-indigo-600 text-white">
              <Sparkles className="h-5 w-5" />
            </div>
            <div>
              <p className="text-sm font-bold text-white">AI Career</p>
              <p className="text-[11px] text-slate-400 capitalize">{user.role} Workspace</p>
            </div>
          </div>

          <nav className="space-y-1">
            {navItems.map((item) => (
              <button
                key={item.id}
                onClick={() => selectTab(item.id)}
                className={`flex w-full items-center gap-2.5 rounded-xl px-3 py-2.5 text-sm font-medium transition ${
                  tab === item.id
                    ? 'bg-indigo-600 text-white shadow'
                    : 'text-slate-400 hover:bg-slate-800 hover:text-slate-100'
                }`}
              >
                <item.icon className="h-4 w-4" />
                {item.label}
              </button>
            ))}
          </nav>
        </div>

        <div className="mt-4 space-y-3 border-t border-slate-800 pt-4">
          <div className="px-2">
            <p className="truncate text-sm font-semibold text-white">{user.name}</p>
            <p className="truncate text-xs text-slate-400">{user.email}</p>
          </div>
          <button onClick={handleLogout} className="btn-secondary w-full justify-start text-xs text-rose-300">
            <LogOut className="h-4 w-4" /> Sign Out
          </button>
        </div>
      </aside>

      <main className="flex-1 overflow-y-auto p-4 sm:p-6 lg:p-8">
        {tab === 'dashboard' && <DashboardPage />}
        {tab === 'profile' && <ProfilePage />}
        {tab === 'memory' && <CareerMemoryPage />}
        {tab === 'chat' && <ChatAdvisorPage />}
        {tab === 'assessments' && <AssessmentAndCareerPage />}
        {tab === 'portfolio' && <PortfolioAndCvPage />}
        {tab === 'jobs' && <JobsAndAdminPage user={user} />}
      </main>
    </div>
  );
}
