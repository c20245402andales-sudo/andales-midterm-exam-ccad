import { NavMain } from '@/components/nav-main';
import { NavUser } from '@/components/nav-user';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
} from '@/components/ui/sidebar';
import { type NavItem } from '@/types';

import {
    LayoutDashboard,
    Users,
    Stethoscope,
    ClipboardList,
    CalendarDays,
} from 'lucide-react';

// Main Navigation
const mainNavItems: NavItem[] = [
    {
        title: 'Dashboard',
        url: '/dashboard',
        icon: LayoutDashboard,
    },
    {
        title: 'Patients',
        url: '/patients',
        icon: Users,
    },
    {
        title: 'Dentists',
        url: '/dentists',
        icon: Stethoscope,
    },
    {
        title: 'Procedures',
        url: '/procedures',
        icon: ClipboardList,
    },
    {
        title: 'Appointments',
        url: '/dental-appointments',
        icon: CalendarDays,
    },
];

export function AppSidebar() {
    return (
        <Sidebar collapsible="icon" variant="inset">
            {/* Main Navigation */}
            <SidebarContent>
                <NavMain items={mainNavItems} />
            </SidebarContent>

            {/* Logged-in user profile */}
            <SidebarFooter>
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
