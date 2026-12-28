{{-- Tombol yang boleh ditekan pengguna untuk status dokumen saat ini --}}
@props(['doc', 'row', 'next' => null])
@php($go = fn ($action) => route('documents.transition', [$doc->type, $row->id, $action]))
@php($approval = $doc->flow === 'approval')
@if ($row->number)<button type="button" data-print class="tombol-putih"><x-ui.icon name="printer" />Cetak</button>@endif
@if (in_array($row->status, ['approved', 'posted'], true))@can($doc->ability('void'))<button type="button" data-dialog="batal" class="tombol-putih">Batalkan</button>@endcan @endif
@if ($row->status === 'draft')
    @can($doc->ability('create'))
        @unless ($row->number)<form method="post" action="{{ route('documents.destroy', [$doc->type, $row->id]) }}">@csrf @method('delete')<button class="tombol-putih">Hapus draf</button></form>@endunless
        <a href="{{ route('documents.edit', [$doc->type, $row->id]) }}" class="tombol-putih"><x-ui.icon name="pencil" />Ubah</a>
        @if ($approval)<form method="post" action="{{ $go('ajukan') }}">@csrf<button class="tombol-utama">Ajukan</button></form>@endif
        @if ($doc->flow === 'direct')<form method="post" action="{{ $go('selesaikan') }}">@csrf<button class="tombol-utama">{{ $doc->submitLabel() }}</button></form>@endif
    @endcan
    @if ($doc->flow === 'posting')@can($doc->ability('approve'))<form method="post" action="{{ $go('posting') }}">@csrf<button class="tombol-utama">Posting {{ $doc->one }}</button></form>@endcan @endif
@endif
@if ($row->status === 'submitted' && $row->created_by !== auth()->id())
    @can($doc->ability('approve'))
        <form method="post" action="{{ $go('revisi') }}">@csrf<button class="tombol-putih">Minta revisi</button></form>
        <form method="post" action="{{ $go('tolak') }}">@csrf<button class="tombol-putih">Tolak</button></form>
        <form method="post" action="{{ $go('setujui') }}">@csrf<button class="tombol-utama"><x-ui.icon name="check" />Setujui</button></form>
    @endcan
@endif
@php($canNext = $next && Gate::allows(App\Support\Modules::documents()[$next[0]]->ability('create')))
@if ($doc->isRecord && $row->status === 'approved')@can($doc->ability('create'))<form method="post" action="{{ $go('selesaikan') }}">@csrf<button class="{{ $canNext ? 'tombol-putih' : 'tombol-utama' }}">Tandai {{ lcfirst($doc->labels['posted']) }}</button></form>@endcan @endif
@if ($canNext)<a href="{{ route('documents.create', [$next[0], 'dari' => $row->id]) }}" class="tombol-utama">{{ $next[1] }}</a>@endif
