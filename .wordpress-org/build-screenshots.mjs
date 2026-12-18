// wp.org screenshots 1-4 for WPAnkit Site Conflict Diagnostics, taken from the WP Dock dev
// site conflict-finder.localhost with the "Sample …" plugins active (Sample Slider crashes
// the front page).
// Run with: node .wordpress-org/build-screenshots.mjs <wpdock-login-token>  (the token must already be in the
// site's conf/.login-token file; it is single use).
import { createRequire } from 'node:module';
import os from 'node:os';
import { fileURLToPath } from 'node:url';

const qa = os.homedir() + '/WP Dock Sites/pushrow-lp/public/wp-content/themes/wpankit-product/tools/qa/';
const require = createRequire( qa + 'package.json' );
const puppeteer = require( 'puppeteer-core' );
const out = fileURLToPath( new URL( './', import.meta.url ) );
const site = 'http://conflict-finder.localhost';
const tool = site + '/wp-admin/tools.php?page=wpankit-site-conflict-diagnostics';
const token = process.argv[ 2 ];

const browser = await puppeteer.launch( { executablePath: '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome', headless: 'new' } );
const page = await browser.newPage();
await page.setViewport( { width: 1280, height: 800, deviceScaleFactor: 2 } );
const wait = ( ms ) => new Promise( ( r ) => setTimeout( r, ms ) );
const text = () => page.evaluate( () => document.querySelector( '#wpscd-app' ).innerText );
const until = async ( re, ms = 90000 ) => {
	for ( const end = Date.now() + ms; Date.now() < end; ) {
		if ( re.test( await text() ) ) {
			return true;
		}
		await wait( 100 );
	}
	throw new Error( 'timed out waiting for ' + re );
};
const click = ( label ) => page.evaluate( ( t ) => {
	const b = [ ...document.querySelectorAll( '#wpscd-app button' ) ].find( ( n ) => n.textContent.trim().startsWith( t ) );
	if ( b ) {
		b.click();
	}
	return !! b;
}, label );
const shot = async ( n ) => {
	await wait( 300 );
	await page.screenshot( { path: out + `screenshot-${ n }.png` } );
	console.log( 'saved', n );
};

// Slow each check request down a little, so a round in progress can be captured.
await page.setRequestInterception( true );
page.on( 'request', ( req ) => {
	if ( req.url().includes( 'wpscd_r=' ) ) {
		setTimeout( () => req.continue(), 900 );
	} else {
		req.continue();
	}
} );

await page.goto( site + '/?wpdock_login=' + token, { waitUntil: 'networkidle0' } );
await page.goto( tool, { waitUntil: 'networkidle0' } );
if ( await click( 'Start a new search' ) ) {
	await until( /What is broken\?/ );
}
await page.evaluate( () => window.scrollTo( 0, 0 ) );
await shot( 1 );

// 2: a search in progress.
await page.evaluate( () => {
	document.querySelector( '#wpscd-theme' ).checked = false;
	document.querySelector( 'form.wpscd-card button[type=submit]' ).click();
} );
await until( /Round 4 of/ );
await wait( 200 );
await page.screenshot( { path: out + 'screenshot-2.png' } );
console.log( 'saved 2' );

// 3: the result.
await until( /Found it|could not|not one of/ );
await page.evaluate( () => window.scrollTo( 0, 0 ) );
await shot( 3 );

// 4: the rescue link on the start screen.
await click( 'Start a new search' );
await until( /What is broken\?/ );
await page.evaluate( () => {
	document.querySelector( '.wpscd-rescue' ).scrollIntoView( { block: 'end' } );
	window.scrollBy( 0, 40 );
} );
await shot( 4 );

await browser.close();
