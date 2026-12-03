# RepairTrack shared design system

The shared visual source of truth is the **Untitled (Workspace) Design System** supplied for this project. The implementation is framework-agnostic and uses the existing PHP/CSS structure; it does not replace page content, routes, workflows, or data logic.

## Tokens

| Token | Value | Use |
|---|---|---|
| Primary | `#a16207` | Main actions and selected controls |
| Strong primary | `#451a03` | High-emphasis text and borders |
| Soft primary | `#fde68a` | Selected and muted surfaces |
| Surface | `#fef3c7` | Cards, panels, sidebars |
| Surface muted | `#fde68a` | Secondary surface |
| Text | `#1c0d02` | Main foreground |
| Border | `#78350f` | Control and panel boundaries |
| Success | `#16a34a` | Positive states |
| Warning | `#d97706` | Warning states |
| Danger | `#dc2626` | Errors and destructive states |

Typography uses Georgia for UI and display text. Monospaced values use the system monospace stack. The spacing scale is 4, 8, 12, 16, 24, 32 and 48px. Radius values are 4px, 8px and 12px. Standard transitions stay between 120ms and 260ms.

## Application rules

- Preserve existing content, labels, routes, actions, data fetching and interaction behavior.
- Restyle in place; do not replace real screens with placeholders or remove features to simplify the layout.
- Use operational dashboard composition for admin, technician, manager and cashier workspaces: visible metrics, focused data panels, contextual filters/actions and responsive navigation.
- Keep the public landing page editorial and customer-focused; keep customer tracking task-focused. Shared tokens apply, but their information architecture is not converted into an admin dashboard.
- Keep tables, search, pagination, status labels, legends and drill-down actions available.
- Status colors are semantic and always paired with readable labels: received (blue), diagnosing (amber), awaiting parts (orange), in repair (purple), ready for pickup (green), out for delivery (teal), and completed/delivered (gray).
- Design mobile-first. Preserve fixed mobile navigation, reachable actions, table reading order and horizontal table scrolling/card conversion where needed.
- Provide visible keyboard focus, clear field labels and actionable errors. Meet WCAG 2.2 AA contrast; do not rely on color alone.
- Honor reduced-motion and reduced-transparency preferences.

## Implementation map

- `css/base.css`: shared semantic tokens, font stack, selection and focus baseline.
- `css/dashboard.css`: legacy admin shell, dashboard cards and intake form surfaces.
- `css/workspace-design.css`: shared staff shell, responsive navigation, theme tokens and form surfaces.
- `css/workspace.css`: queue tables, status board, status chips and reporting components.
- `css/public.css` and `css/landing.css`: customer tracking and public landing presentation.
- `css/login.css`: staff sign-in surface while retaining the existing background media.
- `js/workspace-design.js`: appearance preference behavior; the system default now resolves to the warm amber theme. The optional Tide theme remains available.

## Verification gate

After each visual pass, verify that all original sections and actions remain present; test 1440px, 768px, 390px and 320px layouts; check keyboard focus, text overflow, form errors, loading/empty states, reduced motion, and contrast. Do not describe a screen as verified until browser evidence confirms it.
