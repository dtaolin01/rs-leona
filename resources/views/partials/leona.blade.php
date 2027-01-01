<p class="leona-hint" hidden>{{ __('Ada yang bisa dibantu? Tanya Leona AI') }}</p>
<section class="leona" role="dialog" aria-label="Leona AI" data-url="{{ route('leona.chat') }}" data-user="{{ auth('patient')->id() ?? 'tamu' }}" hidden>
  <div class="leona-head">
    <img src="{{ asset('img/logo.png') }}" alt="">
    <div><b>Leona AI</b><small>{{ __('Asisten virtual RS Leona') }}</small></div>
    <button type="button" data-close aria-label="Tutup chat"><x-icon name="x" /></button>
  </div>
  <div class="leona-log" aria-live="polite"></div>
  <div class="leona-quick">
    @foreach (['Cari dokter anak', 'Cara buat janji temu', 'Bisa pakai BPJS?', 'Jam besuk', 'Info IGD'] as $q)<button type="button" class="chip">{{ $q }}</button>@endforeach
  </div>
  <form>
    <label class="skip" for="leona-input">Pesan</label>
    <input class="input" id="leona-input" maxlength="500" autocomplete="off" placeholder="{{ __('Ketik pertanyaan Anda') }}">
    <button type="submit" aria-label="Kirim"><x-icon name="send" /></button>
  </form>
  <p class="leona-note">{{ __('Leona AI bisa keliru dan bukan pengganti diagnosis dokter. Darurat? Hubungi IGD :phone.', ['phone' => setting('igd_phone')]) }}</p>
</section>
<button type="button" class="leona-btn" aria-expanded="false" aria-label="{{ __('Tanya Leona AI') }}"><img src="{{ asset('img/logo.png') }}" alt=""><span>{{ __('Tanya Leona AI') }}</span></button>
<script src="{{ asset('js/leona.js') }}" defer></script>
