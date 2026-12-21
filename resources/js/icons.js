import {
    createIcons,
    ArrowDownLeft, ArrowLeft, ArrowLeftRight, ArrowRight, ArrowUpRight,
    CalendarDays, Camera, ChartNoAxesColumn, ChartPie, ChevronDown,
    ChevronRight, CircleAlert, CircleCheck, CircleUserRound, Contact,
    Database, ExternalLink, Eye, EyeOff, FolderOpen, Gift, Grid2X2,
    KeyRound, Layers, Lock, LogOut, MapPin, PanelLeft, Plus, ShieldCheck,
    ShieldLock, UserRound, UserRoundX, UsersRound, Wallet, Workflow,
    BookText,
} from 'lucide';

// Nama ikon lama dipertahankan di data menu agar izin dan navigasi tidak berubah.
const icons = {
    Grid: Grid2X2,
    Wallet2: Wallet,
    Wallet,
    PieChart: ChartPie,
    ArrowDownLeft,
    ArrowDownLeftCircle: ArrowDownLeft,
    ArrowUpRight,
    ArrowUpRightCircle: ArrowUpRight,
    ArrowLeftRight,
    Gift,
    JournalText: BookText,
    BarChartLine: ChartNoAxesColumn,
    Database,
    Calendar3: CalendarDays,
    ChevronDown,
    ChevronRight,
    Layers,
    People: UsersRound,
    PeopleFill: UsersRound,
    Diagram3: Workflow,
    ShieldCheck,
    ShieldLock,
    ShieldLockFill: ShieldLock,
    Key: KeyRound,
    PersonLock: ShieldLock,
    CheckCircleFill: CircleCheck,
    ExclamationCircleFill: CircleAlert,
    Folder2Open: FolderOpen,
    PlusLg: Plus,
    Lock,
    ArrowRight,
    ArrowLeft,
    BoxArrowUpRight: ExternalLink,
    BoxArrowRight: LogOut,
    Camera,
    GeoAlt: MapPin,
    Person: UserRound,
    PersonX: UserRoundX,
    PersonCircle: CircleUserRound,
    PersonBadge: Contact,
    Eye,
    EyeSlash: EyeOff,
    LayoutSidebar: PanelLeft,
};

function renderIcons() {
    const placeholders = document.querySelectorAll('i.mw-icon');
    if (!placeholders.length) return;

    for (const element of placeholders) {
        const name = [...element.classList].find(className => className.startsWith('icon-'))?.slice(5);
        if (name) element.dataset.lucide = name;
    }

    createIcons({ icons });
    document.querySelectorAll('svg.mw-icon[data-lucide]').forEach(icon => icon.removeAttribute('data-lucide'));
}

export function replaceIcon(element, name) {
    if (!element) return;
    const placeholder = document.createElement('i');
    placeholder.className = `mw-icon icon-${name}`;
    element.replaceWith(placeholder);
    renderIcons();
}

renderIcons();
document.addEventListener('livewire:navigated', renderIcons);

// Livewire dapat mengganti sebagian DOM tanpa memuat ulang halaman.
let renderQueued = false;
new MutationObserver(() => {
    if (renderQueued || !document.querySelector('i.mw-icon')) return;
    renderQueued = true;
    queueMicrotask(() => {
        renderQueued = false;
        renderIcons();
    });
}).observe(document.body, { childList: true, subtree: true });
