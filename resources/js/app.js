import {
    createIcons,
    LayoutDashboard,
    Upload,
    Archive,
    Activity,
    Settings,
    FileText,
    LogOut,
    Menu,
    X,
    CheckCircle2,
    AlertCircle,
    AlertTriangle,
    Info,
    ShieldCheck,
    Database,
    ChevronRight,
} from 'lucide';

document.addEventListener('DOMContentLoaded', () => {
    // Render hanya ikon yang digunakan agar bundle Vite tetap ringan
    createIcons({
        icons: {
            LayoutDashboard,
            Upload,
            Archive,
            Activity,
            Settings,
            FileText,
            LogOut,
            Menu,
            X,
            CheckCircle2,
            AlertCircle,
            AlertTriangle,
            Info,
            ShieldCheck,
            Database,
            ChevronRight,
        },
    });

    // Toggle sidebar pada perangkat mobile/tablet
    const sidebar = document.getElementById('app-sidebar');
    const backdrop = document.getElementById('sidebar-backdrop');
    const openBtn = document.getElementById('sidebar-open-btn');
    const closeBtn = document.getElementById('sidebar-close-btn');

    const toggleSidebar = (show) => {
        if (!sidebar || !backdrop) return;
        if (show) {
            sidebar.classList.remove('-translate-x-full');
            backdrop.classList.remove('hidden');
        } else {
            sidebar.classList.add('-translate-x-full');
            backdrop.classList.add('hidden');
        }
    };

    openBtn?.addEventListener('click', () => toggleSidebar(true));
    closeBtn?.addEventListener('click', () => toggleSidebar(false));
    backdrop?.addEventListener('click', () => toggleSidebar(false));
});