<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak Tiket — {{ $transaction->transaction_code }}</title>
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            padding: 24px 16px;
            background: #141418;
            color: #1A1A1A;
            font-family: 'Courier New', Courier, monospace;
        }
        .no-print {
            max-width: 560px;
            margin: 0 auto 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            font-family: system-ui, -apple-system, sans-serif;
            color: #F5F3EF;
        }
        .btn {
            padding: 9px 16px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            border: 1px solid #2B2927;
            background: #1D1D22;
            color: #F5F3EF;
        }
        .btn-gold {
            background: #D4AF65;
            color: #0B0B0D;
            border-color: #D4AF65;
        }
        .tickets-wrap {
            max-width: 560px;
            margin: 0 auto;
            display: flex;
            flex-direction: column;
            gap: 18px;
        }
        .ticket {
            position: relative;
            display: grid;
            grid-template-columns: 34% 66%;
            background: #F6F2EA;
            color: #181818;
            border: 1px solid #D5CEC0;
            box-shadow: 0 12px 30px rgba(0, 0, 0, 0.45);
            overflow: hidden;
            page-break-inside: avoid;
        }
        /* Subtle diagonal watermark */
        .ticket::before {
            content: "COMS XXI   COMS XXI   COMS XXI   COMS XXI\ACOMS XXI   COMS XXI   COMS XXI   COMS XXI\ACOMS XXI   COMS XXI   COMS XXI   COMS XXI\ACOMS XXI   COMS XXI   COMS XXI   COMS XXI\ACOMS XXI   COMS XXI   COMS XXI   COMS XXI";
            white-space: pre;
            position: absolute;
            inset: -40px;
            font-family: Georgia, serif;
            font-style: italic;
            font-size: 15px;
            line-height: 2.2;
            letter-spacing: 2px;
            color: rgba(120, 108, 86, 0.11);
            transform: rotate(-16deg);
            pointer-events: none;
            z-index: 0;
        }
        .stub, .main {
            position: relative;
            z-index: 1;
            padding: 14px 14px 12px;
        }
        .stub {
            border-right: 1.5px dashed #8B8375;
            font-size: 10.5px;
            line-height: 1.45;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }
        .stub-brand {
            font-family: Georgia, 'Times New Roman', serif;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 0.08em;
            text-align: center;
            border-bottom: 1px solid #BFB6A6;
            padding-bottom: 5px;
            margin-bottom: 7px;
        }
        .stub-title {
            font-family: Arial, Helvetica, sans-serif;
            font-weight: 800;
            font-size: 11px;
            text-transform: uppercase;
            margin-bottom: 5px;
        }
        .main {
            padding: 14px 18px 12px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }
        .main-brand {
            font-family: Georgia, 'Times New Roman', serif;
            font-size: 18px;
            font-weight: 700;
            letter-spacing: 0.14em;
            text-align: center;
            border-bottom: 1px solid #BFB6A6;
            padding-bottom: 5px;
            margin-bottom: 8px;
        }
        .main-body {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            gap: 10px;
        }
        .main-info {
            font-size: 12px;
            line-height: 1.55;
            flex: 1;
        }
        .main-title {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 15px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.03em;
            margin-bottom: 6px;
        }
        .studio-num {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 56px;
            font-weight: 900;
            line-height: 0.9;
            color: #141414;
            padding-left: 6px;
            user-select: none;
        }
        .code-line {
            margin-top: 8px;
            padding-top: 5px;
            border-top: 1px dotted #BEB5A5;
            font-size: 9.5px;
            color: #444;
            display: flex;
            justify-content: space-between;
            gap: 6px;
        }
        .bold { font-weight: 700; }
        @media print {
            body { background: #fff; padding: 0; }
            .no-print { display: none !important; }
            .tickets-wrap { gap: 12px; }
            .ticket { box-shadow: none; border-color: #999; }
        }
    </style>
</head>
<body onload="window.print()">

<div class="no-print">
    <div>
        <div style="font-weight:700;font-size:14px;">Preview Cetak Tiket ({{ $transaction->details->count() ?: $transaction->total_seats }} Lembar)</div>
        <div style="font-size:12px;color:#A5A3A0;">{{ $transaction->transaction_code }} • {{ $transaction->payment_method }}</div>
    </div>
    <div style="display:flex;gap:8px;">
        <a href="{{ route('transactions.show', $transaction) }}" class="btn">← Kembali</a>
        <button type="button" onclick="window.print()" class="btn btn-gold">Cetak Tiket</button>
    </div>
</div>

@php
    $movieTitle = $transaction->showtime->movie->title ?? '-';
    $studioName = $transaction->showtime->studio->name ?? '-';
    preg_match('/\d+/', $studioName, $studioMatch);
    $studioNumber = $studioMatch[0] ?? strtoupper(substr($studioName, 0, 2));
    $showDate = $transaction->showtime->showtime_date;
    $dateShort = $showDate ? $showDate->format('D, d M') : '-';
    $dateFull = $showDate ? $showDate->format('d M Y') : '-';
    $startTime = $transaction->showtime->start_time ? substr($transaction->showtime->start_time, 0, 5) : '-';
    $unitPrice = $transaction->total_seats > 0 ? ($transaction->total_amount / $transaction->total_seats) : 0;

    $items = $transaction->details->count()
        ? $transaction->details->map(fn ($d) => [
            'row' => $d->seat->row ?? preg_replace('/\d+/', '', $d->seat->seat_code ?? ''),
            'num' => $d->seat->seat_number ?? preg_replace('/\D+/', '', $d->seat->seat_code ?? ''),
            'price' => $d->price,
            'ticket_code' => $d->ticket_code,
        ])
        : collect($transaction->seats_snapshot ?? [])->map(fn ($code, $idx) => [
            'row' => preg_replace('/\d+/', '', $code),
            'num' => preg_replace('/\D+/', '', $code),
            'price' => $unitPrice,
            'ticket_code' => $transaction->transaction_code . '-' . ($idx + 1),
        ]);
@endphp

<div class="tickets-wrap">
    @foreach($items as $item)
    <div class="ticket">
        {{-- Bagian Kiri (Sobekan Petugas) --}}
        <div class="stub">
            <div>
                <div class="stub-brand">COMS XXI</div>
                <div class="stub-title">{{ $movieTitle }}</div>
                <div>Date: <span class="bold">{{ $dateFull }}</span></div>
                <div>Time: <span class="bold">{{ $startTime }}</span></div>
                <div style="margin-top:3px;">Row: <span class="bold">{{ $item['row'] }}</span> &nbsp; Seat: <span class="bold">{{ $item['num'] }}</span></div>
                <div>Studio: <span class="bold">{{ $studioName }}</span></div>
                <div>Price: <span class="bold">Rp {{ number_format($item['price'], 0, ',', '.') }}</span></div>
                <div style="font-size:9px;margin-top:2px;">INCL. TAX</div>
            </div>
            <div class="code-line">
                <span>{{ $item['ticket_code'] }}</span>
            </div>
        </div>

        {{-- Bagian Kanan (Tiket Penonton) --}}
        <div class="main">
            <div>
                <div class="main-brand">COMS CINEMA XXI</div>
                <div class="main-body">
                    <div class="main-info">
                        <div class="main-title">{{ $movieTitle }}</div>
                        <div>DATE: <span class="bold">{{ $dateShort }}</span></div>
                        <div>TIME: <span class="bold">{{ $startTime }}</span></div>
                        <div style="margin-top:4px;font-size:13px;">
                            ROW: <span class="bold">{{ $item['row'] }}</span> &nbsp;&nbsp; SEAT: <span class="bold">{{ $item['num'] }}</span>
                        </div>
                        <div style="margin-top:4px;">Price: <span class="bold">Rp {{ number_format($item['price'], 0, ',', '.') }}</span></div>
                        <div style="font-size:10px;">INCL. TAX</div>
                    </div>
                    <div class="studio-num" title="{{ $studioName }}">{{ $studioNumber }}</div>
                </div>
            </div>
            <div class="code-line">
                <span>{{ $item['ticket_code'] }}</span>
                <span>{{ $transaction->transaction_code }} • {{ strtoupper($transaction->payment_method) }}</span>
            </div>
        </div>
    </div>
    @endforeach
</div>

</body>
</html>
