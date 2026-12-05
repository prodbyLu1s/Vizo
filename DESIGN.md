---
name: Vizo
description: Vietnamese learning and assessment interfaces in the approved Vizo visual system.
colors:
  page: "#f5f7f8"
  surface: "#fff"
  raised: "#eaf1f5"
  text: "#233142"
  muted: "#4c6574"
  border: "#cbd9e1"
  primary: "#245547"
  on-primary: "#f3f8f6"
  accent: "#285f78"
  danger: "#a52b3b"
  warning: "#8c4d18"
  focus: "#286f96"
  success-bg: "#e2f1e9"
  warning-bg: "#f7ecdc"
  page-dark: "#14232e"
  surface-dark: "#203440"
  raised-dark: "#2a4151"
  text-dark: "#eaf0f3"
  muted-dark: "#b9cad4"
  border-dark: "#3d5667"
  primary-dark: "#c3e7dc"
  on-primary-dark: "#173d36"
  accent-dark: "#a5def1"
  danger-dark: "#f2adb6"
  warning-dark: "#f2c793"
  focus-dark: "#a5def1"
  success-bg-dark: "#244d43"
  warning-bg-dark: "#4c3e2b"
  identity-green: "#184b3a"
  identity-on-green: "#fff"
  identity-blue: "#294657"
  identity-on-blue: "#eef5f8"
  identity-blue-muted: "#c9e0eb"
typography:
  display:
    fontFamily: "Playfair Display, Georgia, serif"
    fontSize: "3rem"
    fontWeight: 600
    lineHeight: 1.2
    letterSpacing: "-0.025em"
  home-heading:
    fontFamily: "Playfair Display, Georgia, serif"
    fontSize: "3.5rem"
    fontWeight: 600
    lineHeight: 1.15
    letterSpacing: "-0.025em"
  headline:
    fontFamily: "Inter, system-ui, sans-serif"
    fontSize: "1.25rem"
    fontWeight: 700
    lineHeight: 1.4
  title:
    fontFamily: "Inter, system-ui, sans-serif"
    fontSize: "1rem"
    fontWeight: 700
    lineHeight: 1.6
  exam-title:
    fontFamily: "Inter, system-ui, sans-serif"
    fontSize: "1.3rem"
    fontWeight: 700
    lineHeight: 1.2
    letterSpacing: "-0.025em"
  question:
    fontFamily: "Inter, system-ui, sans-serif"
    fontSize: "1.2rem"
    fontWeight: 600
    lineHeight: 1.6
  body:
    fontFamily: "Inter, system-ui, sans-serif"
    fontSize: "1rem"
    fontWeight: 400
    lineHeight: 1.6
  button:
    fontFamily: "Inter, system-ui, sans-serif"
    fontSize: "0.9rem"
    fontWeight: 600
    lineHeight: 1.4
  navigation:
    fontFamily: "Inter, system-ui, sans-serif"
    fontSize: "0.9rem"
    fontWeight: 600
    lineHeight: 1.6
  label:
    fontFamily: "Inter, system-ui, sans-serif"
    fontSize: "0.88rem"
    fontWeight: 600
    lineHeight: 1.6
  field:
    fontFamily: "Inter, system-ui, sans-serif"
    fontSize: "0.88rem"
    fontWeight: 400
    lineHeight: 1.6
  small:
    fontFamily: "Inter, system-ui, sans-serif"
    fontSize: "0.85rem"
    fontWeight: 400
    lineHeight: 1.6
  badge:
    fontFamily: "Inter, system-ui, sans-serif"
    fontSize: "0.75rem"
    fontWeight: 600
    lineHeight: 1.6
rounded:
  badge: "5px"
  question-nav: "7px"
  field: "8px"
  control: "9px"
  panel: "14px"
  dialog: "16px"
spacing:
  tight: "8px"
  control-gap: "12px"
  inset-small: "16px"
  group: "20px"
  block: "24px"
  panel: "28px"
  question: "32px"
components:
  button-primary:
    backgroundColor: "{colors.primary}"
    textColor: "{colors.on-primary}"
    typography: "{typography.button}"
    rounded: "{rounded.control}"
    padding: "11px 19px"
  button-secondary:
    backgroundColor: "{colors.surface}"
    textColor: "{colors.text}"
    typography: "{typography.button}"
    rounded: "{rounded.control}"
    padding: "11px 19px"
  button-secondary-hover:
    backgroundColor: "{colors.raised}"
    textColor: "{colors.text}"
  button-danger:
    backgroundColor: "{colors.surface}"
    textColor: "{colors.danger}"
    typography: "{typography.button}"
    rounded: "{rounded.control}"
    padding: "11px 19px"
  text-field:
    backgroundColor: "{colors.surface}"
    textColor: "{colors.text}"
    typography: "{typography.field}"
    rounded: "{rounded.field}"
    padding: "11px 13px"
    width: "100%"
  navigation:
    backgroundColor: "{colors.surface}"
    textColor: "{colors.muted}"
    typography: "{typography.navigation}"
  badge:
    backgroundColor: "{colors.raised}"
    textColor: "{colors.muted}"
    typography: "{typography.badge}"
    rounded: "{rounded.badge}"
    padding: "4px 9px"
  badge-success:
    backgroundColor: "{colors.success-bg}"
    textColor: "{colors.primary}"
    rounded: "{rounded.badge}"
    padding: "4px 9px"
  badge-warning:
    backgroundColor: "{colors.warning-bg}"
    textColor: "{colors.warning}"
    rounded: "{rounded.badge}"
    padding: "4px 9px"
  panel:
    backgroundColor: "{colors.surface}"
    textColor: "{colors.text}"
    rounded: "{rounded.panel}"
    padding: "28px"
  answer-option:
    backgroundColor: "{colors.surface}"
    textColor: "{colors.text}"
    rounded: "{rounded.control}"
    padding: "17px 18px"
  answer-option-selected:
    backgroundColor: "{colors.success-bg}"
    textColor: "{colors.text}"
    rounded: "{rounded.control}"
    padding: "17px 18px"
  save-status:
    backgroundColor: "{colors.success-bg}"
    textColor: "{colors.primary}"
    rounded: "{rounded.field}"
    padding: "13px 16px"
  save-status-warning:
    backgroundColor: "{colors.warning-bg}"
    textColor: "{colors.warning}"
    rounded: "{rounded.field}"
    padding: "13px 16px"
  question-nav:
    backgroundColor: "{colors.surface}"
    textColor: "{colors.muted}"
    rounded: "{rounded.question-nav}"
---

# Design System: Vizo

## Overview

Vizo uses the approved cool surfaces, green controls, blue accents, Inter interface text and Playfair Display page titles. This document records the implemented system; it does not establish a new metaphor or replace the existing identity. The supplied blue monochrome Đông Sơn drum artwork remains the identity image on the home introduction and student entry surface.

Interfaces are readable and restrained, with a compact shared header, clear title hierarchy, bordered content regions and enough separation for the current question, timer and storage status to be found quickly. Light is the first-visit default. Saved light, dark or system preferences apply across routes, together with the larger-text and reduced-motion options. Every route includes the shared footer and copyright.

**Key Characteristics:**

- Cool page, surface and raised tones with green primary actions and blue navigation accents.
- Playfair Display for page titles; Inter for controls, questions, data and operational headings.
- Soft rectangular controls, bordered panels and explicit text for progress and save states.
- Shared theme, accessibility preferences, header and footer across student and teacher work.

Source authority: `public/assets/app.css` and `public/assets/fonts.css` supply the implemented tokens; `public/assets/preferences.js` supplies preference behavior. The frontmatter retains the approved earlier system, and all fourteen semantic color values in each light/dark set match the current app stylesheet. The web implementation adds task-specific compositions and states within that system. This branch covers the TSK-04–07 code-led extension described in `PRODUCT.md` and `.impeccable/surfaces/assessment.md`; it does not establish a new visual world.

## Colors

The palette combines cool neutral surfaces with green actions and blue orientation cues. Frontmatter names without a suffix are the light values; matching `-dark` entries are the dark equivalents. Runtime CSS keeps the unsuffixed property names and swaps their values on the root theme attribute. These are paired theme values, not an additional accent palette.

### Primary

- **Green control / Pale green control:** `primary` and `on-primary` color primary actions, selected answer boundaries, answered question indicators and successful storage messages. Their dark counterparts preserve the same roles.
- **Soft green success:** `success-bg` provides the selected-answer and successful-status fill.
- **Vizo mark green:** `identity-green` with `identity-on-green` is the fixed brand-mark treatment used in both themes.

### Secondary

- **Blue accent:** `accent` identifies links and active navigation. `focus` supplies the global keyboard-focus outline.
- **Drum blue:** `identity-blue`, `identity-on-blue` and `identity-blue-muted` belong to the illustrated home and entry regions. The entry action uses the existing dark-theme green pair against this blue surface.

### Tertiary

- **Error red:** `danger` identifies destructive actions, failed storage and the urgent timer state.
- **Warning brown / Soft warning:** `warning` and `warning-bg` identify offline, failed-save and warning messages. Error messages may combine the warning fill with danger text, as implemented.

### Neutral

- **Cool page:** `page` is the shared canvas and footer background.
- **Content surface:** `surface` holds header, controls, question panels and data regions.
- **Raised cool tone:** `raised` supplies hover fills and quiet informational regions.
- **Ink / Supporting ink:** `text` and `muted` separate primary content from supporting information.
- **Cool border:** `border` defines panels, table rules, controls and dividers.

**The Shared Theme Rule.** Use the existing semantic CSS properties for interface colors so the saved light/dark/system preference reaches every route. Retain the fixed identity colors only where the source already uses them.

Selection uses primary/on-primary; the caret uses accent; scrollbar thumb and track use border/page. Links have an underline offset (4px). The current implementation uses no synthesized tonal ramps; any future palette extension is a separate design decision.

## Typography

**Display Font:** Playfair Display with Georgia and serif fallbacks.

**Body Font:** Inter with system-ui and sans-serif fallbacks.

The locally served font files provide Inter regular, semibold and bold, plus Playfair Display semibold. All four use `font-display: swap`. The base is (16px); the larger-text preference changes the root to (18px), allowing rem-based type to scale.

### Hierarchy

- **Display:** the frontmatter display role is the default page title. The home introduction uses the home-heading role; authentication titles use a source override (3.3rem).
- **Headline / Title:** Inter gives sections and compact headings clear weight steps. The authentication panel title and role-block titles use a source override (1.6rem).
- **Exam title:** Inter replaces the serif for the compact operational exam heading. Questions use the question role; answer content remains regular Inter.
- **Body / Small:** body copy uses a comfortable line-height and a maximum paragraph measure (72ch). Metadata, table content and field labels have the smaller source sizes appropriate to their context.
- **Button / Label / Badge:** semibold Inter carries action labels, field labels and state names without forced uppercase.
- **Numerals:** timers, question navigation, score cells and metrics use tabular figures. The timer is bold (1.5rem) on desktop; the result score uses a larger bold value (3rem).

**The Operational Type Rule.** Preserve the Playfair page-title and Inter interface relationship; keep exam titles, question text, timers and table content in Inter.

At widths at or below (800px), the home title is (2.8rem), authentication title (2.4rem) and exam timer (1.2rem). At or below (480px), default page titles are (2.25rem), the home title (2.45rem), authentication title (2.1rem), exam title (1rem), question legend (1.05rem) and answer text (0.9rem). These are the final cascade values, not the earlier overridden home-title declarations.

## Layout

The shared shell is centered at `min(1184px, 100% - 64px)`. Page content has top/bottom padding (44px / 64px). The desktop header has a minimum height (84px). The shared footer uses a top border, horizontal content and vertical padding (26px), then stacks on narrow screens.

General workspaces use a flexible content column and sidebar (336px), with a gap (28px). The sidebar becomes (300px) at or below (1050px). The exam has its own flexible question column and sidebar (300px), separated by (26px). Authentication uses a flexible introduction beside a form column (440px), narrowed to (420px) at the intermediate breakpoint. These are existing composition variants, not a requirement that every route use two columns.

At or below (800px), the shell has side space (20px), the header wraps with a full-width scrollable navigation row, and workspaces stack. Exam timer and compact answered count precede the question. The save-status region comes next, then the question, then the full navigator and submit region. The desktop sidebar is sticky (22px from the top); mobile makes the exam heading sticky and keeps the sidebar content in the normal flow. The question navigator uses five columns on desktop, eight at the middle size and six at or below (480px).

At or below (480px), shell side space becomes (18px), panels use padding (22px), and the question panel uses padding (24px 18px). Form grids, entry actions, assignment articles and footer stack. Buttons expand where their task requires a full-width action.

Teacher assignments use the implemented desktop table with exam, class, submitted count, closing time and results columns. At or below (800px), the table yields to readable assignment articles. Other tables retain their explicit scroll regions rather than inheriting this route-specific transformation. The teacher dashboard retains a score distribution with its text data alternative.

## Elevation & Depth

Depth primarily comes from tonal separation and thin borders. Normal panels and controls have no shadow. The existing soft, offset shadow is reserved for native dialogs and the transient toast; the dark theme substitutes its own shadow value. Dialog backdrops dim the page without decorative blur. The same theme colors also reach SweetAlert2 confirmation surfaces.

### Shadow Vocabulary

- **Overlay light:** `0 18px 50px #0f233033`, used by dialogs and toast in the light theme.
- **Overlay dark:** `0 18px 50px #0006`, used by the same overlays in the dark theme.
- **Backdrop:** `#0a192b99`, the implemented native-dialog page dimming layer.

**The Border at Rest Rule.** Keep normal content panels defined by their cool border; use the existing shadow only for overlay and transient feedback roles.

The live site has background/border transitions for buttons and a background transition for save status (180ms ease-out). Reduced-motion preference removes transitions and animations. The shipped app stylesheet has no authored route or dialog entrance animation.

## Shapes

The shape vocabulary is soft rectangular: badge, question-nav, field, control, panel and dialog radii are recorded in frontmatter. Panels use a thin solid border (1px). Buttons and answer choices share the control radius; fields and storage messages use the field radius. Native dialogs and the home illustration region use the dialog radius. State badges remain compact rectangles rather than full pills.

The supplied blue drum image is clipped within the home and entry regions and uses the implemented luminosity blend. Home artwork opacity is (0.4), entry artwork opacity (0.24); the narrow home layout lowers it to (0.2). These treatments preserve the supplied monochrome identity rather than authoring new artwork.

## Components

### Buttons

Actions are semibold, rectangular and clearly named. Standard buttons use the frontmatter padding and a minimum height (48px). Small buttons use a minimum height (40px), padding (8px 13px) and type (0.8rem). Primary actions use green/on-green; secondary actions use surface/text with a cool border; danger actions use danger text and border. Secondary hover uses raised fill and muted border. The primary hover retains its green fill and applies the implemented brightness filter (0.94). Disabled buttons reduce opacity (0.55) and use the unavailable cursor.

All interactive controls retain the global keyboard focus: an outline (3px) in focus color with an offset (3px). This is independent of selected or current states.

### Inputs / Fields

Fields have a visible label, surface fill, text color and thin border, with a minimum height (48px). Labels and fields share the field rhythm: gap (8px), group margin (20px). Checkboxes and answer radios use the semantic primary accent and a square footprint (20px). Field errors use danger text; the implemented form-error container uses warning fill and field corners. Do not infer new input hover, loading or disabled treatments from the documentation samples.

### Navigation and Footer

The shared header combines the fixed Vizo mark, text brand, route navigation and preference/account actions. Navigation links use muted semibold text; the current route switches to accent text with an accent underline (2px). Mobile retains reachable navigation, theme and logout controls in a wrapped header.

The shared footer appears on every route, including authentication and exam routes. It carries the Vizo identity line, copyright and the existing home/help links. Its supporting text uses muted ink, and the narrow layout stacks the groups.

### Badges and Panels

Badges combine a short state label with neutral, success or warning fills and their matching semantic text. Use text to communicate state, not color alone. Panels use surface fill, the panel radius and thin cool border; internal padding follows the documented responsive values. Inline notes use raised fill and supporting ink. Empty-state content is centered with explanatory text. Loading skeletons use raised fill and no authored shimmer.

### Answer Options and Question Navigator

Each answer is a full-width label containing a real radio control, option letter and text. Hover uses raised fill. Selection uses success fill and a primary border. Answer labels and their text spans allow shrinking (`min-width: 0`); text spans use `overflow-wrap: anywhere`, while the option letter does not shrink. Question legends and result-review questions also allow wrapping anywhere. These final stylesheet rules apply at every width and keep long identifiers inside narrow mobile answer labels. The current question is separate from answered state: navigator buttons show a success/primary answered treatment and an accent outline (2px with 2px offset) for the current question. Keep the global focus ring as well. Navigation cells have a minimum height (40px).

### Save Status and Progress

Storage feedback is a persistent text region with polite live announcements. Server-confirmed, saving, pending and closed states use the implemented green treatment; offline and error use the warning fill, with error text using danger. An error offers “Thử lưu lại”; pending answers are cached when storage is available and synchronization is retried when connectivity returns. The current autosave and API have no revision or multi-tab conflict-recovery contract. The stylesheet retains an unused conflict-state selector; that selector does not establish runtime recovery behavior. Progress uses an explicit answered fraction, a thin native progress element (6px), question cells and a text legend. Mobile repeats the compact answered fraction before the question without removing the full navigator below.

**The Truthful Status Rule.** A server-save message requires server confirmation. Offline with an available local cache may say “Mất mạng · Đã lưu tạm”; when `cached=false`, show “Mất mạng · Chưa lưu được trên thiết bị” and retain the recovery warning. Do not style an unconfirmed save as a completed server save.

### Design Handoff Status

The runnable PHP application is the implementation record for this branch. `docs/API.md` records its repository API contract, and `docs/ASSET_PROVENANCE.md` records the reused artwork and fonts. The independent finish review in `.impeccable/review/finish-review.md` has disposition `ship` for the supplied captures and source-review scope; it does not claim rendered verification of every route or overlay. No Figma file was edited or compared for parity in this branch. This documentation pass changed no application source, API, copy or UI.

## Do's and Don'ts

### Do:

- **Do** use the existing semantic theme properties and shared preference behavior across every route.
- **Do** preserve Inter interface text, Playfair Display page titles and the Inter exam-heading exception.
- **Do** preserve the supplied blue monochrome drum artwork and its implemented clipping and opacity.
- **Do** keep time, answered count and truthful save status readable before the mobile question, with the complete navigator below it.
- **Do** retain visible keyboard focus, text state labels, larger text, reduced motion and chart data alternatives.
- **Do** include the shared footer and copyright on every route.

### Don't:

- **Don't** replace the Vizo visual identity or recolor the supplied drum artwork in gold.
- **Don't** create extra palette ramps, fonts, radius families or decorative motion as part of extending these documented surfaces.
- **Don't** place overlay shadows on ordinary content panels.
- **Don't** describe a local cache failure as a successful local save or a pending answer as server-confirmed.
