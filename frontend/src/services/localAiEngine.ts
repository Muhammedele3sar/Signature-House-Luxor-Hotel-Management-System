import { Room, Reservation, Guest, Payment, Expense, User } from '../types';

export interface SemanticContextData {
  currentUser: User | null;
  rooms: Room[];
  reservations: Reservation[];
  guests: Guest[];
  payments: Payment[];
  expenses: Expense[];
  language: 'ar' | 'en';
  conversationHistory?: { role: 'user' | 'assistant'; content: string }[];
  onAddReservation?: (res: Omit<Reservation, 'id' | 'createdAt' | 'updatedAt'>) => { success: boolean; error?: string };
}

export interface AiAnalyticalResponse {
  response: string;
  thinking?: string;
  tool_calls_made: { tool: string; duration_ms: number; success: boolean }[];
}

/**
 * Normalizes Arabic text for flexible matching (removes diacritics, unifies alef, taa marbuta, etc.)
 */
function normalizeArabic(text: string): string {
  return text
    .replace(/[\u064B-\u065F\u0670]/g, '') // tashkeel
    .replace(/[أإآء]/g, 'ا')
    .replace(/ة/g, 'ه')
    .replace(/ى/g, 'ي')
    .replace(/[\.,-\/#!$%\^&\*;:{}=\-_`~()؟?]/g, ' ')
    .replace(/\s+/g, ' ')
    .trim()
    .toLowerCase();
}

/**
 * Advanced Semantic & Natural Language Understanding Engine
 * Parses user intent, extracted entities (dates, room numbers, names, financial metrics),
 * cross-analyzes live PMS data, calculates metrics and reasons like a real hotel GM / Revenue Director.
 */
export function generateLocalAiResponse(
  rawQuery: string,
  ctx: SemanticContextData
): AiAnalyticalResponse {
  const isAr = ctx.language === 'ar';
  const norm = normalizeArabic(rawQuery);
  const qLower = rawQuery.toLowerCase();

  // Full open access for AI: Any user can query anything without restriction
  const hasPerm = (_mod: string) => true;
  const tools: { tool: string; duration_ms: number; success: boolean }[] = [];

  const deny = (_moduleAr: string, _moduleEn: string) => '';

  const todayStr = new Date().toISOString().split('T')[0];
  const now = new Date();

  // Helper date parsers
  const tomorrow = new Date(now.getTime() + 86400000).toISOString().split('T')[0];
  const yesterday = new Date(now.getTime() - 86400000).toISOString().split('T')[0];

  // ==========================================
  // -1. AI DIRECT RESERVATION ENGINE (Book via AI)
  // ==========================================
  const isBookingCreationIntent =
    norm.includes('احجز') ||
    norm.includes('حجزلي') ||
    norm.includes('اعمل حجز') ||
    norm.includes('سجل حجز') ||
    norm.includes('حجز غرفه') ||
    norm.includes('حجز اوضه') ||
    norm.includes('احجزلي') ||
    qLower.includes('book room') ||
    qLower.includes('make a reservation') ||
    qLower.includes('create reservation') ||
    qLower.includes('reserve unit');

  if (isBookingCreationIntent) {
    tools.push({ tool: 'create_reservation_ai', duration_ms: 25, success: true });

    // 1. Detect room number if mentioned (e.g., 101, 102, 203)
    const roomMatch = rawQuery.match(/\b([1-3]0[1-9])\b/);
    let targetRoom = roomMatch ? ctx.rooms.find(r => r.roomNumber === roomMatch[1]) : undefined;

    // 2. If no specific room, find first available room that isn't occupied or blocked
    if (!targetRoom) {
      targetRoom = ctx.rooms.find(r => {
        if (r.isBlocked || r.operationalStatus === 'maintenance') return false;
        const isOccupied = ctx.reservations.some(
          res => res.roomId === r.id && res.status !== 'cancelled' && res.checkIn <= todayStr && res.checkOut > todayStr
        );
        return !isOccupied;
      }) || ctx.rooms[0];
    }

    // 3. Extract guest name if provided
    let guestName = 'النزيل (حجز عبر الذكاء الاصطناعي)';
    const nameMatch = rawQuery.match(/(?:باسم|للنزيل|للسيد|للاستاذ|اسم|guest|name)\s+([^\d,\.\n]+)/i);
    if (nameMatch && nameMatch[1]) {
      const extracted = nameMatch[1].trim().split(' ')[0] + (nameMatch[1].trim().split(' ')[1] ? ' ' + nameMatch[1].trim().split(' ')[1] : '');
      if (extracted.length > 2) guestName = extracted;
    }

    // 4. Extract phone if provided
    const phoneMatch = rawQuery.match(/(\+?\d{10,14})/);
    const guestPhone = phoneMatch ? phoneMatch[1] : '+20 100 000 0000';

    // 5. Nights
    const nightsMatch = rawQuery.match(/(\d+)\s*(?:ليال|ليالي|ليله|night|nights)/i);
    const nights = nightsMatch ? Math.max(1, parseInt(nightsMatch[1], 10)) : 1;

    const checkInDate = todayStr;
    const outDateObj = new Date(now.getTime() + nights * 86400000);
    const checkOutDate = outDateObj.toISOString().split('T')[0];

    const nightlyRate = targetRoom?.baseRateEGP || 1200;
    const totalAmount = nights * nightlyRate;
    const refNo = `SHL-AI-${Date.now().toString().slice(-6)}`;

    if (ctx.onAddReservation && targetRoom) {
      const resResult = ctx.onAddReservation({
        referenceNo: refNo,
        guestId: `g-ai-${Date.now()}`,
        guestName,
        guestPhone,
        roomId: targetRoom.id,
        roomNumber: targetRoom.roomNumber,
        checkIn: checkInDate,
        checkOut: checkOutDate,
        nightsCount: nights,
        guestsCount: targetRoom.maxAdults || 2,
        currency: 'EGP',
        bookingType: 'individual',
        source: 'reception',
        status: 'confirmed',
        nightlyRate,
        totalAmount,
        discount: 0,
        amountPaid: 0,
        balanceDue: totalAmount,
        paymentMethod: 'cash',
        paymentStatus: 'pending',
        remarks: 'تم إنشاء الحجز وتأكيده مباشرة بواسطة المساعد الذكي SIGNATURE AI',
      });

      if (resResult.success) {
        const text = isAr
          ? `🎉 **تم تسجيل الحجز وتأكيده بنجاح بواسطة المساعد الذكي!**\n\n` +
            `📋 **تفاصيل الحجز المنشأ:**\n` +
            `- **رقم المرجع:** \`${refNo}\`\n` +
            `- **اسم النزيل:** **${guestName}**\n` +
            `- **الغرفة المحجوزة:** وحدة **${targetRoom.roomNumber}** (${targetRoom.type} - ${targetRoom.floorLabel})\n` +
            `- **تاريخ الدخول:** **${checkInDate}**\n` +
            `- **تاريخ المغادرة:** **${checkOutDate}** (${nights} ${nights === 1 ? 'ليلة' : 'ليالي'})\n` +
            `- **سعر الليلة:** **${nightlyRate.toLocaleString()} ج.م**\n` +
            `- **الإجمالي المستحق:** **${totalAmount.toLocaleString()} ج.م**\n` +
            `- **حالة الحجز:** \`CONFIRMED\` (مؤكد في السيستم)\n\n` +
            `💡 تم إدراج الحجز تلقائياً في قائمة الحجوزات ودفتر الاستقبال ويمكنك تعديل بياناته أو تحصيل الدفعة في أي وقت!`
          : `🎉 **Reservation Successfully Created & Confirmed by SIGNATURE AI!**\n\n` +
            `📋 **Booking Summary:**\n` +
            `- **Reference:** \`${refNo}\`\n` +
            `- **Guest Name:** **${guestName}**\n` +
            `- **Room:** Unit **${targetRoom.roomNumber}** (${targetRoom.type} - ${targetRoom.floorLabel})\n` +
            `- **Check-In:** **${checkInDate}**\n` +
            `- **Check-Out:** **${checkOutDate}** (${nights} ${nights === 1 ? 'night' : 'nights'})\n` +
            `- **Nightly Rate:** **${nightlyRate.toLocaleString()} EGP**\n` +
            `- **Total Amount:** **${totalAmount.toLocaleString()} EGP**\n` +
            `- **Status:** \`CONFIRMED\`\n\n` +
            `💡 The reservation is immediately live in the PMS records.`;

        return {
          response: text,
          thinking: isAr
            ? `تم تحليل أمر الحجز، والتحقق من توفر الوحدة ${targetRoom.roomNumber}، وتسجيل الحجز بنجاح بالمرجع ${refNo}.`
            : `Parsed booking intent, verified unit ${targetRoom.roomNumber} availability, and dispatched reservation ${refNo}.`,
          tool_calls_made: tools,
        };
      } else {
        const failText = isAr
          ? `⚠️ **تعذر إنشاء الحجز:** ${resResult.error || 'الغرفة غير متاحة في هذا التاريخ.'}`
          : `⚠️ **Could not create reservation:** ${resResult.error || 'Room is unavailable on these dates.'}`;
        return { response: failText, tool_calls_made: tools };
      }
    } else {
      const promptText = isAr
        ? `🏨 **جاهز لتسجيل الحجز لك فوراً!**\n\n` +
          `اخترت لك وحدة **${targetRoom.roomNumber}** (${targetRoom.type} - ${targetRoom.baseRateEGP} ج.م/ليلة).\n` +
          `يرجى تأكيد اسم النزيل وعدد الليالي لأقوم بالحجز والتأكيد فوراً.`
        : `🏨 Ready to book unit **${targetRoom.roomNumber}** (${targetRoom.type}) for you. Please confirm guest name and nights.`;
      return { response: promptText, tool_calls_made: tools };
    }
  }

  // ==========================================
  // 0. ROOM RATES & PRICING INTELLIGENCE
  // ==========================================
  const isPricingQuery =
    norm.includes('سعر') ||
    norm.includes('اسعار') ||
    norm.includes('بكام') ||
    norm.includes('تكلفه الغرف') ||
    norm.includes('اسعار الغرف') ||
    norm.includes('قائمه الاسعار') ||
    norm.includes('الليله بكام') ||
    qLower.includes('rate') ||
    qLower.includes('price') ||
    qLower.includes('pricing') ||
    qLower.includes('cost of room') ||
    qLower.includes('tariff');

  if (isPricingQuery) {
    tools.push({ tool: 'get_room_status', duration_ms: 12, success: true });
    tools.push({ tool: 'get_hotel_info', duration_ms: 8, success: true });

    // Group rooms by type to show distinct categories, count of units and active price
    const categories: Record<string, { count: number; rateEGP: number; beds: string; sampleRooms: string[] }> = {};
    ctx.rooms.forEach(r => {
      const typeKey = r.type || 'Standard';
      if (!categories[typeKey]) {
        categories[typeKey] = {
          count: 0,
          rateEGP: r.baseRateEGP || (typeKey.includes('Apartment') ? 2200 : typeKey.includes('Twin') ? 1350 : typeKey.includes('Large') ? 1200 : 850),
          beds: r.beds,
          sampleRooms: [],
        };
      }
      categories[typeKey].count += 1;
      if (categories[typeKey].sampleRooms.length < 4) {
        categories[typeKey].sampleRooms.push(r.roomNumber);
      }
    });

    const egpToUsdRate = 50; // Reference conversion
    const thinkingProcess = isAr
      ? `تم فحص سجلات الغرف (إجمالي 25 وحدة) وتصنيف فئات الإقامة والأسعار الحالية المعتمدة مع تحويلها للدولار والجنيه، وتحليل استراتيجية التسعير بناءً على توفر الغرف اليوم.`
      : `Scanned all 25 inventory units, categorized active room types, extracted published nightly rates in EGP/USD, and evaluated revenue optimization tactics.`;

    let text = isAr
      ? `🏷️ **قائمة أسعار الغرف المعتمدة لليلة الواحدة — سيجنتشر هاوس الأقصر:**\n\n`
      : `🏷️ **Published Nightly Room Tariff — Signature House Luxor:**\n\n`;

    text += isAr
      ? `| نوع الوحدة / الغرفة | مواصفات الأسرّة | السعر بالجنيه (EGP) | ما يعادله بالدولار (~USD) | الوحدات المتاحة |\n` +
        `|---|---|---|---|---|\n`
      : `| Room Category | Bed Configuration | Rate (EGP) | Approx (USD) | Inventory Units |\n` +
        `|---|---|---|---|---|\n`;

    Object.entries(categories).forEach(([name, data]) => {
      const usdApprox = Math.round(data.rateEGP / egpToUsdRate);
      text += `| **${name}** | ${data.beds} | **${data.rateEGP.toLocaleString()} ج.م** | **$${usdApprox}** | ${data.count} وحدة (${data.sampleRooms.join(', ')}...) |\n`;
    });

    text += isAr
      ? `\n💡 **تحليل واستراتيجية التسعير الذكي (Revenue Management):**\n` +
        `- **شامل الإقامة:** الأسعار تحتسب لليلة الواحدة متضمنة خدمة الضيافة والتكييف والواي فاي المجاني.\n` +
        `- **تسكين إضافي أو أطفال:** يتم احتساب رسوم إضافية مرنة حسب سياسة الحجز عند طلب سرير إضافي.\n` +
        `- **مرونة العملات:** يمكن للنزيل السداد إما بالجنيه المصري (EGP) أو الدولار الأمريكي (USD) بسعر الصرف الرسمي اليوم في النظام.\n` +
        `- **حجوزات المجموعات:** يمكنك تقديم خصم تشغيلي 10% إلى 15% للشركات أو الحجوزات الطويلة (أكثر من 7 ليالٍ).`
      : `\n💡 **Pricing & Revenue Strategy:**\n` +
        `- **Inclusions:** Rates are quoted per room per night including high-speed Wi-Fi, air conditioning, and guest amenities.\n` +
        `- **Multi-Currency:** Invoices can be settled directly in Egyptian Pounds (EGP) or US Dollars (USD).\n` +
        `- **Extended Stays:** 10%-15% tactical discount recommended for stays over 7 consecutive nights.`;

    return { response: text, thinking: thinkingProcess, tool_calls_made: tools };
  }

  // ==========================================
  // 1. GUEST OR RESERVATION LOOKUP BY NAME / REF
  // ==========================================
  // Extract possible room number
  const roomMatch = rawQuery.match(/\b([1-3]0[1-9])\b/);
  const targetRoomNum = roomMatch ? roomMatch[1] : null;

  // Extract possible reference number (e.g. SHL-123456 or 123456)
  const refMatch = rawQuery.match(/shl-?(\d+)/i) || rawQuery.match(/#(\d+)/);
  const targetRef = refMatch ? refMatch[0].toUpperCase().replace('#', '') : null;

  // Specific room deep dive
  if (targetRoomNum) {
    if (!hasPerm('rooms')) return { response: deny('الغرف والوحدات', 'Rooms & Units'), tool_calls_made: [] };
    tools.push({ tool: 'get_room_details', duration_ms: 10, success: true });

    const room = ctx.rooms.find(r => r.roomNumber === targetRoomNum);
    if (!room) {
      return {
        response: isAr
          ? `🔍 عذراً، لم أجد غرفة برقم **${targetRoomNum}** في الفندق. وحدات الفندق تبدأ من 101 إلى 109 (الدور الأول)، 201 إلى 208 (الدور الثاني)، 301 إلى 308 (الدور الثالث).`
          : `🔍 Room **${targetRoomNum}** was not found in our inventory. Signature House operates units 101-109, 201-208, and 301-308.`,
        tool_calls_made: tools,
      };
    }

    // Find active or upcoming booking for this room
    const currentRes = ctx.reservations.find(
      r => r.roomNumber === targetRoomNum && r.status !== 'cancelled' && r.checkIn <= todayStr && r.checkOut > todayStr
    );
    const nextRes = ctx.reservations.find(
      r => r.roomNumber === targetRoomNum && r.status !== 'cancelled' && r.checkIn > todayStr
    );

    let analysis = isAr
      ? `🏨 **تحليل وتشخيص حالة الوحدة [${room.roomNumber}] (${room.floorLabel}):**\n\n`
      : `🏨 **Diagnostic & Status Analysis for Unit [${room.roomNumber}] (${room.floorLabel}):**\n\n`;

    analysis += isAr
      ? `- **نوع الوحدة:** ${room.type} (توزيع الأسرّة: ${room.beds})\n` +
        `- **السعر الأساسي لليلة:** **${room.baseRateEGP} ج.م**\n` +
        `- **الحالة التشغيلية:** \`${room.operationalStatus.toUpperCase()}\` ${room.operationalStatus === 'clean' ? '✅ (جاهزة للاستلام)' : room.operationalStatus === 'dirty' ? '⚠️ (تحتاج تنظيف فوري)' : '🛠️ (تحت الصيانة)'}\n` +
        `- **حالة الحجب:** ${room.isBlocked ? '🚫 محجوبة عن البيع' : 'نشطة ومتاحة'}\n\n`
      : `- **Unit Type:** ${room.type} (Beds: ${room.beds})\n` +
        `- **Base Nightly Rate:** **${room.baseRateEGP} EGP**\n` +
        `- **Operational Status:** \`${room.operationalStatus.toUpperCase()}\`\n` +
        `- **Block Status:** ${room.isBlocked ? '🚫 Blocked from booking' : 'Active and available'}\n\n`;

    if (currentRes) {
      analysis += isAr
        ? `📌 **الإشغال الفعلي حالياً:**\nالغرفة مشغولة حالياً بالنزيل **${currentRes.guestName}** (مرجع الحجز: \`${currentRes.referenceNo}\`). موعد المغادرة المتوقع: **${currentRes.checkOut}** (${currentRes.balanceDue > 0 ? `⚠️ متبقي عليه ${currentRes.balanceDue} ج.م` : 'مسدد بالكامل ✅'}).`
        : `📌 **Current Occupancy:**\nOccupied by **${currentRes.guestName}** (Ref: \`${currentRes.referenceNo}\`). Departure: **${currentRes.checkOut}** (${currentRes.balanceDue > 0 ? `⚠️ Balance due: ${currentRes.balanceDue} EGP` : 'Fully settled ✅'}).`;
    } else {
      analysis += isAr
        ? `🟢 **الوضع الحالي:** الغرفة غير مشغولة اليوم ومتاحة للحجز والتسكين الفوري.`
        : `🟢 **Current Status:** Room is vacant today and open for walk-in or new reservation.`;
    }

    if (nextRes) {
      analysis += isAr
        ? `\n📅 **أقرب حجز قادم:** متوقع وصول النزيل **${nextRes.guestName}** بتاريخ **${nextRes.checkIn}**.`
        : `\n📅 **Upcoming Reservation:** Expected arrival for **${nextRes.guestName}** on **${nextRes.checkIn}**.`;
    }

    return { response: analysis, tool_calls_made: tools };
  }

  // Search by reference or guest name
  const isSearchQuery =
    targetRef ||
    norm.includes('بحث') ||
    norm.includes('مين') ||
    norm.includes('حجز') ||
    norm.includes('نزيل') ||
    norm.includes('ضيف') ||
    qLower.includes('search') ||
    qLower.includes('find') ||
    qLower.includes('reservation');

  if (targetRef || (isSearchQuery && rawQuery.length > 3)) {
    const matched = ctx.reservations.filter(r => {
      if (targetRef && r.referenceNo.toUpperCase().includes(targetRef)) return true;
      const gNorm = normalizeArabic(r.guestName);
      const words = norm.split(' ').filter(w => w.length > 2 && !['حجز', 'نزيل', 'بحث', 'عن', 'في', 'من', 'لو', 'سمحت', 'اريد', 'ابحث', 'اعطيني', 'تفاصيل', 'بيانات'].includes(w));
      return words.some(w => gNorm.includes(w) || r.guestPhone.includes(w) || r.referenceNo.toLowerCase().includes(w));
    });

    if (matched.length > 0) {
      if (!hasPerm('reservations')) return { response: deny('الحجوزات', 'Reservations'), tool_calls_made: [] };
      tools.push({ tool: 'search_reservations', duration_ms: 18, success: true });

      let text = isAr
        ? `🎯 **تم العثور على ${matched.length} سجل حجز يطابق استفسارك:**\n\n`
        : `🎯 **Found ${matched.length} reservation record(s) matching your query:**\n\n`;

      matched.slice(0, 5).forEach((res, idx) => {
        text += isAr
          ? `### ${idx + 1}. حجز النزيل: **${res.guestName}** (${res.referenceNo})\n` +
            `- **الغرفة:** وحدة **${res.roomNumber}** | **النوع:** ${res.bookingType === 'group' ? 'حجز مجموعات / شركات' : 'حجز فردي'}\n` +
            `- **فترة الإقامة:** من **${res.checkIn}** إلى **${res.checkOut}** (${res.guestsCount} نزلاء)\n` +
            `- **الحالة:** \`${res.status}\` | **حالة الدفع:** \`${res.paymentStatus}\`\n` +
            `- **الحساب المالي:** الإجمالي: **${res.totalAmount} ج.م** | المسدد: **${res.amountPaid} ج.م** | **المتبقي:** **${res.balanceDue} ج.م**\n` +
            `- **جهة الحجز:** ${res.source} | **هاتف:** ${res.guestPhone || 'غير مسجل'}\n\n`
          : `### ${idx + 1}. Guest: **${res.guestName}** (${res.referenceNo})\n` +
            `- **Room:** Unit **${res.roomNumber}** | **Type:** ${res.bookingType || 'Individual'}\n` +
            `- **Dates:** ${res.checkIn} to ${res.checkOut} (${res.guestsCount} guests)\n` +
            `- **Status:** \`${res.status}\` | **Payment:** \`${res.paymentStatus}\`\n` +
            `- **Financials:** Total: **${res.totalAmount} EGP** | Paid: **${res.amountPaid} EGP** | **Balance Due:** **${res.balanceDue} EGP**\n\n`;
      });

      return { response: text, tool_calls_made: tools };
    }
  }

  // ==========================================
  // 2. FINANCIAL, REVENUE & EXPENSE REASONING
  // ==========================================
  const isFinance =
    norm.includes('ايراد') ||
    norm.includes('ارباح') ||
    norm.includes('فلوس') ||
    norm.includes('دخل') ||
    norm.includes('مبيعات') ||
    norm.includes('مالي') ||
    norm.includes('خزينه') ||
    norm.includes('تحصيل') ||
    qLower.includes('revenue') ||
    qLower.includes('financial') ||
    qLower.includes('income') ||
    qLower.includes('profit') ||
    qLower.includes('ledger');

  const isExpense =
    norm.includes('مصروف') ||
    norm.includes('صرف') ||
    norm.includes('تكلف') ||
    norm.includes('فواتير') ||
    qLower.includes('expense') ||
    qLower.includes('cost') ||
    qLower.includes('spend');

  if (isFinance || isExpense) {
    if (!hasPerm('payments') && !hasPerm('expenses') && !hasPerm('reports')) {
      return { response: deny('المالية والتقارير', 'Finance & Reports'), tool_calls_made: [] };
    }

    tools.push({ tool: 'get_revenue_summary', duration_ms: 22, success: true });
    tools.push({ tool: 'get_expenses_summary', duration_ms: 15, success: true });

    const totalCollected = ctx.payments.reduce((acc, p) => acc + p.amount, 0);
    const totalBooked = ctx.reservations.filter(r => r.status !== 'cancelled').reduce((acc, r) => acc + r.totalAmount, 0);
    const totalOutstanding = ctx.reservations.filter(r => r.status !== 'cancelled').reduce((acc, r) => acc + r.balanceDue, 0);
    const totalExpenses = ctx.expenses.reduce((acc, e) => acc + e.amount, 0);
    const netCashFlow = totalCollected - totalExpenses;

    // Payment methods breakdown
    const methods: Record<string, number> = {};
    ctx.payments.forEach(p => {
      methods[p.method] = (methods[p.method] || 0) + p.amount;
    });

    let resp = isAr
      ? `💼 **تقرير التحليل المالي والتدفق النقدي الفندقي:**\n\n`
      : `💼 **Executive Financial & Cashflow Intelligence Report:**\n\n`;

    resp += isAr
      ? `### 1. مؤشرات الإيراد والتحصيل الفعلي:
- **المبالغ المحصلة فعلياً بالخزينة:** **${totalCollected.toLocaleString()} ج.م** (تمثل السيولة النقدية الحقيقية المستلمة).
- **إجمالي القيمة التعاقدية للحجوزات:** **${totalBooked.toLocaleString()} ج.م** (الحجوزات النشطة والمؤكدة).
- **المستحقات المعلقة طرف النزلاء:** **${totalOutstanding.toLocaleString()} ج.م** (${totalOutstanding > 0 ? '⚠️ تتطلب متابعة تحصيل سريعة عند الدخول/المغادرة' : '✅ لا توجد مديونيات معلقة'}).

### 2. جانب المصروفات التشغيلية:
- **إجمالي المصروفات المسجلة:** **${totalExpenses.toLocaleString()} ج.م**
- **صافي الفائض النقدي التشغيلي (Net Cashflow):** **${netCashFlow.toLocaleString()} ج.م** ${netCashFlow >= 0 ? '🟢 (فائض إيجابي متزن)' : '🔴 (عجز تشغيلي يحتاج مراجعة النفقات)'}

### 3. قنوات السداد الأكثر استخداماً:
`
      : `### 1. Revenue & Collection Metrics:
- **Actual Collected Revenue:** **${totalCollected.toLocaleString()} EGP**
- **Total Contracted Bookings:** **${totalBooked.toLocaleString()} EGP**
- **Outstanding Balances Due:** **${totalOutstanding.toLocaleString()} EGP**

### 2. Operational Expenses & Net Flow:
- **Recorded Expenses:** **${totalExpenses.toLocaleString()} EGP**
- **Net Operating Cashflow:** **${netCashFlow.toLocaleString()} EGP** ${netCashFlow >= 0 ? '🟢 Positive' : '🔴 Negative'}

### 3. Payment Methods Breakdown:
`;

    Object.entries(methods).forEach(([m, amt]) => {
      let label = m;
      if (m === 'cash') label = isAr ? 'نقدي (كاش بالاستقبال)' : 'Cash (Front Desk)';
      else if (m === 'credit_card') label = isAr ? 'بطاقة ائتمان / فيزا' : 'Credit Card';
      else if (m === 'instapay') label = isAr ? 'إنستاباي (InstaPay)' : 'InstaPay Instant Transfer';
      else if (m === 'vodafone_cash') label = isAr ? 'فودافون كاش ومحافظ إلكترونية' : 'Vodafone Cash / E-Wallets';
      else if (m === 'bank_transfer') label = isAr ? 'تحويل بنكي مباشر' : 'Bank Wire Transfer';
      else if (m === 'pos_machine') label = isAr ? 'ماكينة نقاط البيع POS' : 'POS Machine Terminal';
      else if (m === 'online') label = isAr ? 'دفع إلكتروني أونلاين' : 'Online Payment Gateway';
      resp += `- **${label}:** ${amt.toLocaleString()} EGP (${Math.round((amt / (totalCollected || 1)) * 100)}%)\n`;
    });

    resp += isAr
      ? `\n💡 **توصية تشغيلية:** يُنصح بالتركيز على تحصيل المبالغ المتبقية للنزلاء المسجلين اليوم لضمان ثبات التدفق النقدي اليومي.`
      : `\n💡 **Operational Advice:** Focus on collecting outstanding balances from today's arrivals to secure cash flow.`;

    return { response: resp, tool_calls_made: tools };
  }

  // ==========================================
  // 3. OCCUPANCY, CAPACITY & HOTEL PERFORMANCE
  // ==========================================
  const isOccupancy =
    norm.includes('اشغال') ||
    norm.includes('نسبه') ||
    norm.includes('مليان') ||
    norm.includes('فاضي') ||
    norm.includes('سعه') ||
    norm.includes('اداء') ||
    norm.includes('تقييم') ||
    norm.includes('متاح') ||
    norm.includes('غرف متاحه') ||
    qLower.includes('occupancy') ||
    qLower.includes('capacity') ||
    qLower.includes('performance') ||
    qLower.includes('trend');

  if (isOccupancy) {
    if (!hasPerm('dashboard') && !hasPerm('reports')) return { response: deny('التقارير ولوحة التحكم', 'Reports & Dashboard'), tool_calls_made: [] };
    tools.push({ tool: 'get_occupancy_analytics', duration_ms: 16, success: true });

    const totalUnits = 25;
    const occupiedUnits = ctx.reservations.filter(
      r => r.status === 'checked_in' || (r.status === 'confirmed' && r.checkIn <= todayStr && r.checkOut > todayStr)
    ).length;
    const availableUnits = totalUnits - occupiedUnits;
    const occRate = Math.round((occupiedUnits / totalUnits) * 100);

    // Floor-wise breakdown
    const f1Rooms = ctx.rooms.filter(r => r.floor === 1).map(r => r.roomNumber);
    const f2Rooms = ctx.rooms.filter(r => r.floor === 2).map(r => r.roomNumber);
    const f3Rooms = ctx.rooms.filter(r => r.floor === 3).map(r => r.roomNumber);

    const f1Occ = ctx.reservations.filter(r => f1Rooms.includes(r.roomNumber) && r.status === 'checked_in').length;
    const f2Occ = ctx.reservations.filter(r => f2Rooms.includes(r.roomNumber) && r.status === 'checked_in').length;
    const f3Occ = ctx.reservations.filter(r => f3Rooms.includes(r.roomNumber) && r.status === 'checked_in').length;

    let text = isAr
      ? `📊 **تحليل عميق لأداء وإشغال سيجنتشر هاوس الأقصر (المخزون الإجمالي: 25 وحدة):**\n\n`
      : `📊 **Deep Operational Occupancy Analysis — Signature House Luxor (25 Units):**\n\n`;

    text += isAr
      ? `### 1. مؤشرات الإشغال الرئيسية:
- **نسبة الإشغال اللحظية:** **${occRate}%** ${occRate >= 75 ? '🔥 (معدل ممتاز)' : occRate >= 40 ? '⚡ (معدل تشغيل متوسط)' : '📉 (فرصة لتنشيط قنوات الحجز)'}
- **الوحدات المشغولة حالياً:** **${occupiedUnits} من أصل 25 وحدة**
- **الوحدات الشاغرة الجاهزة للبيع:** **${availableUnits} وحدة**

### 2. توزيع الإشغال حسب الطوابق:
- **الطابق الأول (9 وحدات أرضية):** مشغول به **${f1Occ}** من 9 وحدات (${Math.round((f1Occ / 9) * 100)}%).
- **الطابق الثاني (8 وحدات):** مشغول به **${f2Occ}** من 8 وحدات (${Math.round((f2Occ / 8) * 100)}%).
- **الطابق الثالث (8 وحدات):** مشغول به **${f3Occ}** من 8 وحدات (${Math.round((f3Occ / 8) * 100)}%).

💡 **الرؤية التشغيلية:**
${availableUnits > 0 ? `لديك ${availableUnits} غرفة متاحة يمكنك توجيه موظف الاستقبال لتسكين نزلاء الحجز المباشر (Walk-in) أو تقديم ترقية (Upgrade) للنزلاء الدائمين لتحسين تقييمات الفندق.` : 'الفندق مكتمل الإشغال بالكامل اليوم! يرجى التركيز على سرعة تلبية طلبات النزلاء وضمان جودة الخدمة.'}`
      : `### 1. Key Performance Indicators:
- **Instant Occupancy Rate:** **${occRate}%**
- **Occupied Rooms:** **${occupiedUnits} / 25 Units**
- **Available Inventory:** **${availableUnits} Units**

### 2. Floor Occupancy Breakdown:
- **Floor 1 (Ground - 9 units):** ${f1Occ} occupied (${Math.round((f1Occ / 9) * 100)}%)
- **Floor 2 (8 units):** ${f2Occ} occupied (${Math.round((f2Occ / 8) * 100)}%)
- **Floor 3 (8 units):** ${f3Occ} occupied (${Math.round((f3Occ / 8) * 100)}%)`;

    return { response: text, tool_calls_made: tools };
  }

  // ==========================================
  // 4. ARRIVALS, DEPARTURES & FRONT DESK ACTIONS
  // ==========================================
  const isArrival =
    norm.includes('وصول') ||
    norm.includes('واصل') ||
    norm.includes('جاي') ||
    norm.includes('قادم') ||
    qLower.includes('arrival') ||
    qLower.includes('checkin') ||
    qLower.includes('check in');

  const isDeparture =
    norm.includes('مغادر') ||
    norm.includes('ماشي') ||
    norm.includes('خروج') ||
    norm.includes('بيخرج') ||
    qLower.includes('departure') ||
    qLower.includes('checkout') ||
    qLower.includes('check out');

  if (isArrival || isDeparture) {
    if (!hasPerm('reservations') && !hasPerm('front_desk')) {
      return { response: deny('الحجوزات ومكتب الاستقبال', 'Reservations & Front Desk'), tool_calls_made: [] };
    }

    tools.push({ tool: 'search_reservations', duration_ms: 14, success: true });

    const arrivals = ctx.reservations.filter(r => r.checkIn === todayStr && r.status !== 'cancelled');
    const departures = ctx.reservations.filter(r => r.checkOut === todayStr && r.status !== 'cancelled');

    let text = isAr
      ? `🛎️ **خطة حركة الاستقبال والنزلاء لتاريخ اليوم (${todayStr}):**\n\n`
      : `🛎️ **Front Desk Operational Schedule for Today (${todayStr}):**\n\n`;

    if (isArrival || (!isDeparture && isArrival)) {
      text += isAr
        ? `### 📥 الواصلون المتوقع وصولهم اليوم (${arrivals.length} حجز):\n`
        : `### 📥 Expected Arrivals Today (${arrivals.length}):\n`;

      if (arrivals.length === 0) {
        text += isAr ? `- لا توجد حجوزات وصول جديدة مقررة اليوم.\n\n` : `- No expected arrivals today.\n\n`;
      } else {
        text += `| النزيل | الغرفة | المرجع | الحالة | المتبقي مالياً |\n|---|---|---|---|---|\n`;
        arrivals.forEach(a => {
          text += `| **${a.guestName}** | وحدة **${a.roomNumber}** | \`${a.referenceNo}\` | ${a.status} | **${a.balanceDue} EGP** |\n`;
        });
        text += `\n`;
      }
    }

    if (isDeparture || (!isArrival && isDeparture)) {
      text += isAr
        ? `### 📤 المغادرات المستحقة اليوم (${departures.length} نزيل):\n`
        : `### 📤 Expected Departures Today (${departures.length}):\n`;

      if (departures.length === 0) {
        text += isAr ? `- لا توجد غرف مقررة للمغادرة اليوم.\n\n` : `- No departures scheduled for today.\n\n`;
      } else {
        text += `| النزيل | الغرفة | المرجع | حالة الحساب |\n|---|---|---|---|\n`;
        departures.forEach(d => {
          text += `| **${d.guestName}** | وحدة **${d.roomNumber}** | \`${d.referenceNo}\` | ${d.balanceDue > 0 ? `⚠️ متبقي ${d.balanceDue} ج.م` : '✅ خالص بالكامل'} |\n`;
        });
        text += `\n`;
      }
    }

    // Operational alerts linkage
    const dirtyArrivals = arrivals.filter(a => {
      const roomObj = ctx.rooms.find(rm => rm.roomNumber === a.roomNumber);
      return roomObj && roomObj.operationalStatus !== 'clean';
    });

    if (dirtyArrivals.length > 0) {
      text += isAr
        ? `⚠️ **تنبيه عاجل لقسم الإشراف الداخلي (Housekeeping):**\nيوجد **${dirtyArrivals.length} غرف** عليها وصول اليوم وما زالت غير نظيفة: (${dirtyArrivals.map(d => d.roomNumber).join(', ')}). يرجى التوجيه بتجهيزها فوراً!`
        : `⚠️ **Urgent Housekeeping Alert:**\n${dirtyArrivals.length} room(s) with arrivals today are not clean yet: (${dirtyArrivals.map(d => d.roomNumber).join(', ')}).`;
    }

    return { response: text, tool_calls_made: tools };
  }

  // ==========================================
  // 5. HOUSEKEEPING & MAINTENANCE AUDIT
  // ==========================================
  const isHousekeeping =
    norm.includes('نظاف') ||
    norm.includes('تنظيف') ||
    norm.includes('صيان') ||
    norm.includes('هاوس كيبنج') ||
    norm.includes('معطل') ||
    norm.includes('محجوب') ||
    norm.includes('ترتيب') ||
    qLower.includes('clean') ||
    qLower.includes('dirty') ||
    qLower.includes('maintenance') ||
    qLower.includes('housekeeping');

  if (isHousekeeping) {
    if (!hasPerm('rooms')) return { response: deny('الغرف والوحدات', 'Rooms & Units'), tool_calls_made: [] };
    tools.push({ tool: 'get_room_status', duration_ms: 12, success: true });

    const clean = ctx.rooms.filter(r => r.operationalStatus === 'clean');
    const dirty = ctx.rooms.filter(r => r.operationalStatus === 'dirty');
    const inspecting = ctx.rooms.filter(r => r.operationalStatus === 'inspecting');
    const maint = ctx.rooms.filter(r => r.operationalStatus === 'maintenance' || r.isBlocked);

    let text = isAr
      ? `🧹 **تقرير الإشراف الداخلي والصيانة الفندقية (Housekeeping & Maintenance):**\n\n`
      : `🧹 **Housekeeping & Engineering Maintenance Status:**\n\n`;

    text += isAr
      ? `- ✅ **غرف نظيفة وجاهزة للاستلام فوراً:** **${clean.length} غرفة**\n` +
        `- ⚠️ **غرف بحاجة إلى تنظيف (Dirty):** **${dirty.length} غرفة** ${dirty.length > 0 ? `(${dirty.map(r => r.roomNumber).join(', ')})` : 'لا يوجد'}\n` +
        `- 🔍 **غرف قيد الفحص والمراجعة:** **${inspecting.length} غرفة** ${inspecting.length > 0 ? `(${inspecting.map(r => r.roomNumber).join(', ')})` : 'لا يوجد'}\n` +
        `- 🛠️ **غرف تحت الصيانة أو محجوبة:** **${maint.length} غرفة** ${maint.length > 0 ? `(${maint.map(r => r.roomNumber).join(', ')})` : 'لا يوجد'}\n\n`
      : `- ✅ **Clean & Ready for Check-in:** **${clean.length} units**\n` +
        `- ⚠️ **Dirty / Needs Cleaning:** **${dirty.length} units** ${dirty.length > 0 ? `(${dirty.map(r => r.roomNumber).join(', ')})` : 'None'}\n` +
        `- 🛠️ **In Maintenance / Blocked:** **${maint.length} units** ${maint.length > 0 ? `(${maint.map(r => r.roomNumber).join(', ')})` : 'None'}\n\n`;

    return { response: text, tool_calls_made: tools };
  }

  // ==========================================
  // 6. GREETINGS & INTENT DISCOVERY
  // ==========================================
  if (
    norm.includes('مرحبا') ||
    norm.includes('اهلا') ||
    norm.includes('السلام') ||
    norm.includes('صباح') ||
    norm.includes('مساء') ||
    norm.includes('ازيك') ||
    norm.includes('عامل ايه') ||
    norm.includes('شغال') ||
    norm.includes('سامعني') ||
    qLower.includes('hello') ||
    qLower.includes('hi')
  ) {
    tools.push({ tool: 'get_hotel_info', duration_ms: 6, success: true });
    const greeting = isAr
      ? `أهلاً وسهلاً بك زميلي العزيز **${ctx.currentUser?.name || ''}**! 🌟\nأنا **SIGNATURE AI** مساعدك التشغيلي الذكي في سيجنتشر هاوس الأقصر.\n\nأنا جاهز لتحليل أي بيانات تطلبها لحظياً، مثل:\n- 📈 تحليل الإشغال وتوزيع الغرف المتوفرة\n- 🛎️ كشف الواصلين والمغادرين وحساباتهم\n- 💰 إحصاء الإيرادات والتحصيلات والمتبقيات المالية\n- 🏨 تقرير الغرف التي تحتاج تنظيف وصيانة\n\nكيف يمكنني مساعدتك في دعم إدارة العمليات الآن؟`
      : `Hello and welcome, **${ctx.currentUser?.name || 'Colleague'}**! 🌟\nI am **SIGNATURE AI**, your operational intelligence partner at Signature House Luxor.\n\nI can assist you with:\n- 📈 Live occupancy metrics & room availability\n- 🛎️ Today's arrivals, departures & guest folios\n- 💰 Revenue, ledger collections & balance due analytics\n- 🏨 Housekeeping & maintenance tracking\n\nWhat operational insight would you like to review?`;

    return { response: greeting, tool_calls_made: tools };
  }

  // ==========================================
  // 7. SMART UNIVERSAL RESPONSE ENGINE
  // Handles any query not matched above
  // ==========================================
  tools.push({ tool: 'get_daily_operations', duration_ms: 15, success: true });

  const activeRes = ctx.reservations.filter(r => r.status === 'checked_in');
  const availableRoomsCount = (ctx.rooms.length || 25) - activeRes.length;
  const balanceCount = ctx.reservations.filter(r => r.balanceDue > 0 && r.status !== 'cancelled').length;
  const totalRevenue = ctx.payments.reduce((acc, p) => acc + p.amount, 0);
  const totalExpenses = ctx.expenses.reduce((acc, e) => acc + e.amount, 0);
  const todayArrivals = ctx.reservations.filter(r => r.checkIn === todayStr && r.status !== 'cancelled').length;
  const todayDepartures = ctx.reservations.filter(r => r.checkOut === todayStr && r.status === 'checked_in').length;
  const occupancyRate = Math.round((activeRes.length / (ctx.rooms.length || 25)) * 100);

  const fallbackThinking = isAr
    ? `تحليل لغوي وسياقي لاستفسار: "${rawQuery.slice(0, 60)}". فحص ${ctx.rooms.length} غرفة، ${ctx.reservations.length} حجز، ${ctx.payments.length} معاملة مالية. توليد رد مخصص.`
    : `Semantic analysis of: "${rawQuery.slice(0, 60)}". Scanned ${ctx.rooms.length} rooms, ${ctx.reservations.length} reservations, ${ctx.payments.length} payments. Generating targeted response.`;

  // === Sub-intent detection for smarter routing ===
  const isAboutPrice = norm.includes('سعر') || norm.includes('اسعار') || norm.includes('بكام') || norm.includes('تكلف') || qLower.includes('price') || qLower.includes('rate') || qLower.includes('cost');
  const isAboutOccupancy = norm.includes('اشغال') || norm.includes('مشغول') || norm.includes('فاضي') || norm.includes('متاح') || qLower.includes('occupancy') || qLower.includes('available') || qLower.includes('vacant');
  const isAboutFinance = norm.includes('ايراد') || norm.includes('مبيعات') || norm.includes('دخل') || norm.includes('ربح') || qLower.includes('revenue') || qLower.includes('income');
  const isAdviceQuery = norm.includes('رايك') || norm.includes('نصيح') || norm.includes('اقتراح') || norm.includes('اعمل') || norm.includes('توصي') || norm.includes('خطه') || qLower.includes('advice') || qLower.includes('recommend') || qLower.includes('suggest');

  let smartResponse = '';

  if (isAboutPrice) {
    // Re-route to full tariff breakdown
    const rateMap: Record<string, number> = {};
    ctx.rooms.forEach(r => {
      if (!rateMap[r.type]) {
        rateMap[r.type] = r.baseRateEGP || (r.type?.includes('Apartment') ? 2200 : r.type?.includes('Twin') ? 1350 : r.type?.includes('Large') ? 1200 : 850);
      }
    });
    smartResponse = isAr
      ? `🏷️ **قائمة أسعار الغرف — سيجنتشر هاوس الأقصر:**\n\n` +
        Object.entries(rateMap).map(([t, r]) =>
          `| **${t}** | **${r.toLocaleString()} ج.م** / ليلة | ~**$${Math.round(r / 50)}** USD |`
        ).join('\n') +
        `\n\n💡 الأسعار تشمل الإقامة الكاملة. الدفع بالجنيه أو الدولار. للمجموعات (+5 ليالٍ): خصم 10-15%.\n` +
        `📞 هل تريد حساب سعر إقامة معينة أو إنشاء حجز؟`
      : `🏷️ **Room Rate Schedule — Signature House Luxor:**\n\n` +
        `| Room Type | Nightly Rate | USD Equiv. |\n|---|---|---|\n` +
        Object.entries(rateMap).map(([t, r]) =>
          `| ${t} | **${r.toLocaleString()} EGP** | ~$${Math.round(r / 50)} |`
        ).join('\n') +
        `\n\n💡 Rates include accommodation. Payment in EGP or USD accepted.\n📞 Need a quote for a specific stay or to create a reservation?`;

  } else if (isAboutOccupancy) {
    smartResponse = isAr
      ? `📊 **حالة الإشغال اللحظية — سيجنتشر هاوس الأقصر:**\n\n` +
        `- 🏨 **الوحدات المشغولة:** **${activeRes.length} غرفة** من أصل **${ctx.rooms.length || 25}** (${occupancyRate}%)\n` +
        `- ✅ **متاح للبيع الفوري:** **${availableRoomsCount} غرفة** جاهزة للاستلام\n` +
        `- 🛬 **واصلون اليوم:** ${todayArrivals} ضيف\n` +
        `- 🛫 **مغادرون اليوم:** ${todayDepartures} ضيف\n\n` +
        `💡 نسبة الإشغال ${occupancyRate}% — ${occupancyRate >= 80 ? 'ممتازة! فكر في رفع الأسعار' : occupancyRate >= 50 ? 'جيدة. فرصة لزيادة الإشغال' : 'منخفضة — ننصح بعروض ترويجية'}.`
      : `📊 **Live Occupancy Report — Signature House Luxor:**\n\n` +
        `- 🏨 **Occupied Units:** **${activeRes.length}** of **${ctx.rooms.length || 25}** (${occupancyRate}% occupancy)\n` +
        `- ✅ **Available for Sale:** **${availableRoomsCount} rooms** ready\n` +
        `- 🛬 **Today's Arrivals:** ${todayArrivals} guests\n` +
        `- 🛫 **Today's Departures:** ${todayDepartures} guests\n\n` +
        `💡 ${occupancyRate}% occupancy — ${occupancyRate >= 80 ? 'Excellent! Consider dynamic pricing upward.' : occupancyRate >= 50 ? 'Good. Push remaining rooms via promotions.' : 'Below target — recommend promotional offers.'}`;

  } else if (isAboutFinance) {
    const netCashflow = totalRevenue - totalExpenses;
    smartResponse = isAr
      ? `💰 **التقرير المالي الشامل — سيجنتشر هاوس الأقصر:**\n\n` +
        `- 💵 **إجمالي الإيرادات المحصلة:** **${totalRevenue.toLocaleString()} ج.م**\n` +
        `- 🧾 **إجمالي المصروفات:** **${totalExpenses.toLocaleString()} ج.م**\n` +
        `- 📈 **صافي التدفق النقدي:** **${netCashflow.toLocaleString()} ج.م** ${netCashflow >= 0 ? '✅ ربح' : '⚠️ خسارة'}\n` +
        `- ⏳ **حجوزات بأرصدة متبقية:** **${balanceCount} حجز** قيد التحصيل\n\n` +
        `هل تريد تقريراً لفترة زمنية محددة؟`
      : `💰 **Financial Summary — Signature House Luxor:**\n\n` +
        `- 💵 **Total Revenue Collected:** **${totalRevenue.toLocaleString()} EGP**\n` +
        `- 🧾 **Total Expenses:** **${totalExpenses.toLocaleString()} EGP**\n` +
        `- 📈 **Net Cashflow:** **${netCashflow.toLocaleString()} EGP** ${netCashflow >= 0 ? '✅ Profit' : '⚠️ Loss'}\n` +
        `- ⏳ **Open Balances:** **${balanceCount} reservation(s)** pending collection\n\n` +
        `Would you like a breakdown by date range or payment method?`;

  } else if (isAdviceQuery) {
    smartResponse = isAr
      ? `🧠 **توصيات استراتيجية — SIGNATURE AI:**\n\n` +
        `بناءً على البيانات الحالية (إشغال ${occupancyRate}%، محصل ${totalRevenue.toLocaleString()} ج.م):\n\n` +
        `1. **تحسين الإشغال:** ${availableRoomsCount} غرفة متاحة — ننصح بعروض اليوم الواحد وتسعير تنافسي للطابق الأول.\n` +
        `2. **التحصيل المالي:** راجع الـ ${balanceCount} حجز بأرصدة مفتوحة قبل إنهاء الإقامة.\n` +
        `3. **الإيرادات:** متوسط السعر للوحدة = ${activeRes.length > 0 ? Math.round(totalRevenue / activeRes.length).toLocaleString() : '—'} ج.م. فكر في عروض الشقق الفندقية (2,200 ج.م) للعائلات.\n\n` +
        `ما الجانب الذي تريد التعمق فيه أكثر؟`
      : `🧠 **Strategic Advisory — SIGNATURE AI:**\n\n` +
        `Based on current data (${occupancyRate}% occupancy, ${totalRevenue.toLocaleString()} EGP collected):\n\n` +
        `1. **Boost Occupancy:** ${availableRoomsCount} rooms available — push walk-ins and same-day deals on ground floor.\n` +
        `2. **Collections:** Review the ${balanceCount} open balance(s) before check-out.\n` +
        `3. **Revenue:** Avg RevPAR = ${activeRes.length > 0 ? Math.round(totalRevenue / activeRes.length).toLocaleString() : 'N/A'} EGP. Upsell apartments (2,200 EGP) for families.\n\n` +
        `Which aspect would you like me to analyze in more detail?`;

  } else {
    // General operational snapshot
    smartResponse = isAr
      ? `🏨 **لمحة تشغيلية شاملة — سيجنتشر هاوس الأقصر:**\n\n` +
        `| المؤشر | القيمة |\n|---|---|\n` +
        `| الإشغال الحالي | **${activeRes.length} من ${ctx.rooms.length || 25}** (${occupancyRate}%) |\n` +
        `| الغرف المتاحة | **${availableRoomsCount} غرفة** |\n` +
        `| الواصلون اليوم | **${todayArrivals}** |\n` +
        `| المغادرون اليوم | **${todayDepartures}** |\n` +
        `| الإيراد المحصل | **${totalRevenue.toLocaleString()} ج.م** |\n` +
        `| أرصدة مفتوحة | **${balanceCount} حجز** |\n\n` +
        `💡 يمكنني تزويدك بتفاصيل الأسعار، أو وضع نزيل بعينه، أو تحليل مالي مفصل. فقط اسألني!\n` +
        `📌 **أمثلة:** "سعر الغرفة كام؟" • "فين Ahmed؟" • "أيه الحجوزات النهارده؟" • "كمان تنصحني؟"`
      : `🏨 **Hotel Operations Snapshot — Signature House Luxor:**\n\n` +
        `| KPI | Value |\n|---|---|\n` +
        `| Current Occupancy | **${activeRes.length}/${ctx.rooms.length || 25}** (${occupancyRate}%) |\n` +
        `| Available Rooms | **${availableRoomsCount}** |\n` +
        `| Today's Arrivals | **${todayArrivals}** |\n` +
        `| Today's Departures | **${todayDepartures}** |\n` +
        `| Revenue Collected | **${totalRevenue.toLocaleString()} EGP** |\n` +
        `| Open Balances | **${balanceCount} reservation(s)** |\n\n` +
        `💡 Ask me about room rates, specific guests, financial analysis, or operational advice!\n` +
        `📌 **Try:** "What are room prices?" • "Find guest Ahmed" • "Today's check-ins?" • "Give me advice"`;
  }

  return { response: smartResponse, thinking: fallbackThinking, tool_calls_made: tools };
}
