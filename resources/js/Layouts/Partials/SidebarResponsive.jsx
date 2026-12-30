import { usePage } from '@inertiajs/react';
import ApplicationLogo from '@/Components/ApplicationLogo';
import NavLinkResponsive from '@/Components/NavLinkResponsive';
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

export default function SidebarResponsive({ url, auth }) {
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
        <nav className="grid gap-6 text-lg font-medium">
            <ApplicationLogo color="text-black" isFullColorImg={true} isMobile={true} />
            <nav className="grid items-start text-sm font-semibold lg:px-4">
                {Object.entries(groupedMenus).map(([label, items]) => (
                    <div key={label}>
                        <div className="px-3 py-2 text-sm font-semibold text-foreground">{label}</div>
                        {items.map((item) => {
                            const itemPath = item.url
                                ? new URL(item.url, window.location.origin).pathname
                                : '';
                            const IconComponent = resolveIcon(item.icon);
                            return (
                                <NavLinkResponsive
                                    key={item.id}
                                    url={item.url}
                                    active={url === itemPath}
                                    title={item.title}
                                    icon={IconComponent}
                                />
                            );
                        })}
                    </div>
                ))}
            </nav>
        </nav>
    );
}
