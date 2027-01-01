{{-- Kotak lebar: ikon, judul, keterangan, dan tulisan tautan --}}
@props(['tile'])
<x-bento.tile :href="$tile['href']" :size="$tile['size']" class="justify-between gap-4">
    <span class="flex gap-4"><span class="grid size-10 shrink-0 place-items-center rounded-[10px] bg-brand-50 text-brand-600"><x-ui.icon :name="$tile['icon']" class="size-[22px]" /></span><span class="min-w-0"><span class="block text-[17px]/6 font-semibold">{{ $tile['label'] }}</span><span class="mt-1 block text-abu-600">{{ $tile['note'] }}</span></span></span>
    <span class="font-semibold text-brand-600">{{ $tile['link'] }}</span>
</x-bento.tile>
