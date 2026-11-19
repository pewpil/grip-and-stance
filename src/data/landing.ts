import garmentHoodie from "../assets/garments/garment-hoodie.svg";
import garmentShorts from "../assets/garments/garment-shorts.svg";
import garmentShell from "../assets/garments/garment-shell.svg";
import garmentTee from "../assets/garments/garment-tee.svg";

export type NavItem = {
  label: string;
  href: string;
  sale?: boolean;
};

export type Category = {
  index: string;
  label: string;
  descriptor: string;
  href: string;
  garment: string;
  imageAlt: string;
};

export type ProductState = "default" | "new" | "sold-out";

export type Product = {
  slug: string;
  name: string;
  category: string;
  price: string;
  href: string;
  state: ProductState;
  garment?: string;
  imageAlt?: string;
};

export type FooterLink = {
  label: string;
  href: string;
};

export type ContactItem = {
  label: string;
  href?: string;
};

export type FooterColumn = {
  id: string;
  title: string;
  links?: readonly FooterLink[];
  contact?: readonly ContactItem[];
  openOnMobile?: boolean;
};

export const navItems: readonly NavItem[] = [
  { label: "New", href: "/shop" },
  { label: "Training", href: "/shop?category=training" },
  { label: "Running", href: "/shop?category=running" },
  { label: "Court", href: "/shop?category=court" },
  { label: "Sale", href: "/shop?sale=true", sale: true },
];

export const categories: readonly Category[] = [
  {
    index: "01",
    label: "Training",
    descriptor: "Lift, sweat, repeat.",
    href: "/shop?category=training",
    garment: garmentTee,
    imageAlt: "Training collection",
  },
  {
    index: "02",
    label: "Running",
    descriptor: "Own every kilometre.",
    href: "/shop?category=running",
    garment: garmentShorts,
    imageAlt: "Running collection",
  },
  {
    index: "03",
    label: "Court",
    descriptor: "Play the long game.",
    href: "/shop?category=court",
    garment: garmentShell,
    imageAlt: "Court collection",
  },
];

export const products: readonly Product[] = [
  {
    slug: "stance-pro-tee",
    name: "Stance Pro Tee",
    category: "Training",
    price: "₱1,290.00",
    href: "/product/stance-pro-tee",
    state: "default",
    garment: garmentTee,
    imageAlt: "Stance Pro Tee",
  },
  {
    slug: "kinetic-hoodie",
    name: "Kinetic Hoodie",
    category: "Training",
    price: "₱2,890.00",
    href: "/product/kinetic-hoodie",
    state: "new",
    garment: garmentHoodie,
    imageAlt: "Kinetic Hoodie",
  },
  {
    slug: "pace-7-short",
    name: 'Pace 7" Short',
    category: "Running",
    price: "₱1,490.00",
    href: "/product/pace-7-short",
    state: "default",
    garment: garmentShorts,
    imageAlt: 'Pace 7" Short',
  },
  {
    slug: "court-low",
    name: "Court Low",
    category: "Court",
    price: "₱4,290.00",
    href: "/product/court-low",
    state: "sold-out",
  },
];

export const footerColumns: readonly FooterColumn[] = [
  {
    id: "shop",
    title: "Shop",
    links: [
      { label: "New", href: "/shop" },
      { label: "Training", href: "/shop?category=training" },
      { label: "Running", href: "/shop?category=running" },
      { label: "Court", href: "/shop?category=court" },
      { label: "Sale", href: "/shop?sale=true" },
    ],
  },
  {
    id: "help",
    title: "Help",
    links: [
      { label: "Size guide", href: "/help/size-guide" },
      { label: "Delivery", href: "/help/delivery" },
      { label: "Returns", href: "/help/returns" },
      { label: "Track order", href: "/track-order" },
      { label: "Contact", href: "/contact" },
    ],
  },
  {
    id: "company",
    title: "Company",
    links: [
      { label: "About", href: "/about" },
      { label: "Stores", href: "/stores" },
      { label: "Careers", href: "/careers" },
      { label: "Journal", href: "/journal" },
    ],
  },
  {
    id: "contact",
    title: "Contact",
    openOnMobile: true,
    contact: [
      { label: "hello@gripandstance.ph", href: "mailto:hello@gripandstance.ph" },
      { label: "+63 2 8123 4567", href: "tel:+63281234567" },
      { label: "Makati City, Metro Manila" },
      { label: "Sample details for the assessment" },
    ],
  },
];

export const socialLinks: readonly FooterLink[] = [
  { label: "Instagram", href: "https://instagram.com" },
  { label: "TikTok", href: "https://tiktok.com" },
  { label: "YouTube", href: "https://youtube.com" },
];

export const legalLinks: readonly FooterLink[] = [
  { label: "Privacy", href: "/privacy" },
  { label: "Terms", href: "/terms" },
];
