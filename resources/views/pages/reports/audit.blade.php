@extends('layouts.app')
@section('title', 'Riwayat perubahan')
@section('main')
<x-ui.head title="Riwayat perubahan" sub="Semua perubahan data tercatat dan tidak bisa dihapus." />
<div class="kartu overflow-x-auto p-2"><table class="tabel"><thead><tr><th>Waktu</th><th>Pelaku</th><th>Data</th><th>Yang berubah</th></tr></thead><tbody>
    @foreach ($rows as $r)
        @php([$old, $new] = [json_decode($r->old_data ?? '[]', true), json_decode($r->new_data ?? '[]', true)])
        <tr><td class="whitespace-nowrap">{{ tanggal($r->created_at, 'j M Y H.i') }}</td><td class="font-semibold">{{ $r->name ?? 'Sistem' }}</td>
            <td>{{ $r->table_name }} <span class="text-abu-600">{{ $new['number'] ?? $new['name'] ?? $old['number'] ?? $old['name'] ?? $r->row_id }}</span></td>
            <td class="max-w-xl break-words">@if ($r->action === 'INSERT') Dibuat @elseif ($r->action === 'DELETE') Dihapus @else @foreach (array_keys(array_filter($new, fn ($v, $k) => ($old[$k] ?? null) !== $v, ARRAY_FILTER_USE_BOTH)) as $k)<span class="block"><strong>{{ $k }}</strong>: {{ json_encode($old[$k] ?? null, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }} menjadi {{ json_encode($new[$k], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</span>@endforeach @endif</td></tr>
    @endforeach
</tbody></table></div>
{{ $rows->links('components.ui.pages') }}
@endsection
