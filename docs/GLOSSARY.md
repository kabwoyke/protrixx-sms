# Glossary

Kenyan education and finance terms used in this project. Definitions are working definitions from general knowledge and PLAN.md; **anything touching grading, fees or law must be confirmed against the official sources in `docs/reference/`** before it is built.

## Curriculum and levels

| Term | Meaning |
|---|---|
| **CBC / CBE** | Competency Based Curriculum (also called Competency Based Education). The primary curriculum in this system. |
| **8-4-4** | The legacy system: 8 years primary, 4 years secondary, 4 years university. Only Form 4 is live in 2027; the last KCSE is in 2027. Kept as a lean legacy mode plus archive import. |
| **PP1, PP2** | Pre-Primary 1 and 2. |
| **Lower Primary** | Grades 1 to 3. |
| **Upper Primary** | Grades 4 to 6. |
| **Junior School** | Grades 7 to 9. |
| **Senior School** | Grades 10 to 12, organised in pathways. |
| **Pathway** | A Senior School track: STEM, Social Sciences, Arts and Sports Science. Which a school offers is per-school configuration. |
| **Learning area** | A CBC subject. |
| **Strand / sub-strand** | The breakdown of a learning area in KICD curriculum designs. |
| **Core competencies** | Skills CBC assesses across learning areas (list to be taken from KICD documents, not from memory). |
| **Form 1 to 4, Std 1 to 8** | 8-4-4 class names. Std 1 to 8 and KCPE are archive-only here. |
| **Stream** | A parallel class within a level (for example a Grade 7 class split into streams). |
| **Term** | Three per year; the calendar is data set per year. |

## Assessment and exams

| Term | Meaning |
|---|---|
| **EE / ME / AE / BE** | CBC performance levels: Exceeding, Meeting, Approaching, Below Expectation. Each is split in two, giving eight levels. Always shown with a text label, never colour alone. |
| **SBA** | School Based Assessment, the continuous assessment component. |
| **KPSEA** | Kenya Primary School Education Assessment (end of primary, Grade 6). |
| **KJSEA** | Kenya Junior School Education Assessment (end of Junior School, Grade 9). Has no aggregate score. |
| **KCPE** | Kenya Certificate of Primary Education (8-4-4, archive only). |
| **KCSE** | Kenya Certificate of Secondary Education (8-4-4). 12-point scale; the last sitting is 2027. |
| **Mean grade / mean points** | KCSE-style summary of a candidate's subject results. The exact rules are loaded from the scheme, never hardcoded. |
| **Ranking** | Ordering learners by result. Per-school toggle; off by default for CBC, on by default for 8-4-4. |
| **Grading scheme** | Versioned data (`grading-spec/`) defining scale, bands, points, rounding. See ADR-0003. |

## Institutions and identifiers

| Term | Meaning |
|---|---|
| **KICD** | Kenya Institute of Curriculum Development (curriculum designs). |
| **KNEC** | Kenya National Examinations Council. |
| **NEMIS** | National Education Management Information System. No public API was confirmed; import and export templates are built instead. |
| **UPI** | NEMIS Unique Personal Identifier for a learner. Optional until issued. |
| **KNEC assessment number** | Candidate identifier for national assessments. Optional until issued. |
| **TSC number** | Teachers Service Commission number for staff. |
| **Admission number** | School-assigned learner number; format is configurable per school. |
| **ODPC** | Office of the Data Protection Commissioner. |
| **DPA 2019** | Kenya Data Protection Act 2019. Schools are data controllers, Protrixx is the processor. Children's data needs particular care. |
| **DPIA** | Data Protection Impact Assessment. |

## Fees and payments

| Term | Meaning |
|---|---|
| **KES** | Kenyan shilling. Money is stored as BIGINT minor units (cents), never floats. |
| **Vote head** | A named fee category a school budgets and collects against (tuition, boarding, and so on). Fee structures are built from vote heads. |
| **Fee structure** | The vote heads and amounts for a level and term. Amounts are data, never constants. |
| **Arrears** | Unpaid balance carried from earlier terms. |
| **Bursary / waiver** | A reduction or sponsorship applied to a learner's fees. |
| **M-Pesa** | Safaricom's mobile money service. |
| **Paybill / till** | M-Pesa business numbers. Each school uses its own; Protrixx never holds school money. |
| **Daraja** | Safaricom's developer API for M-Pesa. |
| **C2B** | Customer to Business payment (paybill or till, confirmation callbacks). |
| **STK Push** | A prompt sent to the payer's phone to approve a payment. |
| **B2C** | Business to Customer payment (refunds, payouts), later phase. |
| **Suspense queue** | Payments that could not be matched to a learner, held for the bursar. |
| **Reconciliation** | Daily comparison of recorded payments with Daraja's transaction status. |
| **Ledger** | Append-only record of fee entries. Corrections are reversing entries; rows are never updated or deleted. |

## Platform terms

| Term | Meaning |
|---|---|
| **Tenant** | One school. Tenant data is isolated in layers (ADR-0002). |
| **Offline island** | An Alpine.js plus Dexie screen embedded in a Livewire page that works without signal (ADR-0005). |
| **Golden fixture** | A JSON test case shared by the PHP and TypeScript evaluators (`grading-spec/fixtures`). |
| **Boost** | Laravel Boost, the dev-only MCP server and guideline generator used with Claude Code. |
