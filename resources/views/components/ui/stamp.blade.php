@props(['label', 'status' => null])
<span class="inline-flex rounded-full px-2.5 py-1 text-[11px]/4 font-semibold whitespace-nowrap {{ App\Support\Status::classes($label, $status) }}">{{ $label }}</span>
