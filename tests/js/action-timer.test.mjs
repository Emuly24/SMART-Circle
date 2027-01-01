import test from 'node:test';
import assert from 'node:assert/strict';
import { createHmac } from 'node:crypto';
import { readFile } from 'node:fs/promises';

const source = await readFile(new URL('../../tools/cloudflare/action-timer.js', import.meta.url), 'utf8');
const { tick } = await import('data:text/javascript;base64,' + Buffer.from(source).toString('base64'));

test('the timer signs the time with the shared key and sends nothing else', async () => {
  const calls = [];
  const out = await tick({ ORIGIN: 'https://x.example', TIMER_KEY: 'k'.repeat(32) }, 1000500, async (url, o) => {
    calls.push([url, o]);
    return { ok: true, json: async () => ({ emailed: 2 }) };
  });
  assert.equal(out.emailed, 2);
  assert.equal(calls[0][0], 'https://x.example/hooks/actions');
  assert.equal(calls[0][1].headers['X-Actions-Time'], '1000');
  assert.equal(calls[0][1].headers['X-Actions-Signature'], createHmac('sha256', 'k'.repeat(32)).update('actions|1000').digest('hex'));
  assert.equal(calls[0][1].body, undefined);
});

test('a refusal is an error that the Worker log shows', async () => {
  await assert.rejects(tick({ ORIGIN: 'https://x.example', TIMER_KEY: 'k' }, 0, async () => ({ ok: false, status: 403 })), /403/);
});
