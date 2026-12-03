import { roleModules } from "./modules";
import { getRoleHomePath } from "./roleHomePath";

/**
 * Susun menu sidebar datar untuk satu role: Home di urutan pertama, diikuti modul role.
 *
 * @returns {{ to: string, label: string, icon: string, end?: boolean }[]}
 */
export function buildNavItems(role) {
  const basePath = getRoleHomePath(role);

  return [
    { to: basePath, label: "Home", icon: "home", end: true },
    ...(roleModules[role] ?? []).map((module) => ({
      to: `${basePath}/${module.path}`,
      label: module.label,
      icon: module.icon,
    })),
  ];
}
