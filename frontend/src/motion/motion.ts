/**
 * Media query matching users who prefer reduced motion.
 */
export const REDUCED_MOTION = '(prefers-reduced-motion: reduce)';

/**
 * Media query matching users with no reduced-motion preference.
 */
export const FULL_MOTION = '(prefers-reduced-motion: no-preference)';

/** Standard ease-out cubic-bezier curve. */
export const EASE_OUT = 'cubic-bezier(0.22, 1, 0.36, 1)';

/** Standard ease-in cubic-bezier curve. */
export const EASE_IN = 'cubic-bezier(0.55, 0, 1, 0.45)';

/** Standard ease-in-out cubic-bezier curve. */
export const EASE_IN_OUT = 'cubic-bezier(0.65, 0, 0.35, 1)';

/**
 * Returns true if the current browser environment prefers reduced motion.
 *
 * @returns Whether reduced motion is enabled.
 */
export function prefersReducedMotion(): boolean {
  return typeof window !== 'undefined' && Boolean(window.matchMedia?.(REDUCED_MOTION)?.matches);
}

/**
 * Returns true if the current browser environment allows full motion animations.
 *
 * @returns Whether full motion is allowed.
 */
export function prefersFullMotion(): boolean {
  return typeof window !== 'undefined' && Boolean(window.matchMedia?.(FULL_MOTION)?.matches);
}
