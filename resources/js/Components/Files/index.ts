/**
 * File/document components driven by a polymorphic `fileable` ({ id, type }),
 * so they work for any model the SharePoint integration knows about.
 */

export { default as DocumentFolderBrowser } from './DocumentFolderBrowser.vue';
export { default as FileDropEmptyState, type FileDropAction } from './FileDropEmptyState.vue';
export { default as FileableFilesPanel } from './FileableFilesPanel.vue';
export { default as FileableUploadSheet } from './FileableUploadSheet.vue';
export type {
  DocumentFolderListing,
  DocumentFolderRow,
  DocumentProblem,
  DocumentStatusFilter,
  FileableFileItem,
} from './types';
