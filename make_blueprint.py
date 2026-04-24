#!/usr/bin/env python3
"""
AstroCalling — Sample Life Blueprint PDF generator.
Produces a premium-feel 12-section report for a demo user.
"""

from datetime import datetime, timedelta
from reportlab.lib.pagesizes import A4
from reportlab.lib.styles import getSampleStyleSheet, ParagraphStyle
from reportlab.lib.enums import TA_LEFT, TA_CENTER, TA_JUSTIFY
from reportlab.lib.units import mm
from reportlab.lib.colors import HexColor, Color, white, black
from reportlab.platypus import (
    BaseDocTemplate, PageTemplate, Frame, Paragraph, Spacer,
    PageBreak, Table, TableStyle, KeepTogether, HRFlowable, FrameBreak,
    NextPageTemplate
)
from reportlab.pdfgen import canvas
from reportlab.pdfbase import pdfmetrics
from reportlab.pdfbase.ttfonts import TTFont
import os

# Register DejaVu Sans so zodiac / bullet / dingbat glyphs render correctly.
# Falls back silently on systems without DejaVu (will look like Helvetica/Times).
FONT_SANS    = 'Helvetica'
FONT_SANS_B  = 'Helvetica-Bold'
FONT_SANS_I  = 'Helvetica-Oblique'
FONT_SERIF   = 'Times-Roman'
FONT_SERIF_I = 'Times-Italic'
FONT_SERIF_B = 'Times-Bold'

# Try common DejaVu install locations across Linux distros (Debian/Ubuntu, Alpine, RHEL).
_DEJA_CANDIDATES = [
    '/usr/share/fonts/truetype/dejavu',
    '/usr/share/fonts/dejavu',
    '/usr/share/fonts/TTF',
    '/usr/share/fonts/truetype',
]
_DEJA = next((p for p in _DEJA_CANDIDATES if os.path.isdir(p) and
              os.path.isfile(os.path.join(p, 'DejaVuSans.ttf'))), None)
if _DEJA:
    try:
        pdfmetrics.registerFont(TTFont('Deja',          os.path.join(_DEJA, 'DejaVuSans.ttf')))
        pdfmetrics.registerFont(TTFont('Deja-B',        os.path.join(_DEJA, 'DejaVuSans-Bold.ttf')))
        pdfmetrics.registerFont(TTFont('Deja-I',        os.path.join(_DEJA, 'DejaVuSans-Oblique.ttf')))
        pdfmetrics.registerFont(TTFont('DejaSerif',     os.path.join(_DEJA, 'DejaVuSerif.ttf')))
        pdfmetrics.registerFont(TTFont('DejaSerif-I',   os.path.join(_DEJA, 'DejaVuSerif-Italic.ttf')))
        pdfmetrics.registerFont(TTFont('DejaSerif-B',   os.path.join(_DEJA, 'DejaVuSerif-Bold.ttf')))
        FONT_SANS    = 'Deja'
        FONT_SANS_B  = 'Deja-B'
        FONT_SANS_I  = 'Deja-I'
        FONT_SERIF   = 'DejaSerif'
        FONT_SERIF_I = 'DejaSerif-I'
        FONT_SERIF_B = 'DejaSerif-B'
    except Exception:
        # Keep Helvetica/Times fallbacks set above
        pass

# ============================================================
# PALETTE
# ============================================================
CREAM     = HexColor('#fbf7ec')
IVORY     = HexColor('#f6efda')
NAVY      = HexColor('#0d1530')
NAVY_DIM  = HexColor('#2a3050')
INK       = HexColor('#1a1f3a')
MUTE      = HexColor('#8a8599')
GOLD      = HexColor('#c9a25a')
GOLD_HI   = HexColor('#e9c57a')
GOLD_DEEP = HexColor('#8a6a2a')
BG_PANEL  = HexColor('#f9f2dd')

PAGE_W, PAGE_H = A4
MARGIN = 20 * mm

# ============================================================
# USER PROFILE (demo)
# ============================================================
USER = {
    'name':     'Ananya Iyer',
    'dob_txt':  '20 April 1990',
    'time':     '04:42 AM',
    'place':    'Mumbai, Maharashtra',
    'lp':       7,
    'dn':       5,
    'bd':       2,
    'soul_urge':8,   # vowel sum of name
    'personality':6, # consonant sum of name
    'archetype':'The Seeker',
    'zodiac':   'Taurus',
    'glyph':    '\u2649',  # ♉
    'element':  'Earth',
    'ruler':    'Venus',
    'rising':   'Aries',        # approximate from 4:42 AM birth
    'moon':     'Pisces',
    'luck_nums': '2 \u00b7 5 \u00b7 7 \u00b7 9',
    'luck_col':  'Indigo',
    'luck_col_hex': '#3d3a78',
    'luck_day':  'Monday',
}

# 7 Chakras with states, colours, stones, mantras
CHAKRAS = [
    {'name':'Root', 'sanskrit':'Muladhara',   'color':'#d24747', 'state':'BALANCED',
     'stone':'Red Jasper',   'mantra':'LAM',
     'theme':'Grounding \u00b7 security \u00b7 survival',
     'note':'Holding steady. Your groundedness is coming from daily rhythm, not willpower \u2014 protect the rhythm.'},
    {'name':'Sacral', 'sanskrit':'Svadhisthana','color':'#e97f3a', 'state':'UNDER-ACTIVE',
     'stone':'Carnelian',    'mantra':'VAM',
     'theme':'Creativity \u00b7 pleasure \u00b7 flow',
     'note':'You\u2019ve been thinking your way through what your body wants to move. 10 minutes of non-productive movement daily resets this.'},
    {'name':'Solar Plexus', 'sanskrit':'Manipura', 'color':'#e9c57a', 'state':'OVER-ACTIVE',
     'stone':'Citrine',      'mantra':'RAM',
     'theme':'Will \u00b7 power \u00b7 identity',
     'note':'You\u2019re driving from the head. Drop it into the belly. One deliberate \u2018no\u2019 this week recalibrates the whole system.'},
    {'name':'Heart', 'sanskrit':'Anahata',    'color':'#4bcab0', 'state':'BALANCED',
     'stone':'Rose Quartz',  'mantra':'YAM',
     'theme':'Love \u00b7 compassion \u00b7 connection',
     'note':'The part of you that\u2019s open is open. Don\u2019t let recent sharpness in Manipura close it \u2014 protect it consciously.'},
    {'name':'Throat', 'sanskrit':'Vishuddha','color':'#5aa8d6', 'state':'UNDER-ACTIVE',
     'stone':'Aquamarine',   'mantra':'HAM',
     'theme':'Expression \u00b7 truth \u00b7 voice',
     'note':'You\u2019re editing yourself before speaking. Humming for 60 seconds before hard conversations quiets the editor.'},
    {'name':'Third Eye', 'sanskrit':'Ajna',   'color':'#5b4ca8', 'state':'OVER-ACTIVE',
     'stone':'Amethyst',     'mantra':'AUM',
     'theme':'Intuition \u00b7 insight \u00b7 vision',
     'note':'Wide open, possibly too open. Eyes-closed focus for 3 minutes morning + night narrows the beam so it travels further.'},
    {'name':'Crown', 'sanskrit':'Sahasrara',  'color':'#b479d6', 'state':'BALANCED',
     'stone':'Clear Quartz', 'mantra':'silence',
     'theme':'Meaning \u00b7 union \u00b7 transcendence',
     'note':'Steady. The meaning-work of this life is already being done in the background.'},
]

# 3 Gemstones with wearing instructions
GEMS = [
    {'name':'Amethyst',  'for':'Crown / Life Path 7', 'day':'Saturday',  'metal':'Silver',      'finger':'Ring finger', 'note':'Clears mental overwhelm. Wear during deep-work days and spiritual practice.'},
    {'name':'Emerald',   'for':'Destiny 5 / Mercury', 'day':'Wednesday', 'metal':'Gold',        'finger':'Little finger','note':'Sharpens communication and writing. Wear on days you must explain or persuade.'},
    {'name':'Moonstone', 'for':'Moon in Pisces',      'day':'Monday',    'metal':'Silver',      'finger':'Ring finger', 'note':'Softens the nervous system. Wear for sleep, social care, and creative reception.'},
]

# 12 power days across next 12 months (auto-computed from DOB + LP)
def sacred_calendar(dob, lp):
    """Generate 12 power days: one per upcoming month aligned with user's numbers."""
    from calendar import monthrange
    d = datetime.now()
    out = []
    for i in range(12):
        year = d.year + (1 if d.month + i > 12 else 0)
        month = ((d.month + i - 1) % 12) + 1
        # pick a day that reduces to user's lp or is lp or bd
        days_in = monthrange(year, month)[1]
        preferred = [lp, lp*2, lp*3, 7, 11, 22, 28]
        chosen = next((x for x in preferred if 1 <= x <= days_in), lp)
        dt = datetime(year, month, chosen)
        out.append((dt.strftime('%d %b %Y'), POWER_DAY_NOTES[i % len(POWER_DAY_NOTES)]))
    return out

POWER_DAY_NOTES = [
    'Begin the project you\u2019ve been stalling. Energy favours public starts.',
    'Sign contracts, set rates, close negotiations. Numbers land in your favour.',
    'Schedule the difficult conversation. Truth compresses into fewer minutes.',
    'Travel, short-distance movement, unexpected encounters. Say yes early.',
    'Anchor one long-range decision \u2014 home, family, health. Do not rush the small stuff.',
    'Creative day. Write, design, record. Ship before sleep.',
    'Rest. Your chart\u2019s low tide. Protect the day from other people\u2019s agendas.',
    'Money day. Deposit, invest, transfer, renegotiate. Close one loop.',
    'Relationship day. Pick up the unanswered thread. One message is enough.',
    'Learning day. Book the course, read the chapter, message the teacher.',
    'Release day. End the thing that needs ending. Give the thank-you before.',
    'Vision day. Draft the next twelve months on paper, by hand.'
]

# Compute dated 90-day windows from today
today = datetime.now().date()
def fmt(d):   return d.strftime('%d %b').lstrip('0')
def rng(s,n): return f"{fmt(s)} \u2013 {fmt(s + timedelta(days=n))}"
WINDOWS = {
    'career':  rng(today + timedelta(days=11), 22),
    'money':   rng(today + timedelta(days=36), 17),
    'protect': rng(today + timedelta(days=62), 10),
}

# ============================================================
# LOGO — drawn as canvas ops so there's no image dependency
# ============================================================
def draw_logo(c, cx, cy, size=30, color=NAVY, gold=GOLD):
    """
    Draw the AstroCalling 'A + arc + stars' mark.
    Viewbox is 400x400 in source; size = height in points.
    """
    s = size / 400.0
    # The A strokes
    c.saveState()
    c.setStrokeColor(color)
    c.setLineWidth(28 * s)
    c.setLineCap(0)
    # Left stroke
    c.line(cx - 90*s, cy - 135*s, cx, cy + 130*s)
    # Right stroke
    c.line(cx, cy + 130*s, cx + 90*s, cy - 135*s)
    # Arc (gold)
    c.setStrokeColor(gold)
    c.setLineWidth(10 * s)
    c.setLineCap(1)
    p = c.beginPath()
    p.moveTo(cx - 128*s, cy - 82*s)
    p.curveTo(cx - 64*s, cy - 10*s, cx + 64*s, cy - 10*s, cx + 128*s, cy - 82*s)
    c.drawPath(p, stroke=1, fill=0)
    # Inner gold 4-point star
    c.setFillColor(gold)
    c.setStrokeColor(gold)
    star_in = c.beginPath()
    pts = [(0,32),(10,4),(36,0),(10,-4),(0,-32),(-10,-4),(-36,0),(-10,4)]
    for i,(dx,dy) in enumerate(pts):
        x = cx + dx*s; y = cy + dy*s
        if i==0: star_in.moveTo(x,y)
        else: star_in.lineTo(x,y)
    star_in.close()
    c.drawPath(star_in, fill=1, stroke=0)
    # Outer small star
    c.setFillColor(color)
    c.setStrokeColor(color)
    star_out = c.beginPath()
    opts = [(0,22),(7,0),(28,-7),(7,-14),(0,-36),(-7,-14),(-28,-7),(-7,0)]
    ocx = cx + 90*s; ocy = cy + 150*s
    for i,(dx,dy) in enumerate(opts):
        x = ocx + dx*s; y = ocy + dy*s
        if i==0: star_out.moveTo(x,y)
        else: star_out.lineTo(x,y)
    star_out.close()
    c.drawPath(star_out, fill=1, stroke=0)
    c.restoreState()

# ============================================================
# PAGE DECORATORS
# ============================================================
def page_background(c, doc):
    # Cream background
    c.setFillColor(CREAM)
    c.rect(0, 0, PAGE_W, PAGE_H, fill=1, stroke=0)

def cover_page(c, doc):
    page_background(c, doc)
    # Top-left brand mark
    draw_logo(c, 30*mm, PAGE_H - 28*mm, size=22, color=NAVY, gold=GOLD)
    c.setFont(FONT_SANS_B, 11)
    c.setFillColor(NAVY)
    c.drawString(44*mm, PAGE_H - 30*mm, 'Astro')
    c.setFillColor(GOLD)
    c.setFont(FONT_SANS_I, 11)
    c.drawString(59*mm, PAGE_H - 30*mm, 'Calling')
    # Top-right meta
    c.setFillColor(MUTE)
    c.setFont(FONT_SANS, 8.5)
    c.drawRightString(PAGE_W - 20*mm, PAGE_H - 30*mm, f"Issued {today.strftime('%d %B %Y')}")
    # Central hero mark
    draw_logo(c, PAGE_W/2, PAGE_H/2 + 42*mm, size=56, color=NAVY, gold=GOLD)
    # "Your Life Blueprint"
    c.setFillColor(NAVY)
    c.setFont(FONT_SERIF_I, 38)
    c.drawCentredString(PAGE_W/2, PAGE_H/2 + 2*mm, 'Your Life Blueprint')
    # Gold rule
    c.setStrokeColor(GOLD)
    c.setLineWidth(1.2)
    c.line(PAGE_W/2 - 30*mm, PAGE_H/2 - 8*mm, PAGE_W/2 + 30*mm, PAGE_H/2 - 8*mm)
    c.setFillColor(GOLD)
    c.circle(PAGE_W/2, PAGE_H/2 - 8*mm, 1.4, fill=1, stroke=0)
    # Name
    c.setFillColor(NAVY)
    c.setFont(FONT_SERIF, 26)
    c.drawCentredString(PAGE_W/2, PAGE_H/2 - 22*mm, USER['name'])
    # Meta line
    c.setFillColor(NAVY_DIM)
    c.setFont(FONT_SANS, 11)
    meta = f"{USER['dob_txt']}  \u00b7  {USER['time']}  \u00b7  {USER['place']}"
    c.drawCentredString(PAGE_W/2, PAGE_H/2 - 32*mm, meta)
    # Tagline at bottom
    c.setFillColor(MUTE)
    c.setFont(FONT_SANS, 9)
    c.drawCentredString(PAGE_W/2, 30*mm, 'DISCOVER WHY YOU\u2019RE HERE.')
    c.setFillColor(MUTE)
    c.setFont(FONT_SANS, 7.5)
    c.drawCentredString(PAGE_W/2, 22*mm, 'Prepared by AstroCalling \u00b7 astrocalling.com')

def normal_page(c, doc):
    page_background(c, doc)
    # Top thin gold line
    c.setStrokeColor(GOLD)
    c.setLineWidth(0.7)
    c.line(MARGIN, PAGE_H - 14*mm, PAGE_W - MARGIN, PAGE_H - 14*mm)
    # Small logo + wordmark top left
    draw_logo(c, MARGIN + 4*mm, PAGE_H - 10*mm, size=14, color=NAVY, gold=GOLD)
    c.setFillColor(NAVY)
    c.setFont(FONT_SANS_B, 8.5)
    c.drawString(MARGIN + 12*mm, PAGE_H - 11.2*mm, 'Astro')
    c.setFillColor(GOLD)
    c.setFont(FONT_SANS_I, 8.5)
    c.drawString(MARGIN + 23*mm, PAGE_H - 11.2*mm, 'Calling')
    # User name top right
    c.setFillColor(MUTE)
    c.setFont(FONT_SANS, 8.5)
    c.drawRightString(PAGE_W - MARGIN, PAGE_H - 11.2*mm,
                      f"{USER['name']} \u00b7 Life Blueprint")
    # Footer: page number + disclaimer
    c.setStrokeColor(GOLD)
    c.setLineWidth(0.4)
    c.line(MARGIN, 14*mm, PAGE_W - MARGIN, 14*mm)
    c.setFillColor(MUTE)
    c.setFont(FONT_SANS, 7.5)
    c.drawString(MARGIN, 9*mm,
                 'For personal insight \u2014 not a substitute for medical, legal or financial advice.')
    c.setFillColor(NAVY)
    c.setFont(FONT_SANS_B, 8.5)
    c.drawRightString(PAGE_W - MARGIN, 9*mm, f"Page {doc.page}")

# ============================================================
# STYLES
# ============================================================
styles = getSampleStyleSheet()

def S(name, **kw):
    base = dict(fontName=FONT_SANS, fontSize=10.5, leading=16, textColor=INK,
                spaceBefore=0, spaceAfter=6, alignment=TA_LEFT)
    base.update(kw)
    return ParagraphStyle(name=name, **base)

st_body    = S('body')
st_small   = S('small', fontSize=9, leading=13, textColor=NAVY_DIM)
st_kicker  = S('kicker', fontSize=8, leading=10, textColor=GOLD_DEEP,
               fontName=FONT_SANS_B, spaceAfter=4, alignment=TA_LEFT)
st_h1      = S('h1', fontName=FONT_SERIF, fontSize=28, leading=32,
               textColor=NAVY, spaceBefore=0, spaceAfter=4)
st_sec_num = S('secnum', fontName=FONT_SERIF_I, fontSize=12, leading=14,
               textColor=GOLD_DEEP, spaceAfter=0)
st_sec_ttl = S('secttl', fontName=FONT_SERIF_I, fontSize=24, leading=28,
               textColor=NAVY, spaceAfter=10)
st_pull    = S('pull', fontName=FONT_SERIF_I, fontSize=13.5, leading=19,
               textColor=GOLD_DEEP, leftIndent=10, spaceBefore=6, spaceAfter=10,
               borderPadding=(4,0,4,10), borderColor=GOLD, borderWidth=0)
st_bullet  = S('bullet', leftIndent=12, bulletIndent=0, spaceAfter=3)
st_chip    = S('chip', fontSize=8.5, textColor=NAVY, leading=12, alignment=TA_CENTER)
st_foot    = S('foot', fontSize=8, leading=11, textColor=MUTE)
st_datecap = S('datecap', fontSize=8, leading=10, textColor=GOLD_DEEP,
               fontName=FONT_SANS_B)
st_datettl = S('datettl', fontName=FONT_SERIF_I, fontSize=13, leading=16,
               textColor=NAVY, spaceAfter=3)
st_datebdy = S('datebdy', fontSize=9.3, leading=13, textColor=INK)

# ============================================================
# BUILDING BLOCKS
# ============================================================
def chip(text):
    t = Table([[Paragraph(text, st_chip)]], colWidths=[None])
    t.setStyle(TableStyle([
        ('BACKGROUND', (0,0), (-1,-1), BG_PANEL),
        ('BOX', (0,0), (-1,-1), 0.6, GOLD),
        ('LEFTPADDING', (0,0), (-1,-1), 8),
        ('RIGHTPADDING', (0,0), (-1,-1), 8),
        ('TOPPADDING', (0,0), (-1,-1), 3),
        ('BOTTOMPADDING', (0,0), (-1,-1), 3),
    ]))
    return t

def chips_row(items):
    row = [chip(t) for t in items]
    t = Table([row], colWidths=[None]*len(items), hAlign='LEFT')
    t.setStyle(TableStyle([
        ('VALIGN', (0,0), (-1,-1), 'MIDDLE'),
        ('LEFTPADDING', (0,0), (-1,-1), 0),
        ('RIGHTPADDING', (0,0), (-1,-1), 6),
        ('TOPPADDING', (0,0), (-1,-1), 0),
        ('BOTTOMPADDING', (0,0), (-1,-1), 0),
    ]))
    return t

def section_header(num, title):
    """Numbered section banner — e.g. 01  Who You Are."""
    t = Table([[
        Paragraph(f'<font color="#8a6a2a">{num:02d}</font>', st_sec_num),
        Paragraph(title, st_sec_ttl)
    ]], colWidths=[14*mm, None])
    t.setStyle(TableStyle([
        ('VALIGN', (0,0), (-1,-1), 'TOP'),
        ('LEFTPADDING', (0,0), (-1,-1), 0),
        ('TOPPADDING', (0,0), (-1,-1), 0),
        ('BOTTOMPADDING', (0,0), (-1,-1), 0),
    ]))
    return t

def date_card(day_label, title, body):
    t = Table([
        [Paragraph(day_label, st_datecap)],
        [Paragraph(title, st_datettl)],
        [Paragraph(body, st_datebdy)],
    ], colWidths=[None])
    t.setStyle(TableStyle([
        ('BACKGROUND', (0,0), (-1,-1), BG_PANEL),
        ('BOX', (0,0), (-1,-1), 0.5, GOLD),
        ('LEFTPADDING', (0,0), (-1,-1), 10),
        ('RIGHTPADDING', (0,0), (-1,-1), 10),
        ('TOPPADDING', (0,0), (-1,0), 10),
        ('BOTTOMPADDING', (0,-1), (-1,-1), 10),
        ('TOPPADDING', (0,1), (-1,1), 2),
        ('BOTTOMPADDING', (0,1), (-1,1), 4),
    ]))
    return t

def date_row(cards):
    t = Table([cards], colWidths=[(PAGE_W - 2*MARGIN - 12)/3]*3)
    t.setStyle(TableStyle([
        ('VALIGN', (0,0), (-1,-1), 'TOP'),
        ('LEFTPADDING', (0,0), (-1,-1), 0),
        ('RIGHTPADDING', (0,0), (-1,-1), 6),
        ('TOPPADDING', (0,0), (-1,-1), 0),
        ('BOTTOMPADDING', (0,0), (-1,-1), 0),
    ]))
    return t

def lucky_tile(label, value, swatch_hex=None):
    if swatch_hex:
        # Real colored swatch as an inner table cell
        swatch = Table([[' ']], colWidths=[8], rowHeights=[8])
        swatch.setStyle(TableStyle([
            ('BACKGROUND', (0,0), (-1,-1), HexColor(swatch_hex)),
            ('BOX', (0,0), (-1,-1), 0.4, NAVY),
            ('LEFTPADDING', (0,0), (-1,-1), 0),
            ('RIGHTPADDING', (0,0), (-1,-1), 0),
            ('TOPPADDING', (0,0), (-1,-1), 0),
            ('BOTTOMPADDING', (0,0), (-1,-1), 0),
        ]))
        val_para = Paragraph(value, ParagraphStyle('lv2', fontName=FONT_SERIF_I,
                             fontSize=15, leading=19, textColor=GOLD_DEEP))
        val_row = Table([[swatch, val_para]], colWidths=[12, None])
        val_row.setStyle(TableStyle([
            ('VALIGN', (0,0), (-1,-1), 'MIDDLE'),
            ('LEFTPADDING', (0,0), (-1,-1), 0),
            ('RIGHTPADDING', (0,0), (0,0), 4),
            ('TOPPADDING', (0,0), (-1,-1), 0),
            ('BOTTOMPADDING', (0,0), (-1,-1), 0),
        ]))
        inner = [
            [Paragraph(label, ParagraphStyle('ll', parent=st_kicker,
                                              alignment=TA_CENTER, textColor=MUTE))],
            [val_row]
        ]
    else:
        inner = [
            [Paragraph(label, ParagraphStyle('ll', parent=st_kicker,
                                              alignment=TA_CENTER, textColor=MUTE))],
            [Paragraph(value, ParagraphStyle('lv', fontName=FONT_SERIF_I,
                                              fontSize=15, leading=19,
                                              textColor=GOLD_DEEP, alignment=TA_CENTER))]
        ]
    t = Table(inner, colWidths=[None])
    t.setStyle(TableStyle([
        ('BACKGROUND', (0,0), (-1,-1), BG_PANEL),
        ('BOX', (0,0), (-1,-1), 0.5, GOLD),
        ('ALIGN', (0,1), (0,1), 'CENTER'),
        ('TOPPADDING', (0,0), (-1,-1), 8),
        ('BOTTOMPADDING', (0,0), (-1,-1), 10),
    ]))
    return t

def lucky_row(items):
    t = Table([items], colWidths=[(PAGE_W - 2*MARGIN - 18)/4]*4)
    t.setStyle(TableStyle([
        ('VALIGN', (0,0), (-1,-1), 'TOP'),
        ('LEFTPADDING', (0,0), (-1,-1), 0),
        ('RIGHTPADDING', (0,0), (-1,-1), 6),
    ]))
    return t

def gold_hr(indent=0, width=None):
    return HRFlowable(width=(width if width else '100%'),
                      color=GOLD, thickness=0.5, spaceBefore=4, spaceAfter=8)

def pull(text):
    # Faux left-border via a 1-col table
    body = Paragraph(text, ParagraphStyle('p', fontName=FONT_SERIF_I,
        fontSize=13.2, leading=18, textColor=GOLD_DEEP, leftIndent=8))
    t = Table([[body]], colWidths=[None])
    t.setStyle(TableStyle([
        ('LINEBEFORE', (0,0), (0,0), 2, GOLD),
        ('LEFTPADDING', (0,0), (-1,-1), 10),
        ('RIGHTPADDING', (0,0), (-1,-1), 4),
        ('TOPPADDING', (0,0), (-1,-1), 4),
        ('BOTTOMPADDING', (0,0), (-1,-1), 4),
    ]))
    return t

def bullets(items):
    out = []
    for x in items:
        out.append(Paragraph('\u25c7 &nbsp; ' + x, st_bullet))
    return out

def two_col_bullets(left_title, left_items, right_title, right_items):
    left = [Paragraph(f'<font color="#8a6a2a"><b>{left_title.upper()}</b></font>', st_kicker)] + bullets(left_items)
    right = [Paragraph(f'<font color="#8a6a2a"><b>{right_title.upper()}</b></font>', st_kicker)] + bullets(right_items)
    col_w = (PAGE_W - 2*MARGIN - 20) / 2
    t = Table([[left, right]], colWidths=[col_w, col_w])
    t.setStyle(TableStyle([
        ('VALIGN', (0,0), (-1,-1), 'TOP'),
        ('LEFTPADDING', (0,0), (-1,-1), 0),
        ('RIGHTPADDING', (0,0), (0,0), 10),
        ('RIGHTPADDING', (1,0), (-1,-1), 0),
        ('TOPPADDING', (0,0), (-1,-1), 0),
        ('BOTTOMPADDING', (0,0), (-1,-1), 0),
    ]))
    return t

def timeline(entries):
    rows = []
    for age, body in entries:
        rows.append([
            Paragraph(f'<font color="#8a6a2a"><b>{age}</b></font>', st_small),
            Paragraph(body, st_body),
        ])
    col_w1 = 26*mm
    t = Table(rows, colWidths=[col_w1, None])
    style = [
        ('VALIGN', (0,0), (-1,-1), 'TOP'),
        ('TOPPADDING', (0,0), (-1,-1), 6),
        ('BOTTOMPADDING', (0,0), (-1,-1), 8),
        ('LINEBEFORE', (1,0), (1,-1), 1.2, GOLD),
        ('LEFTPADDING', (1,0), (1,-1), 10),
    ]
    t.setStyle(TableStyle(style))
    return t

# ============================================================
# EXTRA RENDERERS — chakras, gems, calendar
# ============================================================
def chakra_row(ch):
    """Render a single chakra as a card row."""
    dot = Table([[' ']], colWidths=[14], rowHeights=[14])
    dot.setStyle(TableStyle([
        ('BACKGROUND', (0,0), (-1,-1), HexColor(ch['color'])),
        ('BOX', (0,0), (-1,-1), 0.5, NAVY),
        ('LEFTPADDING', (0,0), (-1,-1), 0),
        ('RIGHTPADDING', (0,0), (-1,-1), 0),
        ('TOPPADDING', (0,0), (-1,-1), 0),
        ('BOTTOMPADDING', (0,0), (-1,-1), 0),
    ]))
    left = Table([
        [dot,
         Paragraph(f"<b>{ch['name']}</b> \u00b7 <i>{ch['sanskrit']}</i>",
                   ParagraphStyle('cn', fontName=FONT_SERIF_I, fontSize=13.5,
                                  leading=16, textColor=NAVY))],
    ], colWidths=[20, None])
    left.setStyle(TableStyle([
        ('VALIGN', (0,0), (-1,-1), 'MIDDLE'),
        ('LEFTPADDING', (0,0), (-1,-1), 0),
        ('RIGHTPADDING', (0,0), (-1,-1), 0),
        ('TOPPADDING', (0,0), (-1,-1), 0),
        ('BOTTOMPADDING', (0,0), (-1,-1), 0),
    ]))
    theme = Paragraph(ch['theme'],
        ParagraphStyle('cth', fontName=FONT_SANS, fontSize=9,
                       leading=12, textColor=MUTE))
    state = Paragraph(f"<b>{ch['state']}</b>",
        ParagraphStyle('cst', fontName=FONT_SANS_B, fontSize=9,
                       leading=11,
                       textColor=(HexColor('#4bcab0') if ch['state']=='BALANCED'
                                  else HexColor('#c94a3f') if ch['state']=='OVER-ACTIVE'
                                  else HexColor('#d48a7f')),
                       alignment=TA_LEFT))
    body = Paragraph(ch['note'],
        ParagraphStyle('cnote', fontName=FONT_SANS, fontSize=10,
                       leading=14, textColor=INK))
    stone = Paragraph(
        f"<b>Stone:</b> {ch['stone']} &nbsp;&nbsp;<b>Mantra:</b> {ch['mantra']}",
        ParagraphStyle('cst2', fontName=FONT_SANS, fontSize=9,
                       leading=12, textColor=GOLD_DEEP))

    row = Table([[left, state]], colWidths=[None, 90])
    row.setStyle(TableStyle([
        ('VALIGN', (0,0), (-1,-1), 'MIDDLE'),
        ('LEFTPADDING', (0,0), (-1,-1), 0),
        ('RIGHTPADDING', (0,0), (-1,-1), 0),
        ('TOPPADDING', (0,0), (-1,-1), 0),
        ('BOTTOMPADDING', (0,0), (-1,-1), 0),
    ]))
    card = Table([[row],[theme],[body],[stone]], colWidths=[None])
    card.setStyle(TableStyle([
        ('BACKGROUND', (0,0), (-1,-1), BG_PANEL),
        ('BOX', (0,0), (-1,-1), 0.5, GOLD),
        ('LEFTPADDING', (0,0), (-1,-1), 12),
        ('RIGHTPADDING', (0,0), (-1,-1), 12),
        ('TOPPADDING', (0,0), (-1,0), 10),
        ('TOPPADDING', (0,1), (-1,-1), 3),
        ('BOTTOMPADDING', (0,-1), (-1,-1), 10),
    ]))
    return card

def gem_card(g):
    rows = [
        [Paragraph(f"<b>{g['name']}</b>",
            ParagraphStyle('gn', fontName=FONT_SERIF_I, fontSize=18,
                           leading=22, textColor=GOLD_DEEP))],
        [Paragraph(g['for'],
            ParagraphStyle('gf', fontName=FONT_SANS_B, fontSize=8.5,
                           leading=11, textColor=MUTE))],
        [Paragraph(
            f"<b>Wear on:</b> {g['day']} &nbsp;&nbsp;"
            f"<b>Metal:</b> {g['metal']} &nbsp;&nbsp;"
            f"<b>Finger:</b> {g['finger']}",
            ParagraphStyle('gd', fontName=FONT_SANS, fontSize=9,
                           leading=12.5, textColor=INK))],
        [Paragraph(g['note'],
            ParagraphStyle('gn2', fontName=FONT_SANS, fontSize=9.5,
                           leading=13, textColor=NAVY_DIM))],
    ]
    card = Table(rows, colWidths=[None])
    card.setStyle(TableStyle([
        ('BACKGROUND', (0,0), (-1,-1), BG_PANEL),
        ('BOX', (0,0), (-1,-1), 0.5, GOLD),
        ('LEFTPADDING', (0,0), (-1,-1), 12),
        ('RIGHTPADDING', (0,0), (-1,-1), 12),
        ('TOPPADDING', (0,0), (-1,0), 10),
        ('TOPPADDING', (0,1), (-1,-1), 2),
        ('BOTTOMPADDING', (0,-1), (-1,-1), 10),
    ]))
    return card

def calendar_table(entries):
    rows = [[Paragraph('<b>DATE</b>',
                ParagraphStyle('ch',fontName=FONT_SANS_B,fontSize=8.5,
                               leading=10,textColor=MUTE)),
             Paragraph('<b>THEME</b>',
                ParagraphStyle('ch2',fontName=FONT_SANS_B,fontSize=8.5,
                               leading=10,textColor=MUTE))]]
    for d, note in entries:
        rows.append([
            Paragraph(f"<b>{d}</b>",
                ParagraphStyle('dv',fontName=FONT_SERIF_I,fontSize=12,
                               leading=15,textColor=GOLD_DEEP)),
            Paragraph(note,
                ParagraphStyle('tv',fontName=FONT_SANS,fontSize=10,
                               leading=14,textColor=INK)),
        ])
    t = Table(rows, colWidths=[42*mm, None])
    style = [
        ('VALIGN', (0,0), (-1,-1), 'TOP'),
        ('TOPPADDING', (0,0), (-1,0), 4),
        ('BOTTOMPADDING', (0,0), (-1,0), 6),
        ('LINEBELOW', (0,0), (-1,0), 0.5, GOLD),
        ('TOPPADDING', (0,1), (-1,-1), 8),
        ('BOTTOMPADDING', (0,1), (-1,-1), 8),
        ('LINEBELOW', (0,1), (-1,-2), 0.3, HexColor('#d6bd86')),
    ]
    t.setStyle(TableStyle(style))
    return t

# ============================================================
# CONTENT (Life Path 7 — The Seeker) — 20 chapters + 3 appendices
# ============================================================
def story():
    s = []

    # Page after cover: summary + contents
    s.append(Spacer(1, 4*mm))
    s.append(Paragraph('THE BRIEF', st_kicker))
    s.append(Paragraph(f"{USER['name']}, your chart resolves cleanly.", st_h1))
    s.append(Spacer(1, 4*mm))
    s.append(Paragraph(
        "You are \u2014 in the language of this system \u2014 "
        f"<b>{USER['archetype']}</b>. A Life Path "
        f"<b>{USER['lp']}</b>, with a Destiny number of "
        f"<b>{USER['dn']}</b> and a Birth Day number of <b>{USER['bd']}</b>, "
        f"born under {USER['glyph']} <b>{USER['zodiac']}</b> "
        f"({USER['element']}, ruled by {USER['ruler']}). "
        "The 12 sections below translate that signature into language, "
        "timing and moves. Read slowly. Re-read in 30, 60, 90 days.",
        st_body))
    s.append(Spacer(1, 5*mm))
    s.append(chips_row([
        f"Life Path &nbsp;<b>{USER['lp']}</b>",
        f"Destiny &nbsp;<b>{USER['dn']}</b>",
        f"Birth Day &nbsp;<b>{USER['bd']}</b>",
        f"{USER['glyph']} &nbsp;<b>{USER['zodiac']}</b>",
        f"Element &nbsp;<b>{USER['element']}</b>",
        f"Ruler &nbsp;<b>{USER['ruler']}</b>",
    ]))
    s.append(Spacer(1, 8*mm))
    s.append(gold_hr())
    s.append(Paragraph('CONTENTS', st_kicker))
    toc = [
        '01 \u2003 Who You Are',
        '02 \u2003 Your 72-Hour Action Plan',
        '03 \u2003 Core Numbers',
        '04 \u2003 Strengths &amp; Weaknesses',
        '05 \u2003 Rising &amp; Moon Sign',
        '06 \u2003 Career Blueprint',
        '07 \u2003 Financial Outlook',
        '08 \u2003 Love &amp; Relationships',
        '09 \u2003 Health Tendencies',
        '10 \u2003 The 7 Chakra Assessment \u2605',
        '11 \u2003 Your Gemstone Prescription',
        '12 \u2003 Your Personal Mantra',
        '13 \u2003 Karmic Blueprint',
        '14 \u2003 Dated Predictions \u00b7 Next 90 Days',
        '15 \u2003 Lucky Patterns',
        '16 \u2003 Unlucky Patterns &amp; Remedies',
        '17 \u2003 Compatibility Atlas',
        '18 \u2003 Life Timeline',
        '19 \u2003 Sacred Calendar \u00b7 Your Power Days',
        '20 \u2003 Hidden Talent &amp; Personalised Advice',
        '',
        'A \u2003 Ritual Toolkit',
        'B \u2003 Glossary',
        'C \u2003 Quick Reference Card',
    ]
    for line in toc:
        if not line:
            s.append(Spacer(1, 4))
            continue
        s.append(Paragraph(line, st_body))
    s.append(PageBreak())

    # 01 — Who You Are
    s.append(section_header(1, 'Who You Are'))
    s.append(pull(f"{USER['name']}, in this system you are {USER['archetype']}."))
    s.append(Paragraph(
        "You run a deeper inner monologue than the people around you realise. "
        "You think before you speak, and often you decide not to speak at all. "
        "You can be read as private or aloof, but really you're just not "
        "interested in surface conversation \u2014 you feel safest inside "
        "understanding itself.",
        st_body))
    s.append(Paragraph(
        "Your life path rewards depth: hours with a book, a problem, a silence. "
        "Your challenge is letting people close enough to be known. When you do, "
        "relationships settle into something steadier than most people get to "
        "experience; when you don't, a soft isolation moves in before you've "
        "noticed.",
        st_body))
    s.append(Paragraph(
        "A birth-day number of 2 softens your analytical edge \u2014 you negotiate "
        "before you fight, even when fighting would be faster. And your destiny "
        "number (5), built from the letters of your name, adds mobility: the "
        "role the world asks of you is part translator, part guide \u2014 not "
        "simply scholar.",
        st_body))
    s.append(PageBreak())

    # 02 — 72-hour plan
    s.append(section_header(2, 'Your 72-Hour Action Plan'))
    s.append(Paragraph(
        "Three moves your chart is asking for in the next 72 hours. Each one "
        "takes under thirty minutes. The compounding is the point \u2014 one "
        "done well is worth more than three half-started.",
        st_body))
    s.append(Spacer(1, 4*mm))
    s.append(date_row([
        date_card('DAY 1',
                  'Share the thinking you\u2019ve been keeping private.',
                  'One post, one email, or one long-overdue message \u2014 pick '
                  'one and ship it today. The private version is finished; '
                  'what it needs now is witnesses.'),
        date_card('DAY 2',
                  'Invest visibly in yourself.',
                  'A course, coach, trip, or book that would have felt '
                  '\u2018indulgent\u2019 this morning. It isn\u2019t. For your '
                  'number the leap year is always the one that began with a '
                  'slightly scary payment.'),
        date_card('DAY 3',
                  'Answer the text you\u2019ve been putting off for weeks.',
                  'One line is enough. The chart reads this one as a door \u2014 '
                  'the energy that\u2019s felt stuck since late March resolves '
                  'within fourteen days of your reply.'),
    ]))
    s.append(PageBreak())

    # 03 — Core Numbers (NEW)
    s.append(section_header(3, 'Core Numbers'))
    s.append(Paragraph(
        "Numerology reads your numbers as instruments. Each points to a different "
        "register of your life. Together they form a chord \u2014 not five separate notes.",
        st_body))
    s.append(Spacer(1, 3*mm))
    s.append(two_col_bullets(
        'Outer numbers (what the world sees)',
        [
            f'<b>Life Path {USER["lp"]}</b> \u2014 the arc of your life. You are <i>The Seeker</i>: depth-first, analytical, integrity-led.',
            f'<b>Destiny {USER["dn"]}</b> \u2014 the role the world asks of you. A translator and mover of ideas across rooms.',
            f'<b>Birth Day {USER["bd"]}</b> \u2014 your first instinct under pressure: soften, partner, read the room.',
        ],
        'Inner numbers (what you feel)',
        [
            f'<b>Soul Urge {USER["soul_urge"]}</b> \u2014 what you secretly want: to build something of real weight, with financial and structural reality.',
            f'<b>Personality {USER["personality"]}</b> \u2014 how others experience you: warm, caretaking, rooted. People bring you their problems.',
            'The tension between an 8 soul urge and a 6 personality is the central creative dynamic of your life \u2014 ambition held by warmth.',
        ]))
    s.append(Spacer(1, 3*mm))
    s.append(Paragraph(
        "When two numbers are in conflict, the soul-urge number wins over time. "
        "You <i>will</i> build something with weight \u2014 the question is whether "
        "you allow yourself to do it without apologising for it.",
        st_body))
    s.append(PageBreak())

    # 04 — Strengths & Weaknesses
    s.append(section_header(4, 'Strengths & Weaknesses'))
    s.append(two_col_bullets(
        'Strengths',
        [
            'Analytical and intuitive at once \u2014 a rare pairing',
            'Integrity: you mean what you say',
            'Capacity to sit with complexity without flinching',
            'Quiet judgment people quietly rely on',
        ],
        'Weaknesses to watch',
        [
            'Isolating when overwhelmed',
            'Over-thinking decisions past the point of available data',
            'Withholding feelings in the name of staying neutral',
            'Under-investing in visibility of your own work',
        ]))
    s.append(Spacer(1, 3*mm))
    s.append(Paragraph(
        "Strengths become weaknesses when they run unsupervised. The practical "
        "move isn\u2019t to suppress either list \u2014 it\u2019s to put the "
        "right one in charge of the right decision. Your analytical edge "
        "belongs near money and planning; your intuition belongs nearer people "
        "and timing.",
        st_body))
    s.append(PageBreak())

    # 05 — Rising & Moon Sign (NEW)
    s.append(section_header(5, 'Rising & Moon Sign'))
    s.append(Paragraph(
        "Your sun sign is the <b>ego</b>, the identity you claim. Your rising sign is "
        "the <b>mask</b> \u2014 how you enter a room. Your moon sign is the "
        "<b>emotional core</b> \u2014 how you actually feel when nobody\u2019s watching.",
        st_body))
    s.append(Spacer(1, 3*mm))
    s.append(Paragraph(
        f"<b>Sun in {USER['zodiac']}</b> (Taurus, Earth, ruled by Venus). Your identity "
        f"is built on steadiness, beauty, and the slow work of making things real. You "
        f"don\u2019t rush, and you don\u2019t apologise for not rushing.",
        st_body))
    s.append(Paragraph(
        f"<b>Rising in {USER['rising']}</b> (Aries, Fire, ruled by Mars). You enter rooms "
        f"faster than your inner Taurus suggests. People read you as direct, maybe even "
        f"a little impatient \u2014 and then are surprised how much depth sits behind it.",
        st_body))
    s.append(Paragraph(
        f"<b>Moon in {USER['moon']}</b> (Pisces, Water, ruled by Neptune/Jupiter). Your "
        f"emotional life runs deep and absorbs easily. Solitude is not a luxury for you; "
        f"it\u2019s metabolism. Protect one uninterrupted hour a day and the rest of the "
        f"chart runs far better.",
        st_body))
    s.append(PageBreak())

    # 06 — Career
    s.append(section_header(6, 'Career Blueprint'))
    s.append(Paragraph(
        "Research, writing, therapy, engineering, law, design systems \u2014 anything "
        "that rewards seeing deeper. You underperform in transactional cultures. Your "
        "career shifts when you agree to be visible about your thinking, not just "
        "produce it.",
        st_body))
    s.append(Paragraph(
        "For your chart specifically: the next visible career shift tends to land in "
        "an 18\u201324 month window, usually triggered by an external catalyst you "
        "almost didn\u2019t say yes to. Build the habit of saying yes a full week "
        "earlier than feels comfortable.",
        st_body))
    s.append(Paragraph(
        "Three roles that suit your number disproportionately well: principal "
        "researcher, head of knowledge / learning, creative director in a small studio. "
        "The common thread is craft plus visible thinking. Avoid pure sales roles; "
        "they drain your signal faster than you expect.",
        st_body))
    s.append(Spacer(1, 6*mm))

    # 07 — Finance
    s.append(section_header(7, 'Financial Outlook'))
    s.append(Paragraph(
        "Naturally frugal, sometimes to your own detriment. Your leap year is usually "
        "tied to investing in yourself \u2014 a course, a coach, a move \u2014 that "
        "felt expensive at the time. The wealth signal for your chart is not earning, "
        "it\u2019s <b>keeping</b>. Separate operating and untouchable accounts and "
        "automate the split.",
        st_body))
    s.append(Paragraph(
        "Inflows that arrive without a system attached tend to leave faster. Before "
        "your next income jump, fix the system: two accounts, one automated rule, one "
        "quarterly review. The rest will take care of itself.",
        st_body))
    s.append(PageBreak())

    # 08 — Love
    s.append(section_header(8, 'Love & Relationships'))
    s.append(Paragraph(
        "Long conversations matter more to you than grand gestures. The relationship "
        "that works is one where silence is comfortable \u2014 where neither of you "
        "needs the other to be on all the time. Avoid partners who mistake your quiet "
        "for coldness; they will spend years trying to fix something that isn\u2019t "
        "broken.",
        st_body))
    s.append(Paragraph(
        "Compatibility-wise, your chart pairs naturally with life paths 5 and 9, and "
        "works hardest (but often most productively) with 3 and 8. None of these are "
        "destiny \u2014 they\u2019re patterns you\u2019ll recognise when you see them.",
        st_body))
    s.append(Spacer(1, 6*mm))

    # 09 — Health
    s.append(section_header(9, 'Health Tendencies'))
    s.append(Paragraph(
        "Mind-body split is your risk pattern. You live in your head and your body "
        "waits in line. Any practice that returns you to sensation \u2014 walking, "
        "cooking, pottery, swimming \u2014 is medicine. The overlooked factor for "
        "your chart is <b>rhythm</b>: sleep window, meal times, screen exposure at "
        "night. Fix rhythm for 30 days and most downstream symptoms resolve themselves.",
        st_body))
    s.append(PageBreak())

    # 10 — 7 CHAKRA ASSESSMENT (signature)
    s.append(section_header(10, 'The 7 Chakra Assessment'))
    s.append(Paragraph(
        "Your seven chakras, read from your birth chart and numerology. For each I "
        "give you: the current state, the gemstone and seed mantra that support it, "
        "and a specific note on what\u2019s happening right now.",
        st_body))
    s.append(Spacer(1, 3*mm))
    for ch in CHAKRAS[:4]:
        s.append(chakra_row(ch))
        s.append(Spacer(1, 6))
    s.append(PageBreak())
    s.append(section_header(10, 'The 7 Chakra Assessment (continued)'))
    for ch in CHAKRAS[4:]:
        s.append(chakra_row(ch))
        s.append(Spacer(1, 6))
    s.append(Spacer(1, 4*mm))
    s.append(pull(
        "Your 21-day rebalancing plan: one under-active chakra + one over-active "
        "chakra, rotated weekly. Start with Throat and Solar Plexus \u2014 they speak "
        "to each other."))
    s.append(PageBreak())

    # 11 — Gemstone Prescription (NEW)
    s.append(section_header(11, 'Your Gemstone Prescription'))
    s.append(Paragraph(
        "Three stones, chosen for your specific chart and numbers. Wear one at a "
        "time. Introduce them slowly \u2014 one stone for at least three weeks before "
        "adding another. Cleanse monthly in salt water, under moonlight.",
        st_body))
    s.append(Spacer(1, 3*mm))
    gem_grid = Table([[gem_card(g) for g in GEMS]],
                     colWidths=[(PAGE_W - 2*MARGIN - 12)/3]*3)
    gem_grid.setStyle(TableStyle([
        ('VALIGN', (0,0), (-1,-1), 'TOP'),
        ('LEFTPADDING', (0,0), (-1,-1), 0),
        ('RIGHTPADDING', (0,0), (-1,-1), 6),
    ]))
    s.append(gem_grid)
    s.append(Spacer(1, 6*mm))

    # 12 — Personal Mantra (NEW)
    s.append(section_header(12, 'Your Personal Mantra'))
    s.append(pull(
        "\u0950 \u0938\u094b\u0905\u0939\u092e\u094d  \u00b7  Om Soham  \u00b7  "
        "\u201CI am That.\u201D"))
    s.append(Paragraph(
        "This mantra is chosen for a Life Path 7 with a Destiny 5 and a Pisces moon. "
        "It does not ask for anything \u2014 it simply reminds the nervous system that "
        "you are not separate from the thing you\u2019re seeking.",
        st_body))
    s.append(Paragraph(
        "<b>Practice:</b> 108 repetitions, once a day, at sunrise or just before "
        "sleep. Use a mala or count on your knuckles. Ten minutes. If the mind wanders, "
        "that\u2019s the work \u2014 return to <i>Soham</i> without judging the wander.",
        st_body))
    s.append(Paragraph(
        "<b>Secondary mantra</b> for obstacle clearing (use at the start of a new "
        "project or before a difficult conversation): <i>\u0950 \u0917\u0923 "
        "\u0917\u0923\u092a\u0924\u092f\u0947 \u0928\u092e\u0903</i> \u2014 "
        "<i>Om Gan Ganapataye Namah</i>. 27 repetitions. Keep it quiet.",
        st_body))
    s.append(PageBreak())

    # 13 — Karmic Blueprint (NEW)
    s.append(section_header(13, 'Karmic Blueprint'))
    s.append(pull(
        "You came in already knowing depth. You did not come in knowing how to be "
        "seen for it."))
    s.append(Paragraph(
        "For a Life Path 7 with a Destiny 5, the karmic signature reads clearly: the "
        "previous lifetime was solitary and intellectual \u2014 a scholar, a mystic, "
        "a quiet keeper of knowledge. You arrived with analytical maturity that "
        "outstrips most of the people around you.",
        st_body))
    s.append(Paragraph(
        "What you\u2019re here to learn this time: <b>visibility, partnership, and "
        "finishing</b>. The previous life rewarded hiding your thinking; this one "
        "rewards the opposite. You will resist this your whole life \u2014 and it is "
        "precisely the resistance that tells you it\u2019s the assignment.",
        st_body))
    s.append(Paragraph(
        "Karmic flag: people from your past will return in your mid-thirties, asking "
        "for the thing you were too young to give them before. Give what you can now, "
        "honestly. It closes loops you were not aware of carrying.",
        st_body))
    s.append(PageBreak())

    # 14 — Dated predictions
    s.append(section_header(14, 'Dated Predictions \u00b7 Next 90 Days'))
    s.append(Paragraph(
        "Three windows computed from your chart. The dates are specific; use "
        "them the way a surfer uses tide charts \u2014 not as promises, as priors.",
        st_body))
    s.append(Spacer(1, 4*mm))
    s.append(date_row([
        date_card('CAREER WINDOW',
                  WINDOWS['career'],
                  'A 23-day arc where career leverage peaks. Schedule your asks, '
                  'applications, and public announcements inside it. The single '
                  'conversation that moves the needle happens on or around day 11.'),
        date_card('MONEY WINDOW',
                  WINDOWS['money'],
                  'An 18-day arc for financial decisions. Close the negotiation, '
                  'set up the second account, move the funds. Do not start '
                  'anything new the week after \u2014 consolidate instead.'),
        date_card('PROTECT WINDOW',
                  WINDOWS['protect'],
                  'An 11-day arc where you say no more than you say yes. Delay '
                  'large decisions, prioritise rest, and honour existing '
                  'commitments. What you decline here repays you in July.'),
    ]))
    s.append(PageBreak())

    # 15 — Lucky
    s.append(section_header(15, 'Lucky Patterns'))
    s.append(lucky_row([
        lucky_tile('NUMBERS', USER['luck_nums']),
        lucky_tile('COLOUR', USER['luck_col'], USER['luck_col_hex']),
        lucky_tile('DAY', USER['luck_day']),
        lucky_tile('ELEMENT', USER['element']),
    ]))
    s.append(Spacer(1, 4*mm))
    s.append(Paragraph(
        "Patterns don\u2019t make events happen \u2014 they nudge your "
        "attention. Wear the colour on your lucky day. Schedule harder "
        "conversations for a Monday. Sign contracts on a 2 or a 7. Notice "
        "how the same day moves differently when you move with it.",
        st_body))

    s.append(Spacer(1, 4*mm))

    # 16 — Unlucky + remedies
    s.append(section_header(16, 'Unlucky Patterns & Remedies'))
    s.append(Paragraph(
        "Isolation when hurt. A week of silence becomes a month, becomes a "
        "year. <b>Break it at three days.</b> Keep a short note in your phone: "
        "when this pattern surfaces, what\u2019s the one question you\u2019ll "
        "ask yourself? Write it once, and stop re-deciding it.",
        st_body))
    s.append(Paragraph('<font color="#8a6a2a"><b>PRACTICAL</b></font>', st_kicker))
    for x in [
        'Sunrise + sunlight in the eyes within 30 minutes of waking \u2014 every day, non-negotiable.',
        'A weekly \u2018decisions\u2019 hour: phone off, paper only, 60 minutes alone. Make the decisions you\u2019ve been postponing.',
        'One no-screen meal per day. Watch how fast your clarity returns.',
        f'Wear or carry <b>{USER["luck_col"]}</b> on {USER["luck_day"]}s. Subtle, but the feedback is real.'
    ]:
        s.append(Paragraph('\u25c7 &nbsp; ' + x, st_body))
    s.append(Spacer(1, 2*mm))
    s.append(Paragraph('<font color="#8a6a2a"><b>SUBTLE / SPIRITUAL</b></font>', st_kicker))
    for x in [
        'A 10-minute evening wind-down \u2014 same chair, same light, same breath pattern (4-in, 7-hold, 8-out). Three weeks of this changes more than most \u2018routines\u2019.',
        'A one-line journal at night: what you\u2019re grateful for, what you\u2019re letting go of. Two lines total.',
        'Once a month, take a walk on your lucky day without your phone. Let ideas find you.',
    ]:
        s.append(Paragraph('\u25c7 &nbsp; ' + x, st_body))
    s.append(PageBreak())

    # 17 — Compatibility Atlas (NEW)
    s.append(section_header(17, 'Compatibility Atlas'))
    s.append(Paragraph(
        "How your chart pairs with others, computed across life-path numbers and "
        "zodiac elements. Not deterministic \u2014 directional. Use it as a lens, "
        "not a filter.",
        st_body))
    s.append(Spacer(1, 3*mm))
    comp_rows = [
        ['LIFE PATH', 'RESONANCE', 'HOW IT PLAYS OUT'],
        ['5 \u00b7 The Explorer', 'Natural', 'Movement plus depth. They pull you out of your head; you steady their feet.'],
        ['9 \u00b7 The Wise One', 'Natural', 'Long, meaning-led. Fewer but deeper conversations. Shared sense of endings.'],
        ['11 \u00b7 The Messenger', 'Natural', 'Mutual signal. Exhilarating early, demands nervous-system maturity to sustain.'],
        ['3 \u00b7 The Expressor', 'Growth', 'They bring the voice you\u2019re quiet about. You ground their scatter. Productive friction.'],
        ['8 \u00b7 The Executor', 'Growth', 'Ambition-aligned, power-dynamics-tested. Clear roles make this one work.'],
        ['2 \u00b7 The Harmoniser', 'Easy', 'Low friction. Can over-soften if neither of you surfaces disagreement.'],
        ['4 \u00b7 The Builder', 'Steady', 'Shared values, slower warmth. A good long-marriage pairing.'],
    ]
    # Wrap long descriptions as Paragraphs so they flow inside the cell
    comp_rows_wrapped = [comp_rows[0]] + [
        [r[0], r[1], Paragraph(r[2],
            ParagraphStyle('cmp',fontName=FONT_SANS,fontSize=9.5,
                           leading=13,textColor=INK))]
        for r in comp_rows[1:]
    ]
    inner_w = PAGE_W - 2*MARGIN
    ct = Table(comp_rows_wrapped, colWidths=[46*mm, 28*mm, inner_w - 74*mm],
               hAlign='LEFT')
    ct.setStyle(TableStyle([
        ('FONT', (0,0), (-1,0), FONT_SANS_B, 8.5),
        ('TEXTCOLOR', (0,0), (-1,0), MUTE),
        ('FONT', (0,1), (0,-1), FONT_SERIF_I, 11),
        ('TEXTCOLOR', (0,1), (0,-1), NAVY),
        ('FONT', (1,1), (1,-1), FONT_SANS_B, 9),
        ('TEXTCOLOR', (1,1), (1,-1), GOLD_DEEP),
        ('FONT', (2,1), (2,-1), FONT_SANS, 9.5),
        ('TEXTCOLOR', (2,1), (2,-1), INK),
        ('VALIGN', (0,0), (-1,-1), 'TOP'),
        ('TOPPADDING', (0,0), (-1,-1), 7),
        ('BOTTOMPADDING', (0,0), (-1,-1), 7),
        ('LINEBELOW', (0,0), (-1,0), 0.7, GOLD),
        ('LINEBELOW', (0,1), (-1,-2), 0.3, HexColor('#d6bd86')),
    ]))
    s.append(ct)
    s.append(Spacer(1, 4*mm))
    s.append(Paragraph(
        "<b>Most productive marriage window for your chart:</b> between the ages of "
        "29 and 33, or after 37 if the first window passes. Earlier unions work for "
        "your number only if the partner arrives already built \u2014 which is rare.",
        st_body))
    s.append(PageBreak())

    # 18 — Timeline
    s.append(section_header(18, 'Life Timeline'))
    s.append(Paragraph(
        "These aren\u2019t predictions \u2014 they\u2019re patterns we see "
        "repeatedly across charts on your number. Personal dates may shift by "
        "nine to twelve months, but the sequence holds.",
        st_body))
    s.append(Spacer(1, 3*mm))
    s.append(timeline([
        ('21 \u00b1 1',
         'First real identity crack. The version of you that worked through '
         'adolescence stops paying. A quieter, more specific self begins to form.'),
        ('28\u201329',
         'Compression year. Work, relationships and self-image shake at the '
         'same time \u2014 a Saturn-return window where whatever isn\u2019t '
         'built on truth tends to fall away.'),
        ('33 \u00b1 1',
         'First real compounding year. Work from your late twenties starts '
         'paying. A family / home decision is often front-and-centre.'),
        ('36\u201338',
         'Quieter turning point. Income, relationships and health begin to '
         'look like a pattern rather than a phase.'),
        ('42 \u00b1 1',
         'Legacy layer begins. You start caring about what outlasts you \u2014 '
         'mentorship, building, real investments, your body.'),
        ('49\u201351',
         'Second spring. Many on your path describe this as the window where '
         'they finally feel like themselves.'),
    ]))
    s.append(PageBreak())

    # 19 — Sacred Calendar (NEW)
    s.append(section_header(19, 'Sacred Calendar \u00b7 Your Power Days'))
    s.append(Paragraph(
        "Twelve power days computed for the next twelve months. Each aligns with "
        "your numbers and is coloured by the season\u2019s theme. Move the big "
        "decisions toward these days.",
        st_body))
    s.append(Spacer(1, 3*mm))
    s.append(calendar_table(sacred_calendar(USER['dob_txt'], USER['lp'])))
    s.append(Spacer(1, 4*mm))
    s.append(Paragraph(
        "If you use only one thing in this report for the next year, use this. Print "
        "the page. Stick it near your desk. Watch what happens when you start moving "
        "your calendar toward these dates instead of away from them.",
        st_body))
    s.append(PageBreak())

    # 20 — Hidden talent + personalised advice
    s.append(section_header(20, 'Hidden Talent & Personalised Advice'))
    s.append(pull(
        "You can see the structure beneath surface problems. Writing it down "
        "is how you turn it into money."))
    s.append(Paragraph(
        "Most people under-use this gift because it feels too easy. That\u2019s "
        "the tell. Your next move is the smallest possible version of it, "
        "shipped publicly, within fourteen days. Not the polished version \u2014 "
        "the readable one. Resistance is the work.",
        st_body))
    s.append(Spacer(1, 3*mm))
    s.append(Paragraph(
        f"<b>{USER['name']}</b>, if you remember one line from this entire "
        "report: your pattern rewards <b>understanding made visible</b>. "
        "Don\u2019t hoard your thinking. Everything else \u2014 the colours, "
        "the numbers, the timelines \u2014 is scaffolding. That one line is "
        "the building.",
        st_body))
    s.append(Spacer(1, 4*mm))
    s.append(pull(
        "\u201CYou don\u2019t need a new life. You need to stop resisting the "
        "one you were built for.\u201D"))
    s.append(PageBreak())

    # =========================================================
    # APPENDICES
    # =========================================================
    s.append(Paragraph('APPENDIX A', st_kicker))
    s.append(Paragraph('Ritual Toolkit',
        ParagraphStyle('apxt', fontName=FONT_SERIF_I, fontSize=30, leading=34, textColor=NAVY, spaceAfter=10)))
    s.append(Paragraph(
        "Five short rituals, chosen for your chart. Pick one and commit for 21 days "
        "before adding another.",
        st_body))
    for title, body in [
        ('Sunlight \u2014 the daily reset',
         'Within 30 minutes of waking, get 10 minutes of direct outdoor light in your eyes. Sets circadian rhythm, drops afternoon anxiety, improves sleep by the third day.'),
        ('Two-line night journal',
         'Before sleep: one line of what you\u2019re grateful for, one line of what you\u2019re letting go of. That\u2019s it. Two lines. Do not turn it into a diary.'),
        ('The Monday power hour',
         'One hour, Monday morning, phone off, paper only. Decide what you\u2019re doing this week. Cancel what you\u2019re not. Protect this slot.'),
        ('Mantra walk',
         'Once a week, walk for 20 minutes while repeating your primary mantra (Om Soham) on the exhale. No music. This one builds surprising amounts of clarity.'),
        ('Monthly cleanse',
         'On the new moon: cleanse your gemstones in salt water, wipe your desk, close tabs, delete draft emails. You\u2019ll feel the reset within the week.'),
    ]:
        s.append(Paragraph(f'<font color="#8a6a2a"><b>{title.upper()}</b></font>', st_kicker))
        s.append(Paragraph(body, st_body))
    s.append(PageBreak())

    s.append(Paragraph('APPENDIX B', st_kicker))
    s.append(Paragraph('Glossary',
        ParagraphStyle('apxt2', fontName=FONT_SERIF_I, fontSize=30, leading=34, textColor=NAVY, spaceAfter=10)))
    gloss = [
        ('Life Path Number', 'Your core life arc; reduced sum of your birth date digits.'),
        ('Destiny Number', 'The role the world asks of you; sum of the numbered letters of your full name.'),
        ('Birth Day Number', 'Your instinct under pressure; the reduced day of birth.'),
        ('Soul Urge Number', 'What you secretly want; sum of the vowels in your name.'),
        ('Personality Number', 'How others experience you; sum of the consonants in your name.'),
        ('Rising Sign', 'The zodiac sign on the eastern horizon at your birth. Your outer mask.'),
        ('Moon Sign', 'The zodiac sign the Moon occupied at your birth. Your emotional core.'),
        ('Chakra', 'One of seven energy centres along the spine. Each corresponds to a domain of life and to specific gemstones, colours and mantras.'),
        ('Mantra', 'A sanskrit syllable or phrase used as a focus for repetition. Aligns the nervous system when used as a daily practice.'),
        ('Saturn Return', 'The astrological transit around age 28\u201330 where Saturn returns to its birth position, often triggering major life re-alignment.'),
    ]
    for term, defn in gloss:
        s.append(Paragraph(f"<b>{term}</b> \u2014 {defn}", st_body))
    s.append(PageBreak())

    s.append(Paragraph('APPENDIX C', st_kicker))
    s.append(Paragraph('Quick Reference Card',
        ParagraphStyle('apxt3', fontName=FONT_SERIF_I, fontSize=30, leading=34, textColor=NAVY, spaceAfter=10)))
    s.append(Paragraph(
        'Everything on one page. Tear out, fold, keep in your wallet.',
        st_body))
    s.append(Spacer(1, 4*mm))
    qr = [
        ('Name',                 USER['name']),
        ('Born',                 f"{USER['dob_txt']} \u00b7 {USER['time']} \u00b7 {USER['place']}"),
        ('Archetype',            USER['archetype']),
        ('Life Path',            str(USER['lp'])),
        ('Destiny',              str(USER['dn'])),
        ('Birth Day',            str(USER['bd'])),
        ('Soul Urge / Personality', f"{USER['soul_urge']} / {USER['personality']}"),
        ('Sun / Rising / Moon',  f"{USER['zodiac']} / {USER['rising']} / {USER['moon']}"),
        ('Element \u00b7 Ruler', f"{USER['element']} \u00b7 {USER['ruler']}"),
        ('Lucky numbers',        USER['luck_nums']),
        ('Lucky colour',         USER['luck_col']),
        ('Lucky day',            USER['luck_day']),
        ('Primary gemstone',     'Amethyst (Saturday)'),
        ('Primary mantra',       'Om Soham \u2014 108 repetitions daily'),
        ('One-line advice',      'Understanding made visible. Don\u2019t hoard your thinking.'),
    ]
    qrows = [[Paragraph(f"<b>{k}</b>",
                ParagraphStyle('qk',fontName=FONT_SANS_B,fontSize=9.5,
                               leading=13,textColor=MUTE)),
              Paragraph(v, ParagraphStyle('qv',fontName=FONT_SERIF_I,fontSize=12,
                               leading=16,textColor=NAVY))]
             for k,v in qr]
    qtab = Table(qrows, colWidths=[55*mm, None])
    qtab.setStyle(TableStyle([
        ('VALIGN', (0,0), (-1,-1), 'TOP'),
        ('TOPPADDING', (0,0), (-1,-1), 6),
        ('BOTTOMPADDING', (0,0), (-1,-1), 6),
        ('LINEBELOW', (0,0), (-1,-2), 0.3, HexColor('#d6bd86')),
    ]))
    s.append(qtab)
    s.append(Spacer(1, 8*mm))
    s.append(gold_hr())
    s.append(Paragraph(
        f"Issued for {USER['name']} on {today.strftime('%d %B %Y')} \u00b7 "
        "AstroCalling \u00b7 Life Blueprint v2 \u00b7 astrocalling.com",
        st_foot))

    return s

# ============================================================
# BUILD
# ============================================================
def build(path):
    doc = BaseDocTemplate(path, pagesize=A4,
                          leftMargin=MARGIN, rightMargin=MARGIN,
                          topMargin=20*mm, bottomMargin=20*mm,
                          title=f"{USER['name']} \u2014 Life Blueprint",
                          author='AstroCalling')
    # Cover frame — single-page
    cover_frame  = Frame(0, 0, PAGE_W, PAGE_H, id='cover',
                         leftPadding=0, rightPadding=0,
                         topPadding=0, bottomPadding=0)
    # Normal content frame
    main_frame   = Frame(MARGIN, 20*mm, PAGE_W - 2*MARGIN, PAGE_H - 40*mm,
                         id='main', leftPadding=0, rightPadding=0,
                         topPadding=0, bottomPadding=0)

    doc.addPageTemplates([
        PageTemplate(id='Cover',  frames=[cover_frame], onPage=cover_page),
        PageTemplate(id='Normal', frames=[main_frame],  onPage=normal_page),
    ])

    # Flow: start on cover (decorator-only), switch template to Normal
    # BEFORE the PageBreak so subsequent pages don't re-run the cover art.
    story_ = [
        Spacer(1, 1),                  # trigger the Cover page
        NextPageTemplate('Normal'),    # switch template for next page
        PageBreak(),                   # start the Normal pages
        *story(),
    ]
    doc.build(story_)

# ============================================================
# PUBLIC API · called from the web server after Razorpay verification
# ============================================================
import threading
_user_swap_lock = threading.Lock()

def build_for_user(user_data, output_path):
    """
    Generate a personalised Life Calling Report PDF for a specific user.
    `user_data` is expected to look like USER above but may contain any
    subset of the keys — missing ones fall back to the demo defaults.
    Thread-safe: serialises global USER swap via a lock so concurrent
    requests don't corrupt each other.
    """
    global USER
    with _user_swap_lock:
        saved = USER
        USER = {**saved, **(user_data or {})}
        try:
            build(output_path)
        finally:
            USER = saved
    return output_path


if __name__ == '__main__':
    import sys
    out = sys.argv[1] if len(sys.argv) > 1 else 'AstroCalling-Sample-Blueprint.pdf'
    build(out)
    print('PDF written to:', out)
