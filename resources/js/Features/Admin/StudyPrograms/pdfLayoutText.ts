export interface PdfTextItem {
  str: string;
  /** Text matrix; [4] is x and [5] is y, measured from the bottom of the page. */
  transform: number[];
  width: number;
  height: number;
}

/** Text whose baselines differ by less than this share of its height is one printed line. */
const SAME_LINE = 0.35;
/** A gap wider than this share of the text height separates table columns. */
const COLUMN_GAP = 0.9;
/** A gap taller than this many text heights is a printed row with nothing in it. */
const EMPTY_ROW = 2.7;
/** Stands for an empty row: VU's 2026 list left TSPMI's heading blank, so its programmes would pass to the faculty above. */
export const EMPTY_ROW_MARK = '---';
/** Between the texts of two PDFs; each kind of list is read differently. */
export const DOCUMENT_SEPARATOR = '\f';

/**
 * Rebuilds the printed lines of one page from text positions. A PDF stores text in the order it was
 * drawn, which in VU's lists puts every faculty heading after the rows it belongs to.
 */
export function pageLayoutText(items: PdfTextItem[]): string {
  const lines: { y: number; height: number; items: PdfTextItem[] }[] = [];

  for (const item of [...items]
    .filter((entry) => entry.str.trim() !== '')
    .sort((a, b) => b.transform[5]! - a.transform[5]!)) {
    const y = item.transform[5]!;
    const line = lines.at(-1);

    if (line && line.y - y < Math.max(line.height, item.height) * SAME_LINE) {
      line.items.push(item);
    } else {
      lines.push({ y, height: item.height, items: [item] });
    }
  }

  return lines
    .flatMap(({ y, height, items: parts }, at) => {
      const above = lines[at - 1];
      const afterEmptyRow =
        above !== undefined && above.y - y > Math.max(above.height, height) * EMPTY_ROW;
      parts.sort((a, b) => a.transform[4]! - b.transform[4]!);

      const line = parts.reduce((text, part, index) => {
        if (index === 0) return part.str.trim();

        const previous = parts[index - 1]!;
        const gap = part.transform[4]! - (previous.transform[4]! + previous.width);
        const spaced = /\s$/.test(previous.str) || /^\s/.test(part.str) || gap > part.height * 0.12;

        return `${text}${gap > part.height * COLUMN_GAP ? '   ' : spaced ? ' ' : ''}${part.str.trim()}`;
      }, '');

      return afterEmptyRow ? [EMPTY_ROW_MARK, line] : [line];
    })
    .join('\n');
}

async function startWorker(): Promise<Worker | null> {
  if (import.meta.env.DEV) {
    // Browsers refuse a worker from the Vite server's origin; pdf.js uses this module on the page instead.
    // @ts-expect-error pdfjs-dist ships no types for its worker file
    await import('pdfjs-dist/build/pdf.worker.min.mjs');

    return null;
  }

  // `?worker` builds a .js file; servers without a type for .mjs would refuse to run the original.
  const { default: PdfWorker } = await import('pdfjs-dist/build/pdf.worker.min.mjs?worker');

  return new PdfWorker();
}

/** Loaded on demand: the PDF reader is large and only the yearly update needs it. */
export async function readPdfLayoutText(file: File): Promise<string> {
  const [pdfjs, port, data] = await Promise.all([
    import('pdfjs-dist'),
    startWorker(),
    file.arrayBuffer(),
  ]);
  // pdf.js waits forever for a worker that never started.
  const failed = new Promise<never>((_, reject) => {
    port?.addEventListener('error', () => reject(new Error('The PDF worker did not start')), {
      once: true,
    });
  });
  const worker = pdfjs.PDFWorker.create(port ? { port } : {});
  const task = pdfjs.getDocument({ data, worker });

  const readPages = async (): Promise<string> => {
    const pdf = await task.promise;
    const pages: string[] = [];

    for (let number = 1; number <= pdf.numPages; number++) {
      const content = await (await pdf.getPage(number)).getTextContent();
      pages.push(
        pageLayoutText(
          content.items.filter((item): item is typeof item & PdfTextItem => 'str' in item),
        ),
      );
    }

    return pages.join('\n\n');
  };

  try {
    return await Promise.race([readPages(), failed]);
  } finally {
    // A worker that never started cannot answer the shutdown message either, so it is not awaited.
    task.destroy().catch(() => {});
    worker.destroy();
    port?.terminate();
  }
}
