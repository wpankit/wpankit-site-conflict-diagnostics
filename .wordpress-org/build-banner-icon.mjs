// wp.org banner and icon for WPAnkit Site Conflict Diagnostics (ApplyFilters brand colours).
// Run with: node .wordpress-org/build-banner-icon.mjs  (puppeteer-core + Inter from the pushrow-lp theme's tools/qa)
// Writes banner-772x250.png, banner-1544x500.png, icon-128x128.png, icon-256x256.png
// into this folder (they go in the SVN /assets folder).
import { createRequire } from 'node:module';
import fs from 'node:fs';
import os from 'node:os';
import { fileURLToPath } from 'node:url';

const qa = os.homedir() + '/WP Dock Sites/pushrow-lp/public/wp-content/themes/wpankit-product/tools/qa/';
const require = createRequire( qa + 'package.json' );
const puppeteer = require( 'puppeteer-core' );
const dir = fileURLToPath( new URL( '.', import.meta.url ) );
const out = dir;

const font = ( w ) => `@font-face{font-family:Inter;font-weight:${ w };src:url(data:font/woff2;base64,${ fs.readFileSync( qa + `node_modules/@fontsource/inter/files/inter-latin-${ w }-normal.woff2` ).toString( 'base64' ) }) format('woff2')}`;
const fonts = [ 500, 600, 700, 800 ].map( font ).join( '\n' );

// ApplyFilters brand, same palette as the PHP Upgrade Readiness assets.
const NAVY = '#0B1B34';
const CORAL = '#D1343A';
const MUTED = '#52607A';

// The plug glyph used in the icon.
const plug = ( color ) => `
	<rect x="-15" y="-30" width="7" height="18" rx="3.5" fill="${ color }"/>
	<rect x="8" y="-30" width="7" height="18" rx="3.5" fill="${ color }"/>
	<path d="M-24 -14 h48 v12 a24 24 0 0 1 -18 23 v11 h-12 v-11 a24 24 0 0 1 -18 -23 z" fill="${ color }"/>`;

// ApplyFilters brand mark (coral funnel tile), from applyfilters-mark.svg.
const mark = ( size ) => `<svg width="${ size }" height="${ size }" viewBox="1 2 34 34" aria-hidden="true">
<rect x="1" y="2" width="34" height="34" rx="9" fill="#E5484D"/>
<rect x="7.5" y="7.5" width="21" height="4.6" rx="2.3" fill="#fff"/>
<rect x="11.2" y="14.2" width="13.6" height="4.6" rx="2.3" fill="#fff" fill-opacity=".85"/>
<rect x="14.9" y="20.9" width="6.2" height="4.6" rx="2.3" fill="#fff" fill-opacity=".7"/>
<circle cx="18" cy="30.3" r="2.7" fill="${ NAVY }"/></svg>`;

// Banner, laid out at 772x250 CSS px.
const banner = `<!doctype html><html><head><style>
${ fonts }
*{margin:0;padding:0;box-sizing:border-box}
body{width:772px;height:250px;overflow:hidden;font-family:Inter;color:${ NAVY };
	background:linear-gradient(120deg,#FFF8F4 0%,#FFFFFF 55%,#FFF1EC 100%)}
.dots{position:absolute;inset:0;background-image:radial-gradient(#F3D9D2 1px,transparent 1.2px);background-size:14px 14px;
	-webkit-mask-image:linear-gradient(90deg,transparent 40%,#000 100%);mask-image:linear-gradient(90deg,transparent 40%,#000 100%)}
.left{position:absolute;left:40px;top:36px;width:370px}
.brand{display:flex;align-items:center;gap:8px;font-size:13px;font-weight:700;letter-spacing:.02em}
h1{margin-top:18px;font-size:33px;line-height:1.1;font-weight:800;letter-spacing:-.025em}
h1 em{font-style:normal;color:${ CORAL }}
p{margin-top:12px;font-size:14px;line-height:1.4;font-weight:500;color:${ MUTED }}
.card{position:absolute;right:36px;top:50%;transform:translateY(-50%);width:292px;background:#fff;border:1px solid #EDE3DF;border-radius:14px;
	box-shadow:0 14px 34px rgba(11,27,52,.10),0 2px 6px rgba(11,27,52,.06);padding:13px 16px 12px}
.head{display:flex;justify-content:space-between;align-items:center;font-size:11px;font-weight:700;color:${ MUTED };
	letter-spacing:.06em;text-transform:uppercase;padding-bottom:9px;border-bottom:1px solid #F0ECEA}
.you{font-size:11px;letter-spacing:0;text-transform:none;color:#fff;background:${ NAVY };border-radius:6px;padding:3px 8px}
.row{display:flex;justify-content:space-between;align-items:center;padding:8px 0;border-bottom:1px solid #F4F1EF;font-size:12.5px;font-weight:600}
.row small{font-weight:500;color:${ MUTED };margin-left:6px}
.bar{height:6px;border-radius:3px;background:#E6E7F5;margin:3px 0 0;width:120px;overflow:hidden}
.bar i{display:block;height:100%;background:${ CORAL }}
.b{font-size:11px;font-weight:700;border-radius:999px;padding:3px 9px;white-space:nowrap}
.bad{color:#B42318;background:#FDE8E7}.ok{color:#11733A;background:#E3F6EA}
.found{margin-top:10px;display:flex;align-items:center;gap:9px;background:#FFF4F3;border:1px solid #F8D3CF;border-radius:10px;padding:9px 11px;font-size:13px;font-weight:700}
.found span{font-size:11px;font-weight:500;color:${ MUTED };display:block;margin-top:1px}
.dot{width:22px;height:22px;border-radius:50%;background:#D92D20;color:#fff;font-size:13px;font-weight:800;display:flex;align-items:center;justify-content:center;flex:none}
</style></head><body>
<div class="dots"></div>
<div class="left">
	<div class="brand">${ mark( 18 ) }Site Conflict Diagnostics</div>
	<h1>Find the plugin<br>that <em>broke your site</em></h1>
	<p>Plugins switch off for you only, round by round, until the culprit is found. Visitors never notice.</p>
</div>
<div class="card">
	<div class="head">Diagnosing <span class="you">Only you</span></div>
	<div class="row"><div>Round 1<small>30 plugins on</small></div><span class="b bad">Still there</span></div>
	<div class="row"><div>Round 2<small>15 plugins on</small></div><span class="b ok">Gone</span></div>
	<div class="row"><div>Round 3<small>8 plugins on</small></div><span class="b bad">Still there</span></div>
	<div class="found"><div class="dot">!</div><div>Found it: your slider plugin<span>Fatal error · found in 8 rounds</span></div></div>
</div>
</body></html>`;

// Icon, laid out at 256x256 CSS px: a lens over a plug, with a pulse badge for "diagnostics".
const icon = `<!doctype html><html><head><style>
*{margin:0;padding:0}
body{width:256px;height:256px;overflow:hidden;background:${ CORAL }}
svg{display:block}
</style></head><body>
<svg width="256" height="256" viewBox="0 0 256 256">
	<defs><linearGradient id="bg" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#E5484D"/><stop offset="1" stop-color="#C42D33"/></linearGradient></defs>
	<rect width="256" height="256" fill="url(#bg)"/>
	<line x1="160" y1="160" x2="214" y2="214" stroke="${ NAVY }" stroke-width="30" stroke-linecap="round"/>
	<circle cx="110" cy="110" r="78" fill="#fff"/>
	<circle cx="110" cy="110" r="78" fill="none" stroke="${ NAVY }" stroke-width="14"/>
	<g transform="translate(110 112) scale(1.45)">${ plug( NAVY ) }</g>
	<circle cx="196" cy="62" r="36" fill="${ NAVY }" stroke="#fff" stroke-width="8"/>
	<polyline points="170,64 182,64 189,48 199,80 207,58 212,64 222,64" fill="none" stroke="#fff" stroke-width="7" stroke-linecap="round" stroke-linejoin="round"/>
</svg>
</body></html>`;

fs.mkdirSync( out, { recursive: true } );
const browser = await puppeteer.launch( { executablePath: '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome', headless: 'new' } );
const page = await browser.newPage();

const render = async ( html, w, h, scale, file ) => {
	await page.setViewport( { width: w, height: h, deviceScaleFactor: scale } );
	await page.setContent( html, { waitUntil: 'load' } );
	await page.evaluate( () => document.fonts.ready );
	await page.screenshot( { path: out + file, clip: { x: 0, y: 0, width: w, height: h } } );
	console.log( 'saved', file );
};

await render( banner, 772, 250, 1, 'banner-772x250.png' );
await render( banner, 772, 250, 2, 'banner-1544x500.png' );
await render( icon, 256, 256, 1, 'icon-256x256.png' );
await render( icon, 256, 256, 0.5, 'icon-128x128.png' );

await browser.close();
