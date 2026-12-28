import type { AnyExtension } from '@tiptap/core';
import { Subscript } from '@tiptap/extension-subscript';
import { Superscript } from '@tiptap/extension-superscript';
import { TableKit } from '@tiptap/extension-table';
import { Youtube } from '@tiptap/extension-youtube';
import { StarterKit } from '@tiptap/starter-kit';

import { AccessibleImage } from '../AccessibleImage';
import { CustomHeading } from '../CustomHeading';
import { RCTag } from '../RCTag';
import { TextAlign } from '../TextAlign';
import { Video } from '../Video';

export function createRenderExtensions(): AnyExtension[] {
  return [
    StarterKit.configure({
      heading: false,
      codeBlock: false,
      link: {
        HTMLAttributes: {
          class: 'tracking-normal',
        },
      },
    }),
    CustomHeading.configure({
      levels: [2, 3, 4],
    }),
    TextAlign,
    RCTag,
    Subscript,
    Superscript,
    AccessibleImage.configure({
      HTMLAttributes: {
        class: 'w-full',
        loading: 'lazy',
      },
      allowBase64: true,
    }),
    TableKit.configure({
      table: {
        HTMLAttributes: {
          class: 'rc-table',
        },
        // Scroll container for resized tables, as App\Tiptap\TiptapEditor::getHTML() adds.
        renderWrapper: true,
      },
    }),
    Video,
    Youtube.configure({
      nocookie: true,
      HTMLAttributes: {
        class: 'rc-embed',
        title: 'YouTube',
      },
    }),
  ];
}
