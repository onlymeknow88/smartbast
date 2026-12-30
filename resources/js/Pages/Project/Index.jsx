// import { Card, CardContent } from '@/Components/ui/card';

import HeaderTitle from '@/Components/HeaderTitle';
import { IconUsersGroup } from '@tabler/icons-react';
import { useState } from 'react';
import AppLayout from '../../Layouts/AppLayout';
import { Create } from './create/create';
import { DataTable } from './data-table/DataTable';
import { usePermission } from '@/hooks/usePermission';
import PermissionGuard from '@/Components/PermissionGuard';

import { usePage } from '@inertiajs/react';

export default function Index(props) {
    const { canCreate } = usePermission();
    const { auth } = usePage().props;
    const user = auth?.user;
    const { data: vendors } = props.vendors;

    const project_types = props.project_types;
    const units = props.units;
    const dept_groups = props.dept_groups;
    const currency = props.currency;
    const companies = props.companies;

    // Resolve user DeptId and isPmOrAdmin check
    const { userDeptId, isPmOrAdmin } = (() => {
        let dept = user?.DeptId;
        let isSystemAdmin = auth?.is_system_admin || user?.id === 1;
        let uname = user?.username?.toLowerCase();

        if (typeof window !== 'undefined') {
            if (!dept) {
                try {
                    const storedUser = localStorage.getItem('user');
                    if (storedUser) {
                        const parsedUser = JSON.parse(atob(storedUser));
                        dept = parsedUser?.DeptId;
                        if (parsedUser?.username) uname = parsedUser.username.toLowerCase();
                    }
                } catch (e) {}
            }
            if (!isSystemAdmin && localStorage.getItem('is_system_admin') === 'true') {
                isSystemAdmin = true;
            }
            if (!uname) {
                try {
                    const encodedUname = localStorage.getItem('uname');
                    if (encodedUname) uname = atob(encodedUname).toLowerCase();
                } catch (e) {}
            }
            const rawRoles = localStorage.getItem('roles');
            if (rawRoles) {
                try {
                    const roles = JSON.parse(rawRoles);
                    if (roles.some((r) => ['admin', 'pm', 'system-admin'].includes(r.slug?.toLowerCase()) || ['admin', 'pm'].includes(r.name?.toLowerCase()))) {
                        isSystemAdmin = true;
                    }
                } catch (e) {}
            }
        }

        const cleanDept = dept?.trim()?.toUpperCase();
        const checkPmAdmin = isSystemAdmin || cleanDept === 'PM' || cleanDept === 'ADMIN' || uname === 'admin' || uname === 'pm';

        return {
            userDeptId: cleanDept,
            isPmOrAdmin: checkPmAdmin,
        };
    })();

    const filteredDeptGroups = (dept_groups || []).filter((item) => {
        if (isPmOrAdmin) return true;
        if (!userDeptId) return true;
        return item.Value?.trim()?.toUpperCase() === userDeptId;
    });

    const convertedCurrency = (currency || [])
        .filter((item) => item.CursExchange !== 'IDR')
        .map((item) => ({
            value: item.CursExchange,
            label: `${item.CursExchange} - ${Number(item.Value).toLocaleString('id')}`,
        }));

    const convertedDeptGroup = filteredDeptGroups.map((item) => ({
        value: item.Value,
        label: item.Text,
    }));

    const convertedDataVendor = vendors.map((item) => ({
        value: item.VendorNo,
        label: item.VendorName,
    }));

    const convertedDataProjectType = project_types.map((item) => ({
        value: item.Value,
        label: item.Text,
    }));

    const convertedDataUnit = units.map((item) => ({
        value: item.Value,
        label: item.Text,
    }));

    const convertedDataCompany = companies.map((item) => ({
        value: item.Value,
        label: item.Text,
    }));

    const [refreshKey, setRefreshKey] = useState(0); // Key to force re-render
    const refreshFunction = () => setRefreshKey((prevKey) => prevKey + 1); // Increment key to trigger reload

    return (
        <PermissionGuard menuName="demo.transaction">
            <div className="flex flex-col w-full">
            <div className="flex flex-col items-start justify-between mb-8 gap-y-4 lg:flex-row lg:items-center">
                <HeaderTitle
                    title={props.page_settings.title}
                    subtitle={props.page_settings.subtitle}
                    icon={IconUsersGroup}
                    color={true}
                />
                {canCreate('demo.transaction') && (
                    <Create
                        project_types={convertedDataProjectType}
                        vendors={vendors}
                        units={convertedDataUnit}
                        dept_groups={convertedDeptGroup}
                        currencys={convertedCurrency}
                        companies={convertedDataCompany}
                        refreshFunction={refreshFunction}
                    />
                )}
            </div>
            {/* <Card>
                <CardBody className="py-4"> */}
            <DataTable
                key={refreshKey}
                refreshFunction={refreshFunction}
                project_types={convertedDataProjectType}
                vendors={vendors}
                units={convertedDataUnit}
                dept_groups={convertedDeptGroup}
                currencys={convertedCurrency}
                companies={convertedDataCompany}
            />
            {/* </CardBody>
            </Card> */}
        </div>
        </PermissionGuard>
    );
}

Index.layout = (page) => <AppLayout children={page} title="Transaction DEMO" />;
