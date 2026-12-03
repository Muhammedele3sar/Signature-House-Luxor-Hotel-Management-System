import React from 'react';
import { useApp } from '../context/AppContext';
import { 
  Building2, 
  TrendingUp, 
  CheckCircle2, 
  LogIn, 
  LogOut, 
  Users, 
  Coins, 
  AlertCircle,
  CalendarCheck,
  Plus,
  PieChart as PieIcon,
  BarChart3
} from 'lucide-react';
import { Link } from 'react-router-dom';
import { 
  AreaChart, 
  Area, 
  XAxis, 
  YAxis, 
  Tooltip, 
  ResponsiveContainer,
  PieChart,
  Pie,
  Cell
} from 'recharts';

export const DashboardPage: React.FC = () => {
  const { t, rooms, reservations, language, resolvedTheme } = useApp();

  const totalUnits = rooms.length; // 25
  const occupiedReservations = reservations.filter(r => r.status === 'checked_in');
  const occupiedUnitsCount = occupiedReservations.length;
  const occupancyRate = totalUnits > 0 ? Math.round((occupiedUnitsCount / totalUnits) * 100) : 0;

  const todayStr = '2026-11-25';
  const todayArrivals = reservations.filter(r => r.checkIn === todayStr && r.status !== 'cancelled');
  const todayDepartures = reservations.filter(r => r.checkOut === todayStr && r.status !== 'cancelled');

  const inHouseGuests = occupiedReservations.reduce((acc, r) => acc + r.guestsCount, 0);
  const totalRecordedRevenue = reservations.reduce((acc, r) => acc + r.amountPaid, 0);
  const totalOutstandingBalance = reservations.reduce((acc, r) => acc + r.balanceDue, 0);
  const maintenanceUnits = rooms.filter(r => r.operationalStatus === 'maintenance' || r.isBlocked).length;
  const availableUnits = Math.max(0, totalUnits - occupiedUnitsCount - maintenanceUnits);

  // 14-Day Occupancy Trend
  const occupancyTrendData = [
    { date: '11/18', rate: 64, revenue: 14200 },
    { date: '11/19', rate: 72, revenue: 16800 },
    { date: '11/20', rate: 68, revenue: 15400 },
    { date: '11/21', rate: 80, revenue: 19600 },
    { date: '11/22', rate: 88, revenue: 22400 },
    { date: '11/23', rate: 84, revenue: 20200 },
    { date: '11/24', rate: 76, revenue: 18000 },
    { date: '11/25', rate: occupancyRate > 0 ? occupancyRate : 76, revenue: totalRecordedRevenue },
    { date: '11/26', rate: 84, revenue: 21200 },
    { date: '11/27', rate: 92, revenue: 24500 },
    { date: '11/28', rate: 88, revenue: 23000 },
    { date: '11/29', rate: 80, revenue: 19800 },
    { date: '11/30', rate: 76, revenue: 18500 },
    { date: '12/01', rate: 84, revenue: 21000 },
  ];

  // Channel Distribution
  const channelData = [
    { name: language === 'ar' ? 'الاستقبال المباشر' : 'Front Desk', count: reservations.filter(r => r.source === 'reception').length, color: '#1D4ED8' },
    { name: language === 'ar' ? 'الموقع الرسمي' : 'Official Web', count: reservations.filter(r => r.source === 'official_website').length, color: '#C69A39' },
    { name: 'Booking.com', count: reservations.filter(r => r.source === 'booking_com').length, color: '#10B981' },
  ];

  // Floor capacity data computed dynamically from rooms & occupied reservations
  const occupiedRoomIds = new Set(occupiedReservations.map(r => r.roomId));
  const floorData = [
    { floorNum: 1, floor: language === 'ar' ? 'الطابق 1 (الأرضي)' : '1st Floor (Ground)' },
    { floorNum: 2, floor: language === 'ar' ? 'الطابق 2' : '2nd Floor' },
    { floorNum: 3, floor: language === 'ar' ? 'الطابق 3' : '3rd Floor' },
  ].map(f => {
    const floorRooms = rooms.filter(r => r.floor === f.floorNum);
    const occupied = floorRooms.filter(r => occupiedRoomIds.has(r.id)).length;
    return {
      floor: f.floor,
      total: floorRooms.length,
      occupied,
    };
  });

  const statCards = [
    {
      title: t.metricTotalUnits,
      value: `${totalUnits}`,
      unit: language === 'ar' ? 'وحدة' : 'Units',
      subtext: language === 'ar' ? 'الطوابق 1، 2، 3 (بدون شقق A)' : 'Floors 1, 2, 3 (No A-Units)',
      icon: Building2,
      iconColor: 'text-[#1D4ED8] dark:text-[#60A5FA]',
      iconBg: 'bg-blue-50 dark:bg-blue-950/40',
    },
    {
      title: t.metricOccupancyRate,
      value: `${occupancyRate}%`,
      unit: '',
      subtext: language === 'ar' ? `${occupiedUnitsCount} من ${totalUnits} مشغولة` : `${occupiedUnitsCount} of ${totalUnits} occupied`,
      icon: TrendingUp,
      iconColor: 'text-emerald-600 dark:text-emerald-400',
      iconBg: 'bg-emerald-50 dark:bg-emerald-950/40',
    },
    {
      title: t.metricAvailableUnits,
      value: `${availableUnits}`,
      unit: language === 'ar' ? 'جاهزة' : 'Ready',
      subtext: language === 'ar' ? `${maintenanceUnits} تحت الصيانة` : `${maintenanceUnits} under service`,
      icon: CheckCircle2,
      iconColor: 'text-cyan-600 dark:text-cyan-400',
      iconBg: 'bg-cyan-50 dark:bg-cyan-950/40',
    },
    {
      title: t.metricTodayArrivals,
      value: `${todayArrivals.length}`,
      unit: language === 'ar' ? 'نزلاء' : 'Guests',
      subtext: language === 'ar' ? 'وصول اليوم' : 'Check-ins today',
      icon: LogIn,
      iconColor: 'text-indigo-600 dark:text-indigo-400',
      iconBg: 'bg-indigo-50 dark:bg-indigo-950/40',
    },
    {
      title: t.metricTodayDepartures,
      value: `${todayDepartures.length}`,
      unit: language === 'ar' ? 'نزلاء' : 'Guests',
      subtext: language === 'ar' ? 'مغادرة اليوم' : 'Check-outs today',
      icon: LogOut,
      iconColor: 'text-purple-600 dark:text-purple-400',
      iconBg: 'bg-purple-50 dark:bg-purple-950/40',
    },
    {
      title: t.metricStayingGuests,
      value: `${inHouseGuests}`,
      unit: language === 'ar' ? 'مقيم' : 'In-House',
      subtext: language === 'ar' ? 'نزلاء مقيمين حالياً' : 'Current guests',
      icon: Users,
      iconColor: 'text-amber-600 dark:text-amber-400',
      iconBg: 'bg-amber-50 dark:bg-amber-950/40',
    },
    {
      title: t.metricTodayRevenue,
      value: `${totalRecordedRevenue.toLocaleString()}`,
      unit: t.currencyEGP,
      subtext: language === 'ar' ? 'المتحصلات' : 'Collected revenue',
      icon: Coins,
      iconColor: 'text-[#1D4ED8] dark:text-[#60A5FA]',
      iconBg: 'bg-blue-50 dark:bg-blue-950/40',
    },
    {
      title: t.metricOutstanding,
      value: `${totalOutstandingBalance.toLocaleString()}`,
      unit: t.currencyEGP,
      subtext: language === 'ar' ? 'المستحقات المعلقة' : 'Pending balances',
      icon: AlertCircle,
      iconColor: 'text-rose-600 dark:text-rose-400',
      iconBg: 'bg-rose-50 dark:bg-rose-950/40',
    },
  ];

  return (
    <div className="space-y-6">
      {/* Top Banner */}
      <div className="pms-card p-6 flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
        <div>
          <div className="flex items-center gap-2 mb-1">
            <span className="text-xs font-bold text-primary uppercase tracking-wider">
              {language === 'ar' ? 'لوحة التحكم الفندقية الذكية' : 'Hospitality Operations & Analytics'}
            </span>
            <span className="text-border">•</span>
            <span className="text-xs text-muted-foreground font-mono">Luxor, Egypt</span>
          </div>
          <h1 className="text-2xl font-black text-foreground tracking-tight">
            {language === 'ar' ? 'سيجنتشر هاوس الأقصر' : 'Signature House Luxor'}
          </h1>
          <p className="text-xs text-muted-foreground mt-1 max-w-xl">
            {language === 'ar'
              ? 'متابعة شاملة لـ 25 وحدة فندقية، تحليل الإشغال والإيرادات، وتفادي التعارض التلقائي.'
              : 'Real-time property control for 25 units with live occupancy trends, revenue metrics, and booking conflict prevention.'}
          </p>
        </div>

        <div className="flex items-center gap-2.5 shrink-0">
          <Link
            to="/daily-chart"
            className="px-4 py-2 rounded-xl text-xs font-bold text-foreground bg-surface-secondary border border-border hover:border-primary/50 transition-colors flex items-center gap-2"
          >
            <CalendarCheck className="w-4 h-4 text-primary" />
            <span>{t.navDailyChart}</span>
          </Link>
          <Link
            to="/reservations"
            className="pms-btn-primary px-4 py-2 text-xs flex items-center gap-1.5"
          >
            <Plus className="w-4 h-4" />
            <span>{t.newReservation}</span>
          </Link>
        </div>
      </div>

      {/* Metric Cards Grid */}
      <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        {statCards.map((card, i) => {
          const Icon = card.icon;
          return (
            <div 
              key={i} 
              className="pms-card p-5 flex flex-col justify-between hover:border-primary/40"
            >
              <div className="flex items-center justify-between">
                <span className="text-xs font-bold text-muted-foreground">{card.title}</span>
                <div className={`w-9 h-9 rounded-xl flex items-center justify-center ${card.iconBg} ${card.iconColor}`}>
                  <Icon className="w-5 h-5" />
                </div>
              </div>
              <div className="mt-4">
                <div className="flex items-baseline gap-1.5 tabular-nums">
                  <span className="text-2xl font-black text-foreground tracking-tight">{card.value}</span>
                  {card.unit && <span className="text-xs font-bold text-muted-foreground">{card.unit}</span>}
                </div>
                <div className="text-[11px] text-muted-foreground mt-1">{card.subtext}</div>
              </div>
            </div>
          );
        })}
      </div>

      {/* CHARTS SECTION */}
      <div className="grid grid-cols-1 lg:grid-cols-3 gap-6">
        {/* Occupancy & Revenue Trend (2 cols) */}
        <div className="lg:col-span-2 pms-card p-6 flex flex-col justify-between">
          <div className="flex items-center justify-between mb-4">
            <div>
              <div className="flex items-center gap-2">
                <BarChart3 className="w-4 h-4 text-primary" />
                <h3 className="font-bold text-sm text-foreground">
                  {language === 'ar' ? 'مؤشر الإشغال والتحصيل المالي (14 يوم)' : '14-Day Occupancy & Revenue Forecast'}
                </h3>
              </div>
              <p className="text-[11px] text-muted-foreground mt-0.5">
                {language === 'ar' ? 'معدل الإشغال الفعلي للـ 25 وحدة مقارنة بالإيراد' : 'Actual occupancy % for 25 units correlated with revenue'}
              </p>
            </div>
            <div className="flex items-center gap-3 text-xs font-bold">
              <span className="flex items-center gap-1.5 text-primary">
                <span className="w-2.5 h-2.5 rounded-full bg-primary"></span>
                {language === 'ar' ? 'نسبة الإشغال %' : 'Occupancy %'}
              </span>
            </div>
          </div>

          <div className="h-64 w-full pt-2">
            <ResponsiveContainer width="100%" height="100%">
              <AreaChart data={occupancyTrendData}>
                <defs>
                  <linearGradient id="goldAreaGradient" x1="0" y1="0" x2="0" y2="1">
                    <stop offset="5%" stopColor="#C69A39" stopOpacity={0.35}/>
                    <stop offset="95%" stopColor="#C69A39" stopOpacity={0.0}/>
                  </linearGradient>
                </defs>
                <XAxis 
                  dataKey="date" 
                  stroke={resolvedTheme === 'dark' ? '#64748B' : '#94A3B8'} 
                  fontSize={11}
                  tickLine={false}
                />
                <YAxis 
                  stroke={resolvedTheme === 'dark' ? '#64748B' : '#94A3B8'} 
                  fontSize={11}
                  domain={[0, 100]}
                  unit="%"
                  tickLine={false}
                />
                <Tooltip 
                  contentStyle={{ 
                    backgroundColor: resolvedTheme === 'dark' ? '#0F172A' : '#FFFFFF', 
                    borderColor: '#C69A39',
                    borderRadius: '12px',
                    fontSize: '12px',
                    color: resolvedTheme === 'dark' ? '#F8FAFC' : '#0F172A',
                    boxShadow: '0 4px 12px rgba(0,0,0,0.12)'
                  }}
                  formatter={(val) => [`${val ?? 0}%`, language === 'ar' ? 'الإشغال' : 'Occupancy']}
                />
                <Area 
                  type="monotone" 
                  dataKey="rate" 
                  stroke="#C69A39" 
                  strokeWidth={2.5} 
                  fillOpacity={1} 
                  fill="url(#goldAreaGradient)" 
                />
              </AreaChart>
            </ResponsiveContainer>
          </div>
        </div>

        {/* Channel Distribution Breakdown (1 col) */}
        <div className="pms-card p-6 flex flex-col justify-between">
          <div>
            <div className="flex items-center gap-2 mb-1">
              <PieIcon className="w-4 h-4 text-primary" />
              <h3 className="font-bold text-sm text-foreground">
                {language === 'ar' ? 'توزيع قنوات الحجز' : 'Booking Sources'}
              </h3>
            </div>
            <p className="text-[11px] text-muted-foreground">
              {language === 'ar' ? 'نسبة مصادر الحجوزات النشطة' : 'Active reservation channels'}
            </p>

            <div className="h-44 w-full my-2 flex items-center justify-center">
              <ResponsiveContainer width="100%" height="100%">
                <PieChart>
                  <Pie
                    data={channelData}
                    cx="50%"
                    cy="50%"
                    innerRadius={50}
                    outerRadius={75}
                    paddingAngle={4}
                    dataKey="count"
                  >
                    {channelData.map((entry, index) => (
                      <Cell key={`cell-${index}`} fill={entry.color} />
                    ))}
                  </Pie>
                  <Tooltip
                    contentStyle={{
                      backgroundColor: resolvedTheme === 'dark' ? '#0F172A' : '#FFFFFF',
                      borderColor: '#C69A39',
                      borderRadius: '12px',
                      fontSize: '12px',
                      color: resolvedTheme === 'dark' ? '#F8FAFC' : '#0F172A',
                    }}
                  />
                </PieChart>
              </ResponsiveContainer>
            </div>
          </div>

          <div className="space-y-2 pt-2 border-t border-border text-xs">
            {channelData.map((item, idx) => (
              <div key={idx} className="flex items-center justify-between font-semibold">
                <span className="flex items-center gap-2 text-muted-foreground">
                  <span className="w-2.5 h-2.5 rounded-full" style={{ backgroundColor: item.color }}></span>
                  {item.name}
                </span>
                <span className="font-bold text-foreground tabular-nums">
                  {item.count} {language === 'ar' ? 'حجز' : 'Bookings'}
                </span>
              </div>
            ))}
          </div>
        </div>
      </div>

      {/* Today's Movement & Floor Capacity */}
      <div className="grid grid-cols-1 lg:grid-cols-3 gap-6">
        {/* Arrivals & Departures (2 Cols) */}
        <div className="lg:col-span-2 pms-card overflow-hidden flex flex-col">
          <div className="px-6 py-4 border-b border-border flex items-center justify-between bg-surface-secondary/50">
            <h3 className="font-bold text-foreground text-sm flex items-center gap-2">
              <CalendarCheck className="w-4 h-4 text-primary" />
              <span>{language === 'ar' ? 'حركة اليوم (الوصول والمغادرة)' : "Today's Guest Schedule"}</span>
            </h3>
            <span className="text-xs font-mono text-muted-foreground font-semibold px-2.5 py-0.5 rounded-md bg-surface-secondary tabular-nums">
              {todayStr}
            </span>
          </div>

          <div className="divide-y divide-border/60 p-2">
            {todayArrivals.length === 0 && todayDepartures.length === 0 ? (
              <div className="p-8 text-center text-muted-foreground text-xs">
                {language === 'ar' ? 'لا توجد حالات وصول أو مغادرة مجدولة لليوم.' : 'No arrivals or departures scheduled for today.'}
              </div>
            ) : (
              <>
                {todayArrivals.map(res => (
                  <div key={`arr-${res.id}`} className="p-3.5 rounded-xl flex items-center justify-between hover:bg-surface-secondary/60 transition-colors">
                    <div className="flex items-center gap-3">
                      <div className="w-10 h-10 rounded-xl bg-blue-50 dark:bg-blue-950/40 border border-blue-200 dark:border-blue-900 flex items-center justify-center text-blue-700 dark:text-blue-300 font-extrabold text-sm tabular-nums">
                        {res.roomNumber}
                      </div>
                      <div>
                        <div className="text-sm font-bold text-foreground">{res.guestName}</div>
                        <div className="text-xs text-muted-foreground">
                          {language === 'ar' ? 'وصول اليوم' : 'Arriving Today'} • {res.guestsCount} {t.guests} • 
                          <span className="text-primary font-semibold uppercase ms-1"> {res.source.replace('_', ' ')}</span>
                        </div>
                      </div>
                    </div>
                    <div>
                      <span className="inline-flex px-2.5 py-1 rounded-full text-xs font-bold bg-blue-50 dark:bg-blue-950/40 text-blue-700 dark:text-blue-300 border border-blue-200 dark:border-blue-900">
                        {t.statusConfirmed}
                      </span>
                    </div>
                  </div>
                ))}
                {todayDepartures.map(res => (
                  <div key={`dep-${res.id}`} className="p-3.5 rounded-xl flex items-center justify-between hover:bg-surface-secondary/60 transition-colors">
                    <div className="flex items-center gap-3">
                      <div className="w-10 h-10 rounded-xl bg-purple-50 dark:bg-purple-950/40 border border-purple-200 dark:border-purple-900 flex items-center justify-center text-purple-700 dark:text-purple-300 font-extrabold text-sm tabular-nums">
                        {res.roomNumber}
                      </div>
                      <div>
                        <div className="text-sm font-bold text-foreground">{res.guestName}</div>
                        <div className="text-xs text-muted-foreground">
                          {language === 'ar' ? 'مغادرة اليوم' : 'Departing Today'} • 
                          <span className={res.balanceDue > 0 ? 'text-danger font-bold ms-1 tabular-nums' : 'text-success font-semibold ms-1'}>
                            {res.balanceDue > 0 ? `${res.balanceDue} ${t.currencyEGP} ${language === 'ar' ? 'مستحق' : 'Due'}` : (language === 'ar' ? 'خالص' : 'Settled')}
                          </span>
                        </div>
                      </div>
                    </div>
                    <div>
                      <span className="inline-flex px-2.5 py-1 rounded-full text-xs font-bold bg-amber-50 dark:bg-amber-950/40 text-amber-700 dark:text-amber-300 border border-amber-200 dark:border-amber-900">
                        {language === 'ar' ? 'مغادرة منتظرة' : 'Pending Check-Out'}
                      </span>
                    </div>
                  </div>
                ))}
              </>
            )}
          </div>
        </div>

        {/* Floor Inventory Distribution (1 Col) */}
        <div className="pms-card p-6 flex flex-col justify-between">
          <div>
            <h3 className="font-bold text-foreground text-sm mb-4 flex items-center justify-between">
              <span>{language === 'ar' ? 'توزيع الوحدات بالطوابق' : 'Floor Capacity Breakdown'}</span>
              <span className="text-xs font-bold text-primary tabular-nums">
                {totalUnits} {language === 'ar' ? 'وحدة' : 'Units Total'}
              </span>
            </h3>

            <div className="space-y-4">
              {floorData.map((f, idx) => (
                <div key={idx} className="p-3.5 rounded-xl bg-surface-secondary/70 border border-border space-y-2">
                  <div className="flex justify-between items-center text-xs font-bold">
                    <span className="text-foreground">{f.floor}</span>
                    <span className="text-primary tabular-nums">
                      {f.total} {language === 'ar' ? 'غرف' : 'Rooms'}
                    </span>
                  </div>
                  <div className="w-full bg-border rounded-full h-2 overflow-hidden">
                    <div 
                      className="gold-gradient-bg h-2 rounded-full transition-all duration-300" 
                      style={{ width: `${f.total > 0 ? Math.round((f.occupied / f.total) * 100) : 0}%` }}
                    ></div>
                  </div>
                  <div className="flex justify-between text-[11px] text-muted-foreground tabular-nums">
                    <span>{f.occupied} {language === 'ar' ? 'مشغولة' : 'Occupied'}</span>
                    <span>{f.total - f.occupied} {language === 'ar' ? 'متاحة' : 'Available'}</span>
                  </div>
                </div>
              ))}
            </div>
          </div>

          <div className="mt-6 pt-4 border-t border-border text-[11px] text-muted-foreground">
            * {language === 'ar' ? 'تم استبعاد شقق A Units الخارجية بالكامل.' : 'Apartments (A Units) are strictly excluded from inventory.'}
          </div>
        </div>
      </div>
    </div>
  );
};
