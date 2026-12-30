import React, { useState } from 'react';

import AppLayout from '@/Layouts/AppLayout';
import { Create } from './create';
import { DataTable } from './data-table/DataTable';
import HeaderTitle from '@/Components/HeaderTitle';
import { IconUser } from '@tabler/icons-react';
import { usePermission } from '@/hooks/usePermission';
import PermissionGuard from '@/Components/PermissionGuard';

export default function Index(props) {
    const { canCreate } = usePermission();
    const [refreshKey, setRefreshKey] = useState(0);
    const refreshFunction = () => setRefreshKey((prevKey) => prevKey + 1);
    return (
        <PermissionGuard menuName="demo.user-management">
            <div className="flex flex-col w-full pb-32">
                <div className="flex flex-col items-start justify-between mb-8 gap-y-4 lg:flex-row lg:items-center">
                    <HeaderTitle
                        title={props.page_settings.title}
                        subtitle={props.page_settings.subtitle}
                        icon={IconUser}
                        color={true}
                    />
                    {canCreate('demo.user-management') && (
                        <Create refreshFunction={refreshFunction} />
                    )}
                </div>
                <DataTable key={refreshKey} refreshFunction={refreshFunction} />
            </div>
        </PermissionGuard>
    );
}

Index.layout = (page) => <AppLayout children={page} title="User" />;
