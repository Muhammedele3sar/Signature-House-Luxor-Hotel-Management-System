export type UserRole = 'ADMIN' | 'MANAGER' | 'RECEPTIONIST';

export type ModuleKey =
  | 'dashboard'
  | 'ai'
  | 'front_desk'
  | 'calendar'
  | 'daily_chart'
  | 'rooms'
  | 'reservations'
  | 'guests'
  | 'payments'
  | 'expenses'
  | 'reports'
  | 'channels'
  | 'website_management'
  | 'users'
  | 'settings';

export interface User {
  id: string;
  name: string;
  email: string;
  password?: string;
  role: UserRole;
  permissions: ModuleKey[];
  isActive: boolean;
  lastLogin?: string;
}

export type FloorNumber = 1 | 2 | 3;

export interface Room {
  id: string;
  roomNumber: string; // '101'..'109', '201'..'208', '301'..'308'
  floor: FloorNumber;
  floorLabel: string;
  type: string;
  beds: string;
  baseRateEGP: number;
  baseRateUSD?: number;
  maxAdults: number;
  maxChildren: number;
  maxInfants: number;
  operationalStatus: 'clean' | 'dirty' | 'inspecting' | 'maintenance';
  isBlocked: boolean;
  image?: string; // primary photo (base64)
  images?: string[]; // multiple photos list (base64)
}

export type ReservationStatus =
  | 'tentative'
  | 'confirmed'
  | 'checked_in'
  | 'checked_out'
  | 'cancelled';

export type BookingSource =
  | 'reception'
  | 'official_website'
  | 'booking_com'
  | 'airbnb'
  | 'agoda';

export interface Guest {
  id: string;
  fullName: string;
  phone: string;
  email?: string;
  nationality?: string;
  idType?: 'passport' | 'national_id';
  idNumber?: string;
  notes?: string;
  totalStays: number;
}

export type CurrencyCode = 'EGP' | 'USD' | 'EUR' | 'GBP' | 'SAR';

export interface SystemSettings {
  propertyName: string;
  location: string;
  defaultCurrency: CurrencyCode;
  exchangeRates: Record<CurrencyCode, number>;
  vatEnabled: boolean;
  vatRate: number;
  taxRegistrationNumber: string;
  commercialRegisterNumber: string;
  checkInTime: string;
  checkOutTime: string;
  groqApiKey?: string;
  geminiApiKey?: string;
  showHeaderDateTime?: boolean;
}

export type BookingType = 'individual' | 'group';

export interface Reservation {
  id: string;
  referenceNo: string;
  guestId: string;
  guestName: string;
  guestPhone: string;
  roomId: string;
  roomNumber: string;
  checkIn: string;  // YYYY-MM-DD
  checkOut: string; // YYYY-MM-DD
  nightsCount?: number;
  guestsCount: number;
  bookingType?: BookingType;
  companyOrGroupName?: string;
  currency?: CurrencyCode;
  source: BookingSource;
  status: ReservationStatus;
  nightlyRate: number;
  totalAmount: number;
  discount: number;
  amountPaid: number;
  balanceDue: number;
  paymentMethod?: PaymentMethod;
  paymentStatus: 'paid' | 'partial' | 'pending' | 'refunded';
  remarks?: string;
  guestIdPhoto?: string;
  guestIdPhotos?: string[]; // multiple guest ID / passport scans
  createdAt: string;
  updatedAt: string;
}

export type PaymentMethod =
  | 'cash'
  | 'credit_card'
  | 'instapay'
  | 'vodafone_cash'
  | 'bank_transfer'
  | 'pos_machine'
  | 'online';

export interface Payment {
  id: string;
  reservationId: string;
  referenceNo: string;
  guestName: string;
  roomNumber: string;
  amount: number;
  currency: 'EGP';
  method: PaymentMethod;
  transactionRef?: string;
  notes?: string;
  status: 'completed' | 'refunded';
  date: string;
  recordedBy: string;
}

export interface Expense {
  id: string;
  title: string;
  category: 'utilities' | 'maintenance' | 'supplies' | 'laundry' | 'staff' | 'other';
  amount: number;
  currency: 'EGP';
  date: string;
  recordedBy: string;
  receiptRef?: string;
}
