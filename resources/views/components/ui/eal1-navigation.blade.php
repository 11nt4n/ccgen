@props(['project','schema'=>null,'state'=>null,'selected'=>null])
<?php
$navItems=(require base_path('config/st/eal1.php'))['components'];
$sectionByComponent=[];
foreach(($schema['sections']??[]) as $sectionKey=>$sectionDefinition)$sectionByComponent[$sectionDefinition['component']]=$sectionKey;
?>
@foreach($navItems as $navItem)
<?php $sectionKey=$sectionByComponent[$navItem['id']]??null; ?>
@if($sectionKey)
<button type="button" data-eal1-component="{{ $navItem['id'] }}" data-structured-nav="{{ $sectionKey }}" aria-controls="structured-{{ $sectionKey }}"><span class="chapter-number">{{ str_pad((string)$loop->iteration,2,'0',STR_PAD_LEFT) }}</span><span>{{ $navItem['title'] }}<small>{{ $navItem['id'] }}</small><small data-section-progress="{{ $sectionKey }}">{{ $state['sections'][$sectionKey]['progress'] }}% field awal</small></span><span data-section-check="{{ $sectionKey }}" aria-hidden="true"></span></button>
@else
<a class="ui-card mb-3" style="display:block;padding:12px;font-size:12px" data-eal1-component="{{ $navItem['id'] }}" href="{{ route('projects.assurance.index',[$project,'component'=>$navItem['id']]) }}" @if($selected===$navItem['id']) aria-current="page" @endif><strong>{{ str_pad((string)$loop->iteration,2,'0',STR_PAD_LEFT) }} · {{ $navItem['id'] }}</strong><br>{{ $navItem['title'] }}</a>
@endif
@endforeach
