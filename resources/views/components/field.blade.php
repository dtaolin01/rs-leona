@props(['name', 'label', 'type' => 'text', 'value' => null, 'help' => null, 'options' => null, 'placeholder' => null, 'rows' => 3])
@php $id = 'f-'.$name; $current = old($name, $value); @endphp
<div class="field">
  <label for="{{ $id }}">{{ $label }}</label>
  @php $common = $attributes->merge(['class' => 'input'.($errors->has($name) ? ' bad' : ''), 'id' => $id, 'name' => $name] + ($errors->has($name) ? ['aria-invalid' => 'true', 'aria-describedby' => "$id-e"] : [])); @endphp
  @if ($options !== null)
    <select {{ $common }}>
      @if ($placeholder !== null)<option value="">{{ $placeholder }}</option>@endif
      @foreach ($options as $key => $text)<option value="{{ $key }}" @selected((string) $current === (string) $key)>{{ __($text) }}</option>@endforeach
    </select>
  @elseif ($type === 'textarea')
    <textarea {{ $common }} rows="{{ $rows }}" placeholder="{{ $placeholder }}">{{ $current }}</textarea>
  @else
    <input {{ $common }} type="{{ $type }}" value="{{ $current }}" placeholder="{{ $placeholder }}">
  @endif
  @if ($help)<p class="help">{{ $help }}</p>@endif
  @error($name)<p class="error" id="{{ $id }}-e">{{ $message }}</p>@enderror
</div>
