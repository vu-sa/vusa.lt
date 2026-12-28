/** Only what a chart is painted with; copying every computed property takes seconds. */
const PROPERTIES = [
  'align-items',
  'background-color',
  'border-bottom',
  'border-left',
  'border-radius',
  'border-right',
  'border-top',
  'box-sizing',
  'color',
  'column-gap',
  'display',
  'fill',
  'flex',
  'flex-direction',
  'flex-wrap',
  'font-family',
  'font-size',
  'font-weight',
  'grid-column',
  'grid-template-columns',
  'height',
  'justify-content',
  'left',
  'letter-spacing',
  'line-height',
  'margin',
  'opacity',
  'order',
  'overflow',
  'padding',
  'position',
  'row-gap',
  'stroke',
  'stroke-dasharray',
  'stroke-linecap',
  'stroke-width',
  'text-align',
  'text-anchor',
  'dominant-baseline',
  'text-overflow',
  'top',
  'transform',
  'translate',
  'white-space',
  'width',
];

/** Draws the element as it looks now, at twice its size; `data-export="hide"` parts are left out. */
export async function chartToPng(element: HTMLElement): Promise<Blob> {
  const { width, height } = element.getBoundingClientRect();
  const copy = element.cloneNode(true) as HTMLElement;
  const originals = [element, ...element.querySelectorAll('*')];
  [copy, ...copy.querySelectorAll('*')].forEach((node, index) => {
    const style = getComputedStyle(originals[index]!);
    node.setAttribute(
      'style',
      PROPERTIES.map((name) => `${name}:${style.getPropertyValue(name)}`).join(';'),
    );
    node.removeAttribute('class');
  });
  copy.querySelectorAll('[data-export="hide"]').forEach((node) => node.remove());

  const svg = `<svg xmlns="http://www.w3.org/2000/svg" width="${width}" height="${height}"><foreignObject width="100%" height="100%">${new XMLSerializer().serializeToString(copy)}</foreignObject></svg>`;
  const image = new Image();
  image.src = `data:image/svg+xml;charset=utf-8,${encodeURIComponent(svg)}`;
  await image.decode();

  const canvas = document.createElement('canvas');
  canvas.width = width * 2;
  canvas.height = height * 2;
  const context = canvas.getContext('2d')!;
  context.fillStyle = getComputedStyle(element).getPropertyValue('--card');
  context.fillRect(0, 0, canvas.width, canvas.height);
  context.scale(2, 2);
  context.drawImage(image, 0, 0);

  return new Promise((resolve, reject) => {
    canvas.toBlob(
      (blob) => (blob ? resolve(blob) : reject(new Error('The chart could not be drawn.'))),
      'image/png',
    );
  });
}

export type ChartTable = Array<Array<string | number>>;

export function saveFile(blob: Blob, name: string): void {
  const link = document.createElement('a');
  link.href = URL.createObjectURL(blob);
  link.download = name;
  link.click();
  setTimeout(() => URL.revokeObjectURL(link.href), 1000);
}

export const tableToCsv = (rows: ChartTable): Blob =>
  new Blob(
    [
      `\uFEFF${rows.map((row) => row.map((cell) => `"${String(cell).replaceAll('"', '""')}"`).join(';')).join('\n')}`,
    ],
    { type: 'text/csv;charset=utf-8' },
  );
