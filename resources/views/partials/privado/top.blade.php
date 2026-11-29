<div class="admin-topbar">
    <button class="sidebar-toggle" id="adminSidebarToggle" aria-label="Abrir menú">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <line x1="3" y1="12" x2="21" y2="12" />
            <line x1="3" y1="6" x2="21" y2="6" />
            <line x1="3" y1="18" x2="21" y2="18" />
        </svg>
    </button>
    <div class="admin-search">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <circle cx="11" cy="11" r="8" />
            <line x1="21" y1="21" x2="16.65" y2="16.65" />
        </svg>
        <input type="search" placeholder="Buscar productos..." aria-label="Buscar">
    </div>
    <div class="admin-topbar-actions">
        <button type="button" class="admin-icon-btn" aria-label="Notificaciones">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9" />
                <path d="M13.73 21a2 2 0 0 1-3.46 0" />
            </svg>
            <span class="dot"></span>
        </button>
        <div class="admin-profile">
            <div class="avatar">{{Auth::user()->initials()}}</div>
            <div class="d-none d-sm-block">
                <div class="name">
                    {{ucwords(Auth::user()->name)}} {{ucwords(Auth::user()->lastname)}}
                </div>
                <div class="role">
                    Administrador
                </div>
            </div>
        </div>
    </div>
</div>