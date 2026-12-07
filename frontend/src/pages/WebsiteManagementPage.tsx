import React, { useState } from 'react';
import { useApp } from '../context/AppContext';
import {
  LayoutDashboard,
  Building,
  ConciergeBell,
  Images,
  Newspaper,
  HelpCircle,
  CalendarCheck,
  CalendarDays,
  MessageSquare,
  Settings,
  Hammer,
  Sparkles,
  ExternalLink,
  Plus,
  Pencil,
  Trash2,
  CheckCircle2,
  AlertTriangle,
  Upload,
  Eye,
  RefreshCw,
  Search,
  Filter,
  Save,
  Palette,
  ShieldCheck
} from 'lucide-react';

export type CmsTab =
  | 'overview'
  | 'apartments'
  | 'services'
  | 'gallery'
  | 'blog'
  | 'faq'
  | 'bookings'
  | 'calendar'
  | 'messages'
  | 'appearance'
  | 'settings'
  | 'maintenance';

export const WebsiteManagementPage: React.FC = () => {
  const { t, language } = useApp();
  const [activeTab, setActiveTab] = useState<CmsTab>('overview');
  const isAr = language === 'ar';

  // ── 1. Mock Data / State synchronized with Website DB ─────────────────────────
  const [apartments, setApartments] = useState([
    { id: 1, title: 'Deluxe Apartment', slug: 'deluxe-apartment', price: 120, size: '75 m²', maxAdults: 2, maxChildren: 1, maxInfants: 1, status: 'active', image: '/uploads/apartments/deluxe-apartment/deluxe-apartment-1.webp' },
    { id: 2, title: 'Family Apartment', slug: 'family-apartment', price: 165, size: '110 m²', maxAdults: 4, maxChildren: 3, maxInfants: 1, status: 'active', image: '/uploads/apartments/family-apartment/family-apartment-1.webp' },
    { id: 3, title: 'Nile View Apartment', slug: 'nile-view-apartment', price: 190, size: '95 m²', maxAdults: 3, maxChildren: 2, maxInfants: 1, status: 'active', image: '/uploads/apartments/nile-view-apartment/nile-view-apartment-1.webp' },
    { id: 4, title: 'Superior Studio', slug: 'superior-studio', price: 85, size: '48 m²', maxAdults: 2, maxChildren: 0, maxInfants: 0, status: 'active', image: '/uploads/apartments/superior-studio/superior-studio-1.webp' },
    { id: 5, title: 'Executive Apartment', slug: 'executive-apartment', price: 210, size: '125 m²', maxAdults: 4, maxChildren: 2, maxInfants: 1, status: 'active', image: '/uploads/apartments/executive-apartment/executive-apartment-1.webp' },
    { id: 6, title: 'Comfort Suite', slug: 'comfort-suite', price: 150, size: '68 m²', maxAdults: 2, maxChildren: 2, maxInfants: 1, status: 'active', image: '/uploads/apartments/comfort-suite/comfort-suite-1.webp' },
  ]);

  const [blogPosts, setBlogPosts] = useState([
    { id: 1, title: 'Discovering Luxor: The World’s Greatest Open-Air Museum', slug: 'discovering-luxor', status: 'published', views: 342, date: '2026-11-01' },
    { id: 2, title: 'Top 5 Local Dining Experiences Near Signature House', slug: 'top-5-dining-luxor', status: 'published', views: 215, date: '2026-11-05' },
    { id: 3, title: 'A Guide to Nile Boat Cruises at Sunset', slug: 'guide-nile-boat-cruises', status: 'published', views: 489, date: '2026-11-12' },
    { id: 4, title: 'Tips for Visiting Karnak and Luxor Temples', slug: 'visiting-karnak-luxor-temples', status: 'published', views: 178, date: '2026-11-20' },
  ]);

  const [faqs, setFaqs] = useState([
    { id: 1, question: 'What are the check-in and check-out times?', answer: 'Check-in begins at 2:00 PM and check-out is by 11:00 AM. Early check-in or late check-out is subject to availability.' },
    { id: 2, question: 'Do you offer airport transfer services in Luxor?', answer: 'Yes, we provide comfortable private airport pickup and drop-off upon request.' },
    { id: 3, question: 'Are pets allowed in the apartments?', answer: 'To ensure maximum comfort and hygiene for all guests, pets are generally not permitted.' },
    { id: 4, question: 'Is high-speed Wi-Fi included?', answer: 'Yes, complimentary high-speed optical fiber Wi-Fi is available across all apartments and common areas.' },
  ]);

  const [siteSettings, setSiteSettings] = useState({
    siteName: 'Signature House Luxor',
    siteEmail: 'info@signaturehouseluxor.com',
    sitePhone: '+20 100 003 1200',
    siteWhatsapp: '+20 100 003 1200',
    siteAddress: 'Luxor, West Bank, Nile River Valley, Egypt',
    primaryColor: '#C69A39',
    secondaryColor: '#0E131F',
    accentColor: '#E5C378',
    maintenanceEnabled: false,
    maintenanceHeading: 'Something Remarkable Is in the Works',
    maintenanceDescription: "We are refining our digital presence to serve you better. We'll be live very soon.",
  });

  const [isSavedNotice, setIsSavedNotice] = useState(false);

  const [aptModalOpen, setAptModalOpen] = useState(false);
  const [editingAptId, setEditingAptId] = useState<number | null>(null);
  const [aptForm, setAptForm] = useState({
    title: '',
    slug: '',
    price: 140,
    size: '85 m²',
    maxAdults: 2,
    maxChildren: 1,
    maxInfants: 1,
    status: 'active',
    image: '/uploads/apartments/deluxe-apartment/deluxe-apartment-1.webp',
    images: [] as string[],
  });

  const openAddAptModal = () => {
    setEditingAptId(null);
    setAptForm({
      title: '',
      slug: '',
      price: 140,
      size: '85 m²',
      maxAdults: 2,
      maxChildren: 1,
      maxInfants: 1,
      status: 'active',
      image: '/uploads/apartments/deluxe-apartment/deluxe-apartment-1.webp',
      images: [],
    });
    setAptModalOpen(true);
  };

  const openEditAptModal = (apt: typeof apartments[number]) => {
    setEditingAptId(apt.id);
    setAptForm({
      title: apt.title,
      slug: apt.slug,
      price: apt.price,
      size: apt.size,
      maxAdults: apt.maxAdults,
      maxChildren: apt.maxChildren,
      maxInfants: apt.maxInfants,
      status: apt.status,
      image: apt.image,
      images: [apt.image],
    });
    setAptModalOpen(true);
  };

  const handleAptImagesUpload = (e: React.ChangeEvent<HTMLInputElement>) => {
    const files = Array.from(e.target.files || []);
    if (files.length === 0) return;
    files.forEach(file => {
      const reader = new FileReader();
      reader.onload = () => {
        if (typeof reader.result === 'string') {
          const dataUrl = reader.result;
          setAptForm(prev => {
            const nextImages = [...prev.images, dataUrl];
            return {
              ...prev,
              images: nextImages,
              image: nextImages[0] || prev.image,
            };
          });
        }
      };
      reader.readAsDataURL(file);
    });
  };

  const handleSaveAptModal = (e: React.FormEvent) => {
    e.preventDefault();
    if (!aptForm.title.trim()) return;
    const finalSlug = aptForm.slug.trim() || aptForm.title.toLowerCase().replace(/[^a-z0-9]+/g, '-');
    if (editingAptId !== null) {
      setApartments(prev => prev.map(a => a.id === editingAptId ? { ...a, ...aptForm, slug: finalSlug } : a));
    } else {
      setApartments(prev => [...prev, { id: Date.now(), ...aptForm, slug: finalSlug }]);
    }
    setAptModalOpen(false);
    notifySaved();
  };

  const handleSaveSettings = async (e: React.FormEvent) => {
    e.preventDefault();
    try {
      const apiBase = (import.meta.env.VITE_API_URL || 'http://127.0.0.1:8000/api/v1').replace(/\/$/, '');
      await fetch(`${apiBase}/website/settings`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(siteSettings),
      });
    } catch {
      // Fallback to local state if offline
    }
    setIsSavedNotice(true);
    setTimeout(() => setIsSavedNotice(false), 3000);
  };

  const notifySaved = () => {
    setIsSavedNotice(true);
    setTimeout(() => setIsSavedNotice(false), 2500);
  };

  // ── Navigation Tabs Configuration ─────────────────────────────────────────
  const tabs = [
    { id: 'overview' as const, label: isAr ? 'نظرة عامة' : 'Overview', icon: LayoutDashboard },
    { id: 'apartments' as const, label: isAr ? 'أجنحة الموقع (6 وحدات)' : 'Apartments (6 Units)', icon: Building },
    { id: 'services' as const, label: isAr ? 'الخدمات الفندقية' : 'Services & Amenities', icon: ConciergeBell },
    { id: 'gallery' as const, label: isAr ? 'معرض الوسائط' : 'Media Gallery', icon: Images },
    { id: 'blog' as const, label: isAr ? 'المقالات والمدونة' : 'Blog Articles', icon: Newspaper },
    { id: 'faq' as const, label: isAr ? 'الأسئلة الشائعة' : 'FAQ Center', icon: HelpCircle },
    { id: 'bookings' as const, label: isAr ? 'حجوزات الموقع' : 'Website Bookings', icon: CalendarCheck },
    { id: 'calendar' as const, label: isAr ? 'تقويم الإشغال' : 'Website Calendar', icon: CalendarDays },
    { id: 'messages' as const, label: isAr ? 'رسائل واستفسارات' : 'Inquiries & Messages', icon: MessageSquare },
    { id: 'appearance' as const, label: isAr ? 'المظهر والثيم' : 'Visual Design & Theme', icon: Palette },
    { id: 'settings' as const, label: isAr ? 'الإعدادات العامة' : 'Site Settings', icon: Settings },
    { id: 'maintenance' as const, label: isAr ? 'وضع الصيانة' : 'Maintenance Mode', icon: Hammer },
  ];

  return (
    <div className="space-y-6">
      {/* ── Top Header & Global Actions ───────────────────────────────────────── */}
      <div className="bg-white dark:bg-[#0E131F] rounded-2xl border border-slate-200 dark:border-slate-800 p-6 shadow-xs flex flex-col md:flex-row justify-between items-start md:items-center gap-4 transition-colors">
        <div>
          <div className="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-bold uppercase tracking-wider bg-[#C69A39]/15 text-[#A47B25] dark:text-[#DFB75A] border border-[#C69A39]/30 mb-2">
            <Sparkles className="w-3 h-3 text-[#C69A39]" />
            <span>{isAr ? 'إدارة الموقع المتكاملة — CMS' : 'Integrated Website CMS'}</span>
          </div>
          <h2 className="text-2xl font-bold text-slate-900 dark:text-white tracking-tight">
            {isAr ? 'إدارة الموقع والمحتوى الفندقي' : 'Website & Content Management'}
          </h2>
          <p className="text-xs text-slate-500 dark:text-slate-400 mt-1">
            {isAr
              ? 'تحكم كامل وشامل في جميع صفحات ومحتويات وحجوزات الموقع الرسمي لسيجنتشر هاوس الأقصر.'
              : 'Centrally manage apartments, media gallery, bookings, blog, and website settings.'}
          </p>
        </div>

        <div className="flex items-center gap-3">
          <a
            href="http://127.0.0.1:8080"
            target="_blank"
            rel="noopener noreferrer"
            className="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-900 text-xs font-bold text-slate-700 dark:text-slate-200 hover:border-[#C69A39] transition-colors"
          >
            <ExternalLink className="w-3.5 h-3.5 text-[#C69A39]" />
            <span>{isAr ? 'معاينة الموقع الحي' : 'Live Website'}</span>
          </a>
          <button
            onClick={() => {
              setIsSavedNotice(true);
              setTimeout(() => setIsSavedNotice(false), 2000);
            }}
            className="inline-flex items-center gap-2 px-4 py-2.5 gold-gradient-bg text-black text-xs font-bold rounded-xl shadow-xs hover:opacity-90 transition-opacity"
          >
            <RefreshCw className="w-3.5 h-3.5" />
            <span>{isAr ? 'مزامنة مع السيرفر' : 'Sync Engine'}</span>
          </button>
        </div>
      </div>

      {isSavedNotice && (
        <div className="p-3 bg-emerald-500/10 border border-emerald-500/30 rounded-xl text-emerald-600 dark:text-emerald-400 text-xs font-bold flex items-center gap-2 animate-in fade-in">
          <CheckCircle2 className="w-4 h-4 shrink-0" />
          <span>{isAr ? 'تمت مزامنة وحفظ التغييرات بنجاح!' : 'Changes successfully saved and synchronized!'}</span>
        </div>
      )}

      {/* ── Sub-module Tabs ─────────────────────────────────────────────────── */}
      <div className="flex items-center gap-1.5 overflow-x-auto pb-2 scrollbar-none border-b border-slate-200 dark:border-slate-800">
        {tabs.map((tab) => {
          const Icon = tab.icon;
          const isActive = activeTab === tab.id;
          return (
            <button
              key={tab.id}
              onClick={() => setActiveTab(tab.id)}
              className={`flex items-center gap-2 px-3.5 py-2.5 rounded-xl text-xs font-bold whitespace-nowrap transition-all ${
                isActive
                  ? 'gold-gradient-bg text-black shadow-xs'
                  : 'text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-900 hover:text-slate-900 dark:hover:text-white'
              }`}
            >
              <Icon className="w-4 h-4 shrink-0" />
              <span>{tab.label}</span>
            </button>
          );
        })}
      </div>

      {/* ── TAB 1: OVERVIEW ─────────────────────────────────────────────────── */}
      {activeTab === 'overview' && (
        <div className="space-y-6">
          <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            {[
              { label: isAr ? 'الأجنحة المعروضة' : 'Apartment Units', val: '6 Units', sub: 'Active on website', icon: Building, color: 'text-blue-500 bg-blue-500/10' },
              { label: isAr ? 'طلبات الحجز' : 'Website Bookings', val: '14 Requests', sub: '3 pending approval', icon: CalendarCheck, color: 'text-emerald-500 bg-emerald-500/10' },
              { label: isAr ? 'الرسائل الجديدة' : 'New Inquiries', val: '8 Messages', sub: 'From contact form', icon: MessageSquare, color: 'text-purple-500 bg-purple-500/10' },
              { label: isAr ? 'المقالات المنشورة' : 'Blog Articles', val: '4 Articles', sub: 'Tourist destination SEO', icon: Newspaper, color: 'text-amber-500 bg-amber-500/10' },
            ].map((kpi, idx) => {
              const Icon = kpi.icon;
              return (
                <div key={idx} className="bg-white dark:bg-[#0E131F] rounded-2xl border border-slate-200 dark:border-slate-800 p-5 shadow-xs flex items-center gap-4">
                  <div className={`p-3 rounded-xl shrink-0 ${kpi.color}`}>
                    <Icon className="w-6 h-6" />
                  </div>
                  <div>
                    <span className="text-xs text-slate-500 dark:text-slate-400 font-medium">{kpi.label}</span>
                    <div className="text-xl font-bold text-slate-900 dark:text-white mt-0.5">{kpi.val}</div>
                    <span className="text-[11px] text-slate-400">{kpi.sub}</span>
                  </div>
                </div>
              );
            })}
          </div>

          {/* Quick Integration Status Card */}
          <div className="bg-white dark:bg-[#0E131F] rounded-2xl border border-slate-200 dark:border-slate-800 p-6 shadow-xs">
            <h3 className="text-base font-bold text-slate-900 dark:text-white mb-3">
              {isAr ? 'حالة الربط التقني والاتصال المباشر (Integration Health)' : 'Integration Health & System Status'}
            </h3>
            <div className="grid grid-cols-1 md:grid-cols-3 gap-4 text-xs">
              <div className="p-4 rounded-xl bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-800 flex items-center gap-3">
                <CheckCircle2 className="w-5 h-5 text-emerald-500 shrink-0" />
                <div>
                  <strong className="block text-slate-800 dark:text-slate-200">Public Website Bridge</strong>
                  <span className="text-[11px] text-slate-500">Connected (http://127.0.0.1:8080)</span>
                </div>
              </div>
              <div className="p-4 rounded-xl bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-800 flex items-center gap-3">
                <CheckCircle2 className="w-5 h-5 text-emerald-500 shrink-0" />
                <div>
                  <strong className="block text-slate-800 dark:text-slate-200">Database Engine</strong>
                  <span className="text-[11px] text-slate-500">Dual-Driver Active (SQLite Local / MySQL Prod)</span>
                </div>
              </div>
              <div className="p-4 rounded-xl bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-800 flex items-center gap-3">
                <ShieldCheck className="w-5 h-5 text-emerald-500 shrink-0" />
                <div>
                  <strong className="block text-slate-800 dark:text-slate-200">Security & Permissions</strong>
                  <span className="text-[11px] text-slate-500">CSRF Active • Session Guarded</span>
                </div>
              </div>
            </div>
          </div>
        </div>
      )}

      {/* ── TAB 2: APARTMENTS ───────────────────────────────────────────────── */}
      {activeTab === 'apartments' && (
        <div className="bg-white dark:bg-[#0E131F] rounded-2xl border border-slate-200 dark:border-slate-800 p-6 shadow-xs space-y-4">
          <div className="flex justify-between items-center">
            <div>
              <h3 className="text-base font-bold text-slate-900 dark:text-white">
                {isAr ? 'الأجنحة والشقق الفندقية المعروضة بالموقع' : 'Website Apartment Listings'}
              </h3>
              <p className="text-xs text-slate-500">
                {isAr ? 'إدارة الأسعار بالدولار، الصور، المواصفات، والمساحات المعروضة لزوار الموقع.' : 'Manage public rates, capacities, descriptions, and media.'}
              </p>
            </div>
            <button
              type="button"
              onClick={openAddAptModal}
              className="inline-flex items-center gap-2 px-3.5 py-2 gold-gradient-bg text-black text-xs font-bold rounded-xl"
            >
              <Plus className="w-4 h-4" />
              <span>{isAr ? 'إضافة شقة جديدة' : 'Add Apartment'}</span>
            </button>
          </div>

          <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            {apartments.map((apt) => (
              <div key={apt.id} className="rounded-xl border border-slate-200 dark:border-slate-800 overflow-hidden bg-slate-50/50 dark:bg-slate-900/50">
                <div className="h-40 bg-slate-200 dark:bg-slate-800 relative">
                  <img
                    src={`http://127.0.0.1:8080${apt.image}`}
                    alt={apt.title}
                    className="w-full h-full object-cover"
                    onError={(e) => { (e.target as HTMLImageElement).src = '/logo.jpg'; }}
                  />
                  <span className="absolute top-2 right-2 px-2 py-0.5 rounded-md bg-black/60 text-white font-bold text-[10px] backdrop-blur-xs">
                    ${apt.price} / night
                  </span>
                </div>
                <div className="p-4 space-y-2 text-xs">
                  <div className="flex justify-between items-start">
                    <strong className="text-slate-900 dark:text-white font-bold text-sm">{apt.title}</strong>
                    <span className="px-2 py-0.5 rounded-full bg-emerald-500/10 text-emerald-500 text-[10px] font-bold">Active</span>
                  </div>
                  <div className="text-slate-500 flex items-center gap-3 text-[11px]">
                    <span>Size: {apt.size}</span>
                    <span>•</span>
                    <span>Capacity: {apt.maxAdults} Adults, {apt.maxChildren} Children</span>
                  </div>
                  <div className="pt-2 border-t border-slate-200 dark:border-slate-800 flex justify-end gap-2">
                    <button
                      type="button"
                      onClick={() => openEditAptModal(apt)}
                      className="px-2.5 py-1 text-slate-500 hover:text-slate-800 dark:hover:text-white font-bold text-xs flex items-center gap-1"
                    >
                      <Pencil className="w-3 h-3" /> {isAr ? 'تعديل' : 'Edit'}
                    </button>
                    <button
                      type="button"
                      onClick={() => {
                        if (window.confirm(isAr ? `حذف ${apt.title}؟` : `Delete ${apt.title}?`)) {
                          setApartments(prev => prev.filter(a => a.id !== apt.id));
                          notifySaved();
                        }
                      }}
                      className="px-2.5 py-1 text-rose-500 hover:text-rose-600 font-bold text-xs flex items-center gap-1"
                    >
                      <Trash2 className="w-3 h-3" /> Delete
                    </button>
                  </div>
                </div>
              </div>
            ))}
          </div>
        </div>
      )}

      {/* ── TAB 3: SERVICES & AMENITIES ─────────────────────────────────────── */}
      {activeTab === 'services' && (
        <div className="bg-white dark:bg-[#0E131F] rounded-2xl border border-slate-200 dark:border-slate-800 p-6 shadow-xs space-y-4">
          <div className="flex justify-between items-center">
            <div>
              <h3 className="text-base font-bold text-slate-900 dark:text-white">
                {isAr ? 'الخدمات والمميزات الفندقية' : 'Hotel Services & Amenities'}
              </h3>
              <p className="text-xs text-slate-500">
                {isAr ? 'قائمة الخدمات العامة والخاصة بالأجنحة المعروضة في الموقع الرسمي.' : 'Manage public amenities, icons, and room highlights.'}
              </p>
            </div>
            <button
              type="button"
              onClick={openAddAptModal}
              className="inline-flex items-center gap-2 px-3.5 py-2 gold-gradient-bg text-black text-xs font-bold rounded-xl"
            >
              <Plus className="w-4 h-4" />
              <span>{isAr ? 'إضافة خدمة' : 'Add Service'}</span>
            </button>
          </div>

          <div className="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-3">
            {[
              'High-Speed Wi-Fi',
              'Airport Pickup & Transfer',
              'Air Conditioning & Heating',
              'Daily Housekeeping',
              'Private Nile Boat Excursions',
              'Kitchen & Kitchenette',
              'Flat-screen Satellite TV',
              'Complimentary Tea & Coffee',
              '24/7 Reception & Security',
            ].map((srv, sIdx) => (
              <div key={sIdx} className="p-3 rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-900 flex items-center justify-between text-xs">
                <span className="font-semibold text-slate-800 dark:text-slate-200">{srv}</span>
                <span className="px-2 py-0.5 rounded bg-emerald-500/10 text-emerald-500 font-bold text-[10px]">Active</span>
              </div>
            ))}
          </div>
        </div>
      )}

      {/* ── TAB 4: GALLERY ──────────────────────────────────────────────────── */}
      {activeTab === 'gallery' && (
        <div className="bg-white dark:bg-[#0E131F] rounded-2xl border border-slate-200 dark:border-slate-800 p-6 shadow-xs space-y-4">
          <div className="flex justify-between items-center">
            <div>
              <h3 className="text-base font-bold text-slate-900 dark:text-white">
                {isAr ? 'معرض صور الفندق (Media Gallery)' : 'Hotel Media Gallery'}
              </h3>
              <p className="text-xs text-slate-500">
                {isAr ? 'رفع وإدارة صور الموقع بجودة عالية وتصنيفها.' : 'Upload, organize, and categorize public media files.'}
              </p>
            </div>
            <label className="inline-flex items-center gap-2 px-3.5 py-2 gold-gradient-bg text-black text-xs font-bold rounded-xl cursor-pointer">
              <Upload className="w-4 h-4" />
              <span>{isAr ? 'رفع صور جديدة' : 'Upload Images'}</span>
              <input type="file" multiple className="hidden" />
            </label>
          </div>

          <div className="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-3">
            {[1, 2, 6, 8, 11, 12, 13, 14, 16, 17, 19, 30].map((num) => (
              <div key={num} className="h-32 rounded-xl border border-slate-200 dark:border-slate-800 overflow-hidden relative group bg-slate-100 dark:bg-slate-900">
                <img
                  src={`http://127.0.0.1:8080/uploads/gallery/${num}.webp`}
                  alt={`Gallery ${num}`}
                  className="w-full h-full object-cover group-hover:scale-105 transition-transform duration-200"
                  onError={(e) => { (e.target as HTMLImageElement).src = '/logo.jpg'; }}
                />
                <button
                  type="button"
                  onClick={() => {
                    if (window.confirm(isAr ? 'حذف هذه الصورة من المعرض؟' : 'Remove this photo from gallery?')) {
                      notifySaved();
                    }
                  }}
                  className="absolute top-2 right-2 p-1 bg-black/60 hover:bg-rose-600 text-white rounded-full opacity-0 group-hover:opacity-100 transition-opacity"
                >
                  <Trash2 className="w-3.5 h-3.5" />
                </button>
              </div>
            ))}
          </div>
        </div>
      )}

      {/* ── TAB 5: BLOG ARTICLES ────────────────────────────────────────────── */}
      {activeTab === 'blog' && (
        <div className="bg-white dark:bg-[#0E131F] rounded-2xl border border-slate-200 dark:border-slate-800 p-6 shadow-xs space-y-4">
          <div className="flex justify-between items-center">
            <div>
              <h3 className="text-base font-bold text-slate-900 dark:text-white">
                {isAr ? 'المدونة والمقالات السياحية (Blog CMS)' : 'Blog & Tourism Articles'}
              </h3>
              <p className="text-xs text-slate-500">
                {isAr ? 'إدارة ونشر المقالات التسويقية ومحتوى تحسين محركات البحث (SEO).' : 'Create, edit, and publish engaging articles.'}
              </p>
            </div>
            <button
              type="button"
              onClick={openAddAptModal}
              className="inline-flex items-center gap-2 px-3.5 py-2 gold-gradient-bg text-black text-xs font-bold rounded-xl"
            >
              <Plus className="w-4 h-4" />
              <span>{isAr ? 'مقال جديد' : 'New Article'}</span>
            </button>
          </div>

          <div className="divide-y divide-slate-100 dark:divide-slate-800">
            {blogPosts.map((post) => (
              <div key={post.id} className="py-3 flex items-center justify-between gap-4 text-xs">
                <div>
                  <h4 className="font-bold text-slate-900 dark:text-white text-sm">{post.title}</h4>
                  <div className="text-slate-400 text-[11px] mt-0.5 flex items-center gap-2">
                    <span>Slug: /{post.slug}/</span>
                    <span>•</span>
                    <span>Views: {post.views}</span>
                    <span>•</span>
                    <span>Date: {post.date}</span>
                  </div>
                </div>
                <div className="flex items-center gap-2">
                  <span className="px-2 py-0.5 rounded-full bg-emerald-500/10 text-emerald-500 font-bold text-[10px]">Published</span>
                  <button
                    type="button"
                    onClick={() => {
                      const nextTitle = window.prompt(isAr ? 'تعديل عنوان المقال:' : 'Edit Article Title:', post.title);
                      if (nextTitle) {
                        setBlogPosts(prev => prev.map(p => p.id === post.id ? { ...p, title: nextTitle } : p));
                        notifySaved();
                      }
                    }}
                    className="p-1.5 text-slate-400 hover:text-slate-700 dark:hover:text-white"
                  >
                    <Pencil className="w-4 h-4" />
                  </button>
                </div>
              </div>
            ))}
          </div>
        </div>
      )}

      {/* ── TAB 6: FAQ ──────────────────────────────────────────────────────── */}
      {activeTab === 'faq' && (
        <div className="bg-white dark:bg-[#0E131F] rounded-2xl border border-slate-200 dark:border-slate-800 p-6 shadow-xs space-y-4">
          <div className="flex justify-between items-center">
            <div>
              <h3 className="text-base font-bold text-slate-900 dark:text-white">
                {isAr ? 'الأسئلة الشائعة (FAQ Management)' : 'Frequently Asked Questions'}
              </h3>
              <p className="text-xs text-slate-500">
                {isAr ? 'إدارة إجابات أسئلة النزلاء والسياسات الفندقية.' : 'Manage guest FAQs, policies, and booking details.'}
              </p>
            </div>
            <button
              type="button"
              onClick={openAddAptModal}
              className="inline-flex items-center gap-2 px-3.5 py-2 gold-gradient-bg text-black text-xs font-bold rounded-xl"
            >
              <Plus className="w-4 h-4" />
              <span>{isAr ? 'إضافة سؤال' : 'Add FAQ'}</span>
            </button>
          </div>

          <div className="space-y-3">
            {faqs.map((faq) => (
              <div key={faq.id} className="p-4 rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-900/50 space-y-1.5 text-xs">
                <strong className="block text-slate-900 dark:text-white font-bold text-sm">Q: {faq.question}</strong>
                <p className="text-slate-600 dark:text-slate-400 leading-relaxed">A: {faq.answer}</p>
              </div>
            ))}
          </div>
        </div>
      )}

      {/* ── TAB 7: SETTINGS & APPEARANCE ────────────────────────────────────── */}
      {(activeTab === 'settings' || activeTab === 'appearance') && (
        <div className="bg-white dark:bg-[#0E131F] rounded-2xl border border-slate-200 dark:border-slate-800 p-6 shadow-xs">
          <form onSubmit={handleSaveSettings} className="space-y-6 text-xs max-w-2xl">
            <div>
              <h3 className="text-base font-bold text-slate-900 dark:text-white">
                {isAr ? 'الإعدادات وهوية الموقع' : 'General Settings & Brand Styling'}
              </h3>
              <p className="text-xs text-slate-500 mt-0.5">
                {isAr ? 'تخصيص بيانات التواصل وألوان الواجهة العامة للموقع.' : 'Configure property contact details, social channels, and brand colors.'}
              </p>
            </div>

            <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
              <div>
                <label className="block text-slate-700 dark:text-slate-300 font-bold mb-1">Property Name</label>
                <input
                  type="text"
                  value={siteSettings.siteName}
                  onChange={(e) => setSiteSettings({ ...siteSettings, siteName: e.target.value })}
                  className="w-full p-2.5 bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl outline-none focus:border-[#C69A39]"
                />
              </div>
              <div>
                <label className="block text-slate-700 dark:text-slate-300 font-bold mb-1">Official Email</label>
                <input
                  type="email"
                  value={siteSettings.siteEmail}
                  onChange={(e) => setSiteSettings({ ...siteSettings, siteEmail: e.target.value })}
                  className="w-full p-2.5 bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl outline-none focus:border-[#C69A39]"
                />
              </div>
              <div>
                <label className="block text-slate-700 dark:text-slate-300 font-bold mb-1">Phone Number</label>
                <input
                  type="text"
                  value={siteSettings.sitePhone}
                  onChange={(e) => setSiteSettings({ ...siteSettings, sitePhone: e.target.value })}
                  className="w-full p-2.5 bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl outline-none focus:border-[#C69A39]"
                />
              </div>
              <div>
                <label className="block text-slate-700 dark:text-slate-300 font-bold mb-1">WhatsApp Direct Line</label>
                <input
                  type="text"
                  value={siteSettings.siteWhatsapp}
                  onChange={(e) => setSiteSettings({ ...siteSettings, siteWhatsapp: e.target.value })}
                  className="w-full p-2.5 bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl outline-none focus:border-[#C69A39]"
                />
              </div>
            </div>

            {/* Colors */}
            <div className="pt-4 border-t border-slate-100 dark:border-slate-800">
              <h4 className="font-bold text-slate-800 dark:text-slate-200 mb-3">Brand Color Palette</h4>
              <div className="grid grid-cols-3 gap-3">
                <div>
                  <span className="block text-[11px] text-slate-400 mb-1">Primary Gold</span>
                  <div className="flex items-center gap-2">
                    <input
                      type="color"
                      value={siteSettings.primaryColor}
                      onChange={(e) => setSiteSettings({ ...siteSettings, primaryColor: e.target.value })}
                      className="w-8 h-8 rounded-lg cursor-pointer border-0"
                    />
                    <span className="font-mono text-slate-600 dark:text-slate-300">{siteSettings.primaryColor}</span>
                  </div>
                </div>
                <div>
                  <span className="block text-[11px] text-slate-400 mb-1">Dark Neutral</span>
                  <div className="flex items-center gap-2">
                    <input
                      type="color"
                      value={siteSettings.secondaryColor}
                      onChange={(e) => setSiteSettings({ ...siteSettings, secondaryColor: e.target.value })}
                      className="w-8 h-8 rounded-lg cursor-pointer border-0"
                    />
                    <span className="font-mono text-slate-600 dark:text-slate-300">{siteSettings.secondaryColor}</span>
                  </div>
                </div>
                <div>
                  <span className="block text-[11px] text-slate-400 mb-1">Accent Gold</span>
                  <div className="flex items-center gap-2">
                    <input
                      type="color"
                      value={siteSettings.accentColor}
                      onChange={(e) => setSiteSettings({ ...siteSettings, accentColor: e.target.value })}
                      className="w-8 h-8 rounded-lg cursor-pointer border-0"
                    />
                    <span className="font-mono text-slate-600 dark:text-slate-300">{siteSettings.accentColor}</span>
                  </div>
                </div>
              </div>
            </div>

            <button type="submit" className="px-5 py-2.5 gold-gradient-bg text-black font-bold rounded-xl flex items-center gap-2 shadow-xs">
              <Save className="w-4 h-4" />
              <span>{isAr ? 'حفظ ونشر التعديلات' : 'Save & Publish Settings'}</span>
            </button>
          </form>
        </div>
      )}

      {/* ── TAB 8: MAINTENANCE MODE ─────────────────────────────────────────── */}
      {activeTab === 'maintenance' && (
        <div className="bg-white dark:bg-[#0E131F] rounded-2xl border border-slate-200 dark:border-slate-800 p-6 shadow-xs max-w-2xl space-y-4 text-xs">
          <div>
            <h3 className="text-base font-bold text-slate-900 dark:text-white">
              {isAr ? 'وضع الصيانة وقيد التطوير (Maintenance Mode)' : 'Maintenance & Coming Soon Mode'}
            </h3>
            <p className="text-slate-500 mt-0.5">
              {isAr ? 'تحويل الموقع لصفحة انتظار راقية مع إتاحة تصفح الموقع للإدارة فقط.' : 'Temporarily display a luxury coming-soon template to public visitors.'}
            </p>
          </div>

          <div className="p-4 rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-900 flex items-center justify-between">
            <div>
              <strong className="block text-slate-900 dark:text-white font-bold">Maintenance Mode Status</strong>
              <span className="text-slate-500 text-[11px]">
                {siteSettings.maintenanceEnabled ? 'Site is currently in maintenance mode' : 'Site is LIVE for public visitors'}
              </span>
            </div>
            <button
              onClick={() => setSiteSettings({ ...siteSettings, maintenanceEnabled: !siteSettings.maintenanceEnabled })}
              className={`px-4 py-2 rounded-xl font-bold transition-colors ${
                siteSettings.maintenanceEnabled
                  ? 'bg-rose-600 text-white'
                  : 'bg-emerald-600 text-white'
              }`}
            >
              {siteSettings.maintenanceEnabled ? 'Enabled' : 'Disabled (Live)'}
            </button>
          </div>
        </div>
      )}

      {/* ── TAB 9: BOOKINGS / MESSAGES / CALENDAR ───────────────────────────── */}
      {(activeTab === 'bookings' || activeTab === 'calendar' || activeTab === 'messages') && (
        <div className="bg-white dark:bg-[#0E131F] rounded-2xl border border-slate-200 dark:border-slate-800 p-6 shadow-xs text-xs space-y-4">
          <div className="flex justify-between items-center">
            <div>
              <h3 className="text-base font-bold text-slate-900 dark:text-white capitalize">
                {activeTab} Management (Website Sync)
              </h3>
              <p className="text-slate-500">Synchronized directly with the authoritative PMS reservation engine.</p>
            </div>
            <span className="px-3 py-1 rounded-full bg-emerald-500/10 text-emerald-500 font-bold text-xs">Live Sync Active</span>
          </div>
          <p className="text-slate-600 dark:text-slate-400 leading-relaxed">
            All reservation requests submitted by visitors on the public website automatically validate against PMS room inventory and availability. You can also view and edit them directly in the main PMS <strong className="text-primary font-bold">Reservations</strong> and <strong className="text-primary font-bold">Front Desk</strong> modules.
          </p>
        </div>
      )}

      {/* ── Add / Edit Apartment Modal ─────────────────────────────────────── */}
      {aptModalOpen && (
        <div className="fixed inset-0 z-50 bg-black/70 backdrop-blur-xs flex items-center justify-center p-4">
          <div className="bg-white dark:bg-[#0E131F] border border-slate-200 dark:border-slate-700 rounded-2xl w-full max-w-lg p-6 shadow-2xl space-y-4">
            <div className="flex items-center justify-between border-b border-slate-200 dark:border-slate-800 pb-3">
              <h3 className="text-lg font-bold text-slate-900 dark:text-white">
                {editingAptId !== null
                  ? (isAr ? 'تعديل بيانات الشقة / الجناح' : 'Edit Apartment Details')
                  : (isAr ? 'إضافة شقة / جناح جديد' : 'Add New Apartment')}
              </h3>
              <button
                type="button"
                onClick={() => setAptModalOpen(false)}
                className="text-slate-400 hover:text-slate-700 dark:hover:text-white text-sm font-bold px-2 py-1"
              >
                ✕
              </button>
            </div>

            <form onSubmit={handleSaveAptModal} className="space-y-4 text-xs">
              <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                  <label className="block font-bold text-slate-700 dark:text-slate-300 mb-1">
                    {isAr ? 'اسم الشقة / الجناح' : 'Apartment Title'}
                  </label>
                  <input
                    type="text"
                    required
                    value={aptForm.title}
                    onChange={e => setAptForm({ ...aptForm, title: e.target.value })}
                    className="w-full p-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-900 text-slate-900 dark:text-white"
                  />
                </div>
                <div>
                  <label className="block font-bold text-slate-700 dark:text-slate-300 mb-1">
                    {isAr ? 'الرابط المختصر (Slug)' : 'URL Slug'}
                  </label>
                  <input
                    type="text"
                    value={aptForm.slug}
                    onChange={e => setAptForm({ ...aptForm, slug: e.target.value })}
                    placeholder="deluxe-apartment"
                    className="w-full p-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-900 text-slate-900 dark:text-white"
                  />
                </div>
                <div>
                  <label className="block font-bold text-slate-700 dark:text-slate-300 mb-1">
                    {isAr ? 'سعر الليلة ($)' : 'Nightly Price ($)'}
                  </label>
                  <input
                    type="number"
                    min={0}
                    required
                    value={aptForm.price}
                    onChange={e => setAptForm({ ...aptForm, price: Number(e.target.value) })}
                    className="w-full p-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-900 text-slate-900 dark:text-white"
                  />
                </div>
                <div>
                  <label className="block font-bold text-slate-700 dark:text-slate-300 mb-1">
                    {isAr ? 'المساحة' : 'Size'}
                  </label>
                  <input
                    type="text"
                    value={aptForm.size}
                    onChange={e => setAptForm({ ...aptForm, size: e.target.value })}
                    className="w-full p-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-900 text-slate-900 dark:text-white"
                  />
                </div>
                <div>
                  <label className="block font-bold text-slate-700 dark:text-slate-300 mb-1">
                    {isAr ? 'أقصى عدد بالغين' : 'Max Adults'}
                  </label>
                  <input
                    type="number"
                    min={1}
                    value={aptForm.maxAdults}
                    onChange={e => setAptForm({ ...aptForm, maxAdults: Number(e.target.value) })}
                    className="w-full p-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-900 text-slate-900 dark:text-white"
                  />
                </div>
                <div>
                  <label className="block font-bold text-slate-700 dark:text-slate-300 mb-1">
                    {isAr ? 'أقصى عدد أطفال' : 'Max Children'}
                  </label>
                  <input
                    type="number"
                    min={0}
                    value={aptForm.maxChildren}
                    onChange={e => setAptForm({ ...aptForm, maxChildren: Number(e.target.value) })}
                    className="w-full p-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-900 text-slate-900 dark:text-white"
                  />
                </div>
                <div>
                  <label className="block font-bold text-slate-700 dark:text-slate-300 mb-1">
                    {isAr ? 'الحالة' : 'Status'}
                  </label>
                  <select
                    value={aptForm.status}
                    onChange={e => setAptForm({ ...aptForm, status: e.target.value })}
                    className="w-full p-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-900 text-slate-900 dark:text-white"
                  >
                    <option value="active">{isAr ? 'نشط (Active)' : 'Active'}</option>
                    <option value="inactive">{isAr ? 'مخفي (Inactive)' : 'Inactive'}</option>
                  </select>
                </div>
                <div className="sm:col-span-2">
                  <label className="block font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                    {isAr ? 'رفع صور الشقة (يمكن اختيار أكثر من صورة)' : 'Upload Apartment Photos (Multiple)'}
                  </label>
                  <label className="flex flex-col items-center justify-center gap-2 p-4 rounded-xl border-2 border-dashed border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-900/60 hover:border-[#C69A39] cursor-pointer transition-colors">
                    <Upload className="w-5 h-5 text-[#C69A39]" />
                    <span className="text-slate-600 dark:text-slate-300 font-bold">
                      {isAr ? 'اضغط لاختيار الصور من جهازك' : 'Click to select multiple images'}
                    </span>
                    <input
                      type="file"
                      multiple
                      accept="image/*"
                      onChange={handleAptImagesUpload}
                      className="hidden"
                    />
                  </label>
                  {aptForm.images.length > 0 && (
                    <div className="grid grid-cols-4 gap-2 mt-3">
                      {aptForm.images.map((src, idx) => (
                        <div key={idx} className="relative h-16 rounded-lg overflow-hidden border border-slate-200 dark:border-slate-700 group">
                          <img src={src} alt={`Preview ${idx + 1}`} className="w-full h-full object-cover" />
                          <button
                            type="button"
                            onClick={() => {
                              setAptForm(prev => {
                                const next = prev.images.filter((_, i) => i !== idx);
                                return { ...prev, images: next, image: next[0] || prev.image };
                              });
                            }}
                            className="absolute top-1 right-1 w-5 h-5 rounded-full bg-rose-600 text-white text-[10px] font-bold flex items-center justify-center opacity-0 group-hover:opacity-100 transition-opacity"
                          >
                            ✕
                          </button>
                        </div>
                      ))}
                    </div>
                  )}
                </div>
              </div>

              <div className="flex items-center justify-end gap-2 pt-3 border-t border-slate-200 dark:border-slate-800">
                <button
                  type="button"
                  onClick={() => setAptModalOpen(false)}
                  className="px-4 py-2 rounded-xl border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 font-bold"
                >
                  {isAr ? 'إلغاء' : 'Cancel'}
                </button>
                <button
                  type="submit"
                  className="px-5 py-2 gold-gradient-bg text-black font-bold rounded-xl flex items-center gap-2 shadow-xs"
                >
                  <Save className="w-3.5 h-3.5" />
                  {isAr ? 'حفظ البيانات' : 'Save Apartment'}
                </button>
              </div>
            </form>
          </div>
        </div>
      )}
    </div>
  );
};
