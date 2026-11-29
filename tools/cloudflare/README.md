# Share Worker: link previews for SMART Circle

**The problem.** InfinityFree checks each first visit with a small JavaScript test. The robots that WhatsApp,
Facebook, X, Telegram and LinkedIn send to build a link preview cannot run it, so a link straight to
`smartcircle.gt.tc` shows as a bare link, with no picture and no title.

**The fix.** Share buttons on the site point at this free Cloudflare Worker instead:
preview robots get the title, a description and the SMART Circle share card; people are sent straight on to
the same page on the real site. The Worker never contacts the site, so it never meets the JavaScript test.

> **Important:** only add the Worker's address to the site **after** it works (step "Check it" below).
> While it is empty, share buttons share the normal site address, which always works.

There are three ways to install it. **If your Worker is already connected to GitHub (Workers Builds), use Way C.**
Otherwise **Way A is easiest on a phone or iPad.**

## Way C: the Worker connected to this GitHub repository (Workers Builds)

The repository has a `wrangler.toml` at the top that names the Worker `smart-circle` and points at
`tools/cloudflare/share-worker.js`, so Cloudflare can build it with the standard settings.

1. Cloudflare **Workers & Pages → smart-circle → Settings → Build**. Set:
   - **Root directory:** leave empty (or `/`): the top of the repository
   - **Build command:** leave empty
   - **Deploy command:** `npx wrangler deploy`
   - **Production branch:** `main`
2. Press **Retry build** (or merge a change to `main`). The log should end with
   `Deployed smart-circle` and the address `https://smart-circle.<you>.workers.dev`.
3. If **Workers & Pages** still lists another Worker or Git connection called `smartcircle-share`, delete it
   (or **Settings → Build → Disconnect**): it is an old, unused one and only makes red checks on pull requests.

Pull-request builds run `npx wrangler preview` (Cloudflare's default for branches other than `main`); the
`[previews.vars]` section in `wrangler.toml` is what they need. If a build says *"missing a `previews` block"*,
that section has been removed.

If the build says *"Could not detect a directory containing static files"*, Cloudflare did not find the
`wrangler.toml`: the Root directory is pointing somewhere else; empty it.
If it says the name does not match, the Worker in the dashboard is not called `smart-circle`: change `name`
in both `wrangler.toml` files to the dashboard's name.

## Way A: paste the small Worker (5 KB)

1. Open **dash.cloudflare.com** and sign in (a free account is enough).
2. **Workers & Pages → Create → Create Worker** (choose "Start with Hello World" if asked).
   Name it `smart-circle` and press **Deploy**.
3. Press **Edit code**. In the editor, select everything in `worker.js` and delete it.
4. On GitHub, open [`share-worker-lite.js`](share-worker-lite.js), press the **Copy raw file** button
   (two overlapping squares, top right of the file), and paste it into the empty editor.
5. Press **Deploy** (top right). Cloudflare shows the Worker's address, for example
   `https://smart-circle.yourname.workers.dev`.

The small Worker uses the copy of the share card stored on GitHub, so nothing else is needed.

## Way B: let GitHub install it (no copying)

1. In Cloudflare: **My Profile → API Tokens → Create Token → "Edit Cloudflare Workers" template → Continue → Create**.
   Copy the token (it is shown once).
2. In Cloudflare **Workers & Pages**, copy your **Account ID** (on the right of the page).
3. On GitHub: repository **Settings → Secrets and variables → Actions → New repository secret**:
   - `CLOUDFLARE_API_TOKEN` = the token
   - `CLOUDFLARE_ACCOUNT_ID` = the account ID
4. GitHub **Actions** tab → **Install the share Worker on Cloudflare** → **Run workflow**.
   When it turns green, the log shows the Worker's address (`https://smart-circle.<you>.workers.dev`).

This installs the full Worker (the card inside it). Run it again after changing the card or the wording.

## Check it, then switch the site over

1. Open the Worker's address in your browser: it should jump straight to the SMART Circle home page.
2. Open `https://developers.facebook.com/tools/debug/`, paste the Worker's address, press **Debug**:
   you should see the card with "SMART Circle: free lessons that show why it matters".
3. Only now connect it to the site: sign in as the admin, open **Dashboard → Settings**, paste the Worker's
   address (for example `https://smart-circle.yourname.workers.dev`, nothing after `.dev`) into
   **Share link address (Cloudflare Worker)** and press **Save**. Settings then shows links to test it.

   (Instead, it can go in `secrets.php`: `'app' => ['url' => 'https://smartcircle.gt.tc', 'share_url' => 'https://smart-circle.yourname.workers.dev'],`.
   The Settings field wins when both are set.)

4. Share the home page on WhatsApp (to yourself). WhatsApp remembers previews, so try a link you have not shared before.

**If the Worker's address shows "Hello World"**, the new code was not deployed: open Edit code again, check the
editor holds the SMART Circle code, and press Deploy.

## Changing the card or the wording

The card is `public/assets/brand/share-card.png`; each page's wording is in `share-worker.src.js` (`PAGES`).
After a change run `php tools/cloudflare/build.php`, then paste again (Way A) or re-run the workflow (Way B).
