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
- The seven workspaces are Mano (`pradzia`), ViSAK, Rezervacijos, Svetainė, Organizacija, Sistema and Wiki, which is last and tagged experimental. The workspace picker is the only workspace switcher; it opens as a plain list of workspaces, and the pages of one fly out level with it only once it is hovered, focused or first tapped, and describes only Mano and ViSAK. Below `md` a context bar (current workspace · section, opening a section switcher, plus search) replaces the top bar and section tabs; the bottom bar keeps Mano, Užduotys, Veiksmai (icon-only), Pranešimai and Meniu. A focused form still gets the top bar on phones — it hosts the form's editor bar.
- A page a notification or email links to must let the user finish the job there, on a phone.
- A section may carry `children` (`SectionLink`, each with its own visibility) for sibling pages that share it. The tab then shows the active child's label, or a trail crumb, with a chevron listing every child; on phones the switcher and Meniu list them. Use it instead of in-page tab rows.
- Mokymosi kelias is a plain Pradžia section, including the rep-facing step record; step management lives in Organizacija → Kelio žingsniai. Wiki articles appear as a crumb in the Rodyklė tab; its chevron links back to Rodyklė A–Ž. Article creation and editing belong to Wiki → Biblioteka.

## Phone and desktop offer the same things, and controls answer alike
- The task count shows on the phone bottom bar and Meniu only; the workspace picker and section tabs stay without it, since Pradžia lists the tasks.
- What the account menu offers (links, language, theme, accessibility, tour) comes from `useShellAccountActions`, which the phone Meniu reads too; Meniu also links to Visi skyriai. Add an item there, not in one menu.
- `AdminShell`'s `shell-chrome` paints the bars, which have no ground of their own: the panel glass (`bg-card/25`) at the top of a page, `bg-background/85` once content scrolls under it, because lighter drops muted text under 4.5:1 over a photo.
- The open workspace, tab and bottom-bar item are brand-coloured, also on hover (the workspace picker in its icon only, on a neutral button), and the current link carries `aria-current`. Every control has a visible focus outline, and a menu opened by keyboard returns focus to its trigger.
