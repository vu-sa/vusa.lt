/** Mirrors `SeasonTreePicture::WIDTH` and `HEIGHT`: twice the width it has in an email. */
export const TREE_PICTURE = { width: 1200, height: 1440 } as const;

/** Passing guests of the live tree: other people's hands, faces and hearts. */
const PASSING =
  '[data-slot="carried-ornament"], [data-slot="floating-avatar"], [data-slot="floating-heart"]';

/** A saved SVG has no stylesheet, so whatever tokens and `dark:` classes decide is written onto each element. */
const PAINT = [
  'display',
  'opacity',
  'filter',
  'fill',
  'fill-opacity',
  'stroke',
  'stroke-opacity',
  'stroke-width',
  'stop-color',
  'stop-opacity',
];

function loadImage(src: string): Promise<HTMLImageElement> {
  return new Promise((resolve, reject) => {
    const image = new Image();
    image.crossOrigin = 'anonymous';
    image.onload = () => resolve(image);
    image.onerror = () => reject(new Error('Image could not be loaded'));
    image.src = src;
  });
}

/** An SVG drawn as an image may not load anything, so raster logos travel inside it. */
async function inlineImages(svg: SVGSVGElement): Promise<void> {
  const embedded = new Map<string, Promise<string>>();
  const embed = async (href: string) => {
    const image = await loadImage(href);
    const canvas = document.createElement('canvas');
    canvas.width = image.naturalWidth;
    canvas.height = image.naturalHeight;
    canvas.getContext('2d')?.drawImage(image, 0, 0);
    return canvas.toDataURL('image/png');
  };

  await Promise.all(
    [...svg.querySelectorAll('image')].map(async (element) => {
      const href = element.getAttribute('href');
      if (!href || href.startsWith('data:')) {
        return;
      }
      if (!embedded.has(href)) {
        embedded.set(href, embed(href));
      }
      element.setAttribute('href', await embedded.get(href)!);
    }),
  );
}

/** A copy of a drawing on the page that looks the same on its own. */
export function standaloneSvg(source: SVGSVGElement): SVGSVGElement {
  const copy = source.cloneNode(true) as SVGSVGElement;
  const originals = source.querySelectorAll<SVGElement>('*');

  copy.querySelectorAll<SVGElement>('*').forEach((element, index) => {
    const computed = getComputedStyle(originals[index]!);
    PAINT.forEach((property) =>
      element.style.setProperty(property, computed.getPropertyValue(property)),
    );
    element.removeAttribute('class');
  });
  copy.querySelectorAll(PASSING).forEach((element) => element.remove());

  copy.removeAttribute('class');
  copy.removeAttribute('style');
  copy.setAttribute('xmlns', 'http://www.w3.org/2000/svg');
  copy.setAttribute('width', String(TREE_PICTURE.width));
  copy.setAttribute('height', String(TREE_PICTURE.height));
  return copy;
}

async function drawSvg(context: CanvasRenderingContext2D, source: SVGSVGElement): Promise<void> {
  const copy = standaloneSvg(source);
  await inlineImages(copy);
  const url = URL.createObjectURL(
    new Blob([new XMLSerializer().serializeToString(copy)], { type: 'image/svg+xml' }),
  );

  try {
    context.drawImage(await loadImage(url), 0, 0, TREE_PICTURE.width, TREE_PICTURE.height);
  } finally {
    URL.revokeObjectURL(url);
  }
}

/** The tree on `page` as it stands now, before its forest, in the theme it is shown in. */
export async function takeTreePicture(page: HTMLElement): Promise<Blob> {
  const tree = page.querySelector<SVGSVGElement>('[data-slot="season-tree"] > svg');
  const forest = page.querySelector<SVGSVGElement>('svg[data-slot="forest-backdrop"]');
  const canvas = document.createElement('canvas');
  canvas.width = TREE_PICTURE.width;
  canvas.height = TREE_PICTURE.height;
  const context = canvas.getContext('2d');

  if (!tree || !context) {
    throw new Error('There is no tree to draw');
  }

  context.fillStyle = getComputedStyle(page).backgroundColor;
  context.fillRect(0, 0, canvas.width, canvas.height);
  if (forest) {
    await drawSvg(context, forest);
  }
  await drawSvg(context, tree);

  return new Promise((resolve, reject) => {
    canvas.toBlob(
      (blob) => (blob ? resolve(blob) : reject(new Error('Image encoding failed'))),
      'image/jpeg',
      0.88,
    );
  });
}
