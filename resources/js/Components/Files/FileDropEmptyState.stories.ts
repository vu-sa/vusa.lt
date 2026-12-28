import { Upload } from '@lucide/vue';
import { expect, fn, userEvent, waitFor, within } from 'storybook/test';

import preview from '#storybook/preview';
import { inDocsFrame } from '@/mocks/overlayStory';

import FileDropEmptyState from './FileDropEmptyState.vue';

/** Drop documents into an empty file section, or use a named action to open its picker. */
const meta = preview.meta({
  title: 'Admin/Files/File drop empty state',
  component: FileDropEmptyState,
  globals: { surface: 'admin' },
  args: {
    title: 'Failų dar nėra',
    description: 'Įkelk posėdžio protokolą arba ataskaitą.',
    canUpload: true,
    actions: [{ key: 'upload', label: 'Įkelti failus', icon: Upload, primary: true }],
    onAction: fn(),
    onFiles: fn(),
  },
  parameters: { controls: { include: ['title', 'description', 'canUpload'] } },
});

export default meta;

export const Uploadable = meta.story({
  play: async ({ args, canvasElement }) => {
    if (inDocsFrame()) return;
    const canvas = within(canvasElement);
    const target = canvasElement.querySelector<HTMLElement>('[data-slot="file-drop-empty-state"]')!;
    const transfer = new DataTransfer();
    const file = new File(['protocol'], 'protokolas.pdf', { type: 'application/pdf' });
    transfer.items.add(file);

    target.dispatchEvent(
      new DragEvent('dragenter', { bubbles: true, cancelable: true, dataTransfer: transfer }),
    );
    await waitFor(() => expect(target).toHaveAttribute('data-drag-over', 'true'));
    const parent = target.parentElement!;
    const onParentDrop = fn();
    parent.addEventListener('drop', onParentDrop);
    target.dispatchEvent(
      new DragEvent('drop', { bubbles: true, cancelable: true, dataTransfer: transfer }),
    );
    parent.removeEventListener('drop', onParentDrop);
    await waitFor(() => expect(target).not.toHaveAttribute('data-drag-over'));
    await expect(args.onFiles).toHaveBeenCalledWith([file]);
    await expect(args.onFiles).toHaveBeenCalledTimes(1);
    await expect(onParentDrop).not.toHaveBeenCalled();

    await userEvent.click(canvas.getByRole('button', { name: 'Įkelti failus' }));
    await expect(args.onAction).toHaveBeenCalledWith('upload');
    await expect(args.onAction).toHaveBeenCalledTimes(1);
  },
});

export const Reader = meta.story({ args: { canUpload: false } });
