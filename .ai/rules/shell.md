---
paths:
  - 'app/Services/AdminNavigation/**'
  - 'resources/js/Components/Layouts/Shell/**'
---

# Shell

## Admin navigation is one server-side catalog
- `AdminNavigationCatalog` registers every workspace, section and create action once. Every menu reads it (tabs, workspace picker, mobile Meniu, palette, Veiksmai, Visi skyriai); never hand-write a second list.
- A section shows on `viewAny`, a create action on `create`. Hidden, never disabled. Nothing is reachable only through the palette, a tour or a hover.
- URLs don't change; the workspace is derived from the route. A new admin index route is registered or deliberately excluded, and one menu name never means two pages (`AdminNavigationCatalogTest`).
- `Workspace::$menu` groups sections into `MenuItem` entries, read through `menuItems()` by every shell menu. A helper page (categories, types, a graph) joins the entry it helps; a new top-level entry needs a reason. An entry keeps its name in the tab on every page.

## Workspaces
- The seven are Mano (`pradzia`), ViSAK, Rezervacijos, Svetainė, Organizacija, Sistema and Wiki, which is last and tagged experimental. ViSAK is what happens in representation; Organizacija is who and what exists.
- A page may be listed in several workspaces, and the shell stays in the one the user came from. `Section::borrowed()` marks a guest listing (Nariai, Pareigybės and Institucijos in Svetainė, every type and category in Sistema): it never opens the workspace on its own, and a direct link goes to the page's own workspace.
- Mokymosi kelias is a Wiki section, the rep's step record included. Step management belongs to Wiki → Turinio tvarkymas, articles to Wiki → Biblioteka; an open article is a crumb in the Rodyklė tab, a training in Mokymai.
- The workspace picker is the only switcher. It opens as a plain list, describes only Mano and ViSAK, and shows a workspace's pages once it is hovered, focused or first tapped. The pane stays open between workspaces and glides to the hovered one, resizing to its pages (`usePaneGlide`). An entry with several pages opens a third pane, or opens under itself where that does not fit.

## Phone and desktop offer the same things
- Below `md` a context bar (workspace · section, plus search) replaces the top bar and tabs; the bottom bar keeps Mano, Užduotys, Veiksmai (icon-only), Pranešimai and Meniu. A focused form keeps the top bar, which hosts its editor bar.
- A page a notification or email links to must let the user finish the job there, on a phone.
- Pulling the page down on a touch screen refreshes it (`usePullToRefresh`), except in a focused form or under an open overlay. A list with its own source joins through `onPageRefresh`.
- The top bars are `fixed` at every width, and solid in the installed app on phones and tablets: iOS and iPadOS blur the top edge of a page that has no such bar.
- The task count shows on the phone bottom bar and Meniu only, since Pradžia lists the tasks.
- Account items (links, language, theme, accessibility, tour, impersonation, staging details) come from `useShellAccountActions`, which the phone Meniu reads too. Add an item there, not in one menu. Meniu also links to Visi skyriai. While impersonating, both entry points are marked amber.

## Look
- `shell-chrome` paints the bars with `u-shell-chrome` (`admin/surface.css`): the page's own colour, and denser glass only over the winter sky, where panel glass drops text under 4.5:1. The ground never changes on scroll.
- The open workspace, tab and bottom-bar item are brand-coloured, also on hover (in the picker, the icon only), and the current link carries `aria-current`. Other icons are neutral; only the palette tints pages by family (`sectionFamily`).
- Every control has a visible focus outline, and a menu opened by keyboard returns focus to its trigger.
