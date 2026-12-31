/**
 * Generic, domain-free building blocks for admin pages.
 *
 * Everything exported here is safe to use anywhere: no `route()` calls, no
 * `App.Entities.*` types, no knowledge of a particular model. A component that
 * needs either of those belongs in an entity folder (`Duties/`, `Institutions/`,
 * …) where it can compose these instead.
 *
 * See `resources/js/Components/CLAUDE.md` for the tier rules and a
 * "what do I reach for" decision table.
 */

export { default as ChangeMark } from './ChangeMark.vue';
export { default as InfoHint } from './InfoHint.vue';
export { default as DatedTimeline } from './DatedTimeline.vue';
export { default as DateBadge } from './DateBadge.vue';
export { default as EntityLinkCard } from './EntityLinkCard.vue';
export { default as NavigationTiles } from './NavigationTiles.vue';
export type { NavigationTileItem } from './NavigationTiles.vue';
export { default as OverviewSection } from './OverviewSection.vue';
export { default as OverviewStatusList } from './OverviewStatusList.vue';
export { default as ContextFact } from './ContextFact.vue';
export { default as ContextFacts } from './ContextFacts.vue';
export { default as PreviewChipList } from './PreviewChipList.vue';
export type { PreviewChipItem } from './PreviewChipList.vue';
export { default as PreviewFact } from './PreviewFact.vue';
export { default as PreviewFacts } from './PreviewFacts.vue';
export { default as PreviewPane } from './PreviewPane.vue';
export { default as PreviewSection } from './PreviewSection.vue';
export { LIVE_WASH_CLASS } from './liveWash';
export { default as RecordAlert } from './RecordAlert.vue';
export { default as RecordFactStrip } from './RecordFactStrip.vue';
export type { RecordFact } from './RecordFactStrip.vue';
export { default as RecordNextActions } from './RecordNextActions.vue';
export type { RecordNextAction } from './RecordNextActions.vue';
export { default as RecordStatusMenu } from './RecordStatusMenu.vue';
export { default as SectionHeaderAction } from './SectionHeaderAction.vue';
export { default as SectionHeading } from './SectionHeading.vue';
export { default as StatusMark } from './StatusMark.vue';
export { default as StatusBadge } from './StatusBadge.vue';
export { default as StatusText } from './StatusText.vue';
export { default as DocsLink } from './DocsLink.vue';
export { default as EmptyState } from './EmptyState.vue';
export { default as FocusModeFrame } from './FocusModeFrame.vue';
export { default as CollectionSkeleton } from './Skeletons/CollectionSkeleton.vue';
export { default as RecordSkeleton } from './Skeletons/RecordSkeleton.vue';
export { default as FormSkeleton } from './Skeletons/FormSkeleton.vue';
export { default as SectionCardSkeleton } from './Skeletons/SectionCardSkeleton.vue';
export { default as TopProgressBar } from './TopProgressBar.vue';
export { default as ChangeSummary } from './ChangeSummary.vue';
export { default as ConfirmDialog } from './ConfirmDialog.vue';
export { default as FormDangerZone } from './FormDangerZone.vue';
export { default as SheetForm } from './SheetForm.vue';
export { default as FormSection } from './FormSection.vue';
export { default as FormRequiredNote } from './FormRequiredNote.vue';
export { default as FormCallout } from './FormCallout.vue';
export { default as FormPanel } from './FormPanel.vue';
export { default as FormCheckboxRow } from './FormCheckboxRow.vue';
export { default as FormToggleRow } from './FormToggleRow.vue';
export { default as FormSegmentedControl } from './FormSegmentedControl.vue';
export { default as FillActionButton } from './FillActionButton.vue';
export { default as FormFillActions } from './FormFillActions.vue';
export type { FormFillAction } from './FormFillActions.vue';
export { default as FieldHistoryDisclosure } from './FieldHistoryDisclosure.vue';
export type { FormSegmentOption } from './FormSegmentedControl.vue';

export { default as SectionCard } from './SectionCard.vue';

export { default as ModelTimestamps } from './ModelTimestamps.vue';

export { default as RecordActionMenu } from './RecordActionMenu.vue';
export { default as TabStrip } from './TabStrip.vue';
export { default as FormLocaleSwitch } from './FormLocaleSwitch.vue';
