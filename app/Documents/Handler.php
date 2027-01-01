<?php

namespace App\Documents;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/** Bagian yang berbeda antara dokumen stok dan dokumen umum. Sisanya ada di DocumentController. */
interface Handler
{
    /** Formulir kosong, atau yang sudah diisi dari dokumen bernomor $from. */
    public function create(DocumentType $doc, string $from): View|RedirectResponse;

    public function edit(DocumentType $doc, object $row): View;

    /** @return array{0: array, 1: array} kolom dokumen dan baris-barisnya, siap disimpan */
    public function validated(Request $request, DocumentType $doc, ?object $row): array;

    /** @return list<array<string, mixed>> baris dokumen dengan nama isian yang sama seperti di config */
    public function lines(DocumentType $doc, int $id): array;

    /** @return array<string, Collection> perjalanan dokumen: jenis => dokumen yang sudah dibuat */
    public function chain(DocumentType $doc, object $row): array;
}
