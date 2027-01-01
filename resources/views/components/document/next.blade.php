@props(['doc', 'row', 'values', 'problem' => null])
@php
    // Tulisan seperti {jatuh_tempo} diganti isi dokumennya.
    $fill = fn (?string $text) => $text === null ? null : preg_replace_callback('/\{(\w+)\}/', fn ($m) => isset($doc->known[$m[1]]) ? $doc->known[$m[1]]->show($values[$m[1]] ?? null, true) : '-', $text);
    $text = match (true) {
        $row->state === $doc->next['status'] => $fill($doc->next['text']),
        $row->state === 'draft' => 'Dokumen masih draf. Periksa isinya, lalu tekan '.$doc->config['submit'].'.',
        $row->state === 'submitted' => $problem ?? 'Periksa isinya, lalu setujui atau tolak.',
        default => null,
    };
@endphp
@if ($row->state === 'void')<x-ui.alert tone="danger" title="Dokumen dibatalkan">{{ $row->void_reason }}</x-ui.alert>
@elseif ($text)<x-ui.alert title="Langkah berikutnya">{{ $text }}</x-ui.alert>@endif
