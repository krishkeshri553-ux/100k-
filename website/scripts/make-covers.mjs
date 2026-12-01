// Generates a branded cover for every blog article:
//   public/blog/covers/<slug>.webp  (1200×675, cards + article hero)
//   public/blog/og/<slug>.jpg       (1200×630, social sharing)
// Run after adding or renaming an article: npm run covers
import { createRequire } from 'node:module';
import { readFileSync, readdirSync, writeFileSync } from 'node:fs';
const require = createRequire(import.meta.url);
const { chromium } = require('playwright');

const root = new URL('../', import.meta.url);
const font = (pkg, file) => `data:font/woff2;base64,${readFileSync(new URL(`node_modules/${pkg}/files/${file}`, root)).toString('base64')}`;
const mark = readFileSync(new URL('public/brand/mark.svg', root), 'utf8');
const cats = { 'youtube-editing': 'YouTube Editing', 'video-storytelling': 'Video Storytelling', 'editing-and-retention': 'Editing & Retention', 'creator-growth': 'Creator Growth', 'content-production': 'Content Production', 'video-editing-tips': 'Video Editing Tips' };
const posts = readdirSync(new URL('src/content/blog/', root)).filter((f) => f.endsWith('.md')).map((f) => {
  const src = readFileSync(new URL(`src/content/blog/${f}`, root), 'utf8');
  const fm = (k) => src.match(new RegExp(`^${k}:\\s*"?(.+?)"?\\s*$`, 'm'))?.[1] ?? '';
  return { slug: f.replace(/\.md$/, ''), title: fm('title'), category: cats[fm('category')] ?? '' };
});

const page = (p, w, h, i) => `<!doctype html><html><head><style>
@font-face{font-family:M;src:url(${font('@fontsource-variable/montserrat', 'montserrat-latin-wght-normal.woff2')});font-weight:100 900}
@font-face{font-family:J;src:url(${font('@fontsource-variable/jetbrains-mono', 'jetbrains-mono-latin-wght-normal.woff2')})}
*{margin:0;box-sizing:border-box}
body{width:${w}px;height:${h}px;overflow:hidden;font-family:M;color:#f3f7f4;position:relative;padding:64px 72px;display:flex;flex-direction:column;justify-content:space-between;
background:radial-gradient(55% 75% at ${[85, 15, 70, 30, 90, 50][i % 6]}% ${[20, 30, 80, 15, 70, 10][i % 6]}%,rgba(32,213,139,.32),transparent 70%),
repeating-linear-gradient(90deg,rgba(255,255,255,.035) 0 1px,transparent 1px 48px),repeating-linear-gradient(0deg,rgba(255,255,255,.025) 0 1px,transparent 1px 48px),#030806}
.cat{font-family:J;font-size:22px;letter-spacing:.16em;text-transform:uppercase;color:#20d58b;display:flex;align-items:center;gap:14px}
.cat:before{content:'';width:12px;height:12px;border-radius:50%;background:#20d58b;box-shadow:0 0 16px #20d58b}
h1{font-size:${p.title.length > 52 ? 62 : 72}px;line-height:1.02;letter-spacing:-.04em;font-weight:800;max-width:1000px}
.foot{display:flex;align-items:center;justify-content:space-between}
.foot svg{height:44px;width:auto}
.tl{display:flex;gap:6px;width:420px;height:16px}.tl i{flex:var(--f);border-radius:4px;background:#2c6b4c}.tl i.g{background:#20d58b;box-shadow:0 0 14px #20d58b}
</style></head><body>
<div class="cat">${p.category}</div>
<h1>${p.title.replace(/&/g, '&amp;')}</h1>
<div class="foot">${mark.replace('<svg ', '<svg height="44" ')}<div class="tl"><i style="--f:3"></i><i class="g" style="--f:1"></i><i style="--f:4"></i><i style="--f:2"></i><i class="g" style="--f:1"></i><i style="--f:3"></i></div></div>
</body></html>`;

const b = await chromium.launch();
for (const [i, p] of posts.entries()) {
  for (const [w, h, out, type] of [[1200, 675, `public/blog/covers/${p.slug}.png`, 'png'], [1200, 630, `public/blog/og/${p.slug}.jpg`, 'jpeg']]) {
    const pg = await b.newPage({ viewport: { width: w, height: h } });
    await pg.setContent(page(p, w, h, i), { waitUntil: 'networkidle' });
    await pg.evaluate(() => document.fonts.ready);
    await pg.screenshot({ path: new URL(out, root).pathname, type, ...(type === 'jpeg' ? { quality: 85 } : {}) });
    await pg.close();
  }
}
await b.close();
console.log(`covers written for ${posts.length} articles`);
