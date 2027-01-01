@props(['master', 'row', 'values', 'tab'])
<div class="kartu"><x-ui.empty :title="'Belum ada data '.lcfirst($tab)">Isinya muncul setelah {{ $master->one }} ini dipakai di transaksi.</x-ui.empty></div>
