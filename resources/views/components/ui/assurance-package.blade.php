@props(['package'])
<details class="disclosure-panel mb-5" data-assurance-package>
<summary>{{ $package['name'] }} — referensi paket</summary>
<p><strong>Package type:</strong> {{ $package['type'] }} · <strong>ST:</strong> {{ $package['st_type'] }}</p>
<p class="ui-muted text-sm">Referensi target evaluasi, bukan klaim bahwa produk telah lulus sertifikasi. Bukti ADV, AGD, ALC, ATE dan AVA dikelola sebagai bukti evaluasi pendukung.</p>
<h3>Package overview</h3>@foreach($package['overview'] as $paragraph)<p>{{ $paragraph }}</p>@endforeach
<h3>Package objectives</h3>@foreach($package['objectives'] as $paragraph)<p>{{ $paragraph }}</p>@endforeach
<h3>Assurance components — Table 2 ({{ count($package['components']) }})</h3>
<div class="ui-table-wrap"><table class="ui-table"><thead><tr><th scope="col">Assurance class</th><th scope="col">Component</th><th scope="col">Title</th></tr></thead><tbody>
@foreach($package['components'] as $component)<tr><td>{{ $component['class'] }}</td><td>{{ $component['id'] }}</td><td>{{ $component['title'] }}</td></tr>@endforeach
</tbody></table></div>
<p class="ui-muted text-xs"><a href="{{ $package['url'] }}" target="_blank" rel="noopener noreferrer">{{ $package['source'] }}</a></p>
</details>
