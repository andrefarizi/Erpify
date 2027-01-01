{{-- Baris jumlah. Yang terakhir ditulis besar. --}}
@props(['totals', 'live' => false])
<dl class="w-80 max-w-full space-y-2" @if ($live) data-totals @endif>
    @foreach ($totals as $label => $amount)
        @if ($loop->last)
            <div class="flex items-center justify-between border-t border-abu-300 pt-2.5"><dt class="font-semibold">{{ $label }}</dt><dd class="text-lg/[26px] font-bold">{{ rupiah($amount) }}</dd></div>
        @else
            <div class="flex justify-between"><dt class="text-abu-600">{{ $label }}</dt><dd>{{ rupiah($amount) }}</dd></div>
        @endif
    @endforeach
</dl>
