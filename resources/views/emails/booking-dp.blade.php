<x-mail::message>
# DP Anda sudah kami terima

Halo {{ $booking->customer->name }}, terima kasih! Jadwal foto Anda sudah terkunci.

**Kode booking: {{ $booking->code }}**

- Layanan: {{ $booking->package->service->name }} – {{ $booking->package->name }}
- Fotografer: {{ $booking->photographer->name }}
- Jadwal: {{ $booking->booking_date->locale('id')->translatedFormat('l, j F Y') }}, {{ substr($booking->start_time, 0, 5) }}–{{ substr($booking->end_time, 0, 5) }} WIB
- Lokasi: {{ $booking->location_type === 'outdoor' ? $booking->location_address : 'Studio Rumah Foto' }}

<x-mail::table>
| | |
|:--|--:|
| Total | {{ \App\Support\Rupiah::format($booking->total_price) }} |
| DP dibayar | {{ \App\Support\Rupiah::format($booking->paid_amount) }} |
| **Sisa dibayar di studio** | **{{ \App\Support\Rupiah::format($booking->balanceDue()) }}** |
</x-mail::table>

Sisa pembayaran dilunasi saat Anda datang ke Rumah Foto (tunai, transfer, QRIS, atau kartu). Tunjukkan kode booking di atas kepada staf kami.

Sampai jumpa di sesi foto,<br>
{{ config('app.name') }}
</x-mail::message>
