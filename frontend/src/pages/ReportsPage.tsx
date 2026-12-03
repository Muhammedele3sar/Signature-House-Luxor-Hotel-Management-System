import React from 'react';
import { useApp } from '../context/AppContext';
import { BarChart3, Download, TrendingUp, Wallet, ArrowUpRight, ArrowDownRight } from 'lucide-react';
import {
  BarChart,
  Bar,
  XAxis,
  YAxis,
  Tooltip,
  ResponsiveContainer,
  CartesianGrid,
  Legend
} from 'recharts';

export const ReportsPage: React.FC = () => {
  const { reservations, payments, expenses, t, language, resolvedTheme } = useApp();

  const totalCollected = payments.reduce((acc, p) => acc + p.amount, 0);
  const totalExpenses = expenses.reduce((acc, e) => acc + e.amount, 0);
  const netOperatingIncome = totalCollected - totalExpenses;

  const channelBreakdown = {
    reception: reservations.filter(r => r.source === 'reception').length,
    official_website: reservations.filter(r => r.source === 'official_website').length,
    booking_com: reservations.filter(r => r.source === 'booking_com').length,
  };

  // Monthly Revenue vs Expenses Chart Data
  const monthlyFinanceData = [
    {
      month: language === 'ar' ? 'أغسطس' : 'Aug',
      revenue: 92000,
      expenses: 24500,
    },
    {
      month: language === 'ar' ? 'سبتمبر' : 'Sep',
      revenue: 108500,
      expenses: 27000,
    },
    {
      month: language === 'ar' ? 'أكتوبر' : 'Oct',
      revenue: 134000,
      expenses: 31200,
    },
    {
      month: language === 'ar' ? 'نوفمبر (الحالي)' : 'Nov (Current)',
      revenue: totalCollected > 0 ? totalCollected : 148000,
      expenses: totalExpenses > 0 ? totalExpenses : 28400,
    },
  ];

  const handleExportCSV = () => {
    const csvContent = "data:text/csv;charset=utf-8,"
      + "Reference,Guest,Room,CheckIn,CheckOut,Amount,Paid,Balance,Status\n"
      + reservations.map(r => `${r.referenceNo},${r.guestName},${r.roomNumber},${r.checkIn},${r.checkOut},${r.totalAmount},${r.amountPaid},${r.balanceDue},${r.status}`).join("\n");
    const encodedUri = encodeURI(csvContent);
    const link = document.createElement("a");
    link.setAttribute("href", encodedUri);
    link.setAttribute("download", `Signature_House_Report_${Date.now()}.csv`);
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
  };

  return (
    <div className="space-y-6">
      {/* Header */}
      <div className="bg-white dark:bg-[#0E131F] rounded-2xl border border-slate-200 dark:border-slate-800 p-6 shadow-xs flex flex-col md:flex-row justify-between items-start md:items-center gap-4 transition-colors">
        <div>
          <h2 className="text-xl font-bold text-slate-900 dark:text-white tracking-tight">
            {t.reportsTitle}
          </h2>
          <p className="text-xs text-slate-500 dark:text-slate-400 mt-1">
            {t.reportsSubtitle}
          </p>
        </div>

        <button
          onClick={handleExportCSV}
          className="flex items-center gap-2 px-4 py-2.5 gold-gradient-bg text-black text-xs font-extrabold rounded-xl transition-all shadow-xs hover:opacity-90"
        >
          <Download className="w-4 h-4" />
          <span>{t.exportCSV}</span>
        </button>
      </div>

      {/* Financial Performance Summary Cards */}
      <div className="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div className="bg-white dark:bg-[#0E131F] rounded-2xl border border-slate-200 dark:border-slate-800 p-5 shadow-xs transition-colors">
          <div className="flex items-center justify-between">
            <span className="text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">
              {t.grossRevenueLabel}
            </span>
            <span className="p-2 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 text-emerald-600 dark:text-emerald-400">
              <ArrowUpRight className="w-4 h-4" />
            </span>
          </div>
          <div className="text-2xl font-black text-emerald-600 dark:text-emerald-400 mt-3">
            {totalCollected.toLocaleString()} {t.currencyEGP}
          </div>
          <div className="text-[11px] text-slate-400 mt-1">
            {t.directCollectionsDesc}
          </div>
        </div>

        <div className="bg-white dark:bg-[#0E131F] rounded-2xl border border-slate-200 dark:border-slate-800 p-5 shadow-xs transition-colors">
          <div className="flex items-center justify-between">
            <span className="text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">
              {t.operationalExpensesLabel}
            </span>
            <span className="p-2 rounded-xl bg-rose-50 dark:bg-rose-950/40 text-rose-600 dark:text-rose-400">
              <ArrowDownRight className="w-4 h-4" />
            </span>
          </div>
          <div className="text-2xl font-black text-rose-600 dark:text-rose-400 mt-3">
            {totalExpenses.toLocaleString()} {t.currencyEGP}
          </div>
          <div className="text-[11px] text-slate-400 mt-1">
            {t.overheadsDesc}
          </div>
        </div>

        <div className="bg-white dark:bg-[#0E131F] rounded-2xl border border-slate-200 dark:border-slate-800 p-5 shadow-xs transition-colors">
          <div className="flex items-center justify-between">
            <span className="text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">
              {t.netOperatingBalanceLabel}
            </span>
            <span className="p-2 rounded-xl bg-[#C69A39]/15 text-[#C69A39]">
              <Wallet className="w-4 h-4" />
            </span>
          </div>
          <div className="text-2xl font-black text-slate-900 dark:text-white mt-3">
            {netOperatingIncome.toLocaleString()} {t.currencyEGP}
          </div>
          <div className="text-[11px] text-slate-400 mt-1">
            {t.netPerformanceDesc}
          </div>
        </div>
      </div>

      {/* Revenue vs Expenses Bar Chart */}
      <div className="bg-white dark:bg-[#0E131F] rounded-2xl border border-slate-200 dark:border-slate-800 p-6 shadow-xs transition-colors">
        <div className="flex items-center justify-between mb-4">
          <div>
            <div className="flex items-center gap-2">
              <BarChart3 className="w-4 h-4 text-[#C69A39]" />
              <h3 className="font-bold text-sm text-slate-900 dark:text-white">
                {t.monthlyBreakdownTitle}
              </h3>
            </div>
            <p className="text-[11px] text-slate-400 mt-0.5">
              {t.monthlyBreakdownDesc}
            </p>
          </div>
          <TrendingUp className="w-4 h-4 text-emerald-500" />
        </div>

        <div className="h-72 w-full pt-2">
          <ResponsiveContainer width="100%" height="100%">
            <BarChart data={monthlyFinanceData} barGap={8}>
              <CartesianGrid strokeDasharray="3 3" stroke={resolvedTheme === 'dark' ? '#1E293B' : '#E2E8F0'} vertical={false} />
              <XAxis
                dataKey="month"
                stroke={resolvedTheme === 'dark' ? '#94A3B8' : '#64748B'}
                fontSize={11}
                tickLine={false}
              />
              <YAxis
                stroke={resolvedTheme === 'dark' ? '#94A3B8' : '#64748B'}
                fontSize={11}
                tickLine={false}
              />
              <Tooltip
                contentStyle={{
                  backgroundColor: resolvedTheme === 'dark' ? '#0F172A' : '#FFFFFF',
                  borderColor: '#C69A39',
                  borderRadius: '12px',
                  fontSize: '12px',
                  color: resolvedTheme === 'dark' ? '#F8FAFC' : '#0F172A',
                }}
              />
              <Legend wrapperStyle={{ fontSize: '12px' }} />
              <Bar
                dataKey="revenue"
                name={t.revenueLegend}
                fill="#C69A39"
                radius={[6, 6, 0, 0]}
              />
              <Bar
                dataKey="expenses"
                name={t.expensesLegend}
                fill="#E11D48"
                radius={[6, 6, 0, 0]}
              />
            </BarChart>
          </ResponsiveContainer>
        </div>
      </div>

      {/* Channel Source Attribution */}
      <div className="bg-white dark:bg-[#0E131F] rounded-2xl border border-slate-200 dark:border-slate-800 p-6 shadow-xs transition-colors">
        <h3 className="font-bold text-slate-900 dark:text-white text-sm mb-4">
          {t.channelDistributionTitle}
        </h3>
        <div className="grid grid-cols-1 md:grid-cols-3 gap-4 text-xs">
          <div className="p-4 rounded-xl bg-slate-50 dark:bg-slate-900/60 border border-slate-200 dark:border-slate-800">
            <div className="text-slate-500 dark:text-slate-400 font-semibold">{t.receptionWalkIn}</div>
            <div className="text-xl font-black text-slate-900 dark:text-white mt-1">{channelBreakdown.reception} {t.bookingsLabel}</div>
            <div className="text-[11px] text-slate-400 mt-1">{t.directFrontDeskDesc}</div>
          </div>
          <div className="p-4 rounded-xl bg-blue-50/50 dark:bg-blue-950/30 border border-blue-200 dark:border-blue-900/60">
            <div className="text-blue-700 dark:text-blue-400 font-semibold">{t.officialWebsiteApi}</div>
            <div className="text-xl font-black text-blue-950 dark:text-white mt-1">{channelBreakdown.official_website} {t.bookingsLabel}</div>
            <div className="text-[11px] text-blue-600 dark:text-blue-400 mt-1">{t.directOnlineDesc}</div>
          </div>
          <div className="p-4 rounded-xl bg-amber-50/50 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-900/60">
            <div className="text-[#A47B25] dark:text-[#DFB75A] font-semibold">{t.bookingComOta}</div>
            <div className="text-xl font-black text-amber-950 dark:text-white mt-1">{channelBreakdown.booking_com} {t.bookingsLabel}</div>
            <div className="text-[11px] text-amber-700 dark:text-amber-400 mt-1">{t.externalSyncDesc}</div>
          </div>
        </div>
      </div>
    </div>
  );
};
