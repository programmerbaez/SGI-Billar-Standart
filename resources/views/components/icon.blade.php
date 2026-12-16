@props(['name'])
@php($paths = [
    'marca' => '<circle cx="12" cy="12" r="11" fill="currentColor" stroke="none"/><g transform="rotate(-18 12 12)"><circle cx="12" cy="12" r="7.7" fill="#08241c" stroke="none"/><circle cx="12" cy="9.8" r="2"/><ellipse cx="12" cy="14.1" rx="2.5" ry="2.3"/></g>',
    'calendario' => '<rect x="3" y="5" width="18" height="16" rx="3"/><path d="M7 3v4m10-4v4M3 10h18M7 14h.2m4.8 0h.2m4.8 0h.2M7 17h.2m4.8 0h.2"/>',
    'triangulo' => '<path d="M10 3.7a2.3 2.3 0 0 1 4 0L22 18a2 2 0 0 1-1.8 3H3.8A2 2 0 0 1 2 18Z"/><circle cx="12" cy="8.5" r="1.7"/><circle cx="9.7" cy="12.6" r="1.7"/><circle cx="14.3" cy="12.6" r="1.7"/><circle cx="7.4" cy="16.7" r="1.7"/><circle cx="12" cy="16.7" r="1.7"/><circle cx="16.6" cy="16.7" r="1.7"/>',
    'copa' => '<path d="M2 6h20L12 16ZM12 16v6m-5 0h10M6 10h12M8 2l6 8"/><path d="M15 6a4 4 0 1 1 4 4"/>',
    'mesas' => '<rect x="3" y="3" width="7" height="7" rx="2"/><rect x="14" y="3" width="7" height="7" rx="2"/><rect x="3" y="14" width="7" height="7" rx="2"/><rect x="14" y="14" width="7" height="7" rx="2"/>',
    'finanzas' => '<path d="M4 3v15a2 2 0 0 0 2 2h15M8 15v-3m5 3V8m5 7V5"/>',
    'inventario' => '<path d="M4 8h16v12H4zM3 4h18v4H3zm7 8h4"/>',
    'caja' => '<rect x="3" y="5" width="18" height="14" rx="3"/><path d="M3 10h18M7 15h4"/>',
    'gestion' => '<circle cx="12" cy="8" r="3.5"/><path d="M5 20v-1a5 5 0 0 1 5-5h4a5 5 0 0 1 5 5v1"/>',
    'billar' => '<rect x="3" y="5" width="18" height="14" rx="3"/><circle cx="9" cy="10" r="1.2"/><circle cx="15" cy="14" r="1.2"/>',
    'consumo' => '<path d="M5 4h14l-2 15H7L5 4Zm1 5h12m-8 6h4"/>',
    'salir' => '<path d="M10 4H5a1 1 0 0 0-1 1v14a1 1 0 0 0 1 1h5m4-13 5 5-5 5m-6-5h11"/>',
    'flecha' => '<path d="M5 12h14m-6-6 6 6-6 6"/>',
    'volver' => '<path d="M19 12H5m6 6-6-6 6-6"/>',
    'reloj' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
    'mas' => '<path d="M12 5v14M5 12h14"/>',
    'impresora' => '<path d="M7 7V3h10v4M7 17H4V8h16v9h-3M7 13h10v8H7zm10-2h.01"/>',
    'recibo' => '<path d="M5 3h14v18l-3-2-4 2-4-2-3 2V3Zm4 5h6m-6 4h6"/>',
    'alerta' => '<path d="m12 3 9 17H3L12 3Zm0 6v4m0 3h.01"/>',
    'buscar' => '<circle cx="10.8" cy="10.8" r="6.8"/><path d="m16 16 5 5"/>',
])
<svg {{ $attributes->class('icon') }} width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $paths[$name] !!}</svg>
