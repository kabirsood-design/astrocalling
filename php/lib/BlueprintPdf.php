<?php
/**
 * AstroCalling — Life Blueprint PDF generator (PHP / mPDF port)
 * Equivalent to the Python make_blueprint.py output:
 *   - Cover page with logo, name, DOB, place
 *   - Summary + Table of Contents
 *   - 19 personalized chapters (including new Numerology Compass)
 *   - 2 appendices (Glossary, Quick Reference Card)
 *   - Headers/footers on all content pages
 *
 * Rendering: mPDF 8.x with HTML+CSS templates.
 * Note: visual layout differs slightly from the ReportLab version
 * but content is identical and page count is ~35+.
 */

declare(strict_types=1);

namespace AstroCalling;

use \Mpdf\Mpdf;

final class BlueprintPdf
{
    /** @var array Default USER profile (Ananya Iyer demo) */
    private const DEFAULTS = [
        'name'         => 'Friend',
        'dob_txt'      => '—',
        'time'         => '(unknown)',
        'place'        => '—',
        'lp'           => 7,
        'dn'           => 5,
        'bd'           => 2,
        'soul_urge'    => 8,
        'personality'  => 6,
        'archetype'    => 'The Seeker',
        'zodiac'       => 'Taurus',
        'glyph'        => '♉',
        'element'      => 'Earth',
        'ruler'        => 'Venus',
        'rising'       => 'Aries',
        'moon'         => 'Pisces',
        'luck_nums'    => '2 · 5 · 7 · 9',
        'luck_col'     => 'Indigo',
        'luck_col_hex' => '#3d3a78',
        'luck_day'     => 'Monday',
        // Optional inputs — enables a personalised "your numbers" analysis page.
        // Empty string means "not provided" → render generic guidance instead.
        'phone_check'    => '',
        'phone_alt'      => '',
        'house_check'    => '',
        'vehicle_check'  => '',
        'business_check' => '',
    ];

    private const PALETTE = [
        'CREAM'     => '#fbf7ec',
        'IVORY'     => '#f6efda',
        'NAVY'      => '#0d1530',
        'NAVY_DIM'  => '#2a3050',
        'INK'       => '#1a1f3a',
        'MUTE'      => '#8a8599',
        'GOLD'      => '#c9a25a',
        'GOLD_HI'   => '#e9c57a',
        'GOLD_DEEP' => '#8a6a2a',
        'BG_PANEL'  => '#f9f2dd',
    ];

    private const CHAKRAS = [
        ['name' => 'Root',         'sanskrit' => 'Muladhara',    'color' => '#d24747', 'state' => 'BALANCED',    'stone' => 'Red Jasper',   'mantra' => 'LAM',    'theme' => 'Grounding · security · survival', 'note' => 'Holding steady. Your groundedness is coming from daily rhythm, not willpower — protect the rhythm.'],
        ['name' => 'Sacral',       'sanskrit' => 'Svadhisthana', 'color' => '#e97f3a', 'state' => 'UNDER-ACTIVE','stone' => 'Carnelian',    'mantra' => 'VAM',    'theme' => 'Creativity · pleasure · flow',   'note' => "You've been thinking your way through what your body wants to move. 10 minutes of non-productive movement daily resets this."],
        ['name' => 'Solar Plexus', 'sanskrit' => 'Manipura',     'color' => '#e9c57a', 'state' => 'OVER-ACTIVE', 'stone' => 'Citrine',      'mantra' => 'RAM',    'theme' => 'Will · power · identity',        'note' => "You're driving from the head. Drop it into the belly. One deliberate 'no' this week recalibrates the whole system."],
        ['name' => 'Heart',        'sanskrit' => 'Anahata',      'color' => '#4bcab0', 'state' => 'BALANCED',    'stone' => 'Rose Quartz',  'mantra' => 'YAM',    'theme' => 'Love · compassion · connection', 'note' => "The part of you that's open is open. Don't let recent sharpness in Manipura close it — protect it consciously."],
        ['name' => 'Throat',       'sanskrit' => 'Vishuddha',    'color' => '#5aa8d6', 'state' => 'UNDER-ACTIVE','stone' => 'Aquamarine',   'mantra' => 'HAM',    'theme' => 'Expression · truth · voice',     'note' => "You're editing yourself before speaking. Humming for 60 seconds before hard conversations quiets the editor."],
        ['name' => 'Third Eye',    'sanskrit' => 'Ajna',         'color' => '#5b4ca8', 'state' => 'OVER-ACTIVE', 'stone' => 'Amethyst',     'mantra' => 'AUM',    'theme' => 'Intuition · insight · vision',   'note' => 'Wide open, possibly too open. Eyes-closed focus for 3 minutes morning + night narrows the beam so it travels further.'],
        ['name' => 'Crown',        'sanskrit' => 'Sahasrara',    'color' => '#b479d6', 'state' => 'BALANCED',    'stone' => 'Clear Quartz', 'mantra' => 'silence','theme' => 'Meaning · union · transcendence','note' => 'Steady. The meaning-work of this life is already being done in the background.'],
    ];

    private const GEMS = [
        ['name' => 'Amethyst',  'for' => 'Crown / Life Path 7',    'day' => 'Saturday', 'metal' => 'Silver', 'finger' => 'Ring finger',   'note' => 'Clears mental overwhelm. Wear during deep-work days and spiritual practice.'],
        ['name' => 'Emerald',   'for' => 'Destiny 5 / Mercury',    'day' => 'Wednesday','metal' => 'Gold',   'finger' => 'Little finger', 'note' => 'Sharpens communication and writing. Wear on days you must explain or persuade.'],
        ['name' => 'Moonstone', 'for' => 'Moon in Pisces',         'day' => 'Monday',   'metal' => 'Silver', 'finger' => 'Ring finger',   'note' => 'Softens the nervous system. Wear for sleep, social care, and creative reception.'],
    ];

    private const POWER_DAY_NOTES = [
        "Begin the project you've been stalling. Energy favours public starts.",
        'Sign contracts, set rates, close negotiations. Numbers land in your favour.',
        'Schedule the difficult conversation. Truth compresses into fewer minutes.',
        'Travel, short-distance movement, unexpected encounters. Say yes early.',
        'Anchor one long-range decision — home, family, health. Do not rush the small stuff.',
        'Creative day. Write, design, record. Ship before sleep.',
        "Rest. Your chart's low tide. Protect the day from other people's agendas.",
        'Money day. Deposit, invest, transfer, renegotiate. Close one loop.',
        'Relationship day. Pick up the unanswered thread. One message is enough.',
        'Learning day. Book the course, read the chapter, message the teacher.',
        'Release day. End the thing that needs ending. Give the thank-you before.',
        'Vision day. Draft the next twelve months on paper, by hand.',
    ];

    private array $user;

    public function __construct(array $user = [])
    {
        $this->user = array_merge(self::DEFAULTS, $user);
    }

    // =========================================================
    // NUMEROLOGY COMPUTATION HELPERS
    // =========================================================
    private static function reduceToSingle(int $n): int
    {
        while ($n > 9) {
            $n = array_sum(str_split((string) $n));
        }
        return $n > 0 ? $n : 9;
    }

    private static function computeBirthNumber(int $day): int
    {
        return self::reduceToSingle($day);
    }

    private static function computeLifePath(string $dobTxt): int
    {
        $dt = \DateTime::createFromFormat('d F Y', $dobTxt);
        if (!$dt) return 1;
        return self::reduceToSingle($dt->format('d') + $dt->format('m') + $dt->format('Y'));
    }

    private static function computeNameNumber(string $name): int
    {
        $mapping = [
            'A' => 1, 'B' => 2, 'C' => 3, 'D' => 4, 'E' => 5, 'F' => 6, 'G' => 7, 'H' => 8, 'I' => 9,
            'J' => 1, 'K' => 2, 'L' => 3, 'M' => 4, 'N' => 5, 'O' => 6, 'P' => 7, 'Q' => 8, 'R' => 9,
            'S' => 1, 'T' => 2, 'U' => 3, 'V' => 4, 'W' => 5, 'X' => 6, 'Y' => 7, 'Z' => 8,
        ];
        $total = 0;
        foreach (str_split(strtoupper($name)) as $c) {
            $total += $mapping[$c] ?? 0;
        }
        return self::reduceToSingle($total);
    }

    private static function computeSoulUrge(string $name): int
    {
        $mapping = ['A' => 1, 'E' => 5, 'I' => 9, 'O' => 6, 'U' => 3];
        $total = 0;
        foreach (str_split(strtoupper($name)) as $c) {
            $total += $mapping[$c] ?? 0;
        }
        return self::reduceToSingle($total) ?: 1;
    }

    private static function computePersonality(string $name): int
    {
        $mapping = [
            'B' => 2, 'C' => 3, 'D' => 4, 'F' => 6, 'G' => 7, 'H' => 8,
            'J' => 1, 'K' => 2, 'L' => 3, 'M' => 4, 'N' => 5, 'P' => 7, 'Q' => 8, 'R' => 9,
            'S' => 1, 'T' => 2, 'V' => 4, 'W' => 5, 'X' => 6, 'Y' => 7, 'Z' => 8,
        ];
        $total = 0;
        foreach (str_split(strtoupper($name)) as $c) {
            $total += $mapping[$c] ?? 0;
        }
        return self::reduceToSingle($total) ?: 1;
    }

    private static function computePersonalYear(string $dobTxt, int $year): int
    {
        $dt = \DateTime::createFromFormat('d F Y', $dobTxt);
        if (!$dt) return 1;
        return self::reduceToSingle($dt->format('d') + $dt->format('m') + $year);
    }

    private static function luckyNumbersFor(int $bd, int $lp): array
    {
        $luckySet = [$bd, $lp];
        foreach ([$bd, $lp] as $n) {
            if ($n * 2 <= 31) $luckySet[] = $n * 2;
            if ($n + 7 <= 31) $luckySet[] = $n + 7;
        }
        return array_unique(array_filter($luckySet, fn($x) => $x >= 1 && $x <= 31));
    }

    /**
     * Analyse a personal number (phone, house, vehicle) against the user's
     * lucky / unfavourable totals. Returns a structured verdict for rendering.
     *
     * @return array{raw:string,digits:string,reduced:int,verdict:string,note:string,severity:string}
     */
    private static function analyseNumberInput(string $raw, int $bd, int $lp): array
    {
        $digits = preg_replace('/[^0-9]/', '', $raw);
        if ($digits === '') {
            return ['raw' => $raw, 'digits' => '', 'reduced' => 0, 'verdict' => 'unknown',
                    'note' => 'No digits to analyse.', 'severity' => 'unknown'];
        }
        $reduced = self::reduceToSingle((int) array_sum(str_split($digits)));
        $lucky   = array_map(fn($n) => self::reduceToSingle((int) $n), self::luckyNumbersFor($bd, $lp));
        $unfav   = self::unfavourableNumbers($bd, $lp);

        if (in_array($reduced, $lucky, true)) {
            return ['raw' => $raw, 'digits' => $digits, 'reduced' => $reduced,
                    'verdict' => '✓ favourable', 'severity' => 'good',
                    'note' => 'Reduces to ' . $reduced . ' — aligned with your lucky totals. Keep this in your active rotation.'];
        }
        if (in_array($reduced, $unfav, true)) {
            return ['raw' => $raw, 'digits' => $digits, 'reduced' => $reduced,
                    'verdict' => '✖ unfavourable', 'severity' => 'bad',
                    'note' => 'Reduces to ' . $reduced . ' — falls in your avoid set. Linked with confusion, leakage, and the wrong people. Switch if you can; otherwise see remedies.'];
        }
        return ['raw' => $raw, 'digits' => $digits, 'reduced' => $reduced,
                'verdict' => '◯ neutral', 'severity' => 'neutral',
                'note' => 'Reduces to ' . $reduced . ' — neither lucky nor harmful. Safe to keep.'];
    }

    private static function luckyColor(int $bd): string
    {
        $colors = [
            1 => 'Gold, Orange',
            2 => 'White, Pearl',
            3 => 'Yellow, Gold',
            4 => 'Grey, Blue',
            5 => 'Green, Silver',
            6 => 'Pink, Sky Blue',
            7 => 'Violet, White',
            8 => 'Dark Blue, Black',
            9 => 'Red, Maroon',
        ];
        return $colors[$bd] ?? 'White';
    }

    private static function unfavourableNumbers(int $bd, int $lp): array
    {
        $unfav = [];
        for ($n = 1; $n <= 9; $n++) {
            if ($n !== $bd && $n !== $lp && $n !== ($bd + $lp) % 9 ?: 9) {
                $unfav[] = $n;
                if (count($unfav) >= 3) break;
            }
        }
        return $unfav;
    }

    private static function compatibleInitials(int $bd): array
    {
        $mapping = [
            1 => ['good' => ['A', 'J', 'S'], 'caution' => ['F', 'O', 'X']],
            2 => ['good' => ['B', 'K', 'T'], 'caution' => ['G', 'P', 'Y']],
            3 => ['good' => ['C', 'L', 'U'], 'caution' => ['H', 'Q', 'Z']],
            4 => ['good' => ['D', 'M', 'V'], 'caution' => ['E', 'N', 'W']],
            5 => ['good' => ['E', 'N', 'W'], 'caution' => ['D', 'M', 'V']],
            6 => ['good' => ['F', 'O', 'X'], 'caution' => ['A', 'J', 'S']],
            7 => ['good' => ['G', 'P', 'Y'], 'caution' => ['B', 'K', 'T']],
            8 => ['good' => ['H', 'Q', 'Z'], 'caution' => ['C', 'L', 'U']],
            9 => ['good' => ['I', 'R'], 'caution' => ['J', 'S']],
        ];
        return $mapping[$bd] ?? ['good' => [], 'caution' => []];
    }

    /**
     * Map a single-digit number to its ruling planet and signature qualities.
     * Used to render the Core Numerology Profile in the Compass chapter.
     */
    private static function planetFor(int $n): array
    {
        $map = [
            1 => ['planet' => 'Sun',      'qualities' => 'leadership · originality · authority'],
            2 => ['planet' => 'Moon',     'qualities' => 'emotional · intuitive · diplomatic'],
            3 => ['planet' => 'Jupiter',  'qualities' => 'expansive · expressive · optimistic'],
            4 => ['planet' => 'Rahu',     'qualities' => 'structure · discipline · unconventional success'],
            5 => ['planet' => 'Mercury',  'qualities' => 'mobile · communicative · adaptable'],
            6 => ['planet' => 'Venus',    'qualities' => 'harmony · beauty · partnership'],
            7 => ['planet' => 'Ketu',     'qualities' => 'spiritual seeker · deep thinker · inward'],
            8 => ['planet' => 'Saturn',   'qualities' => 'ambition · endurance · long-arc power'],
            9 => ['planet' => 'Mars',     'qualities' => 'energy · drive · courage'],
        ];
        return $map[$n] ?? ['planet' => '—', 'qualities' => '—'];
    }

    /**
     * Personal Year theme — short forecast string for the 9 yearly cycles.
     */
    private static function personalYearTheme(int $py): array
    {
        $map = [
            1 => ['title' => 'New Beginnings',  'note' => 'Fresh starts, leadership, planting seeds. Best year to launch a business or new venture.'],
            2 => ['title' => 'Partnership',     'note' => 'Relationships, marriage, collaboration. Slow, patient growth — co-operation pays.'],
            3 => ['title' => 'Expression',      'note' => 'Creativity, voice, social momentum. Publish, present, and perform.'],
            4 => ['title' => 'Foundation',      'note' => 'Build the structure: routines, systems, savings. Hard work compounds quietly.'],
            5 => ['title' => 'Change',          'note' => 'Movement, travel, freedom. Don\'t sign 5-year deals — keep options open.'],
            6 => ['title' => 'Home & Care',     'note' => 'Family, harmony, healing. Nest-building year. Marriage and home decisions.'],
            7 => ['title' => 'Reflection',      'note' => 'Spiritual deepening, study, retreat. Avoid major launches; refine instead.'],
            8 => ['title' => 'Power & Money',   'note' => 'Business, abundance, big decisions. Money-flow year if structure is in place.'],
            9 => ['title' => 'Closure',         'note' => 'Endings, emotional clearing, completion. Not ideal for big new beginnings.'],
        ];
        return $map[$py] ?? ['title' => 'Transformation', 'note' => 'A year of transition — observe before acting.'];
    }

    /**
     * Future-partner sketch — tuned by birth-number planet so the description
     * varies meaningfully chart to chart.
     */
    private static function partnerProfile(int $bd, int $lp): array
    {
        // Personality and appearance keyed to birth-number planet
        $bdPlanet = self::planetFor($bd)['planet'];
        $lpPlanet = self::planetFor($lp)['planet'];

        $personality = [
            'Sun'     => 'Confident, warm, naturally radiant. A leader, but the kind that lifts others up rather than pushing them down.',
            'Moon'    => 'Calm, emotionally mature, loyal, peaceful. Deep thinker, spiritual. Not dramatic or aggressive.',
            'Jupiter' => 'Wise, generous, expansive in thinking. Believes in your dreams before you do.',
            'Rahu'    => 'Unconventional, magnetic, slightly mysterious. A modern thinker with old-soul instincts.',
            'Mercury' => 'Quick-witted, articulate, curious. Easy conversation that goes deep without effort.',
            'Venus'   => 'Aesthetic, gentle, balanced. Brings beauty into ordinary moments.',
            'Ketu'    => 'Quietly spiritual, introspective, content with silence. A grounded inner life.',
            'Saturn'  => 'Disciplined, patient, reliable. Love that grows roots before it grows leaves.',
            'Mars'    => 'Direct, energetic, protective. Says what they mean, means what they say.',
        ];

        $appearance = [
            'Sun'     => 'Strong jawline, expressive eyes, an open smile. Often dresses with quiet authority.',
            'Moon'    => 'Soft expressive eyes, fair or glowing skin, elegant minimalist style. Calm aura.',
            'Jupiter' => 'Tall or full-framed, kind face, comfortable in their body. Warm presence in a room.',
            'Rahu'    => 'Striking, slightly unconventional features. A face you remember after one meeting.',
            'Mercury' => 'Bright eyes, animated face, youthful look that holds across decades.',
            'Venus'   => 'Symmetrical features, soft skin, naturally well-dressed without trying.',
            'Ketu'    => 'Thoughtful eyes, a slightly distant gaze, prefers simple clothing — quality over flash.',
            'Saturn'  => 'Defined features, mature look even when young. Carries themselves with steady weight.',
            'Mars'    => 'Athletic build, alert expression, healthy color. Looks like they spend time outdoors.',
        ];

        // Profession pulled toward what the chart pairs well with
        $professionMap = [
            1 => 'Entrepreneurship · leadership roles · creative direction',
            2 => 'Teaching · counselling · healthcare · creative writing',
            3 => 'Media · branding · performing arts · publishing',
            4 => 'Marketing · branding · wellness · psychology · education · training · creative industries · healthcare',
            5 => 'Sales · communications · travel · journalism · tech',
            6 => 'Hospitality · interior design · medicine · family-led business',
            7 => 'Research · spirituality · therapy · academia · niche tech',
            8 => 'Finance · law · operations · large-scale business',
            9 => 'Defence · sports · social activism · surgery · entrepreneurship',
        ];
        $profession = $professionMap[$bd] ?? '—';

        // Likely city connections — lean toward Indian metros
        $location = 'Strong chances of: Delhi NCR · Mumbai · Bangalore · Pune. Some charts also resonate with Hyderabad and overseas Indian hubs (Dubai, Singapore, London).';

        // Meeting context
        $meeting = "Through mutual friends, a work or networking event, travel, or a creative collaboration. Instant comfort feeling — not dramatic, very natural. The first conversation feels like a continuation, not an introduction.";

        // Love or arranged
        $loveOrArranged = "Love → Arranged hybrid. The emotional bond develops first; family alignment and ceremony follow. The transition between the two feels seamless rather than negotiated.";

        // Married life dynamics — keyed to LP
        $strengths = [
            1 => 'Clear shared direction, mutual respect, ambition that pulls in the same direction.',
            2 => 'Peaceful home, deep emotional support, an unspoken language between you.',
            3 => 'Joyful home, social warmth, creative life lived together.',
            4 => 'Peaceful home, strong emotional support, balanced partnership built on consistency.',
            5 => 'Adventurous, evolving, never stagnant. You will renegotiate the relationship every few years.',
            6 => 'Nest-building energy, strong family ties, beautiful home as shared project.',
            7 => 'Deep, contemplative bond. Long silences that don\'t need filling.',
            8 => 'Power-couple dynamic, financially aligned, builds visible legacy.',
            9 => 'Mission-driven partnership, larger purpose beyond the marriage.',
        ];
        $challenges = [
            1 => 'Avoid competing with each other; one partner needs to make space.',
            2 => 'Avoid overthinking; surface small concerns early instead of holding them in.',
            3 => 'Avoid scattered priorities; protect quiet time together.',
            4 => 'Avoid overthinking; maintain communication when life gets busy.',
            5 => 'Avoid too much independence; shared rituals keep you anchored.',
            6 => 'Avoid making the home everything; protect outside identities.',
            7 => 'Avoid emotional withdrawal; a quiet partner can read silence as distance.',
            8 => 'Avoid power struggles; clear roles prevent friction.',
            9 => 'Avoid carrying the world alone; let the partnership be a refuge too.',
        ];
        $rolesYou     = 'Stability, structure, and quiet direction. You set the long arc.';
        $rolesPartner = 'Emotional grounding, daily warmth, and the subtle adjustments that keep the home soft.';

        return [
            'personality'    => $personality[$bdPlanet]    ?? '—',
            'appearance'     => $appearance[$bdPlanet]     ?? '—',
            'profession'     => $profession,
            'location'       => $location,
            'meeting'        => $meeting,
            'loveOrArranged' => $loveOrArranged,
            'strengths'      => $strengths[$lp]   ?? 'A balanced, supportive partnership with shared values.',
            'challenges'     => $challenges[$lp]  ?? 'Maintain clear communication and protect time together.',
            'rolesYou'       => $rolesYou,
            'rolesPartner'   => $rolesPartner,
        ];
    }

    /**
     * Compute the marriage / love-life timeline for the next 3 personal years.
     * Returns ['rows' => [[year, py, theme, note], ...], 'window' => 'Nov 2026 – Aug 2027'].
     */
    private static function marriageTimeline(string $dobTxt, int $startYear): array
    {
        $rows = [];
        $marriageYear = null;
        for ($i = 0; $i < 3; $i++) {
            $yr = $startYear + $i;
            $py = self::computePersonalYear($dobTxt, $yr);
            $theme = self::personalYearTheme($py);
            $note  = $theme['note'];
            // Highlight love-relevant years
            $emoji = '';
            if ($py === 9) { $emoji = '🔄'; $note = 'Closure, emotional clearing. Not the year for big new commitments.'; }
            if ($py === 1) { $emoji = '🚀'; $note = 'New beginnings. Best year to launch a business or restart a chapter.'; }
            if ($py === 2) { $emoji = '💍'; $note = 'Partnership, marriage, deep relationship moves. Strong commitment energy.'; if (!$marriageYear) $marriageYear = $yr; }
            if ($py === 6) { $emoji = '🏠'; $note = 'Home, family, harmony. Marriage and major home decisions favoured.'; if (!$marriageYear) $marriageYear = $yr; }
            $rows[] = ['year' => $yr, 'py' => $py, 'title' => $theme['title'], 'note' => $note, 'emoji' => $emoji];
        }

        $window = '—';
        if ($marriageYear) {
            // Build a rough Nov(yr-1) → Aug(yr) style window around the marriage PY
            $window = 'Nov ' . ($marriageYear - 1) . ' – Aug ' . $marriageYear;
        }
        return ['rows' => $rows, 'window' => $window];
    }

    /**
     * Remedies if the user is currently using an unfavourable phone/vehicle/house number.
     * Keyed to birth-number planet for the mantra and crystal.
     */
    private static function remediesFor(int $bd, int $lp): array
    {
        $bdPlanet = self::planetFor($bd)['planet'];
        $mantras = [
            'Sun'     => ['day' => 'Sundays',    'mantra' => 'Om Suryaya Namah',     'crystal' => 'Ruby or Sunstone'],
            'Moon'    => ['day' => 'Mondays',    'mantra' => 'Om Som Somaya Namah',  'crystal' => 'Moonstone or Pearl'],
            'Jupiter' => ['day' => 'Thursdays',  'mantra' => 'Om Brihaspataye Namah','crystal' => 'Yellow Sapphire'],
            'Rahu'    => ['day' => 'Saturdays',  'mantra' => 'Om Raam Rahave Namah', 'crystal' => 'Hessonite (Gomed)'],
            'Mercury' => ['day' => 'Wednesdays', 'mantra' => 'Om Budhaya Namah',     'crystal' => 'Emerald'],
            'Venus'   => ['day' => 'Fridays',    'mantra' => 'Om Shukraya Namah',    'crystal' => 'Diamond or White Sapphire'],
            'Ketu'    => ['day' => 'Tuesdays',   'mantra' => 'Om Ketave Namah',      'crystal' => "Cat's Eye"],
            'Saturn'  => ['day' => 'Saturdays',  'mantra' => 'Om Shanicharaya Namah','crystal' => 'Blue Sapphire or Amethyst'],
            'Mars'    => ['day' => 'Tuesdays',   'mantra' => 'Om Mangalaya Namah',   'crystal' => 'Red Coral'],
        ];
        $r = $mantras[$bdPlanet] ?? $mantras['Moon'];

        $unfav = self::unfavourableNumbers($bd, $lp);
        // Build the "avoid big transactions on" list — dates whose digit-sum is unfavourable
        $avoidDates = [];
        for ($d = 1; $d <= 31; $d++) {
            if (in_array(self::reduceToSingle($d), $unfav)) $avoidDates[] = $d;
        }
        // Trim to a manageable list of representative dates
        $avoidDates = array_slice($avoidDates, 0, 10);

        return [
            'phoneCover'   => self::luckyColor($bd) . ' phone cover',
            'saveAs'       => '"' . self::reduceToSingle($bd + $lp) . '" suffix on your saved name (e.g., Your Name + lucky digit)',
            'avoidDates'   => implode(', ', $avoidDates),
            'mantraDay'    => $r['day'],
            'mantra'       => $r['mantra'],
            'crystal'      => $r['crystal'],
        ];
    }

    /**
     * Best / avoid dates for a partnership-business launch in a given month.
     * Returns ['best' => [..], 'strong' => [..], 'avoid' => [..]].
     */
    private static function businessDates(int $bd, int $lp, int $month, int $year): array
    {
        $daysIn = (int) (new \DateTime(sprintf('%04d-%02d-01', $year, $month)))->format('t');
        $favourable = array_unique([$bd, $lp, self::reduceToSingle($bd + $lp), 2, 7, 11]);
        $unfav      = array_unique(self::unfavourableNumbers($bd, $lp));

        $best = $strong = $avoid = [];
        for ($d = 1; $d <= $daysIn; $d++) {
            $sum = self::reduceToSingle($d);
            if (in_array($sum, $favourable)) {
                $best[] = $d;
                if (in_array($d, [$bd, $lp, $bd * 2, $lp * 2, 11, 22, 29])) $strong[] = $d;
            } elseif (in_array($sum, $unfav)) {
                $avoid[] = $d;
            }
        }
        return [
            'best'   => array_values(array_unique($best)),
            'strong' => array_values(array_unique($strong)),
            'avoid'  => array_values(array_unique($avoid)),
        ];
    }

    /**
     * Generate the PDF and write it to $outputPath.
     */
    public function writeTo(string $outputPath): string
    {
        // mPDF configuration — A4, 20mm margins, cream background
        $tmp = sys_get_temp_dir() . '/astrocalling-mpdf';
        if (!is_dir($tmp)) @mkdir($tmp, 0755, true);

        $mpdf = new Mpdf([
            'mode'              => 'utf-8',
            'format'            => 'A4',
            'margin_left'       => 20,
            'margin_right'      => 20,
            'margin_top'        => 20,
            'margin_bottom'     => 20,
            'margin_header'     => 8,
            'margin_footer'     => 8,
            'tempDir'           => $tmp,
            'default_font'      => 'dejavusans',
            'default_font_size' => 10.5,
        ]);

        $mpdf->SetTitle($this->user['name'] . ' — Life Blueprint');
        $mpdf->SetAuthor('AstroCalling');
        $mpdf->SetCreator('AstroCalling');
        $mpdf->SetSubject('Life Blueprint Report');

        // Global CSS
        $mpdf->WriteHTML($this->css(), \Mpdf\HTMLParserMode::HEADER_CSS);

        // ---- COVER (no margins, no header/footer) ----
        $mpdf->AddPageByArray(['margin-left' => 0, 'margin-right' => 0, 'margin-top' => 0, 'margin-bottom' => 0, 'suppress' => 'on']);
        $mpdf->WriteHTML($this->cover());

        // ---- CONTENT PAGES (with running header/footer) ----
        // Use the simpler SetHTMLHeader/SetHTMLFooter API which applies to
        // subsequent pages. Reset margins to normal content size.
        $mpdf->SetHTMLHeader($this->pageHeader());
        $mpdf->SetHTMLFooter($this->pageFooter());
        $mpdf->AddPageByArray([
            'margin-left'   => 20,
            'margin-right'  => 20,
            'margin-top'    => 25,
            'margin-bottom' => 22,
            'suppress'      => 'off',
        ]);

        // ---- BODY: summary + 19 chapters + appendices ----
        $mpdf->WriteHTML($this->summary());
        $this->writeChapters($mpdf);
        $this->writeAppendices($mpdf);

        $mpdf->Output($outputPath, \Mpdf\Output\Destination::FILE);
        return $outputPath;
    }

    // =========================================================
    // CSS
    // =========================================================
    private function css(): string
    {
        $p = self::PALETTE;
        return <<<CSS
<style>
  body { font-family: dejavusans, sans-serif; font-size: 10.5pt; color: {$p['INK']}; background: {$p['CREAM']}; }
  .cover { background: {$p['CREAM']}; width: 170mm; height: 257mm; text-align: center; padding: 28mm 20mm; }
  .cover .brand-left { position: absolute; top: 18mm; left: 20mm; text-align: left; font-size: 11pt; }
  .cover .brand-left .astro { color: {$p['NAVY']}; font-weight: bold; }
  .cover .brand-left .calling { color: {$p['GOLD']}; font-style: italic; }
  .cover .issued { position: absolute; top: 18mm; right: 20mm; font-size: 8.5pt; color: {$p['MUTE']}; }
  .cover .hero-mark { margin-top: 40mm; }
  .cover .hero-title { font-family: serif; font-style: italic; font-size: 36pt; color: {$p['NAVY']}; margin-top: 12mm; }
  .cover hr.gold { border: none; border-top: 1.2pt solid {$p['GOLD']}; width: 60mm; margin: 10mm auto; }
  .cover .dot { display: inline-block; width: 6pt; height: 6pt; background: {$p['GOLD']}; border-radius: 50%; }
  .cover .name { font-family: serif; font-size: 26pt; color: {$p['NAVY']}; margin-top: 6mm; }
  .cover .meta { font-size: 11pt; color: {$p['NAVY_DIM']}; margin-top: 6mm; }
  .cover .tagline { position: absolute; bottom: 25mm; left: 0; right: 0; text-align: center; font-size: 9pt; color: {$p['MUTE']}; letter-spacing: 3pt; }
  .cover .foot { position: absolute; bottom: 15mm; left: 0; right: 0; text-align: center; font-size: 7.5pt; color: {$p['MUTE']}; }

  h1.chapter { font-family: serif; font-size: 26pt; color: {$p['NAVY']}; margin: 8mm 0 6mm 0; line-height: 1.15; }
  h1.sec-ttl { font-family: serif; font-style: italic; font-size: 22pt; color: {$p['NAVY']}; margin-top: 2mm; margin-bottom: 7mm; line-height: 1.15; }
  .sec-num { font-family: serif; font-style: italic; font-size: 12pt; color: {$p['GOLD_DEEP']}; }
  .part-marker { font-family: sans-serif; font-weight: bold; color: {$p['GOLD_DEEP']}; font-size: 8.5pt; letter-spacing: 2pt; text-transform: uppercase; margin-bottom: 4mm; }
  .kicker { font-family: sans-serif; font-weight: bold; color: {$p['GOLD_DEEP']}; font-size: 8pt; letter-spacing: 2pt; text-transform: uppercase; margin-top: 5mm; margin-bottom: 2mm; }
  p { font-size: 10.5pt; line-height: 1.55; color: {$p['INK']}; margin: 0 0 3.5mm 0; }
  p.small { font-size: 9pt; color: {$p['NAVY_DIM']}; }
  .pull { border-left: 2pt solid {$p['GOLD']}; padding: 2mm 0 2mm 5mm; font-family: serif; font-style: italic; color: {$p['GOLD_DEEP']}; font-size: 13pt; line-height: 1.4; margin: 5mm 0; }
  .three-moves { margin: 4mm 0; }
  .three-moves .move { margin-bottom: 3.5mm; }
  .three-moves .move-num { display: inline-block; font-family: serif; font-style: italic; font-weight: bold; color: {$p['GOLD_DEEP']}; margin-right: 3mm; }
  .three-moves .move-action { font-weight: bold; }
  ul.diamond { list-style: none; padding-left: 0; margin: 0 0 4mm 0; }
  ul.diamond li { position: relative; padding-left: 6mm; margin-bottom: 2.3mm; line-height: 1.5; font-size: 10.5pt; color: {$p['INK']}; }
  ul.diamond li:before { content: "◇"; position: absolute; left: 0; color: {$p['GOLD']}; font-size: 10pt; }
  table.chips { margin: 3mm 0 5mm 0; }
  table.chips td { padding: 2mm 3mm; background: {$p['BG_PANEL']}; border: 0.4pt solid {$p['GOLD']}; border-radius: 10pt; color: {$p['NAVY']}; font-size: 8.5pt; font-family: sans-serif; text-align: center; }
  table.twocol { width: 100%; margin: 2mm 0 5mm 0; border-collapse: collapse; }
  table.twocol > tbody > tr > td { vertical-align: top; width: 50%; padding: 0 3mm; }
  table.twocol h4 { font-family: sans-serif; font-weight: bold; color: {$p['GOLD_DEEP']}; font-size: 9pt; letter-spacing: 2pt; margin: 0 0 3mm 0; }
  table.datecards { width: 100%; margin: 4mm 0 6mm 0; border-collapse: separate; border-spacing: 3mm 0; }
  table.datecards > tbody > tr > td { width: 33.33%; padding: 4mm; background: {$p['BG_PANEL']}; border: 0.5pt solid {$p['GOLD']}; vertical-align: top; }
  .dc-label { font-family: sans-serif; font-weight: bold; color: {$p['GOLD_DEEP']}; font-size: 8pt; letter-spacing: 2pt; }
  .dc-title { font-family: serif; font-style: italic; font-size: 13pt; color: {$p['NAVY']}; margin: 1.5mm 0 2.5mm 0; line-height: 1.3; }
  .dc-body { font-size: 9.3pt; color: {$p['INK']}; line-height: 1.45; }
  table.lucky { width: 100%; margin: 4mm 0 5mm 0; border-collapse: separate; border-spacing: 3mm 0; }
  table.lucky > tbody > tr > td { width: 25%; padding: 4mm; background: {$p['BG_PANEL']}; border: 0.5pt solid {$p['GOLD']}; text-align: center; }
  .lt-label { font-family: sans-serif; font-weight: bold; color: {$p['GOLD_DEEP']}; font-size: 8pt; letter-spacing: 2pt; }
  .lt-value { font-family: serif; font-style: italic; font-size: 15pt; color: {$p['GOLD_DEEP']}; margin-top: 2mm; }
  .swatch { display: inline-block; width: 8pt; height: 8pt; border: 0.3pt solid {$p['GOLD']}; vertical-align: middle; margin-right: 2pt; }
  table.chakra { width: 100%; margin: 2.5mm 0; border-collapse: collapse; background: {$p['BG_PANEL']}; border: 0.5pt solid {$p['GOLD']}; }
  table.chakra td { padding: 3mm 4mm; vertical-align: top; }
  .ch-dot { width: 10pt; height: 10pt; border-radius: 50%; display: inline-block; vertical-align: middle; margin-right: 2mm; }
  .ch-name { font-family: sans-serif; font-weight: bold; color: {$p['NAVY']}; font-size: 10.5pt; }
  .ch-san { font-family: serif; font-style: italic; color: {$p['NAVY_DIM']}; font-size: 9pt; }
  .ch-state { font-family: sans-serif; font-weight: bold; font-size: 7.5pt; padding: 1pt 4pt; letter-spacing: 1pt; color: white; }
  .st-BALANCED { background: {$p['GOLD']}; }
  .st-OVER-ACTIVE { background: #c86a4b; }
  .st-UNDER-ACTIVE { background: #6a8a99; }
  .ch-theme { font-size: 8.5pt; color: {$p['MUTE']}; margin: 1.5mm 0; }
  .ch-note { font-size: 9.5pt; color: {$p['INK']}; line-height: 1.45; margin-bottom: 1.5mm; }
  .ch-small { font-size: 8pt; color: {$p['GOLD_DEEP']}; font-family: sans-serif; letter-spacing: 1pt; }
  table.gems { width: 100%; margin: 3mm 0 5mm 0; border-collapse: separate; border-spacing: 3mm 0; }
  table.gems > tbody > tr > td { width: 33.33%; padding: 4mm; background: {$p['BG_PANEL']}; border: 0.5pt solid {$p['GOLD']}; vertical-align: top; }
  .gem-name { font-family: serif; font-style: italic; font-size: 16pt; color: {$p['GOLD_DEEP']}; margin-bottom: 2mm; }
  .gem-for { font-family: sans-serif; font-weight: bold; color: {$p['GOLD_DEEP']}; font-size: 7.5pt; letter-spacing: 1.5pt; margin-bottom: 2mm; }
  .gem-spec { font-size: 8.5pt; color: {$p['NAVY']}; margin-bottom: 3mm; }
  .gem-note { font-size: 9.3pt; color: {$p['INK']}; line-height: 1.45; }
  table.timeline { width: 100%; margin: 4mm 0 6mm 0; border-collapse: collapse; }
  table.timeline td { vertical-align: top; padding: 3mm 0; border-bottom: 0.3pt solid {$p['GOLD_HI']}; }
  table.timeline td.age { width: 34%; font-family: serif; font-style: italic; font-size: 12pt; color: {$p['GOLD_DEEP']}; padding-right: 6mm; }
  table.timeline td.txt { font-size: 10pt; color: {$p['INK']}; line-height: 1.5; border-left: 1pt solid {$p['GOLD']}; padding-left: 5mm; }
  table.calendar { width: 100%; margin: 4mm 0 5mm 0; border-collapse: collapse; }
  table.calendar th { text-align: left; font-family: sans-serif; font-weight: bold; color: {$p['GOLD_DEEP']}; font-size: 8.5pt; letter-spacing: 2pt; padding: 3mm 0; border-bottom: 1pt solid {$p['GOLD']}; }
  table.calendar td { padding: 2mm 0; border-bottom: 0.3pt solid {$p['GOLD_HI']}; font-size: 9.5pt; color: {$p['INK']}; }
  table.calendar td.date { font-family: serif; font-style: italic; color: {$p['GOLD_DEEP']}; font-size: 11pt; width: 30%; }
  table.compat { width: 100%; border-collapse: collapse; margin: 3mm 0 5mm 0; }
  table.compat th { text-align: left; font-family: sans-serif; font-weight: bold; color: {$p['GOLD_DEEP']}; font-size: 8pt; letter-spacing: 1.5pt; padding: 3mm 4mm; border-bottom: 1pt solid {$p['GOLD']}; background: {$p['BG_PANEL']}; }
  table.compat td { padding: 3mm 4mm; font-size: 9.5pt; border-bottom: 0.3pt solid {$p['GOLD_HI']}; }
  table.compat td.lp { font-family: serif; font-style: italic; color: {$p['NAVY']}; width: 25%; }
  table.compat td.res { color: {$p['GOLD_DEEP']}; font-family: sans-serif; font-weight: bold; font-size: 8.5pt; width: 15%; }
  table.qref { width: 100%; border-collapse: collapse; margin: 3mm 0; }
  table.qref td { padding: 2mm 3mm; font-size: 9.5pt; border-bottom: 0.3pt solid {$p['GOLD_HI']}; }
  table.qref td.lbl { font-family: sans-serif; font-weight: bold; color: {$p['GOLD_DEEP']}; font-size: 8pt; letter-spacing: 1.5pt; text-transform: uppercase; width: 38%; }
  .contentHeader { border-bottom: 0.7pt solid {$p['GOLD']}; padding-bottom: 2mm; font-size: 8.5pt; color: {$p['MUTE']}; }
  .contentHeader .left  { color: {$p['NAVY']}; font-weight: bold; letter-spacing: 1pt; }
  .contentFooter { border-top: 0.4pt solid {$p['GOLD']}; padding-top: 2mm; font-size: 8pt; color: {$p['MUTE']}; }
  .contentFooter .right { color: {$p['NAVY']}; font-weight: bold; }
  .pagebreak { page-break-before: always; }
  .letter-body { font-family: serif; font-style: italic; padding: 8mm 0; line-height: 1.65; }
  .letter-signature { text-align: right; margin-top: 10mm; font-style: italic; color: {$p['GOLD_DEEP']}; font-size: 11pt; }
  .toc-frame { margin: 6mm 0; padding: 4mm; background: {$p['BG_PANEL']}; border: 0.5pt solid {$p['GOLD']}; }
  .toc-frame table { width: 100%; }
  .toc-frame td { padding: 1.5mm 2mm; font-size: 9.5pt; }
  .toc-frame td.num { font-family: serif; font-style: italic; color: {$p['GOLD_DEEP']}; width: 12%; }
  svg { margin: 4mm 0; }

  /* ====== STRUCTURED REPORT LAYOUTS ====== */
  /* Profile table — clean two-column data grid for Core Numerology */
  table.profile { width: 100%; border-collapse: collapse; margin: 3mm 0 6mm 0; border: 0.5pt solid {$p['GOLD']}; }
  table.profile td { padding: 2.6mm 4mm; vertical-align: top; border-bottom: 0.3pt solid {$p['GOLD_HI']}; font-size: 9.8pt; }
  table.profile tr:last-child td { border-bottom: none; }
  table.profile tr:nth-child(odd) td { background: {$p['BG_PANEL']}; }
  table.profile td.lbl { width: 36%; font-family: sans-serif; font-weight: bold; color: {$p['NAVY']}; font-size: 9pt; letter-spacing: 0.5pt; }
  table.profile td.val { width: 18%; font-family: serif; font-style: italic; color: {$p['GOLD_DEEP']}; font-size: 12pt; font-weight: bold; }
  table.profile td.note { color: {$p['INK']}; font-size: 9.5pt; line-height: 1.4; }

  /* Two-up info boxes — for Lucky/Unlucky, Love/Avoid colour pairs */
  table.duo { width: 100%; margin: 3mm 0 5mm 0; border-collapse: separate; border-spacing: 3mm 0; }
  table.duo > tbody > tr > td { width: 50%; padding: 4mm; background: {$p['BG_PANEL']}; border: 0.5pt solid {$p['GOLD']}; vertical-align: top; }
  table.duo .duo-label { font-family: sans-serif; font-weight: bold; color: {$p['GOLD_DEEP']}; font-size: 8pt; letter-spacing: 1.5pt; margin-bottom: 2mm; }
  table.duo .duo-value { color: {$p['INK']}; font-size: 10pt; line-height: 1.45; }
  table.duo .duo-value b { color: {$p['NAVY']}; }

  /* Alert / advisory box — for "dangerous numbers" warnings */
  .alert-box { background: #fdf6e6; border: 0.6pt solid {$p['GOLD']}; border-left: 3pt solid #c86a4b; padding: 3mm 5mm; margin: 3mm 0 5mm 0; font-size: 9.5pt; line-height: 1.5; color: {$p['INK']}; }
  .alert-box .alert-title { font-family: sans-serif; font-weight: bold; color: #8a3a2a; font-size: 9pt; letter-spacing: 1.5pt; text-transform: uppercase; margin-bottom: 2mm; }
  .info-box { background: {$p['BG_PANEL']}; border: 0.5pt solid {$p['GOLD']}; border-left: 3pt solid {$p['GOLD']}; padding: 3mm 5mm; margin: 3mm 0 5mm 0; font-size: 9.5pt; line-height: 1.5; color: {$p['INK']}; }
  .info-box .info-title { font-family: sans-serif; font-weight: bold; color: {$p['GOLD_DEEP']}; font-size: 9pt; letter-spacing: 1.5pt; text-transform: uppercase; margin-bottom: 2mm; }

  /* Forecast strip — for the 3-year personal year timeline */
  table.forecast { width: 100%; margin: 3mm 0 6mm 0; border-collapse: separate; border-spacing: 3mm 0; }
  table.forecast > tbody > tr > td { width: 33.33%; padding: 4mm; background: {$p['BG_PANEL']}; border: 0.5pt solid {$p['GOLD']}; vertical-align: top; }
  .fc-year { font-family: serif; font-style: italic; font-size: 22pt; color: {$p['NAVY']}; line-height: 1; }
  .fc-tag  { font-family: sans-serif; font-weight: bold; color: {$p['GOLD_DEEP']}; font-size: 8pt; letter-spacing: 1.5pt; margin: 1mm 0 2mm 0; }
  .fc-title { font-family: sans-serif; font-weight: bold; color: {$p['NAVY']}; font-size: 10.5pt; margin-bottom: 2mm; }
  .fc-note { font-size: 9pt; color: {$p['INK']}; line-height: 1.45; }

  /* Partner sketch panel — labelled rows, no clutter */
  table.partner { width: 100%; border-collapse: collapse; margin: 3mm 0 5mm 0; border: 0.5pt solid {$p['GOLD']}; background: {$p['BG_PANEL']}; }
  table.partner td { padding: 3mm 5mm; vertical-align: top; border-bottom: 0.3pt solid {$p['GOLD_HI']}; font-size: 9.8pt; line-height: 1.5; }
  table.partner tr:last-child td { border-bottom: none; }
  table.partner td.plbl { width: 34%; font-family: sans-serif; font-weight: bold; color: {$p['GOLD_DEEP']}; font-size: 8.5pt; letter-spacing: 1.5pt; text-transform: uppercase; }
  table.partner td.pval { color: {$p['INK']}; }

  /* Window highlight (marriage / business windows) */
  .window-card { background: {$p['BG_PANEL']}; border: 0.5pt solid {$p['GOLD']}; padding: 4mm 6mm; margin: 3mm 0 5mm 0; text-align: center; }
  .window-card .wc-label { font-family: sans-serif; font-weight: bold; color: {$p['GOLD_DEEP']}; font-size: 8pt; letter-spacing: 2pt; }
  .window-card .wc-value { font-family: serif; font-style: italic; color: {$p['NAVY']}; font-size: 18pt; margin: 2mm 0 1mm 0; }
  .window-card .wc-note  { font-size: 9pt; color: {$p['INK']}; }

  /* Strong/best/avoid date pills — used in business timing */
  .date-row { margin: 2mm 0 4mm 0; }
  .date-row .dr-label { font-family: sans-serif; font-weight: bold; color: {$p['GOLD_DEEP']}; font-size: 8.5pt; letter-spacing: 1.5pt; text-transform: uppercase; margin-right: 3mm; }
  .date-row .dr-good { color: #2a6a3a; font-weight: bold; }
  .date-row .dr-strong { color: {$p['GOLD_DEEP']}; font-weight: bold; }
  .date-row .dr-avoid { color: #8a3a2a; font-weight: bold; }

  /* Section-break to keep parts from running into one another */
  .soft-rule { height: 0; border-top: 0.4pt solid {$p['GOLD_HI']}; margin: 6mm 0 5mm 0; }
</style>
CSS;
    }

    // =========================================================
    // COVER
    // =========================================================
    private function cover(): string
    {
        $u    = $this->user;
        $p    = self::PALETTE;
        $name = htmlspecialchars($u['name'], ENT_QUOTES);
        $meta = htmlspecialchars($u['dob_txt'] . ' · ' . $u['time'] . ' · ' . $u['place'], ENT_QUOTES);
        $issued = 'Issued ' . date('j M Y');
        $mark = $this->logoSvg(140);

        return <<<HTML
<div class="cover">
  <div class="brand-left"><span class="astro">Astro</span><span class="calling">Calling</span></div>
  <div class="issued">$issued</div>
  <div class="hero-mark">$mark</div>
  <div class="hero-title">Your Life Blueprint</div>
  <hr class="gold"><span class="dot"></span>
  <div class="name">$name</div>
  <div class="meta">$meta</div>
  <div class="tagline">DISCOVER WHY YOU'RE HERE.</div>
  <div class="foot">Prepared by AstroCalling · astrocalling.com</div>
</div>
HTML;
    }

    // =========================================================
    // HEADER + FOOTER (for content pages)
    // =========================================================
    private function pageHeader(): string
    {
        $name = htmlspecialchars($this->user['name'], ENT_QUOTES);
        $mark = $this->logoSvg(28);
        return <<<HTML
<div class="contentHeader">
  <table width="100%" cellpadding="0" cellspacing="0" style="border: none;">
    <tr>
      <td class="left" style="vertical-align: middle;">{$mark} ASTROCALLING</td>
      <td style="text-align: right; vertical-align: middle;">$name · Life Blueprint</td>
    </tr>
  </table>
</div>
HTML;
    }

    private function pageFooter(): string
    {
        return <<<HTML
<div class="contentFooter">
  <table width="100%" cellpadding="0" cellspacing="0" style="border: none;">
    <tr>
      <td style="width: 75%;">For personal insight — not a substitute for medical, legal or financial advice.</td>
      <td class="right" style="text-align: right;">Page {PAGENO}</td>
    </tr>
  </table>
</div>
HTML;
    }

    // =========================================================
    // SUMMARY + NEW TOC (18 chapters)
    // =========================================================
    private function summary(): string
    {
        $u = $this->user;
        $chips = [
            'Life Path · <b>' . $u['lp'] . '</b>',
            'Destiny · <b>'   . $u['dn'] . '</b>',
            'Birth Day · <b>' . $u['bd'] . '</b>',
            'Soul Urge · <b>' . $u['soul_urge'] . '</b>',
            'Personality · <b>' . $u['personality'] . '</b>',
            htmlspecialchars($u['glyph']) . ' · <b>' . htmlspecialchars($u['zodiac']) . '</b>',
            'Element · <b>'   . htmlspecialchars($u['element']) . '</b>',
            'Ruler · <b>'     . htmlspecialchars($u['ruler'])   . '</b>',
        ];
        $chipsHtml = '<table class="chips" cellpadding="0" cellspacing="0"><tr>';
        foreach ($chips as $c) $chipsHtml .= '<td>' . $c . '</td>';
        $chipsHtml .= '</tr></table>';

        $name      = htmlspecialchars($u['name']);
        $archetype = htmlspecialchars($u['archetype']);
        $zodiac    = htmlspecialchars($u['zodiac']);
        $element   = htmlspecialchars($u['element']);
        $ruler     = htmlspecialchars($u['ruler']);
        $glyph     = htmlspecialchars($u['glyph']);

        $toc = <<<HTML
<div class="toc-frame">
<table cellpadding="0" cellspacing="0" width="100%">
  <tr><td colspan="2" style="font-family: sans-serif; font-weight: bold; color: {$this->user['luck_col_hex']}; font-size: 9pt; letter-spacing: 2pt; margin-bottom: 2mm; text-transform: uppercase;">PART I · YOU IN ONE READING</td></tr>
  <tr><td class="num">01</td><td>The Brief</td></tr>
  <tr><td class="num">02</td><td>The Five Numbers, Decoded</td></tr>
  <tr><td class="num">03</td><td>The Three Skies</td></tr>
  <tr><td class="num">04</td><td>Your Numerology Compass</td></tr>

  <tr><td colspan="2" style="font-family: sans-serif; font-weight: bold; color: {$this->user['luck_col_hex']}; font-size: 9pt; letter-spacing: 2pt; margin-top: 3mm; text-transform: uppercase; padding-top: 3mm;">PART II · THE FIVE LIFE DOMAINS</td></tr>
  <tr><td class="num">05</td><td>Career &amp; Calling</td></tr>
  <tr><td class="num">06</td><td>Money &amp; Wealth</td></tr>
  <tr><td class="num">07</td><td>Love &amp; Partnership</td></tr>
  <tr><td class="num">08</td><td>Health &amp; Body</td></tr>
  <tr><td class="num">09</td><td>Family &amp; Parenthood</td></tr>

  <tr><td colspan="2" style="font-family: sans-serif; font-weight: bold; color: {$this->user['luck_col_hex']}; font-size: 9pt; letter-spacing: 2pt; margin-top: 3mm; text-transform: uppercase; padding-top: 3mm;">PART III · THE TIMING MAP</td></tr>
  <tr><td class="num">10</td><td>Your Next 90 Days</td></tr>
  <tr><td class="num">11</td><td>Your Sacred Calendar</td></tr>
  <tr><td class="num">12</td><td>Your Life Timeline</td></tr>

  <tr><td colspan="2" style="font-family: sans-serif; font-weight: bold; color: {$this->user['luck_col_hex']}; font-size: 9pt; letter-spacing: 2pt; margin-top: 3mm; text-transform: uppercase; padding-top: 3mm;">PART IV · THE TOOLKIT</td></tr>
  <tr><td class="num">13</td><td>Your 7 Chakras</td></tr>
  <tr><td class="num">14</td><td>Your Gemstones</td></tr>
  <tr><td class="num">15</td><td>Mantras &amp; Rituals</td></tr>
  <tr><td class="num">16</td><td>Compatibility Atlas</td></tr>

  <tr><td colspan="2" style="font-family: sans-serif; font-weight: bold; color: {$this->user['luck_col_hex']}; font-size: 9pt; letter-spacing: 2pt; margin-top: 3mm; text-transform: uppercase; padding-top: 3mm;">PART V · THE CLOSING</td></tr>
  <tr><td class="num">17</td><td>Your Karmic Blueprint</td></tr>
  <tr><td class="num">18</td><td>Your Hidden Talent</td></tr>
  <tr><td class="num">19</td><td>A Personal Letter</td></tr>

  <tr><td colspan="2" style="font-family: sans-serif; font-weight: bold; color: {$this->user['luck_col_hex']}; font-size: 9pt; letter-spacing: 2pt; margin-top: 3mm; text-transform: uppercase; padding-top: 3mm;">APPENDICES</td></tr>
  <tr><td class="num">A</td><td>Glossary</td></tr>
  <tr><td class="num">B</td><td>Quick Reference Card</td></tr>
</table>
</div>
HTML;

        return <<<HTML
<p class="part-marker">FRONT MATTER</p>
<h1 class="chapter">{$name}, your chart resolves cleanly.</h1>
<div class="pull">{$name}, your chart resolves cleanly. You're {$archetype}, born under {$glyph} {$zodiac}, with a {$u['lp']}-pointed nervous system and a {$u['dn']}-pointed life delivery. Read this slowly.</div>
<p>You are a Life Path <b>{$u['lp']}</b> with a Destiny number of <b>{$u['dn']}</b> and a Birth Day number of <b>{$u['bd']}</b>, born under {$glyph} <b>{$zodiac}</b> ({$element}, ruled by {$ruler}). Beneath that public number stack sits a Soul Urge of <b>{$u['soul_urge']}</b> — what you secretly want — and a Personality of <b>{$u['personality']}</b> — how others actually experience you. The five numbers form a chord, not a list. The chord has been playing your whole life. You've recognised parts of it; the rest is named in this report.</p>
$chipsHtml
<p>The 19 chapters that follow are organised in five parts: who you are (4 chapters), the five life domains where your chart actually lands — career, money, love, health, family (5 chapters), the timing of the next year (3 chapters), the toolkit you can apply tomorrow (4 chapters), and a personal closing (3 chapters). Read in order the first time. Re-read in 30 days. The patterns surface differently the second time through.</p>
$toc
HTML;
    }

    // =========================================================
    // 18 CHAPTERS (NEW STRUCTURE)
    // =========================================================
    private function writeChapters(Mpdf $mpdf): void
    {
        $u = $this->user;
        [$wCareer, $wMoney, $wProtect] = $this->computeWindows();
        $calendar = $this->sacredCalendar((int) $u['lp']);

        $header = function (int $n, string $part, string $title): string {
            $num = str_pad((string) $n, 2, '0', STR_PAD_LEFT);
            $t = htmlspecialchars($title);
            $p = htmlspecialchars($part);
            return "<div class=\"pagebreak\"></div><p class=\"part-marker\">{$p}</p><p class=\"sec-num\">{$num}</p><h1 class=\"sec-ttl\">{$t}</h1>";
        };

        $name = htmlspecialchars($u['name']);
        $arc = htmlspecialchars($u['archetype']);
        $zodiac = htmlspecialchars($u['zodiac']);
        $element = htmlspecialchars($u['element']);
        $ruler = htmlspecialchars($u['ruler']);
        $rising = htmlspecialchars($u['rising']);
        $moon = htmlspecialchars($u['moon']);

        // === PART I: YOU IN ONE READING ===

        // PART I DIVIDER
        $mpdf->WriteHTML($this->partDivider(1, 'Part I: You in One Reading', 'Your chart resolves cleanly. You\'re the Seeker — depth-first, integrity-led, slow-warming.', 'sun_rays'));

        // Ch 01: The Brief
        $mpdf->WriteHTML($header(1, 'PART I · CHAPTER 01', 'The Brief') . <<<HTML
<div class="pull">{$name}, your chart resolves cleanly. You're {$arc}, born under {$u['glyph']} {$zodiac}, with a {$u['lp']}-pointed nervous system and a {$u['dn']}-pointed life delivery. Read this slowly.</div>
<p>You are a Life Path <b>{$u['lp']}</b> with a Destiny number of <b>{$u['dn']}</b> and a Birth Day number of <b>{$u['bd']}</b>, born under {$u['glyph']} <b>{$zodiac}</b> ({$element}, ruled by {$ruler}). Beneath that public number stack sits a Soul Urge of <b>{$u['soul_urge']}</b> — what you secretly want — and a Personality of <b>{$u['personality']}</b> — how others actually experience you. The five numbers form a chord, not a list. The chord has been playing your whole life. You've recognised parts of it; the rest is named in this report.</p>
HTML);

        // Ch 02: The Five Numbers, Decoded
        $mpdf->WriteHTML($header(2, 'PART I · CHAPTER 02', 'The Five Numbers, Decoded') . <<<HTML
<div class="pull">Numerology reads your numbers as instruments. Yours form a chord — analytical depth, restless mobility, quiet partnership, hidden ambition, warm presence.</div>
HTML);
        $mpdf->WriteHTML($this->numerologyRadarSvg());
        $mpdf->WriteHTML(<<<HTML
<p>Two numbers point outward — what the world sees of you. Three point inward — what you actually feel. When the inner and outer numbers conflict, the inner ones win on a long enough timeline. Your job, between now and your next major chapter shift, is to stop apologising for the inner ones.</p>
<table class="twocol" cellpadding="0" cellspacing="0">
  <tr>
    <td>
      <h4>OUTER · WHAT THE WORLD SEES</h4>
      <ul class="diamond">
        <li><b>Life Path {$u['lp']}</b> — your core arc. <i>{$arc}</i>: depth-first, integrity-led, slow-warming, steady-return.</li>
        <li><b>Destiny {$u['dn']}</b> — the role the world asks of you. Translator and mover of ideas across rooms. Your career will reward visibility more than mastery.</li>
        <li><b>Birth Day {$u['bd']}</b> — your first instinct under pressure. You partner before you fight. You read the room before you speak.</li>
      </ul>
    </td>
    <td>
      <h4>INNER · WHAT YOU FEEL</h4>
      <ul class="diamond">
        <li><b>Soul Urge {$u['soul_urge']}</b> — your secret want. To build something with structural and financial weight. You don't admit this often.</li>
        <li><b>Personality {$u['personality']}</b> — how others experience you. Warm, caretaking, rooted. People bring you their problems before they bring you their joy.</li>
        <li>The tension between an {$u['soul_urge']} soul-urge and a {$u['personality']} personality is your central creative dynamic — ambition held inside warmth.</li>
      </ul>
    </td>
  </tr>
</table>
<p>Numbers are not destiny. They are a default operating system. You can override any of them at any time — but the override costs energy, and override-fatigue is one of the most under-recognised patterns for your chart. You'll feel it as "everything is fine and I'm exhausted." That sentence, every time you hear yourself say it, is worth reading this chapter again.</p>
HTML);

        // Ch 03: The Three Skies
        $mpdf->WriteHTML($header(3, 'PART I · CHAPTER 03', 'The Three Skies') . <<<HTML
<div class="pull">Your sun is the identity you claim. Your rising is the mask you enter rooms with. Your moon is what you actually feel when no one's watching.</div>
<p>Most readings collapse "sign" to mean sun sign and stop there. Your chart has three. Reading them in concert is what separates a generic horoscope from a specific identity decode. The three skies — sun, rising, moon — describe three different <i>layers</i> of you, and the disconnect between them is often the source of what you experience as "feeling unlike yourself."</p>
<p><b>Sky 1 — Sun in {$zodiac}</b> ({$element}, ruled by {$ruler}): Your identity is built on steadiness, beauty, and slow craft. You don't rush, and you don't apologise for not rushing. The world reads you as patient. That's accurate but partial — what looks like patience is your nervous system needing more time than most people's to commit. Once committed, you're nearly impossible to dislodge.</p>
<p><b>Sky 2 — Rising in {$rising}</b> (Fire, ruled by Mars): You enter rooms faster than your sun suggests. People meet a slightly more direct, slightly more impatient version of you in the first ten minutes than the one who actually lives inside. This is useful. It also costs you slightly when first impressions become lasting — the depth doesn't show until conversation 3 or 4.</p>
<p><b>Sky 3 — Moon in {$moon}</b> (Water, ruled by Neptune/Jupiter): Your emotional life runs deep and absorbs easily. Solitude isn't a luxury for you — it's metabolism. You process other people's feelings on contact. Without one uninterrupted hour a day, the rest of your chart performs at 60%.</p>
<p>The three skies in your chart don't fight. They take turns. The {$zodiac} sun runs the long arc. The {$rising} rising opens doors. The {$moon} moon decides who you let inside. Knowing which is in charge of a given moment is a small skill that compounds.</p>
HTML);

        // Ch 04: Your Numerology Compass
        $nn = self::computeNameNumber($u['name']);
        $su = self::computeSoulUrge($u['name']);
        $per = self::computePersonality($u['name']);
        $bd = $u['bd'];
        $lp = $u['lp'];
        $luckyNums = self::luckyNumbersFor($bd, $lp);
        $luckyNumsStr = implode(' · ', array_slice($luckyNums, 0, 8));
        $luckyCol = self::luckyColor($bd);
        $unfavNums = self::unfavourableNumbers($bd, $lp);
        $unfavStr = implode(', ', $unfavNums);
        $compat = self::compatibleInitials($bd);
        $goodInit = implode(', ', $compat['good']);
        $cautionInit = implode(', ', $compat['caution']);

        $now = new \DateTime();
        $pyDescriptions = [
            1 => 'New beginnings, fresh starts, leadership',
            2 => 'Partnership, collaboration, marriage',
            3 => 'Expression, creativity, joy',
            4 => 'Foundation, structure, hard work',
            5 => 'Change, freedom, adventure',
            6 => 'Home, family, harmony',
            7 => 'Reflection, spirituality, wisdom',
            8 => 'Power, abundance, business',
            9 => 'Closure, completion, endings',
        ];

        $pyText = '';
        $marriageWindow = null;
        for ($offset = 0; $offset < 3; $offset++) {
            $yr = $now->format('Y') + $offset;
            $py = self::computePersonalYear($u['dob_txt'], $yr);
            $desc = $pyDescriptions[$py] ?? 'transformation';
            $pyText .= "<p><b>{$yr}</b> (PY {$py}): {$desc}</p>";
            if (!$marriageWindow && in_array($py, [2, 6])) {
                $marriageWindow = [$yr, $py];
            }
        }

        $marriageText = '';
        if ($marriageWindow) {
            $yr = $marriageWindow[0];
            $py = $marriageWindow[1];
            $marriageText = "Your strongest marriage/partnership window is in <b>{$yr}</b> (Personal Year {$py}). This is when your chart aligns most strongly with deep commitment. If single, watch for significant meetings or reconnections in that year.";
        } else {
            $marriageText = "Your love timeline unfolds across the next three years. Each Personal Year brings different energies — observe the natural rhythm of your chart.";
        }

        $dayNum = (int)$now->format('d');
        $daysInMonth = (int)$now->format('t');
        $bestDates = [];
        $avoidDates = [];
        for ($day = 1; $day <= $daysInMonth; $day++) {
            $daySum = self::reduceToSingle($day);
            if (in_array($daySum, [$bd, $lp, $nn])) {
                $bestDates[] = $day;
            } elseif (in_array($daySum, $unfavNums)) {
                $avoidDates[] = $day;
            }
        }
        $bestStr = implode(', ', array_slice($bestDates, 0, 5)) ?: 'See lunar calendar';
        $avoidStr = implode(', ', array_slice($avoidDates, 0, 5)) ?: 'None this month';

        $lpArchetypes = [
            1 => 'You are a pioneer turning vision into reality',
            2 => 'You are a peacemaker turning harmony into strength',
            3 => 'You are a creator turning expression into joy',
            4 => 'You are a builder turning structure into legacy',
            5 => 'You are an explorer turning change into growth',
            6 => 'You are a healer turning care into belonging',
            7 => 'You are a seeker turning wisdom into light',
            8 => 'You are a leader turning power into impact',
            9 => 'You are a sage turning completion into rebirth',
        ];
        $destinyStmt = $lpArchetypes[$lp] ?? 'You are someone with purpose';

        // === Build the rich Compass content ===
        $bdInfo  = self::planetFor($bd);
        $lpInfo  = self::planetFor($lp);
        $nnInfo  = self::planetFor($nn);
        $suInfo  = self::planetFor($su);
        $perInfo = self::planetFor($per);

        $remedies = self::remediesFor($bd, $lp);
        $tlData   = self::marriageTimeline($u['dob_txt'], (int) $now->format('Y'));

        // Build forecast cards
        $forecastCells = '';
        foreach ($tlData['rows'] as $row) {
            $forecastCells .= <<<HTML
<td>
  <div class="fc-year">{$row['year']}</div>
  <div class="fc-tag">PERSONAL YEAR {$row['py']} {$row['emoji']}</div>
  <div class="fc-title">{$row['title']}</div>
  <div class="fc-note">{$row['note']}</div>
</td>
HTML;
        }

        $mpdf->WriteHTML($header(4, 'PART I · CHAPTER 04', 'Your Numerology Compass') . <<<HTML
<div class="pull">Your numbers are not random. They spell out a map — where you've come from, where you're headed, the years that turn, the people who fit.</div>

<p class="kicker">CORE NUMEROLOGY PROFILE</p>
<table class="profile" cellpadding="0" cellspacing="0">
  <tr>
    <td class="lbl">Birth Number</td>
    <td class="val">{$bd}</td>
    <td class="note"><b>{$bdInfo['planet']}</b> — {$bdInfo['qualities']}</td>
  </tr>
  <tr>
    <td class="lbl">Life Path Number</td>
    <td class="val">{$lp}</td>
    <td class="note"><b>{$lpInfo['planet']}</b> — {$lpInfo['qualities']}</td>
  </tr>
  <tr>
    <td class="lbl">Name Number</td>
    <td class="val">{$nn}</td>
    <td class="note"><b>{$nnInfo['planet']}</b> — your influence and presence</td>
  </tr>
  <tr>
    <td class="lbl">Soul Urge Number</td>
    <td class="val">{$su}</td>
    <td class="note"><b>{$suInfo['planet']}</b> — what you secretly want</td>
  </tr>
  <tr>
    <td class="lbl">Personality Number</td>
    <td class="val">{$per}</td>
    <td class="note"><b>{$perInfo['planet']}</b> — how others experience you</td>
  </tr>
</table>

<p class="kicker">LUCKY &amp; UNLUCKY ELEMENTS</p>
<table class="duo" cellpadding="0" cellspacing="0">
  <tr>
    <td>
      <div class="duo-label">✔ LUCKY NUMBERS</div>
      <div class="duo-value"><b>{$luckyNumsStr}</b></div>
      <div class="duo-label" style="margin-top: 3mm;">🎨 LUCKY COLOURS</div>
      <div class="duo-value">{$luckyCol}, white, pastel tones</div>
    </td>
    <td>
      <div class="duo-label">✖ UNFAVOURABLE NUMBERS</div>
      <div class="duo-value"><b>{$unfavStr}</b></div>
      <div class="duo-label" style="margin-top: 3mm;">❌ AVOID COLOURS</div>
      <div class="duo-value">Bright red, neon shades, dark brown</div>
    </td>
  </tr>
</table>

<div class="pagebreak"></div>
<p class="kicker">DANGEROUS NUMBERS TO AVOID</p>
<div class="alert-box">
  <div class="alert-title">⚠ Why this matters</div>
  These number-totals can quietly attract <b>debt, conflict, instability,</b> and the wrong kind of people if they sit in the slots that touch your life every day. Apply this rule to every <b>total = {$unfavStr}</b> you can control.
</div>
<table class="profile" cellpadding="0" cellspacing="0">
HTML
        );

        // ----- Personal-numbers block: analysis if provided, else guidance -----
        $renderRow = function (string $label, string $genericFallback, string $userInput) use ($bd, $lp, $unfavStr, $luckyNumsStr) {
            if (trim($userInput) === '') {
                return "<tr><td class=\"lbl\">{$label}</td><td class=\"note\">{$genericFallback}</td></tr>";
            }
            $a = self::analyseNumberInput($userInput, $bd, $lp);
            $rawEsc = htmlspecialchars($a['raw']);
            $color  = $a['severity'] === 'good'    ? '#1a7a4a'
                    : ($a['severity'] === 'bad'    ? '#a8221c'
                    : '#6a5a2a');
            return <<<HTMLROW
<tr>
  <td class="lbl">{$label}</td>
  <td class="note">
    Your number: <b>{$rawEsc}</b> &nbsp; → &nbsp; reduces to <b>{$a['reduced']}</b> &nbsp;
    <b style="color: {$color}">{$a['verdict']}</b><br>
    <span style="color: #4a4555">{$a['note']}</span>
  </td>
</tr>
HTMLROW;
        };

        $personalRows  = $renderRow('📱 Phone Number',   "Sum the digits of your primary number. If it reduces to <b>{$unfavStr}</b>, it can cause confusion, financial leakage, and conflicts. Switch to a number whose digits reduce to one of your lucky totals: <b>{$luckyNumsStr}</b>.", $u['phone_check']);
        if (trim($u['phone_alt'] ?? '') !== '') {
            $personalRows .= $renderRow('📱 Alternate Phone', '', $u['phone_alt']);
        }
        $personalRows .= $renderRow('🏠 House Address',  "Add your flat / house number digits and reduce to a single digit. A favourable total (like {$luckyNumsStr}) supports stability and emotional alignment. Avoid totals = {$unfavStr}.", $u['house_check']);
        $personalRows .= $renderRow('🚗 Vehicle Number', 'Sum the numeric portion of your registration. Lucky totals attract success and safety; unfavourable totals correlate with breakdowns, fines, and accidents.', $u['vehicle_check']);
        $personalRows .= $renderRow('💼 Business Number','Office number, GST registration, primary business mobile — all should reduce to one of your lucky totals. If you cannot change it, follow the remedies below.', $u['business_check']);

        $mpdf->WriteHTML(<<<HTML
{$personalRows}
</table>

<p class="kicker">REMEDIES IF YOU MUST USE AN UNFAVOURABLE NUMBER</p>
<div class="info-box">
  <div class="info-title">Practical remedies</div>
  <ul class="diamond" style="margin: 0;">
    <li>Use a <b>{$remedies['phoneCover']}</b> on your device or vehicle.</li>
    <li>Save your contact name with {$remedies['saveAs']}.</li>
    <li>Avoid large transactions on dates: <b>{$remedies['avoidDates']}</b>.</li>
    <li>Chant on <b>{$remedies['mantraDay']}</b>: <i>{$remedies['mantra']}</i> — 27 to 108 repetitions.</li>
    <li>Keep a <b>{$remedies['crystal']}</b> nearby (desk, pocket, or bedside).</li>
  </ul>
</div>

<div class="pagebreak"></div>
<p class="kicker">PERSONAL YEAR FORECAST — NEXT 3 YEARS</p>
<table class="forecast" cellpadding="0" cellspacing="0">
  <tr>{$forecastCells}</tr>
</table>

<p class="kicker">BEST DAYS THIS MONTH FOR BIG DECISIONS</p>
<table class="duo" cellpadding="0" cellspacing="0">
  <tr>
    <td>
      <div class="duo-label">✔ PROCEED WITH CONFIDENCE</div>
      <div class="duo-value"><b>{$bestStr}</b></div>
    </td>
    <td>
      <div class="duo-label">✖ RESCHEDULE IF POSSIBLE</div>
      <div class="duo-value"><b>{$avoidStr}</b></div>
    </td>
  </tr>
</table>

<p class="kicker">YOUR DESTINY IN ONE LINE</p>
<div class="pull">{$destinyStmt}.</div>
HTML);

        // === PART II DIVIDER ===
        $mpdf->WriteHTML($this->partDivider(2, 'Part II: The Five Life Domains', 'Career · Money · Love · Health · Family.', 'vesica'));

        // === PART II: THE FIVE LIFE DOMAINS ===

        // Ch 05: Career & Calling
        $mpdf->WriteHTML($header(5, 'PART II · CHAPTER 05', 'Career & Calling') . <<<HTML
<div class="pull">You weren't built for transactional work. The role that fits is one that rewards seeing deeper — and lets you be visible about it.</div>
<p class="kicker">WHAT YOUR CHART SAYS</p>
<p>A Life Path {$u['lp']} with a Destiny {$u['dn']} has a specific career signature, and yours is unmistakable: depth-first work that needs witnesses. You absorb complexity quickly. You pattern-match across domains. Most colleagues use 60% of their processing power on a good day; you've used 100% by lunchtime and call it normal. The mistake most {$u['lp']}s make is staying invisible. You produce excellent work and let it sit, half-hoping someone will discover it. They rarely do. The careers that work for you are ones with a built-in publication cadence — research, writing, consulting, teaching, design systems, anything that requires you to ship the thinking, not just do it. Your destiny number {$u['dn']} adds mobility — you'll likely change roles or industries every 5–7 years, and that's not failure; it's how your number compounds.</p>
<p class="kicker">YOUR STRENGTHS</p>
<ul class="diamond">
  <li>Pattern recognition across unrelated fields — you see what colleagues can't yet articulate</li>
  <li>Integrity that makes you the trusted voice in any room you're in</li>
  <li>Capacity for deep solo work without losing emotional steadiness</li>
  <li>Quiet authority — people defer to you without you asking for it</li>
</ul>
<p class="kicker">YOUR BLIND SPOTS</p>
<ul class="diamond">
  <li>Letting your best work stay private until "it's ready" — it never feels ready</li>
  <li>Underpricing yourself out of fear of seeming arrogant</li>
  <li>Saying yes to extractive cultures because the pay is convenient</li>
  <li>Confusing "stable" with "right" past the year-3 mark</li>
</ul>
<p class="kicker">TIMING</p>
<p>The 18–24 month window of your next visible career shift typically opens after a small external trigger you almost decline. Watch for an unexpected request, intro, or invitation in the next six months — your chart says yes a week earlier than feels comfortable. Your specific peak years for career compounding are ages 33–37, then again 42–44. Your dip year — use for redesign, not launching — is age 36 and 41.</p>
<p class="kicker">THREE MOVES FOR THE NEXT 90 DAYS</p>
<div class="three-moves">
  <div class="move"><span class="move-num">1.</span> <span class="move-action">Ship the smallest publishable version of one private project this week.</span> Even rough. Even unfinished. The act of publishing — not the artefact — is what unlocks the chart.</div>
  <div class="move"><span class="move-num">2.</span> <span class="move-action">Have one career conversation with someone whose work you respect, not someone who can hire you.</span> The opening this opens isn't the one you'd predict. Your chart rewards lateral exposure.</div>
  <div class="move"><span class="move-num">3.</span> <span class="move-action">Quote your next rate at 1.4× what feels reasonable.</span> The pause after you say it is the data. Most {$u['lp']}s have been underpricing by 30–40% for years and never tested.</div>
</div>
<div class="pull">Stop hoarding your thinking. The career that's waiting for you needs witnesses, not perfection.</div>
HTML);

        // Ch 06: Money & Wealth
        $mpdf->WriteHTML($header(6, 'PART II · CHAPTER 06', 'Money & Wealth') . <<<HTML
<div class="pull">Your wealth signal isn't earning. It's keeping. Build the system, then earn into it.</div>
<p class="kicker">WHAT YOUR CHART SAYS</p>
<p>A Life Path {$u['lp']} with a Destiny {$u['dn']} and Soul Urge {$u['soul_urge']} has a specific money story — and the part most readings miss is the soul urge. Underneath your visible frugality is an {$u['soul_urge']} that wants to build something with real weight: financial structure, not just income. You won't admit this often, but it's the engine. The {$u['lp']}-{$u['dn']}-{$u['soul_urge']} combination produces a recognisable pattern: cautious about lifestyle, generous with friends, slow to invest in yourself, and quietly rule-breaking around big bets. You'll spend ₹500 on dinner with people you love and feel guilty about a ₹40 coffee alone. Money flows in two registers for you: small consistent income from work, and large irregular leaps from courses, books, intros, or assets that compound while you're not watching. The leaps usually arrive within 12 months of you investing in yourself in a way that felt expensive at the time.</p>
<p class="kicker">YOUR STRENGTHS</p>
<ul class="diamond">
  <li>Frugal by nature — you save without thinking about it</li>
  <li>Long-term thinker — compounding makes intuitive sense to you</li>
  <li>You don't overspend on status; living below your means is easy</li>
  <li>High earning ceiling once visibility increases (see Chapter 04)</li>
</ul>
<p class="kicker">YOUR BLIND SPOTS</p>
<ul class="diamond">
  <li>Undercharging — you set rates from anxiety, not value</li>
  <li>Money in transit — too many accounts, no central rule, things leak</li>
  <li>Skipping the quarterly review because it bores you</li>
  <li>Treating investment in yourself as luxury, not infrastructure</li>
</ul>
<p class="kicker">TIMING</p>
<p>Your specific income jump windows: ages 29–32 (first leap), 33–37 (compound), 41–44 (legacy build). The ages where you're most at risk of bad money decisions: 28, 35, 39 — usually triggered by a relationship event or a city move. The next 12 months specifically: a money-window opens at <b>{$wMoney}</b> (see Chapter 09 for the exact dates).</p>
<p class="kicker">THREE MOVES FOR THE NEXT 90 DAYS</p>
<div class="three-moves">
  <div class="move"><span class="move-num">1.</span> <span class="move-action">Open two new accounts: operating and "do not touch". Set up an automated 20% monthly transfer.</span> The transfer is the system. The system is the wealth.</div>
  <div class="move"><span class="move-num">2.</span> <span class="move-action">End one expense that's pretending to be an investment.</span> You know which one. The fact that it has a story attached doesn't make it work.</div>
  <div class="move"><span class="move-num">3.</span> <span class="move-action">Spend an uncomfortable amount on yourself this quarter.</span> Course, retreat, equipment, coach. Your chart tracks this directly: leaps follow leaps.</div>
</div>
<div class="pull">The wealth signal for your chart is keeping, not earning. Build the system. The system builds the wealth.</div>
HTML);

        // Ch 07: Love & Partnership — full partner sketch + timing + dynamics
        $partner   = self::partnerProfile((int) $u['bd'], (int) $u['lp']);
        $loveTl    = self::marriageTimeline($u['dob_txt'], (int) (new \DateTime())->format('Y'));
        $bdInit    = self::compatibleInitials((int) $u['bd']);
        $lpInit    = self::compatibleInitials((int) $u['lp']);
        $strongInits  = implode(', ', array_unique(array_merge($bdInit['good'], $lpInit['good'])));
        $cautionInits = implode(', ', array_unique(array_merge($bdInit['caution'], $lpInit['caution'])));

        $loveTlCells = '';
        foreach ($loveTl['rows'] as $row) {
            $loveTlCells .= <<<HTML
<td>
  <div class="fc-year">{$row['year']}</div>
  <div class="fc-tag">PERSONAL YEAR {$row['py']} {$row['emoji']}</div>
  <div class="fc-title">{$row['title']}</div>
  <div class="fc-note">{$row['note']}</div>
</td>
HTML;
        }

        // Business / partnership timing for current and next month
        $today    = new \DateTime();
        $thisM    = (int) $today->format('n');
        $thisY    = (int) $today->format('Y');
        $monthName = $today->format('F');
        $nextDate = (clone $today)->modify('first day of next month');
        $nextMonthName = $nextDate->format('F');
        $nextYear      = $nextDate->format('Y');
        $btThis = self::businessDates((int) $u['bd'], (int) $u['lp'], $thisM, $thisY);
        $btNext = self::businessDates((int) $u['bd'], (int) $u['lp'], (int) $nextDate->format('n'), (int) $nextYear);
        $btThisBest   = implode(', ', array_slice($btThis['best'], 0, 12)) ?: '—';
        $btThisStrong = implode(', ', array_slice($btThis['strong'], 0, 8)) ?: '—';
        $btThisAvoid  = implode(', ', array_slice($btThis['avoid'], 0, 12)) ?: '—';
        $btNextBest   = implode(', ', array_slice($btNext['best'], 0, 12)) ?: '—';
        $btNextStrong = implode(', ', array_slice($btNext['strong'], 0, 8)) ?: '—';
        $btNextAvoid  = implode(', ', array_slice($btNext['avoid'], 0, 12)) ?: '—';

        $marriageWindow = htmlspecialchars($loveTl['window']);

        $mpdf->WriteHTML($header(7, 'PART II · CHAPTER 07', 'Love & Partnership') . <<<HTML
<div class="pull">Your love language is silence that's comfortable. Pick the partner who lets you stop performing.</div>
<p class="kicker">WHAT YOUR CHART SAYS</p>
<p>A {$u['lp']}-{$u['dn']}-{$u['bd']} creates one of the most relationship-dense charts in numerology. You crave depth ({$u['lp']}), need mobility ({$u['dn']}), and read the room before you speak ({$u['bd']}). The combination means you're often the one quietly steering relationships — diagnosing dynamics, anticipating needs, smoothing edges — without anyone realising. You don't fall in love with people. You fall in love with the texture of a long conversation. The right partner is usually someone who's also lived a layered inner life, who doesn't need you to perform extroversion or constant verbal connection — a partner whose silence sits well in the same room as yours.</p>

<p class="kicker">YOUR STRENGTHS IN LOVE</p>
<ul class="diamond">
  <li>Loyal in a way most people only claim to be</li>
  <li>Capable of long, undefended conversations most couples don't reach</li>
  <li>You don't need constant reassurance — you remember what was said</li>
  <li>Genuinely interested in your partner's inner life, not just their stories</li>
</ul>

<p class="kicker">YOUR BLIND SPOTS</p>
<ul class="diamond">
  <li>Picking partners who need rescue, not partnership</li>
  <li>Waiting too long to surface a problem (then surfacing it all at once)</li>
  <li>Mistaking the absence of conflict for compatibility</li>
  <li>Withholding small love-language gestures because they feel performative</li>
</ul>

<div class="pagebreak"></div>
<p class="part-marker">PART II · CHAPTER 07 · LOVE &amp; PARTNERSHIP</p>
<h1 class="sec-ttl">Marriage &amp; Love Life Prediction</h1>

<p class="kicker">3-YEAR LOVE TIMELINE</p>
<table class="forecast" cellpadding="0" cellspacing="0">
  <tr>{$loveTlCells}</tr>
</table>

<div class="window-card">
  <div class="wc-label">💍 STRONGEST MARRIAGE WINDOW</div>
  <div class="wc-value">{$marriageWindow}</div>
  <div class="wc-note">Computed from the partnership and home Personal-Year cycles in your chart. The window opens for engagement, ceremonies, and major commitment moves.</div>
</div>

<p class="kicker">FUTURE PARTNER — A NUMEROLOGICAL SKETCH</p>
<table class="partner" cellpadding="0" cellspacing="0">
  <tr>
    <td class="plbl">💕 Personality</td>
    <td class="pval">{$partner['personality']}</td>
  </tr>
  <tr>
    <td class="plbl">👁 Appearance</td>
    <td class="pval">{$partner['appearance']}</td>
  </tr>
  <tr>
    <td class="plbl">💼 Likely Profession</td>
    <td class="pval">{$partner['profession']}</td>
  </tr>
  <tr>
    <td class="plbl">🌍 Location Connection</td>
    <td class="pval">{$partner['location']}</td>
  </tr>
</table>

<p class="kicker">HOW YOU WILL MEET</p>
<div class="info-box">
  <div class="info-title">The first encounter</div>
  {$partner['meeting']}
</div>

<p class="kicker">LOVE OR ARRANGED?</p>
<p>{$partner['loveOrArranged']}</p>

<div class="pagebreak"></div>
<p class="part-marker">PART II · CHAPTER 07 · LOVE &amp; PARTNERSHIP</p>
<h1 class="sec-ttl">Married Life Dynamics</h1>

<table class="duo" cellpadding="0" cellspacing="0">
  <tr>
    <td>
      <div class="duo-label">✔ STRENGTHS</div>
      <div class="duo-value">{$partner['strengths']}</div>
    </td>
    <td>
      <div class="duo-label">⚠ CHALLENGES</div>
      <div class="duo-value">{$partner['challenges']}</div>
    </td>
  </tr>
</table>

<p class="kicker">ROLES IN THE PARTNERSHIP</p>
<table class="duo" cellpadding="0" cellspacing="0">
  <tr>
    <td>
      <div class="duo-label">YOU</div>
      <div class="duo-value">{$partner['rolesYou']}</div>
    </td>
    <td>
      <div class="duo-label">YOUR PARTNER</div>
      <div class="duo-value">{$partner['rolesPartner']}</div>
    </td>
  </tr>
</table>

<p class="kicker">MOST FAVOURABLE INITIALS FOR PARTNER</p>
<table class="duo" cellpadding="0" cellspacing="0">
  <tr>
    <td>
      <div class="duo-label">⭐ STRONGEST MATCH</div>
      <div class="duo-value"><b>{$strongInits}</b></div>
    </td>
    <td>
      <div class="duo-label">⚠ INITIALS TO BE CAREFUL WITH</div>
      <div class="duo-value"><b>{$cautionInits}</b></div>
    </td>
  </tr>
</table>

<div class="pagebreak"></div>
<p class="part-marker">PART II · CHAPTER 07 · LOVE &amp; PARTNERSHIP</p>
<h1 class="sec-ttl">Partnership &amp; Business Timing</h1>
<p>The same energy that decides marriage windows also decides when a partnership business — co-founder agreements, joint ventures, registrations — will land cleanly. Below: best and worst dates for {$monthName} {$thisY} and {$nextMonthName} {$nextYear}.</p>

<p class="kicker">{$monthName} {$thisY}</p>
<div class="date-row"><span class="dr-label">✔ Best dates</span> <span class="dr-good">{$btThisBest}</span></div>
<div class="date-row"><span class="dr-label">⭐ Strongest dates</span> <span class="dr-strong">{$btThisStrong}</span></div>
<div class="date-row"><span class="dr-label">✖ Avoid dates</span> <span class="dr-avoid">{$btThisAvoid}</span></div>

<div class="soft-rule"></div>

<p class="kicker">{$nextMonthName} {$nextYear}</p>
<div class="date-row"><span class="dr-label">✔ Best dates</span> <span class="dr-good">{$btNextBest}</span></div>
<div class="date-row"><span class="dr-label">⭐ Strongest dates</span> <span class="dr-strong">{$btNextStrong}</span></div>
<div class="date-row"><span class="dr-label">✖ Avoid dates</span> <span class="dr-avoid">{$btNextAvoid}</span></div>

<p class="kicker">THREE MOVES FOR THE NEXT 90 DAYS</p>
<div class="three-moves">
  <div class="move"><span class="move-num">1.</span> <span class="move-action">Answer the unanswered text from someone you used to be close to.</span> One line. The chart reads this as a closing, not a re-opening.</div>
  <div class="move"><span class="move-num">2.</span> <span class="move-action">Notice which person you become quieter around.</span> That's data, not a problem. Write the name down. You don't have to act on it yet.</div>
  <div class="move"><span class="move-num">3.</span> <span class="move-action">Tell your current partner one specific thing you've been carrying.</span> Without preface or apology. Watch what changes within 14 days.</div>
</div>
<div class="pull">The relationship that fits is one where neither of you needs the other to be on all the time.</div>
HTML);

        // Ch 08: Health & Body
        $mpdf->WriteHTML($header(8, 'PART II · CHAPTER 08', 'Health & Body') . <<<HTML
<div class="pull">Your body knows. It's been waiting in line behind your head.</div>
<p class="kicker">WHAT YOUR CHART SAYS</p>
<p>The {$u['lp']}-{$moon} moon combination creates a specific health signature: you live in your head, your body waits patiently, and the bill arrives in your mid-30s as fatigue, sleep disruption, or hormonal drift that feels mysterious to your doctor. Your nervous system is more sensitive than average — you absorb other people's moods like a sponge and don't always notice until you're empty. The risk pattern isn't disease; it's chronic depletion that masquerades as personality ("I'm just a low-energy person"). The thing that fixes more than people expect, for your chart specifically: <b>rhythm</b>. Sleep window, meal times, screen exposure at night, sunlight in the morning. Not diet. Not exercise. Rhythm. Three weeks of consistent rhythm and most of your secondary symptoms resolve themselves.</p>
<p class="kicker">YOUR STRENGTHS</p>
<ul class="diamond">
  <li>Above-average longevity if you stay rhythmic</li>
  <li>Strong intuition for what your body actually needs (when you listen)</li>
  <li>Recover well from acute illness — your nervous system rebounds</li>
  <li>Slow ageing in the body when you're ageing well in the mind</li>
</ul>
<p class="kicker">YOUR BLIND SPOTS</p>
<ul class="diamond">
  <li>Sleep window slipping later by 8–12 minutes per year</li>
  <li>Eating from your head ("I should eat now") instead of from hunger</li>
  <li>Phone in bed — your specific sabotage, the chart names this directly</li>
  <li>Treating recovery as "earned" instead of routine</li>
</ul>
<p class="kicker">TIMING</p>
<p>Your body's vulnerable months are November through January (you over-think in low-light) and the four weeks around your birthday — bandwidth thins, immunity dips. Your strongest months: February, May, September. Plan major physical undertakings (new routine, training, surgery, fertility work) in those windows where possible.</p>
<p class="kicker">THREE MOVES FOR THE NEXT 90 DAYS</p>
<div class="three-moves">
  <div class="move"><span class="move-num">1.</span> <span class="move-action">Sunlight in your eyes within 30 minutes of waking, every day, for 30 days.</span> Watch your sleep change by day 4. Your circadian rhythm is the lever everything else hangs from.</div>
  <div class="move"><span class="move-num">2.</span> <span class="move-action">One no-screen meal per day.</span> Clarity returns within a week. You will notice it before anyone notices it about you.</div>
  <div class="move"><span class="move-num">3.</span> <span class="move-action">Find your specific 22:30 cutoff time and protect it like a deadline.</span> Your body responds to ritual, not willpower. Decide once, stop re-deciding.</div>
</div>
<div class="pull">Fix the rhythm. Most of what you call symptoms is asking for that, not for treatment.</div>
HTML);

        // Ch 09: Family & Parenthood
        $mpdf->WriteHTML($header(9, 'PART II · CHAPTER 09', 'Family & Parenthood') . <<<HTML
<div class="pull">What you teach is what you weren't given. That's the whole assignment.</div>
<p class="kicker">WHAT YOUR CHART SAYS</p>
<p>For a Life Path {$u['lp']} with a {$u['bd']} birth day, family is a specific kind of weight — you carry it longer than most, replay it in adult relationships, and only recently started questioning which patterns are yours and which were handed to you. That questioning is the work, and your chart is built for it. If parenthood is on your path (and your chart says yes), you'll be a particular kind of parent: present, calm, bookish, slightly under-talkative. Your children will absorb your nervous-system regulation more than your words. The risk is emotional withdrawal under stress — when your bandwidth is full, you go quiet, and small children read silence as rejection. Practising <b>repair</b> (a 30-second "I went quiet, that wasn't about you") is the highest-leverage parenting skill for your chart. Family karma — yours is loyalty without inheritance: what you carry forward will be conscious, not assumed.</p>
<p class="kicker">YOUR STRENGTHS</p>
<ul class="diamond">
  <li>You'll raise emotionally literate children almost without trying</li>
  <li>Patient with the long arc — you understand kids don't bloom on schedule</li>
  <li>Fair: rules apply to you too, and your children will register that</li>
  <li>High capacity for love that doesn't need to be performed</li>
</ul>
<p class="kicker">YOUR BLIND SPOTS</p>
<ul class="diamond">
  <li>Going quiet under stress reads as withdrawal to a small child</li>
  <li>Casting expectations as "standards" instead of preferences</li>
  <li>Carrying your parents' unfinished work without naming it</li>
  <li>Under-celebrating — you forget that small wins need a witness</li>
</ul>
<p class="kicker">TIMING — FERTILITY / PARENTING WINDOWS</p>
<p>Your most fertile and emotionally available decade for parenting: <b>30–39</b>. Best windows for first child: 30–33. Second child if applicable: 34–37. Past 39, the parenting energy redirects to mentorship if you don't have biological children — equally valid for your number, and often where some of your most meaningful relationships will land.</p>
<p class="kicker">THREE MOVES FOR THE NEXT 90 DAYS</p>
<div class="three-moves">
  <div class="move"><span class="move-num">1.</span> <span class="move-action">Identify one pattern from your childhood you've decided ends with you.</span> Name it out loud to one person this month. The naming begins the breaking.</div>
  <div class="move"><span class="move-num">2.</span> <span class="move-action">Practise the repair sentence: "I went quiet. That wasn't about you."</span> Use it once, with anyone, this week. Spouse, friend, child, sibling — anyone.</div>
  <div class="move"><span class="move-num">3.</span> <span class="move-action">If your parents are alive, ask them one question you've never asked.</span> The closing of that loop is on a 90-day delay but it lands. Even if the answer is no.</div>
</div>
<div class="pull">The ones who follow you are watching for honesty, not perfection. You're built to give them that.</div>
HTML);

        // === PART III DIVIDER ===
        $mpdf->WriteHTML($this->partDivider(3, 'Part III: The Timing Map', 'When the next 90 days, year, and decade compound.', 'moon_phases'));

        // === PART III: THE TIMING MAP ===

        // Ch 10: Your Next 90 Days
        $mpdf->WriteHTML($header(10, 'PART III · CHAPTER 10', 'Your Next 90 Days') . <<<HTML
<p>Three windows computed from your chart for the next 90 days. The dates are specific. Use them the way a sailor uses a tide chart — not as promises, as priors. Move the consequential conversations, asks, and decisions into the windows. The rest of the calendar is reaction; this is composition.</p>
<table class="datecards" cellpadding="0" cellspacing="0">
  <tr>
    <td><div class="dc-label">CAREER WINDOW</div><div class="dc-title">{$wCareer}</div><div class="dc-body">A 23-day arc where leverage peaks. Schedule asks, applications and public announcements inside it. The single conversation that moves the needle happens on or around day 11.</div></td>
    <td><div class="dc-label">MONEY WINDOW</div><div class="dc-title">{$wMoney}</div><div class="dc-body">An 18-day arc for financial decisions. Close negotiations, set up the second account, move funds. Do not start anything new the week after — consolidate instead.</div></td>
    <td><div class="dc-label">PROTECT WINDOW</div><div class="dc-title">{$wProtect}</div><div class="dc-body">An 11-day arc where you say no more than yes. Delay large decisions, prioritise rest, honour existing commitments. What you decline here repays you in July.</div></td>
  </tr>
</table>
<p>Print this page. Stick it on your fridge. Most readers ignore timing charts because they're abstract. Yours becomes specific the moment you write a single appointment into one of the windows — and once you do, the rest of the year reorganises around it.</p>
HTML);
        $mpdf->WriteHTML($this->gantt90DaySvg());

        // Ch 11: Your Sacred Calendar
        $calRows = '';
        foreach ($calendar as [$date, $note]) {
            $date = htmlspecialchars($date);
            $note = htmlspecialchars($note);
            $calRows .= "<tr><td class=\"date\">{$date}</td><td>{$note}</td></tr>";
        }
        $mpdf->WriteHTML($header(11, 'PART III · CHAPTER 11', 'Your Sacred Calendar') . <<<HTML
<p>Twelve power days computed for the next twelve months, one per month. Each aligns with your numbers and is coloured by the season's specific theme. These are days where decisions move at lower friction — you'll feel it as an afternoon clarifies, a delayed reply lands, an email that's been stuck for weeks gets answered without effort. Move the big decisions toward these days.</p>
<table class="calendar" cellpadding="0" cellspacing="0">
  <tr><th>DATE</th><th>THEME</th></tr>
  $calRows
</table>
<p>If you use only one thing in this report for the next year, use this. The dates aren't mystical — they're rhythmic. Your nervous system already runs on a cycle; this names it. Watch what happens when you start moving your calendar <i>toward</i> these dates instead of away from them.</p>
HTML);

        // Ch 12: Your Life Timeline
        $mpdf->WriteHTML($header(12, 'PART III · CHAPTER 12', 'Your Life Timeline'));
        $mpdf->WriteHTML($this->lifeTimelineSvg());
        $mpdf->WriteHTML(<<<HTML
<p>These aren't predictions — they're patterns we see repeatedly across charts on your number. Personal dates may shift by nine to twelve months either side; the sequence holds. Each entry describes the <i>shape</i> of the change, not the specifics. The specifics will fit the shape when they arrive.</p>
<table class="timeline" cellpadding="0" cellspacing="0">
  <tr><td class="age">Age 21 ± 1</td><td class="txt"><b>First identity crack.</b> The version of you that worked through adolescence stops paying. A quieter, more specific self begins to form. Most {$u['lp']}s mistake this for depression. It isn't.</td></tr>
  <tr><td class="age">Age 24–25</td><td class="txt"><b>First professional bend.</b> The career path you assumed bends or branches. If you're in a job, you'll consider leaving. If you're in a relationship, it'll be questioned by year-end.</td></tr>
  <tr><td class="age">Age 28–30</td><td class="txt"><b>Compression year.</b> Saturn returns. Work, relationships, and self-image shake at the same time. Whatever isn't built on truth tends to fall away in this window. Painful, necessary, and on schedule.</td></tr>
  <tr><td class="age">Age 33 ± 1</td><td class="txt"><b>First compounding year.</b> Work from your late 20s starts paying. A family or home decision is often front-and-centre. The first time most {$u['lp']}s feel like an adult who recognises themselves.</td></tr>
  <tr><td class="age">Age 36–38</td><td class="txt"><b>Quieter turning point.</b> Income, relationships, and health begin to look like a pattern rather than a phase. You'll either entrench the pattern or correct it; choosing matters more than which one.</td></tr>
  <tr><td class="age">Age 42 ± 1</td><td class="txt"><b>Legacy layer begins.</b> You start caring about what outlasts you — mentorship, building, real investments, your body. The ego project quiets.</td></tr>
  <tr><td class="age">Age 49–51</td><td class="txt"><b>Second spring.</b> Many on your path describe this as the window where they finally feel like themselves. Often coincides with a creative second act.</td></tr>
  <tr><td class="age">Age 56–60</td><td class="txt"><b>Wisdom dividend.</b> The work of the previous decades compounds publicly. People begin to defer to you the way you deferred to elders at 30.</td></tr>
</table>
HTML);

        // === PART IV DIVIDER ===
        $mpdf->WriteHTML($this->partDivider(4, 'Part IV: The Toolkit', 'Chakras · Gemstones · Mantras · Compatibility.', 'hexagram'));

        // === PART IV: THE TOOLKIT ===

        // Ch 13: Your 7 Chakras
        $chakraCards = '';
        foreach (self::CHAKRAS as $c) {
            $stateKey = str_replace(' ', '-', $c['state']);
            $chakraCards .= <<<HTML
<table class="chakra" cellpadding="0" cellspacing="0">
  <tr>
    <td style="width: 68%;">
      <span class="ch-dot" style="background: {$c['color']}"></span>
      <span class="ch-name">{$c['name']}</span>
      <span class="ch-san">/ {$c['sanskrit']}</span>
      <div class="ch-theme">{$c['theme']}</div>
      <div class="ch-note">{$c['note']}</div>
      <div class="ch-small">STONE: {$c['stone']} · MANTRA: {$c['mantra']}</div>
    </td>
    <td style="width: 32%; text-align: right; vertical-align: top;">
      <span class="ch-state st-{$stateKey}">&nbsp;{$c['state']}&nbsp;</span>
    </td>
  </tr>
</table>
HTML;
        }

        $mpdf->WriteHTML($header(13, 'PART IV · CHAPTER 13', 'Your 7 Chakras'));
        $mpdf->WriteHTML($this->chakraBalanceSvg());
        $mpdf->WriteHTML(<<<HTML
<p>Your seven chakras, read from your birth chart and numerology. For each: the current state (BALANCED / OVER-ACTIVE / UNDER-ACTIVE), the gemstone and seed mantra that support it, and a specific note on what's happening right now. This isn't a one-time reading; rotate through them on a 21-day cycle and re-evaluate. Start with whichever one made you pause when you read it.</p>
$chakraCards
<div class="pull">Your 21-day rebalancing plan: one under-active chakra + one over-active chakra, rotated weekly. Start with Throat and Solar Plexus — they speak to each other.</div>
HTML);

        // Ch 13: Your Gemstones
        $gemCards = '<table class="gems" cellpadding="0" cellspacing="0"><tr>';
        foreach (self::GEMS as $g) {
            $gemCards .= <<<HTML
<td>
  <div class="gem-name">{$g['name']}</div>
  <div class="gem-for">FOR · {$g['for']}</div>
  <div class="gem-spec">Wear on: <b>{$g['day']}</b><br>Metal: {$g['metal']}<br>Finger: {$g['finger']}</div>
  <div class="gem-note">{$g['note']}</div>
</td>
HTML;
        }
        $gemCards .= '</tr></table>';

        $mpdf->WriteHTML($header(14, 'PART IV · CHAPTER 14', 'Your Gemstones') . <<<HTML
<p>Three stones, chosen for your specific chart and numbers. Wear one at a time. Introduce them slowly — one stone for at least three weeks before adding another. Cleanse monthly in salt water, under moonlight. Stones aren't magic; they're a tactile cue your nervous system uses to remember a particular state. The state is what matters; the stone is the bookmark.</p>
$gemCards
HTML);

        // Ch 15: Mantras & Rituals
        $mpdf->WriteHTML($header(15, 'PART IV · CHAPTER 15', 'Mantras & Rituals') . <<<HTML
<div class="pull">ॐ सोअहम् · Om Soham · "I am That."</div>
<p>The primary mantra for a Life Path {$u['lp']} with a {$moon} moon is <b>Om Soham</b>. It does not ask for anything; it simply reminds the nervous system that you are not separate from the thing you're seeking. <b>Practice:</b> 108 repetitions, once a day, at sunrise or just before sleep. Mala or knuckles. Ten minutes. If the mind wanders, that's the work — return to <i>Soham</i> without judging the wander.</p>
<p><b>Secondary mantra</b> for obstacle clearing — use at the start of a new project or before a difficult conversation: <i>ॐ गण गणपतये नमः</i> — <i>Om Gan Ganapataye Namah</i>. 27 repetitions. Quiet voice. The intent is removal, not request.</p>
<p class="kicker">FIVE RITUALS</p>
<p><b>1. SUNLIGHT — THE DAILY RESET</b> · 10 minutes of direct outdoor light within 30 minutes of waking, every day. Sets circadian rhythm, drops afternoon anxiety, improves sleep by day 3.</p>
<p><b>2. TWO-LINE NIGHT JOURNAL</b> · Before sleep: one line of what you're grateful for, one of what you're letting go of. Two lines. Do not turn it into a diary.</p>
<p><b>3. THE MONDAY POWER HOUR</b> · One hour, Monday morning, phone off, paper only. Decide what you're doing this week. Cancel what you're not.</p>
<p><b>4. MANTRA WALK</b> · Once a week, walk 20 minutes while repeating <i>Om Soham</i> on the exhale. No music. Surprising clarity by week three.</p>
<p><b>5. MONTHLY CLEANSE</b> · On the new moon: cleanse your gemstones in salt water, wipe your desk, close your tabs, delete draft emails. You'll feel the reset within the week.</p>
HTML);

        // Ch 16: Compatibility Atlas
        $mpdf->WriteHTML($header(16, 'PART IV · CHAPTER 16', 'Compatibility Atlas'));
        $mpdf->WriteHTML($this->compatibilityBarSvg());
        $mpdf->WriteHTML(<<<HTML
<p>How your chart pairs with others, computed across life-path numbers. Not deterministic — directional. Use it as a lens, not a filter. The quality of any specific relationship depends on what both people are doing with their charts, not just on the maths.</p>
<table class="compat" cellpadding="0" cellspacing="0">
  <tr><th>LIFE PATH</th><th>RESONANCE</th><th>HOW IT PLAYS OUT</th></tr>
  <tr><td class="lp">5 · The Explorer</td><td class="res">Natural</td><td>Movement plus depth. They pull you out of your head; you steady their feet.</td></tr>
  <tr><td class="lp">9 · The Wise One</td><td class="res">Natural</td><td>Long, meaning-led. Fewer but deeper conversations. Shared sense of endings.</td></tr>
  <tr><td class="lp">11 · The Messenger</td><td class="res">Natural</td><td>Mutual signal. Exhilarating early; demands nervous-system maturity to sustain.</td></tr>
  <tr><td class="lp">3 · The Expressor</td><td class="res">Growth</td><td>They bring the voice you're quiet about. You ground their scatter. Productive friction.</td></tr>
  <tr><td class="lp">8 · The Executor</td><td class="res">Growth</td><td>Ambition-aligned, power-dynamics tested. Clear roles make this one work.</td></tr>
  <tr><td class="lp">2 · The Harmoniser</td><td class="res">Easy</td><td>Low friction. Can over-soften if neither of you surfaces disagreement.</td></tr>
  <tr><td class="lp">4 · The Builder</td><td class="res">Steady</td><td>Shared values, slower warmth. Good long-marriage pairing.</td></tr>
</table>
<p><b>Most productive marriage window for your chart:</b> between ages 29 and 33, or after 37 if the first window passes. Earlier unions work for your number only if the partner arrives already-built — which is rare.</p>
HTML);

        // === PART V DIVIDER ===
        $mpdf->WriteHTML($this->partDivider(5, 'Part V: The Closing', 'Your karmic blueprint, hidden talent, and a personal word.', 'star_12'));

        // === PART V: THE CLOSING ===

        // Ch 17: Your Karmic Blueprint
        $mpdf->WriteHTML($header(17, 'PART V · CHAPTER 17', 'Your Karmic Blueprint') . <<<HTML
<div class="pull">You came in already knowing depth. You did not come in knowing how to be seen for it.</div>
<p>For a Life Path {$u['lp']} with a Destiny {$u['dn']}, the karmic signature reads cleanly: the previous lifetime was solitary and intellectual — a scholar, a mystic, a quiet keeper of knowledge in a tradition. You arrived with analytical maturity that outstrips most of the people around you, and a private suspicion that you've already done the work most adults are still figuring out. That suspicion is correct. It's also the trap.</p>
<p>What you're here to learn this time: <b>visibility, partnership, and finishing</b>. The previous life rewarded hiding your thinking; this one rewards the opposite. You will resist this your whole life — and it is precisely the resistance that tells you it's the assignment. Each time you hide a piece of work, decline an introduction, or postpone a public version of something private, you'll feel a small confirmation: <i>yes, this is what I'm here to do anyway</i>.</p>
<p>Karmic flag — people from your past will return in your mid-30s, asking for the thing you were too young to give them before. Give what you can now, honestly. It closes loops you weren't aware of carrying. You will sleep better in the months following. That is not a coincidence; that's the chart resolving.</p>
HTML);

        // Ch 18: Your Hidden Talent
        $mpdf->WriteHTML($header(18, 'PART V · CHAPTER 18', 'Your Hidden Talent') . <<<HTML
<div class="pull">You can see the structure beneath surface problems. Writing it down is how you turn it into money.</div>
<p>Your specific gift is structural seeing — you take what looks like a tangle of complaints, decisions, or feelings, and you can describe the spine of it in one sentence. Most people in your life have experienced this with you and know to come to you for it. You under-use the gift because it feels too easy. That's the tell. The things that come too easy to you are the things you're built for.</p>
<p>Your next move is the smallest possible version of this gift, shipped publicly, within fourteen days. Not the polished version — the readable one. A short post, a one-page note, a Loom, a thread, a memo. Resistance is the work. The chart names this directly: every time you publish a piece of structural thinking, the next opportunity arrives within 21 days. Test it. Track it. Notice what pattern shows up.</p>
<p>{$name}, if you remember one line from this entire report: your pattern rewards <b>understanding made visible</b>. Don't hoard your thinking. Everything else in this PDF — the colours, the numbers, the timelines, the gemstones — is scaffolding. <i>That one line is the building.</i></p>
<div class="pull">"You don't need a new life. You need to stop resisting the one you were built for."</div>
HTML);

        // Ch 19: A Personal Letter
        $today = date('j F Y');
        $mpdf->WriteHTML($header(19, 'PART V · CHAPTER 19', 'A Letter, for ' . $name) . <<<HTML
<div class="letter-body">
Dear {$name},
</div>
<div class="letter-body">
This report has named your numbers, sketched your sky, and walked you across the five life domains where your chart actually lands — career, money, love, health, and family. There's a final thing it can do, and that's name what's been quietly happening to you this past year.
</div>
<div class="letter-body">
You've been closing chapters. Not all at once, and not loudly. The friendships that took 80% of your energy and returned 20%. The job that was once an answer and is now a habit. The version of yourself that worked through your 20s and is starting to cost more than it earns. Your chart was already going to do this. Saturn was returning. Your numbers were rotating. The 6-month windows were opening and closing whether or not you read them. The only thing this report changes is that now you know.
</div>
<div class="letter-body">
So here's what I'd ask you to do with what you've just read. Don't rush to act on everything. Pick one chapter that surprised you — not the one that flattered you, the one that made you uncomfortable. Re-read it in 30 days. Re-read it again in 90. The patterns named here will rearrange themselves around you over the next year. You'll notice them more, you'll resist them less, and the ones you decide to name out loud — to yourself, to your partner, to the people who matter — will close on a faster timeline than the ones you keep private.
</div>
<div class="letter-body">
You're not lost. You're just not used to being decoded out loud. The rest is a question of rhythm, of timing, and of the small decisions that compound when you stop fighting your own design.
</div>
<div class="letter-signature">
WITH CARE,<br>
THE ASTROCALLING TEAM<br>
<br>
Issued for {$name} on {$today}<br>
{$wCareer} · {$wMoney} · {$wProtect}
</div>
HTML);
    }

    // =========================================================
    // APPENDICES (Glossary + Quick Reference)
    // =========================================================
    private function writeAppendices(Mpdf $mpdf): void
    {
        $u = $this->user;

        $mpdf->WriteHTML(<<<HTML
<div class="pagebreak"></div>
<p class="part-marker">APPENDIX A</p>
<h1 class="chapter" style="font-style: italic;">Glossary</h1>
<p><b>Life Path Number</b> — Your core life arc; reduced sum of your birth date digits.</p>
<p><b>Destiny Number</b> — The role the world asks of you; sum of the numbered letters of your full name.</p>
<p><b>Birth Day Number</b> — Your instinct under pressure; the reduced day of birth.</p>
<p><b>Soul Urge Number</b> — What you secretly want; sum of the vowels in your name.</p>
<p><b>Personality Number</b> — How others experience you; sum of the consonants in your name.</p>
<p><b>Rising Sign</b> — The zodiac sign on the eastern horizon at your birth. Your outer mask.</p>
<p><b>Moon Sign</b> — The zodiac sign the Moon occupied at your birth. Your emotional core.</p>
<p><b>Chakra</b> — One of seven energy centres along the spine. Each corresponds to a domain of life and to specific gemstones, colours and mantras.</p>
<p><b>Mantra</b> — A sanskrit syllable or phrase used as a focus for repetition. Aligns the nervous system when used as a daily practice.</p>
<p><b>Saturn Return</b> — The astrological transit around age 28–30 where Saturn returns to its birth position, often triggering major life re-alignment.</p>
HTML);

        $name = htmlspecialchars($u['name']);
        $born = htmlspecialchars($u['dob_txt'] . ' · ' . $u['time'] . ' · ' . $u['place']);
        $arc  = htmlspecialchars($u['archetype']);
        $zsr  = htmlspecialchars($u['zodiac'] . ' / ' . $u['rising'] . ' / ' . $u['moon']);
        $er   = htmlspecialchars($u['element'] . ' · ' . $u['ruler']);
        $luckNums = htmlspecialchars($u['luck_nums']);
        $luckCol  = htmlspecialchars($u['luck_col']);
        $luckDay  = htmlspecialchars($u['luck_day']);
        $today = date('j F Y');

        $mpdf->WriteHTML(<<<HTML
<div class="pagebreak"></div>
<p class="part-marker">APPENDIX B</p>
<h1 class="chapter" style="font-style: italic;">Quick Reference Card</h1>
<p>Everything on one page. Tear out, fold, keep in your wallet.</p>
<table class="qref" cellpadding="0" cellspacing="0">
  <tr><td class="lbl">Name</td><td>{$name}</td></tr>
  <tr><td class="lbl">Born</td><td>{$born}</td></tr>
  <tr><td class="lbl">Archetype</td><td>{$arc}</td></tr>
  <tr><td class="lbl">Life Path</td><td>{$u['lp']}</td></tr>
  <tr><td class="lbl">Destiny</td><td>{$u['dn']}</td></tr>
  <tr><td class="lbl">Birth Day</td><td>{$u['bd']}</td></tr>
  <tr><td class="lbl">Soul Urge / Personality</td><td>{$u['soul_urge']} / {$u['personality']}</td></tr>
  <tr><td class="lbl">Sun / Rising / Moon</td><td>{$zsr}</td></tr>
  <tr><td class="lbl">Element · Ruler</td><td>{$er}</td></tr>
  <tr><td class="lbl">Lucky numbers</td><td>{$luckNums}</td></tr>
  <tr><td class="lbl">Lucky colour</td><td>{$luckCol}</td></tr>
  <tr><td class="lbl">Lucky day</td><td>{$luckDay}</td></tr>
  <tr><td class="lbl">Primary gemstone</td><td>Amethyst (Saturday)</td></tr>
  <tr><td class="lbl">Primary mantra</td><td>Om Soham — 108 repetitions daily</td></tr>
  <tr><td class="lbl">One-line advice</td><td>Understanding made visible. Don't hoard your thinking.</td></tr>
</table>
<p class="small" style="margin-top: 8mm; text-align: center; color: #8a8599;">Issued for {$name} on {$today} · AstroCalling · Life Blueprint (18-chapter edition) · astrocalling.com</p>
HTML);
    }

    // =========================================================
    // COMPUTED VALUES — windows + sacred calendar
    // =========================================================

    /** Returns ['5 May – 27 May', '30 May – 17 Jun', '25 Jun – 5 Jul'] */
    private function computeWindows(): array
    {
        $today = new \DateTimeImmutable('today');
        $fmt = function (\DateTimeInterface $d): string {
            return ltrim($d->format('d M'), '0');
        };
        $rng = function (\DateTimeImmutable $start, int $days) use ($fmt): string {
            return $fmt($start) . ' – ' . $fmt($start->modify("+{$days} days"));
        };
        return [
            $rng($today->modify('+11 days'), 22),
            $rng($today->modify('+36 days'), 17),
            $rng($today->modify('+62 days'), 10),
        ];
    }

    /**
     * 12 power days — one per month forward from today.
     * Returns [[date_string, note], ...]
     */
    private function sacredCalendar(int $lp): array
    {
        $today = new \DateTimeImmutable('today');
        $preferred = [$lp, $lp * 2, $lp * 3, 7, 11, 22, 28];
        $out = [];
        for ($i = 0; $i < 12; $i++) {
            $base    = $today->modify("+{$i} month");
            $year    = (int) $base->format('Y');
            $month   = (int) $base->format('n');
            $daysIn  = (int) $base->format('t');
            $day     = $lp;
            foreach ($preferred as $p) {
                if ($p >= 1 && $p <= $daysIn) { $day = $p; break; }
            }
            // Belt-and-braces: clamp to valid range in case $lp > daysIn (e.g. LP 28 in Feb non-leap)
            $day = max(1, min($day, $daysIn));
            $d = new \DateTimeImmutable(sprintf('%04d-%02d-%02d', $year, $month, $day));
            $out[] = [
                ltrim($d->format('d M Y'), '0'),
                self::POWER_DAY_NOTES[$i % 12],
            ];
        }
        return $out;
    }

    // =========================================================
    // LOGO — simple SVG (no external assets)
    // =========================================================
    private function logoSvg(int $sizePt): string
    {
        $p = self::PALETTE;
        $navy = $p['NAVY'];
        $gold = $p['GOLD'];
        return <<<SVG
<svg width="{$sizePt}pt" height="{$sizePt}pt" viewBox="0 0 400 400" xmlns="http://www.w3.org/2000/svg">
  <g>
    <path d="M200 60 L320 330 L270 330 L245 260 L155 260 L130 330 L80 330 Z M170 220 L230 220 L200 130 Z" fill="{$navy}"/>
    <path d="M90 355 Q200 415 310 355" stroke="{$gold}" stroke-width="14" fill="none" stroke-linecap="round"/>
    <polygon points="200,190 215,230 200,270 185,230" fill="{$gold}"/>
    <circle cx="330" cy="330" r="9" fill="{$gold}"/>
  </g>
</svg>
SVG;
    }

    // =========================================================
    // SVG HELPER METHODS FOR NEW VISUALS
    // =========================================================

    /**
     * Kundli (North Indian birth chart) — 12 houses in diamond formation
     * Simple version: houses numbered 1-12, Sun/Moon/Rising in key houses
     */
    private function kundliSvg(): string
    {
        $p = self::PALETTE;
        $gold = $p['GOLD'];
        $navy = $p['NAVY'];
        $u = $this->user;

        return <<<SVG
<svg width="140mm" height="140mm" viewBox="0 0 200 200" xmlns="http://www.w3.org/2000/svg">
  <!-- Outer diamond square for 12 houses -->
  <g stroke="{$gold}" stroke-width="1" fill="none">
    <line x1="100" y1="20" x2="180" y2="100" />
    <line x1="180" y1="100" x2="100" y2="180" />
    <line x1="100" y1="180" x2="20" y2="100" />
    <line x1="20" y1="100" x2="100" y2="20" />
    <!-- Cross dividers -->
    <line x1="20" y1="100" x2="180" y2="100" />
    <line x1="100" y1="20" x2="100" y2="180" />
    <!-- Diagonal lines -->
    <line x1="20" y1="100" x2="100" y2="20" />
    <line x1="100" y1="20" x2="180" y2="100" />
    <line x1="180" y1="100" x2="100" y2="180" />
    <line x1="100" y1="180" x2="20" y2="100" />
  </g>

  <!-- House numbers (faint) -->
  <text x="100" y="25" text-anchor="middle" font-size="8" fill="{$navy}" opacity="0.5">1</text>
  <text x="140" y="35" text-anchor="middle" font-size="8" fill="{$navy}" opacity="0.5">2</text>
  <text x="170" y="70" text-anchor="middle" font-size="8" fill="{$navy}" opacity="0.5">3</text>
  <text x="175" y="105" text-anchor="middle" font-size="8" fill="{$navy}" opacity="0.5">4</text>
  <text x="160" y="140" text-anchor="middle" font-size="8" fill="{$navy}" opacity="0.5">5</text>
  <text x="100" y="175" text-anchor="middle" font-size="8" fill="{$navy}" opacity="0.5">6</text>
  <text x="60" y="170" text-anchor="middle" font-size="8" fill="{$navy}" opacity="0.5">7</text>
  <text x="25" y="135" text-anchor="middle" font-size="8" fill="{$navy}" opacity="0.5">8</text>
  <text x="25" y="100" text-anchor="middle" font-size="8" fill="{$navy}" opacity="0.5">9</text>
  <text x="30" y="65" text-anchor="middle" font-size="8" fill="{$navy}" opacity="0.5">10</text>
  <text x="60" y="30" text-anchor="middle" font-size="8" fill="{$navy}" opacity="0.5">11</text>
  <text x="140" y="40" text-anchor="middle" font-size="8" fill="{$navy}" opacity="0.5">12</text>

  <!-- Sun in house 1 (top) -->
  <circle cx="100" cy="45" r="6" fill="{$gold}" />
  <text x="100" y="50" text-anchor="middle" font-size="9" font-weight="bold" fill="{$navy}" dy="0.3em">☉</text>

  <!-- Moon (approximate house 4) -->
  <circle cx="155" cy="100" r="6" fill="{$gold}" />
  <text x="155" y="105" text-anchor="middle" font-size="9" font-weight="bold" fill="{$navy}" dy="0.3em">☽</text>

  <!-- Caption below -->
  <text x="100" y="195" text-anchor="middle" font-size="7" fill="{$navy}" font-style="italic">
    Your sky · {$u['dob_txt']} · {$u['time']}
  </text>
</svg>
SVG;
    }

    /**
     * Three Skies Trio — Sun, Rising, Moon
     */
    private function threeSkiesSvg(): string
    {
        $p = self::PALETTE;
        $gold = $p['GOLD'];
        $navy = $p['NAVY'];
        $u = $this->user;

        return <<<SVG
<svg width="180mm" height="80mm" viewBox="0 0 540 240" xmlns="http://www.w3.org/2000/svg">
  <!-- SUN (filled circle with rays) -->
  <g>
    <circle cx="90" cy="100" r="35" fill="{$gold}" />
    <line x1="90" y1="55" x2="90" y2="30" stroke="{$gold}" stroke-width="2" />
    <line x1="125" y1="65" x2="142" y2="48" stroke="{$gold}" stroke-width="2" />
    <line x1="145" y1="100" x2="170" y2="100" stroke="{$gold}" stroke-width="2" />
    <line x1="125" y1="135" x2="142" y2="152" stroke="{$gold}" stroke-width="2" />
    <line x1="90" y1="145" x2="90" y2="170" stroke="{$gold}" stroke-width="2" />
    <line x1="55" y1="135" x2="38" y2="152" stroke="{$gold}" stroke-width="2" />
    <line x1="35" y1="100" x2="10" y2="100" stroke="{$gold}" stroke-width="2" />
    <line x1="55" y1="65" x2="38" y2="48" stroke="{$gold}" stroke-width="2" />
    <text x="90" y="190" text-anchor="middle" font-size="11" font-weight="bold" fill="{$navy}">SUN</text>
    <text x="90" y="205" text-anchor="middle" font-size="9" fill="{$navy}">{$u['zodiac']}</text>
  </g>

  <!-- RISING (outline circle with ascendant triangle at top) -->
  <g>
    <circle cx="270" cy="100" r="35" fill="none" stroke="{$gold}" stroke-width="2" />
    <polygon points="270,55 265,75 275,75" fill="{$gold}" />
    <text x="270" y="190" text-anchor="middle" font-size="11" font-weight="bold" fill="{$navy}">RISING</text>
    <text x="270" y="205" text-anchor="middle" font-size="9" fill="{$navy}">{$u['rising']}</text>
  </g>

  <!-- MOON (crescent, filled) -->
  <g>
    <defs>
      <mask id="crescent-mask">
        <rect width="540" height="240" fill="white" />
        <circle cx="450" cy="100" r="35" fill="black" />
        <circle cx="458" cy="100" r="28" fill="white" />
      </mask>
    </defs>
    <circle cx="450" cy="100" r="35" fill="{$gold}" mask="url(#crescent-mask)" />
    <text x="450" y="190" text-anchor="middle" font-size="11" font-weight="bold" fill="{$navy}">MOON</text>
    <text x="450" y="205" text-anchor="middle" font-size="9" fill="{$navy}">{$u['moon']}</text>
  </g>
</svg>
SVG;
    }

    /**
     * Chakra column — 7 stacked circles with spine
     */
    private function chakraColumnSvg(): string
    {
        $p = self::PALETTE;
        $gold = $p['GOLD'];
        $chakras = self::CHAKRAS;

        $svg = '<svg width="80mm" height="200mm" viewBox="0 0 120 800" xmlns="http://www.w3.org/2000/svg">';
        $svg .= "<line x1=\"60\" y1=\"30\" x2=\"60\" y2=\"770\" stroke=\"{$gold}\" stroke-width=\"2\" />";

        $y = 50;
        foreach ($chakras as $c) {
            $svg .= "<circle cx=\"60\" cy=\"{$y}\" r=\"20\" fill=\"{$c['color']}\" />";
            $svg .= "<text x=\"85\" y=\"" . ($y + 5) . "\" font-size=\"8\" font-weight=\"bold\" fill=\"#1a1f3a\">{$c['name']}</text>";
            $y += 100;
        }

        $svg .= '</svg>';
        return $svg;
    }

    /**
     * Sacred Calendar Wheel — 12 months around a circle
     */
    private function sacredCalendarWheelSvg(): string
    {
        $p = self::PALETTE;
        $gold = $p['GOLD'];
        $navy = $p['NAVY'];

        $months = ['JAN', 'FEB', 'MAR', 'APR', 'MAY', 'JUN', 'JUL', 'AUG', 'SEP', 'OCT', 'NOV', 'DEC'];
        $svg = '<svg width="160mm" height="160mm" viewBox="0 0 300 300" xmlns="http://www.w3.org/2000/svg">';

        // Outer circle
        $svg .= "<circle cx=\"150\" cy=\"150\" r=\"130\" fill=\"none\" stroke=\"{$gold}\" stroke-width=\"2\" />";

        // Center text
        $svg .= "<text x=\"150\" y=\"155\" text-anchor=\"middle\" font-size=\"14\" font-weight=\"bold\" fill=\"{$navy}\" font-style=\"italic\">12 POWER DAYS</text>";

        // Month labels around circle
        foreach ($months as $i => $m) {
            $angle = ($i * 30) - 90;
            $rad = deg2rad($angle);
            $x = 150 + 110 * cos($rad);
            $y = 150 + 110 * sin($rad);
            $svg .= "<text x=\"{$x}\" y=\"{$y}\" text-anchor=\"middle\" font-size=\"10\" fill=\"{$navy}\" font-weight=\"bold\">{$m}</text>";

            // Small dot for power day position (rough middle of month)
            $dotRad = deg2rad($angle);
            $dotX = 150 + 85 * cos($dotRad);
            $dotY = 150 + 85 * sin($dotRad);
            $svg .= "<circle cx=\"{$dotX}\" cy=\"{$dotY}\" r=\"3\" fill=\"{$gold}\" />";
        }

        $svg .= '</svg>';
        return $svg;
    }

    /**
     * Planetary Glyph Badge — small planet SVG for chapter openers
     */
    private function planetaryGlyphSvg(string $planet): string
    {
        $p = self::PALETTE;
        $gold = $p['GOLD'];
        $navy = $p['NAVY'];

        $glyphs = [
            'saturn'  => '♄',
            'jupiter' => '♃',
            'venus'   => '♀',
            'moon'    => '☽',
        ];

        $glyph = $glyphs[strtolower($planet)] ?? '◆';

        return <<<SVG
<svg width="60pt" height="60pt" viewBox="0 0 100 100" xmlns="http://www.w3.org/2000/svg">
  <circle cx="50" cy="50" r="45" fill="none" stroke="{$gold}" stroke-width="1.5" />
  <circle cx="50" cy="50" r="3" fill="{$gold}" />
  <circle cx="50" cy="20" r="2" fill="{$gold}" />
  <circle cx="80" cy="50" r="2" fill="{$gold}" />
  <circle cx="50" cy="80" r="2" fill="{$gold}" />
  <circle cx="20" cy="50" r="2" fill="{$gold}" />
  <text x="50" y="65" text-anchor="middle" font-size="32" fill="{$navy}" dy="0.3em">{$glyph}</text>
</svg>
SVG;
    }

    // =========================================================
    // NEW HELPER METHODS (mirrored from Python improvements)
    // =========================================================

    /**
     * Part divider page — full-page separator with Roman numeral, title, summary, and ornament.
     * Returns HTML string ready to wrap in WriteHTML().
     */
    private function partDivider(int $partNum, string $title, string $summary, string $ornamentType): string
    {
        $romans = ['', 'I', 'II', 'III', 'IV', 'V'];
        $roman = $romans[$partNum] ?? 'X';

        // Clean title (remove "Part X: " prefix if present)
        $titleClean = $title;
        if (strpos($titleClean, ':') !== false) {
            $titleClean = trim(explode(':', $titleClean, 2)[1]);
        }

        $p = self::PALETTE;
        $gold = $p['GOLD'];
        $goldDeep = $p['GOLD_DEEP'];
        $navy = $p['NAVY'];

        return <<<HTML
<div class="pagebreak" style="text-align: center; padding: 12mm 0 0 0;">
  <p style="font-size: 8pt; color: {$goldDeep}; letter-spacing: 3px; margin: 0 0 3mm 0;">· A S T R O C A L L I N G ·</p>
  <div style="margin: 0 0 8mm 0;">{$this->accentLineSvg(42, $gold, 0.4)}</div>
  <p style="font-size: 10pt; font-weight: bold; color: {$goldDeep}; letter-spacing: 4px; margin: 0;">PART · {$roman}</p>
  <p style="font-size: 96pt; font-weight: bold; font-style: italic; color: {$navy}; margin: 4mm 0 4mm 0; line-height: 1;">{$roman}</p>
  <div style="margin: 0 0 5mm 0;">{$this->accentLineSvg(60, $gold, 0.5)}</div>
  <p style="font-size: 15pt; font-weight: bold; color: {$navy}; letter-spacing: 3px; margin: 0 0 5mm 0; text-transform: uppercase;">{$titleClean}</p>
  <p style="font-size: 11pt; font-style: italic; color: {$goldDeep}; margin: 0 0 10mm 0;">{$summary}</p>
  <div style="margin: 0 0 6mm 0;">{$this->partOrnamentSvg($ornamentType, 80)}</div>
  <div style="margin: 0 0 8mm 0;">{$this->starScatterSvg(11)}</div>
  <p style="font-size: 8pt; color: #8a8599; letter-spacing: 4px; margin-top: 0;">PART {$roman} OF V</p>
</div>
HTML;
    }

    /**
     * Ornament SVG — 5 distinct types (sun_rays, vesica, moon_phases, hexagram, star_12).
     * Returns centered inline SVG.
     */
    private function partOrnamentSvg(string $type, int $size = 110): string
    {
        $p = self::PALETTE;
        $gold = $p['GOLD'];
        $goldDeep = $p['GOLD_DEEP'];
        $goldHi = $p['GOLD_HI'];
        $cream = $p['CREAM'];

        $width = 600; // SVG viewBox width
        $height = 300;
        $cx = $width / 2;
        $cy = $height / 2;
        $rOuter = $size * 0.5;
        // Render-size in mm. Keep ornament visually present but
        // small enough that the part divider fits on one page.
        $renderW = max(40, (int) round($size * 0.7));   // ~56mm for size=80
        $renderH = (int) round($renderW / 2);          // 2:1 aspect

        if ($type === 'sun_rays') {
            // Central sun + 16 rays
            $svg = "<svg width=\"{$renderW}mm\" height=\"{$renderH}mm\" viewBox=\"0 0 {$width} {$height}\" xmlns=\"http://www.w3.org/2000/svg\">";
            $svg .= "<circle cx=\"{$cx}\" cy=\"{$cy}\" r=\"" . ($size * 0.14) . "\" fill=\"{$gold}\" stroke=\"{$goldDeep}\" stroke-width=\"0.6\" />";
            $svg .= "<circle cx=\"{$cx}\" cy=\"{$cy}\" r=\"" . ($size * 0.08) . "\" fill=\"{$goldHi}\" />";
            for ($i = 0; $i < 16; $i++) {
                $angle = deg2rad($i * 22.5);
                $r1 = $size * 0.18;
                $r2 = $size * (($i % 2 == 0) ? 0.40 : 0.30);
                $x1 = $cx + $r1 * cos($angle);
                $y1 = $cy + $r1 * sin($angle);
                $x2 = $cx + $r2 * cos($angle);
                $y2 = $cy + $r2 * sin($angle);
                $sw = ($i % 2 == 0) ? 1.4 : 0.7;
                $svg .= "<line x1=\"{$x1}\" y1=\"{$y1}\" x2=\"{$x2}\" y2=\"{$y2}\" stroke=\"{$gold}\" stroke-width=\"{$sw}\" />";
            }
            $svg .= '</svg>';
            return "<div style=\"text-align: center;\">{$svg}</div>";
        } elseif ($type === 'vesica') {
            // Vesica piscis — two overlapping circles
            $svg = "<svg width=\"{$renderW}mm\" height=\"{$renderH}mm\" viewBox=\"0 0 {$width} {$height}\" xmlns=\"http://www.w3.org/2000/svg\">";
            $r = $size * 0.22;
            $svg .= "<circle cx=\"{$cx}\" cy=\"{$cy}\" r=\"" . ($size * 0.40) . "\" fill=\"none\" stroke=\"{$goldDeep}\" stroke-width=\"0.4\" />";
            $svg .= "<circle cx=\"" . ($cx - $r * 0.55) . "\" cy=\"{$cy}\" r=\"{$r}\" fill=\"none\" stroke=\"{$gold}\" stroke-width=\"1.2\" />";
            $svg .= "<circle cx=\"" . ($cx + $r * 0.55) . "\" cy=\"{$cy}\" r=\"{$r}\" fill=\"none\" stroke=\"{$gold}\" stroke-width=\"1.2\" />";
            $svg .= "<circle cx=\"{$cx}\" cy=\"{$cy}\" r=\"3\" fill=\"{$goldDeep}\" />";
            $svg .= "<circle cx=\"{$cx}\" cy=\"" . ($cy + $size * 0.42) . "\" r=\"1.5\" fill=\"{$goldDeep}\" />";
            $svg .= "<circle cx=\"{$cx}\" cy=\"" . ($cy - $size * 0.42) . "\" r=\"1.5\" fill=\"{$goldDeep}\" />";
            $svg .= '</svg>';
            return "<div style=\"text-align: center;\">{$svg}</div>";
        } elseif ($type === 'moon_phases') {
            // Five moons: new, crescent, half, gibbous, full
            $svg = "<svg width=\"{$renderW}mm\" height=\"{$renderH}mm\" viewBox=\"0 0 {$width} {$height}\" xmlns=\"http://www.w3.org/2000/svg\">";
            $slot = $size * 0.18;
            $moonR = $size * 0.075;
            $svg .= "<line x1=\"" . ($cx - 2.4 * $slot) . "\" y1=\"{$cy}\" x2=\"" . ($cx + 2.4 * $slot) . "\" y2=\"{$cy}\" stroke=\"{$gold}\" stroke-width=\"0.4\" />";
            $positions = [-2 * $slot, -1 * $slot, 0, 1 * $slot, 2 * $slot];
            foreach ($positions as $idx => $dx) {
                $x = $cx + $dx;
                if ($idx == 0) { // new
                    $svg .= "<circle cx=\"{$x}\" cy=\"{$cy}\" r=\"{$moonR}\" fill=\"none\" stroke=\"{$gold}\" stroke-width=\"0.8\" />";
                } elseif ($idx == 1) { // crescent
                    $svg .= "<circle cx=\"{$x}\" cy=\"{$cy}\" r=\"{$moonR}\" fill=\"{$goldHi}\" stroke=\"{$gold}\" stroke-width=\"0.5\" />";
                    $svg .= "<circle cx=\"" . ($x + $moonR * 0.5) . "\" cy=\"{$cy}\" r=\"" . ($moonR * 0.85) . "\" fill=\"{$cream}\" />";
                } elseif ($idx == 2) { // half
                    $svg .= "<circle cx=\"{$x}\" cy=\"{$cy}\" r=\"{$moonR}\" fill=\"{$goldHi}\" stroke=\"{$gold}\" stroke-width=\"0.5\" />";
                    $svg .= "<rect x=\"{$x}\" y=\"" . ($cy - $moonR) . "\" width=\"{$moonR}\" height=\"" . ($moonR * 2) . "\" fill=\"{$cream}\" />";
                } elseif ($idx == 3) { // gibbous
                    $svg .= "<circle cx=\"{$x}\" cy=\"{$cy}\" r=\"{$moonR}\" fill=\"{$goldHi}\" stroke=\"{$gold}\" stroke-width=\"0.5\" />";
                    $svg .= "<circle cx=\"" . ($x + $moonR * 0.6) . "\" cy=\"{$cy}\" r=\"" . ($moonR * 0.6) . "\" fill=\"{$cream}\" />";
                } else { // full
                    $svg .= "<circle cx=\"{$x}\" cy=\"{$cy}\" r=\"{$moonR}\" fill=\"{$goldHi}\" stroke=\"{$goldDeep}\" stroke-width=\"0.6\" />";
                }
            }
            $svg .= '</svg>';
            return "<div style=\"text-align: center;\">{$svg}</div>";
        } elseif ($type === 'hexagram') {
            // Star of David — two triangles
            $svg = "<svg width=\"{$renderW}mm\" height=\"{$renderH}mm\" viewBox=\"0 0 {$width} {$height}\" xmlns=\"http://www.w3.org/2000/svg\">";
            $r = $size * 0.32;
            $svg .= "<circle cx=\"{$cx}\" cy=\"{$cy}\" r=\"" . ($size * 0.45) . "\" fill=\"none\" stroke=\"{$goldDeep}\" stroke-width=\"0.4\" />";
            // Upward triangle
            $pts_up = implode(',', [
                $cx, $cy + $r,
                $cx - $r * 0.866, $cy - $r * 0.5,
                $cx + $r * 0.866, $cy - $r * 0.5
            ]);
            $svg .= "<polygon points=\"{$pts_up}\" fill=\"none\" stroke=\"{$gold}\" stroke-width=\"1.2\" />";
            // Downward triangle
            $pts_dn = implode(',', [
                $cx, $cy - $r,
                $cx - $r * 0.866, $cy + $r * 0.5,
                $cx + $r * 0.866, $cy + $r * 0.5
            ]);
            $svg .= "<polygon points=\"{$pts_dn}\" fill=\"none\" stroke=\"{$gold}\" stroke-width=\"1.2\" />";
            $svg .= "<circle cx=\"{$cx}\" cy=\"{$cy}\" r=\"3\" fill=\"{$goldDeep}\" />";
            $svg .= '</svg>';
            return "<div style=\"text-align: center;\">{$svg}</div>";
        } elseif ($type === 'star_12') {
            // 12-pointed star (24 alternating points)
            $svg = "<svg width=\"{$renderW}mm\" height=\"{$renderH}mm\" viewBox=\"0 0 {$width} {$height}\" xmlns=\"http://www.w3.org/2000/svg\">";
            $svg .= "<circle cx=\"{$cx}\" cy=\"{$cy}\" r=\"" . ($size * 0.45) . "\" fill=\"none\" stroke=\"{$goldDeep}\" stroke-width=\"0.3\" />";
            $svg .= "<circle cx=\"{$cx}\" cy=\"{$cy}\" r=\"" . ($size * 0.36) . "\" fill=\"none\" stroke=\"{$goldDeep}\" stroke-width=\"0.3\" />";
            $ro = $size * 0.32;
            $ri = $size * 0.13;
            $pts = [];
            for ($i = 0; $i < 24; $i++) {
                $angle = deg2rad($i * 15 - 90);
                $r = ($i % 2 == 0) ? $ro : $ri;
                $pts[] = $cx + $r * cos($angle);
                $pts[] = $cy + $r * sin($angle);
            }
            $pointStr = implode(',', $pts);
            $svg .= "<polygon points=\"{$pointStr}\" fill=\"{$goldHi}\" stroke=\"{$gold}\" stroke-width=\"0.8\" />";
            $svg .= "<circle cx=\"{$cx}\" cy=\"{$cy}\" r=\"3\" fill=\"{$goldDeep}\" />";
            $svg .= '</svg>';
            return "<div style=\"text-align: center;\">{$svg}</div>";
        }

        return '';
    }

    /**
     * Numerology radar chart — pentagon with 5 numbers.
     */
    private function numerologyRadarSvg(): string
    {
        $p = self::PALETTE;
        $gold = $p['GOLD'];
        $goldDeep = $p['GOLD_DEEP'];
        $navy = $p['NAVY'];

        $u = $this->user;
        $lp = (int)$u['lp'];
        $dn = (int)$u['dn'];
        $bd = (int)$u['bd'];
        $su = (int)$u['soul_urge'];
        $per = (int)$u['personality'];

        $width = 240;
        $height = 240;
        $cx = $width / 2;
        $cy = $height / 2;
        $r = 70;

        $svg = "<svg width=\"240pt\" height=\"240pt\" viewBox=\"0 0 {$width} {$height}\" xmlns=\"http://www.w3.org/2000/svg\">";
        $svg .= "<circle cx=\"{$cx}\" cy=\"{$cy}\" r=\"{$r}\" fill=\"none\" stroke=\"{$gold}\" stroke-width=\"0.5\" />";

        $nums = [$lp, $dn, $bd, $su, $per];
        $labels = ['LP', 'DN', 'BD', 'SU', 'Per'];

        for ($i = 0; $i < 5; $i++) {
            $angle = ($i * 72) - 90;
            $rad = deg2rad($angle);
            $x = $cx + 65 * cos($rad);
            $y = $cy + 65 * sin($rad);
            $svg .= "<circle cx=\"{$x}\" cy=\"{$y}\" r=\"4\" fill=\"{$gold}\" />";
            $svg .= "<text x=\"{$x}\" y=\"" . ($y + 12) . "\" text-anchor=\"middle\" font-size=\"14\" font-style=\"italic\" fill=\"{$goldDeep}\">{$nums[$i]}</text>";
        }

        $svg .= "<text x=\"{$cx}\" y=\"" . ($cy + 4) . "\" text-anchor=\"middle\" font-size=\"9\" fill=\"{$goldDeep}\">Five Numbers</text>";
        $svg .= '</svg>';

        return "<div style=\"text-align: center; margin: 5mm 0;\">{$svg}</div>";
    }

    /**
     * Compatibility bar chart — 7 life paths.
     */
    private function compatibilityBarSvg(): string
    {
        $p = self::PALETTE;
        $gold = $p['GOLD'];
        $goldHi = $p['GOLD_HI'];
        $navy = $p['NAVY'];
        $ink = $p['INK'];

        $width = 280;
        $height = 200;

        $svg = "<svg width=\"280pt\" height=\"200pt\" viewBox=\"0 0 {$width} {$height}\" xmlns=\"http://www.w3.org/2000/svg\">";
        $svg .= "<text x=\"20\" y=\"15\" font-size=\"10\" font-weight=\"bold\" fill=\"{$navy}\">Compatibility Strengths</text>";

        $paths = ['5', '9', '11', '3', '8', '2', '4'];
        $barHeight = 18;
        $yStart = $height - 40;
        $lengths = [9, 9, 9, 6, 6, 4, 3];
        $colors = [$goldHi, $goldHi, $goldHi, $gold, $gold, '#d6bd86', '#e8dcc8'];

        for ($i = 0; $i < count($paths); $i++) {
            $y = $yStart - ($i * 22);
            $barLen = $lengths[$i] * ($width - 100) / 9;
            $color = $colors[$i];

            $svg .= "<rect x=\"50\" y=\"" . ($y - $barHeight / 2) . "\" width=\"{$barLen}\" height=\"{$barHeight}\" fill=\"{$color}\" />";
            $svg .= "<text x=\"20\" y=\"" . ($y + 2) . "\" font-size=\"8\" fill=\"{$ink}\">Path {$paths[$i]}</text>";
        }

        $svg .= '</svg>';
        return "<div style=\"text-align: center; margin: 5mm 0;\">{$svg}</div>";
    }

    /**
     * Life timeline visual — horizontal timeline with age markers.
     */
    private function lifeTimelineSvg(): string
    {
        $p = self::PALETTE;
        $gold = $p['GOLD'];
        $goldDeep = $p['GOLD_DEEP'];
        $goldHi = $p['GOLD_HI'];
        $mute = $p['MUTE'];

        $width = 280;
        $height = 200;
        $axY = $height / 2;
        $xStart = 30;
        $xEnd = $width - 30;

        $svg = "<svg width=\"280pt\" height=\"200pt\" viewBox=\"0 0 {$width} {$height}\" xmlns=\"http://www.w3.org/2000/svg\">";
        $svg .= "<line x1=\"{$xStart}\" y1=\"{$axY}\" x2=\"{$xEnd}\" y2=\"{$axY}\" stroke=\"{$gold}\" stroke-width=\"0.8\" />";

        // Age markers
        for ($age = 18; $age <= 60; $age += 5) {
            $ratio = ($age - 18) / 42;
            $x = $xStart + $ratio * ($xEnd - $xStart);
            $svg .= "<line x1=\"{$x}\" y1=\"" . ($axY - 3) . "\" x2=\"{$x}\" y2=\"" . ($axY + 3) . "\" stroke=\"{$gold}\" stroke-width=\"0.5\" />";
            $svg .= "<text x=\"{$x}\" y=\"" . ($axY - 12) . "\" text-anchor=\"middle\" font-size=\"7\" fill=\"{$mute}\">{$age}</text>";
        }

        // Milestone markers
        $milestones = [21, 28, 33, 42, 56];
        $colors = [$goldDeep, $goldDeep, $goldHi, $goldDeep, $goldHi];

        foreach ($milestones as $idx => $age) {
            $ratio = ($age - 18) / 42;
            $x = $xStart + $ratio * ($xEnd - $xStart);
            $color = $colors[$idx];
            $svg .= "<circle cx=\"{$x}\" cy=\"" . ($axY + 15) . "\" r=\"3\" fill=\"{$color}\" />";
        }

        $svg .= '</svg>';
        return "<div style=\"text-align: center; margin: 5mm 0;\">{$svg}</div>";
    }

    /**
     * 90-day Gantt chart — three colored bars (career, money, protect).
     */
    private function gantt90DaySvg(): string
    {
        $p = self::PALETTE;
        $goldHi = $p['GOLD_HI'];
        $gold = $p['GOLD'];
        $mute = $p['MUTE'];
        $ink = $p['INK'];

        $width = 280;
        $height = 160;
        $xStart = 30;
        $xEnd = $width - 30;
        $yBase = $height - 40;

        $svg = "<svg width=\"280pt\" height=\"160pt\" viewBox=\"0 0 {$width} {$height}\" xmlns=\"http://www.w3.org/2000/svg\">";
        $svg .= "<line x1=\"{$xStart}\" y1=\"{$yBase}\" x2=\"{$xEnd}\" y2=\"{$yBase}\" stroke=\"{$mute}\" stroke-width=\"0.4\" />";

        // Day labels
        for ($day = 0; $day <= 90; $day += 15) {
            $ratio = $day / 90.0;
            $x = $xStart + $ratio * ($xEnd - $xStart);
            $svg .= "<text x=\"{$x}\" y=\"" . ($yBase - 12) . "\" text-anchor=\"middle\" font-size=\"7\" fill=\"{$mute}\">d{$day}</text>";
        }

        // Three windows
        $windows = [
            [11, 34, $goldHi, 'Career'],
            [36, 54, $gold, 'Money'],
            [62, 73, '#f5e6d3', 'Protect'],
        ];

        foreach ($windows as $idx => $win) {
            [$start, $end, $color, $label] = $win;
            $y = $yBase - 30 - ($idx * 25);
            $x1 = $xStart + ($start / 90.0) * ($xEnd - $xStart);
            $x2 = $xStart + ($end / 90.0) * ($xEnd - $xStart);
            $barWidth = $x2 - $x1;

            $svg .= "<rect x=\"{$x1}\" y=\"" . ($y - 8) . "\" width=\"{$barWidth}\" height=\"14\" fill=\"{$color}\" stroke=\"{$color}\" stroke-width=\"0.5\" />";
            $svg .= "<text x=\"" . ($x1 - 20) . "\" y=\"" . ($y - 2) . "\" font-size=\"8\" font-weight=\"bold\" fill=\"{$ink}\">{$label}</text>";
        }

        $svg .= '</svg>';
        return "<div style=\"text-align: center; margin: 5mm 0;\">{$svg}</div>";
    }

    /**
     * Chakra balance radar — 7-pointed radial chart.
     */
    private function chakraBalanceSvg(): string
    {
        $p = self::PALETTE;
        $goldDeep = $p['GOLD_DEEP'];

        $width = 240;
        $height = 240;
        $cx = $width / 2;
        $cy = $height / 2;
        $radius = 80;

        $svg = "<svg width=\"240pt\" height=\"240pt\" viewBox=\"0 0 {$width} {$height}\" xmlns=\"http://www.w3.org/2000/svg\">";

        // Map chakra states to colors
        $colors = [
            'BALANCED'     => '#4bcab0',
            'UNDER-ACTIVE' => '#d48a7f',
            'OVER-ACTIVE'  => '#c94a3f',
        ];

        for ($i = 0; $i < 7; $i++) {
            $angle = ($i * 360 / 7) - 90;
            $rad = deg2rad($angle);
            $x = $cx + $radius * cos($rad);
            $y = $cy + $radius * sin($rad);

            // Get chakra state from CHAKRAS constant
            $chakra = self::CHAKRAS[$i] ?? ['state' => 'BALANCED'];
            $state = $chakra['state'];
            $color = $colors[$state] ?? $colors['BALANCED'];

            $svg .= "<circle cx=\"{$x}\" cy=\"{$y}\" r=\"8\" fill=\"{$color}\" />";
        }

        $svg .= "<text x=\"{$cx}\" y=\"" . ($cy + 4) . "\" text-anchor=\"middle\" font-size=\"9\" fill=\"{$goldDeep}\">Chakras</text>";
        $svg .= '</svg>';

        return "<div style=\"text-align: center; margin: 5mm 0;\">{$svg}</div>";
    }

    /**
     * Accent line SVG — thin horizontal gold line.
     */
    private function accentLineSvg(int $width, string $color, float $thickness): string
    {
        $fullW = 600;
        $xStart = ($fullW - $width) / 2;
        $xEnd   = $xStart + $width;

        return <<<SVG
<svg width="600" height="4" viewBox="0 0 {$fullW} 4" xmlns="http://www.w3.org/2000/svg">
  <line x1="{$xStart}" y1="2" x2="{$xEnd}" y2="2" stroke="{$color}" stroke-width="{$thickness}" />
</svg>
SVG;
    }

    /**
     * Star scatter SVG — decorative line of small dots.
     */
    private function starScatterSvg(int $count): string
    {
        $p = self::PALETTE;
        $gold = $p['GOLD'];
        $goldDeep = $p['GOLD_DEEP'];

        $width = 600;
        $height = 36;

        $svg = "<svg width=\"600\" height=\"36\" viewBox=\"0 0 {$width} {$height}\" xmlns=\"http://www.w3.org/2000/svg\">";

        for ($i = 0; $i < $count; $i++) {
            $t = ($i + 1) / ($count + 1);
            $x = $width * $t;
            $y = $height / 2 + (($i % 2 == 0) ? 4 : -4);
            $mid = intdiv($count, 2);
            $r = ($i == ($mid - 1) || $i == $mid || $i == ($mid + 1)) ? 1.4 : 0.9;
            $fill = ($r > 1) ? $goldDeep : $gold;
            $svg .= "<circle cx=\"{$x}\" cy=\"{$y}\" r=\"{$r}\" fill=\"{$fill}\" />";
        }

        $svg .= '</svg>';
        return $svg;
    }

    /**
     * Update chakraColumnSvg to use SVG triangles/circles instead of Unicode.
     * Replace the state indicator with SVG polygons for OVER-ACTIVE / UNDER-ACTIVE
     * and circles for BALANCED.
     */
    private function chakraStateIndicatorSvg(string $state): string
    {
        $colors = [
            'BALANCED'     => '#4bcab0',
            'UNDER-ACTIVE' => '#d48a7f',
            'OVER-ACTIVE'  => '#c94a3f',
        ];
        $color = $colors[$state] ?? $colors['BALANCED'];

        if ($state === 'OVER-ACTIVE') {
            // Upward triangle
            return <<<SVG
<svg width="20pt" height="20pt" viewBox="0 0 20 20" xmlns="http://www.w3.org/2000/svg">
  <polygon points="10,2 18,18 2,18" fill="{$color}" />
</svg>
SVG;
        } elseif ($state === 'UNDER-ACTIVE') {
            // Downward triangle
            return <<<SVG
<svg width="20pt" height="20pt" viewBox="0 0 20 20" xmlns="http://www.w3.org/2000/svg">
  <polygon points="2,2 18,2 10,18" fill="{$color}" />
</svg>
SVG;
        } else {
            // Circle for BALANCED
            return <<<SVG
<svg width="20pt" height="20pt" viewBox="0 0 20 20" xmlns="http://www.w3.org/2000/svg">
  <circle cx="10" cy="10" r="8" fill="{$color}" />
</svg>
SVG;
        }
    }
}
