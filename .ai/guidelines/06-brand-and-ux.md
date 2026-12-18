# Brand and UX

Brand primary colour is `#149EE2` (Protrixx Tech Solutions). Define tokens once in `resources/css/tokens.css`, mapped into the Tailwind theme. Never use raw hex values in components.

| Token | Value | Use |
|---|---|---|
| primary-500 | `#149EE2` | Large decorative fills, chart series, accent bars, dark-mode accents |
| primary-50, 100, 200, 300, 400 | `#ECF8FD`, `#D5EFFB`, `#ABDEF8`, `#72C8F3`, `#3AB2EE` | Tints, hovers, focus ring on dark |
| primary-600 | `#1183BB` | Large text only (4.21:1 on white) |
| primary-700 | `#0D6996` | Solid buttons with white text (6.04:1), links, small text on white |
| primary-800, 900 | `#0A4F70`, `#073850` | Hover and pressed states, headings on tinted backgrounds |
| ink | `#0B1B2B` | Text on bright primary fills (5.82:1 on `#149EE2`) |
| dark-surface | `#0C1322` | Dark-mode base |

- White text on `#149EE2` is 2.99:1 and fails WCAG AA. Never put white text or icons on primary-500.
- Light and dark modes are both supported. Body text meets 4.5:1 and component edges 3:1 in both.
- CBC performance levels (EE, ME, AE, BE) have their own colours, distinct from brand blue, and are always shown with a text label.
- Per-school branding (logo, accent) applies to generated documents and the parent portal header only. School accent colours are auto-darkened until they pass contrast checks.
- An automated contrast test over every token pair fails CI below AA.
- Mobile-first, keyboard-first, low-data. English and Kiswahili for every user-facing string through `lang/`. WCAG 2.1 AA. Print views (reports, receipts, statements, ID cards) must print cleanly on A4.
- Role-based home screens: a bursar, a class teacher and a head teacher see different first actions. Every list has search, filters, export and a useful empty state. Errors say what happened and how to fix it.
