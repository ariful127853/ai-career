const API_BASE = import.meta.env.VITE_API_URL || '/api';

export function getToken(): string | null {
  return localStorage.getItem('ai_career_token');
}

export function setToken(token: string | null): void {
  if (token) {
    localStorage.setItem('ai_career_token', token);
  } else {
    localStorage.removeItem('ai_career_token');
  }
}

function formatErrorMessage(status: number, data: any): string {
  if (status === 422 && data?.errors && typeof data.errors === 'object') {
    const firstFieldErrors = Object.values(data.errors).flat();
    if (firstFieldErrors.length > 0) {
      return String(firstFieldErrors[0]);
    }
  }
  if (status === 429) {
    return data?.message || 'Too many requests. Please wait a moment and try again.';
  }
  if (status === 401) {
    return data?.message || 'Your session has expired. Please sign in again.';
  }
  if (status === 403) {
    return data?.message || 'You do not have permission to perform this action.';
  }
  if (status === 404) {
    return data?.message || 'The requested resource was not found.';
  }
  if (status >= 500) {
    return data?.message || 'Server error. Please try again later.';
  }
  return data?.message || `Request failed (${status})`;
}

export async function apiRequest<T = any>(
  endpoint: string,
  options: RequestInit = {}
): Promise<T> {
  const token = getToken();
  const isFormData = options.body instanceof FormData;

  const headers: Record<string, string> = {
    Accept: 'application/json',
    ...(isFormData ? {} : { 'Content-Type': 'application/json' }),
    ...(token ? { Authorization: `Bearer ${token}` } : {}),
    ...(options.headers as Record<string, string> | undefined),
  };

  let response: Response;
  try {
    response = await fetch(`${API_BASE}${endpoint}`, {
      ...options,
      headers,
    });
  } catch {
    throw new Error('Network error. Please check your internet connection and try again.');
  }

  const data = await response.json().catch(() => ({}));

  if (response.status === 401 && !endpoint.startsWith('/auth/login') && !endpoint.startsWith('/auth/admin/login')) {
    setToken(null);
    window.dispatchEvent(new CustomEvent('ai-career:unauthorized'));
  }

  if (!response.ok) {
    throw new Error(formatErrorMessage(response.status, data));
  }

  return data as T;
}

export async function apiDownload(endpoint: string, filename: string): Promise<void> {
  const token = getToken();
  const response = await fetch(`${API_BASE}${endpoint}`, {
    headers: {
      Accept: 'application/octet-stream',
      ...(token ? { Authorization: `Bearer ${token}` } : {}),
    },
  });

  if (response.status === 401) {
    setToken(null);
    window.dispatchEvent(new CustomEvent('ai-career:unauthorized'));
    throw new Error('Your session has expired. Please sign in again.');
  }

  if (!response.ok) {
    const data = await response.json().catch(() => ({}));
    throw new Error(formatErrorMessage(response.status, data));
  }

  const blob = await response.blob();
  const url = URL.createObjectURL(blob);
  const a = document.createElement('a');
  a.href = url;
  a.download = filename;
  document.body.appendChild(a);
  a.click();
  a.remove();
  URL.revokeObjectURL(url);
}
