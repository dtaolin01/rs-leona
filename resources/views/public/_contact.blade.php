<h2 style="margin-bottom:20px">{{ __('Hubungi Kami') }}</h2>
<dl class="dl">
  <div><dt>{{ __('Alamat') }}</dt><dd>{{ setting('address') }}</dd></div>
  <div><dt>{{ __('IGD 24 jam') }}</dt><dd>{{ setting('igd_phone') }}</dd></div>
  <div><dt>Call center</dt><dd>{{ setting('call_center') }}</dd></div>
  <div><dt>WhatsApp</dt><dd>{{ setting('whatsapp') }}</dd></div>
  <div><dt>Email</dt><dd>{{ setting('email') }}</dd></div>
</dl>
<a class="btn" style="margin-top:22px" href="https://www.google.com/maps/dir/?api=1&destination={{ urlencode(setting('maps_query') ?: setting('address')) }}" target="_blank" rel="noopener"><x-icon name="map-pin" /> {{ __('Petunjuk Arah') }}</a>
