/** The sidebar: every root, group and entry in the order shown. A story's `title` is `<root>/<group>/<entry>`. */
export interface StoryGroup {
  /** A name from `@storybook/icons`. */
  icon: string;
  entries: string[];
}

export const taxonomy: Record<string, Record<string, StoryGroup>> = {
  'Shared': {
    Brand: { icon: 'StarHollowIcon', entries: ['Display heading', 'Media image', 'Ruled grid', 'Turtle loader'] },
    Controls: { icon: 'ButtonIcon', entries: ['Facet popover', 'Active filter chips', 'Load more button', 'Info popover', 'Photo lightbox', 'Accessibility settings', 'Dark mode button', 'Locale flag', 'StartFM player'] },
  },

  // What pages are built from.
  'Admin UI': {
    'Foundations': { icon: 'PaintBrushIcon', entries: ['Design tokens', 'Surfaces', 'Background', 'Skeletons', 'Entity type mark', 'Docs link'] },
    'Shell': { icon: 'SidebarIcon', entries: ['Navigation', 'Impersonate dialog', 'Staging details', 'Page tabs', 'Command palette', 'Navigation tiles', 'Toasts', 'Top progress bar', 'Live update mark'] },
    'Actions and status': { icon: 'LightningIcon', entries: ['Buttons and badges', 'Status badge', 'Segmented toggle', 'Avatars'] },
    'Overlays': { icon: 'BrowserIcon', entries: ['Dialog', 'Confirm dialog', 'Change summary', 'Bottom sheet', 'Menus and popovers', 'Menu rows', 'Preview', 'Spotlight popover'] },
    'Form fields': { icon: 'EditIcon', entries: ['Field', 'Field layout', 'Language switch', 'Selects', 'Search pickers', 'Date and time', 'Number field', 'Repeatable inputs', 'Highlights', 'Upload', 'Image gallery', 'Content list'] },
    'Page layouts': { icon: 'GridIcon', entries: ['Overview page', 'Collection page', 'Page form', 'Sheet form', 'Focus mode frame', 'Form panel', 'Cards and tabs', 'Unsaved changes', 'Empty state', 'Empty state turtle'] },
    'Lists and tables': { icon: 'ListUnorderedIcon', entries: ['Collection parts', 'Collection row', 'Pending links', 'Table cells', 'Last duty members'] },
    'Record parts': { icon: 'ProfileIcon', entries: ['Record header', 'Fact strip', 'Clamped text', 'Dated timeline', 'Action menu'] },
    'Text editors': { icon: 'ParagraphIcon', entries: ['Fields and blocks', 'Elements', 'Full-screen editor', 'Full-screen text block', 'Block picker', 'Comment', 'Meeting notes', 'Meeting notes outdated'] },
    'Charts': { icon: 'GraphBarIcon', entries: ['Building blocks', 'Charts', 'Meetings timeline', 'Structure graph', 'Content statistics', 'Views cell'] },
    'Action window': { icon: 'PlusIcon', entries: ['Screens', 'Flows'] },
  },

  // One group per subject: its list, then its record, then its forms and parts.
  'Admin': {
    'Home and account': { icon: 'HomeIcon', entries: ['Home page', 'Home parts', 'Notifications', 'Task list', 'Task row', 'Login', 'Profile', 'My roles', 'My duty term', 'Notification settings', 'Appearance'] },
    'Meetings': { icon: 'CalendarIcon', entries: ['Meeting list', 'Meeting', 'Meeting live changes', 'Meeting form', 'Agenda item list', 'Agenda item', 'Waiting agenda item', 'Agenda item form', 'Add agenda items', 'Votes form', 'Representative notes', 'File upload'] },
    'Goals and problems': { icon: 'FlagIcon', entries: ['Goal list', 'Goal', 'Goal form', 'Goal step form', 'Link goal', 'Problem list', 'Problem', 'Problem form', 'Problem summary', 'Link problem'] },
    'Institutions': { icon: 'StructureIcon', entries: ['Institution list', 'Institution', 'Institution form', 'Institution name', 'Relationship link', 'Link previous institution', 'Past members', 'Cadence form', 'Tenant form', 'Mailing list', 'Mailing list form', 'Mailing list source'] },
    'Archive and trash': { icon: 'TrashIcon', entries: ['Archive', 'Delete or archive', 'Deleted institution', 'Restore related records'] },
    'People': { icon: 'UsersIcon', entries: ['Member list', 'Member', 'Member form', 'Duty list', 'Duty', 'Duty form', 'Duty institution change', 'Duty holders', 'Link previous duty', 'Separate duty history', 'Assign member', 'Ex officio review'] },
    'Access': { icon: 'KeyIcon', entries: ['Permission matrix', 'Responsibility', 'Responsibility form', 'Responsibility holders', 'Duty responsibilities'] },
    'Reservations': { icon: 'TimeIcon', entries: ['Overview', 'Reservation list', 'Reservation', 'Reservation live changes', 'Reservation form', 'Reservation item form', 'Reservation item row', 'Cart', 'Decision', 'Merge'] },
    'Resources': { icon: 'BoxIcon', entries: ['Resource list', 'Resource', 'Resource form', 'Resource category list', 'Resource category form'] },
    'Content': { icon: 'DocumentIcon', entries: ['News list', 'News form', 'Page list', 'Page form', 'Calendar event list', 'Calendar event form', 'Banner list', 'Banner form', 'Quick link list', 'Quick link form', 'Home page form'] },
    'Navigation': { icon: 'MenuIcon', entries: ['Navigation page', 'Navigation builder', 'Navigation item form', 'Navigation menu form'] },
    'Files': { icon: 'FolderIcon', entries: ['Document list', 'File manager', 'File selector', 'File drop empty state'] },
    'Learning and wiki': { icon: 'BookIcon', entries: ['Wiki home', 'Knowledge item list', 'Knowledge item', 'Knowledge item form', 'Wiki subjects form', 'Learning path', 'Learning step', 'Learning step form', 'Learning step order', 'Learning sections form', 'Learning audience form'] },
    'Trainings': { icon: 'CertificateIcon', entries: ['Training list', 'Training'] },
    'Studies': { icon: 'CertificateIcon', entries: ['Study programme form', 'Study programme import', 'Study set form'] },
    'Registrations': { icon: 'FormIcon', entries: ['Form list', 'Registration form', 'Form builder', 'Form field', 'Form block settings'] },
    'Types and categories': { icon: 'CategoryIcon', entries: ['Directory', 'Institution and duty type list', 'Type', 'Type form', 'Event type list', 'Event type form', 'Event type order', 'Problem category list', 'Problem category form', 'Tag list', 'Tag form'] },
    'Statistics': { icon: 'GraphLineIcon', entries: ['Representation overview', 'ViSAK', 'Representation metrics', 'Website'] },
    'Settings': { icon: 'CogIcon', entries: ['Settings page', 'Site', 'Representation', 'Meetings', 'Cadences', 'Documents', 'Forms', 'Season', 'Key expiry', 'System purposes'] },
    'System': { icon: 'WrenchIcon', entries: ['Organisation overview', 'System overview', 'System status', 'Administration', 'Access denied', 'Support request', 'Support request form'] },
    'Processes': { icon: 'BranchIcon', entries: ['Agenda item handoff', 'Borrow an item'] },
    'Seasons': { icon: 'StarIcon', entries: ['Tree page', 'Eglutė', 'Ornaments', 'Countdown', 'Decoration', 'Phone home card', 'Account menu'] },
  },

  'Public': {
    Foundations: { icon: 'PaintBrushIcon', entries: ['Design tokens'] },
    Base: { icon: 'ComponentIcon', entries: ['Primitives', 'Page title band', 'Filter popover'] },
    Chrome: { icon: 'BrowserIcon', entries: ['Header and footer', 'Mobile navigation', 'Unit selector', 'Consent', 'Feedback popover'] },
    Blocks: { icon: 'GridIcon', entries: ['Catalog', 'Published composition', 'News', 'Calendar', 'Partner banners'] },
    Pages: { icon: 'DocumentIcon', entries: ['Home', 'Content page', 'Topic', 'Study sets'] },
    News: { icon: 'BookIcon', entries: ['Archive', 'Article page', 'Article layout'] },
    Calendar: { icon: 'CalendarIcon', entries: ['Event list', 'Event details', 'Event row', 'Event date label', 'Sync'] },
    Contacts: { icon: 'UsersIcon', entries: ['Directory', 'Category', 'Institution', 'Student representatives', 'Institution cards', 'Contact'] },
    Meetings: { icon: 'TimeIcon', entries: ['Directory', 'Meeting', 'Meeting row'] },
    Goals: { icon: 'FlagIcon', entries: ['Directory', 'Goal'] },
    Registrations: { icon: 'FormIcon', entries: ['Page', 'Form'] },
    Search: { icon: 'SearchIcon', entries: ['Site search', 'Documents', 'Document row'] },
  },
};

/** The nested form `storySorts` takes. */
export const storyOrder = Object.entries(taxonomy).flatMap(([root, groups]) => [
  root,
  Object.entries(groups).flatMap(([group, { entries }]) => [group, entries]),
]);
