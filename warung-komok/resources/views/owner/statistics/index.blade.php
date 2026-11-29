@php
    $days = $stats['days'];
    $period = $stats['period'];
    $count = count($days);

    // Chart 1 geometry: Order volume bar chart (unit: pesanan)
    $barLeft = 44;
    $barRight = 16;
    $barTop = 18;
    $barBaseY = 222;
    $barPlotW = 720 - $barLeft - $barRight;
    $barPlotH = $barBaseY - $barTop;
    $orderAxisMax = max(4, (int) ceil($stats['peak_orders'] / 4) * 4);
    $slotW = $barPlotW / max(1, $count);
    $barW = $count <= 7 ? min(44.0, $slotW * 0.5) : max(8.0, $slotW * 0.58);

    // Chart 2 geometry: Completed product revenue line chart (unit: Rupiah)
    $revLeft = 76;
    $revRight = 20;
    $revTop = 18;
    $revBaseY = 222;
    $revPlotW = 720 - $revLeft - $revRight;
    $revPlotH = $revBaseY - $revTop;

    if ($stats['peak_revenue'] <= 0) {
        $revAxisMax = 100000;
    } else {
        $rawStep = $stats['peak_revenue'] / 4;
        $magnitude = 10 ** max(0, (int) floor(log10($rawStep)));
        $norm = $rawStep / $magnitude;
        $niceMult = match (true) {
            $norm <= 1 => 1,
            $norm <= 2 => 2,
            $norm <= 2.5 => 2.5,
            $norm <= 5 => 5,
            default => 10,
        };
        $revAxisMax = max(1, (int) ceil($niceMult * $magnitude)) * 4;
    }

    $formatAxisRp = static function (int $value): string {
        if ($value === 0) {
            return 'Rp0';
        }
        if ($value >= 1_000_000) {
            return 'Rp'.rtrim(rtrim(number_format($value / 1_000_000, 1, ',', '.'), '0'), ',').' jt';
        }
        if ($value >= 1_000) {
            return 'Rp'.rtrim(rtrim(number_format($value / 1_000, 1, ',', '.'), '0'), ',').' rb';
        }

        return 'Rp'.number_format($value, 0, ',', '.');
    };

    $stepX = $count > 1 ? $revPlotW / ($count - 1) : 0.0;
    $linePoints = [];
    foreach ($days as $index => $day) {
        $px = $count > 1 ? $revLeft + ($index * $stepX) : $revLeft + ($revPlotW / 2);
        $py = $revBaseY - (($day['revenue'] / $revAxisMax) * $revPlotH);
        $linePoints[] = [
            'x' => round($px, 2),
            'y' => round($py, 2),
            'day' => $day,
        ];
    }

    $polylineAttr = implode(' ', array_map(static fn (array $pt): string => $pt['x'].','.$pt['y'], $linePoints));
    $firstX = $linePoints[0]['x'] ?? $revLeft;
    $lastX = $linePoints[array_key_last($linePoints)]['x'] ?? ($revLeft + $revPlotW);
    $areaAttr = $firstX.','.$revBaseY.' '.$polylineAttr.' '.$lastX.','.$revBaseY;

    $shouldShowXLabel = static fn (int $index): bool => $count <= 7
        || $index === 0
        || $index === $count - 1
        || ($index % 5 === 0 && $index <= $count - 4);
@endphp

<x-layouts.workspace title="Statistik penjualan">
    <x-page-header
        title="Statistik penjualan"
        description="Rekap harian jumlah pesanan dan omzet produk selesai dalam {{ $stats['timezone_label'] }} untuk periode {{ $stats['range_label'] }}."
    >
        <x-slot:actions>
            <nav aria-label="Pilih periode statistik" class="inline-flex rounded-xl border border-line bg-paper p-1">
                @foreach([7 => '7 hari', 30 => '30 hari'] as $option => $label)
                    <a
                        href="{{ route('owner.statistics.index', ['period' => $option]) }}"
                        @class([
                            'inline-flex min-h-10 items-center rounded-lg px-3.5 text-sm font-semibold transition-colors',
                            'bg-white text-ink shadow-xs' => $period === $option,
                            'text-muted hover:text-ink' => $period !== $option,
                        ])
                        @if($period === $option) aria-current="page" @endif
                    >{{ $label }}</a>
                @endforeach
            </nav>
        </x-slot:actions>
    </x-page-header>

    @if($errors->has('period'))
        <x-alert :error="true" :title="$errors->first('period')" class="mb-6" />
    @endif

    @if($stats['total_orders'] === 0 && $stats['total_revenue'] === 0)
        <p role="status" class="mb-6 rounded-xl border border-line bg-surface px-4 py-3 text-sm leading-6 text-muted">
            Belum ada transaksi tercatat dalam {{ $period }} hari terakhir. Hari tanpa transaksi tetap ditampilkan bernilai nol.
        </p>
    @endif

    <div class="grid max-w-5xl gap-6">
        <section aria-labelledby="orders-chart-heading" class="rounded-xl border border-line bg-white p-4 sm:p-6">
            <div class="flex flex-wrap items-baseline justify-between gap-4 border-b border-line pb-4">
                <div class="min-w-0">
                    <h2 id="orders-chart-heading" class="text-xl font-bold tracking-[-.04em] text-ink">Jumlah pesanan dibuat</h2>
                    <p class="mt-1 text-sm text-muted">Semua status pesanan berdasarkan tanggal dibuat ({{ $stats['timezone_label'] }}).</p>
                </div>
                <div class="text-left sm:text-right">
                    <p class="text-2xl font-bold tracking-[-.04em] text-ink tabular-nums">{{ number_format($stats['total_orders'], 0, ',', '.') }} <span class="text-sm font-semibold text-muted">pesanan</span></p>
                    <p class="text-xs text-muted">Total {{ $period }} hari &middot; Satuan: jumlah pesanan</p>
                </div>
            </div>

            <figure class="mt-4">
                <svg viewBox="0 0 720 260" class="h-auto w-full select-none" role="img" aria-label="Chart batang jumlah pesanan dibuat harian selama {{ $period }} hari terakhir">
                    @for($tick = 0; $tick <= 4; $tick++)
                        @php
                            $val = (int) (($orderAxisMax / 4) * $tick);
                            $y = round($barBaseY - (($val / $orderAxisMax) * $barPlotH), 2);
                        @endphp
                        <line
                            x1="{{ $barLeft }}"
                            y1="{{ $y }}"
                            x2="{{ 720 - $barRight }}"
                            y2="{{ $y }}"
                            stroke="#e6dfe0"
                            stroke-width="1"
                            @if($tick > 0) stroke-dasharray="3 3" @endif
                        />
                        <text x="{{ $barLeft - 8 }}" y="{{ $y + 4 }}" text-anchor="end" fill="#625a5d" font-size="11" class="tabular-nums">{{ number_format($val, 0, ',', '.') }}</text>
                    @endfor

                    @foreach($days as $index => $day)
                        @php
                            $x = round($barLeft + ($index * $slotW) + (($slotW - $barW) / 2), 2);
                            $cx = round($barLeft + (($index + 0.5) * $slotW), 2);
                            $barH = $day['orders_count'] > 0 ? round(max(4.0, ($day['orders_count'] / $orderAxisMax) * $barPlotH), 2) : 0.0;
                            $y = round($barBaseY - $barH, 2);
                        @endphp
                        <g>
                            <title>{{ $day['full_label'] }}: {{ number_format($day['orders_count'], 0, ',', '.') }} pesanan</title>
                            @if($day['orders_count'] > 0)
                                <rect x="{{ $x }}" y="{{ $y }}" width="{{ round($barW, 2) }}" height="{{ $barH }}" rx="{{ $count <= 7 ? 4 : 2 }}" fill="#b4162b" />
                                @if($count <= 7)
                                    <text x="{{ $cx }}" y="{{ max(12, $y - 6) }}" text-anchor="middle" fill="#242023" font-size="11" font-weight="600" class="tabular-nums">{{ number_format($day['orders_count'], 0, ',', '.') }}</text>
                                @endif
                            @else
                                <line x1="{{ $x }}" y1="{{ $barBaseY }}" x2="{{ round($x + $barW, 2) }}" y2="{{ $barBaseY }}" stroke="#91868b" stroke-width="2" />
                            @endif

                            @if($shouldShowXLabel($index))
                                <text x="{{ $cx }}" y="{{ $barBaseY + 20 }}" text-anchor="middle" fill="#625a5d" font-size="11" class="tabular-nums">{{ $day['short_label'] }}</text>
                            @endif
                        </g>
                    @endforeach
                </svg>
                <figcaption class="sr-only">Grafik batang jumlah pesanan harian dari {{ $stats['range_label'] }} dengan total {{ $stats['total_orders'] }} pesanan.</figcaption>
            </figure>
        </section>

        <section aria-labelledby="revenue-chart-heading" class="rounded-xl border border-line bg-white p-4 sm:p-6">
            <div class="flex flex-wrap items-baseline justify-between gap-4 border-b border-line pb-4">
                <div class="min-w-0">
                    <h2 id="revenue-chart-heading" class="text-xl font-bold tracking-[-.04em] text-ink">Omzet produk pesanan selesai</h2>
                    <p class="mt-1 text-sm text-muted">Hanya pesanan berstatus selesai berdasarkan tanggal selesai, tanpa ongkos kirim ({{ $stats['timezone_label'] }}).</p>
                </div>
                <div class="text-left sm:text-right">
                    <p class="text-2xl font-bold tracking-[-.04em] text-ink tabular-nums">Rp{{ number_format($stats['total_revenue'], 0, ',', '.') }}</p>
                    <p class="text-xs text-muted">Total {{ $period }} hari &middot; Satuan: Rupiah (Rp)</p>
                </div>
            </div>

            <figure class="mt-4">
                <svg viewBox="0 0 720 260" class="h-auto w-full select-none" role="img" aria-label="Chart garis omzet produk harian dari pesanan selesai selama {{ $period }} hari terakhir">
                    @for($tick = 0; $tick <= 4; $tick++)
                        @php
                            $val = (int) (($revAxisMax / 4) * $tick);
                            $y = round($revBaseY - (($val / $revAxisMax) * $revPlotH), 2);
                        @endphp
                        <line
                            x1="{{ $revLeft }}"
                            y1="{{ $y }}"
                            x2="{{ 720 - $revRight }}"
                            y2="{{ $y }}"
                            stroke="#e6dfe0"
                            stroke-width="1"
                            @if($tick > 0) stroke-dasharray="3 3" @endif
                        />
                        <text x="{{ $revLeft - 8 }}" y="{{ $y + 4 }}" text-anchor="end" fill="#625a5d" font-size="11" class="tabular-nums">{{ $formatAxisRp($val) }}</text>
                    @endfor

                    @if($count > 1)
                        <polygon points="{{ $areaAttr }}" fill="#1f6f54" fill-opacity="0.08" />
                        <polyline points="{{ $polylineAttr }}" fill="none" stroke="#1f6f54" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" />
                    @endif

                    @foreach($linePoints as $index => $point)
                        @php $day = $point['day']; @endphp
                        <g>
                            <title>{{ $day['full_label'] }}: Rp{{ number_format($day['revenue'], 0, ',', '.') }}</title>
                            <circle
                                cx="{{ $point['x'] }}"
                                cy="{{ $point['y'] }}"
                                r="{{ $count <= 7 ? 4.5 : 3 }}"
                                fill="{{ $day['revenue'] > 0 ? '#1f6f54' : '#ffffff' }}"
                                stroke="{{ $day['revenue'] > 0 ? '#ffffff' : '#91868b' }}"
                                stroke-width="1.75"
                            />
                            @if($shouldShowXLabel($index))
                                <text x="{{ $point['x'] }}" y="{{ $revBaseY + 20 }}" text-anchor="middle" fill="#625a5d" font-size="11" class="tabular-nums">{{ $day['short_label'] }}</text>
                            @endif
                        </g>
                    @endforeach
                </svg>
                <figcaption class="sr-only">Grafik garis omzet produk harian pesanan selesai dari {{ $stats['range_label'] }} dengan total Rp{{ number_format($stats['total_revenue'], 0, ',', '.') }}.</figcaption>
            </figure>
        </section>

        <section aria-labelledby="daily-breakdown-heading" class="rounded-xl border border-line bg-white p-4 sm:p-6">
            <div class="mb-4 flex flex-wrap items-baseline justify-between gap-2">
                <h2 id="daily-breakdown-heading" class="text-xl font-bold tracking-[-.04em] text-ink">Rincian harian</h2>
                <p class="text-xs text-muted">{{ $period }} hari kalender ({{ $stats['timezone_label'] }})</p>
            </div>

            <div class="hidden sm:block">
                <x-table caption="Rincian harian jumlah pesanan dan omzet produk">
                    <x-slot:head>
                        <th scope="col" class="px-4 py-3 font-medium">Tanggal (WIB)</th>
                        <th scope="col" class="px-4 py-3 text-right font-medium">Pesanan dibuat</th>
                        <th scope="col" class="px-4 py-3 text-right font-medium">Omzet produk selesai</th>
                    </x-slot:head>
                    @foreach(array_reverse($days) as $day)
                        <tr>
                            <td class="whitespace-nowrap">
                                <span class="font-medium text-ink">{{ $day['full_label'] }}</span>
                                @if($day['date'] === $stats['end_date'])
                                    <span class="ml-2 inline-flex rounded-md bg-paper px-2 py-0.5 text-xs font-medium text-muted">Hari ini</span>
                                @endif
                            </td>
                            <td class="text-right whitespace-nowrap tabular-nums">{{ number_format($day['orders_count'], 0, ',', '.') }}</td>
                            <td class="text-right font-medium whitespace-nowrap tabular-nums">Rp{{ number_format($day['revenue'], 0, ',', '.') }}</td>
                        </tr>
                    @endforeach
                </x-table>
            </div>

            <ul class="divide-y divide-line border-t border-line sm:hidden" aria-label="Rincian harian jumlah pesanan dan omzet produk">
                @foreach(array_reverse($days) as $day)
                    <li class="flex items-center justify-between gap-4 py-3 text-sm">
                        <div class="min-w-0">
                            <p class="font-medium text-ink">{{ $day['full_label'] }}</p>
                            @if($day['date'] === $stats['end_date'])
                                <p class="text-xs text-muted">Hari ini</p>
                            @endif
                        </div>
                        <div class="text-right tabular-nums">
                            <p class="font-semibold text-ink">Rp{{ number_format($day['revenue'], 0, ',', '.') }}</p>
                            <p class="text-xs text-muted">{{ number_format($day['orders_count'], 0, ',', '.') }} pesanan</p>
                        </div>
                    </li>
                @endforeach
            </ul>
        </section>
    </div>
</x-layouts.workspace>
