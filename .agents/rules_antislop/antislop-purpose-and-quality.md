---
trigger: model_decision
description: "Anti Slop (4/5 - Purpose-Gate & Quality Locks): Purpose-Gate rules (R-01, R-04, R-06 to R-10, R-12 to R-14, R-19, R-22) and Quality Locks (R-05, R-11, R-15, R-16, R-20, R-21, R-29 to R-31) for visual hierarchy, typography, layout, CTAs, dark mode, palette, and decision rationale. Load for UI, web page, or copy work (not backend/data/infra/test-only work)."
---

# antislop — Mandatory Rules: Purpose-Gate & Quality Locks (4/5)

### Group 2: Purpose-Gate (technique allowed, purpose required)

Each technique below is allowed. It FAILS only when it appears as a default without a stated purpose, or when the reason for it is not written down. Every rule has the same shape: FORBIDDEN as default without purpose; ALLOWED when it serves hierarchy/identity and the reason is written; dose caps for the excessive cases.

#### R-01 — Color & Gradients

- **FORBIDDEN as default without purpose**: blue-to-purple, blue-to-cyan, purple-to-pink gradients as primary colors, harsh or rainbow gradients, purple-and-black schemes, neon or pastel palettes, radial orbs, colored glow backgrounds, neon blue buttons
- **ALLOWED** when the color/gradient is part of an established brand identity OR serves a stated hierarchy goal, with the reason written down
- A gradient that separates one level of hierarchy from another is craft; the same gradient covering the whole page is slop. The technique is not the problem, the purpose is

#### R-04 — Icons

- **FORBIDDEN as default without purpose**: Sparkle, Star, Magic, Lightning, Diamond, Orb, Robot as feature icons
- **FORBIDDEN as default without purpose**: an icon set chosen for its recognizable library look (Lucide-style thin rounded strokes) instead of relevance to the content
- Icons must be **genuinely relevant** to the content they represent, and the relevance written down when the icon is a generic glyph
- If no appropriate icon exists, it is better to use none

#### R-06 — Typography

- **FORBIDDEN as default without purpose**: large monospace fonts used purely for "terminal" aesthetics, uppercase labels with extreme letter-spacing (`HOW IT WORKS`, `FEATURES`)
- Choose typeface based on brand character, not because it is the AI model's default pick (Inter, Geist, Space Grotesk for sans; Geist Mono, JetBrains Mono, Fira Code for mono), and write the reason
- Typography must **improve readability** and reflect the product's character

#### R-07 — Background

- **FORBIDDEN as default without purpose**: grid squares, blueprint lines, graph paper, dot patterns as a background
- Use texture or pattern only if it genuinely supports the product's specific visual identity, with the reason written down

#### R-08 — Button Arrows

- Arrows (`→`, `↗`) are not the default identity for every button
- If used, ensure the size is proportional and serves a clear visual purpose, and write that purpose down
- Not every CTA needs an arrow

#### R-09 — Badges

- **FORBIDDEN as default without purpose**: capsule badges containing "AI Powered", "Beta", "New", "Secure", "Fast" without context
- Badges may only be used if **functionally needed** (a real status or real label), with the need written down
- Avoid combining: capsule + thin border + glow + small dot + uppercase all at once

#### R-10 — Glassmorphism

- Glassmorphism is an **accent** only, not the character of the entire UI
- **Dose cap**: blur/backdrop-filter on at most 1-2 elements; **FORBIDDEN** on navbar, cards, modals, and sidebar simultaneously

#### R-12 — Shadow

- Shadow must support **visual hierarchy**, not make every element float
- Use shadow selectively as an elevation marker, not as a default for every component, and write the elevation reason down

#### R-13 — Glow

- Glow may only be used as a **focus accent** on a maximum of 1-2 important elements
- **Dose cap**: **FORBIDDEN** on card + button + badge + icon + background + border simultaneously

#### R-14 — Feature Cards

- **FORBIDDEN as default without purpose**: all cards having identical size, icon, padding, and layout
- Create visual variation that reflects content hierarchy, and write the hierarchy reason down
- Not every feature needs to be presented as a card

#### R-19 — Animations

- Animations must have a **clear UX purpose**, and the purpose written down
- **FORBIDDEN as default without purpose**: every element using Fade Up + Floating + Scale + Bounce simultaneously
- Motion must match the declared MOTION dial (Part 3): a claimed "cinematic" page must actually move; a claimed "static" page must not
- Use animation to guide attention, not just to fill the page

#### R-22 — Illustrations

- **FORBIDDEN as default without purpose**: Undraw, Storyset, or generic 3D blob character illustrations
- Illustrations must have a direct connection to the product or content, with the connection written down
- If no appropriate and original illustration exists, use real screenshots or no illustration at all

### Group 3: Quality Locks (consistency)

These are consistency requirements. They stay as-is, with two adjustments: R-05 now references the RHYTHM dial, and R-31 is upgraded to the keystone rule.

#### R-05 — Layout & Page Structure

- **FORBIDDEN**: AI template layouts (Hero + 3 cards, Hero + 6 features, Hero + fake stats, etc.)
- **FORBIDDEN**: "How It Works" always in 3 steps with round icons and numbers
- **FORBIDDEN**: bento-grid mosaic as the default section layout
- **FORBIDDEN**: a fake terminal window as the hero or feature visual
- **FORBIDDEN**: pricing always shown as three columns
- **FORBIDDEN**: generic "Trusted By" logo bar directly below the hero
- **FORBIDDEN**: 4-column template footer with Product / Company / Resources / Legal and no variation
- **FORBIDDEN**: every section using the same internal layout pattern (centered title + subtitle + identical card grid); see "Uniform Section Rhythm". Composition variety comes from `DESIGN.md`, not from a template
- Every page must have a structure built around **actual content needs**
- Section order must follow the product's narrative flow, not the AI default order (see Craftsmanship Standard C-3)
- Section composition must match the declared RHYTHM dial (Part 3): if RHYTHM is 3 (varied), sections must visibly vary; if RHYTHM is 1 (uniform), uniformity is a deliberate choice, not an accident

#### R-11 — Border Radius

- Use border radius that is **consistent with the defined design system**
- **FORBIDDEN**: making every element pill-shaped (pill buttons, pill cards, pill inputs, pill badges)
- Radius variation is a visual hierarchy tool; use it deliberately

#### R-15 — CTA (Call to Action)

- **FORBIDDEN**: "Get Started", "Learn More", "Try Now", "Explore", "Discover" as default CTAs
- CTAs must be **specific to the product context and the intended action**
- Better examples: "Start Your Free Trial", "Watch Live Demo", "Create Free Account"

#### R-16 — Copywriting & Buzzwords

- **FORBIDDEN**: "AI Powered", "Next Generation", "Revolutionary", "Seamless", "Cutting Edge", "Intelligent", "Ultimate", "Powerful", "Effortless"
- Use **specific language** that explains real benefits
- Show evidence, not claims

#### R-20 — Visual Identity

- The design must have a strong identity: a specific palette, a typeface chosen for a reason, a unique composition
- Every section must have a clear hierarchy
- Layout is built around the actual product content needs
- Identity comes from deliberate, explained choices, not from adding decoration (see Craftsmanship Standard C-1)

#### R-21 — Dark Mode

- Choose a theme based on brand identity, product type, and target users
- Developer tools, terminals, and creative tools have strong, legitimate reasons for a dark default. Use that reason, not "dark looks tech"
- If the product has no strong reason for a fixed theme, **build a working light/dark toggle**. "Give the user a choice" means build the toggle, not defer the work
- **FORBIDDEN**: using this rule (or any rule) as an excuse to skip or defer requested work. If the product should support dark mode, implement it now
- A theme toggle you ship must work correctly in BOTH modes. A dark mode that breaks the light mode is a defect (see R-34)

#### R-29 — Color Palette

- **REQUIRED**: limit the active palette to a maximum of 2-3 core colors + 1 accent color
- **FORBIDDEN**: using 5+ different colors on one page without a clear design system
- Neutral colors (white, black, grey) do not count as part of the core palette
- Palette consistency is the foundation of a strong visual identity

#### R-30 — Do Not Clone Popular Products

- **FORBIDDEN**: building a visual that overall mimics another product without being asked
  - "Make it look like Linear" (unless the user explicitly asks for it)
  - "Make it look like Vercel" (unless the user explicitly asks for it)
  - "Make it look like Stripe / Notion / Apple" (unless the user explicitly asks for it)
- AI defaults to cloning popular products because those patterns dominate training data
- Visual references may be used as inspiration, not as a template to copy
- The product must have its own visual identity, not the identity of another product

#### R-31 — Every Decision Must Have a Reason (Write It Down)

Before finishing the design, write a **one-line reason** for every major decision:
- Why this color?
- Why this layout?
- Why this typography?
- Why this spacing?
- Why use cards?
- Why use this illustration or icon?

If the reason cannot be written in one line, the decision is not valid and must be revisited. This rule is the keystone of this document: a technique is allowed only when its purpose is articulable. Writing the reason forces intent, and it is what the Purpose-Gate group (Group 2) checks.
