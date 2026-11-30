# RepairTrack shared design system

This document records the **current implementation baseline**. The proposed visual direction and reusable rules for future refinements are maintained separately in the [visual design specification](visual-design-spec.md) and [visual reference board](visual-reference-board.md).

The application remains framework-agnostic and uses its existing PHP views, CSS files and JavaScript behavior. Visual changes must not replace routes, page content, workflows, permissions or data logic.

## Current shared tokens

The values below are the current baseline from `css/base.css` and `css/workspace-design.css`. See the visual design specification for the full theme table and the known Ember/Linen duplication.

| Token | Current baseline | Use |
|---|---|---|
| Primary / accent | `#a16207` | Main actions and selected controls |
| Strong primary | `#451a03` | High-emphasis text and borders |
| Soft primary | `#fde68a` | Selected and muted surfaces |
| Surface | `#fef3c7` | Cards, panels, sidebars |
| Canvas | `#fffbeb` | Light workspace background |
| Text | `#1c0d02` | Main foreground |
| Border | `#b7791f` | Control and panel boundaries |
| Success | `#16a34a` | Positive states |
| Warning | `#d97706` | Warning states |
| Danger | `#dc2626` | Errors and destructive states |

The current global UI font is Georgia / Times New Roman; code-like values use the system monospace stack. Spacing uses 4, 8, 12, 16, 24, 32 and 48px. Shared radii start at 4px, 8px and 12px. Existing transition timings vary by component; future motion guidance is proposed in the visual specification.

## Existing application rules

- Preserve existing content, labels, routes, actions, data fetching and interaction behavior.
- Restyle in place; do not replace real screens with placeholders or remove features to simplify the layout.
- Use operational dashboard composition for staff workspaces: visible metrics, focused data panels, contextual filters/actions and responsive navigation.
- Keep the public landing page editorial and customer-focused; keep customer tracking task-focused.
- Keep tables, search, pagination, status labels, legends and drill-down actions available.
- Status colors are semantic and always paired with readable labels: received (blue), diagnosing (amber), awaiting parts (orange), in repair (purple), ready for pickup (green), out for delivery (teal), and completed/delivered (gray).
- Design mobile-first. Preserve fixed mobile navigation, reachable actions, table reading order and appropriate narrow-screen record presentation.
- Provide visible keyboard focus, clear field labels and actionable errors. Target WCAG 2.2 AA contrast; do not rely on color alone.
- Honor reduced-motion and reduced-transparency preferences.

## Implementation map

- `css/base.css`: shared semantic tokens, font stack, selection and focus baseline.
- `css/dashboard.css`: legacy admin shell, dashboard cards and intake form surfaces.
- `css/workspace-design.css`: shared staff shell, responsive navigation, theme tokens and form surfaces.
- `css/workspace.css`: queue tables, status board, status chips and reporting components.
- `css/public.css` and `css/landing.css`: customer tracking and public landing presentation.
- `css/login.css`: staff sign-in surface while retaining the existing background media.
- `js/workspace-design.js`: appearance preference behavior.

## Verification gate

After each visual pass, verify that all original sections and actions remain present; test 1440px, 1024px, 768px, 390px and 320px layouts; check keyboard focus, text overflow, form errors, loading/empty states, reduced motion, reduced transparency and contrast. Do not describe a screen as verified until browser evidence confirms it.

Automated screenshots are not human usability acceptance or a full accessibility certification. See the [visual design specification](visual-design-spec.md) for the complete acceptance checklist.
