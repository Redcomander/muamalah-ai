# Component architecture and Vue mapping

Use responsive layout in Stitch mockups for component and nested slots; hug text, fill containers, use flexible constraints and semantic variables. Expose booleans for icon/metadata, text properties for labels and slots/instance swaps for supporting content. Proposed Vue names, not implemented. Reuse shadcn-vue primitives for interactive accessibility and Lucide for UI icons with meaningful labels.

| Design component | Vue mapping | Properties / variants | Usage |
|---|---|---|---|
| Button | AppButton | primary/secondary/quiet; pending/disabled | S02 |
| Input | FormField | text/email/password/search; label/error/help | S02 |
| Navigation | AppNavigation | current section, account and skip link | S05 |
| Sidebar | AppSidebar | expanded/rail, scoped destinations | S05 |
| Mobile navigation | MobileNav | closed/open, modal focus | S05 |
| Dialog | AppDialog | confirm/destructive, initial focus | S15 |
| Dropdown | AppMenu | trigger, items, keyboard selection | S16 |
| Academic card | AcademicCard | course/source; access state | S07 |
| Research result | ResearchResult | type, DOI, license, abstract rights | S11 |
| Citation | CitationChip / SourcePanel | active/withdrawn, locator, excerpt | S09 / S10 |
| AI chat | TutorThread / TutorComposer | native/fallback, loading, insufficient, error | S09 |
| Learning progress | LearningTimeline | available/locked/completed and reason | S06 |
| Mastery | MasteryIndicator | four labels, unmeasured and threshold text | S13 |
| Quiz | QuizQuestion | unanswered, scoring, feedback, retry | S04 / S12 |
| Data table | ScopedDataTable | sort, pagination, responsive list | S14 |
| Chart | MasteryTrend | timeline, accessible table alternative | S13 |
| Skeleton | LoadingSkeleton | reserved dimensions, aria-busy region | S11 |
| Empty state | EmptyState | no results/no access, next action | S11 |
| Error state | ErrorState | inline or full, recoverable retry | S12 |
| Notification | AppNotice | info/success/error; live region | S15 |
| Arabic content | ArabicBlock | quote, locator, local language/direction | S08 |
