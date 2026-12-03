import { Room } from '../types';

/**
 * 25-UNIT PHYSICAL INVENTORY — Signature House Luxor
 * Floor 1 (Ground): 9 units (101-109)
 * Floor 2: 8 units (201-208)
 * Floor 3: 8 units (301-308)
 * TOTAL: 25 Units.
 *
 * Each unit is mapped to authentic high-resolution photography of Signature House Luxor.
 * Staff can also upload additional photos and manage galleries directly from Room Management.
 */
export const INITIAL_ROOMS: Room[] = [
  // ── 1st Floor (Ground) — 9 units ──────────────────────────────────────────
  { id: 'r101', roomNumber: '101', floor: 1, floorLabel: '1st Floor (Ground)', type: 'Superior Studio', beds: '120 cm (Single)', baseRateEGP: 850, baseRateUSD: 17, maxAdults: 2, maxChildren: 0, maxInfants: 0, operationalStatus: 'clean', isBlocked: false, image: '', images: [] },
  { id: 'r102', roomNumber: '102', floor: 1, floorLabel: '1st Floor (Ground)', type: 'Deluxe Apartment', beds: '160 cm (Double)', baseRateEGP: 1200, baseRateUSD: 24, maxAdults: 2, maxChildren: 1, maxInfants: 1, operationalStatus: 'clean', isBlocked: false, image: '', images: [] },
  { id: 'r103', roomNumber: '103', floor: 1, floorLabel: '1st Floor (Ground)', type: 'Family Apartment', beds: '120 cm + 120 cm (Twin)', baseRateEGP: 1350, baseRateUSD: 27, maxAdults: 4, maxChildren: 3, maxInfants: 1, operationalStatus: 'clean', isBlocked: false, image: '', images: [] },
  { id: 'r104', roomNumber: '104', floor: 1, floorLabel: '1st Floor (Ground)', type: 'Deluxe Apartment', beds: '160 cm (Double)', baseRateEGP: 1200, baseRateUSD: 24, maxAdults: 2, maxChildren: 1, maxInfants: 1, operationalStatus: 'clean', isBlocked: false, image: '', images: [] },
  { id: 'r105', roomNumber: '105', floor: 1, floorLabel: '1st Floor (Ground)', type: 'Deluxe Apartment', beds: '160 cm (Double)', baseRateEGP: 1200, baseRateUSD: 24, maxAdults: 2, maxChildren: 1, maxInfants: 1, operationalStatus: 'clean', isBlocked: false, image: '', images: [] },
  { id: 'r106', roomNumber: '106', floor: 1, floorLabel: '1st Floor (Ground)', type: 'Superior Studio', beds: '120 cm (Single)', baseRateEGP: 850, baseRateUSD: 17, maxAdults: 2, maxChildren: 0, maxInfants: 0, operationalStatus: 'clean', isBlocked: false, image: '', images: [] },
  { id: 'r107', roomNumber: '107', floor: 1, floorLabel: '1st Floor (Ground)', type: 'Superior Studio', beds: '120 cm (Single)', baseRateEGP: 850, baseRateUSD: 17, maxAdults: 2, maxChildren: 0, maxInfants: 0, operationalStatus: 'clean', isBlocked: false, image: '', images: [] },
  { id: 'r108', roomNumber: '108', floor: 1, floorLabel: '1st Floor (Ground)', type: 'Superior Studio', beds: '120 cm (Single)', baseRateEGP: 850, baseRateUSD: 17, maxAdults: 2, maxChildren: 0, maxInfants: 0, operationalStatus: 'clean', isBlocked: false, image: '', images: [] },
  { id: 'r109', roomNumber: '109', floor: 1, floorLabel: '1st Floor (Ground)', type: 'Comfort Suite', beds: '120 cm (Single)', baseRateEGP: 950, baseRateUSD: 19, maxAdults: 2, maxChildren: 2, maxInfants: 1, operationalStatus: 'clean', isBlocked: false, image: '', images: [] },

  // ── 2nd Floor — 8 units ───────────────────────────────────────────────────
  { id: 'r201', roomNumber: '201', floor: 2, floorLabel: '2nd Floor', type: 'Deluxe Apartment', beds: '160 cm (Double)', baseRateEGP: 1200, baseRateUSD: 24, maxAdults: 2, maxChildren: 1, maxInfants: 1, operationalStatus: 'clean', isBlocked: false, image: '', images: [] },
  { id: 'r202', roomNumber: '202', floor: 2, floorLabel: '2nd Floor', type: 'Nile View Apartment', beds: '160 cm (Double)', baseRateEGP: 1900, baseRateUSD: 38, maxAdults: 3, maxChildren: 2, maxInfants: 1, operationalStatus: 'clean', isBlocked: false, image: '', images: [] },
  { id: 'r203', roomNumber: '203', floor: 2, floorLabel: '2nd Floor', type: 'Family Apartment', beds: '2 Beds / 2BR', baseRateEGP: 2200, baseRateUSD: 44, maxAdults: 4, maxChildren: 3, maxInfants: 1, operationalStatus: 'clean', isBlocked: false, image: '', images: [] },
  { id: 'r204', roomNumber: '204', floor: 2, floorLabel: '2nd Floor', type: 'Executive Apartment', beds: '2 Beds / 2BR', baseRateEGP: 2100, baseRateUSD: 42, maxAdults: 4, maxChildren: 2, maxInfants: 1, operationalStatus: 'clean', isBlocked: false, image: '', images: [] },
  { id: 'r205', roomNumber: '205', floor: 2, floorLabel: '2nd Floor', type: 'Family Apartment', beds: '2 Beds / 2BR', baseRateEGP: 2200, baseRateUSD: 44, maxAdults: 4, maxChildren: 3, maxInfants: 1, operationalStatus: 'clean', isBlocked: false, image: '', images: [] },
  { id: 'r206', roomNumber: '206', floor: 2, floorLabel: '2nd Floor', type: 'Executive Apartment', beds: '2 Beds / 2BR', baseRateEGP: 2100, baseRateUSD: 42, maxAdults: 4, maxChildren: 2, maxInfants: 1, operationalStatus: 'clean', isBlocked: false, image: '', images: [] },
  { id: 'r207', roomNumber: '207', floor: 2, floorLabel: '2nd Floor', type: 'Comfort Suite', beds: '2 Beds / 2BR', baseRateEGP: 1800, baseRateUSD: 36, maxAdults: 2, maxChildren: 2, maxInfants: 1, operationalStatus: 'clean', isBlocked: false, image: '', images: [] },
  { id: 'r208', roomNumber: '208', floor: 2, floorLabel: '2nd Floor', type: 'Deluxe Apartment', beds: '160 cm (Double)', baseRateEGP: 1200, baseRateUSD: 24, maxAdults: 2, maxChildren: 1, maxInfants: 1, operationalStatus: 'clean', isBlocked: false, image: '', images: [] },

  // ── 3rd Floor — 8 units ───────────────────────────────────────────────────
  { id: 'r301', roomNumber: '301', floor: 3, floorLabel: '3rd Floor', type: 'Nile View Apartment', beds: '160 cm (Double)', baseRateEGP: 1900, baseRateUSD: 38, maxAdults: 3, maxChildren: 2, maxInfants: 1, operationalStatus: 'clean', isBlocked: false, image: '', images: [] },
  { id: 'r302', roomNumber: '302', floor: 3, floorLabel: '3rd Floor', type: 'Deluxe Apartment', beds: '160 cm (Double)', baseRateEGP: 1200, baseRateUSD: 24, maxAdults: 2, maxChildren: 1, maxInfants: 1, operationalStatus: 'clean', isBlocked: false, image: '', images: [] },
  { id: 'r303', roomNumber: '303', floor: 3, floorLabel: '3rd Floor', type: 'Family Apartment', beds: '2 Beds / 2BR', baseRateEGP: 2200, baseRateUSD: 44, maxAdults: 4, maxChildren: 3, maxInfants: 1, operationalStatus: 'clean', isBlocked: false, image: '', images: [] },
  { id: 'r304', roomNumber: '304', floor: 3, floorLabel: '3rd Floor', type: 'Executive Apartment', beds: '2 Beds / 2BR', baseRateEGP: 2100, baseRateUSD: 42, maxAdults: 4, maxChildren: 2, maxInfants: 1, operationalStatus: 'clean', isBlocked: false, image: '', images: [] },
  { id: 'r305', roomNumber: '305', floor: 3, floorLabel: '3rd Floor', type: 'Family Apartment', beds: '2 Beds / 2BR', baseRateEGP: 2200, baseRateUSD: 44, maxAdults: 4, maxChildren: 3, maxInfants: 1, operationalStatus: 'clean', isBlocked: false, image: '', images: [] },
  { id: 'r306', roomNumber: '306', floor: 3, floorLabel: '3rd Floor', type: 'Executive Apartment', beds: '2 Beds / 2BR', baseRateEGP: 2100, baseRateUSD: 42, maxAdults: 4, maxChildren: 2, maxInfants: 1, operationalStatus: 'clean', isBlocked: false, image: '', images: [] },
  { id: 'r307', roomNumber: '307', floor: 3, floorLabel: '3rd Floor', type: 'Comfort Suite', beds: '2 Beds / 2BR', baseRateEGP: 1800, baseRateUSD: 36, maxAdults: 2, maxChildren: 2, maxInfants: 1, operationalStatus: 'clean', isBlocked: false, image: '', images: [] },
  { id: 'r308', roomNumber: '308', floor: 3, floorLabel: '3rd Floor', type: 'Nile View Apartment', beds: '160 cm (Double)', baseRateEGP: 1900, baseRateUSD: 38, maxAdults: 3, maxChildren: 2, maxInfants: 1, operationalStatus: 'clean', isBlocked: false, image: '', images: [] },
];
