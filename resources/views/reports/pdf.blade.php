{{--
    ==========================================================================
    Template PDF Laporan Keuangan Keluarga
    ==========================================================================

    File ini di-render oleh DomPDF menjadi file PDF.

    CATATAN PENTING UNTUK PEMULA:
    - DomPDF TIDAK support Tailwind/CSS modern. Gunakan CSS inline sederhana.
    - DomPDF parsing CSS terbatas: flexbox & grid TIDAK jalan, pakai tabel biasa.
    - Font default: DejaVu Sans (support Unicode, jadi emoji & aksen aman).
    - Ukuran kertas di-set via config di controller (A4, portrait).

    VARIABEL YANG TERSEDIA (dikirim dari controller):
    - $family        : data keluarga (name, dsb)
    - $periodLabel   : label periode, mis "April 2026"
    - $dateFrom/$dateTo : rentang tanggal
    - $summary       : ringkasan (income, expense, net, transaction_count)
    - $wallets       : array wallet breakdown
    - $transactions  : semua transaksi di periode (untuk tabel detail)
    - $generatedAt   : waktu generate PDF
--}}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Keuangan - {{ $periodLabel }}</title>
    <style>
        /* Reset dan setting dasar */
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 11px;
            color: #333;
            line-height: 1.4;
        }

        /* Header halaman */
        .header {
            border-bottom: 2px solid #4f46e5;
            padding-bottom: 10px;
            margin-bottom: 20px;
        }
        .header h1 {
            color: #4f46e5;
            font-size: 22px;
            margin-bottom: 4px;
        }
        .header .meta {
            font-size: 10px;
            color: #666;
        }

        /* Section (judul bagian) */
        .section-title {
            background-color: #4f46e5;
            color: #fff;
            padding: 6px 10px;
            font-size: 12px;
            font-weight: bold;
            margin-top: 18px;
            margin-bottom: 8px;
        }

        /* Kartu ringkasan (pakai table karena flex tidak support) */
        .summary-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
        }
        .summary-table td {
            width: 33.33%;
            padding: 10px;
            border: 1px solid #e5e7eb;
            text-align: center;
            vertical-align: top;
        }
        .summary-table .label {
            font-size: 10px;
            color: #666;
            text-transform: uppercase;
        }
        .summary-table .value {
            font-size: 14px;
            font-weight: bold;
            margin-top: 4px;
        }
        .income  { color: #16a34a; }
        .expense { color: #dc2626; }
        .neutral { color: #4f46e5; }

        /* Tabel data umum */
        table.data {
            width: 100%;
            border-collapse: collapse;
            font-size: 10px;
        }
        table.data th {
            background-color: #f3f4f6;
            padding: 6px 8px;
            border: 1px solid #d1d5db;
            text-align: left;
            font-weight: bold;
        }
        table.data td {
            padding: 5px 8px;
            border: 1px solid #e5e7eb;
        }
        table.data tr:nth-child(even) td { background-color: #fafafa; }
        .text-right  { text-align: right; }
        .text-center { text-align: center; }

        /* Progress bar budget */
        .bar-wrapper {
            background-color: #e5e7eb;
            height: 8px;
            width: 100%;
            position: relative;
        }
        .bar-fill {
            background-color: #4f46e5;
            height: 8px;
        }
        .bar-fill.warning { background-color: #f59e0b; }
        .bar-fill.danger  { background-color: #dc2626; }

        /* Badge tipe transaksi */
        .badge {
            display: inline-block;
            padding: 2px 6px;
            font-size: 9px;
            border-radius: 3px;
            font-weight: bold;
        }
        .badge-income  { background-color: #dcfce7; color: #15803d; }
        .badge-expense { background-color: #fee2e2; color: #b91c1c; }

        /* Footer halaman */
        .footer {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            font-size: 9px;
            color: #9ca3af;
            text-align: center;
            border-top: 1px solid #e5e7eb;
            padding-top: 5px;
        }
    </style>
</head>
<body>
    {{-- ==================== HEADER ==================== --}}
    <div class="header">
        <h1>Laporan Keuangan Keluarga</h1>
        <div class="meta">
            <strong>{{ $family->name }}</strong> &nbsp;|&nbsp;
            Periode: {{ $periodLabel }} ({{ \Carbon\Carbon::parse($dateFrom)->format('d M Y') }}
            - {{ \Carbon\Carbon::parse($dateTo)->format('d M Y') }})
        </div>
    </div>

    {{-- ==================== RINGKASAN ==================== --}}
    <div class="section-title">Ringkasan</div>
    <table class="summary-table">
        <tr>
            <td>
                <div class="label">Pemasukan</div>
                <div class="value income">Rp {{ number_format($summary->income, 0, ',', '.') }}</div>
            </td>
            <td>
                <div class="label">Pengeluaran</div>
                <div class="value expense">Rp {{ number_format($summary->expense, 0, ',', '.') }}</div>
            </td>
            <td>
                <div class="label">Selisih (Net)</div>
                <div class="value {{ ($summary->income - $summary->expense) >= 0 ? 'income' : 'expense' }}">
                    Rp {{ number_format($summary->income - $summary->expense, 0, ',', '.') }}
                </div>
            </td>
        </tr>
    </table>
    <p style="font-size: 10px; color: #666; margin-top: 4px;">
        Total transaksi pada periode ini: <strong>{{ $summary->transaction_count }}</strong>
    </p>

    {{-- ==================== BUDGET VS REALISASI ==================== --}}
    <div class="section-title">Budget vs Realisasi per Dompet</div>
    <table class="data">
        <thead>
            <tr>
                <th style="width: 28%;">Dompet</th>
                <th class="text-right" style="width: 17%;">Budget</th>
                <th class="text-right" style="width: 17%;">Terpakai</th>
                <th class="text-right" style="width: 17%;">Sisa</th>
                <th class="text-center" style="width: 21%;">Progress</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($wallets as $w)
                @php
                    $barClass = $w['percentage'] >= 100 ? 'danger' : ($w['percentage'] >= 80 ? 'warning' : '');
                    $barWidth = min($w['percentage'], 100);
                @endphp
                <tr>
                    <td><strong>{{ $w['name'] }}</strong></td>
                    <td class="text-right">
                        {{ $w['budget'] > 0 ? 'Rp ' . number_format($w['budget'], 0, ',', '.') : '-' }}
                    </td>
                    <td class="text-right expense">Rp {{ number_format($w['spent'], 0, ',', '.') }}</td>
                    <td class="text-right {{ $w['remaining'] >= 0 ? 'income' : 'expense' }}">
                        {{ $w['budget'] > 0 ? 'Rp ' . number_format($w['remaining'], 0, ',', '.') : '-' }}
                    </td>
                    <td>
                        @if ($w['budget'] > 0)
                            <div class="bar-wrapper">
                                <div class="bar-fill {{ $barClass }}" style="width: {{ $barWidth }}%;"></div>
                            </div>
                            <div style="font-size: 9px; margin-top: 2px;">{{ $w['percentage'] }}%</div>
                        @else
                            <span style="font-size: 9px; color: #9ca3af;">Tanpa budget</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="text-center">Tidak ada dompet aktif.</td></tr>
            @endforelse
        </tbody>
    </table>

    {{-- ==================== DAFTAR TRANSAKSI ==================== --}}
    <div class="section-title">Daftar Transaksi</div>
    <table class="data">
        <thead>
            <tr>
                <th style="width: 10%;">Tanggal</th>
                <th style="width: 28%;">Deskripsi</th>
                <th style="width: 10%;">Tipe</th>
                <th style="width: 15%;">Dompet</th>
                <th style="width: 15%;">Dicatat</th>
                <th class="text-right" style="width: 22%;">Jumlah</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($transactions as $tx)
                <tr>
                    <td>{{ $tx->transaction_date->format('d/m/Y') }}</td>
                    <td>{{ $tx->description }}</td>
                    <td>
                        @if ($tx->type === 'income')
                            <span class="badge badge-income">Masuk</span>
                        @else
                            <span class="badge badge-expense">Keluar</span>
                        @endif
                    </td>
                    <td>{{ $tx->wallet?->name ?? '-' }}</td>
                    <td>{{ $tx->user?->name ?? '-' }}</td>
                    <td class="text-right {{ $tx->type === 'income' ? 'income' : 'expense' }}">
                        {{ $tx->type === 'income' ? '+' : '-' }}
                        Rp {{ number_format($tx->amount, 0, ',', '.') }}
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center">Tidak ada transaksi pada periode ini.</td></tr>
            @endforelse
        </tbody>
    </table>

    {{-- ==================== FOOTER ==================== --}}
    <div class="footer">
        Dicetak otomatis oleh Monjour App pada {{ $generatedAt }}
    </div>
</body>
</html>
