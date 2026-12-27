---
paths:
  - 'app/Services/AdminNavigation/**'
  - 'resources/js/Components/Layouts/Shell/**'
---

# Shell

## Admin navigation is one server-side catalog
- `AdminNavigationCatalog` registers every workspace, section and create action once. The shell tabs, workspace picker, mobile Meniu, command palette, Veiksmai (ActionWindow; icon-only on mobile) and Visi skyriai all read it; never hand-write a second menu list.
- A section shows on `viewAny`, a create action on `create`. Hidden, never disabled.
- Nothing is reachable only through the palette, a tour or a hover.
- URLs don't change; the workspace is derived from the route via the catalog. A new admin index route must be registered, or deliberately excluded in the route-coverage test (`AdminNavigationCatalogTest`).
- The seven workspaces are Mano (`pradzia`), ViSAK, Rezervacijos, Svetainė, Organizacija, Sistema and Wiki, which is last and tagged experimental. The workspace picker is the only workspace switcher; it opens as a plain list of workspaces, and the pages of one fly out level with it only once it is hovered, focused or first tapped, and describes only Mano and ViSAK. Each workspace gets a pane of its own, which fades in while the last one fades out where it stood; a pane never moves. An entry with several pages opens them the same way in a third pane, or under the entry where a third pane does not fit. Below `md` a context bar (current workspace · section, opening a section switcher, plus search) replaces the top bar and section tabs; the bottom bar keeps Mano, Užduotys, Veiksmai (icon-only), Pranešimai and Meniu. A focused form still gets the top bar on phones — it hosts the form's editor bar.
- A page a notification or email links to must let the user finish the job there, on a phone.
- ViSAK is what happens in representation; Organizacija is who and what exists. Institucijos and Dokumentai sit in two workspaces, and the shell stays in the one the user came from.
- `Workspace::$menu` groups the sections into `MenuItem` entries and separators, and every shell menu reads it through `menuItems()`, so the section tabs and the workspace picker always list the same entries. A helper page (categories, types, a graph) joins the entry it helps; a new top-level entry needs a reason. An entry keeps its name in the tab on every page, its pages open on hover or from the chevron, lined up with the tab, and phones list them indented. Visi skyriai and the palette still list every section. Icons in the tabs and the workspace picker are neutral, brand only when current or open; the palette alone tints pages with their record family's colour (`sectionFamily`).
- One menu name never means two pages (`AdminNavigationCatalogTest`).
- Mokymosi kelias is a Wiki section, including the rep-facing step record; step management lives in Wiki → Turinio tvarkymas, beside the article library. A training appears as a crumb in the Mokymai tab. Wiki articles appear as a crumb in the Rodyklė tab; its chevron links back to Rodyklė A–Ž. Article creation and editing belong to Wiki → Biblioteka.

## Phone and desktop offer the same things, and controls answer alike
- The task count shows on the phone bottom bar and Meniu only; the workspace picker and section tabs stay without it, since Pradžia lists the tasks.
- What the account menu offers (links, language, theme, accessibility, tour) comes from `useShellAccountActions`, which the phone Meniu reads too; Meniu also links to Visi skyriai. Add an item there, not in one menu. Impersonation and the staging details are there too; while impersonating, the account button and the phone Meniu item are marked amber.
- `AdminShell`'s `shell-chrome` paints the bars, which have no ground of their own: `u-shell-chrome` (`admin/surface.css`): the page's own solid colour, and glass only over the winter sky. Panel glass drops text far under 4.5:1 there, so it is denser. The ground never changes on scroll, which reads as flicker.
- The open workspace, tab and bottom-bar item are brand-coloured, also on hover (the workspace picker in its icon only, on a neutral button), and the current link carries `aria-current`. Every control has a visible focus outline, and a menu opened by keyboard returns focus to its trigger.
