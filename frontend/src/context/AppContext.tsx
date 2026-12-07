import React, { createContext, useContext, useState, useEffect } from 'react';
import { Room, Reservation, Guest, Payment, Expense, UserRole, User, ModuleKey, SystemSettings, CurrencyCode } from '../types';
import { INITIAL_ROOMS } from '../data/rooms';
import { INITIAL_RESERVATIONS, INITIAL_GUESTS, INITIAL_PAYMENTS, INITIAL_EXPENSES } from '../data/mockData';
import { DEFAULT_ROLE_PERMISSIONS } from '../data/permissions';
import { Language, translations } from '../i18n/translations';
import { pmsApi } from '../services/api';

export type ThemeMode = 'light' | 'dark' | 'system';
export type ResolvedTheme = 'light' | 'dark';

export const INITIAL_USERS: User[] = [
  {
    id: 'u1',
    name: 'Mustafa (General Manager)',
    email: 'admin@signatureluxor.com',
    password: 'password123',
    role: 'ADMIN',
    permissions: DEFAULT_ROLE_PERMISSIONS.ADMIN,
    isActive: true,
    lastLogin: '2026-11-25 09:30 AM'
  },
  {
    id: 'u2',
    name: 'Hossam (Operations Manager)',
    email: 'manager@signatureluxor.com',
    password: 'password123',
    role: 'MANAGER',
    permissions: DEFAULT_ROLE_PERMISSIONS.MANAGER,
    isActive: true,
    lastLogin: '2026-11-25 08:15 AM'
  },
  {
    id: 'u3',
    name: 'Mohamed (Reception Desk)',
    email: 'reception@signatureluxor.com',
    password: 'password123',
    role: 'RECEPTIONIST',
    permissions: DEFAULT_ROLE_PERMISSIONS.RECEPTIONIST,
    isActive: true,
    lastLogin: '2026-11-25 10:00 AM'
  },
];

interface AppContextType {
  theme: ThemeMode;
  resolvedTheme: ResolvedTheme;
  setTheme: (mode: ThemeMode) => void;
  toggleTheme: () => void;
  isAuthenticated: boolean;
  currentUser: User | null;
  users: User[];
  addUser: (user: Omit<User, 'id'>) => void;
  updateUser: (id: string, updated: Partial<Omit<User, 'id'>>) => void;
  deleteUser: (id: string) => void;
  updateUserPermissions: (userId: string, permissions: ModuleKey[]) => void;
  toggleUserActive: (userId: string) => void;
  hasPermission: (moduleKey: ModuleKey) => boolean;
  loginWithCredentials: (email: string, password: string) => { success: boolean; error?: string };
  logout: () => void;
  language: Language;
  setLanguage: (lang: Language) => void;
  t: typeof translations['en'];
  currentRole: UserRole;
  setCurrentRole: (role: UserRole) => void;
  rooms: Room[];
  addRoom: (room: Omit<Room, 'id'>) => void;
  deleteRoom: (id: string) => void;
  updateRoom: (updated: Room) => void;
  reservations: Reservation[];
  addReservation: (reservation: Omit<Reservation, 'id' | 'createdAt' | 'updatedAt'>) => { success: boolean; error?: string };
  updateReservation: (id: string, updated: Partial<Reservation>) => { success: boolean; error?: string };
  deleteReservation: (id: string) => void;
  updateReservationStatus: (id: string, status: Reservation['status']) => void;
  guests: Guest[];
  addGuest: (guest: Omit<Guest, 'id' | 'totalStays'>) => Guest;
  updateGuest: (id: string, updated: Partial<Omit<Guest, 'id'>>) => void;
  deleteGuest: (id: string) => void;
  payments: Payment[];
  recordPayment: (payment: Omit<Payment, 'id' | 'status' | 'date'>) => void;
  updatePayment: (id: string, updated: Partial<Omit<Payment, 'id'>>) => void;
  deletePayment: (id: string) => void;
  expenses: Expense[];
  addExpense: (expense: Omit<Expense, 'id'>) => void;
  updateExpense: (id: string, updated: Partial<Omit<Expense, 'id'>>) => void;
  deleteExpense: (id: string) => void;
  isDateRangeAvailable: (roomId: string, checkIn: string, checkOut: string, ignoreReservationId?: string) => boolean;
  systemSettings: SystemSettings;
  updateSystemSettings: (updated: Partial<SystemSettings>) => void;
  formatCurrency: (amountInEGP: number, currencyOverride?: CurrencyCode) => string;
  resetSystemData: () => Promise<void>;
}

const DEFAULT_SYSTEM_SETTINGS: SystemSettings = {
  propertyName: 'Signature House Luxor',
  location: 'Luxor, Egypt',
  defaultCurrency: 'EGP',
  exchangeRates: {
    EGP: 1,
    USD: 50,
    EUR: 54,
    GBP: 63,
    SAR: 13.3,
  },
  vatEnabled: true,
  vatRate: 14,
  taxRegistrationNumber: '310-482-910',
  commercialRegisterNumber: 'CR-48291-LXR',
  checkInTime: '14:00',
  checkOutTime: '11:00',
  groqApiKey: import.meta.env.VITE_GROQ_API_KEY || '',
  geminiApiKey: '',
  showHeaderDateTime: true,
};

const loadStoredSettings = (): SystemSettings => {
  try {
    const raw = localStorage.getItem('shl_pms_settings');
    if (raw) {
      return { ...DEFAULT_SYSTEM_SETTINGS, ...JSON.parse(raw) };
    }
  } catch {
    // ignore
  }
  return DEFAULT_SYSTEM_SETTINGS;
};

const AppContext = createContext<AppContextType | undefined>(undefined);

const getSystemTheme = (): ResolvedTheme => {
  if (typeof window !== 'undefined' && window.matchMedia) {
    return window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
  }
  return 'light';
};

const loadStoredUsers = (): User[] => {
  try {
    const raw = localStorage.getItem('shl_pms_users');
    if (raw) {
      const parsed = JSON.parse(raw) as User[];
      if (Array.isArray(parsed) && parsed.length > 0) {
        return parsed.map(u => {
          const defaultPerms = DEFAULT_ROLE_PERMISSIONS[u.role] || DEFAULT_ROLE_PERMISSIONS.RECEPTIONIST;
          const currentPerms = Array.isArray(u.permissions) ? u.permissions : defaultPerms;
          // Ensure ADMIN always gets all role modules, and newly added modules like 'ai' & 'website_management' are included if role allows
          const autoAdded: ModuleKey[] = u.role === 'ADMIN'
            ? [...defaultPerms]
            : (['ai', 'website_management'] as ModuleKey[]).filter(k => defaultPerms.includes(k));
          const mergedPerms = Array.from(new Set([...currentPerms, ...autoAdded]));
          return {
            ...u,
            permissions: mergedPerms,
          };
        });
      }
    }
  } catch {
    // Fallback to defaults
  }
  return INITIAL_USERS;
};

export const AppProvider: React.FC<{ children: React.ReactNode }> = ({ children }) => {
  const [theme, setThemeState] = useState<ThemeMode>(() => {
    const saved = localStorage.getItem('shl_pms_theme');
  return (saved === 'light' || saved === 'dark' || saved === 'system') ? saved : 'system';
  });

  const [systemTheme, setSystemTheme] = useState<ResolvedTheme>(getSystemTheme);

  useEffect(() => {
    if (!window.matchMedia) return;
    const mq = window.matchMedia('(prefers-color-scheme: dark)');
    const handler = (e: MediaQueryListEvent) => setSystemTheme(e.matches ? 'dark' : 'light');
    mq.addEventListener('change', handler);
  return () => mq.removeEventListener('change', handler);
  }, []);

  const resolvedTheme: ResolvedTheme = theme === 'system' ? systemTheme : theme;

  const setTheme = (mode: ThemeMode) => {
    setThemeState(mode);
    localStorage.setItem('shl_pms_theme', mode);
  };

  const toggleTheme = () => {
    setTheme(resolvedTheme === 'dark' ? 'light' : 'dark');
  };

  const [users, setUsers] = useState<User[]>(loadStoredUsers);

  const persistUsers = (nextUsers: User[]) => {
    setUsers(nextUsers);
    localStorage.setItem('shl_pms_users', JSON.stringify(nextUsers));
  };

  const [currentUserId, setCurrentUserId] = useState<string | null>(null);

  const [isAuthenticated, setIsAuthenticated] = useState<boolean>(false);

  const currentUser = isAuthenticated
    ? users.find(u => u.id === currentUserId) || users[0] || null
    : null;

  const [language, setLanguage] = useState<Language>(() => {
    const savedLang = localStorage.getItem('shl_pms_lang');
  return (savedLang === 'ar' || savedLang === 'en') ? savedLang : 'ar';
  });

  const [rooms, setRooms] = useState<Room[]>(INITIAL_ROOMS);
  const [reservations, setReservations] = useState<Reservation[]>(INITIAL_RESERVATIONS);
  const [guests, setGuests] = useState<Guest[]>(INITIAL_GUESTS);
  const [payments, setPayments] = useState<Payment[]>(INITIAL_PAYMENTS);
  const [expenses, setExpenses] = useState<Expense[]>(INITIAL_EXPENSES);

  const loginWithCredentials = (email: string, password: string) => {
    const user = users.find(u => u.email.toLowerCase().trim() === email.toLowerCase().trim());
    if (!user) {
      return {
        success: false,
        error: language === 'ar' ? 'البريد الإلكتروني غير مسجل بالنظام.' : 'User email not found.'
      };
    }

    if (user.password && user.password !== password) {
      return {
        success: false,
        error: language === 'ar' ? 'كلمة المرور غير صحيحة، يرجى المحاولة مجدداً.' : 'Incorrect password.'
      };
    }

    if (!user.isActive) {
      return {
        success: false,
        error: language === 'ar' ? 'هذا الحساب موقوف، تواصل مع الإدارة.' : 'Account is disabled.'
      };
    }

    setCurrentUserId(user.id);
    setIsAuthenticated(true);
    // Keep credentials session-only so reopening the app always prompts for login first
    sessionStorage.setItem('shl_pms_auth', 'true');
    sessionStorage.setItem('shl_pms_user_id', user.id);
    localStorage.removeItem('shl_pms_auth');
    localStorage.removeItem('shl_pms_user_id');

    return { success: true };
  };

  const logout = () => {
    setCurrentUserId(null);
    setIsAuthenticated(false);
    sessionStorage.removeItem('shl_pms_auth');
    sessionStorage.removeItem('shl_pms_user_id');
    localStorage.removeItem('shl_pms_auth');
    localStorage.removeItem('shl_pms_user_id');
  };

  const addUser = (newUser: Omit<User, 'id'>) => {
    const created: User = {
      ...newUser,
      id: `u-${Date.now()}`,
      permissions: newUser.permissions?.length
        ? newUser.permissions
        : DEFAULT_ROLE_PERMISSIONS[newUser.role],
    };
    persistUsers([...users, created]);
  };

  const updateUser = (id: string, updated: Partial<Omit<User, 'id'>>) => {
    const next = users.map(u => u.id === id ? { ...u, ...updated } : u);
    persistUsers(next);
  };

  const deleteUser = (id: string) => {
    if (currentUser && currentUser.id === id) return;
    persistUsers(users.filter(u => u.id !== id));
  };

  const updateUserPermissions = (userId: string, permissions: ModuleKey[]) => {
    const updated = users.map(u => u.id === userId ? { ...u, permissions } : u);
    persistUsers(updated);
  };

  const toggleUserActive = (userId: string) => {
    const updated = users.map(u => u.id === userId ? { ...u, isActive: !u.isActive } : u);
    persistUsers(updated);
  };

  const hasPermission = (moduleKey: ModuleKey): boolean => {
    if (!currentUser) return false;
    if (currentUser.role === 'ADMIN') return true;
    return currentUser.permissions.includes(moduleKey);
  };

  const setCurrentRole = (role: UserRole) => {
    if (currentUser) {
      const updated = users.map(u => u.id === currentUser.id ? { ...u, role } : u);
      persistUsers(updated);
    }
  };

  const currentRole = currentUser?.role || 'ADMIN';

  const handleSetLanguage = (lang: Language) => {
    setLanguage(lang);
    localStorage.setItem('shl_pms_lang', lang);
  };

  useEffect(() => {
    const root = document.documentElement;
    root.classList.remove('light', 'dark');
    root.classList.add(resolvedTheme);
    root.style.colorScheme = resolvedTheme;
  }, [resolvedTheme]);

  useEffect(() => {
    const root = document.documentElement;
    root.setAttribute('dir', language === 'ar' ? 'rtl' : 'ltr');
    root.setAttribute('lang', language);
  }, [language]);

  const t = translations[language];

  const updateRoom = (updated: Room) => {
    setRooms(prev => prev.map(r => r.id === updated.id ? updated : r));
  };

  const addRoom = (room: Omit<Room, 'id'>) => {
    const newRoom: Room = { ...room, id: `r${Date.now()}` };
    setRooms(prev => [...prev, newRoom]);
  };

  const deleteRoom = (id: string) => {
    setRooms(prev => prev.filter(r => r.id !== id));
  };

  const isDateRangeAvailable = (roomId: string, checkIn: string, checkOut: string, ignoreReservationId?: string): boolean => {
    const newStart = new Date(checkIn).getTime();
    const newEnd = new Date(checkOut).getTime();
    if (newStart >= newEnd) return false;

    return !reservations.some(res => {
      if (res.roomId !== roomId) return false;
      if (res.status === 'cancelled') return false;
      if (ignoreReservationId && res.id === ignoreReservationId) return false;

      const existingStart = new Date(res.checkIn).getTime();
      const existingEnd = new Date(res.checkOut).getTime();

      return existingStart < newEnd && existingEnd > newStart;
    });
  };

  const addReservation = (reservationData: Omit<Reservation, 'id' | 'createdAt' | 'updatedAt'>) => {
    const available = isDateRangeAvailable(reservationData.roomId, reservationData.checkIn, reservationData.checkOut);
    if (!available) {
      return {
        success: false,
        error: language === 'ar'
          ? 'الغرفة محجوزة بالفعل في التواريخ المحددة. يرجى اختيار تاريخ آخر لمنع التضارب.'
          : 'Room is already reserved for the selected dates. Double-booking prevented.'
      };
    }

    const newRes: Reservation = {
      ...reservationData,
      id: `res-${Date.now()}`,
      createdAt: new Date().toISOString().split('T')[0],
      updatedAt: new Date().toISOString().split('T')[0],
    };

    setReservations(prev => [newRes, ...prev]);
    setGuests(prev => prev.map(g => g.id === reservationData.guestId ? { ...g, totalStays: g.totalStays + 1 } : g));

    // If an upfront deposit/payment was made during reservation, auto-record it in the financial ledger
    if (newRes.amountPaid > 0) {
      const autoPayment: Payment = {
        id: `pay-res-${Date.now()}`,
        reservationId: newRes.id,
        referenceNo: newRes.referenceNo,
        guestName: newRes.guestName,
        roomNumber: newRes.roomNumber,
        amount: newRes.amountPaid,
        currency: 'EGP',
        method: newRes.paymentMethod || 'cash',
        transactionRef: `BOOKING-DEPOSIT-${newRes.referenceNo}`,
        notes: language === 'ar' ? `عربون / دفعة حجز مؤكد (${newRes.referenceNo})` : `Deposit payment for reservation (${newRes.referenceNo})`,
        status: 'completed',
        date: new Date().toISOString().split('T')[0],
        recordedBy: currentUser?.name || 'Reception Desk',
      };
      setPayments(prev => [autoPayment, ...prev]);
    }

    return { success: true };
  };

  const updateReservation = (id: string, updated: Partial<Reservation>) => {
    const existing = reservations.find(r => r.id === id);
    if (!existing) return { success: false, error: 'Reservation not found.' };

    const nextRoomId = updated.roomId ?? existing.roomId;
    const nextCheckIn = updated.checkIn ?? existing.checkIn;
    const nextCheckOut = updated.checkOut ?? existing.checkOut;

    if (!isDateRangeAvailable(nextRoomId, nextCheckIn, nextCheckOut, id)) {
      return {
        success: false,
        error: language === 'ar'
          ? 'الغرفة محجوزة بالفعل في التواريخ المحددة. يرجى اختيار تاريخ آخر لمنع التضارب.'
          : 'Room is already reserved for the selected dates. Double-booking prevented.'
      };
    }

    setReservations(prev => prev.map(r => r.id === id ? {
      ...r,
      ...updated,
      updatedAt: new Date().toISOString().split('T')[0],
    } : r));
    return { success: true };
  };

  const deleteReservation = (id: string) => {
    setReservations(prev => prev.filter(r => r.id !== id));
  };

  const updateReservationStatus = (id: string, status: Reservation['status']) => {
    setReservations(prev => prev.map(r => r.id === id ? { ...r, status, updatedAt: new Date().toISOString().split('T')[0] } : r));
  };

  const addGuest = (guestData: Omit<Guest, 'id' | 'totalStays'>): Guest => {
    const newGuest: Guest = {
      ...guestData,
      id: `g-${Date.now()}`,
      totalStays: 0,
    };
    setGuests(prev => [newGuest, ...prev]);
    return newGuest;
  };

  const updateGuest = (id: string, updated: Partial<Omit<Guest, 'id'>>) => {
    setGuests(prev => prev.map(g => g.id === id ? { ...g, ...updated } : g));
  };

  const deleteGuest = (id: string) => {
    setGuests(prev => prev.filter(g => g.id !== id));
  };

  const recordPayment = (paymentData: Omit<Payment, 'id' | 'status' | 'date'>) => {
    const newPayment: Payment = {
      ...paymentData,
      id: `p-${Date.now()}`,
      status: 'completed',
      date: new Date().toISOString().split('T')[0],
    };
    setPayments(prev => [newPayment, ...prev]);

    setReservations(prev => prev.map(res => {
      if (res.id !== paymentData.reservationId) return res;
      const updatedPaid = res.amountPaid + paymentData.amount;
      const updatedBalance = Math.max(0, res.totalAmount - res.discount - updatedPaid);
      const newStatus = updatedBalance === 0 ? 'paid' : (updatedPaid > 0 ? 'partial' : 'pending');
      return {
        ...res,
        amountPaid: updatedPaid,
        balanceDue: updatedBalance,
        paymentStatus: newStatus,
      };
    }));
  };

  const updatePayment = (id: string, updated: Partial<Omit<Payment, 'id'>>) => {
    const existing = payments.find(p => p.id === id);
    setPayments(prev => prev.map(p => p.id === id ? { ...p, ...updated } : p));
    if (existing && updated.amount !== undefined && updated.amount !== existing.amount) {
      const diff = updated.amount - existing.amount;
      setReservations(prev => prev.map(res => {
        if (res.id !== existing.reservationId) return res;
        const updatedPaid = Math.max(0, res.amountPaid + diff);
        const updatedBalance = Math.max(0, res.totalAmount - res.discount - updatedPaid);
        const newStatus = updatedBalance === 0 ? 'paid' : (updatedPaid > 0 ? 'partial' : 'pending');
        return { ...res, amountPaid: updatedPaid, balanceDue: updatedBalance, paymentStatus: newStatus };
      }));
    }
  };

  const deletePayment = (id: string) => {
    const existing = payments.find(p => p.id === id);
    setPayments(prev => prev.filter(p => p.id !== id));
    if (existing) {
      setReservations(prev => prev.map(res => {
        if (res.id !== existing.reservationId) return res;
        const updatedPaid = Math.max(0, res.amountPaid - existing.amount);
        const updatedBalance = Math.max(0, res.totalAmount - res.discount - updatedPaid);
        const newStatus = updatedBalance === 0 ? 'paid' : (updatedPaid > 0 ? 'partial' : 'pending');
        return { ...res, amountPaid: updatedPaid, balanceDue: updatedBalance, paymentStatus: newStatus };
      }));
    }
  };

  const addExpense = (expenseData: Omit<Expense, 'id'>) => {
    const newExpense: Expense = {
      ...expenseData,
      id: `e-${Date.now()}`,
    };
    setExpenses(prev => [newExpense, ...prev]);
  };

  const updateExpense = (id: string, updated: Partial<Omit<Expense, 'id'>>) => {
    setExpenses(prev => prev.map(e => e.id === id ? { ...e, ...updated } : e));
  };

  const deleteExpense = (id: string) => {
    setExpenses(prev => prev.filter(e => e.id !== id));
  };

  const [systemSettings, setSystemSettings] = useState<SystemSettings>(loadStoredSettings);

  // Sync initial data from PHP backend when available
  useEffect(() => {
    let active = true;
    const syncFromBackend = async () => {
      const health = await pmsApi.health();
      if (!health || !active) return;

      const [roomsRes, guestsRes, resRes, payRes, expRes, usersRes, settingsRes] = await Promise.all([
        pmsApi.getRooms(),
        pmsApi.getGuests(),
        pmsApi.getReservations(),
        pmsApi.getPayments(),
        pmsApi.getExpenses(),
        pmsApi.getUsers(),
        pmsApi.getSettings(),
      ]);

      if (!active) return;
      if (roomsRes?.data && roomsRes.data.length > 0) {
        // Merge image and details so rooms always have valid rates and images
        const enrichedRooms = (roomsRes.data as Room[]).map(r => {
          const init = INITIAL_ROOMS.find(ir => ir.roomNumber === r.roomNumber);
          const validRate = (r.baseRateEGP && Number(r.baseRateEGP) > 0)
            ? Number(r.baseRateEGP)
            : (init?.baseRateEGP || (r.type?.includes('Apartment') ? 2200 : r.type?.includes('Twin') ? 1350 : r.type?.includes('Large') ? 1200 : 850));
          return {
            ...r,
            type: r.type || init?.type || 'Standard Room',
            beds: r.beds || init?.beds || '1 Bed',
            baseRateEGP: validRate,
            image: r.image || init?.image || '',
          };
        });
        setRooms(enrichedRooms);
      }
      if (guestsRes?.data && guestsRes.data.length > 0) setGuests(guestsRes.data as Guest[]);
      if (resRes?.data && resRes.data.length > 0) setReservations(resRes.data as Reservation[]);
      if (payRes?.data && payRes.data.length > 0) setPayments(payRes.data as Payment[]);
      if (expRes?.data && expRes.data.length > 0) setExpenses(expRes.data as Expense[]);
      if (usersRes?.data && usersRes.data.length > 0) setUsers(usersRes.data as User[]);
      if (settingsRes?.data) setSystemSettings(prev => ({ ...prev, ...(settingsRes.data as Partial<SystemSettings>) }));
    };
    void syncFromBackend();
  return () => { active = false; };
  }, []);

  const updateSystemSettings = (updated: Partial<SystemSettings>) => {
    setSystemSettings(prev => {
      const next = { ...prev, ...updated };
      localStorage.setItem('shl_pms_settings', JSON.stringify(next));
      void pmsApi.saveSettings(next as unknown as Record<string, unknown>);
      return next;
    });
  };

  const formatCurrency = (amountInEGP: number, currencyOverride?: CurrencyCode) => {
    const code = currencyOverride || systemSettings.defaultCurrency;
    const rate = systemSettings.exchangeRates[code] || 1;
    const converted = code === 'EGP' ? amountInEGP : Math.round((amountInEGP / rate) * 100) / 100;
    const symbolMap: Record<CurrencyCode, string> = {
      EGP: language === 'ar' ? 'ج.م' : 'EGP',
      USD: '$',
      EUR: '€',
      GBP: '£',
      SAR: language === 'ar' ? 'ر.س' : 'SAR',
    };
    return `${converted.toLocaleString()} ${symbolMap[code]}`;
  };

  const resetSystemData = async () => {
    // 1. Clear in-memory collections
    setReservations([]);
    setGuests([]);
    setPayments([]);
    setExpenses([]);
    setRooms(prev => prev.map(r => ({ ...r, operationalStatus: 'clean', isBlocked: false })));

    // 2. Clear relevant local storage items for AI and data
    try {
      localStorage.removeItem('shl_pms_ai_convs');
      const keys = Object.keys(localStorage);
      for (const k of keys) {
        if (k.startsWith('shl_ai_msgs_')) {
          localStorage.removeItem(k);
        }
      }
    } catch { /* ignore */ }

    // 3. Trigger backend database reset if backend is online
    try {
      await pmsApi.resetSystemData();
    } catch { /* ignore */ }
  };

  return (
    <AppContext.Provider value={{
      theme,
      resolvedTheme,
      setTheme,
      toggleTheme,
      isAuthenticated,
      currentUser,
      users,
      addUser,
      updateUser,
      deleteUser,
      updateUserPermissions,
      toggleUserActive,
      hasPermission,
      loginWithCredentials,
      logout,
      language,
      setLanguage: handleSetLanguage,
      t,
      currentRole,
      setCurrentRole,
      rooms,
      addRoom,
      deleteRoom,
      updateRoom,
      reservations,
      addReservation,
      updateReservation,
      deleteReservation,
      updateReservationStatus,
      guests,
      addGuest,
      updateGuest,
      deleteGuest,
      payments,
      recordPayment,
      updatePayment,
      deletePayment,
      expenses,
      addExpense,
      updateExpense,
      deleteExpense,
      isDateRangeAvailable,
      systemSettings,
      updateSystemSettings,
      formatCurrency,
      resetSystemData,
    }}>
      {children}
    </AppContext.Provider>
  );
};

export const useApp = () => {
  const context = useContext(AppContext);
  if (!context) throw new Error('useApp must be used within an AppProvider');
  return context;
};
