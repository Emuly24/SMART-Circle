/**
 * A timer for SMART Circle (feature tutor_action_email_edge, docs/upgrades.md). Every few minutes it asks the site to look at
 * what is waiting for the tutor. It sends the time and a signature of it; it knows and learns nothing about anyone.
 */
async function sign(key, text) {
  const k = await crypto.subtle.importKey('raw', new TextEncoder().encode(key), { name: 'HMAC', hash: 'SHA-256' }, false, ['sign']);
  const mac = await crypto.subtle.sign('HMAC', k, new TextEncoder().encode(text));
  return [...new Uint8Array(mac)].map((b) => b.toString(16).padStart(2, '0')).join('');
}

export async function tick(env, now = Date.now(), send = fetch) {
  const time = String(Math.floor(now / 1000));
  const response = await send(env.ORIGIN + '/hooks/actions', {
    method: 'POST',
    headers: { 'X-Actions-Time': time, 'X-Actions-Signature': await sign(env.TIMER_KEY, 'actions|' + time) },
  });
  if (!response.ok) throw new Error('The site answered ' + response.status);
  return response.json();
}

export default {
  async scheduled(event, env, ctx) {
    ctx.waitUntil(tick(env));
  },
};
