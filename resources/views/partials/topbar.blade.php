<header class="topbar">
    <div class="d-flex align-items-center gap-2">
        <button class="btn btn-light d-lg-none" type="button" data-sidebar-toggle aria-label="Buka menu">
            <i class="bi bi-list fs-5"></i>
        </button>
        <span class="text-muted small d-none d-md-inline">
            <i class="bi bi-calendar3 me-1"></i>{{ now()->translatedFormat('l, d F Y') }}
        </span>
    </div>

    <div class="dropdown">
        <button class="btn btn-light d-flex align-items-center gap-2" type="button" data-bs-toggle="dropdown" aria-expanded="false">
            <span class="avatar" style="width:30px;height:30px;font-size:.85rem;background:#e2e8f0;color:#1e293b">{{ auth()->user()->initial }}</span>
            <span class="d-none d-sm-block text-start lh-sm">
                <span class="d-block fw-semibold small">{{ auth()->user()->name }}</span>
                <span class="d-block text-muted" style="font-size:.72rem">{{ auth()->user()->role_label }}</span>
            </span>
            <i class="bi bi-chevron-down small"></i>
        </button>
        <ul class="dropdown-menu dropdown-menu-end shadow-sm">
            <li><a class="dropdown-item" href="{{ route('profile.edit') }}"><i class="bi bi-person me-2"></i>Profil Saya</a></li>
            <li><hr class="dropdown-divider"></li>
            <li>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="dropdown-item text-danger"><i class="bi bi-box-arrow-right me-2"></i>Keluar</button>
                </form>
            </li>
        </ul>
    </div>
</header>
