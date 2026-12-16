<div class="sidebar-foot">
    <details class="account" data-admin-menu>
        <summary class="menu-trigger account-trigger" aria-label="Menu akun Administrator">
            <span class="avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr(auth('web')->user()->name, 0, 1)) }}</span>
            <span class="account-identity"><strong>{{ auth('web')->user()->name }}</strong><small>Administrator</small></span>
            <x-admin.icon name="chevron" class="menu-caret" />
        </summary>
        <div class="account-menu">
            <a class="btn" href="{{ route('admin.profile.edit', ['edit'=>'username']) }}">Ubah username</a>
            <a class="btn" href="{{ route('admin.profile.edit', ['edit'=>'password']) }}">Ubah sandi</a>
            <form method="POST" action="{{ route('admin.logout') }}">@csrf<button class="btn account-logout" type="submit">Keluar</button></form>
        </div>
    </details>
    <x-admin.theme-control />
</div>
