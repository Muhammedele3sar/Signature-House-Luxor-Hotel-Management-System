import React, { useState, useRef } from 'react';
import { useApp } from '../context/AppContext';
import { Room, FloorNumber } from '../types';
import {
  BedDouble, CheckCircle2, Wrench, Search, Sparkles,
  Plus, Trash2, Upload, ImagePlus, Users, Baby, X,
  ChevronLeft, ChevronRight, Images
} from 'lucide-react';

// ── Capacity badge helpers ──────────────────────────────────────────────────
const CapBadge: React.FC<{ icon: React.ReactNode; count: number; label: string }> = ({ icon, count, label }) =>
  count > 0 ? (
    <span className="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 text-[10px] font-semibold">
      {icon}
      {count} {label}
    </span>
  ) : null;

// ── Room type presets (matches the booking widget in the uploaded screenshot) ─
const ROOM_TYPE_PRESETS: Record<string, { maxAdults: number; maxChildren: number; maxInfants: number; baseRateEGP: number; baseRateUSD: number }> = {
  'Deluxe Apartment': { maxAdults: 2, maxChildren: 1, maxInfants: 1, baseRateEGP: 1200, baseRateUSD: 24 },
  'Family Apartment': { maxAdults: 4, maxChildren: 3, maxInfants: 1, baseRateEGP: 2200, baseRateUSD: 44 },
  'Nile View Apartment': { maxAdults: 3, maxChildren: 2, maxInfants: 1, baseRateEGP: 1900, baseRateUSD: 38 },
  'Superior Studio': { maxAdults: 2, maxChildren: 0, maxInfants: 0, baseRateEGP: 850, baseRateUSD: 17 },
  'Executive Apartment': { maxAdults: 4, maxChildren: 2, maxInfants: 1, baseRateEGP: 2100, baseRateUSD: 42 },
  'Comfort Suite': { maxAdults: 2, maxChildren: 2, maxInfants: 1, baseRateEGP: 1800, baseRateUSD: 36 },
};

const ROOM_TYPES = Object.keys(ROOM_TYPE_PRESETS);

const FLOOR_OPTIONS: { id: FloorNumber; label: string }[] = [
  { id: 1, label: '1st Floor (Ground)' },
  { id: 2, label: '2nd Floor' },
  { id: 3, label: '3rd Floor' },
];

// ── Blank form for add/edit ───────────────────────────────────────────────
const blankForm = (): Omit<Room, 'id'> => ({
  roomNumber: '',
  floor: 1,
  floorLabel: '1st Floor (Ground)',
  type: 'Deluxe Apartment',
  beds: '160 cm (Double)',
  baseRateEGP: 1200,
  baseRateUSD: 24,
  maxAdults: 2,
  maxChildren: 1,
  maxInfants: 1,
  operationalStatus: 'clean',
  isBlocked: false,
  image: '',
  images: [],
});

export const RoomsPage: React.FC = () => {
  const { rooms, updateRoom, addRoom, deleteRoom, t } = useApp();
  const [selectedFloor, setSelectedFloor] = useState<number | 'ALL'>('ALL');
  const [searchQuery, setSearchQuery] = useState('');

  // Active slide index for each room card preview: { [roomId]: index }
  const [activePhotoIdx, setActivePhotoIdx] = useState<Record<string, number>>({});

  // Modal state: null = closed, 'edit' or 'add'
  const [modalMode, setModalMode] = useState<'add' | 'edit' | null>(null);
  const [editingRoom, setEditingRoom] = useState<Room | null>(null);
  const [formData, setFormData] = useState<Omit<Room, 'id'>>(blankForm());
  const [deletingRoomId, setDeletingRoomId] = useState<string | null>(null);

  const fileInputRef = useRef<HTMLInputElement>(null);

  // ── Filtering ─────────────────────────────────────────────────────────────
  const filteredRooms = rooms.filter(room => {
    const matchesFloor = selectedFloor === 'ALL' || room.floor === selectedFloor;
    const matchesSearch =
      room.roomNumber.includes(searchQuery) ||
      room.type.toLowerCase().includes(searchQuery.toLowerCase());
    return matchesFloor && matchesSearch;
  });

  // ── Handlers ──────────────────────────────────────────────────────────────
  const handleStatusChange = (room: Room, newStatus: Room['operationalStatus']) => {
    updateRoom({ ...room, operationalStatus: newStatus });
  };

  const openAddModal = () => {
    setFormData(blankForm());
    setEditingRoom(null);
    setModalMode('add');
  };

  const openEditModal = (room: Room) => {
    const allImages = room.images && room.images.length > 0
      ? room.images
      : (room.image ? [room.image] : []);
    setFormData({
      ...room,
      image: allImages[0] || '',
      images: allImages,
    });
    setEditingRoom(room);
    setModalMode('edit');
  };

  const closeModal = () => {
    setModalMode(null);
    setEditingRoom(null);
  };

  // Apply type preset auto-fill
  const handleTypeChange = (type: string) => {
    const preset = ROOM_TYPE_PRESETS[type];
    if (preset) {
      setFormData(prev => ({ ...prev, type, ...preset }));
    } else {
      setFormData(prev => ({ ...prev, type }));
    }
  };

  // Floor change → update label
  const handleFloorChange = (floor: FloorNumber) => {
    const floorLabel = FLOOR_OPTIONS.find(f => f.id === floor)?.label || '';
    setFormData(prev => ({ ...prev, floor, floorLabel }));
  };

  // Multiple image files upload in Modal → convert to base64 data URLs
  const handleMultipleImagesUpload = (e: React.ChangeEvent<HTMLInputElement>) => {
    const files = e.target.files;
    if (!files || files.length === 0) return;

    Array.from(files).forEach((file) => {
      const reader = new FileReader();
      reader.onload = (ev) => {
        const url = ev.target?.result as string;
        if (!url) return;
        setFormData(prev => {
          const currentList = prev.images || (prev.image ? [prev.image] : []);
          const updated = [...currentList, url];
          return {
            ...prev,
            image: updated[0] || '',
            images: updated,
          };
        });
      };
      reader.readAsDataURL(file);
    });
    if (e.target) e.target.value = '';
  };

  const removeImageAt = (indexToRemove: number) => {
    setFormData(prev => {
      const currentList = prev.images || (prev.image ? [prev.image] : []);
      const updated = currentList.filter((_, idx) => idx !== indexToRemove);
      return {
        ...prev,
        image: updated[0] || '',
        images: updated,
      };
    });
  };

  // Upload multiple images directly on a room card
  const handleQuickMultipleUpload = (room: Room, e: React.ChangeEvent<HTMLInputElement>) => {
    const files = e.target.files;
    if (!files || files.length === 0) return;

    const currentList = room.images && room.images.length > 0
      ? [...room.images]
      : (room.image ? [room.image] : []);

    let loadedCount = 0;
    Array.from(files).forEach(file => {
      const reader = new FileReader();
      reader.onload = (ev) => {
        const url = ev.target?.result as string;
        if (url) currentList.push(url);
        loadedCount++;
        if (loadedCount === files.length) {
          updateRoom({
            ...room,
            image: currentList[0] || '',
            images: currentList,
          });
        }
      };
      reader.readAsDataURL(file);
    });
    if (e.target) e.target.value = '';
  };

  const handleSave = (e: React.FormEvent) => {
    e.preventDefault();
    if (!formData.roomNumber.trim()) return;

    const allImages = formData.images && formData.images.length > 0
      ? formData.images
      : (formData.image ? [formData.image] : []);

    const payload = {
      ...formData,
      image: allImages[0] || '',
      images: allImages,
    };

    if (modalMode === 'edit' && editingRoom) {
      updateRoom({ ...payload, id: editingRoom.id });
    } else if (modalMode === 'add') {
      addRoom(payload);
    }
    closeModal();
  };

  const handleDelete = (id: string) => {
    deleteRoom(id);
    setDeletingRoomId(null);
  };

  return (
    <div className="space-y-6">
      {/* Header & Controls */}
      <div className="bg-white dark:bg-[#0E131F] rounded-2xl border border-slate-200 dark:border-slate-800 p-6 shadow-xs flex flex-col md:flex-row justify-between items-start md:items-center gap-4 transition-colors">
        <div>
          <div className="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-bold uppercase tracking-wider bg-[#C69A39]/15 text-[#A47B25] dark:text-[#DFB75A] border border-[#C69A39]/30 mb-2">
            <Sparkles className="w-3 h-3 text-[#C69A39]" />
            <span>{t.verifiedUnitsBadge}</span>
          </div>
          <h2 className="text-2xl font-bold text-slate-900 dark:text-white tracking-tight">
            {t.roomsTitle}
          </h2>
          <p className="text-xs text-slate-500 dark:text-slate-400 mt-1">
            {t.roomsSubtitle} — {rooms.length} units total
          </p>
        </div>

        <div className="flex flex-wrap items-center gap-3 w-full md:w-auto">
          {/* Search */}
          <div className="relative flex-1 md:w-56">
            <Search className="w-4 h-4 absolute left-3 top-2.5 text-slate-400 rtl:right-3 rtl:left-auto" />
            <input
              type="text"
              placeholder={t.searchRoomPlaceholder}
              value={searchQuery}
              onChange={(e) => setSearchQuery(e.target.value)}
              className="w-full text-xs pl-9 pr-3 rtl:pr-9 rtl:pl-3 py-2.5 bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-800 focus:border-[#C69A39] rounded-xl outline-none text-slate-900 dark:text-white placeholder-slate-400"
            />
          </div>

          {/* Floor selector */}
          <div className="flex items-center gap-1 bg-slate-100 dark:bg-slate-900 p-1 rounded-xl border border-slate-200 dark:border-slate-800 text-xs">
            {[
              { id: 'ALL' as const, label: t.allFloors },
              { id: 1 as const, label: t.floor1 },
              { id: 2 as const, label: t.floor2 },
              { id: 3 as const, label: t.floor3 },
            ].map(tab => (
              <button
                key={String(tab.id)}
                onClick={() => setSelectedFloor(tab.id)}
                className={`px-3 py-1.5 rounded-lg font-bold transition-all ${selectedFloor === tab.id
                  ? 'gold-gradient-bg text-black shadow-xs'
                  : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white'
                  }`}
              >
                {tab.label}
              </button>
            ))}
          </div>

          {/* Add Room */}
          <button
            onClick={openAddModal}
            className="inline-flex items-center gap-2 px-4 py-2.5 gold-gradient-bg text-black text-xs font-bold rounded-xl shadow-xs hover:opacity-90 transition-opacity"
          >
            <Plus className="w-4 h-4" />
            Add Room
          </button>
        </div>
      </div>

      {/* Room Grid */}
      <div className="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4">
        {filteredRooms.map((room) => {
          const isClean = room.operationalStatus === 'clean';
          const isDirty = room.operationalStatus === 'dirty';
          const isMaintenance = room.operationalStatus === 'maintenance' || room.isBlocked;

          // Consolidated images list
          const roomImages = room.images && room.images.length > 0
            ? room.images
            : (room.image ? [room.image] : []);

          const currentIdx = Math.min(activePhotoIdx[room.id] || 0, Math.max(0, roomImages.length - 1));
          const currentDisplayImage = roomImages[currentIdx] || '';

          return (
            <div
              key={room.id}
              className={`bg-white dark:bg-[#0E131F] rounded-2xl border shadow-xs flex flex-col justify-between overflow-hidden transition-all ${isMaintenance
                ? 'border-orange-300 dark:border-orange-500/40 bg-orange-50/40 dark:bg-orange-950/20'
                : isDirty
                  ? 'border-amber-300 dark:border-amber-500/40 bg-amber-50/40 dark:bg-amber-950/20'
                  : 'border-slate-200 dark:border-slate-800 hover:border-[#C69A39]/60'
                }`}
            >
              {/* Room Photo & Gallery Carousel */}
              <div className="relative h-44 w-full bg-slate-100 dark:bg-slate-900 overflow-hidden group">
                {currentDisplayImage ? (
                  <>
                    <img
                      src={currentDisplayImage}
                      alt={`Room ${room.roomNumber}`}
                      onError={(e) => { (e.target as HTMLImageElement).src = '/logo.jpg'; }}
                      className="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300"
                    />

                    {/* Multi-photo Navigation buttons if > 1 photo */}
                    {roomImages.length > 1 && (
                      <>
                        <button
                          type="button"
                          onClick={(e) => {
                            e.stopPropagation();
                            setActivePhotoIdx(prev => ({
                              ...prev,
                              [room.id]: (currentIdx - 1 + roomImages.length) % roomImages.length
                            }));
                          }}
                          className="absolute left-1.5 top-1/2 -translate-y-1/2 bg-black/60 hover:bg-black/80 text-white rounded-full p-1 opacity-0 group-hover:opacity-100 transition-opacity z-10"
                        >
                          <ChevronLeft className="w-3.5 h-3.5" />
                        </button>
                        <button
                          type="button"
                          onClick={(e) => {
                            e.stopPropagation();
                            setActivePhotoIdx(prev => ({
                              ...prev,
                              [room.id]: (currentIdx + 1) % roomImages.length
                            }));
                          }}
                          className="absolute right-1.5 top-1/2 -translate-y-1/2 bg-black/60 hover:bg-black/80 text-white rounded-full p-1 opacity-0 group-hover:opacity-100 transition-opacity z-10"
                        >
                          <ChevronRight className="w-3.5 h-3.5" />
                        </button>

                        {/* Photos count pill */}
                        <div className="absolute bottom-2 right-2 bg-black/60 backdrop-blur-xs text-white text-[10px] font-bold px-2 py-0.5 rounded-full flex items-center gap-1 z-10">
                          <Images className="w-3 h-3 text-[#C69A39]" />
                          <span>{currentIdx + 1}/{roomImages.length}</span>
                        </div>
                      </>
                    )}
                  </>
                ) : (
                  /* No-image placeholder with quick-upload */
                  <label className="flex flex-col items-center justify-center w-full h-full cursor-pointer hover:bg-slate-200 dark:hover:bg-slate-800 transition-colors">
                    <ImagePlus className="w-8 h-8 text-slate-400 mb-1" />
                    <span className="text-[10px] text-slate-400 font-semibold">Upload Photos</span>
                    <input
                      type="file"
                      accept="image/*"
                      multiple
                      className="hidden"
                      onChange={(e) => handleQuickMultipleUpload(room, e)}
                    />
                  </label>
                )}

                <div className="absolute inset-0 bg-gradient-to-t from-black/70 via-black/20 to-transparent pointer-events-none" />
                <div className="absolute top-3 left-3 rtl:left-auto rtl:right-3 flex items-center gap-1.5 z-10">
                  <span className="text-xl font-black text-white drop-shadow-md">
                    {room.roomNumber}
                  </span>
                  <span className="text-[10px] px-2 py-0.5 rounded-md bg-black/50 backdrop-blur-xs text-white font-bold border border-white/20">
                    {room.floorLabel.split(' ')[0]}
                  </span>
                </div>
                <div className="absolute top-3 right-3 rtl:right-auto rtl:left-3 z-10">
                  <span className={`text-[10px] font-bold px-2.5 py-0.5 rounded-full uppercase tracking-wider backdrop-blur-xs ${isClean
                    ? 'bg-emerald-500/80 text-white'
                    : isDirty
                      ? 'bg-amber-500/80 text-white'
                      : 'bg-rose-500/80 text-white'
                    }`}>
                    {room.operationalStatus}
                  </span>
                </div>
              </div>

              <div className="p-4 flex-1 flex flex-col justify-between gap-2">
                <div>
                  {/* Type */}
                  <div className="text-xs font-bold text-slate-800 dark:text-slate-200 mb-1">{room.type}</div>
                  <div className="text-xs text-slate-500 dark:text-slate-400 mb-2 flex items-center gap-1.5">
                    <BedDouble className="w-3.5 h-3.5 text-[#C69A39]" />
                    <span>{room.beds}</span>
                  </div>

                  {/* Capacity badges */}
                  <div className="flex flex-wrap gap-1 mb-2">
                    <CapBadge icon={<Users className="w-2.5 h-2.5" />} count={room.maxAdults} label="Adults" />
                    <CapBadge icon={<Users className="w-2.5 h-2.5" />} count={room.maxChildren} label="Children" />
                    <CapBadge icon={<Baby className="w-2.5 h-2.5" />} count={room.maxInfants} label="Infants" />
                  </div>

                  {/* Rate */}
                  <div className="text-xs text-slate-500 dark:text-slate-400 pb-2 border-b border-slate-100 dark:border-slate-800 flex justify-between items-center">
                    <span>{t.baseRateLabel}</span>
                    <span className="font-extrabold text-[#A47B25] dark:text-[#E5C378] text-sm">
                      {room.baseRateEGP} {t.currencyEGP}
                      {room.baseRateUSD ? <span className="text-slate-400 font-normal ml-1">/ ${room.baseRateUSD}</span> : null}
                    </span>
                  </div>
                </div>

                {/* Actions */}
                <div className="flex items-center justify-between gap-2 pt-1">
                  <div className="flex items-center gap-2">
                    <button
                      onClick={() => openEditModal(room)}
                      className="text-xs font-bold text-[#A47B25] dark:text-[#E5C378] hover:underline transition-colors"
                    >
                      {t.edit}
                    </button>
                    <button
                      onClick={() => setDeletingRoomId(room.id)}
                      className="text-xs font-bold text-rose-500 hover:underline transition-colors"
                    >
                      Delete
                    </button>
                  </div>
                  <div className="flex items-center gap-1.5">
                    <button
                      onClick={() => handleStatusChange(room, 'clean')}
                      title={t.markCleanTitle}
                      className={`p-2 rounded-lg border text-xs transition-colors ${isClean
                        ? 'bg-emerald-600 text-white border-emerald-500'
                        : 'bg-slate-100 dark:bg-slate-800 text-slate-500 dark:text-slate-400 border-slate-200 dark:border-slate-700 hover:bg-slate-200 dark:hover:bg-slate-700'
                        }`}
                    >
                      <CheckCircle2 className="w-3.5 h-3.5" />
                    </button>
                    <button
                      onClick={() => handleStatusChange(room, 'maintenance')}
                      title={t.markMaintenanceTitle}
                      className={`p-2 rounded-lg border text-xs transition-colors ${isMaintenance
                        ? 'bg-orange-600 text-white border-orange-500'
                        : 'bg-slate-100 dark:bg-slate-800 text-slate-500 dark:text-slate-400 border-slate-200 dark:border-slate-700 hover:bg-slate-200 dark:hover:bg-slate-700'
                        }`}
                    >
                      <Wrench className="w-3.5 h-3.5" />
                    </button>
                  </div>
                </div>
              </div>
            </div>
          );
        })}
      </div>

      {/* ── Add / Edit Room Modal ──────────────────────────────────────────── */}
      {modalMode && (
        <div className="fixed inset-0 bg-black/60 backdrop-blur-xs flex items-center justify-center p-4 z-50 overflow-y-auto">
          <div className="bg-white dark:bg-[#0E131F] rounded-2xl border border-slate-200 dark:border-slate-800 max-w-lg w-full p-6 shadow-2xl transition-colors my-4">
            <div className="flex items-center justify-between mb-5">
              <h3 className="text-lg font-bold text-slate-900 dark:text-white">
                {modalMode === 'add' ? '➕ Add New Room' : `✏️ Edit Room ${editingRoom?.roomNumber}`}
              </h3>
              <button onClick={closeModal} className="p-1.5 rounded-lg hover:bg-slate-100 dark:hover:bg-slate-800 text-slate-500">
                <X className="w-4 h-4" />
              </button>
            </div>

            <form onSubmit={handleSave} className="space-y-4 text-xs">
              {/* Row: Room Number + Floor */}
              <div className="grid grid-cols-2 gap-3">
                <div>
                  <label className="block text-slate-700 dark:text-slate-300 font-bold mb-1">Room Number *</label>
                  <input
                    type="text"
                    value={formData.roomNumber}
                    onChange={(e) => setFormData(prev => ({ ...prev, roomNumber: e.target.value }))}
                    placeholder="e.g. 101"
                    className="w-full p-2.5 bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl text-slate-900 dark:text-white outline-none focus:border-[#C69A39]"
                    required
                  />
                </div>
                <div>
                  <label className="block text-slate-700 dark:text-slate-300 font-bold mb-1">Floor</label>
                  <select
                    value={formData.floor}
                    onChange={(e) => handleFloorChange(Number(e.target.value) as FloorNumber)}
                    className="w-full p-2.5 bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl text-slate-900 dark:text-white outline-none focus:border-[#C69A39]"
                  >
                    {FLOOR_OPTIONS.map(f => (
                      <option key={f.id} value={f.id}>{f.label}</option>
                    ))}
                  </select>
                </div>
              </div>

              {/* Room Type (preset auto-fill) */}
              <div>
                <label className="block text-slate-700 dark:text-slate-300 font-bold mb-1">Room Type</label>
                <select
                  value={formData.type}
                  onChange={(e) => handleTypeChange(e.target.value)}
                  className="w-full p-2.5 bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl text-slate-900 dark:text-white outline-none focus:border-[#C69A39]"
                >
                  {ROOM_TYPES.map(t => <option key={t}>{t}</option>)}
                  <option value="__custom__">Custom…</option>
                </select>
                {formData.type === '__custom__' && (
                  <input
                    type="text"
                    placeholder="Custom type name"
                    onChange={(e) => setFormData(prev => ({ ...prev, type: e.target.value }))}
                    className="w-full mt-2 p-2.5 bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl text-slate-900 dark:text-white outline-none focus:border-[#C69A39]"
                  />
                )}
              </div>

              {/* Bed Config */}
              <div>
                <label className="block text-slate-700 dark:text-slate-300 font-bold mb-1">Bed Configuration</label>
                <input
                  type="text"
                  value={formData.beds}
                  onChange={(e) => setFormData(prev => ({ ...prev, beds: e.target.value }))}
                  className="w-full p-2.5 bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl text-slate-900 dark:text-white outline-none focus:border-[#C69A39]"
                />
              </div>

              {/* Rates */}
              <div className="grid grid-cols-2 gap-3">
                <div>
                  <label className="block text-slate-700 dark:text-slate-300 font-bold mb-1">Rate (EGP / night)</label>
                  <input
                    type="number"
                    min={0}
                    value={formData.baseRateEGP}
                    onChange={(e) => setFormData(prev => ({ ...prev, baseRateEGP: Number(e.target.value) }))}
                    className="w-full p-2.5 bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl text-slate-900 dark:text-white outline-none focus:border-[#C69A39]"
                  />
                </div>
                <div>
                  <label className="block text-slate-700 dark:text-slate-300 font-bold mb-1">Rate (USD / night)</label>
                  <input
                    type="number"
                    min={0}
                    value={formData.baseRateUSD || 0}
                    onChange={(e) => setFormData(prev => ({ ...prev, baseRateUSD: Number(e.target.value) }))}
                    className="w-full p-2.5 bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl text-slate-900 dark:text-white outline-none focus:border-[#C69A39]"
                  />
                </div>
              </div>

              {/* Capacity */}
              <div>
                <label className="block text-slate-700 dark:text-slate-300 font-bold mb-2">Capacity</label>
                <div className="grid grid-cols-3 gap-2">
                  {[
                    { key: 'maxAdults', label: 'Max Adults' },
                    { key: 'maxChildren', label: 'Max Children' },
                    { key: 'maxInfants', label: 'Max Infants' },
                  ].map(({ key, label }) => (
                    <div key={key}>
                      <span className="block text-[10px] text-slate-500 dark:text-slate-400 mb-1">{label}</span>
                      <input
                        type="number"
                        min={0}
                        max={10}
                        value={(formData as any)[key]}
                        onChange={(e) => setFormData(prev => ({ ...prev, [key]: Number(e.target.value) }))}
                        className="w-full p-2 bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl text-slate-900 dark:text-white outline-none focus:border-[#C69A39] text-center"
                      />
                    </div>
                  ))}
                </div>
              </div>

              {/* Multiple Images Upload & Gallery */}
              <div>
                <div className="flex items-center justify-between mb-2">
                  <label className="block text-slate-700 dark:text-slate-300 font-bold">
                    Room Photos Gallery ({(formData.images || []).length} photos)
                  </label>
                  <span className="text-[10px] text-slate-400">Can select multiple photos at once</span>
                </div>

                {/* Previews grid */}
                {(formData.images && formData.images.length > 0) ? (
                  <div className="grid grid-cols-3 gap-2 mb-3">
                    {formData.images.map((imgUrl, idx) => (
                      <div key={idx} className="relative rounded-xl overflow-hidden h-24 bg-slate-100 dark:bg-slate-900 border border-slate-200 dark:border-slate-800 group">
                        <img src={imgUrl} alt={`photo-${idx}`} className="w-full h-full object-cover" />
                        <button
                          type="button"
                          onClick={() => removeImageAt(idx)}
                          className="absolute top-1 right-1 bg-black/70 hover:bg-rose-600 text-white rounded-full p-1 transition-colors"
                          title="Remove photo"
                        >
                          <X className="w-3 h-3" />
                        </button>
                        {idx === 0 && (
                          <span className="absolute bottom-1 left-1 bg-[#C69A39] text-black text-[9px] font-black px-1.5 py-0.5 rounded shadow">
                            Main
                          </span>
                        )}
                      </div>
                    ))}
                  </div>
                ) : null}

                <label className="flex items-center justify-center gap-2 cursor-pointer w-full px-4 py-3 border-2 border-dashed border-slate-300 dark:border-slate-700 rounded-xl hover:border-[#C69A39] transition-colors">
                  <Upload className="w-4 h-4 text-slate-400" />
                  <span className="text-slate-500 dark:text-slate-400 font-medium">
                    + Upload multiple room photos (JPG / PNG)
                  </span>
                  <input
                    ref={fileInputRef}
                    type="file"
                    accept="image/*"
                    multiple
                    className="hidden"
                    onChange={handleMultipleImagesUpload}
                  />
                </label>
              </div>

              {/* Footer buttons */}
              <div className="flex justify-end gap-2.5 pt-3 border-t border-slate-100 dark:border-slate-800">
                <button
                  type="button"
                  onClick={closeModal}
                  className="px-4 py-2 font-bold text-slate-500 hover:text-slate-800 dark:hover:text-white rounded-xl transition-colors"
                >
                  {t.cancel}
                </button>
                <button
                  type="submit"
                  className="px-5 py-2 font-bold text-black gold-gradient-bg rounded-xl shadow-xs hover:opacity-95"
                >
                  {modalMode === 'add' ? 'Add Room' : t.saveChanges}
                </button>
              </div>
            </form>
          </div>
        </div>
      )}

      {/* ── Delete Confirmation ───────────────────────────────────────────── */}
      {deletingRoomId && (
        <div className="fixed inset-0 bg-black/60 backdrop-blur-xs flex items-center justify-center p-4 z-50">
          <div className="bg-white dark:bg-[#0E131F] rounded-2xl border border-rose-300 dark:border-rose-700 max-w-sm w-full p-6 shadow-2xl">
            <div className="flex items-center gap-3 mb-4">
              <div className="p-2 bg-rose-100 dark:bg-rose-900/40 rounded-xl">
                <Trash2 className="w-5 h-5 text-rose-500" />
              </div>
              <div>
                <h3 className="font-bold text-slate-900 dark:text-white text-sm">Delete Room</h3>
                <p className="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                  This action cannot be undone.
                </p>
              </div>
            </div>
            <div className="flex justify-end gap-2.5">
              <button
                onClick={() => setDeletingRoomId(null)}
                className="px-4 py-2 text-xs font-bold text-slate-500 hover:text-slate-800 dark:hover:text-white rounded-xl transition-colors"
              >
                Cancel
              </button>
              <button
                onClick={() => handleDelete(deletingRoomId)}
                className="px-5 py-2 text-xs font-bold bg-rose-600 hover:bg-rose-700 text-white rounded-xl transition-colors"
              >
                Delete
              </button>
            </div>
          </div>
        </div>
      )}
    </div>
  );
};
