import {
    Armchair,
    Building2,
    CalendarDays,
    ClipboardList,
    History as HistoryIcon,
    LayoutDashboard,
    MonitorPlay,
    ScrollText,
    Settings,
    Users,
} from '@lucide/vue';
import type { LucideIcon } from '@lucide/vue';
import { dashboard, settings } from '@/routes/admin';
import { index as auditsIndex } from '@/routes/admin/audits';
import { index as bookingsIndex } from '@/routes/admin/bookings';
import { index as facilitiesIndex } from '@/routes/admin/facilities';
import { index as roomsIndex } from '@/routes/admin/rooms';
import { index as usersIndex } from '@/routes/admin/users';
import { index as availabilityIndex } from '@/routes/availability';
import { index as bookingIndex } from '@/routes/booking';
import { index as displayIndex } from '@/routes/display';
import { index as historyIndex } from '@/routes/history';
import type { UserRole } from '@/types/auth';

export type { UserRole } from '@/types/auth';

export type NavigationItem = {
    name: string;
    icon: LucideIcon;
    to: string;
};

export type Navigation = {
    brand: string;
    items: NavigationItem[];
    mobile?: {
        tabs: NavigationItem[];
        groups: { label: string; items: NavigationItem[] }[];
    };
};

const adminNavigation = {
    dashboard: {
        name: 'Dashboard',
        icon: LayoutDashboard,
        to: dashboard.url(),
    },
    bookings: {
        name: 'Peminjaman',
        icon: ClipboardList,
        to: bookingsIndex.url(),
    },
    rooms: { name: 'Ruangan', icon: Building2, to: roomsIndex.url() },
    facilities: {
        name: 'Fasilitas',
        icon: Armchair,
        to: facilitiesIndex.url(),
    },
    users: { name: 'Pengguna', icon: Users, to: usersIndex.url() },
} satisfies Record<string, NavigationItem>;

const superAdminNavigation = {
    audit: { name: 'Audit', icon: ScrollText, to: auditsIndex.url() },
    settings: { name: 'Pengaturan', icon: Settings, to: settings.url() },
    calendar: {
        name: 'Kalender Ruangan',
        icon: CalendarDays,
        to: availabilityIndex.url(),
    },
    display: { name: 'Display', icon: MonitorPlay, to: displayIndex.url() },
} satisfies Record<string, NavigationItem>;

const userNavigation = {
    rooms: { name: 'Ruangan', icon: CalendarDays, to: availabilityIndex.url() },
    booking: {
        name: 'Peminjaman',
        icon: ClipboardList,
        to: bookingIndex.url(),
    },
    history: { name: 'Riwayat', icon: HistoryIcon, to: historyIndex.url() },
} satisfies Record<string, NavigationItem>;

const adminTabs = [
    adminNavigation.dashboard,
    adminNavigation.bookings,
    adminNavigation.rooms,
];
const managementGroup = {
    label: 'Pengelolaan',
    items: [adminNavigation.facilities, adminNavigation.users],
};

const adminItems = Object.values(adminNavigation);

export const navigationByRole: Record<UserRole, Navigation> = {
    super_admin: {
        brand: 'Panel Super Admin',
        items: [...adminItems, ...Object.values(superAdminNavigation)],
        mobile: {
            tabs: adminTabs,
            groups: [
                {
                    label: 'Operasional',
                    items: [
                        superAdminNavigation.calendar,
                        superAdminNavigation.display,
                    ],
                },
                managementGroup,
                {
                    label: 'Sistem',
                    items: [
                        superAdminNavigation.audit,
                        superAdminNavigation.settings,
                    ],
                },
            ],
        },
    },
    admin: {
        brand: 'Panel Admin',
        items: adminItems,
        mobile: { tabs: adminTabs, groups: [managementGroup] },
    },
    display: {
        brand: 'Panel Display',
        items: [{ name: 'Ruangan', icon: MonitorPlay, to: displayIndex.url() }],
    },
    user: {
        brand: 'Panel Pengguna',
        items: Object.values(userNavigation),
        mobile: {
            tabs: [userNavigation.rooms, userNavigation.history],
            groups: [],
        },
    },
};
