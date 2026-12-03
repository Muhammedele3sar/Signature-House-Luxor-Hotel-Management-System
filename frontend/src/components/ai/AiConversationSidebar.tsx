import React, { useState } from 'react';
import { useApp } from '../../context/AppContext';
import { useAi } from '../../context/AiContext';
import { Plus, Trash2, MessageSquare, Search, ChevronLeft, ChevronRight } from 'lucide-react';

interface AiConversationSidebarProps {
  collapsed: boolean;
  onToggle: () => void;
}

export const AiConversationSidebar: React.FC<AiConversationSidebarProps> = ({ collapsed, onToggle }) => {
  const { language } = useApp();
  const { conversations, activeConversationId, createConversation, selectConversation, deleteConversation, isTyping } = useAi();
  const [search, setSearch] = useState('');
  const [confirmDelete, setConfirmDelete] = useState<string | null>(null);
  const isAr = language === 'ar';

  const filtered = conversations.filter(c =>
    c.title.toLowerCase().includes(search.toLowerCase())
  );

  const handleNew = async () => {
    if (isTyping) return;
    await createConversation();
  };

  const handleDelete = async (id: string, e: React.MouseEvent) => {
    e.stopPropagation();
    if (confirmDelete === id) {
      await deleteConversation(id);
      setConfirmDelete(null);
    } else {
      setConfirmDelete(id);
      setTimeout(() => setConfirmDelete(null), 3000);
    }
  };

  const formatTime = (iso: string) => {
    try {
      const d = new Date(iso);
      const now = new Date();
      const diff = now.getTime() - d.getTime();
      if (diff < 60000) return isAr ? 'الآن' : 'Now';
      if (diff < 3600000) return `${Math.floor(diff / 60000)}${isAr ? ' د' : 'm'}`;
      if (diff < 86400000) return `${Math.floor(diff / 3600000)}${isAr ? ' س' : 'h'}`;
      return d.toLocaleDateString(isAr ? 'ar-EG' : 'en-GB', { month: 'short', day: 'numeric' });
    } catch { return ''; }
  };

  if (collapsed) {
    return (
      <div className="w-12 h-full flex flex-col items-center py-4 gap-3 border-r border-border bg-surface-secondary/40">
        <button
          onClick={onToggle}
          className="p-2 rounded-xl text-muted-foreground hover:text-foreground hover:bg-surface-secondary transition-colors"
          title={isAr ? 'فتح المحادثات' : 'Open conversations'}
        >
          <ChevronRight className="w-4 h-4" />
        </button>
        <button
          onClick={handleNew}
          className="p-2 rounded-xl text-primary hover:bg-primary/10 transition-colors"
          title={isAr ? 'محادثة جديدة' : 'New conversation'}
        >
          <Plus className="w-4 h-4" />
        </button>
      </div>
    );
  }

  return (
    <div className="w-72 h-full flex flex-col border-r border-border bg-surface-secondary/30 shrink-0">
      {/* Header */}
      <div className="p-3 border-b border-border flex items-center justify-between gap-2">
        <span className="text-xs font-bold text-foreground flex items-center gap-1.5">
          <MessageSquare className="w-3.5 h-3.5 text-primary" />
          {isAr ? 'المحادثات' : 'Conversations'}
        </span>
        <div className="flex items-center gap-1">
          <button
            onClick={handleNew}
            disabled={isTyping}
            className="p-1.5 rounded-lg text-primary hover:bg-primary/10 transition-colors disabled:opacity-50"
            title={isAr ? 'محادثة جديدة' : 'New conversation'}
          >
            <Plus className="w-4 h-4" />
          </button>
          <button
            onClick={onToggle}
            className="p-1.5 rounded-lg text-muted-foreground hover:text-foreground hover:bg-surface-secondary transition-colors"
            title={isAr ? 'إخفاء' : 'Collapse'}
          >
            <ChevronLeft className="w-4 h-4" />
          </button>
        </div>
      </div>

      {/* Search */}
      <div className="p-2 border-b border-border">
        <div className="relative">
          <Search className="w-3.5 h-3.5 absolute left-2.5 rtl:left-auto rtl:right-2.5 top-1/2 -translate-y-1/2 text-muted-foreground" />
          <input
            type="search"
            value={search}
            onChange={e => setSearch(e.target.value)}
            placeholder={isAr ? 'بحث في المحادثات…' : 'Search conversations…'}
            className="w-full h-8 pl-8 rtl:pl-3 rtl:pr-8 text-xs rounded-lg bg-surface-secondary border border-border focus:border-primary outline-none text-foreground placeholder:text-muted-foreground"
          />
        </div>
      </div>

      {/* List */}
      <div className="flex-1 overflow-y-auto p-2 space-y-1">
        {filtered.length === 0 ? (
          <div className="text-center py-8 text-xs text-muted-foreground">
            {isAr ? 'لا توجد محادثات بعد' : 'No conversations yet'}
          </div>
        ) : (
          filtered.map(conv => (
            <button
              key={conv.id}
              onClick={() => selectConversation(conv.id)}
              className={`w-full text-start px-3 py-2.5 rounded-xl text-xs transition-all group relative ${
                activeConversationId === conv.id
                  ? 'bg-primary/10 border border-primary/20 text-foreground'
                  : 'text-muted-foreground hover:text-foreground hover:bg-surface-secondary'
              }`}
            >
              <div className="flex items-start justify-between gap-1">
                <span className="font-semibold truncate flex-1 leading-tight">
                  {conv.title || (isAr ? 'محادثة جديدة' : 'New Conversation')}
                </span>
                <div className="flex items-center gap-1 shrink-0">
                  <span className="text-[10px] text-muted-foreground">{formatTime(conv.updated_at)}</span>
                  <button
                    onClick={e => handleDelete(conv.id, e)}
                    className={`p-0.5 rounded opacity-0 group-hover:opacity-100 transition-opacity ${
                      confirmDelete === conv.id ? 'text-danger opacity-100' : 'text-muted-foreground hover:text-danger'
                    }`}
                    title={confirmDelete === conv.id ? (isAr ? 'تأكيد الحذف' : 'Confirm delete') : (isAr ? 'حذف' : 'Delete')}
                  >
                    <Trash2 className="w-3 h-3" />
                  </button>
                </div>
              </div>
              {conv.message_count > 0 && (
                <div className="text-[10px] text-muted-foreground mt-0.5">
                  {conv.message_count} {isAr ? 'رسائل' : 'messages'}
                </div>
              )}
            </button>
          ))
        )}
      </div>
    </div>
  );
};
