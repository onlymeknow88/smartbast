import React, { useState, useEffect } from 'react';

import AppLayout from '@/Layouts/AppLayout';
import { Create } from './create';
import { DataTable } from './data-table/DataTable';
import HeaderTitle from '@/Components/HeaderTitle';
import { IconUsersGroup } from '@tabler/icons-react';
import { usePermission } from '@/hooks/usePermission';
import PermissionGuard from '@/Components/PermissionGuard';
import axios from 'axios';

export default function Index(props) {
    const { canCreate } = usePermission();
    const [refreshKey, setRefreshKey] = useState(0);
    const refreshFunction = () => setRefreshKey((prevKey) => prevKey + 1);

    const [checkerOptions, setCheckerOptions] = useState([]);
    const [companyOptions, setCompanyOptions] = useState([]);
    const [departmentOptions, setDepartmentOptions] = useState([]);

    useEffect(() => {
        axios.get('/api/admin/orchart-approval', {
            params: { load: 1000 },
            headers: { Authorization: `Bearer ${localStorage.getItem('token')}` },
        }).then(res => {
            const items = res.data.result.data || res.data.result || [];
            const mapped = items.filter(u => u.Email).map(u => ({ value: u.Email, label: `${u.Name} (${u.Email})` }));
            setCheckerOptions(mapped);
        }).catch(err => {
            console.error(err);
        });

        axios.get('/api/company', {
            headers: { Authorization: `Bearer ${localStorage.getItem('token')}` },
        }).then(res => {
            const comps = res.data.result || [];
            const mappedComps = comps.map(c => ({ value: c.Value, label: `${c.Text} (${c.Value})` }));
            setCompanyOptions(mappedComps);
        }).catch(err => {
            console.error(err);
        });

        axios.get('/api/department', {
            headers: { Authorization: `Bearer ${localStorage.getItem('token')}` },
        }).then(res => {
            const depts = res.data.result || [];
            const mappedDepts = depts.map(d => ({ value: d.Value, label: `${d.Text} (${d.Value})` }));
            setDepartmentOptions(mappedDepts);
        }).catch(err => {
            console.error(err);
        });
    }, []);

    return (
        <PermissionGuard menuName="demo.orchart-approval">
            <div className="flex flex-col w-full pb-32">
                <div className="flex flex-col items-start justify-between mb-8 gap-y-4 lg:flex-row lg:items-center">
                    <HeaderTitle
                        title={props.page_settings.title}
                        subtitle={props.page_settings.subtitle}
                        icon={IconUsersGroup}
                        color={true}
                    />
                    {canCreate('demo.orchart-approval') && (
                        <Create 
                            refreshFunction={refreshFunction} 
                            checkerOptions={checkerOptions}
                            companyOptions={companyOptions}
                            departmentOptions={departmentOptions}
                        />
                    )}
                </div>
                <DataTable 
                    key={refreshKey} 
                    refreshFunction={refreshFunction} 
                    checkerOptions={checkerOptions}
                    companyOptions={companyOptions}
                    departmentOptions={departmentOptions}
                />
            </div>
        </PermissionGuard>
    );
}

Index.layout = (page) => <AppLayout children={page} title="Orchart Approval" />;
