export type Location = 'indoor' | 'outdoor';

export type Photographer = {
    slug: string;
    name: string;
    title: string | null;
    bio: string | null;
    photo: string | null;
    fee: number;
    experienceYears: number;
    portfolio: string[];
    services: string[];
};

export type Theme = {
    code: string;
    name: string;
    tagline: string | null;
    description: string | null;
    images: string[];
};

export type Frame = {
    id: number;
    slug: string;
    name: string;
    category: string;
    size: string | null;
    material: string | null;
    price: number;
    image: string | null;
    description: string | null;
};

export type CafePhoto = {
    id: number;
    title: string;
    category: string;
    image: string | null;
};

export type MakeupArtist = {
    id: number;
    name: string;
    instagram: string;
    url: string;
    specialty: string | null;
    photo: string | null;
};

export type ServicePackage = {
    slug: string;
    name: string;
    price: number;
    duration: string;
    slotCount: number;
    maxExtraSlots: number;
    extraSlotPrice: number;
    includedPeople: number;
    includedPrints: number;
    includedMua: number;
    facilities: string[];
};

export type Service = {
    slug: string;
    name: string;
    description: string | null;
    image: string | null;
    locations: Location[];
    outdoorFee: number;
    samples: string[];
    packages: ServicePackage[];
};

export type Addon = {
    code: 'extra_person' | 'print' | 'mua' | 'costume' | string;
    name: string;
    description: string | null;
    unitLabel: string;
    price: number;
    minutesPerUnit: number;
    blocksStudio: boolean;
    maxQuantity: number;
};

export type GalleryItem = {
    id: number;
    title: string;
    category: string;
    image: string;
};

export type Category = {
    slug: string;
    name: string;
};

export type Testimonial = {
    id: number;
    name: string;
    rating: number;
    content: string;
    context?: string | null;
};

export type Faq = {
    id: number;
    question: string;
    answer: string;
};

export type Site = {
    name: string;
    tagline: string;
    address: string;
    whatsapp: string;
    email: string;
    instagram: string;
    tiktok: string;
    linkedin: string;
    mapsUrl: string;
    openingHours: { day: string; time: string }[];
};
