import React, { useState, Suspense, lazy } from 'react';
import { BrowserRouter, Routes, Route, Navigate, Link } from 'react-router-dom';
import { ShieldAlert } from 'lucide-react';
import { AppProvider, useApp } from './context/AppContext';
import { Sidebar } from './components/Sidebar';
import { Header } from './components/Header';
import { AiFloatingAssistant } from './components/ai/AiFloatingAssistant';
import { ModuleKey } from './types';
import { SYSTEM_MODULES } from './data/permissions';

const DashboardPage = lazy(() => import('./pages/DashboardPage').then(m => ({ default: m.DashboardPage })));
const AiPage = lazy(() => import('./pages/AiPage').then(m => ({ default: m.AiPage })));
const CalendarPage = lazy(() => import('./pages/CalendarPage').then(m => ({ default: m.CalendarPage })));
const DailyChartPage = lazy(() => import('./pages/DailyChartPage').then(m => ({ default: m.DailyChartPage })));
const RoomsPage = lazy(() => import('./pages/RoomsPage').then(m => ({ default: m.RoomsPage })));
const ReservationsPage = lazy(() => import('./pages/ReservationsPage').then(m => ({ default: m.ReservationsPage })));
const FrontDeskPage = lazy(() => import('./pages/FrontDeskPage').then(m => ({ default: m.FrontDeskPage })));
const GuestsPage = lazy(() => import('./pages/GuestsPage').then(m => ({ default: m.GuestsPage })));
const PaymentsPage = lazy(() => import('./pages/PaymentsPage').then(m => ({ default: m.PaymentsPage })));
const ExpensesPage = lazy(() => import('./pages/ExpensesPage').then(m => ({ default: m.ExpensesPage })));
const ReportsPage = lazy(() => import('./pages/ReportsPage').then(m => ({ default: m.ReportsPage })));
const ChannelsPage = lazy(() => import('./pages/ChannelsPage').then(m => ({ default: m.ChannelsPage })));
const WebsiteManagementPage = lazy(() => import('./pages/WebsiteManagementPage').then(m => ({ default: m.WebsiteManagementPage })));
const UsersPage = lazy(() => import('./pages/UsersPage').then(m => ({ default: m.UsersPage })));
const SettingsPage = lazy(() => import('./pages/SettingsPage').then(m => ({ default: m.SettingsPage })));
const LoginPage = lazy(() => import('./pages/LoginPage').then(m => ({ default: m.LoginPage })));

const PageLoader: React.FC = () => (
  <div className="flex items-center justify-center h-full min-h-[240px]">
    <div className="flex flex-col items-center gap-3">
      <div className="w-8 h-8 rounded-full border-2 border-primary border-t-transparent animate-spin" />
      <span className="text-xs font-semibold text-muted-foreground">Loading...</span>
    </div>
  </div>
);

const ProtectedModule: React.FC<{ moduleKey: ModuleKey; children: React.ReactNode }> = ({ moduleKey, children }) => {
  const { hasPermission, currentUser, language } = useApp();

  if (hasPermission(moduleKey)) {
    return <>{children}</>;
  }

  const firstAllowed = SYSTEM_MODULES.find(m => currentUser?.permissions.includes(m.key));

  return (
    <div className="pms-card p-8 max-w-lg mx-auto mt-10 text-center space-y-4">
      <div className="w-12 h-12 rounded-2xl bg-danger/10 text-danger flex items-center justify-center mx-auto">
        <ShieldAlert className="w-6 h-6" />
      </div>
      <h2 className="text-lg font-bold text-foreground">
        {language === 'ar' ? 'غير مصرح بالوصول لهذا الموديول' : 'Module Access Restricted'}
      </h2>
      <p className="text-xs text-muted-foreground leading-relaxed">
        {language === 'ar'
          ? 'حسابك الحالي لا يملك صلاحية عرض هذا القسم. تواصل مع مدير النظام لتعديل صلاحياتك.'
          : 'Your account does not have permission to view this module. Contact your administrator to request access.'}
      </p>
      {firstAllowed && (
        <Link
          to={firstAllowed.path}
          className="inline-flex items-center justify-center px-4 py-2 text-xs pms-btn-primary"
        >
          {language === 'ar' ? `الانتقال إلى ${firstAllowed.labelAr}` : `Go to ${firstAllowed.labelEn}`}
        </Link>
      )}
    </div>
  );
};

function AppContent() {
  const { isAuthenticated } = useApp();
  const [mobileMenuOpen, setMobileMenuOpen] = useState(false);

  if (!isAuthenticated) {
    return (
      <Suspense fallback={<div className="min-h-screen bg-background" />}>
        <LoginPage />
      </Suspense>
    );
  }

  return (
    <div className="flex h-screen w-screen overflow-hidden bg-background font-sans antialiased text-foreground transition-colors print-layout-reset">
      {/* Sidebar (Desktop fixed + Mobile slide-over drawer) */}
      <Sidebar mobileOpen={mobileMenuOpen} onClose={() => setMobileMenuOpen(false)} />

      {/* Main Area */}
      <div className="flex-1 flex flex-col h-full min-w-0 overflow-hidden bg-background print-layout-reset">
        <Header onOpenMobileMenu={() => setMobileMenuOpen(true)} />
        <main className="flex-1 overflow-y-auto p-4 sm:p-6 md:p-8 bg-background print:p-0 print-layout-reset">
          <Suspense fallback={<PageLoader />}>
            <Routes>
              <Route path="/" element={<ProtectedModule moduleKey="dashboard"><DashboardPage /></ProtectedModule>} />
              <Route path="/ai" element={<AiPage />} />
              <Route path="/calendar" element={<ProtectedModule moduleKey="calendar"><CalendarPage /></ProtectedModule>} />
              <Route path="/daily-chart" element={<ProtectedModule moduleKey="daily_chart"><DailyChartPage /></ProtectedModule>} />
              <Route path="/rooms" element={<ProtectedModule moduleKey="rooms"><RoomsPage /></ProtectedModule>} />
              <Route path="/reservations" element={<ProtectedModule moduleKey="reservations"><ReservationsPage /></ProtectedModule>} />
              <Route path="/front-desk" element={<ProtectedModule moduleKey="front_desk"><FrontDeskPage /></ProtectedModule>} />
              <Route path="/guests" element={<ProtectedModule moduleKey="guests"><GuestsPage /></ProtectedModule>} />
              <Route path="/payments" element={<ProtectedModule moduleKey="payments"><PaymentsPage /></ProtectedModule>} />
              <Route path="/expenses" element={<ProtectedModule moduleKey="expenses"><ExpensesPage /></ProtectedModule>} />
              <Route path="/reports" element={<ProtectedModule moduleKey="reports"><ReportsPage /></ProtectedModule>} />
              <Route path="/channels" element={<ProtectedModule moduleKey="channels"><ChannelsPage /></ProtectedModule>} />
              <Route path="/website-management" element={<ProtectedModule moduleKey="website_management"><WebsiteManagementPage /></ProtectedModule>} />
              <Route path="/users" element={<ProtectedModule moduleKey="users"><UsersPage /></ProtectedModule>} />
              <Route path="/settings" element={<ProtectedModule moduleKey="settings"><SettingsPage /></ProtectedModule>} />
              <Route path="*" element={<Navigate to="/" replace />} />
            </Routes>
          </Suspense>
        </main>
        {/* Floating AI Assistant (Always visible across all pages) */}
        <AiFloatingAssistant />
      </div>
    </div>
  );
}

export function App() {
  return (
    <AppProvider>
      <BrowserRouter>
        <AppContent />
      </BrowserRouter>
    </AppProvider>
  );
}

export default App;
