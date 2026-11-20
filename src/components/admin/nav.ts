export type AdminNavItemDefinition = {
  index: string;
  label: string;
  href: string;
};

export const adminNavItems: readonly AdminNavItemDefinition[] = [
  { index: "01", label: "Overview", href: "/admin" },
  { index: "02", label: "Products", href: "/admin/products" },
  { index: "03", label: "Categories", href: "/admin/categories" },
  { index: "04", label: "Orders", href: "/admin/orders" },
  { index: "05", label: "Customers", href: "/admin/customers" },
];

export function isAdminNavActive(href: string, pathname: string): boolean {
  if (href === "/admin") return pathname === "/admin";
  return pathname === href || pathname.startsWith(`${href}/`);
}

export function adminSectionTitle(pathname: string): string {
  const active: AdminNavItemDefinition | undefined = adminNavItems.find((item) => isAdminNavActive(item.href, pathname));
  return active?.label ?? "Admin";
}
