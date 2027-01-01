{{-- Tombol yang boleh ditekan pengguna untuk status dokumen saat ini --}}
@props(['doc', 'row', 'problem' => null])
@php
    $can = fn ($ability) => Gate::allows($doc->ability($ability));
    $decide = $row->status === 'submitted' && $can('approve') && ! $problem;
    $finish = ($doc->isRecord || $doc->flow === 'send') && $row->status === 'approved' && $can('create');
    $buttons = []; // tulisan, aksi, alamat (kosong bila mengubah status dokumen ini)
    foreach ($row->state === $doc->next['status'] ? $doc->next['buttons'] : [] as $text => $rule) {
        [$kind, $target] = explode(':', $rule, 2) + [1 => ''];
        $url = match ($kind) {
            'buat' => Gate::allows(App\Support\Modules::documents()[$target]->ability('create')) ? route('documents.create', [$target, 'dari' => $row->number]) : null,
            'buka' => url($target).($target === '/perbandingan-harga' ? '?dari='.urlencode($row->number) : ''),
            'cetak' => route('documents.print', [$doc->type, $row->id]),
            'peta' => 'https://www.google.com/maps/search/?api=1&query='.urlencode($row->party_name ?? ''),
            'kabari' => 'https://wa.me/?text='.urlencode("$doc->title $row->number: ".route('documents.show', [$doc->type, $row->id])),
            default => null,
        };
        $allowed = match ($kind) {
            'setujui', 'tolak', 'revisi' => $decide, 'selesaikan' => $finish, default => $url !== null,
        };
        if ($allowed) {
            $buttons[] = [$text, $kind, $url];
        }
    }
    $kinds = array_column($buttons, 1);
    if ($decide && ! in_array('setujui', $kinds, true)) {
        $buttons = [['Tolak', 'tolak', null], ['Setujui', 'setujui', null]];
    } elseif ($row->status === 'draft' && $can('create')) {
        $buttons = [['Ubah', 'ubah', route('documents.edit', [$doc->type, $row->id])]];
        if (Gate::allows($doc->submitAbility())) {
            $buttons[] = [$doc->config['submit'], ['approval' => 'ajukan', 'send' => 'ajukan', 'posting' => 'posting', 'direct' => 'selesaikan'][$doc->flow], null];
        }
    } elseif ($finish && ! in_array('selesaikan', $kinds, true)) {
        array_unshift($buttons, ['Tandai '.lcfirst($doc->labels['posted']), 'selesaikan', null]);
    }
@endphp
@if ($row->number)<a href="{{ route('documents.print', [$doc->type, $row->id]) }}" class="grid size-10 place-items-center rounded-[10px] border border-abu-300 hover:bg-white" aria-label="Cetak"><x-ui.icon name="printer" /></a>@endif
@foreach ($buttons as [$text, $kind, $url])
    @php($class = $loop->last ? 'tombol-utama' : 'tombol-putih')
    @if ($url)<a href="{{ $url }}" class="{{ $class }}" @if (in_array($kind, ['kabari', 'peta'], true)) target="_blank" rel="noopener" @endif>{{ $text }}</a>
    @else<form method="post" action="{{ route('documents.transition', [$doc->type, $row->id, $kind]) }}">@csrf<button class="{{ $class }}">{{ $text }}</button></form>@endif
@endforeach
