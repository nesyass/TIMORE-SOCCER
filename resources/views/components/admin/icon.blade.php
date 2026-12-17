@props(['name'])
<svg {{ $attributes->class(['icon']) }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
    @switch($name)
        @case('dashboard') <rect x="3" y="3" width="7" height="9" rx="1"/><rect x="14" y="3" width="7" height="5" rx="1"/><rect x="14" y="12" width="7" height="9" rx="1"/><rect x="3" y="16" width="7" height="5" rx="1"/> @break
        @case('settings') <circle cx="12" cy="12" r="3"/><path d="M9 3l1-2h4l1 2 2 1 3-.2 2 4-2 2v4l2 2-2 4-3-.2-2 1-1 2h-4l-1-2-2-1-3 .2-2-4 2-2v-4L2 8l2-4 3 .2Z"/> @break
        @case('users') <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2m20 0v-2a4 4 0 0 0-3-3.9"/><circle cx="9" cy="7" r="4"/><path d="M17 3.1a4 4 0 0 1 0 7.8"/> @break
        @case('calendar') <rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18m-12 5h2m2 0h2"/> @break
        @case('trophy') <path d="M8 21h8m-4-4v4M7 4h10v6a5 5 0 0 1-10 0V4ZM7 6H4v2a4 4 0 0 0 3 4m10-6h3v2a4 4 0 0 1-3 4"/> @break
        @case('wallet') <rect x="3" y="5" width="18" height="14" rx="2"/><path d="M21 10h-6a2 2 0 1 0 0 4h6m-6-2h.01"/> @break
        @case('file') <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Zm0 0v6h6M8 13h8m-8 4h6"/> @break
        @case('file-plus') <path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9Zm0 0v6h6m-8 3v6m-3-3h6"/> @break
        @case('student-card') <rect x="2.5" y="5" width="19" height="14" rx="2"/><circle cx="8.5" cy="10" r="2"/><path d="M5.5 16a3 3 0 0 1 6 0M14 10h4m-4 4h4"/> @break
        @case('clipboard-check') <rect x="8" y="3" width="8" height="4" rx="1"/><path d="M8 5H6a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2m-8 9 3 3 5-5"/> @break
        @case('ledger') <path d="M7 3h13v18H7a3 3 0 0 1 0-6h13M7 3a3 3 0 0 0-3 3v12m5-11h7m-7 4h7"/> @break
        @case('receipt') <path d="M5 3l3 2 4-2 4 2 3-2v18l-3-2-4 2-4-2-3 2Zm4 6h6m-6 4h6"/> @break
        @case('image') <rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="8.5" cy="9" r="1.5"/><path d="m3 17 5-4 3 2 5-5 5 5"/> @break
        @case('award') <circle cx="12" cy="8" r="6"/><path d="m8 13-2 9 6-3 6 3-2-9"/> @break
        @case('chart') <path d="M3 3v18h18M7 15l4-5 4 2 5-6"/> @break
        @case('menu') <path d="M4 6h16M4 12h16M4 18h16"/> @break
        @case('chevron') <path d="m9 18 6-6-6-6"/> @break
        @case('arrow-left') <path d="m11 5-7 7 7 7M4 12h16"/> @break
        @case('bell') <path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9m-8 12a2 2 0 0 0 4 0"/> @break
        @case('moon') <path d="M20.9 13.4A9 9 0 0 1 10.6 3.1 9 9 0 1 0 20.9 13.4Z"/> @break
        @case('sun') <circle cx="12" cy="12" r="4"/><path d="M12 2v2m0 16v2M2 12h2m16 0h2M5 5l1.5 1.5m11 11L19 19M5 19l1.5-1.5m11-11L19 5"/> @break
        @case('check') <circle cx="12" cy="12" r="9"/><path d="m8 12 3 3 5-6"/> @break
        @case('clock') <circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/> @break
        @case('download') <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4m4-5 5 5 5-5m-5 5V3"/> @break
        @case('printer') <path d="M6 9V2h12v7M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/> @break
        @default <circle cx="12" cy="12" r="9"/><path d="M12 8v4m0 4h.01"/>
    @endswitch
</svg>
