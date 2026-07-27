{{-- Point chart shared by the sprint tabs. Expects $days and $series;
     geometry ($chartX, $chartY, $chartLeft, …) is inherited from the parent view. --}}
<div class="bg-white border border-gray-200 rounded-lg p-5">
    <svg viewBox="0 0 760 260" class="w-full">
        <style>
            .chart-marker { opacity: 0; }
            .chart-day:hover .chart-marker { opacity: 1; }
        </style>

        {{-- horizontal gridlines + y labels --}}
        @foreach ([0, 15, 30, 45, 60] as $value)
            <line x1="{{ $chartLeft }}" y1="{{ $chartY($value) }}" x2="{{ $chartRight }}" y2="{{ $chartY($value) }}"
                  stroke="#e2e8f0" stroke-dasharray="4,4" />
            <text x="{{ $chartLeft - 12 }}" y="{{ $chartY($value) + 4 }}" font-size="11" fill="#94a3b8" text-anchor="end">{{ $value }}</text>
        @endforeach

        {{-- vertical gridlines + day labels --}}
        @foreach ($days as $i => $day)
            <line x1="{{ $chartX($i) }}" y1="{{ $chartTop }}" x2="{{ $chartX($i) }}" y2="{{ $chartBottom }}"
                  stroke="#f1f5f9" stroke-dasharray="4,4" />
            <text x="{{ $chartX($i) }}" y="{{ $chartBottom + 22 }}" font-size="11" fill="#94a3b8" text-anchor="middle">{{ $day }}</text>
        @endforeach

        <line x1="{{ $chartLeft }}" y1="{{ $chartBottom }}" x2="{{ $chartRight }}" y2="{{ $chartBottom }}" stroke="#cbd5e1" />
        <line x1="{{ $chartLeft }}" y1="{{ $chartTop }}" x2="{{ $chartLeft }}" y2="{{ $chartBottom }}" stroke="#cbd5e1" />

        {{-- points only, no connecting lines --}}
        @foreach ($series as $line)
            @foreach ($line['values'] as $i => $value)
                <circle cx="{{ $chartX($i) }}" cy="{{ $chartY($value) }}" r="3.5" fill="{{ $line['color'] }}" />
            @endforeach
        @endforeach

        {{-- one hover band per day, revealing its marker line and tooltip --}}
        @foreach ($days as $i => $day)
            @php
                $boxX = $i > $lastDay - 4 ? $chartX($i) - 154 : $chartX($i) + 14;
                $boxHeight = 36 + count($series) * 25;
            @endphp
            <g class="chart-day">
                <rect x="{{ $chartX($i) - $chartStep / 2 }}" y="{{ $chartTop }}"
                      width="{{ $chartStep }}" height="{{ $chartBottom - $chartTop }}" fill="transparent" />

                <g class="chart-marker">
                    <line x1="{{ $chartX($i) }}" y1="{{ $chartTop }}" x2="{{ $chartX($i) }}" y2="{{ $chartBottom }}" stroke="#94a3b8" />

                    @foreach ($series as $line)
                        <circle cx="{{ $chartX($i) }}" cy="{{ $chartY($line['values'][$i]) }}" r="4.5" fill="{{ $line['color'] }}" />
                    @endforeach

                    <rect x="{{ $boxX }}" y="70" width="150" height="{{ $boxHeight }}" rx="4" fill="white" stroke="#e2e8f0" />
                    <text x="{{ $boxX + 14 }}" y="94" font-size="13" fill="#0f172a">{{ $day }}</text>
                    @foreach ($series as $j => $line)
                        <text x="{{ $boxX + 14 }}" y="{{ 94 + ($j + 1) * 25 }}" font-size="13" fill="#0f172a">
                            {{ $line['label'] }} : {{ $line['values'][$i] }}
                        </text>
                    @endforeach
                </g>
            </g>
        @endforeach
    </svg>

    <div class="flex items-center justify-center gap-8 text-sm text-gray-500 mt-4">
        @foreach ($series as $line)
            <span class="flex items-center gap-2">
                <span class="inline-block w-2 h-2 rounded-full" style="background: {{ $line['color'] }}"></span>
                {{ $line['label'] }}
            </span>
        @endforeach
    </div>
</div>