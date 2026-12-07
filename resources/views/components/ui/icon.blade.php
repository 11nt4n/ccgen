@props(['name' => 'shield'])
@php($paths = [
 'shield'=>'M12 3 4 6v5c0 5 8 10 8 10s8-5 8-10V6l-8-3Z M8 12l3 3 5-6',
 'dashboard'=>'M3 3h7v7H3z M14 3h7v7h-7z M3 14h7v7H3z M14 14h7v7h-7z',
 'folder'=>'M3 7V5h6l2 2h10v13H3V7Z',
 'file'=>'M5 3h9l5 5v13H5V3Z M14 3v6h5 M8 13h8 M8 17h6',
 'book'=>'M3 4h6l3 2 3-2h6v16h-6l-3 2-3-2H3V4Z M12 6v16',
 'clock'=>'M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0 M12 7v5l3 2',
 'plus'=>'M12 5v14 M5 12h14', 'arrow'=>'M5 12h14 M13 6l6 6-6 6',
 'check'=>'m5 12 4 4L19 6', 'search'=>'M10 18a8 8 0 1 1 0-16 8 8 0 0 1 0 16 M16 16l6 6',
 'logout'=>'M9 4H4v16h5 M10 12h11 M16 7l5 5-5 5',
 'menu'=>'M4 6h16 M4 12h16 M4 18h16', 'close'=>'m5 5 14 14 M19 5 5 19',
 'user'=>'M16 7a4 4 0 1 1-8 0 4 4 0 0 1 8 0 M4 21v-2a8 8 0 0 1 16 0v2',
 'lock'=>'M6 10h12v11H6V10Z M8 10V6a4 4 0 0 1 8 0v4',
 'eye'=>'M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12Z M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0',
 'info'=>'M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0 M12 11v6 M12 7v1',
 'download'=>'M12 3v12 M7 10l5 5 5-5 M4 16v5h16v-5',
 'edit'=>'m4 16 12-12 4 4L8 20H4v-4Z M13 7l4 4',
 'sparkles'=>'m12 2 3 7 7 3-7 3-3 7-3-7-7-3 7-3 3-7Z',
 'upload'=>'M12 16V3 M7 8l5-5 5 5 M4 16v5h16v-5',
 'bell'=>'M6 8a6 6 0 0 1 12 0v7l2 3H4l2-3V8 M9 21h6',
])
<svg {{ $attributes->class(['ui-icon']) }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $paths[$name] ?? $paths['file'] }}"/></svg>