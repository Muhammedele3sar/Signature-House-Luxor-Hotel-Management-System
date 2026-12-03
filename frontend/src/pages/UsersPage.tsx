import React, { useState } from 'react';
import { useApp } from '../context/AppContext';
import { ModuleKey, User, UserRole } from '../types';
import { ALL_MODULE_KEYS, DEFAULT_ROLE_PERMISSIONS, SYSTEM_MODULES } from '../data/permissions';
import { UserPlus, Search, Lock, SlidersHorizontal, Check, Shield, Pencil, Trash2 } from 'lucide-react';

export const UsersPage: React.FC = () => {
  const { users, currentUser, addUser, updateUser, deleteUser, updateUserPermissions, toggleUserActive, language } = useApp();
  const [search, setSearch] = useState('');
  const [showUserModal, setShowUserModal] = useState(false);
  const [editingUserId, setEditingUserId] = useState<string | null>(null);
  const [editingPermissionsUser, setEditingPermissionsUser] = useState<User | null>(null);
  const [deletingUser, setDeletingUser] = useState<User | null>(null);
  const [draftPermissions, setDraftPermissions] = useState<ModuleKey[]>([]);

  const [formData, setFormData] = useState<{
    name: string;
    email: string;
    password: string;
    role: UserRole;
    permissions: ModuleKey[];
  }>({
    name: '',
    email: '',
    password: '',
    role: 'RECEPTIONIST',
    permissions: DEFAULT_ROLE_PERMISSIONS.RECEPTIONIST,
  });

  const filteredUsers = users.filter(u =>
    u.name.toLowerCase().includes(search.toLowerCase()) ||
    u.email.toLowerCase().includes(search.toLowerCase())
  );

  const sections = Array.from(
    new Set(SYSTEM_MODULES.map(m => (language === 'ar' ? m.sectionAr : m.sectionEn)))
  ).map(sectionTitle => ({
    title: sectionTitle,
    modules: SYSTEM_MODULES.filter(m => (language === 'ar' ? m.sectionAr : m.sectionEn) === sectionTitle),
  }));

  const togglePermissionInList = (list: ModuleKey[], key: ModuleKey): ModuleKey[] => {
    return list.includes(key) ? list.filter(k => k !== key) : [...list, key];
  };

  const openCreateModal = () => {
    setEditingUserId(null);
    setFormData({
      name: '',
      email: '',
      password: '',
      role: 'RECEPTIONIST',
      permissions: DEFAULT_ROLE_PERMISSIONS.RECEPTIONIST,
    });
    setShowUserModal(true);
  };

  const openEditUserModal = (user: User) => {
    setEditingUserId(user.id);
    setFormData({
      name: user.name,
      email: user.email,
      password: user.password || '',
      role: user.role,
      permissions: [...user.permissions],
    });
    setShowUserModal(true);
  };

  const handleSaveUser = (e: React.FormEvent) => {
    e.preventDefault();
    if (editingUserId) {
      updateUser(editingUserId, {
        name: formData.name,
        email: formData.email,
        password: formData.password || 'password123',
        role: formData.role,
        permissions: formData.permissions,
      });
    } else {
      addUser({
        name: formData.name,
        email: formData.email,
        password: formData.password || 'password123',
        role: formData.role,
        permissions: formData.permissions,
        isActive: true,
        lastLogin: language === 'ar' ? 'لم يسجل دخول بعد' : 'Never logged in',
      });
    }
    setShowUserModal(false);
  };

  const openPermissionsEditor = (user: User) => {
    setEditingPermissionsUser(user);
    setDraftPermissions([...user.permissions]);
  };

  const handleSavePermissions = () => {
    if (!editingPermissionsUser) return;
    updateUserPermissions(editingPermissionsUser.id, draftPermissions);
    setEditingPermissionsUser(null);
  };

  return (
    <div className="space-y-6">
      {/* Top Header */}
      <div className="pms-card p-6 flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
        <div>
          <h2 className="text-xl font-bold text-foreground tracking-tight">
            {language === 'ar' ? 'إدارة الموظفين وصلاحيات الموديولات' : 'Staff Management & Module Permissions'}
          </h2>
          <p className="text-xs text-muted-foreground mt-1">
            {language === 'ar'
              ? 'إضافة، تعديل، وحذف الموظفين وتحديد الموديولات التي يراها كل موظف.'
              : 'Add, edit, or remove staff accounts and choose which modules each employee can access.'}
          </p>
        </div>

        <button
          type="button"
          onClick={openCreateModal}
          className="pms-btn-primary flex items-center gap-2 px-4 py-2.5 text-xs"
        >
          <UserPlus className="w-4 h-4" />
          <span>{language === 'ar' ? 'إضافة موظف جديد' : 'Add New Employee'}</span>
        </button>
      </div>

      {/* Search & Stats Bar */}
      <div className="pms-card p-4 flex items-center justify-between gap-4">
        <div className="relative flex-1 max-w-sm">
          <Search className="w-4 h-4 absolute left-3 top-2.5 text-muted-foreground rtl:right-3 rtl:left-auto" />
          <input
            type="text"
            placeholder={language === 'ar' ? 'بحث بالاسم أو البريد...' : 'Search staff by name or email...'}
            value={search}
            onChange={(e) => setSearch(e.target.value)}
            className="pms-input text-xs pl-9 pr-3 rtl:pr-9 rtl:pl-3 py-2"
          />
        </div>

        <div className="text-xs font-bold text-muted-foreground tabular-nums">
          <span>{users.length} {language === 'ar' ? 'موظفين مسجلين' : 'Staff Accounts'}</span>
        </div>
      </div>

      {/* Users Table */}
      <div className="pms-card overflow-hidden">
        <div className="overflow-x-auto">
          <table className="w-full text-xs text-left rtl:text-right">
            <thead className="bg-surface-secondary border-b border-border text-foreground font-bold">
              <tr>
                <th className="py-3 px-4">{language === 'ar' ? 'الموظف' : 'Employee'}</th>
                <th className="py-3 px-4">{language === 'ar' ? 'البريد الإلكتروني' : 'Login Email'}</th>
                <th className="py-3 px-4">{language === 'ar' ? 'الدور الوظيفي' : 'Role'}</th>
                <th className="py-3 px-4">{language === 'ar' ? 'الموديولات المتاحة' : 'Allowed Modules'}</th>
                <th className="py-3 px-4">{language === 'ar' ? 'الحالة' : 'Status'}</th>
                <th className="py-3 px-4 text-center">{language === 'ar' ? 'الإجراءات' : 'Actions'}</th>
              </tr>
            </thead>
            <tbody className="divide-y divide-border/70">
              {filteredUsers.map(u => {
                const isSelf = currentUser?.id === u.id;
                return (
                  <tr key={u.id} className="hover:bg-surface-secondary/50 transition-colors">
                    <td className="py-3.5 px-4 font-bold text-foreground">
                      <div className="flex items-center gap-2.5">
                        <div className="w-8 h-8 rounded-full bg-primary/15 text-primary border border-primary/30 flex items-center justify-center font-bold text-xs shrink-0">
                          {u.name[0]}
                        </div>
                        <span>{u.name}</span>
                      </div>
                    </td>
                    <td className="py-3.5 px-4 font-mono text-muted-foreground">{u.email}</td>
                    <td className="py-3.5 px-4">
                      <span className={`px-2.5 py-0.5 rounded-full text-[11px] font-bold ${
                        u.role === 'ADMIN' ? 'bg-purple-100 dark:bg-purple-950/40 text-purple-800 dark:text-purple-300 border border-purple-200 dark:border-purple-800' :
                        u.role === 'MANAGER' ? 'bg-blue-100 dark:bg-blue-950/40 text-blue-800 dark:text-blue-300 border border-blue-200 dark:border-blue-800' :
                        'bg-amber-100 dark:bg-amber-950/40 text-amber-800 dark:text-amber-300 border border-amber-200 dark:border-amber-800'
                      }`}>
                        {u.role}
                      </span>
                    </td>
                    <td className="py-3.5 px-4">
                      <span className="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-lg bg-surface-secondary border border-border font-bold text-foreground tabular-nums">
                        <Shield className="w-3 h-3 text-primary" />
                        {u.permissions.length} / {ALL_MODULE_KEYS.length}
                      </span>
                    </td>
                    <td className="py-3.5 px-4">
                      <button
                        type="button"
                        onClick={() => toggleUserActive(u.id)}
                        className={`inline-flex items-center gap-1.5 font-bold px-2.5 py-1 rounded-full text-[11px] border transition-colors ${
                          u.isActive
                            ? 'bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-400 border-emerald-200 dark:border-emerald-800'
                            : 'bg-rose-50 dark:bg-rose-950/40 text-rose-700 dark:text-rose-400 border-rose-200 dark:border-rose-800'
                        }`}
                      >
                        <span className={`w-1.5 h-1.5 rounded-full ${u.isActive ? 'bg-emerald-500' : 'bg-rose-500'}`} />
                        {u.isActive ? (language === 'ar' ? 'نشط' : 'Active') : (language === 'ar' ? 'موقوف' : 'Disabled')}
                      </button>
                    </td>
                    <td className="py-3.5 px-4">
                      <div className="flex items-center justify-center gap-1.5">
                        <button
                          type="button"
                          onClick={() => openPermissionsEditor(u)}
                          className="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-xl bg-primary/15 hover:bg-primary/25 text-primary font-bold border border-primary/30 transition-colors"
                          title={language === 'ar' ? 'تحديد الموديولات' : 'Edit Modules'}
                        >
                          <SlidersHorizontal className="w-3.5 h-3.5" />
                          <span className="hidden sm:inline">{language === 'ar' ? 'الموديولات' : 'Modules'}</span>
                        </button>
                        <button
                          type="button"
                          onClick={() => openEditUserModal(u)}
                          className="p-1.5 rounded-lg text-muted-foreground hover:text-info hover:bg-info/10 transition-colors"
                          title={language === 'ar' ? 'تعديل الموظف' : 'Edit User'}
                        >
                          <Pencil className="w-4 h-4" />
                        </button>
                        <button
                          type="button"
                          disabled={isSelf}
                          onClick={() => setDeletingUser(u)}
                          className="p-1.5 rounded-lg text-muted-foreground hover:text-danger hover:bg-danger/10 transition-colors disabled:opacity-30 disabled:pointer-events-none"
                          title={isSelf ? (language === 'ar' ? 'لا يمكن حذف حسابك الحالي' : 'Cannot delete current user') : (language === 'ar' ? 'حذف الموظف' : 'Delete User')}
                        >
                          <Trash2 className="w-4 h-4" />
                        </button>
                      </div>
                    </td>
                  </tr>
                );
              })}
            </tbody>
          </table>
        </div>
      </div>

      {/* Edit User Module Permissions Modal */}
      {editingPermissionsUser && (
        <div className="fixed inset-0 bg-black/60 backdrop-blur-xs flex items-center justify-center p-4 z-50" role="dialog" aria-modal="true">
          <div className="pms-card max-w-2xl w-full p-6 shadow-2xl max-h-[90vh] flex flex-col">
            <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-4 border-b border-border">
              <div>
                <h3 className="text-base font-bold text-foreground flex items-center gap-2">
                  <Lock className="w-4 h-4 text-primary" />
                  <span>
                    {language === 'ar'
                      ? `صلاحيات الموديولات: ${editingPermissionsUser.name}`
                      : `Module Access: ${editingPermissionsUser.name}`}
                  </span>
                </h3>
                <p className="text-xs text-muted-foreground mt-0.5">
                  {language === 'ar'
                    ? 'اختر الموديولات التي تظهر للموظف في القائمة ويمكنه فتحها.'
                    : 'Toggle which modules this user can see in the sidebar and open.'}
                </p>
              </div>

              <div className="flex items-center gap-1.5 text-[11px] font-bold">
                <button
                  type="button"
                  onClick={() => setDraftPermissions([...ALL_MODULE_KEYS])}
                  className="px-2.5 py-1 rounded-lg bg-surface-secondary hover:bg-border text-foreground transition-colors"
                >
                  {language === 'ar' ? 'تحديد الكل' : 'Select All'}
                </button>
                <button
                  type="button"
                  onClick={() => setDraftPermissions([])}
                  className="px-2.5 py-1 rounded-lg bg-surface-secondary hover:bg-border text-muted-foreground transition-colors"
                >
                  {language === 'ar' ? 'إلغاء الكل' : 'Clear'}
                </button>
                <button
                  type="button"
                  onClick={() => setDraftPermissions([...DEFAULT_ROLE_PERMISSIONS[editingPermissionsUser.role]])}
                  className="px-2.5 py-1 rounded-lg bg-primary/15 text-primary hover:bg-primary/25 transition-colors"
                >
                  {language === 'ar' ? 'افتراضي الدور' : 'Role Default'}
                </button>
              </div>
            </div>

            <div className="flex-1 overflow-y-auto py-4 space-y-5">
              {sections.map(sec => (
                <div key={sec.title} className="space-y-2.5">
                  <div className="text-[11px] font-bold text-muted-foreground uppercase tracking-wider">
                    {sec.title}
                  </div>
                  <div className="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                    {sec.modules.map(mod => {
                      const enabled = draftPermissions.includes(mod.key);
                      return (
                        <button
                          key={mod.key}
                          type="button"
                          onClick={() => setDraftPermissions(prev => togglePermissionInList(prev, mod.key))}
                          aria-pressed={enabled}
                          className={`flex items-center justify-between p-3 rounded-xl border text-xs font-semibold transition-all text-start ${
                            enabled
                              ? 'bg-primary/10 border-primary/50 text-foreground'
                              : 'bg-surface-secondary/50 border-border text-muted-foreground hover:border-border/80'
                          }`}
                        >
                          <span>{language === 'ar' ? mod.labelAr : mod.labelEn}</span>
                          <span className={`w-5 h-5 rounded-md flex items-center justify-center border transition-colors ${
                            enabled
                              ? 'bg-primary border-primary text-[#0B0F17]'
                              : 'bg-card border-border text-transparent'
                          }`}>
                            <Check className="w-3.5 h-3.5" />
                          </span>
                        </button>
                      );
                    })}
                  </div>
                </div>
              ))}
            </div>

            <div className="flex items-center justify-between pt-4 border-t border-border text-xs">
              <span className="text-muted-foreground font-semibold tabular-nums">
                {language === 'ar'
                  ? `المحدد: ${draftPermissions.length} من ${ALL_MODULE_KEYS.length} موديول`
                  : `Selected: ${draftPermissions.length} of ${ALL_MODULE_KEYS.length} modules`}
              </span>
              <div className="flex items-center gap-2">
                <button
                  type="button"
                  onClick={() => setEditingPermissionsUser(null)}
                  className="px-4 py-2 font-bold text-muted-foreground hover:text-foreground rounded-xl"
                >
                  {language === 'ar' ? 'إلغاء' : 'Cancel'}
                </button>
                <button
                  type="button"
                  onClick={handleSavePermissions}
                  className="pms-btn-primary px-5 py-2"
                >
                  {language === 'ar' ? 'حفظ الصلاحيات' : 'Save Permissions'}
                </button>
              </div>
            </div>
          </div>
        </div>
      )}

      {/* Create / Edit User Modal */}
      {showUserModal && (
        <div className="fixed inset-0 bg-black/60 backdrop-blur-xs flex items-center justify-center p-4 z-50" role="dialog" aria-modal="true">
          <div className="pms-card max-w-xl w-full p-6 shadow-2xl max-h-[90vh] overflow-y-auto">
            <h3 className="text-base font-bold text-foreground mb-4 flex items-center gap-2">
              <UserPlus className="w-4 h-4 text-primary" />
              <span>
                {editingUserId
                  ? (language === 'ar' ? 'تعديل بيانات الموظف' : 'Edit Employee Account')
                  : (language === 'ar' ? 'تسجيل حساب موظف جديد وتحديد صلاحياته' : 'Register New Employee & Permissions')}
              </span>
            </h3>

            <form onSubmit={handleSaveUser} className="space-y-4 text-xs">
              <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                  <label className="block text-foreground font-bold mb-1">
                    {language === 'ar' ? 'الاسم الكامل *' : 'Employee Full Name *'}
                  </label>
                  <input
                    type="text"
                    required
                    placeholder="e.g. Mahmoud Ali"
                    value={formData.name}
                    onChange={(e) => setFormData({ ...formData, name: e.target.value })}
                    className="pms-input p-2.5"
                  />
                </div>

                <div>
                  <label className="block text-foreground font-bold mb-1">
                    {language === 'ar' ? 'البريد الإلكتروني (اسم الدخول) *' : 'Work Email (Username) *'}
                  </label>
                  <input
                    type="email"
                    required
                    placeholder="mahmoud@signatureluxor.com"
                    value={formData.email}
                    onChange={(e) => setFormData({ ...formData, email: e.target.value })}
                    className="pms-input p-2.5"
                  />
                </div>
              </div>

              <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                  <label className="block text-foreground font-bold mb-1">
                    {language === 'ar' ? 'كلمة المرور *' : 'Access Password *'}
                  </label>
                  <input
                    type="password"
                    required={!editingUserId}
                    placeholder="Enter strong password"
                    value={formData.password}
                    onChange={(e) => setFormData({ ...formData, password: e.target.value })}
                    className="pms-input p-2.5 font-mono"
                  />
                </div>

                <div>
                  <label className="block text-foreground font-bold mb-1">
                    {language === 'ar' ? 'الدور الوظيفي *' : 'System Role *'}
                  </label>
                  <select
                    value={formData.role}
                    onChange={(e) => {
                      const nextRole = e.target.value as UserRole;
                      setFormData({
                        ...formData,
                        role: nextRole,
                        permissions: [...DEFAULT_ROLE_PERMISSIONS[nextRole]],
                      });
                    }}
                    className="pms-input p-2.5 font-bold"
                  >
                    <option value="RECEPTIONIST">{language === 'ar' ? 'موظف استقبال' : 'Receptionist'}</option>
                    <option value="MANAGER">{language === 'ar' ? 'مدير عمليات' : 'Manager'}</option>
                    <option value="ADMIN">{language === 'ar' ? 'مدير نظام' : 'Administrator'}</option>
                  </select>
                </div>
              </div>

              {/* Module Permissions Picker */}
              <div className="pt-2 border-t border-border">
                <div className="flex items-center justify-between mb-2">
                  <span className="font-bold text-foreground">
                    {language === 'ar' ? 'الموديولات المسموح للموظف برؤيتها:' : 'Allowed Modules:'}
                  </span>
                  <span className="text-[11px] text-primary font-bold tabular-nums">
                    {formData.permissions.length} / {ALL_MODULE_KEYS.length}
                  </span>
                </div>
                <div className="grid grid-cols-2 sm:grid-cols-3 gap-2 max-h-48 overflow-y-auto p-1">
                  {SYSTEM_MODULES.map(mod => {
                    const enabled = formData.permissions.includes(mod.key);
                    return (
                      <button
                        key={mod.key}
                        type="button"
                        onClick={() =>
                          setFormData({
                            ...formData,
                            permissions: togglePermissionInList(formData.permissions, mod.key),
                          })
                        }
                        className={`flex items-center justify-between gap-2 px-2.5 py-2 rounded-xl border text-[11px] font-semibold transition-all text-start ${
                          enabled
                            ? 'bg-primary/10 border-primary/50 text-foreground'
                            : 'bg-surface-secondary/50 border-border text-muted-foreground'
                        }`}
                      >
                        <span className="truncate">{language === 'ar' ? mod.labelAr : mod.labelEn}</span>
                        <Check className={`w-3.5 h-3.5 shrink-0 ${enabled ? 'text-primary' : 'opacity-0'}`} />
                      </button>
                    );
                  })}
                </div>
              </div>

              <div className="flex justify-end gap-2 pt-4 border-t border-border">
                <button
                  type="button"
                  onClick={() => setShowUserModal(false)}
                  className="px-4 py-2 font-bold text-muted-foreground hover:text-foreground rounded-xl"
                >
                  {language === 'ar' ? 'إلغاء' : 'Cancel'}
                </button>
                <button
                  type="submit"
                  className="pms-btn-primary px-5 py-2"
                >
                  {editingUserId ? (language === 'ar' ? 'حفظ التعديلات' : 'Save Changes') : (language === 'ar' ? 'إنشاء الحساب' : 'Create Account')}
                </button>
              </div>
            </form>
          </div>
        </div>
      )}

      {/* Delete Confirmation Modal */}
      {deletingUser && (
        <div className="fixed inset-0 bg-black/60 backdrop-blur-xs flex items-center justify-center p-4 z-50" role="dialog" aria-modal="true">
          <div className="pms-card max-w-sm w-full p-6 shadow-2xl space-y-4">
            <h3 className="text-base font-bold text-foreground">
              {language === 'ar' ? 'تأكيد حذف الموظف' : 'Confirm Delete Staff'}
            </h3>
            <p className="text-xs text-muted-foreground">
              {language === 'ar'
                ? `هل أنت متأكد من حذف حساب ${deletingUser.name}؟`
                : `Are you sure you want to delete ${deletingUser.name}?`}
            </p>
            <div className="flex justify-end gap-2">
              <button type="button" onClick={() => setDeletingUser(null)} className="px-4 py-2 text-xs font-bold text-muted-foreground rounded-xl">
                {language === 'ar' ? 'إلغاء' : 'Cancel'}
              </button>
              <button
                type="button"
                onClick={() => {
                  deleteUser(deletingUser.id);
                  setDeletingUser(null);
                }}
                className="px-4 py-2 text-xs font-bold bg-danger text-white rounded-xl hover:opacity-90"
              >
                {language === 'ar' ? 'حذف' : 'Delete'}
              </button>
            </div>
          </div>
        </div>
      )}
    </div>
  );
};
