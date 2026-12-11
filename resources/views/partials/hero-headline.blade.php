{{-- The hero headline, styled exactly like the home page hero: white serif, two lines (split at the first comma, otherwise halfway through the words),
     a soft text shadow and the orange brush underline under the second line. Include with: title (the *accent* markers are ignored unless accents = true, which shows those words in the italic accent colour).
     Optional, both shrink the font when the words are too long for the column (--fit is roughly the longest line's width in em):
     oneLine  = from sm up the whole headline stays on ONE line (on phones it may wrap); with everyWidth, on phones too;
     twoLines = exactly the two lines at every screen size, neither of them ever wrapping again. --}}
@php
    $marked = \App\Support\Heading::titleCase(trim(preg_replace('/\s+/u', ' ', (string) $title)));
    // Which characters of the plain headline sit between a pair of asterisks.
    $headline = '';
    $accented = [];
    $parts = explode('*', $marked);
    foreach ($parts as $i => $part) {
        $on = ! empty($accents) && $i % 2 === 1 && $i < count($parts) - 1;
        $headline .= $part;
        $accented = array_merge($accented, array_fill(0, mb_strlen($part), $on));
    }
    $headline = trim($headline);
    $single = ! empty($oneLine);
    $double = ! $single && ! empty($twoLines);
    [$hl1, $hl2] = str_contains($headline, ',') ? array_map('trim', explode(',', $headline, 2)) : [$headline, null];
    if ($hl2 === null) { $w = explode(' ', $headline); $half = (int) ceil(count($w) / 2); $hl1 = implode(' ', array_slice($w, 0, $half)); $hl2 = implode(' ', array_slice($w, $half)); } else { $hl1 .= ','; }
    if ($single) { [$hl1, $hl2] = ['', $headline]; }
    if ($double && ! str_contains($headline, ',')) {
        // Break where the two lines come out most even (shortest longest line), so the text can stay large
        $w = explode(' ', $headline);
        $best = null;
        for ($i = 1; $i < count($w); $i++) {
            $pair = [implode(' ', array_slice($w, 0, $i)), implode(' ', array_slice($w, $i))];
            $longest = max(mb_strlen($pair[0]), mb_strlen($pair[1]));
            if ($best === null || $longest < $best) { $best = $longest; [$hl1, $hl2] = $pair; }
        }
    }
    $fit = round(max(1, mb_strlen($hl1), mb_strlen($hl2)) * (empty($everyWidth) ? 0.52 : 0.57), 2);
    $size = match (true) {
        $single && empty($everyWidth) => 'text-[2.65rem] text-balance sm:whitespace-nowrap sm:text-[length:min(4.25rem,calc(100cqw/var(--fit)))]',
        $single || $double => 'whitespace-nowrap text-[length:min(2.65rem,calc(100cqw/var(--fit)))] sm:text-[length:min(3.75rem,calc(100cqw/var(--fit)))] lg:text-[length:min(4.25rem,calc(100cqw/var(--fit)))]',
        default => 'text-[2.65rem] sm:text-6xl lg:text-[4.25rem]',
    };
    $fitted = $single || $double;
    // A line of the headline as safe HTML. $from is where it starts in the plain headline.
    $paint = function (string $line, int $from) use ($accented) {
        $runs = [];
        foreach (mb_str_split($line) as $i => $char) {
            $on = $accented[$from + $i] ?? false;
            if ($runs && $runs[count($runs) - 1][0] === $on) {
                $runs[count($runs) - 1][1] .= $char;
            } else {
                $runs[] = [$on, $char];
            }
        }

        return new \Illuminate\Support\HtmlString(implode('', array_map(fn ($r) => $r[0] ? '<em class="heading-accent">'.e($r[1]).'</em>' : e($r[1]), $runs)));
    };
@endphp
@if($fitted)<div class="@container">@endif
<h1 class="on-dark hero-rise mt-6 [text-shadow:0_2px_4px_rgb(0_0_0/0.45),0_4px_24px_rgb(0_0_0/0.5)] font-serif font-medium leading-[1.05] !text-white {{ $size }}"@if($fitted) style="--fit: {{ $fit }}"@endif>
    {{ $paint($hl1, 0) }}@if($hl2 !== '') @if($hl1 !== '')<br>@endif<span class="relative inline-block text-white">{{ $paint($hl2, mb_strlen($headline) - mb_strlen($hl2)) }}
        <svg viewBox="0 0 300 14" preserveAspectRatio="none" class="pointer-events-none absolute left-0 top-full -mt-1 h-3 w-full text-amber max-sm:left-1/2 max-sm:w-[72%] max-sm:-translate-x-1/2 sm:h-3.5 lg:-mt-0.5 lg:h-4" fill="currentColor" aria-hidden="true"><path d="M1 6.5C70 3 190 1 299 1.4 193 4.6 78 10.6 1 13Z"/></svg>
    </span>@endif
</h1>
@if($fitted)</div>@endif
