import { Card, CardContent } from '@/Components/ui/card';
import { useEffect, useState } from 'react';

import AppLayout from '@/Layouts/AppLayout';
import { Create } from './create';
import  DataTable  from './data-table/DataTable';
import HeaderTitle from '@/Components/HeaderTitle';
import { IconUserBolt } from '@tabler/icons-react';
import axios from 'axios';

export default function Index(props) {
    // useEffect(() => {
    //     const token = localStorage.getItem('token');

    //     if (!token) {
    //         // Redirect to login if no token is found
    //         window.location.href = route('login');
    //     } else {
    //         // Optionally, validate the token with the server
    //         axios
    //             .get('/api/validate-token', {
    //                 headers: { Authorization: `Bearer ${token}` },
    //             })
    //             .catch(() => {
    //                 // Redirect to login if token is invalid
    //                 localStorage.removeItem('token'); // Clear the token
    //                 window.location.href = route('login');
    //             });
    //     }
    // }, []);

    const [refreshKey, setRefreshKey] = useState(0); // Key to force re-render
        const refreshFunction = () => setRefreshKey((prevKey) => prevKey + 1); // Increment key to trigger reload

    return (
        <div className="flex flex-col w-full pb-32">
            <div className="flex flex-col items-start justify-between mb-8 gap-y-4 lg:flex-row lg:items-center">
                <HeaderTitle
                    title={props.page_settings.title}
                    subtitle={props.page_settings.subtitle}
                    icon={IconUserBolt}
                    color={true}
                />
                <Create refreshFunction={refreshFunction} />
            </div>
                    <DataTable refreshKey={refreshKey} refreshFunction={refreshFunction} />
        </div>
    );
}

Index.layout = (page) => <AppLayout children={page} title="Vendor" />;
