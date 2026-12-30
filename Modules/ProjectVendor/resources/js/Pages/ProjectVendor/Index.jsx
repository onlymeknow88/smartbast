import { useCallback, useState } from 'react';

import AppLayout from '@/Layouts/AppLayout';
import { Create } from './create/create';
import { DataTable } from './data-table/DataTable';
import HeaderTitle from '@/Components/HeaderTitle';
import { IconUsersGroup } from '@tabler/icons-react';
import PermissionGuard from '@/Components/PermissionGuard';
import { usePermission } from '@/hooks/usePermission';
import { useProjectVendor } from './Hooks/useProjectVendor';

export default function Index(props) {
    const [tableRefreshKey, setTableRefreshKey] = useState(0);
    const handleTableRefresh = useCallback(() => setTableRefreshKey((k) => k + 1), []);

    const { canCreate } = usePermission();
    const {
        convertedDataProjectPOs,
        convertedDataBAType,
        project_type,
    } = useProjectVendor(props, tableRefreshKey);

    return (
        <PermissionGuard menuName="vendor.transaction">
            <div className="flex flex-col w-full pb-32">
                <div className="flex flex-col items-start justify-between mb-8 gap-y-4 lg:flex-row lg:items-center">
                    <HeaderTitle
                        title={props.page_settings.title}
                        subtitle={props.page_settings.subtitle}
                        icon={IconUsersGroup}
                        color={true}
                    />
                    {canCreate('vendor.transaction') && (
                        <Create
                            projects={convertedDataProjectPOs}
                            ba_types={convertedDataBAType}
                            refreshFunction={handleTableRefresh}
                            project_type={project_type}
                        />
                    )}
                </div>
                <DataTable refreshKey={tableRefreshKey} onRefreshed={handleTableRefresh} />
            </div>
        </PermissionGuard>
    );
}

Index.layout = (page) => <AppLayout children={page} title="Transaction Vendor" />;
