import { ModuleKey, UserRole } from '../types';

export interface ModuleDefinition {
  key: ModuleKey;
  path: string;
  labelAr: string;
  labelEn: string;
  sectionAr: string;
  sectionEn: string;
}

export const SYSTEM_MODULES: ModuleDefinition[] = [
  { key: 'dashboard', path: '/', labelAr: 'لوحة التحكم', labelEn: 'Dashboard', sectionAr: 'العمليات الفندقية', sectionEn: 'FRONT DESK & OPS' },
  { key: 'ai', path: '/ai', labelAr: 'SIGNATURE AI', labelEn: 'SIGNATURE AI', sectionAr: 'العمليات الفندقية', sectionEn: 'FRONT DESK & OPS' },
  { key: 'front_desk', path: '/front-desk', labelAr: 'مكتب الاستقبال', labelEn: 'Front Desk', sectionAr: 'العمليات الفندقية', sectionEn: 'FRONT DESK & OPS' },
  { key: 'calendar', path: '/calendar', labelAr: 'تقويم الحجوزات', labelEn: 'Calendar', sectionAr: 'العمليات الفندقية', sectionEn: 'FRONT DESK & OPS' },
  { key: 'daily_chart', path: '/daily-chart', labelAr: 'كشف الحجز اليومي', labelEn: 'Daily Booking Chart', sectionAr: 'العمليات الفندقية', sectionEn: 'FRONT DESK & OPS' },

  { key: 'rooms', path: '/rooms', labelAr: 'الغرف (25 وحدة)', labelEn: 'Rooms (25 Units)', sectionAr: 'الوحدات والنزلاء', sectionEn: 'UNITS & GUESTS' },
  { key: 'reservations', path: '/reservations', labelAr: 'الحجوزات', labelEn: 'Reservations', sectionAr: 'الوحدات والنزلاء', sectionEn: 'UNITS & GUESTS' },
  { key: 'guests', path: '/guests', labelAr: 'النزلاء', labelEn: 'Guests', sectionAr: 'الوحدات والنزلاء', sectionEn: 'UNITS & GUESTS' },

  { key: 'payments', path: '/payments', labelAr: 'المدفوعات والخزينة', labelEn: 'Payments & Ledger', sectionAr: 'المالية والمصروفات', sectionEn: 'FINANCE & CHANNELS' },
  { key: 'expenses', path: '/expenses', labelAr: 'المصروفات', labelEn: 'Expenses', sectionAr: 'المالية والمصروفات', sectionEn: 'FINANCE & CHANNELS' },
  { key: 'reports', path: '/reports', labelAr: 'التقارير والتحليلات', labelEn: 'Reports & Analytics', sectionAr: 'المالية والمصروفات', sectionEn: 'FINANCE & CHANNELS' },
  { key: 'channels', path: '/channels', labelAr: 'قنوات الحجز', labelEn: 'Channel Hub', sectionAr: 'المالية والمصروفات', sectionEn: 'FINANCE & CHANNELS' },
  { key: 'website_management', path: '/website-management', labelAr: 'إدارة الموقع والمحتوى', labelEn: 'Website & CMS', sectionAr: 'إدارة الموقع والتسويق', sectionEn: 'WEBSITE & CMS' },

  { key: 'users', path: '/users', labelAr: 'الموظفين والصلاحيات', labelEn: 'User Access', sectionAr: 'إدارة النظام', sectionEn: 'SYSTEM & SETTINGS' },
  { key: 'settings', path: '/settings', labelAr: 'إعدادات النظام', labelEn: 'Settings', sectionAr: 'إدارة النظام', sectionEn: 'SYSTEM & SETTINGS' },
];

export const ALL_MODULE_KEYS: ModuleKey[] = SYSTEM_MODULES.map(m => m.key);

export const DEFAULT_ROLE_PERMISSIONS: Record<UserRole, ModuleKey[]> = {
  ADMIN: [...ALL_MODULE_KEYS],
  MANAGER: [
    'dashboard',
    'ai',
    'front_desk',
    'calendar',
    'daily_chart',
    'rooms',
    'reservations',
    'guests',
    'payments',
    'expenses',
    'reports',
    'channels',
    'website_management',
    'settings',
  ],
  RECEPTIONIST: [
    'dashboard',
    'ai',
    'front_desk',
    'calendar',
    'daily_chart',
    'rooms',
    'reservations',
    'guests',
    'payments',
  ],
};
