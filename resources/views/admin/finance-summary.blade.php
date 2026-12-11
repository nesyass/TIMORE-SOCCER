<section aria-label="Ringkasan keuangan">
    <div class="finance-toolbar">
        <form class="inline-filter finance-period" data-auto-filter action="{{ route('admin.index', $section) }}">
            <label for="finance-month">Bulan pemasukan</label>
            <input type="month" id="finance-month" name="month" value="{{ $finance['month'] }}" required>
            @foreach(request()->only(['q', 'status']) as $key => $value)
                @if(is_string($value))<input type="hidden" name="{{ $key }}" value="{{ $value }}">@endif
            @endforeach
            <noscript><button class="btn" type="submit">Lihat bulan</button></noscript>
        </form>
        <button class="btn primary" type="button" data-open-dialog="create-record">{{ $addLabel }}</button>
    </div>
    <div class="stats cashbook-stats">
        @foreach ([
            ['wallet', 'Saldo kas', 'Rp '.\Illuminate\Support\Number::format((float)$finance['balance'], maxPrecision: 2, locale: 'id'), 'Seluruh transaksi tercatat'],
            ['chart', 'Pemasukan bulan terpilih', 'Rp '.\Illuminate\Support\Number::format((float)$finance['income'], maxPrecision: 2, locale: 'id'), 'Penerimaan yang tercatat'],
            ['file', 'Iuran belum lunas', $finance['unpaid'], 'Jumlah catatan iuran'],
        ] as [$icon, $label, $value, $hint])
            <div class="stat"><span class="stat-label"><span class="stat-icon"><x-admin.icon :name="$icon" /></span>{{ $label }}</span><strong>{{ $value }}</strong><small>{{ $hint }}</small></div>
        @endforeach
    </div>
</section>
