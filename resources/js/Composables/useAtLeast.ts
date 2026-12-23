import { useMediaQuery } from '@vueuse/core';

const breakpoints = {
  sm: '40rem',
  md: '48rem',
  lg: '64rem',
  xl: '80rem',
} as const;

export function useAtLeast(breakpoint: keyof typeof breakpoints) {
  return useMediaQuery(`(min-width: ${breakpoints[breakpoint]})`);
}

export function useBelow(breakpoint: keyof typeof breakpoints) {
  return useMediaQuery(`(width < ${breakpoints[breakpoint]})`);
}
