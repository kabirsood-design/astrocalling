# AstroCalling · Deployment Guide

**AstroCalling is NOT a pure static site anymore.** It needs a Python server to (a) create Razorpay orders, (b) verify payment signatures, and (c) generate the personalised 20-chapter PDF. Without that server, you will get one of two bad outcomes:

1. **Payment bypass** — the frontend detects a missing backend and (in the old version) fell back to a mock payment that gave people the report for free. Fixed: the new frontend now refuses to proceed without a backend.
2. **Wrong PDF** — the browser's `window.print()` gives you the 8-page web rendering, not the 20+ page typeset PDF.

## Why `public_html` does not work

`public_html` is the document root on most cPanel / shared-hosting setups. It runs **static files through Apache or Nginx only**. It does not execute Python. If you upload `server.py` there it will either be served as plain text to anyone who asks for it (leaking your code + possibly logic) or return 404.

You need a host that runs Python processes.

---

## Fastest paths to a working production deployment

### Option 1 — Railway (recommended, 5 minutes)

Railway auto-detects Python projects, runs them with the right port, and gives you free HTTPS.

1. Push this folder to a GitHub repo (include everything except `.env` — it's already in `.gitignore`).
2. Go to [railway.app](https://railway.app), **New Project → Deploy from GitHub → pick the repo**.
3. In Railway's project → **Variables**, add:
   - `RAZORPAY_KEY_ID = rzp_test_ShFjMaeYdBPHZk`
   - `RAZORPAY_KEY_SECRET = GCqx4xsWfufP9f7fYbZH5kcB`
4. In **Settings → Networking**, click *Generate Domain*. Railway assigns `your-project.up.railway.app`.
5. Done. Open the URL, run through payment.
6. When ready for production, swap the test keys for your live keys in Variables.

Custom domain (`tryastrocalling.com`): **Settings → Domains → Add Custom Domain**, paste `tryastrocalling.com`, follow the CNAME instructions in your DNS registrar.

### Option 2 — Render (5 minutes, also free tier)

1. Push to GitHub.
2. [render.com](https://render.com) → **New → Web Service → connect repo**.
3. Render's detector reads `requirements.txt` automatically. For the start command, set:
   ```
   gunicorn --bind 0.0.0.0:$PORT server:app
   ```
   (Install `gunicorn` by adding it to `requirements.txt`.)
4. Add environment variables in **Environment**: `RAZORPAY_KEY_ID`, `RAZORPAY_KEY_SECRET`.
5. Render gives you `your-app.onrender.com`. Add the CNAME under **Custom Domain**.

### Option 3 — Fly.io

```bash
fly launch        # asks a few questions, auto-writes fly.toml + Dockerfile
fly secrets set RAZORPAY_KEY_ID=rzp_test_ShFjMaeYdBPHZk RAZORPAY_KEY_SECRET=...
fly deploy
```

### Option 4 — cPanel with Python App support

Some cPanel hosts (BigRock, HostGator business plans, Hostinger Premium+, GoDaddy VPS, etc.) do support Python via the *Setup Python App* module. If yours does:

1. cPanel → **Setup Python App**.
2. Python version: 3.10+. Application root: the folder where you uploaded files (NOT `public_html` directly — usually `~/astrocalling`).
3. Application URL: `/` (or `/astrocalling`).
4. Startup file: `server.py`. Application entry point: `app` (our Flask object is called `app`).
5. Click **Create** — cPanel creates a venv and a `passenger_wsgi.py`.
6. Enter the virtualenv: open **Terminal** in cPanel, `cd ~/astrocalling`, activate the venv cPanel created, then `pip install -r requirements.txt`.
7. In **Environment variables** section of the Python App page, add `RAZORPAY_KEY_ID` and `RAZORPAY_KEY_SECRET`.
8. **Restart** the app from the cPanel Python App page.
9. Visit the Application URL — it should serve `index.html`.

Note: if your cPanel host does NOT have the Python App feature, **no amount of uploading files will work**. Switch hosts.

---

## One-time local smoke test

Before deploying, verify everything works locally:

```bash
cd /path/to/project
pip install -r requirements.txt
python3 server.py
# → "AstroCalling dev server running at http://localhost:8000"
```

Open `http://localhost:8000` in Chrome. Fill the form, hit *Reveal My Blueprint*, open the preview, click *Unlock with Razorpay*, click *Pay*. Use Razorpay test cards:

- **Visa test card**: `4111 1111 1111 1111` · CVV `123` · any future expiry
- **UPI test**: `success@razorpay`
- **OTP** when prompted: `1234`

On success:
1. Payment modal closes
2. A new tab / download pops up: *AstroCalling - <YourName> - Life Calling Report.pdf* — this is the real 20+ page typeset PDF
3. Full report section renders in the browser

If payment bypass is attempted (e.g. hitting the unlock button without going through Razorpay), nothing should unlock. Verify by watching the network tab.

---

## Known production caveats

- **In-memory download store**. The current server stores download tokens in a Python dict. If you restart the server, previous download links break. Not a data loss issue (payment is safe via Razorpay), but users who paid minutes before a restart can't re-download. For bulletproof delivery, back the store with SQLite (one 30-line change) — ask me when you're ready.
- **PDF generation does not run in parallel.** `make_blueprint.build_for_user` serialises behind a lock (the PDF template uses module-level globals). This is fine for up to ~50 concurrent payments. Beyond that, convert the PDF template to use instance state.
- **No webhook.** The current setup only verifies the synchronous Razorpay response. For refund, dispute, and async events, add a `POST /api/razorpay-webhook` that verifies using your webhook secret (set in Razorpay dashboard, separate from API secret).

## Going live checklist

- [ ] Swap test keys for live keys in your host's env variables
- [ ] Configure Razorpay webhook URL → `https://tryastrocalling.com/api/razorpay-webhook` (when webhook is implemented)
- [ ] Verify custom domain + HTTPS certificate
- [ ] Test one real `₹1` payment end-to-end before announcing
- [ ] Set up uptime monitoring (UptimeRobot, free) on `/`
- [ ] Configure log retention (Railway/Render/Fly all offer this out of the box)
- [ ] Replace in-memory `_download_store` with SQLite for safety across restarts
