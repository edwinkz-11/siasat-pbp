import { roleModules } from "./modules";
import { getRoleHomePath } from "./roleHomePath";

const HOME_GROUP = "Menu Utama";

/**
 * Susun menu sidebar untuk satu role: Home di kelompok pertama, lalu modul role
 * dikelompokkan menurut `group` dengan urutan kemunculannya.
 *
 * @returns {{ title: string, items: { to: string, label: string, icon: string, end?: boolean }[] }[]}
 */
export function buildNavSections(role) {
  const basePath = getRoleHomePath(role);
  const items = [
    {
      to: basePath,
      label: "Home",
      icon: "dashboard",
      group: HOME_GROUP,
      end: true,
    },
    ...(roleModules[role] ?? []).map((module) => ({
      to: `${basePath}/${module.path}`,
      label: module.label,
      icon: module.icon,
      group: module.group,
    })),
  ];

  const sections = [];

  items.forEach((item) => {
    let section = sections.find((candidate) => candidate.title === item.group);

    if (!section) {
      section = { title: item.group, items: [] };
      sections.push(section);
    }

    section.items.push(item);
  });

  return sections;
}
