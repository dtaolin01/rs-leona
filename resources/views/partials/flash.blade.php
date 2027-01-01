@if (session('success'))<div class="flash success" role="status"><x-icon name="circle-check" /> {{ session('success') }}</div>@endif
@if (session('info'))<div class="flash" role="status"><x-icon name="info" /> {{ session('info') }}</div>@endif
@if (session('error'))<div class="flash error-box" role="alert"><x-icon name="triangle-alert" /> {{ session('error') }}</div>@endif
