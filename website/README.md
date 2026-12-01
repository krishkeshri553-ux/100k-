# Longform Edits — website

Marketing site for **Longform Edits**, a done-for-you long-form video editing service.
Production domain: **https://longformedits.com**

Static [Astro](https://astro.build) site + one PHP endpoint (`public/api/contact.php`) for the project enquiry form, hosted on Hostinger.
No client-side framework; ~2 KB of site-wide JavaScript.

```bash
cd website
npm ci
npm run dev        # http://localhost:4321
npm run build      # outputs dist/
npm run preview    # serve dist/
```

## Where things live

| What | File |
|---|---|
| Brand name, domain, email, nav, CTA wording, draft visibility | `src/config/site.ts` |
| **All prices and package contents** (one place — used by cards, FAQ, schema, form, blog) | `src/config/pricing.ts` |
| Portfolio items + hero showreel | `src/data/portfolio.ts` |
| Formats, capabilities, differentiators, process steps | `src/data/services.ts` |
| FAQ | `src/data/faq.ts` |
| Contact form options | `src/data/contact.ts` |
| Blog categories, authors, topic backlog | `src/config/blog.ts` |
| Blog articles (Markdown) | `src/content/blog/*.md` |
| Design tokens (colour, type, spacing, motion) | `src/styles/global.css` (top of file) |
| SEO head, Open Graph, JSON-LD | `src/components/Seo.astro`, `src/lib/schema.ts` |
| Sitemap / robots | `src/pages/sitemap.xml.ts`, `src/pages/robots.txt.ts` |
| Contact form handler | `api/contact.js` |

## Adding real portfolio work

Until a project has `placeholder: false`, the homepage and `/work/` show a single "Our edits are being added here — ask for samples" panel instead of stand-in footage. Adding the first real project switches both to the video layout automatically.

1. Add files to `public/media/portfolio/<slug>/`:
   - `poster.jpg` — 1600×900, under ~200 KB (required)
   - `preview.mp4` — 6–10 s muted loop, 720p, under ~2 MB (optional; plays on hover, only downloads on hover)
   - either `full.mp4` or a YouTube/Vimeo embed URL (embeds load only when clicked)
2. Edit the entry in `src/data/portfolio.ts`: set `title`, `description`, `poster`, `preview`, `video` or `embed`, `runtime`, and `placeholder: false`.
3. Only set `client` with the client's written approval.
4. Category filters on `/work/` switch on automatically once there are 6 real projects (`MIN_ITEMS_FOR_FILTERS`).

**Showreel:** put a muted MP4 (under ~6 MB, ideally also WebM) in `public/media/showreel/` and set `showreel.src` (and `placeholder: false`) in `src/data/portfolio.ts`. It plays in the hero monitor only while on screen and never with reduced motion.

**Logo:** the official files live in `brand-assets/` (vector SVG + PDF). The site uses `public/brand/logo.svg` (full wordmark), `public/brand/mark.svg` (L mark only) and `public/brand/app-icon.svg` / `public/favicon.svg` (app icon). If the logo changes, replace those SVGs, then run `npm run og` to regenerate the social preview and PNG icons.

## Blog

Articles are Markdown with validated frontmatter (`src/content.config.ts`). Three articles are written and marked `draft: true`:

- How to Hire a YouTube Video Editor
- How Much Does Long-Form YouTube Editing Cost?
- How to Improve Audience Retention in Long YouTube Videos

Drafts appear only in `npm run dev` (with a "Draft — under review" banner) so you can review them. Production builds leave them out, and the **Blog** link, footer topics and category pages stay hidden until at least one article is published. **To publish:** review the article and set `draft: false`.

Prices in articles use tokens — `{{price:single}}`, `{{price:monthly-4}}`, `{{price:monthly-8}}`, `{{firstDraft}}`, `{{finalLength}}`, `{{rawFootage}}` — so they always match the pricing config. An unknown token fails the build.

Planned topics not yet written are listed in `backlog` in `src/config/blog.ts`.

## Contact form (live)

The form posts to `public/api/contact.php`, which runs on the Hostinger PHP hosting. It validates every field, blocks spam (honeypot, minimum fill time, 5 submissions per IP per hour), emails the enquiry to `hello@longformedits.com` (Reply-To = the visitor) and sends the visitor a confirmation. After sending, the visitor also gets a "Send details on WhatsApp" button to +91 77829 68105.

**Private config — makes enquiries land in the inbox, not Junk.** In hPanel → File Manager, create `lfe-config.php` in `domains/longformedits.com/` (one level *above* `public_html`, so redeploys never touch it):

```php
<?php return [
  'smtp_pass' => 'PASSWORD-OF-hello@longformedits.com',
  // Optional, once the WhatsApp Cloud API is approved:
  // 'wa_token' => '...', 'wa_phone_id' => '...', 'wa_template' => 'new_lead', 'wa_template_lang' => 'en',
];
```

With `smtp_pass` set, mail goes through `smtp.hostinger.com` as the mailbox (authenticated, DKIM-signed). Without it, PHP `mail()` is used; that works but is filtered to Junk, because the web server isn't in the domain's SPF record.

**WhatsApp lead notifications** need the official WhatsApp Cloud API: a completed and verified Meta Business profile, a Meta app with WhatsApp, a sending phone number registered to it (not the number that receives the alerts), and an approved message template whose body takes 5 variables (name, phone, email, package, channel). Put the token, phone number ID and template name in `lfe-config.php`; the handler starts sending immediately.

Local test of the handler (needs the PHP CLI): `bash scripts/test-contact-php.sh`.

## Deploying to longformedits.com (Hostinger)

The site is live on the Hostinger hosting plan (account `u298818782`, website `longformedits.com`, document root `domains/longformedits.com/public_html`). DNS, SSL and email are all on Hostinger. `public/.htaccess` forces HTTPS and the bare domain, serves `404.html`, and sets caching and security headers.

To publish changes:

```bash
cd website && npm run build && (cd dist && zip -qr ../site.zip .)
```

Then in hPanel → Websites → longformedits.com → File Manager, upload `site.zip` to `public_html` and extract it (overwrite), or use the Hostinger API's *Deploy static site archive*. A redeploy replaces `public_html` only; `lfe-config.php` (outside it) is kept.

Add `https://longformedits.com/sitemap.xml` in Google Search Console.

## Quality checks

```bash
npm run typecheck                        # astro check (TypeScript + templates)
npm run build && npm run check:site      # static SEO/link/price checks over dist/
npm run preview &                        # then, with Playwright available:
node scripts/qa-browser.mjs              # 14 pages × 6 viewports, menu, reduced motion, form
bash scripts/test-contact-php.sh         # contact handler: validation, spam, rate limit, delivery
node scripts/perf.mjs                    # FCP / LCP / CLS / page weight on a throttled connection
```

Last measured (throttled ~1.6 Mbps, 4× CPU on mobile): about 120–130 KB and 6–8 requests per page, LCP 0.6–2.0 s, CLS ≤ 0.06. Only Chromium has been tested; check Safari and Firefox before launch.

## Before launch

- [ ] Set `legalName` and any social links in `src/config/site.ts`
- [ ] Create `lfe-config.php` with the mailbox password (see Contact form) so enquiries land in the inbox
- [ ] Replace portfolio placeholders and the showreel with real work
- [ ] Review the FAQ answer marked `confirm: true` (raw footage limits on monthly plans)
- [ ] Have `/privacy/` reviewed for the regions you serve, and update it if you add analytics or other tools
- [ ] Test in Safari (iOS and macOS) and Firefox
- [ ] Choose an analytics tool if you want to measure enquiries (none is installed; update the privacy page if you add one)
