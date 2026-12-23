import type { LayoutTemplate } from '../types/quickstart';

export function isProLayout(template: LayoutTemplate): boolean {
  const flag = template.is_pro ?? template.pro;
  return flag === true || flag === 1 || flag === '1' || flag === 'true' || flag === 'pro';
}

export function matchesCategory(slug: string, category: string): boolean {
  return slug === category || slug.startsWith(`${category}-`);
}

export function closestCategory(slug: string, categories: string[]): string {
  return categories.reduce((best, category) => (matchesCategory(slug, category) && category.length > best.length ? category : best), '');
}

export function categoryLabel(slug: string): string {
  return slug.replace(/[-_]+/g, ' ').replace(/\b\w/g, (char) => char.toUpperCase());
}
