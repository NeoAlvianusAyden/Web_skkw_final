@extends('layouts.app')
@section('title', 'Kerawanan Kriminalitas')
@section('page-title', 'Peta Kerawanan Kriminalitas')
@section('page-subtitle', 'Desa mana saja yang lebih banyak mencatat kejadian kriminal di Kecamatan Ngemplak')

@php
$warna = ['rendah' => '#2EA043', 'sedang' => '#F0BE28', 'tinggi' => '#D73027'];
$judul = ['tinggi' => 'Kerawanan Tinggi', 'sedang' => 'Kerawanan Sedang', 'rendah' => 'Kerawanan Rendah'];
$arti = [
'tinggi' => 'Kejadian tercatat paling banyak dan/atau paling berat. Perlu prioritas patroli dan pengawasan.',
'sedang' => 'Ada beberapa kejadian tercatat. Perlu kewaspadaan dan ronda lingkungan.',
'rendah' => 'Sedikit atau belum ada kejadian tercatat. Bukan berarti pasti aman.',
];
$perKelas = $desa->groupBy('kelas');
@endphp

@section('content')

{{-- ================= RINGKASAN ================= --}}
<div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
    @foreach ($judul as $k => $label)
    <div class="bg-white border rounded-xl p-4" style="border-left: 6px solid {{ $warna[$k] }}">
        <div class="text-sm text-slate-500">{{ $label }}</div>
        <div class="text-3xl font-bold">{{ $perKelas->get($k, collect())->count() }} <span class="text-base font-normal text-slate-500">desa</span></div>
    </div>
    @endforeach
</div>

{{-- ================= PETA ================= --}}
<div class="bg-white border rounded-xl overflow-hidden mb-6">
    <div class="p-5 border-b">
        <h3 class="font-semibold">Peta Kerawanan Kriminalitas per Desa</h3>
        <p class="text-xs text-slate-500">Klik salah satu desa untuk melihat penjelasannya.</p>
    </div>
    <div id="crime-map" class="h-[480px]"></div>
</div>

{{-- ================= DAFTAR DESA PER TINGKAT ================= --}}
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">
    @foreach ($judul as $k => $label)
    <div class="bg-white border rounded-xl p-5">
        <div class="flex items-center gap-2 mb-2">
            <span style="width:14px;height:14px;background:{{ $warna[$k] }};display:inline-block;border-radius:3px"></span>
            <h3 class="font-semibold">{{ $label }}</h3>
        </div>
        <p class="text-xs text-slate-500 mb-4">{{ $arti[$k] }}</p>
        @forelse ($perKelas->get($k, collect()) as $d)
        <div class="border-t py-2 text-sm">
            <div class="font-medium">{{ $d['name'] }}</div>
            <div class="text-xs text-slate-500">{{ $d['total'] }} kejadian · skor {{ $d['skor'] }}</div>
        </div>
        @empty
        <p class="text-sm text-slate-400 border-t pt-2">Tidak ada desa.</p>
        @endforelse
    </div>
    @endforeach
</div>

<p class="text-xs text-slate-400 mb-6">
    Skor = 3 × kekerasan/korban jiwa + 2 × pidana lain + 1 × pelanggaran; kelas dibagi dengan interval sama.
    {{ $jumlahDipetakan }} dari {{ $jumlahKejadian }} kejadian dipetakan. Sumber data: {{ $sumber }}
</p>

@endsection

@section('scripts')
<script>
    const warna = @json($warna);
    const judul = @json($judul);
    const skor = @json($desa->keyBy('id'));
    const desa = @json($regions);
    const kecamatan = @json($kecamatan);

    // Peta dikunci hanya pada wilayah Kecamatan Ngemplak (sama seperti halaman Peta Wilayah)
    const kecamatanBounds = L.latLngBounds(kecamatan.bounds);
    const map = L.map('crime-map', {
        maxBounds: kecamatanBounds.pad(0.12), // tidak bisa digeser jauh keluar kecamatan
        maxBoundsViscosity: 1.0,
    });
    map.fitBounds(kecamatanBounds, {
        padding: [10, 10]
    });
    map.setMinZoom(map.getZoom()); // tidak bisa zoom-out melebihi satu kecamatan

    const base = {
        'Satelit': L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', {
            attribution: 'Citra &copy; Esri, Maxar, Earthstar Geographics',
            maxZoom: 19
        }),
        'Peta Jalan': L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; OpenStreetMap contributors',
            maxZoom: 19
        }),
    };
    base['Satelit'].addTo(map);
    L.control.layers(base, null, {
        position: 'topright'
    }).addTo(map);

    // Area di luar kecamatan dipudarkan: poligon seluas dunia dengan "lubang" berbentuk Kecamatan Ngemplak
    const world = [
        [-90, -180],
        [-90, 180],
        [90, 180],
        [90, -180]
    ];
    L.polygon([world, ...kecamatan.boundary], {
        stroke: false,
        fillColor: '#f8fafc',
        fillOpacity: 0.82,
        interactive: false,
    }).addTo(map);
    L.polygon(kecamatan.boundary, {
        color: '#0f172a',
        weight: 3.5,
        fill: false,
        interactive: false,
    }).addTo(map);

    desa.forEach(d => {
        const s = skor[d.id];
        if (!s || !d.boundary || !d.boundary.length) return;
        const poly = L.polygon(d.boundary, {
            color: '#1f2937',
            weight: 1.5,
            fillColor: warna[s.kelas],
            fillOpacity: 0.55
        }).addTo(map);
        poly.bindPopup(`
            <div class="text-sm" style="min-width:220px">
                <div class="font-bold text-base">${d.name}</div>
                <div class="mb-2"><b style="color:${warna[s.kelas]}">${judul[s.kelas]}</b></div>
                <div>Kekerasan/korban jiwa: <b>${s.kekerasan}</b></div>
                <div>Pidana lain: <b>${s.pidana}</b></div>
                <div>Pelanggaran: <b>${s.pelanggaran}</b></div>
                <div class="mt-2 text-xs text-slate-500">Total ${s.total} kejadian · skor ${s.skor}</div>
            </div>`);
        poly.bindTooltip(d.name, {
            sticky: true
        });
    });

    const legend = L.control({
        position: 'bottomright'
    });
    legend.onAdd = () => {
        const div = L.DomUtil.create('div', 'bg-white rounded-lg shadow px-3 py-2 text-xs');
        div.innerHTML = '<b>Kerawanan kriminalitas</b><br>' + ['tinggi', 'sedang', 'rendah']
            .map(k => `<div class="flex items-center gap-2 mt-1"><span style="width:14px;height:14px;background:${warna[k]};display:inline-block;border-radius:3px"></span>${judul[k].replace('Kerawanan ', '')}</div>`).join('');
        return div;
    };
    legend.addTo(map);
</script>
@endsection
