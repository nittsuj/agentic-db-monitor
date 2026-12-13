# ADR 0005: Tailwind CSS + Flux UI with Custom Design Tokens

## Status
**Accepted**

## Context & Problem Statement
The UI must look consistent across eight pages, support light and dark themes, meet WCAG AA contrast, and work offline inside the desktop app. Livewire (ADR 0001) needs modals and form controls that keep working across server re-renders.

## Options Considered
1. **Bootstrap:** Quick to start, but dated look and heavy overrides to customise.
2. **Tailwind + shadcn:** Excellent components, but shadcn targets React and Vue, not Livewire.
3. **Tailwind CSS 4 + Flux UI:** Utility CSS through Vite, plus Livewire's own component library for modals and controls.

## Decision Outcome
**Chosen Option: Tailwind CSS 4 + Flux UI, themed with CSS custom properties**
Design tokens (`--adbm-*`: mint accent, pine ink, canvas, panel, danger, warning) live in `resources/css/app.css`, with a `.dark` override. A small set of component classes (`.card`, `.btn`, `.badge`, `.alert`, `.empty`, `.toast`) keeps pages consistent. Fonts (Space Grotesk, IBM Plex Sans, IBM Plex Mono) are bundled with `@fontsource`, not loaded from Google Fonts.

## Consequences
### Positive
- **One place to restyle:** changing a token restyles every page and both themes.
- **Offline:** bundled fonts and assets work in the desktop app without a network.
- **Livewire-native modals:** Flux modals survive re-renders.
### Negative
- **Two styling styles:** utility classes and component classes coexist; new UI should prefer the component classes.
- **Some inline styles remain** in older views and should move into component classes over time.
