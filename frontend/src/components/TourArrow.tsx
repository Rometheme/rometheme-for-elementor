import type { ArrowRenderProps } from 'react-joyride';
import { createElement } from '../wp';

const BACKGROUND_COLOR = '#1f2630';

export default function TourArrow({ base, placement, size }: ArrowRenderProps) {
  const caretScale = 0.75;
  const caretBase = base * caretScale;
  const side = placement.split('-')[0];
  const width = side === 'top' || side === 'bottom' ? caretBase : size;
  const height = side === 'top' || side === 'bottom' ? size : caretBase;
  const points =
    side === 'top'
      ? `0,0 ${caretBase / 2},${size} ${caretBase},0`
      : side === 'bottom'
        ? `${caretBase},${size} ${caretBase / 2},0 0,${size}`
        : side === 'left'
          ? `0,0 ${size},${caretBase / 2} 0,${caretBase}`
          : `${size},${caretBase} ${size},0 0,${caretBase / 2}`;
  return createElement(
    'svg',
    {
      width,
      height,
      viewBox: `0 0 ${width} ${height}`,
      style: { display: 'block', overflow: 'visible' },
      'aria-hidden': 'true',
    },
    createElement('polygon', {
      points,
      fill: BACKGROUND_COLOR,
    })
  );
}
