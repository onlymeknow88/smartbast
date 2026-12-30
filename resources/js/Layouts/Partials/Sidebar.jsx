import { usePage } from '@inertiajs/react';
import { Image, Link } from '@heroui/react';
import {
    Sidebar,
    SidebarContent,
    SidebarGroup,
    SidebarGroupContent,
    SidebarGroupLabel,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/Components/ui/sidebar';
import NavLink from '@/Components/NavLink';
import { cn } from '@/lib/utils';

// Icon map — maps icon name strings from DB to actual components
import { Currency, User } from 'lucide-react';
import {
    IconBook2, IconDashboard, IconCurrencyDollar,
    IconShield, IconKey, IconMenu2, IconSettings,
} from '@tabler/icons-react';

const ICON_MAP = {
    IconDashboard,
    IconBook2,
    IconShield,
    IconKey,
    IconMenu2,
    IconSettings,
    IconCurrency: IconCurrencyDollar,
    User,
    Currency,
};

export default function AppSidebar({ url, auth }) {
    const { menus = [], auth: { user_type = 'demo' } = {} } = usePage().props;

    // Read type from localStorage as source of truth (JWT-based auth, not session-based)
    const encodedType = localStorage.getItem('type');
    const localType = encodedType ? atob(encodedType) : user_type;

    // system-admin sees both demo and system-admin menus
    const allowedTypes = localType === 'system-admin' ? ['demo', 'system-admin'] : [localType];
    const filteredMenus = menus.filter(m => allowedTypes.includes(m.type) && m.is_active && !m.parent_id);

    // Group by group_label preserving order
    const groupedMenus = filteredMenus.reduce((groups, menu) => {
        const label = menu.group_label || 'General';
        if (!groups[label]) groups[label] = [];
        groups[label].push(menu);
        return groups;
    }, {});

    const resolveIcon = (iconName) => ICON_MAP[iconName] ?? IconBook2;

    return (
        <Sidebar className="border-none">
            <SidebarHeader className="bg-[#063D56] py-4">
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton className="hover:bg-transparent flex flex-row" asChild>
                            <Link href="/" variant="light" isExternal>
                                <Image
                                    radius="none"
                                    src="/images/Demo Geo Full Monochrome.png"
                                    alt="logo"
                                    width={80}
                                />
                                <div className="flex flex-col">
                                    <span className={cn('font-bold leading-none text-white')}>Document Approval</span>
                                    <span className={cn('text-xs font-medium text-white')}>Demo</span>
                                </div>
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>
            <SidebarContent className="sidebar-background">
                {Object.entries(groupedMenus).map(([label, items]) => (
                    <SidebarGroup key={label}>
                        <SidebarGroupLabel className="text-gray-200">{label}</SidebarGroupLabel>
                        <SidebarGroupContent>
                            <SidebarMenu>
                                {items.map((item) => {
                                    const itemPath = item.url
                                        ? new URL(item.url, window.location.origin).pathname
                                        : '';
                                    const IconComponent = resolveIcon(item.icon);
                                    return (
                                        <SidebarMenuItem key={item.id}>
                                            <SidebarMenuButton asChild>
                                                <NavLink
                                                    url={item.url}
                                                    active={url === itemPath}
                                                    title={item.title}
                                                    icon={IconComponent}
                                                />
                                            </SidebarMenuButton>
                                        </SidebarMenuItem>
                                    );
                                })}
                            </SidebarMenu>
                        </SidebarGroupContent>
                    </SidebarGroup>
                ))}
            </SidebarContent>
        </Sidebar>
    );
}
