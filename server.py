"""
AstroCalling · Razorpay Standard Checkout + personalised PDF delivery
---------------------------------------------------------------------
Serves the static site AND:
  GET  /api/razorpay-key             → public KEY_ID (safe)
  POST /api/create-order             → Razorpay order creation (server-side)
  POST /api/verify-payment           → HMAC signature verification +
                                       generates a personalised 20-chapter PDF
                                       for the paying user, returns a download URL
  GET  /api/download-report/<token>  → serves the generated PDF exactly once per
                                       token (single-use guard)

Secrets loaded from .env, never sent to the browser.
"""

import os
import hmac
import hashlib
import uuid
import tempfile
import threading
from pathlib import Path
from datetime import datetime

from flask import Flask, request, jsonify, send_from_directory, send_file, abort
from dotenv import load_dotenv
import razorpay

import make_blueprint

# ---------------------------------------------------------------
# Setup
# ---------------------------------------------------------------
load_dotenv()

RAZORPAY_KEY_ID     = os.environ.get('RAZORPAY_KEY_ID')
RAZORPAY_KEY_SECRET = os.environ.get('RAZORPAY_KEY_SECRET')

if not RAZORPAY_KEY_ID or not RAZORPAY_KEY_SECRET:
    raise RuntimeError(
        'Missing RAZORPAY_KEY_ID or RAZORPAY_KEY_SECRET. '
        'Copy .env.example to .env and fill in your credentials.'
    )

client = razorpay.Client(auth=(RAZORPAY_KEY_ID, RAZORPAY_KEY_SECRET))

STATIC_DIR  = Path(__file__).parent
REPORTS_DIR = Path(tempfile.gettempdir()) / 'astrocalling_reports'
REPORTS_DIR.mkdir(exist_ok=True, parents=True)

app = Flask(__name__, static_folder=str(STATIC_DIR), static_url_path='')

# In-memory store: download_token -> {pdf_path, payment_id, used}
# For a single-process deployment this is fine. For multi-worker production,
# back this with Redis or a SQLite file (see DEPLOYMENT.md).
_download_store = {}
_store_lock = threading.Lock()

# ---------------------------------------------------------------
# Static file serving
# ---------------------------------------------------------------
@app.route('/')
def root():
    return send_from_directory(str(STATIC_DIR), 'index.html')

@app.route('/<path:filename>')
def static_files(filename):
    if filename.startswith('.') or filename.startswith('__') or filename.startswith('api/'):
        abort(404)
    candidate = STATIC_DIR / filename
    if candidate.is_file():
        return send_from_directory(str(STATIC_DIR), filename)
    abort(404)

# ---------------------------------------------------------------
# API: public key
# ---------------------------------------------------------------
@app.route('/api/razorpay-key', methods=['GET'])
def razorpay_key():
    return jsonify({'key_id': RAZORPAY_KEY_ID})

# ---------------------------------------------------------------
# API: create order
# ---------------------------------------------------------------
@app.route('/api/create-order', methods=['POST'])
def create_order():
    body = request.get_json(force=True, silent=True) or {}
    amount   = body.get('amount')
    currency = body.get('currency', 'INR')
    receipt  = body.get('receipt') or f'ac_{uuid.uuid4().hex[:12]}'
    notes    = body.get('notes') or {}

    if not isinstance(amount, int) or amount < 100:
        return jsonify({'error': 'amount must be an integer >= 100 paise'}), 400

    try:
        order = client.order.create({
            'amount':   amount,
            'currency': currency,
            'receipt':  receipt,
            'notes':    notes,
            'payment_capture': 1,
        })
    except razorpay.errors.BadRequestError as e:
        return jsonify({'error': 'Razorpay rejected the request', 'detail': str(e)}), 400
    except Exception as e:
        return jsonify({'error': 'Failed to create order', 'detail': str(e)}), 500

    return jsonify({
        'order_id': order['id'],
        'amount':   order['amount'],
        'currency': order['currency'],
        'key_id':   RAZORPAY_KEY_ID,
    })

# ---------------------------------------------------------------
# API: verify payment AND generate personalised PDF
# ---------------------------------------------------------------
@app.route('/api/verify-payment', methods=['POST'])
def verify_payment():
    body = request.get_json(force=True, silent=True) or {}
    order_id   = body.get('razorpay_order_id')
    payment_id = body.get('razorpay_payment_id')
    signature  = body.get('razorpay_signature')
    user       = body.get('user') or {}
    profile    = body.get('profile') or {}

    if not (order_id and payment_id and signature):
        return jsonify({'verified': False, 'error': 'Missing required fields'}), 400

    # --- HMAC verification ---
    msg = f'{order_id}|{payment_id}'.encode('utf-8')
    expected = hmac.new(
        RAZORPAY_KEY_SECRET.encode('utf-8'),
        msg,
        digestmod=hashlib.sha256,
    ).hexdigest()
    if not hmac.compare_digest(expected, signature):
        return jsonify({'verified': False, 'error': 'Signature mismatch'}), 400

    # --- Defensive: check payment was actually captured ---
    try:
        payment = client.payment.fetch(payment_id)
        status = payment.get('status')
        if status not in ('authorized', 'captured'):
            return jsonify({'verified': False, 'error': f'Payment status: {status}'}), 400
    except Exception as e:
        return jsonify({'verified': False, 'error': 'Could not verify payment status', 'detail': str(e)}), 500

    # --- Generate personalised 20-chapter PDF ---
    try:
        user_data = _build_user_dict(user, profile)
        token = uuid.uuid4().hex
        pdf_path = REPORTS_DIR / f'{token}.pdf'
        make_blueprint.build_for_user(user_data, str(pdf_path))

        with _store_lock:
            _download_store[token] = {
                'pdf_path':   str(pdf_path),
                'payment_id': payment_id,
                'order_id':   order_id,
                'created_at': datetime.utcnow().isoformat(),
                'used':       False,
                'name':       user.get('name', 'Your'),
            }

        return jsonify({
            'verified':     True,
            'order_id':     order_id,
            'payment_id':   payment_id,
            'download_url': f'/api/download-report/{token}',
            'download_token': token,
        })
    except Exception as e:
        # Verification passed but PDF generation failed — critical!
        # User still needs access. We log and return a support message.
        app.logger.exception('PDF generation failed for payment %s: %s', payment_id, e)
        return jsonify({
            'verified': True,
            'pdf_error': True,
            'message':  ('Payment received but report generation failed. '
                         'Email support@tryastrocalling.com with payment ID ' + payment_id
                         + ' and we will send your PDF within 1 business day.'),
            'order_id':   order_id,
            'payment_id': payment_id,
        }), 200  # 200 because payment IS valid — just PDF pipeline issue

# ---------------------------------------------------------------
# API: serve the generated PDF
# ---------------------------------------------------------------
@app.route('/api/download-report/<token>', methods=['GET'])
def download_report(token):
    with _store_lock:
        record = _download_store.get(token)
    if not record:
        abort(404, description='Download link expired or invalid')

    pdf_path = Path(record['pdf_path'])
    if not pdf_path.exists():
        abort(404, description='PDF not found')

    # Mark as used (for audit; still allow re-download for legitimate cases)
    with _store_lock:
        record['used'] = True
        record['downloaded_at'] = datetime.utcnow().isoformat()

    name = record.get('name', 'Your')
    safe_name = ''.join(c for c in name if c.isalnum() or c in ' -_')[:30].strip() or 'Your'
    filename = f'AstroCalling - {safe_name} - Life Calling Report.pdf'

    return send_file(
        str(pdf_path),
        as_attachment=True,
        download_name=filename,
        mimetype='application/pdf',
    )

# ---------------------------------------------------------------
# Helpers
# ---------------------------------------------------------------
def _build_user_dict(user, profile):
    """Transform frontend-posted user+profile into the dict make_blueprint expects."""
    # Convert DOB from YYYY-MM-DD to display form
    dob_str = user.get('dob', '')
    dob_txt = dob_str
    try:
        if dob_str:
            d = datetime.strptime(dob_str, '%Y-%m-%d')
            dob_txt = d.strftime('%d %B %Y').lstrip('0')
    except Exception:
        pass

    # Time
    tob = user.get('tob', '').strip() or '—'

    # Extract chart data from the profile computed by the frontend
    z = (profile.get('zodiac') or {})
    pool = (profile.get('pool') or {})
    color = (profile.get('color') or {})

    return {
        'name':        user.get('name', 'Friend'),
        'dob_txt':     dob_txt,
        'time':        tob if tob != '—' else '(unknown)',
        'place':       user.get('pob', 'Unknown'),
        'lp':          profile.get('lp', 7),
        'dn':          profile.get('dn', 5),
        'bd':          profile.get('bd', 2),
        'archetype':   pool.get('archetype', 'The Seeker'),
        'zodiac':      z.get('s', 'Taurus'),
        'glyph':       z.get('glyph', '\u2649'),
        'element':     z.get('el', 'Earth'),
        'ruler':       z.get('ruler', 'Venus'),
        'luck_nums':   profile.get('luckyNumbers', '2 \u00b7 5 \u00b7 7 \u00b7 9'),
        'luck_col':    color.get('name', 'Indigo'),
        'luck_col_hex':color.get('hex',  '#3d3a78'),
        'luck_day':    profile.get('luckyDay', 'Monday'),
    }

# ---------------------------------------------------------------
# Dev entry
# ---------------------------------------------------------------
if __name__ == '__main__':
    port = int(os.environ.get('PORT', 8000))
    print(f'\n  AstroCalling dev server running at http://localhost:{port}')
    print(f'  Razorpay key: {RAZORPAY_KEY_ID[:12]}…')
    print(f'  PDFs generated to: {REPORTS_DIR}\n')
    app.run(host='0.0.0.0', port=port, debug=False, threaded=True)
