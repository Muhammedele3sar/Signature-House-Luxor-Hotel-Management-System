const API_BASE_URL = import.meta.env.VITE_API_URL || 'http://localhost:8000/api/v1';

async function request<T>(path: string, options?: RequestInit): Promise<T | null> {
  try {
    const res = await fetch(`${API_BASE_URL}${path}`, {
      headers: {
        'Content-Type': 'application/json',
        ...(options?.headers || {}),
      },
      ...options,
    });
    if (!res.ok) return null;
    return (await res.json()) as T;
  } catch {
    // Backend offline: gracefully fall back to local state/mock data
    return null;
  }
}

export const pmsApi = {
  health: () => request<{ status: string }>('/health'),
  login: (email: string, password: string) =>
    request<{ data: unknown }>('/auth/login', { method: 'POST', body: JSON.stringify({ email, password }) }),
  getUsers: () => request<{ data: unknown[] }>('/users'),
  createUser: (payload: Record<string, unknown>) =>
    request('/users', { method: 'POST', body: JSON.stringify(payload) }),
  updateUser: (id: string, payload: Record<string, unknown>) =>
    request(`/users/${id}`, { method: 'PUT', body: JSON.stringify(payload) }),
  deleteUser: (id: string) => request(`/users/${id}`, { method: 'DELETE' }),
  getRooms: () => request<{ data: unknown[] }>('/rooms'),
  updateRoom: (id: string, payload: Record<string, unknown>) =>
    request(`/rooms/${id}`, { method: 'PUT', body: JSON.stringify(payload) }),
  getGuests: () => request<{ data: unknown[] }>('/guests'),
  createGuest: (payload: Record<string, unknown>) =>
    request('/guests', { method: 'POST', body: JSON.stringify(payload) }),
  updateGuest: (id: string, payload: Record<string, unknown>) =>
    request(`/guests/${id}`, { method: 'PUT', body: JSON.stringify(payload) }),
  deleteGuest: (id: string) => request(`/guests/${id}`, { method: 'DELETE' }),
  getReservations: () => request<{ data: unknown[] }>('/reservations'),
  createReservation: (payload: Record<string, unknown>) =>
    request('/reservations', { method: 'POST', body: JSON.stringify(payload) }),
  updateReservation: (id: string, payload: Record<string, unknown>) =>
    request(`/reservations/${id}`, { method: 'PUT', body: JSON.stringify(payload) }),
  deleteReservation: (id: string) => request(`/reservations/${id}`, { method: 'DELETE' }),
  getPayments: () => request<{ data: unknown[] }>('/payments'),
  createPayment: (payload: Record<string, unknown>) =>
    request('/payments', { method: 'POST', body: JSON.stringify(payload) }),
  updatePayment: (id: string, payload: Record<string, unknown>) =>
    request(`/payments/${id}`, { method: 'PUT', body: JSON.stringify(payload) }),
  deletePayment: (id: string) => request(`/payments/${id}`, { method: 'DELETE' }),
  getExpenses: () => request<{ data: unknown[] }>('/expenses'),
  createExpense: (payload: Record<string, unknown>) =>
    request('/expenses', { method: 'POST', body: JSON.stringify(payload) }),
  updateExpense: (id: string, payload: Record<string, unknown>) =>
    request(`/expenses/${id}`, { method: 'PUT', body: JSON.stringify(payload) }),
  deleteExpense: (id: string) => request(`/expenses/${id}`, { method: 'DELETE' }),
  getSettings: () => request<{ data: unknown }>('/settings'),
  saveSettings: (payload: Record<string, unknown>) =>
    request('/settings', { method: 'PUT', body: JSON.stringify(payload) }),
  resetSystemData: () =>
    request<{ success: boolean; message?: string }>('/system/reset', { method: 'POST' }),
};
