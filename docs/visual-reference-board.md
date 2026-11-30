# RepairTrack visual reference board

**Working branch:** `MVP-Visual-System-2026-11-30`  
**Base checkpoint:** `cc62415b6528d9c2e0b27e0bd2b9465e58b8a254` from `MVP-Parallel-Integrity-Review-2026-11-30`  
**Status:** Reference board and proposed design direction; no application styles or behavior changed in this phase.

![RepairTrack visual reference board](visual-reference-board.svg)

## Direction

**Modern Industrial SaaS** — operational clarity with a recognizable repair-workshop identity. Use a restrained warm amber signature, clear neutral surfaces, crisp data presentation, and a separate dark Tide theme. The design should feel modern and deliberate without looking like a generic template or a flashy marketing dashboard.

The visual identity should support three different jobs:

- **Public customer experience:** calm, reassuring, editorial, and task-focused.
- **Staff operations:** compact, structured, information-dense but readable.
- **Admin oversight:** clear summaries, branch context, financial and operational data without decorative clutter.

## Existing theme baseline

These are the values currently declared in `css/workspace-design.css`, not newly invented palette values.

| Theme | Background | Panel | Accent | Main text | Border / line |
|---|---|---|---|---|---|
| Ember (system default) | `#fffbeb` | `#fef3c7` | `#a16207` | `#1c0d02` | `#b7791f` |
| Tide | `#0b0f1a` | `#121828` | `#7fa6ff` | `#eaf0ff` | `#52627c` |
| Linen | `#fffbeb` | `#fef3c7` | `#a16207` | `#1c0d02` | `#b7791f` |

**Finding to resolve before a theme implementation:** the current stylesheet gives Ember and Linen the same declared colors; Ember is the root/default token set and Linen repeats it. The JavaScript maps the system preference to `data-theme="ember"`, while the CSS has no separate explicit Ember selector. The board therefore does not pretend these are three visually distinct palettes. A later approved design pass should decide whether Ember becomes the warm branded theme and Linen becomes a quieter neutral theme, while preserving user preferences and checking contrast.

## Reference sources

These are inspiration and pattern libraries, not instructions to copy a particular site's branding or layout.

| Reference | What to study | Link |
|---|---|---|
| Awwwards | Editorial composition, restrained motion, transitions, visual storytelling | [awwwards.com](https://www.awwwards.com/) |
| Land-book | Landing-page hierarchy, section rhythm, typography and hero composition | [land-book.com](https://land-book.com/) |
| Mobbin | Real product workflows, responsive navigation, forms, tables and dialogs | [mobbin.com](https://mobbin.com/) |
| SiteInspire | Minimal layouts, whitespace, typographic hierarchy | [siteinspire.com](https://www.siteinspire.com/) |
| One Page Love | Landing-page section patterns and responsive storytelling | [onepagelove.com](https://onepagelove.com/) |
| shadcn/ui | Practical component anatomy, form states, tables, menus and dialogs | [ui.shadcn.com](https://ui.shadcn.com/) |
| Framer Templates | Modern marketing-site composition and motion ideas | [framer.com/marketplace/templates](https://www.framer.com/marketplace/templates/) |

## Existing RepairTrack evidence to compare against

Use these actual application screenshots as the baseline when reviewing the board. They are from the fictional-data CI browser suite; they are not a replacement for local Windows/XAMPP screenshots or human UAT.

- [Admin dashboard mobile screenshots](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/46350268506)
- [Public tracking browser screenshots](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/46350268506)
- [Staff workspace screenshots](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/46350268509)
- [Bill void/reissue dialogue screenshots](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/46350268509)
- [COD delivery dialogue screenshots](https://github.com/J0H-K3R-M4N-M44/ReTrack-by-J.K.-Maaslom/actions/runs/46350268509)

## Visual decisions proposed for review

1. Keep the existing PHP views and role-specific information architecture.
2. Make the staff shell feel like a cohesive application: strong page title, predictable toolbar, one primary list or board, and clearly grouped secondary information.
3. Use bento composition only for overview metrics and genuinely independent summaries—not for every operational page.
4. Use solid surfaces for data-heavy cards and tables. Reserve glass/transparency for the sticky top bar, menus, and overlays.
5. Use a sans-serif UI font stack as a proposal for improved scanning, with tabular/monospaced styling reserved for ticket codes, identifiers and numeric values. Do not load an external font until approved.
6. Keep status colors semantic and always pair them with visible text.
7. Use motion to clarify state changes, not to decorate routine work.
8. Keep the landing page expressive and editorial, but the tracking portal calm and direct.

## Out of scope for this board

- No new workflows, roles, permissions, database tables or payment methods.
- No replacement of real application screens with mock data or interactive demos.
- No broad JavaScript framework migration.
- No changes to UAT source, production, or the existing customer/financial/custody rules.
- No claim that the proposed appearance is already implemented or accessibility-certified.

See [the reusable visual design specification](visual-design-spec.md) for implementation rules and acceptance gates.
