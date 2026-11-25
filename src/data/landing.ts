import garmentShorts from "../assets/garments/garment-shorts.svg";
import garmentShell from "../assets/garments/garment-shell.svg";
import garmentTee from "../assets/garments/garment-tee.svg";

export type NavItem = {
  label: string;
  href: string;
};

export type Category = {
  index: string;
  label: string;
  descriptor: string;
  href: string;
  garment: string;
  imageAlt: string;
};

export type FooterLink = {
  label: string;
  href: string;
};

export type ContactItem = {
  label: string;
  href?: string;
  /** Rendered as the footer's sample note instead of a 44 px contact row. */
  note?: boolean;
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

export const footerColumns: readonly FooterColumn[] = [
  {
    id: "shop",
    title: "Shop",
    links: [
      { label: "New", href: "/shop" },
      { label: "Training", href: "/shop?category=training" },
      { label: "Running", href: "/shop?category=running" },
      { label: "Court", href: "/shop?category=court" },
    ],
  },
  {
    id: "contact",
    title: "Contact",
    openOnMobile: true,
    contact: [
      {
        label: "hello@gripandstance.ph",
        href: "mailto:hello@gripandstance.ph",
      },
      { label: "+63 2 8123 4567", href: "tel:+63281234567" },
      { label: "Makati City, Metro Manila" },
      { label: "Sample details are placeholders.", note: true },
    ],
  },
];

export const socialLinks: readonly FooterLink[] = [
  { label: "Instagram", href: "https://instagram.com" },
  { label: "TikTok", href: "https://tiktok.com" },
  { label: "YouTube", href: "https://youtube.com" },
];
