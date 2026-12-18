{{-- Scanner barcode kamera. Wasm ikut public/build supaya terbawa saat deploy. --}}
<script>window.MAILING_SCANNER_WASM = @json(\Illuminate\Support\Facades\Vite::asset('resources/vendor/zxing/zxing_reader.wasm'));</script>
@vite('resources/js/mailing-scanner.js')
