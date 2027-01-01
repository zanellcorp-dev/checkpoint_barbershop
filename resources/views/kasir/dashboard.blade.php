@extends('layouts.app')

@section('content')

<div class="max-w-6xl mx-auto px-6 py-8">
    <div class="flex flex-wrap items-center justify-between gap-4 mb-6">
        <div>
            <h1 class="font-serif-title text-3xl font-bold text-gray-900">Dashboard Kasir</h1>
            <p class="text-xs text-gray-500 mt-1">{{ tanggal_id(date('Y-m-d')) }}</p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('kasir.stok') }}" class="px-4 py-2.5 rounded-lg bg-white border border-gray-200 hover:bg-gray-50 text-xs font-semibold text-gray-700">
                Stok Produk
            </a>
        </div>
    </div>

    @if($msg)
        <div class="mb-6 p-3 rounded-lg bg-green-50 border border-green-200 text-xs text-green-700">{{ $msg }}</div>
    @endif
    @if($error)
        <div class="mb-6 p-3 rounded-lg bg-red-50 border border-red-200 text-xs text-red-700">{{ $error }}</div>
    @endif

@php
    $map = [];
    foreach ($walkin_per_kapster as $wk) {
        $map[(string)$wk['id']] = ['nama' => $wk['kapster'], 'intervals' => $wk['intervals']];
    }
@endphp
    <!-- Bagian yang diperbarui otomatis (polling) -->
    <div id="live-kasir">
    <script type="application/json" id="data-jadwal">@json($map)</script>

    <!-- 3 Kartu Ringkasan -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
        <div class="bg-white rounded-xl border border-gray-200 p-6 shadow-sm">
            <div class="text-xs text-gray-500 mb-2">Total Pendapatan Lunas</div>
            <div class="text-2xl font-bold text-gray-900">{{ rupiah($total_pendapatan) }}</div>
        </div>
        <div class="bg-white rounded-xl border border-gray-200 p-6 shadow-sm">
            <div class="text-xs text-gray-500 mb-2">Transaksi Selesai</div>
            <div class="text-2xl font-bold text-gray-900">{{ $trx_selesai }}</div>
        </div>
        <div class="bg-white rounded-xl border border-gray-200 p-6 shadow-sm">
            <div class="text-xs text-gray-500 mb-2">Antrean Menunggu</div>
            <div class="text-2xl font-bold text-gray-900">{{ $antrean_menunggu }}</div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8 items-start">
        <!-- Kolom Kiri: Semua Antrean Aktif & Transaksi Terakhir -->
        <div class="lg:col-span-2 space-y-6">
            @if($antrean_aktif->isNotEmpty())
                @foreach($antrean_aktif as $tb)
                @php $terdampak = \App\Services\PenggantiKapster::terdampak($tb); @endphp
                <div class="bg-white rounded-xl border {{ $terdampak ? 'border-red-300' : 'border-gray-200' }} p-6 shadow-sm transition"
                     data-terdampak="{{ $terdampak ? 1 : 0 }}"
                     data-antrean-id="{{ $tb['id'] }}" data-tipe="{{ $tb['tipe_kunjungan'] }}"
                     data-nama="{{ $tb['nama_pelanggan'] }}" data-jam="{{ $tb['jam_mulai'] }}">
                    <div class="flex justify-between items-start mb-4">
                        <div>
                            <span class="text-[10px] font-bold text-[#1D4E89] uppercase tracking-wider">Antrean Aktif • {{ $tb['kode_trx'] }}</span>
                            <h2 class="font-bold text-base text-gray-900 mt-0.5">{{ $tb['nama_pelanggan'] }}</h2>
                        </div>
                        <span class="text-xl font-bold text-gray-900">{{ rupiah($tb['total_bayar']) }}</span>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 items-center pb-5 border-b border-gray-100 text-xs">
                        <div>
                            <div class="text-gray-400">Layanan & Barber:</div>
                            <div class="font-bold text-gray-900 mt-0.5">{{ $tb['nama_layanan'] ?? '-' }} ({{ $tb['durasi'] }} menit)</div>
                            <div class="text-gray-500 mt-1">Barber: <strong class="text-gray-800">{{ $tb['nama_kapster'] ?? 'Siapapun yang tersedia' }}</strong></div>
                        </div>
                        <div class="sm:text-right">
                            <div class="text-gray-400">Jadwal & Status:</div>
                            <div class="font-semibold text-gray-800 mt-0.5">{{ date('d M Y', strtotime($tb['tanggal'])) }} • {{ $tb['jam_mulai'] }} WIB</div>
                            <div class="mt-1 flex sm:justify-end gap-2">
                                <span class="px-2.5 py-0.5 rounded text-[11px] font-semibold bg-blue-100 text-blue-800">{{ $tb['status_layanan'] }}</span>
                                <span class="px-2.5 py-0.5 rounded text-[11px] font-semibold {{ $tb['status_bayar'] == 'Lunas' ? 'bg-green-100 text-green-700' : 'bg-yellow-100 text-yellow-700' }}">{{ $tb['status_bayar'] }}</span>
                            </div>
                        </div>
                    </div>

                    @if($terdampak)
                    <div class="mt-4 p-3 rounded-lg bg-red-50 border border-red-200 text-xs text-red-700">
                        <div class="font-semibold">Kapster {{ $tb['nama_kapster'] }} sedang {{ strtolower($tb->kapster->status) }}. Antrean ini harus dipindahkan atau dibatalkan.</div>
                        @if(($pengganti[$tb['id']] ?? collect())->isNotEmpty())
                            <form method="POST" action="{{ route('kasir.ganti-kapster', $tb['id']) }}" class="mt-2 flex flex-wrap items-center gap-2">
                                @csrf
                                <select name="kapster_id" class="px-2 py-1.5 border border-red-200 rounded-lg bg-white text-gray-800">
                                    @foreach($pengganti[$tb['id']] as $kp)
                                        <option value="{{ $kp->id }}">{{ $kp->nama }}</option>
                                    @endforeach
                                </select>
                                <button type="submit" class="bg-red-600 hover:bg-red-700 text-white px-3 py-1.5 rounded-lg font-semibold transition">Ganti kapster</button>
                            </form>
                        @else
                            <div class="mt-1">Tidak ada kapster lain yang kosong pada jam {{ $tb['jam_mulai'] }} WIB. Minta pelanggan menunggu sampai ada yang kosong, atau batalkan antrean.</div>
                        @endif
                    </div>
                    @endif

                    <div class="pt-4 flex flex-wrap items-center justify-between gap-4">
                        <div class="text-xs">
                            <span class="text-gray-400">WhatsApp:</span> <span class="font-medium text-gray-800">{{ $tb['no_wa'] ?: '-' }}</span>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            @if($tb['status_layanan'] === 'Menunggu')
                                @php [$boleh_mulai, $buka_pada] = $tb->statusMulaiLayanan(); @endphp
                                @if($terdampak)
                                <button type="button" disabled title="Ganti kapster terlebih dahulu" class="bg-gray-200 text-gray-400 px-5 py-2 rounded-lg text-xs font-semibold cursor-not-allowed">
                                    Mulai Dilayani • ganti kapster dulu
                                </button>
                                @elseif($boleh_mulai)
                                <form method="POST" action="{{ route('kasir.mulai', $tb['id']) }}">
                                    @csrf
                                    <button type="submit" class="btn-primary px-5 py-2 rounded-lg text-xs font-semibold">
                                        Mulai Dilayani →
                                    </button>
                                </form>
                                @else
                                <button type="button" disabled title="Booking dapat dimulai {{ \App\Support\Jam::TOLERANSI_MULAI_MENIT }} menit sebelum jam booking" class="bg-gray-200 text-gray-400 px-5 py-2 rounded-lg text-xs font-semibold cursor-not-allowed">
                                    Mulai Dilayani • buka {{ $buka_pada }}
                                </button>
                                @endif
                                <form method="POST" action="{{ route('kasir.batalkan', $tb['id']) }}" onsubmit="return confirm('Batalkan antrean ini (pelanggan tidak datang / batal)?')">
                                    @csrf
                                    <button type="submit" class="bg-red-50 hover:bg-red-100 text-red-600 px-4 py-2 rounded-lg text-xs font-semibold transition">
                                        Batalkan
                                    </button>
                                </form>
                            @elseif($tb['status_layanan'] === 'Sedang Dilayani')
                                <button type="button" onclick="openBayarModal({{ (int)$tb['id'] }}, {{ js_attr($tb['kode_trx']) }}, {{ (int)$tb['total_bayar'] }})" class="bg-blue-50 hover:bg-blue-100 text-[#1D4E89] px-4 py-2 rounded-lg text-xs font-semibold transition">
                                    + Tambah Produk
                                </button>
                                <form method="POST" action="{{ route('kasir.selesai', $tb['id']) }}">
                                    @csrf
                                    <button type="submit" class="bg-green-600 hover:bg-green-700 text-white px-5 py-2 rounded-lg text-xs font-semibold transition">
                                        Selesai & Bayar Tunai ✓
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>
                </div>
                @endforeach
            @else
                <div class="bg-white rounded-xl border border-gray-200 p-8 text-center text-gray-500 text-xs">
                    Tidak ada antrean aktif saat ini.
                </div>
            @endif

            <!-- Transaksi Terakhir -->
            <div class="bg-white rounded-xl border border-gray-200 p-6 shadow-sm">
                <div class="flex justify-between items-center mb-4">
                    <h2 class="font-bold text-base text-gray-900">Riwayat Transaksi Terakhir</h2>
                    <a href="{{ route('kasir.riwayat') }}" class="text-xs text-[#1D4E89] font-semibold hover:underline flex items-center gap-1">
                        Lihat Riwayat &gt;
                    </a>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead>
                            <tr class="text-gray-400 border-b border-gray-100">
                                <th class="pb-3 font-medium">Kode</th>
                                <th class="pb-3 font-medium">Pelanggan</th>
                                <th class="pb-3 font-medium">Layanan</th>
                                <th class="pb-3 font-medium">Waktu</th>
                                <th class="pb-3 font-medium">Jumlah</th>
                                <th class="pb-3 font-medium">Status</th>
                                <th class="pb-3 text-right font-medium">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach($transaksi_terakhir as $t)
                                <tr>
                                    <td class="py-3.5 font-semibold text-gray-800">{{ $t['kode_trx'] }}</td>
                                    <td class="py-3.5 font-medium text-gray-900">{{ $t['nama_pelanggan'] }}</td>
                                    <td class="py-3.5 text-gray-600">{{ $t['nama_layanan'] ?? '-' }}</td>
                                    <td class="py-3.5 text-gray-500">{{ date('d M', strtotime($t['tanggal'])) }} • {{ $t['jam_mulai'] }}</td>
                                    <td class="py-3.5 font-semibold text-gray-900">{{ rupiah($t['total_bayar']) }}</td>
                                    <td class="py-3.5 space-x-1">
                                        <span class="px-2 py-0.5 rounded text-[10px] font-semibold bg-gray-100 text-gray-700">{{ $t['status_layanan'] }}</span>
                                        <span class="px-2 py-0.5 rounded text-[10px] font-semibold {{ $t['status_bayar'] == 'Lunas' ? 'bg-green-100 text-green-700' : 'bg-yellow-100 text-yellow-700' }}">{{ $t['status_bayar'] }}</span>
                                    </td>
                                    <td class="py-3.5 text-right">
                                        @if($t['status_bayar'] === 'Lunas')
                                            @php
                                                $prods = $produk_trx[$t['id']] ?? [];
                                                $sum_prod = 0;
                                                foreach ($prods as $pp) { $sum_prod += (int)preg_replace('/\D/', '', $pp['subtotal']); }
                                                $harga_layanan = max(0, (int)$t['total_bayar'] - $sum_prod);
                                            @endphp
                                            <button type="button" onclick="cetakStrukBaris(
                                                {{ js_attr($t['kode_trx']) }},
                                                {{ js_attr(date('d/m/Y H:i', strtotime($t['tanggal'] . ' ' . str_replace('.', ':', $t['jam_mulai'])))) }},
                                                {{ js_attr($t['nama_pelanggan']) }},
                                                {{ js_attr($t['nama_layanan'] ?? '-') }},
                                                {{ js_attr($t['nama_kapster'] ?? 'Standar') }},
                                                {{ js_attr(rupiah($t['total_bayar'])) }},
                                                {{ js_attr(rupiah($harga_layanan)) }},
                                                {{ js_attr($prods) }}
                                            )" class="px-2.5 py-1 rounded bg-blue-50 hover:bg-blue-100 text-[#1D4E89] font-semibold transition">
                                                Cetak Struk
                                            </button>
                                        @elseif($t['status_layanan'] === 'Dibatalkan')
                                            <span class="text-gray-400 italic text-[11px]">Dibatalkan</span>
                                        @else
                                            <span class="text-gray-400 italic text-[11px]">Belum lunas</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Kolom Kanan: Daftar Antrean Walk-In & Kunci Kapster -->
        <div class="bg-white rounded-xl border border-gray-200 p-6 shadow-sm space-y-4">
            <div class="flex items-center justify-between gap-2">
                <h2 class="font-bold text-base text-gray-900">Daftar Antrean Walk-In</h2>
                <span class="text-[10px] font-semibold text-[#1D4E89] bg-blue-50 px-2 py-0.5 rounded">Slot {{ $slot_acuan }} WIB</span>
            </div>
            <button type="button" onclick="bukaWalkinKapster('', {{ js_attr($slot_acuan) }})" class="btn-primary w-full text-xs font-semibold px-3.5 py-2 rounded-lg">
                + Catat Pelanggan Walk-In
            </button>
            <p class="text-[11px] text-gray-400">Kapster sibuk (booking/aktif) terkunci di slot ini. Pilih kapster lain yang kosong.</p>
            <div class="space-y-4 text-xs">
                @foreach($walkin_per_kapster as $wk)
                    <div class="border {{ $wk['terkunci'] ? 'border-red-100 bg-red-50/30' : 'border-gray-100 bg-[#F8FAFC]' }} rounded-lg p-3">
                        <div class="flex items-center justify-between gap-2 mb-2">
                            <div class="font-bold text-gray-900">{{ $wk['kapster'] }}</div>
                            @if($wk['terkunci'])
                                <span class="px-2 py-0.5 rounded text-[10px] font-semibold bg-red-100 text-red-700">Terkunci</span>
                            @else
                                <span class="px-2 py-0.5 rounded text-[10px] font-semibold bg-green-100 text-green-700">Kosong</span>
                            @endif
                        </div>
                        @if($wk['terkunci'])
                            <div class="text-[10px] text-red-700 mb-2">{{ $wk['alasan_kunci'] }}</div>
                        @endif
                        @if($wk['items']->isNotEmpty())
                            <ul class="space-y-1.5 mb-2">
                                @foreach($wk['items'] as $item)
                                    <li class="flex justify-between text-[11px] text-gray-700">
                                        <span>{{ $item['nama_pelanggan'] }} ({{ $item['jam_mulai'] }})</span>
                                        <span class="text-yellow-700 font-semibold">Menunggu</span>
                                    </li>
                                @endforeach
                            </ul>
                        @else
                            <div class="text-[11px] text-gray-400 mb-2">Jadwal kosong</div>
                        @endif
                        <div class="flex items-center justify-between pt-2 border-t border-gray-200/70 text-[10px]">
                            @if($wk['terkunci'])
                                <span class="text-gray-500">Kosong: <strong>{{ $wk['slot_kosong'] ? ($wk['slot_kosong'] . ' WIB') : 'Penuh' }}</strong></span>
                            @else
                                <span class="text-green-700 font-medium">Siap walk-in</span>
                                <button type="button" onclick="bukaWalkinKapster({{ js_attr((string)$wk['id']) }}, {{ js_attr($slot_acuan) }})" class="px-2.5 py-1 rounded bg-[#1D4E89] hover:bg-[#153a6b] text-white font-semibold transition">Pilih Walk-In</button>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
            <div class="bg-[#EDF2F7] text-gray-700 text-xs font-semibold px-4 py-3 rounded-lg mt-4">
                Total kas lunas hari ini: {{ rupiah($kas_hari_ini) }}
            </div>
        </div>
    </div>
    </div>
</div>

<!-- Modal Walk-in -->
<div id="modalWalkin" class="hidden fixed inset-0 bg-black/50 flex items-center justify-center p-4 z-50">
    <div class="bg-white rounded-xl max-w-md w-full p-6">
        <h3 class="font-serif-title text-xl font-bold mb-3">Catat Pelanggan Walk-In</h3>
        <form method="POST" action="{{ route('kasir.walkin') }}" class="space-y-3 text-xs">
            @csrf
            <div>
                <label class="block mb-1 font-medium text-gray-700">Nama Pelanggan</label>
                <input type="text" name="nama_pelanggan" placeholder="Opsional (default: Walk-In)" class="w-full px-3 py-2 border rounded-lg">
            </div>
            <div>
                <label class="block mb-1 font-medium text-gray-700">Nomor WhatsApp</label>
                <input type="text" name="no_wa" inputmode="numeric" pattern="[0-9]{1,15}" maxlength="15" oninput="this.value=this.value.replace(/[^0-9]/g,'').slice(0,15)" placeholder="Opsional (0812...)" class="w-full px-3 py-2 border rounded-lg">
            </div>
            <div>
                <label class="block mb-1 font-medium text-gray-700">Pilih Layanan</label>
                <select name="layanan_id" id="walkinLayanan" onchange="syncWalkinLock()" class="w-full px-3 py-2 border rounded-lg">
                    @foreach($layanan_list as $l)
                        <option value="{{ $l['id'] }}" data-durasi="{{ (int)$l['durasi'] }}">{{ $l['nama'] }} ({{ (int)$l['durasi'] }} mnt • {{ rupiah($l['harga']) }})</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block mb-1 font-medium text-gray-700">Jam Kedatangan</label>
                <select name="jam_kedatangan" id="walkinJam" onchange="syncWalkinLock()" class="w-full px-3 py-2 border rounded-lg">
                    @foreach(\App\Support\Jam::SLOT as $sl)
                        <option value="{{ $sl }}" {{ $sl === $slot_acuan ? 'selected' : '' }}>{{ $sl }} WIB</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block mb-1 font-medium text-gray-700">Pilih Kapster</label>
                <select name="kapster_id" id="walkinKapster" onchange="syncWalkinLock()" class="w-full px-3 py-2 border rounded-lg">
                    @foreach($walkin_per_kapster as $wk)
                        <option value="{{ (string)$wk['id'] }}">{{ $wk['kapster'] }}</option>
                    @endforeach
                </select>
                <p id="walkinLockInfo" class="text-[11px] text-gray-500 mt-1"></p>
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="document.getElementById('modalWalkin').classList.add('hidden')" class="px-4 py-2 text-gray-500">Batal</button>
                <button type="submit" class="btn-primary px-4 py-2 rounded-lg font-semibold">Simpan Antrean</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Tambah Produk Saat Pembayaran -->
<div id="modalBayarProduk" class="hidden fixed inset-0 bg-black/50 flex items-center justify-center p-4 z-[999]">
    <div class="bg-white rounded-xl max-w-md w-full p-6">
        <h3 class="font-serif-title text-xl font-bold mb-1">Pembayaran & Tambah Produk</h3>
        <p id="bayarTrxInfo" class="text-xs text-gray-500 mb-1"></p>
        <p class="text-[11px] text-gray-400 mb-4">Menekan tombol hijau akan menyelesaikan layanan dan mencatat pembayaran tunai (termasuk produk yang dipilih).</p>
        <form method="POST" id="formBayar" action="" class="space-y-3 text-xs">
            @csrf
            <div>
                <label class="block mb-1 font-medium text-gray-700">Produk Tambahan (Opsional)</label>
                <select name="produk_id" class="w-full px-3 py-2 border rounded-lg">
                    <option value="0">-- Tanpa produk tambahan --</option>
                    @foreach($produk_list as $p)
                        <option value="{{ (int)$p['id'] }}">{{ $p['nama'] }} ({{ rupiah($p['harga']) }} • Stok: {{ (int)$p['stok'] }})</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block mb-1 font-medium text-gray-700">Jumlah Produk</label>
                <input type="number" name="qty_produk" id="qtyProdukInput" min="1" value="1" class="w-full px-3 py-2 border rounded-lg">
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="closeBayarModal()" class="px-4 py-2 text-gray-500">Batal</button>
                <button type="submit" class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-lg font-semibold">Selesai & Bayar Tunai ✓</button>
            </div>
        </form>
    </div>
</div>

<!-- Area Struk Tersembunyi Khusus untuk Cetak (CSS Print) -->
<div id="print-area" class="hidden">
    <div style="font-family: 'Courier New', Courier, monospace; font-size: 12px; width: 280px; margin: 0 auto; padding: 10px; color: #000;">
        <div style="text-align: center; font-weight: bold; font-size: 14px;">CHECKPOINT BARBERSHOP</div>
        <div style="text-align: center; font-size: 10px;">Jl. Otto Iskandardinata No.56, Subang</div>
        <div style="border-bottom: 1px dashed #000; margin: 8px 0;"></div>
        <div>No. Transaksi: <span id="p-kode"></span></div>
        <div>Waktu: <span id="p-waktu"></span></div>
        <div>Pelanggan: <span id="p-pelanggan"></span></div>
        <div>Kasir: {{ auth()->user()->nama ?? 'Kasir' }}</div>
        <div style="border-bottom: 1px dashed #000; margin: 8px 0;"></div>
        <div style="font-weight: bold;">LAYANAN:</div>
        <div style="display: flex; justify-content: space-between;">
            <span id="p-layanan"></span>
            <span id="p-total1"></span>
        </div>
        <div id="p-produk-wrap"></div>
        <div>Kapster: <span id="p-kapster"></span></div>
        <div style="border-bottom: 1px dashed #000; margin: 8px 0;"></div>
        <div style="display: flex; justify-content: space-between; font-weight: bold; font-size: 13px;">
            <span>TOTAL:</span>
            <span id="p-total2"></span>
        </div>
        <div style="border-bottom: 1px dashed #000; margin: 8px 0;"></div>
        <div style="text-align: center; margin-top: 10px; font-size: 11px;">Terima kasih atas kunjungan Anda!</div>
    </div>
</div>

<style>
@@media print {
    body * { visibility: hidden; }
    #print-area, #print-area * { visibility: visible; }
    #print-area { position: absolute; left: 0; top: 0; width: 100%; display: block !important; }
}
</style>

<script src="{{ asset('js/live-poll.js') }}"></script>
<script>
// Jadwal kapster dibaca dari elemen #data-jadwal yang ikut diperbarui otomatis
function jadwalKapster() {
    try { return JSON.parse(document.getElementById('data-jadwal').textContent); } catch (e) { return {}; }
}

function jamKeMenitJs(j) {
    const p = String(j || '00.00').replace(':', '.').split('.');
    return (parseInt(p[0] || '0', 10) * 60) + parseInt(p[1] || '0', 10);
}

function syncWalkinLock() {
    const selK = document.getElementById('walkinKapster');
    const selJ = document.getElementById('walkinJam');
    const selL = document.getElementById('walkinLayanan');
    const info = document.getElementById('walkinLockInfo');
    if (!selK || !selJ || !selL || !selK.options.length) return;

    const KAPSTER_JADWAL = jadwalKapster();
    const start = jamKeMenitJs(selJ.value);
    const dur = parseInt(selL.options[selL.selectedIndex]?.dataset.durasi || '30', 10);
    const end = start + Math.max(1, dur);

    let firstFree = -1;
    let curLocked = false;

    Array.from(selK.options).forEach((opt, idx) => {
        const key = String(opt.value);
        const data = KAPSTER_JADWAL[key] || { nama: opt.textContent, intervals: [] };
        const bentrok = (data.intervals || []).find(iv => start < iv.end && end > iv.start);
        if (bentrok) {
            opt.disabled = true;
            opt.textContent = `${data.nama} (Terkunci • ${bentrok.jam_mulai}–${bentrok.jam_selesai} WIB)`;
            if (idx === selK.selectedIndex) curLocked = true;
        } else {
            opt.disabled = false;
            opt.textContent = `${data.nama} (Kosong)`;
            if (firstFree === -1) firstFree = idx;
        }
    });

    if (curLocked && firstFree !== -1) selK.selectedIndex = firstFree;
    if (info) {
        if (firstFree === -1) {
            info.textContent = 'Semua kapster terkunci di jam ini. Geser Jam Kedatangan, atau minta pelanggan menunggu sampai ada kapster yang kosong.';
            info.className = 'text-[11px] text-red-700 font-medium mt-1';
        } else {
            info.textContent = 'Kapster yang terkunci tidak bisa dipilih di rentang jam ini.';
            info.className = 'text-[11px] text-gray-500 mt-1';
        }
    }
}

function bukaWalkinKapster(kapsterId, slotJam) {
    const modal = document.getElementById('modalWalkin');
    const selK = document.getElementById('walkinKapster');
    const selJ = document.getElementById('walkinJam');
    if (!modal || !selK) return;

    if (selJ && slotJam) selJ.value = String(slotJam);
    syncWalkinLock();

    if (kapsterId !== undefined && kapsterId !== null && kapsterId !== '') {
        const targetId = String(kapsterId);
        const opt = Array.from(selK.options).find(o => String(o.value) === targetId && !o.disabled);
        if (opt) {
            selK.value = opt.value;
            syncWalkinLock();
        }
    }

    modal.classList.remove('hidden');
}

function openBayarModal(id, kode, total) {
    const modal = document.getElementById('modalBayarProduk');
    const formBayar = document.getElementById('formBayar');
    const infoEl = document.getElementById('bayarTrxInfo');
    if (!modal || !formBayar || !infoEl) return;
    formBayar.action = @json(url('/kasir/antrean')) + '/' + encodeURIComponent(id) + '/selesai';
    infoEl.textContent = kode + ' • Tagihan awal: Rp' + Number(total).toLocaleString('id-ID');
    modal.classList.remove('hidden');
}
function closeBayarModal() {
    document.getElementById('modalBayarProduk')?.classList.add('hidden');
}
function cetakStrukBaris(kode, waktu, pelanggan, layanan, kapster, total, hargaLayanan, produk) {
    document.getElementById('p-kode').innerText = kode;
    document.getElementById('p-waktu').innerText = waktu;
    document.getElementById('p-pelanggan').innerText = pelanggan;
    document.getElementById('p-layanan').innerText = layanan;
    document.getElementById('p-kapster').innerText = kapster;
    document.getElementById('p-total1').innerText = hargaLayanan || total;
    const wrap = document.getElementById('p-produk-wrap');
    wrap.innerHTML = '';
    (produk || []).forEach(function (p) {
        const row = document.createElement('div');
        row.style.display = 'flex';
        row.style.justifyContent = 'space-between';
        const a = document.createElement('span');
        a.textContent = p.nama + ' x' + p.qty;
        const b = document.createElement('span');
        b.textContent = p.subtotal;
        row.appendChild(a);
        row.appendChild(b);
        wrap.appendChild(row);
    });
    document.getElementById('p-total2').innerText = total;
    window.print();
}
document.addEventListener('DOMContentLoaded', syncWalkinLock);

// Pembaruan otomatis: antrean, ringkasan, dan status walk-in diperbarui tiap 3 detik
let antreanBaru = [];
livePoll({
    selector: '#live-kasir',
    interval: 3000,
    beforeSwap: function (lama, baru) {
        const dulu = {};
        lama.querySelectorAll('[data-antrean-id]').forEach(e => { dulu[e.dataset.antreanId] = e.dataset.terdampak; });
        baru.querySelectorAll('[data-antrean-id]').forEach(e => {
            if (e.dataset.terdampak === '1' && dulu[e.dataset.antreanId] === '0') {
                liveToast('Kapster berhalangan: antrean ' + e.dataset.nama + ' (' + e.dataset.jam + ' WIB) perlu dipindahkan');
            }
        });
        const idLama = new Set(Array.from(lama.querySelectorAll('[data-antrean-id]')).map(e => e.dataset.antreanId));
        antreanBaru = Array.from(baru.querySelectorAll('[data-antrean-id]')).filter(e => !idLama.has(e.dataset.antreanId));
        antreanBaru.filter(e => e.dataset.tipe === 'Booking').forEach(e => {
            liveToast('Booking baru masuk: ' + e.dataset.nama + ' • ' + e.dataset.jam + ' WIB');
        });
    },
    afterPoll: function (doc, berubah) {
        if (!berubah) { return; }
        antreanBaru.forEach(function (e) {
            const kartu = document.querySelector('#live-kasir [data-antrean-id="' + e.dataset.antreanId + '"]');
            if (!kartu) { return; }
            kartu.classList.add('ring-2', 'ring-[#1D4E89]');
            setTimeout(function () { kartu.classList.remove('ring-2', 'ring-[#1D4E89]'); }, 8000);
        });
        antreanBaru = [];
        syncWalkinLock();
    }
});
</script>
@endsection
