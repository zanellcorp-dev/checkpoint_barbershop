@extends('layouts.app')

@section('content')

<div class="max-w-6xl mx-auto px-6 py-8">
    <div class="text-xs text-gray-400 mb-2">Katalog / Booking</div>
    <div class="flex flex-wrap items-center justify-between gap-4 mb-8">
        <div>
            <h1 class="font-serif-title text-3xl font-bold text-gray-900">Booking kunjunganmu</h1>
            <p class="text-xs text-gray-500 mt-1">Pilih waktu dan kapster andalanmu. Kami siapkan kursinya.</p>
        </div>
        <span class="bg-blue-50 text-[#1D4E89] text-[10px] font-bold tracking-wider px-3 py-1.5 rounded">
            FORM BOOKING RESMI
        </span>
    </div>

    @if($error)
        <div class="mb-6 p-4 bg-red-50 border border-red-200 text-xs text-red-700 rounded-lg">{{ $error }}</div>
    @endif

    <div id="notice-live" class="hidden mb-6 p-4 bg-yellow-50 border border-yellow-200 text-xs text-yellow-800 rounded-lg"></div>

    <form method="POST" action="{{ route('booking.store') }}" class="grid grid-cols-1 lg:grid-cols-3 gap-8 items-start">
        @csrf
        <input type="hidden" name="layanan_id" value="{{ $layanan['id'] }}">
        <input type="hidden" name="tanggal" value="{{ $tanggal_pilih }}">
        <input type="hidden" name="jam_mulai" value="{{ $jam_pilih }}">
        <input type="hidden" name="kapster_id" value="{{ $kapster_pilih }}">

        <!-- Kolom Kiri (2/3): Langkah 01, 02, 03, 04 -->
        <div class="lg:col-span-2 bg-white rounded-xl border border-gray-200 p-6 sm:p-8 space-y-8 shadow-sm">
            <!-- 01 Layanan Pilihanmu -->
            <div>
                <h2 class="text-sm font-bold text-gray-900 mb-3">01 Layanan pilihanmu</h2>
                <div class="bg-[#F8FAFC] border border-gray-200 rounded-lg p-4 flex items-center justify-between">
                    <div>
                        <div class="font-bold text-sm text-gray-900">{{ $nama_layanan_tampil }}</div>
                    </div>
                    <div class="flex items-center gap-4">
                        <span class="font-bold text-sm text-[#1D4E89]">{{ rupiah($layanan['harga']) }}</span>
                        <a href="{{ route('katalog') }}" class="text-xs font-semibold text-[#1D4E89] hover:underline">Ubah</a>
                    </div>
                </div>
            </div>

            <!-- 02 Pilih Kapster (Barber) -->
            <div>
                <h2 class="text-sm font-bold text-gray-900 mb-3">02 Pilih Kapster (Barber)</h2>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    @foreach($kapster_list as $kp)
                    @php $is_sel_kap = ($kp['id'] === $kapster_pilih); @endphp
                        <button type="button" data-kapster-id="{{ $kp['id'] }}" onclick="selectKapster({{ js_attr($kp['id']) }})"
                                class="p-3 rounded-lg border text-left transition flex items-center gap-3 {{ $is_sel_kap ? 'bg-[#1D4E89] text-white border-[#1D4E89]' : 'bg-white text-gray-800 border-gray-200 hover:bg-gray-50' }}">
                            <div class="w-9 h-9 rounded-full bg-black/20 flex items-center justify-center font-bold text-xs">
                                {{ strtoupper(substr($kp['nama'], 0, 1)) }}
                            </div>
                            <div>
                                <div class="font-bold text-xs">{{ $kp['nama'] }}</div>
                            </div>
                        </button>
                    @endforeach
                </div>
            </div>

            <!-- 03 Tanggal & Jam (Dinamis Real-Time) -->
            <div>
                <div class="flex justify-between items-center mb-3">
                    <h2 class="text-sm font-bold text-gray-900">03 Tanggal & jam</h2>
                    <span class="text-xs text-gray-500">{{ ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'][(int) date('n') - 1] }} {{ date('Y') }}</span>
                </div>
                <div class="grid grid-cols-7 gap-2 mb-5">
                    @foreach($daftar_tanggal as $d)
                    @php $active = ($d['tgl'] === $tanggal_pilih); @endphp
                        <button type="button" onclick="selectTanggal({{ js_attr($d['tgl']) }})"
                           class="py-3 rounded-lg border text-center transition w-full {{ $active ? 'bg-[#1D4E89] text-white border-[#1D4E89]' : 'bg-white text-gray-800 border-gray-200 hover:bg-gray-50' }}">
                            <div class="text-[10px] {{ $active ? 'text-blue-100' : 'text-gray-400' }}">{{ $d['hari'] }}</div>
                            <div class="text-sm font-bold mt-0.5">{{ $d['num'] }}</div>
                        </button>
                    @endforeach
                </div>

                <div class="flex justify-between items-center text-xs text-gray-500 mb-2">
                    <span>Jam tersedia untuk kapster terpilih</span>
                    <span class="text-[11px] text-gray-400">WIB</span>
                </div>
                <div id="live-slot" class="grid grid-cols-4 sm:grid-cols-6 gap-2">
                    @foreach($jam_tersedia as $j)
                    @php
                        $is_lewat = ($jam_status[$j] === 'lewat');
                        $is_booked = ($jam_status[$j] === 'penuh');
                        $is_selected = ($j === $jam_pilih);
                    @endphp
                        @if($is_lewat)
                            <span data-jam="{{ $j }}" data-status="lewat" class="py-2 text-center text-xs rounded-lg border border-gray-200 bg-gray-100 text-gray-400 line-through cursor-not-allowed">
                                {{ $j }} (Lewat)
                            </span>
                        @elseif($is_booked)
                            <span data-jam="{{ $j }}" data-status="penuh" class="py-2 text-center text-xs rounded-lg border border-gray-200 bg-gray-100 text-gray-400 line-through cursor-not-allowed">
                                {{ $j }} (Penuh)
                            </span>
                        @else
                            <button type="button" data-jam="{{ $j }}" data-status="ok" onclick="selectJam({{ js_attr($j) }})"
                               class="py-2 text-center text-xs font-semibold rounded-lg border transition {{ $is_selected ? 'bg-[#1D4E89] text-white border-[#1D4E89]' : 'bg-white text-gray-700 border-gray-200 hover:bg-gray-50' }}">
                                {{ $j }}
                            </button>
                        @endif
                    @endforeach
                </div>
            </div>

            <!-- 04 Data Pelanggan -->
            <div>
                <h2 class="text-sm font-bold text-gray-900 mb-3">04 Data pelanggan</h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-4">
                    <div>
                        <label class="block text-xs font-medium text-gray-700 mb-1.5">Nama lengkap</label>
                        <input type="text" name="nama_pelanggan" required value="{{ old('nama_pelanggan', auth()->user()->nama) }}"
                               placeholder="Masukkan nama lengkap" class="w-full px-3.5 py-2.5 rounded-lg border border-gray-200 text-xs">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-700 mb-1.5">Nomor WhatsApp</label>
                        <input type="text" name="no_wa" required inputmode="numeric" pattern="[0-9]{1,15}" maxlength="15" oninput="this.value=this.value.replace(/[^0-9]/g,'').slice(0,15)" value="{{ old('no_wa', preg_replace('/[^0-9]/', '', auth()->user()->no_hp ?? '')) }}"
                               placeholder="Contoh: 081234567890 (maks. 15 angka)" class="w-full px-3.5 py-2.5 rounded-lg border border-gray-200 text-xs">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-700 mb-1.5">Catatan untuk barber (opsional)</label>
                    <textarea name="catatan" rows="2" placeholder="Ceritakan model rambut atau preferensi potonganmu."
                              class="w-full px-3.5 py-2.5 rounded-lg border border-gray-200 text-xs">{{ old('catatan') }}</textarea>
                </div>
            </div>
        </div>

        <!-- Kolom Kanan (1/3): Ringkasan Booking -->
        <div class="space-y-4">
            <div class="bg-white rounded-xl border border-gray-200 p-6 shadow-sm">
                <h2 class="font-serif-title text-xl font-bold text-gray-900 mb-4">Ringkasan booking</h2>
                <div class="flex items-center gap-3 pb-4 border-b border-gray-100">
                    <img src="{{ gambar_url($layanan['gambar']) }}" class="w-12 h-12 rounded-lg object-cover">
                    <div>
                        <div class="font-bold text-sm text-gray-900">{{ $nama_layanan_tampil }}</div>
                    </div>
                </div>


                <div class="py-4 space-y-2.5 text-xs border-b border-gray-100">
                    <div class="flex justify-between">
                        <span class="text-gray-400">Tanggal</span>
                        <span class="font-semibold text-gray-800">{{ date('d M Y', strtotime($tanggal_pilih)) }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-400">Waktu</span>
                        <span class="font-semibold text-gray-800">{{ $jam_pilih }} WIB</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-400">Barber</span>
                        <span id="summaryBarber" class="font-semibold text-gray-800">
                            @php
                                $b_nama = 'Pilih Barber';
                                foreach ($kapster_list as $kp) {
                                    if ($kp['id'] === $kapster_pilih) {
                                        $b_nama = $kp['nama'];
                                    }
                                }
                            @endphp
                            {{ $b_nama }}
                        </span>
                    </div>
                </div>

                <div class="py-4 flex items-center justify-between">
                    <span class="text-xs font-medium text-gray-600">Total pembayaran</span>
                    <span class="text-xl font-bold text-[#1D4E89]">{{ rupiah($layanan['harga']) }}</span>
                </div>

                <div class="bg-[#F8FAFC] text-gray-500 text-[11px] py-2 px-3 rounded mb-4">
                    Bayar langsung di barbershop
                </div>

                <button type="submit" id="btnKonfirmasi" class="w-full btn-primary py-3 rounded-lg text-xs font-semibold disabled:opacity-50 disabled:cursor-not-allowed">
                    Konfirmasi booking
                </button>
                <p class="text-[10px] text-gray-400 text-center mt-2">Pastikan tanggal, jam, dan nomor WhatsApp sudah benar.</p>
            </div>

            <div class="bg-[#EDF2F7] border border-blue-100 rounded-xl p-4">
                <div class="text-xs font-bold text-[#1D4E89] mb-1">Siap sebelum waktunya.</div>
                <p class="text-[11px] text-gray-600 leading-relaxed">Datang 10 menit lebih awal agar sesi potong rambutmu dimulai dengan nyaman.</p>
            </div>
        </div>
    </form>
</div>

<script src="{{ asset('js/live-poll.js') }}"></script>
<script>
function selectKapster(id) {
    const url = new URL(window.location.href);
    url.searchParams.set('kapster', id);
    window.location.href = url.toString();
}
function selectTanggal(tgl) {
    const url = new URL(window.location.href);
    url.searchParams.set('tanggal', tgl);
    window.location.href = url.toString();
}
function selectJam(jam) {
    const url = new URL(window.location.href);
    url.searchParams.set('jam', jam);
    window.location.href = url.toString();
}

// Pembaruan otomatis daftar jam; peringatkan bila pilihan sudah diambil orang lain
const JAM_PILIH = @json($jam_pilih);
const KAPSTER_PILIH = @json($kapster_pilih);

function evaluasiPilihan(root) {
    const notice = document.getElementById('notice-live');
    const tombol = document.getElementById('btnKonfirmasi');
    let pesan = '';
    if (KAPSTER_PILIH && !root.querySelector('[data-kapster-id="' + KAPSTER_PILIH + '"]')) {
        pesan = 'Kapster yang kamu pilih sedang tidak tersedia. Silakan pilih kapster lain.';
    } else {
        const slot = root.querySelector('#live-slot [data-jam="' + JAM_PILIH + '"]');
        if (slot && slot.dataset.status !== 'ok') {
            pesan = 'Jam ' + JAM_PILIH + ' WIB sudah tidak tersedia (baru diambil pelanggan lain atau sudah lewat). Silakan pilih jam lain.';
        }
    }
    notice.textContent = pesan;
    notice.classList.toggle('hidden', pesan === '');
    tombol.disabled = pesan !== '';
}
evaluasiPilihan(document);
livePoll({
    selector: '#live-slot',
    interval: 4000,
    afterPoll: function (doc) { evaluasiPilihan(doc); }
});
</script>
@endsection
