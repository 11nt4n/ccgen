@props(['title' => 'ST Workspace'])
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8"><meta name="csrf-token" content="{{ csrf_token() }}"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="theme-color" content="#7BADE9">
<link rel="manifest" href="{{ asset('manifest.json') }}"><link rel="icon" href="{{ asset('icons/app-192.png') }}">
<title>{{ $title }} | Pusat Sertifikasi TKSS</title>
@vite(['resources/css/app.css','resources/js/app.js'])
@livewireStyles
</head>
<body class="workspace-body">
<a class="skip-link" href="#main-content">Lewati ke konten</a>
@auth
@php($navigation = [
 ['dashboard','Beranda','dashboard',request()->routeIs('dashboard')],
 ['projects.index','Pengajuan ST','folder',request()->routeIs('projects.*')],
 ['catalog.index','Katalog CC','book',request()->routeIs('catalog.*')],
 ['updates.index','Pembaruan','clock',request()->routeIs('updates.*','projects.audit')],
])
<div class="workspace-shell sidebar-collapsed">
<aside class="workspace-sidebar" id="workspace-navigation" aria-label="Navigasi workspace" aria-hidden="true" inert>
 <a class="workspace-brand" href="{{ route('dashboard') }}"><img src="{{ asset('logo.png') }}" alt="PUSSERTIF TKSS"><span>ST Workspace<small>Security Target Management</small></span></a>
 <p class="nav-caption">Workspace sertifikasi</p>
 <nav class="sidebar-links">
 @foreach($navigation as [$route,$label,$icon,$active])
 <a href="{{ route($route) }}" @class(['sidebar-link','is-active'=>$active]) @if($active) aria-current="page" @endif><x-ui.icon :name="$icon"/><span>{{ $label }}</span>@if($active)<span class="nav-active-dot"></span>@endif</a>
 @endforeach
 </nav>
 <div class="sidebar-context"><x-ui.icon name="shield"/><strong>Dokumen Security Target</strong><p>Susun fakta TOE, telusuri persyaratan, dan tinjau draf bersama tim.</p><span>Common Criteria · ISO/IEC 15408</span></div>
 <div class="sidebar-user"><span class="user-avatar">{{ mb_strtoupper(mb_substr(auth()->user()->name,0,1)) }}</span><div><strong>{{ auth()->user()->name }}</strong><small>{{ auth()->user()->hasGlobalRole('admin') ? 'Administrator' : 'Anggota workspace' }}</small></div><form method="post" action="{{ route('logout') }}">@csrf<button class="icon-button" aria-label="Keluar"><x-ui.icon name="logout"/></button></form></div>
</aside>
<div class="workspace-frame">
 <header class="workspace-topbar"><div class="topbar-left"><button type="button" class="icon-button sidebar-toggle" data-sidebar-toggle aria-controls="workspace-navigation" aria-expanded="false" aria-label="Tampilkan sidebar" title="Tampilkan sidebar"><x-ui.icon name="menu"/></button><span class="breadcrumb-parent">Workspace</span><span class="breadcrumb-divider">/</span><strong>{{ $title }}</strong></div><div class="topbar-right"><span class="workspace-context-pill"><x-ui.icon name="shield"/> Pusat Sertifikasi TKSS</span><a class="icon-button" href="{{ route('updates.index') }}" aria-label="Lihat pembaruan"><x-ui.icon name="bell"/></a><span class="user-avatar small">{{ mb_strtoupper(mb_substr(auth()->user()->name,0,1)) }}</span></div></header>
 <main id="main-content" class="workspace-main" tabindex="-1">
 @if(session('status'))<div class="ui-notice success" role="status"><x-ui.icon name="check"/><span>{{ session('status') }}</span></div>@endif
 @if($errors->any())<div class="ui-notice error" role="alert"><x-ui.icon name="info"/><div><strong>Periksa kembali isian Anda</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div></div>@endif
 {{ $slot }}
 <footer class="workspace-footer"><span>Pusat Sertifikasi Teknologi Keamanan Siber dan Sandi</span><a href="{{ route('privacy') }}">Kebijakan Privasi</a></footer>
 </main>
</div>
</div>
@else
<main id="main-content" class="public-main">{{ $slot }}<a href="{{ route('login') }}" class="ui-link">Kembali ke halaman login</a></main>
@endauth
@livewireScripts
</body></html>