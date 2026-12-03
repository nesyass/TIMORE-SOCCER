@props(['label'])

<details class="action-menu" data-admin-menu>
    <summary class="btn mini menu-trigger" aria-label="{{ $label }}">
        Aksi <x-admin.icon name="chevron" class="menu-caret" />
    </summary>
    <div class="action-menu-panel">{{ $slot }}</div>
</details>
