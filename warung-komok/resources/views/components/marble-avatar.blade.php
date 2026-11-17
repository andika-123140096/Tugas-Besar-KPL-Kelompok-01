@props(['name'])
{{--
    Marble avatar adapted from https://github.com/boringdesigners/boring-avatars
    MIT License

    Copyright (c) 2021 boringdesigners

    Permission is hereby granted, free of charge, to any person obtaining a copy
    of this software and associated documentation files (the "Software"), to deal
    in the Software without restriction, including without limitation the rights
    to use, copy, modify, merge, publish, distribute, sublicense, and/or sell
    copies of the Software, and to permit persons to whom the Software is
    furnished to do so, subject to the following conditions:

    The above copyright notice and this permission notice shall be included in all
    copies or substantial portions of the Software.

    THE SOFTWARE IS PROVIDED "AS IS", WITHOUT WARRANTY OF ANY KIND, EXPRESS OR
    IMPLIED, INCLUDING BUT NOT LIMITED TO THE WARRANTIES OF MERCHANTABILITY,
    FITNESS FOR A PARTICULAR PURPOSE AND NONINFRINGEMENT. IN NO EVENT SHALL THE
    AUTHORS OR COPYRIGHT HOLDERS BE LIABLE FOR ANY CLAIM, DAMAGES OR OTHER
    LIABILITY, WHETHER IN AN ACTION OF CONTRACT, TORT OR OTHERWISE, ARISING FROM,
    OUT OF OR IN CONNECTION WITH THE SOFTWARE OR THE USE OR OTHER DEALINGS IN THE
    SOFTWARE.
--}}
@php
    $palette = ['#901123', '#e52945', '#ff9d91', '#fbe8e9', '#58243e'];
    $hash = 0;

    // Match JavaScript charCodeAt and signed 32-bit overflow, including names with surrogate pairs.
    foreach (unpack('n*', mb_convert_encoding($name, 'UTF-16BE', 'UTF-8')) as $codeUnit) {
        $hash = ($hash * 31 + $codeUnit) & 0xffffffff;
    }
    $seed = $hash >= 0x80000000 ? 0x100000000 - $hash : $hash;

    $signedUnit = static function (int $number, int $range, int $digitPlace): int {
        $digit = intdiv($number, $digitPlace) % 10;
        $unit = $number % $range;

        return $digit % 2 === 0 ? -$unit : $unit;
    };
    $scale = 1.2 + (($seed * 3) % 4) / 10;
    $transform = static function (int $number) use ($signedUnit, $scale): string {
        return sprintf(
            'translate(%d %d) rotate(%d 40 40) scale(%.1F)',
            $signedUnit($number, 8, 10),
            $signedUnit($number, 8, 100),
            $signedUnit($number, 360, 10),
            $scale,
        );
    };
    $filter = 'marble-'.Str::uuid();
@endphp
<svg aria-hidden="true" focusable="false" viewBox="0 0 80 80" width="36" height="36" class="isolate size-9 shrink-0 overflow-hidden rounded-full">
    <defs>
        <filter id="{{ $filter }}" filterUnits="userSpaceOnUse" color-interpolation-filters="sRGB">
            <feGaussianBlur stdDeviation="7" />
        </filter>
    </defs>
    <rect width="80" height="80" fill="{{ $palette[$seed % 5] }}" />
    <path fill="{{ $palette[($seed + 1) % 5] }}" filter="url(#{{ $filter }})" transform="{{ $transform($seed * 2) }}" d="M32.414 59.35L50.376 70.5H72.5v-71H33.728L26.5 13.381l19.057 27.08L32.414 59.35z" />
    <path fill="{{ $palette[($seed + 2) % 5] }}" filter="url(#{{ $filter }})" transform="{{ $transform($seed * 3) }}" class="mix-blend-overlay" d="M22.216 24L0 46.75l14.108 38.129L78 86l-3.081-59.276-22.378 4.005 12.972 20.186-23.35 27.395L22.215 24z" />
</svg>
