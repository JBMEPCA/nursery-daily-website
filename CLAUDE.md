# Nursery Daily: Website

WordPress site for Nursery Daily, one of the five titles in the 18 Sep 2026
wave. Scaffolded 18 Sep 2026.

Session prefix: `🧸 NURSERY`

## Naming

The brand is **Nursery Daily** (nurserydaily.com, bought 18 Sep 2026 at
GoDaddy; the .com is the primary and only domain, no .co.uk). The brief
recommended "Early Years Business"; JB chose Nursery Daily. "The Nursery
Business" is an unrelated consultancy and podcast; never use that name or
anything confusable with it. "Nursery Management" is a US plant-nursery trade
magazine, which is why the wire and search set exclude horticulture.

## Layout

| Path | What it is |
|---|---|
| `child/` | Child theme of `cogent-base`; most edits belong here |

The parent theme lives in `cogent-base-theme/cogent-base`; never fork it, and
run its `check-title-agnostic.mjs --all` after touching anything shared.
Deploy with
`node scripts/deploy-theme.mjs --site=nursery-daily --from=../nursery-daily-website/child`
from `cogent-incubator` over SFTP, never a zip upload.

## The title rules

In `cogent-incubator/scripts/alignment/nursery-daily.editorial-standard.md`,
and proposed for `docs/editorial-standard.md`. The load-bearing one is the
**safeguarding rule**: no coverage of harm to individual children, enforcement
at group or policy level only and only from official sources, live cases
off-limits, and anything touching a child's harm goes to a human before
publishing. Also the buyer rule (the reader runs a setting, never a parent)
and **no images of children**, AI-generated or stock.

## Design

Ochre and warm ink on a paper surface, saffron accent; Zilla Slab Bold
headings (no other title uses a slab), system body, JetBrains Mono for data.
Chosen after checking the other four wave titles' scaffolds, one of which had
already taken plum with Playfair Display. A
business daily's look, not a childcare brochure: the reader is an operator.
The masthead is still the parent's CSS text lockup; the drawn masthead and tab
icon are a pass in `cogent-base-theme/scripts/brand` (shared code, THE RULE).
The heading font ships as a 270KB TTF copied from the brand kit; converting
it to woff2 would roughly halve it.

## Launch tracking

`cogent-incubator/docs/nursery-daily-launch.md` is the live checklist.

## Logo (final, 18 Sep 2026)

JB chose this title's logo on 18 Sep 2026 and it is live on the site, in the
tab icon, the WordPress site icon and the Yoast publisher logo: N2: Nursery over Daily in Zilla Slab Bold, Daily in Rose (#D6336C); one-line alternate; tab icon a white N on rose.
The site palette was changed to match the same day, so any colour note above
that names the launch scaffold's colour is out of date.

The artwork is generated, never hand-edited: the spec is in
`cogent-base-theme/scripts/brand/specs.mjs`, files are built into its `dist/`
and copied into `child/assets/brand/` by `install.mjs`. Change the spec,
rebuild, reinstall, deploy. Do not redraw, recolour or replace the logo
without JB asking.
