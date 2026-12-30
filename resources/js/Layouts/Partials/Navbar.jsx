import { Avatar, Button, Dropdown, DropdownItem, DropdownMenu, DropdownTrigger } from '@heroui/react';

import { useSidebar } from '@/Components/ui/sidebar';
import { HamburgerMenuIcon } from '@radix-ui/react-icons';
import LanguageSwitcher from '@/Components/LanguageSwitcher';

export default function Navbar({ authUser, authVendor, logout, type }) {
    const { toggleSidebar } = useSidebar();
    const getInitialName = (fullName) => {
        if (!fullName) return '';

        const nameParts = fullName.trim().split(' ');

        const initials = nameParts.map((name) => name[0].toUpperCase()).join('');

        return initials;
    };
    return (
        <nav className="p-4 flex items-center justify-between bg-[#063D56] ">
            {/* LEFT */}
            {/* <SidebarTrigger className="text-white"/> */}
            <Button isIconOnly variant="light" size="sm" onClick={toggleSidebar}>
                <HamburgerMenuIcon className="text-white" />
            </Button>
            {/* RIGHT */}
            {/* <Link href="/">Dashboard</Link> */}
            <div className="flex items-center gap-4">
                {type === 'vendor' && <LanguageSwitcher />}

                <span className="text-white"> Hi, {type === 'vendor' ? authVendor.name : authUser.name}</span>

                <Dropdown>
                    <DropdownTrigger>
                        <Avatar
                            name={type === 'vendor' ? getInitialName(authVendor.name) : getInitialName(authUser.name)}
                            as="button"
                            size="sm"
                            className="transition-transform"
                            aria-labelledby="user-dropdown"
                            alt="avatar"
                        />
                    </DropdownTrigger>
                    <DropdownMenu
                    // onAction={(actionKey) => console.log({ actionKey })}
                    >
                        <DropdownItem
                            key="profile"
                            className="flex flex-col justify-start w-full items-start"
                            aria-labelledby="user-dropdown"
                        >
                            <p>Signed in as</p>
                            <p>{type === 'vendor' ? authVendor.name : authUser.name}</p>
                            <p className="text-primary-500">{type === 'vendor' ? authVendor.email : authUser.email}</p>
                        </DropdownItem>
                        <DropdownItem
                            onClick={logout}
                            key="logout"
                            color="danger"
                            className="text-danger "
                            aria-labelledby="user-dropdown"
                        >
                            Log Out
                        </DropdownItem>
                    </DropdownMenu>
                </Dropdown>
            </div>
        </nav>
    );
}
