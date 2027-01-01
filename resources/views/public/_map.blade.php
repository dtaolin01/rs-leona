<div class="map">
@if ($q = setting('maps_query'))
  <iframe src="https://maps.google.com/maps?q={{ urlencode($q) }}&output=embed" title="Peta lokasi RS Leona" loading="lazy" referrerpolicy="no-referrer"></iframe>
@else
  <svg viewBox="0 0 700 380" preserveAspectRatio="xMidYMid slice" role="img" aria-label="Ilustrasi peta">
    <path fill="#E2EAF4" d="M0 0h700v380H0z"/>
    <g fill="#CFDCEB"><path d="M20 20h150v90H20zM210 20h120v90H210zM20 150h90v90H20zM420 190h110v70H420zM570 150h110v110H570zM210 300h170v60H210z"/></g>
    <path d="M420 20h250v90H420z" fill="#CBE0D3"/>
    <g stroke="#fff" fill="none"><path d="M0 130h700M190 0v380M400 0v380" stroke-width="22"/><path d="M0 330c160-90 300-90 700-40M550 130v250" stroke-width="14"/></g>
    <path d="M292 250c0 0-46-44-46-78a46 46 0 0 1 92 0c0 34-46 78-46 78Z" fill="#203B69"/><path d="M286 152h12v14h14v12h-14v14h-12v-14h-14v-12h14z" fill="#DC9848"/>
  </svg>
@endif
</div>
