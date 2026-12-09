<!DOCTYPE html>
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <style>
        body { font-family: DejaVu Sans, sans-serif; color: #1a1a2e; font-size: 10px; margin: 34px 40px; }
        .brand { font-size: 22px; font-weight: bold; color: #0f9d58; }
        .brand span { color: #1a1a2e; }
        .tagline { font-size: 10px; color: #666; margin-top: 2px; }
        h2.section { background: #0f9d58; color: #fff; padding: 5px 9px; font-size: 12px; margin: 16px 0 6px; border-radius: 3px; }
        h3.network { font-size: 11px; margin: 10px 0 3px; color: #0f9d58; border-bottom: 1px solid #ddd; padding-bottom: 2px; }
        table { width: 100%; border-collapse: collapse; }
        th { text-align: left; font-size: 9px; color: #888; text-transform: uppercase; padding: 2px 6px; border-bottom: 1px solid #ddd; }
        td { padding: 3px 6px; border-bottom: 1px solid #f0f0f0; }
        td.price { text-align: right; font-weight: bold; white-space: nowrap; }
        tr:nth-child(even) td { background: #fafafa; }
        tr.social td { background: #f3e8ff !important; }
        .type { color: #555; font-size: 9px; }
        .social-badge { background: #7c3aed; color: #fff; font-size: 7px; font-weight: bold; padding: 1px 4px; border-radius: 3px; margin-left: 4px; text-transform: uppercase; }
        .social-label { color: #7c3aed; font-size: 8px; font-weight: bold; }
        .footer { position: fixed; bottom: -28px; left: 0; right: 0; font-size: 8px; color: #999; text-align: center; }
        .pagebreak { page-break-before: always; }
        .legend { background: #f3e8ff; border: 1px solid #c4b5fd; padding: 6px 8px; border-radius: 4px; margin: 8px 0; font-size: 9px; }
    </style>
</head>
<body>

<div class="brand">Swift<span>Sub</span></div>
<div class="tagline">Data · Airtime · Cable TV · Electricity &nbsp;|&nbsp; swiftsubvtu.com.ng</div>
<div class="tagline">Official Price List — generated {{ $generatedAt->format('j M Y') }}. All prices in Naira (₦).</div>

<div class="legend">
    <strong style="color:#7c3aed;">🟣 SOCIAL BUNDLE</strong> = Works ONLY on specific apps (TikTok, Instagram, YouTube, WhatsApp, Facebook). Not for general browsing. Example: <strong>2GB ₦400 TikTok - TIKTOK ONLY</strong> means 2GB usable only inside TikTok app.
</div>

@foreach ($catalog as $category => $services)
    @if ($loop->index > 0 && in_array($category, ['airtime', 'cable', 'electricity', 'education']))
        <div class="pagebreak"></div>
    @endif

    <h2 class="section">{{ ucfirst($category) }}{{ $category === 'data' ? ' Bundles' : ($category === 'education' ? ' — Result Checker PINs' : '') }}</h2>

    @if ($category === 'data')
        @foreach ($services->groupBy('network_or_provider') as $network => $plans)
            <h3 class="network">{{ strtoupper($network) }}</h3>
            <table>
                @foreach ($plans->groupBy('type_or_subcategory') as $type => $typePlans)
                    @foreach ($typePlans as $s)
                        @php
                            $upper = strtoupper((string) $s->name);
                            $abbrMap = ['CORPORATE GIFTING' => 'CG'];
                            $abbr = $abbrMap[$type] ?? null;
                            $showType = $type !== null && $type !== ''
                                && ! str_contains($upper, strtoupper($type))
                                && ($abbr === null || ! str_contains($upper, '('.$abbr.')'));
                            
                            // Social detection for PDF pricelist
                            $sizeMb = $s->face_value_unit === 'GB' ? (float)$s->face_value * 1000 : (float)$s->face_value;
                            $days = null;
                            if (preg_match('/(\d+)\s*(?:day|days)/i', $s->name, $m)) { $days = (int)$m[1]; }
                            elseif (preg_match('/weekly/i', $s->name)) { $days = 7; }
                            elseif (preg_match('/monthly|30days/i', $s->name)) { $days = 30; }
                            $social = \App\Support\SocialBundleDetector::detect($s->name, $sizeMb, (float)$s->selling_price, $days, $type ?? '');
                        @endphp
                        <tr @if($social['is_social']) class="social" @endif>
                            <td>
                                @if($social['is_social'])
                                    <span style="font-weight:bold;">{{ $social['display_name'] }}</span>
                                    <span class="social-badge">{{ $social['badge'] }}</span>
                                    <span class="social-label"> - {{ $social['label'] }}</span>
                                    <br><span style="font-size:7px;color:#7c3aed;">{{ $s->name }} @if($showType) ({{ $type }}) @endif — Works only on {{ $social['label'] }}</span>
                                @else
                                    {{ $s->name }} @if ($showType)<span class="type">({{ $type }})</span>@endif
                                @endif
                            </td>
                            <td class="price">₦{{ number_format((float) $s->selling_price, 2) }} @if($social['is_social']) <span class="social-badge">SOCIAL</span> @endif</td>
                        </tr>
                    @endforeach
                @endforeach
            </table>
        @endforeach
    @else
        <table>
            <tr><th>Item</th><th style="text-align:right">Price</th></tr>
            @foreach ($services as $s)
                <tr>
                    <td>{{ $s->name }} @if ($s->type_or_subcategory && $s->type_or_subcategory !== 'Monthly')<span class="type">({{ $s->type_or_subcategory }})</span>@endif</td>
                    <td class="price">₦{{ number_format((float) $s->selling_price, 2) }}</td>
                </tr>
            @endforeach
        </table>
    @endif
@endforeach

<div class="footer">
    SwiftSub · swiftsubvtu.com.ng · Prices are subject to change without notice · Generated {{ $generatedAt->format('j M Y, H:i') }} · 🟣 Purple = Social Bundle (works only on specific apps)
</div>

</body>
</html>
