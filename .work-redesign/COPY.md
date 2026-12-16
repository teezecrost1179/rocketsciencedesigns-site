# Work page redesign: page copy

Drafted Dec 14, 2026. Voice matches the rest of the site: first person, plain, a little dry.

Where the other copy lives:
- **Grid card descriptions:** `work-content/pieces.txt`
- **Case study copy:** `work-content/case-studies/*.md` (marked with `// CONFIRM`, `// ROB` and `// DECIDE` notes)

This file holds only the Work page's own copy.

---

## Intro (band 1)

Kicker: `MY WORK`

**H1 options:** pick one.

1. Whole projects, and the pieces that make them.
2. One client, everything they need. Or just the one thing.
3. Brands, websites and campaigns, built by one person.

**Positioning line options:** pick one. Each is designed to sit under any of the H1s.

1. Some clients hire me for a logo. Others hand me the website, the emails and the trade-show booth. Here's both.
2. Design, development and marketing from one Winnipeg studio, so nothing gets lost between vendors.
3. Start with a case study to see a whole project, or filter the work to find the kind you need.

**Chosen by Rob Dec 16:** headline "From Small Digital Tasks to Broad Limitless Projects", with the supporting line "Some clients hire me for a logo. Others hand me the website, the emails and the trade-show booth. Start with a case study to see a whole project, or filter the work to find the kind you need."

## Featured case studies (band 2)

- Heading: `Case studies`
- Sub-line: `The whole job, start to finish.`
- Card content comes from each case study file's fields: `short` or `client`, `result`, `tags`, `hero`.
- Card link text: `See the project →`

## All work (band 3)

- Heading: `All work`
- Sub-line: `Single pieces, newest and strongest first. Filter by what you're looking for.`
- Card case study link: `Part of the {short} project →`
- Empty-filter fallback: `Nothing here yet. Check back soon, or ask me about it.`

## Call to action (band 4)

- Heading: `Have something in mind?`
- Body: `Tell me what you're working on. If I'm not the right fit, I'll say so, and point you to someone who is.`
- Button: `Start a conversation` → `/#contact`

The same band is reused at the bottom of every case study.

## Case study page footer

- `Next case study: {short} →` (wraps from the last case study back to the first)
- `← All work` → `/my-work-winnipeg`
- Then the call to action band above.

## Service page links (phase 4)

One line near the end of each service page, styled as a text link:

| Page | Link text | Target |
| --- | --- | --- |
| /logo-branding-design-winnipeg | See branding work → | /my-work-winnipeg?type=branding |
| /web-design-services-winnipeg | See website work → | /my-work-winnipeg?type=websites |
| /shopify-design-winnipeg | See Shopify work → | /my-work-winnipeg?type=websites |
| /email-marketing-winnipeg | See email and social work → | /my-work-winnipeg?type=marketing |
| /video-content-winnipeg | See video and social work → | /my-work-winnipeg?type=marketing |
| /print-packaging-design-winnipeg | See print and event work → | /my-work-winnipeg?type=print |
| /product-photography-winnipeg | See photography → | /my-work-winnipeg?type=photography |
| /ai-automation-api-integrations-winnipeg | See automation work → | /my-work-winnipeg?type=automation |

## Meta

- **Title:** `Work & Case Studies | Rocket Science Designs, Winnipeg`
- **Description:** `Case studies and selected work from Rocket Science Designs: websites, Shopify builds, branding, email, video, print and events for Winnipeg and Manitoba businesses.`
