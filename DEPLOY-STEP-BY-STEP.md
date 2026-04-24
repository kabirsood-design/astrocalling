# AstroCalling · Deploy step-by-step (10 minutes)

Follow these in order. Don't skip. Each step has a verification so you know it worked before moving on.

You'll end with a live site on `https://your-project.up.railway.app` that actually charges real payments and delivers the 20-page PDF. You can then point `tryastrocalling.com` at it.

---

## STEP 0 · Check what you have

Open a terminal on your computer (Terminal on Mac, Command Prompt on Windows) and run these one at a time:

```bash
git --version
python3 --version
```

- If `git --version` returns something like `git version 2.xx`, you're good. If it says "command not found", install Git from [git-scm.com/downloads](https://git-scm.com/downloads) and restart the terminal.
- Python is only needed if you want to test locally. Railway installs it for you in the cloud, so skip if not installed.

---

## STEP 1 · Upload this folder to GitHub (5 minutes)

Railway deploys from GitHub. You need to put the AstroCalling folder on GitHub first.

### 1a. Create a GitHub account (if you don't have one)

Go to [github.com](https://github.com) → click *Sign up* → follow the prompts. Free. No credit card.

### 1b. Create a new empty repo

1. Click the **+** in the top-right of GitHub → **New repository**
2. Repository name: `astrocalling` (or anything you like)
3. Leave it **Public** (easier) or Private — either works with Railway
4. **DO NOT** check "Add a README file", "Add .gitignore", or "Choose a license" — leave them unchecked
5. Click **Create repository**

You'll land on a page that shows "Quick setup" with commands. Keep that tab open — you'll need the URL at the top of it (looks like `https://github.com/yourname/astrocalling.git`).

### 1c. Push your local folder to GitHub

Open a terminal, replace `/path/to/project` with your actual folder path, and run these commands one by one:

```bash
cd /path/to/project

# Initialize git in this folder
git init

# Stage everything (except what's in .gitignore — .env is already protected)
git add .

# Commit
git commit -m "Initial AstroCalling commit"

# Rename branch to main (GitHub's default)
git branch -M main

# Connect to the GitHub repo you just created — use YOUR URL
git remote add origin https://github.com/YOURNAME/astrocalling.git

# Push
git push -u origin main
```

On the last command, GitHub will ask for credentials. Use a **Personal Access Token** as the password (go to GitHub → Settings → Developer settings → Personal access tokens → Fine-grained → Generate new token with *Contents: Read and write* scope for your repo).

### 1d. Verify

Refresh your GitHub repo page in the browser. You should now see all the files: `index.html`, `server.py`, `make_blueprint.py`, `Procfile`, `requirements.txt`, etc. **The `.env` file must NOT appear** — it's git-ignored on purpose. If you see `.env` there, delete it from GitHub immediately (it contains your secret key).

---

## STEP 2 · Create a Railway account (1 minute)

1. Go to [railway.com](https://railway.com)
2. Click **Login** → **Login with GitHub** → authorise
3. First deploy on Railway is free. They may ask for a credit card later; free tier stays at $0/month for small apps.

---

## STEP 3 · Deploy from GitHub (2 minutes)

1. Inside Railway, click **New Project**
2. Click **Deploy from GitHub repo**
3. If this is your first deploy, Railway will ask for permission to see your repos. Grant access to `astrocalling` (or "All repositories").
4. Pick your `astrocalling` repo from the list
5. Railway immediately starts building. You'll see build logs streaming. It detects Python, reads `requirements.txt`, installs everything, reads `Procfile`, and starts `gunicorn`.

**Wait for the build to finish** (2–3 minutes for the first build). When done, you'll see a green "Deployed" badge.

At this point, the app is running but **will crash** because we haven't added the environment variables yet. That's step 4.

---

## STEP 4 · Add your Razorpay credentials (1 minute)

Still inside your Railway project page:

1. Click the **service card** (the box in the middle showing your repo name)
2. Click the **Variables** tab at the top
3. Click **New Variable**, enter:
   - Name: `RAZORPAY_KEY_ID`
   - Value: `rzp_test_ShFjMaeYdBPHZk`
4. Click **Add**, then **New Variable** again:
   - Name: `RAZORPAY_KEY_SECRET`
   - Value: `GCqx4xsWfufP9f7fYbZH5kcB`
5. Railway auto-redeploys within 30 seconds. Wait for the green "Deployed" badge.

---

## STEP 5 · Generate a public URL (30 seconds)

1. Click the **Settings** tab of your service
2. Scroll to **Networking** section
3. Click **Generate Domain**
4. Railway gives you a URL like `https://astrocalling-production.up.railway.app`
5. Copy that URL

---

## STEP 6 · Test it end-to-end (2 minutes)

1. Open the Railway URL in Chrome / your browser
2. You should see the AstroCalling landing page
3. Click **Reveal My Blueprint** → it should smooth-scroll to the name field
4. Fill:
   - Name: `Test User`
   - Date of birth: any date, e.g. `20 April 1990`
   - Time: leave blank
   - Place: type `Mumbai` → pick from dropdown
   - Email: your real email
5. Click **Reveal My Blueprint** → you'll see the loading animation then the preview
6. Click the big **Unlock with Razorpay →** button
7. A payment modal opens showing ₹199
8. Click **Pay ₹199 with Razorpay**
9. The **real Razorpay checkout** should appear (NOT a fake loader). If you see a fake loader, something is wrong — tell me.
10. Enter test card:
    - Card number: `4111 1111 1111 1111`
    - CVV: `123`
    - Expiry: any future date like `12/30`
    - Name: anything
    - If OTP asked: `1234`
11. Payment goes through. You should see:
    - A new tab opens with your PDF download (a file named *AstroCalling - Test User - Life Calling Report.pdf*)
    - The original tab unlocks the full 20-chapter web report
12. Open the downloaded PDF — it should be **20+ pages** with your name, birth date, and place on the cover.

**If you see ONLY an 8-page PDF from window.print, something is misconfigured — stop and tell me.**

---

## STEP 7 · Point `tryastrocalling.com` at Railway (2 minutes)

1. In Railway → Settings → Networking → **Custom Domain**
2. Type `tryastrocalling.com` → click **Add Domain**
3. Railway shows you a CNAME value like `astrocalling-production.up.railway.app`
4. Open your DNS provider (wherever you bought the domain — GoDaddy, Namecheap, Cloudflare, etc.)
5. Add a CNAME record:
   - Host / Name: `@` (for root) or `www`
   - Target / Value: the CNAME Railway gave you
   - TTL: auto or 3600
6. Wait 5–30 minutes for DNS to propagate. Railway auto-provisions HTTPS.
7. Visit `https://tryastrocalling.com` — it should load your site.

For the root domain (`tryastrocalling.com` without `www.`), some registrars require an **ALIAS** or **ANAME** record instead of CNAME. Cloudflare and Namecheap handle root-CNAME via "CNAME flattening" — just use CNAME there too. GoDaddy requires ALIAS. If in doubt, just point `www.tryastrocalling.com` to the CNAME and set up a redirect from root → www.

---

## STEP 8 · Switch to live Razorpay keys (only when ready to accept real money)

Test keys accept `4111 1111 1111 1111` but never take real money. Live keys take real money.

1. Log in to [dashboard.razorpay.com](https://dashboard.razorpay.com)
2. Complete KYC if you haven't (PAN, bank, business details)
3. Go to **Settings → API Keys → Generate Live Key**
4. Copy the `KeyId` and `KeySecret`
5. In Railway → Variables, update both:
   - `RAZORPAY_KEY_ID = rzp_live_xxxxxxxx`
   - `RAZORPAY_KEY_SECRET = <the secret Razorpay just showed you>`
6. Railway redeploys automatically
7. Test with your own debit card for ₹199 — should actually charge now. Refund yourself from Razorpay dashboard afterward.

---

## STEP 9 · What to do when something goes wrong

### "Build failed" in Railway
- Click the build log. Usually says what's missing.
- Most common: you forgot to push a file. Run `git add -A && git commit -m "fix" && git push` from your local folder.

### "Application failed to respond"
- Click the service → **Logs** tab.
- Most common: missing env variable. Go back to Step 4.

### "Payment succeeded but I got the 8-page PDF"
- That's the old mock. Means the backend didn't answer. Check Logs — it'll say why `/api/verify-payment` failed.

### "Razorpay checkout doesn't appear"
- Check browser console (F12). Most common: CORS or key not set.
- Verify `/api/razorpay-key` works: open `https://YOUR-RAILWAY-URL/api/razorpay-key` → should return `{"key_id": "rzp_..."}`

### "Download link says 'invalid'"
- You restarted the server after a payment. Download tokens are in-memory and reset on restart. For production resilience, add SQLite — ask me for the 30-line patch.

---

## SUMMARY — what each file does

| File | Purpose | Must be on server? |
|---|---|---|
| `index.html` | Your landing page | Yes |
| `privacy.html`, `terms.html`, `refund.html` | Legal pages | Yes |
| `favicon.svg`, `AstroCalling-Sample-Blueprint.pdf` | Assets | Yes |
| `server.py` | Flask backend | **Yes** |
| `make_blueprint.py` | PDF generator | **Yes** |
| `requirements.txt` | Python dependencies | **Yes** |
| `Procfile` | Tells Railway how to start the server | **Yes** |
| `runtime.txt` | Python version | Yes |
| `.env` | Your secrets | **NO — Railway Variables instead** |
| `.env.example` | Template for other devs | Optional |
| `.gitignore` | Prevents .env from being committed | **Yes** |

---

## DO NOT do these things

- ❌ Don't upload `.env` to GitHub. Ever. Anyone who sees it can drain your Razorpay account.
- ❌ Don't upload to `public_html` again. cPanel static hosting cannot run Python.
- ❌ Don't share your `RAZORPAY_KEY_SECRET` with anyone. It never leaves the server.
- ❌ Don't test with your real card on test keys — it won't charge, but also won't tell you if live keys work. Use test card `4111 1111 1111 1111` with test keys, and your own card with live keys.

---

## That's it.

If everything above works, you have a live, secure, payment-integrated AstroCalling site with personalised PDF delivery. Railway bills based on usage — small projects stay on the free tier ($0/month). If you get traffic, paid plans start at $5/month.

If any step fails, copy the exact error message (screenshot or text) and tell me.
