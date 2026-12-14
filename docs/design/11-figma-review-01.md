# Figma review 1 - Student entry and learning path

**Status:** Approved to implement by the project owner. [Figma Design](https://www.figma.com/design/BsXmnBl4HajjWg715VW3LI?node-id=2-22), revision 2432228026961151627.

## Scope

Review the first-time student journey before building any Vue screens. Use synthetic academic data only.

| Frame | What the owner should be able to verify |
|---|---|
| S01 Landing | Understand the learning offer and find Masuk / Daftar. |
| S02 Login and registration | Complete either form; invalid input has an Indonesian error and an obvious recovery action. |
| S03 Student onboarding | Continue an enrolled flow or understand what to do when enrollment is missing. |
| S04 Diagnostic assessment | Choose and confirm an answer, see progress, resume an incomplete diagnostic, and recover from a failed submission. |
| S06 Learning Path | Find the recommended activity, understand why it is next, and identify what unlocks a locked activity. |

Prototype sequence: S01 -> S02 -> S03 -> S04 -> S06. Use English module names where agreed and Indonesian navigation, task prompts, and validation. Show the full path at 1440px and 390px; check 1280px and 768px layouts, both themes, focus order, and error states. Apply the [design system](../09-ui-ux-design-system.md) and [accessibility criteria](08-accessibility.md).

## Approval record

When the frames are reviewable, capture the verified file, revision, and frame links in the [Figma manifest](../../design/figma-manifest.json). Ask the owner to approve the listed scope or request changes. Record the reviewer, date, revision, frame IDs and any exceptions. Approval applies only to the listed frames and revision; unrelated frontend scope remains pending.

## Draft coverage

Six main screens are linked across four viewport widths and two visual themes. Separate validation, no-enrollment and submission recovery frames are supplied at 1440px and 390px in both themes. Dark frames use explicit colors because the current plan did not allow a second variable mode. The prototype demonstrates click-through navigation, not live entry, scoring or keyboard behavior.

## Editorial revision

The header and content share a common grid: 1120px maximum content width at desktop, 48px tablet gutters, and 24px phone gutters. Wide task screens pair an editorial introduction with the task panel; narrower screens stack them. The landing curriculum panel uses deep emerald and a fine gold rule, with Lora headlines and Plus Jakarta Sans controls. Action labels are centered; field hints and answer choices are left aligned. The selected answer has a visible border and background as well as a written selection indicator. Geometry checks across 64 frames reported no horizontal overflow in the audited auto-layout containers.

## Interactive revision

At 1440px and 390px, in both themes, select a diagnostic answer to animate the selection, then confirm to see an explanation and either retry or continue. The landing curriculum preview and Learning Path link to a worked akad example with a reveal action. The Figma revision has 72 verified animated links across these branches (240 ms Smart Animate for state changes; 180 ms dissolve for feedback and context changes). At 1280px and 768px, the previous click-through remains. The prototype uses scripted examples, not live scoring or form entry. For production, use equivalent immediate transitions when reduced motion is enabled.

## Implementation scope

The owner authorized implementation of Review 01 after the interactive revision. The [Vue frontend](../../frontend/README.md) implements this scope only. Account actions use Laravel; the learning data and results are clearly labeled demo content until the underlying academic and mastery APIs are implemented.
