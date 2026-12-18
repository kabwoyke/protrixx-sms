# Kenyan domain invariants

- CBC levels: Pre-Primary (PP1, PP2), Lower Primary (Grades 1-3), Upper Primary (Grades 4-6), Junior School (Grades 7-9), Senior School (Grades 10-12). Senior pathways: STEM, Social Sciences, Arts and Sports Science. Which levels a school offers is per-school configuration.
- 8-4-4 legacy: only Form 4 is live in 2027 and the last KCSE is 2027. Std 1-8 and KCPE are archive-only.
- CBC performance levels are EE, ME, AE, BE, each split in two (eight levels). KJSEA has no aggregate score. Ranking is off by default for CBC and on by default for 8-4-4, as a per-school toggle.
- All scales, bands, points and weightings are versioned data in `grading-spec/` schemes. Reports pin the scheme version they used. Never hardcode them anywhere else.
- Three terms per year; the calendar is data set per year.
- Identifiers: admission number (configurable format), NEMIS UPI, KNEC assessment number, birth certificate number, TSC number for staff. All optional until issued.
- Fees are built from vote heads. Each school uses its own M-Pesa paybill or till; Protrixx never holds school money.
- Fee-clearance gating of reports is a school setting, default off.
- Load the cbc-assessment, kcse-8-4-4, fees-and-ledger, mpesa-daraja or data-protection-kenya skill for details before working in those areas.
