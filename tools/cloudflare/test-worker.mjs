// Checks the share Workers the way WhatsApp, Facebook, X, Telegram, LinkedIn, Slack and Discord see them,
// and that people are sent straight on to the site. Run: node tools/cloudflare/test-worker.mjs
const SITE = 'https://smartcircle.gt.tc';
const WORKER = 'https://smart-circle.example.workers.dev';
const bots = {
  WhatsApp: 'WhatsApp/2.23.20.0 A',
  Facebook: 'facebookexternalhit/1.1 (+http://www.facebook.com/externalhit_uatext.php)',
  X: 'Twitterbot/1.0',
  Telegram: 'TelegramBot (like TwitterBot)',
  LinkedIn: 'LinkedInBot/1.0 (compatible; Mozilla/5.0; Apache-HttpClient +http://www.linkedin.com)',
  Slack: 'Slackbot-LinkExpanding 1.0 (+https://api.slack.com/robots)',
  Discord: 'Mozilla/5.0 (compatible; Discordbot/2.0; +https://discordapp.com)',
};
let failed = 0;
const ok = (cond, what) => { console.log((cond ? '  ok   ' : '  FAIL ') + what); if (!cond) failed++; };
for (const file of ['share-worker.js', 'share-worker-lite.js']) {
  const w = (await import(new URL('./' + file, import.meta.url))).default;
  const go = async (path, ua) => {
    const r = await w.fetch(new Request(WORKER + path, { headers: { 'user-agent': ua } }), { ORIGIN: SITE }, {});
    return { status: r.status, location: r.headers.get('location'), type: r.headers.get('content-type'), body: await r.text() };
  };
  const og = (body, k) => (body.match(new RegExp('property="og:' + k + '" content="([^"]+)"')) || [])[1] || '';
  console.log(file);
  for (const [name, ua] of Object.entries(bots)) {
    const r = await go('/team', ua);
    ok(r.status === 200 && og(r.body, 'title') === 'Meet the SMART Circle team', `${name} gets the preview`);
    ok(og(r.body, 'url') === WORKER + '/team', `  ${name}: og:url is the share link (not the site)`);
    ok(/^https:\/\//.test(og(r.body, 'image')), `  ${name}: https picture`);
    ok(!r.body.includes('http-equiv="refresh"'), `  ${name}: no redirect for robots`);
  }
  const person = await go('/about?x=1&t=Hello', 'Mozilla/5.0 (Linux; Android 13) Mobile Safari');
  ok(person.status === 302 && person.location === SITE + '/about?x=1', 'people go straight to the page');
  const hand = await go('/library/notes/7?t=Density', bots.WhatsApp);
  ok(hand.body.includes('Density · SMART Circle free handout'), 'handouts show their title');
  const card = await go('/share-card.png', bots.WhatsApp);
  ok(card.status === 200 ? card.type === 'image/png' : card.status === 302, 'share card is served');
  const odd = await go('/%22%3E%3Cscript%3Ealert(1)%3C/script%3E', bots.WhatsApp);
  ok(!odd.body.includes('<script>'), 'odd addresses cannot inject scripts');
}
console.log(failed ? `${failed} failed` : 'All passed');
process.exit(failed ? 1 : 0);
