import React from 'react';
import { Sun, Moon, Monitor } from 'lucide-react';
import { useApp, ThemeMode } from '../context/AppContext';

interface ThemeSwitcherProps {
  compact?: boolean;
}

export const ThemeSwitcher: React.FC<ThemeSwitcherProps> = ({ compact = false }) => {
  const { theme, setTheme, language } = useApp();

  const modes: { id: ThemeMode; labelAr: string; labelEn: string; icon: React.ComponentType<{ className?: string }> }[] = [
    { id: 'light', labelAr: 'نهاري', labelEn: 'Light', icon: Sun },
    { id: 'dark', labelAr: 'ليلي', labelEn: 'Dark', icon: Moon },
    { id: 'system', labelAr: 'النظام', labelEn: 'System', icon: Monitor },
  ];

  return (
    <div
      role="group"
      aria-label={language === 'ar' ? 'اختيار مظهر النظام' : 'Theme mode selector'}
      className="inline-flex items-center p-1 rounded-xl bg-surface-secondary border border-border gap-0.5"
    >
      {modes.map((m) => {
        const Icon = m.icon;
        const active = theme === m.id;
        const label = language === 'ar' ? m.labelAr : m.labelEn;

        return (
          <button
            key={m.id}
            type="button"
            onClick={() => setTheme(m.id)}
            aria-pressed={active}
            title={label}
            className={`flex items-center gap-1.5 rounded-lg text-xs font-semibold transition-all ${
              compact ? 'p-1.5' : 'px-2.5 py-1.5'
            } ${
              active
                ? 'bg-card text-primary shadow-xs border border-border/80'
                : 'text-muted-foreground hover:text-foreground'
            }`}
          >
            <Icon className="w-3.5 h-3.5 shrink-0" />
            {!compact && <span>{label}</span>}
          </button>
        );
      })}
    </div>
  );
};
