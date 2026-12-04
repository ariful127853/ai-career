import React, { useEffect, useRef, useState } from 'react';
import { Bot, MessageSquare, Plus, Send, Sparkles, Trash2, User as UserIcon } from 'lucide-react';
import { apiRequest } from '@/lib/api';

interface Conversation {
  id: number;
  title: string;
  messages_count?: number;
  updated_at?: string;
}

interface ChatMessageItem {
  id: number | string;
  sender_role: 'user' | 'assistant' | 'system';
  content: string;
  created_at?: string;
}

const STARTER_PROMPTS = [
  'How can I become a good software engineer?',
  'Based on my skills, what should I learn next?',
  'How can I improve my projects for internships?',
];

export const ChatAdvisorPage: React.FC = () => {
  const [conversations, setConversations] = useState<Conversation[]>([]);
  const [activeId, setActiveId] = useState<number | null>(() => {
    const saved = sessionStorage.getItem('ai_career_active_chat');
    return saved ? Number(saved) : null;
  });
  const [messages, setMessages] = useState<ChatMessageItem[]>([]);
  const [input, setInput] = useState('');
  const [loadingList, setLoadingList] = useState(true);
  const [loadingMessages, setLoadingMessages] = useState(false);
  const [sending, setSending] = useState(false);
  const [error, setError] = useState('');

  const bottomRef = useRef<HTMLDivElement | null>(null);

  const scrollToBottom = () => {
    bottomRef.current?.scrollIntoView({ behavior: 'smooth' });
  };

  useEffect(() => {
    scrollToBottom();
  }, [messages, sending]);

  const loadConversations = async (preferredId?: number | null) => {
    try {
      const res = await apiRequest<{ data: Conversation[] }>('/conversations');
      const list = res.data || [];
      setConversations(list);

      const target =
        preferredId && list.some((c) => c.id === preferredId)
          ? preferredId
          : activeId && list.some((c) => c.id === activeId)
            ? activeId
            : list[0]?.id ?? null;

      if (target) {
        await selectConversation(target);
      } else {
        setActiveId(null);
        setMessages([]);
      }
    } catch (err: any) {
      setError(err.message || 'Failed to load conversations.');
    } finally {
      setLoadingList(false);
    }
  };

  const selectConversation = async (id: number) => {
    setActiveId(id);
    sessionStorage.setItem('ai_career_active_chat', String(id));
    setError('');
    setLoadingMessages(true);
    try {
      const res = await apiRequest<{ data: ChatMessageItem[] }>(`/conversations/${id}/messages`);
      setMessages(res.data || []);
    } catch (err: any) {
      setError(err.message || 'Failed to load conversation messages.');
    } finally {
      setLoadingMessages(false);
    }
  };

  const createNewChat = async () => {
    setError('');
    try {
      const res = await apiRequest<{ data: Conversation }>('/conversations', {
        method: 'POST',
        body: JSON.stringify({ title: 'New Chat' }),
      });
      setConversations((prev) => [res.data, ...prev]);
      setActiveId(res.data.id);
      sessionStorage.setItem('ai_career_active_chat', String(res.data.id));
      setMessages([]);
    } catch (err: any) {
      setError(err.message || 'Failed to create a new conversation.');
    }
  };

  const deleteConversation = async (e: React.MouseEvent, id: number) => {
    e.stopPropagation();
    setError('');
    try {
      await apiRequest(`/conversations/${id}`, { method: 'DELETE' });
      const remaining = conversations.filter((c) => c.id !== id);
      setConversations(remaining);
      if (activeId === id) {
        sessionStorage.removeItem('ai_career_active_chat');
        const nextId = remaining[0]?.id ?? null;
        if (nextId) {
          await selectConversation(nextId);
        } else {
          setActiveId(null);
          setMessages([]);
        }
      }
    } catch (err: any) {
      setError(err.message || 'Failed to delete conversation.');
    }
  };

  useEffect(() => {
    loadConversations();
  }, []);

  const sendMessageText = async (textToSend: string) => {
    const trimmed = textToSend.trim();
    if (!trimmed || sending) return;

    setError('');
    setSending(true);
    setInput('');

    let targetId = activeId;
    try {
      if (!targetId) {
        const created = await apiRequest<{ data: Conversation }>('/conversations', {
          method: 'POST',
          body: JSON.stringify({ title: 'New Chat' }),
        });
        targetId = created.data.id;
        setActiveId(targetId);
        sessionStorage.setItem('ai_career_active_chat', String(targetId));
        setConversations((prev) => [created.data, ...prev]);
      }

      // Optimistically render the user's message while AI thinks
      const optimisticUserMsg: ChatMessageItem = {
        id: `temp-${Date.now()}`,
        sender_role: 'user',
        content: trimmed,
        created_at: new Date().toISOString(),
      };
      setMessages((prev) => [...prev, optimisticUserMsg]);

      const res = await apiRequest<{
        conversation?: Conversation;
        user_message: ChatMessageItem;
        assistant_message: ChatMessageItem;
      }>(`/conversations/${targetId}/messages`, {
        method: 'POST',
        body: JSON.stringify({ content: trimmed }),
      });

      setMessages((prev) => [
        ...prev.filter((m) => m.id !== optimisticUserMsg.id),
        res.user_message,
        res.assistant_message,
      ]);

      if (res.conversation) {
        setConversations((prev) =>
          prev.map((c) => (c.id === res.conversation!.id ? res.conversation! : c))
        );
      }
    } catch (err: any) {
      setError(err.message || 'AI service is temporarily unavailable. Please try again later.');
      // Re-sync persisted messages from MySQL if user message was saved before AI error
      if (targetId) {
        const sync = await apiRequest<{ data: ChatMessageItem[] }>(`/conversations/${targetId}/messages`).catch(() => null);
        if (sync?.data) {
          setMessages(sync.data);
        }
      }
    } finally {
      setSending(false);
    }
  };

  const handleSubmit = (e: React.FormEvent) => {
    e.preventDefault();
    sendMessageText(input);
  };

  const handleKeyDown = (e: React.KeyboardEvent<HTMLTextAreaElement>) => {
    if (e.key === 'Enter' && !e.shiftKey) {
      e.preventDefault();
      sendMessageText(input);
    }
  };

  return (
    <div className="grid gap-4 lg:grid-cols-4">
      {/* Sidebar: + New Chat & Previous Chats */}
      <div className="card flex flex-col space-y-3 lg:h-[640px]">
        <button onClick={createNewChat} className="btn-primary w-full justify-center py-2.5 text-xs">
          <Plus className="h-4 w-4" /> New Chat
        </button>

        <div className="text-[11px] font-semibold uppercase tracking-wider text-slate-500">
          Previous Chats
        </div>

        <div className="flex-1 space-y-1.5 overflow-y-auto pr-1">
          {loadingList ? (
            <p className="text-xs text-slate-500">Loading chats...</p>
          ) : conversations.length === 0 ? (
            <p className="text-xs text-slate-500">No conversations yet. Start a new chat!</p>
          ) : (
            conversations.map((c) => (
              <div
                key={c.id}
                onClick={() => selectConversation(c.id)}
                className={`group flex cursor-pointer items-center justify-between gap-2 rounded-xl px-3 py-2.5 text-xs transition ${
                  activeId === c.id
                    ? 'bg-indigo-600 text-white'
                    : 'bg-slate-950/60 text-slate-300 hover:bg-slate-800'
                }`}
              >
                <div className="flex min-w-0 items-center gap-2">
                  <MessageSquare className="h-3.5 w-3.5 shrink-0" />
                  <span className="truncate">{c.title}</span>
                </div>
                <button
                  type="button"
                  aria-label="Delete conversation"
                  onClick={(e) => deleteConversation(e, c.id)}
                  className="opacity-60 transition hover:text-rose-300 group-hover:opacity-100"
                >
                  <Trash2 className="h-3.5 w-3.5" />
                </button>
              </div>
            ))
          )}
        </div>
      </div>

      {/* Main Chat Panel */}
      <div className="card flex h-[640px] flex-col lg:col-span-3">
        <div className="mb-3 flex items-center justify-between border-b border-slate-800 pb-3">
          <div className="flex items-center gap-2.5">
            <div className="flex h-9 w-9 items-center justify-center rounded-xl bg-indigo-600/20 text-indigo-400">
              <Bot className="h-5 w-5" />
            </div>
            <div>
              <h2 className="text-base font-bold text-white">AI Career Advisor</h2>
              <p className="text-xs text-slate-400">
                Personalized guidance grounded in your confirmed Career Memory & conversation history
              </p>
            </div>
          </div>
        </div>

        {error && (
          <div className="mb-3 rounded-xl border border-rose-500/40 bg-rose-500/10 p-3 text-xs text-rose-300">
            {error}
          </div>
        )}

        <div className="flex-1 space-y-4 overflow-y-auto pr-2">
          {loadingMessages ? (
            <p className="pt-16 text-center text-sm text-slate-400">Loading conversation...</p>
          ) : messages.length === 0 ? (
            <div className="flex h-full flex-col items-center justify-center space-y-4 px-4 text-center">
              <div className="flex h-12 w-12 items-center justify-center rounded-2xl bg-indigo-600/15 text-indigo-400">
                <Sparkles className="h-6 w-6" />
              </div>
              <div>
                <h3 className="text-base font-semibold text-white">How can I help your career today?</h3>
                <p className="mt-1 max-w-md text-xs text-slate-400">
                  Ask about software engineering paths, skill gaps, project ideas, or interview preparation.
                </p>
              </div>
              <div className="flex flex-wrap justify-center gap-2">
                {STARTER_PROMPTS.map((prompt) => (
                  <button
                    key={prompt}
                    type="button"
                    onClick={() => sendMessageText(prompt)}
                    className="rounded-xl border border-slate-700 bg-slate-950/70 px-3 py-2 text-xs text-slate-300 transition hover:border-indigo-500 hover:text-white"
                  >
                    {prompt}
                  </button>
                ))}
              </div>
            </div>
          ) : (
            messages.map((m) => (
              <div
                key={m.id}
                className={`flex items-start gap-2.5 ${m.sender_role === 'user' ? 'justify-end' : 'justify-start'}`}
              >
                {m.sender_role !== 'user' && (
                  <div className="mt-1 flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-indigo-600/20 text-indigo-400">
                    <Bot className="h-4 w-4" />
                  </div>
                )}

                <div
                  className={`max-w-[82%] rounded-2xl px-4 py-3 text-sm leading-relaxed ${
                    m.sender_role === 'user'
                      ? 'bg-indigo-600 text-white'
                      : 'border border-slate-800 bg-slate-900/90 text-slate-100'
                  }`}
                >
                  <div className="whitespace-pre-wrap break-words">{m.content}</div>
                  {m.created_at && (
                    <div className={`mt-1.5 text-[10px] ${m.sender_role === 'user' ? 'text-indigo-200' : 'text-slate-500'}`}>
                      {new Date(m.created_at).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' })}
                    </div>
                  )}
                </div>

                {m.sender_role === 'user' && (
                  <div className="mt-1 flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-slate-800 text-slate-300">
                    <UserIcon className="h-4 w-4" />
                  </div>
                )}
              </div>
            ))
          )}

          {sending && (
            <div className="flex items-center gap-2.5">
              <div className="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-indigo-600/20 text-indigo-400">
                <Bot className="h-4 w-4" />
              </div>
              <div className="rounded-2xl border border-slate-800 bg-slate-900/90 px-4 py-3 text-xs text-slate-300">
                <span className="animate-pulse">AI Career Advisor is thinking...</span>
              </div>
            </div>
          )}

          <div ref={bottomRef} />
        </div>

        <form onSubmit={handleSubmit} className="mt-3 flex items-end gap-2 border-t border-slate-800 pt-3">
          <textarea
            className="input-field max-h-32 min-h-[44px] resize-none"
            rows={1}
            placeholder="Ask AI Career Advisor... (Enter to send, Shift+Enter for new line)"
            value={input}
            onChange={(e) => setInput(e.target.value)}
            onKeyDown={handleKeyDown}
            disabled={sending}
          />
          <button type="submit" disabled={sending || !input.trim()} className="btn-primary h-[44px] shrink-0 px-4">
            <Send className="h-4 w-4" /> Send
          </button>
        </form>
      </div>
    </div>
  );
};
