import { Card, CardContent } from '@/Components/ui/card';

import AppLayout from '@/Layouts/AppLayout';
import { Create } from './create/create';
import DataTable from './data-table/DataTable';
import HeaderTitle from '@/Components/HeaderTitle';
import { IconUsersGroup } from '@tabler/icons-react';
import { useState } from 'react';

export default function Index(props) {
    const currency = props.currency;

    const convertedCurrency = currency.map((item) => ({
        value: item.Currency,
        label: item.Currency,
    }));

    const [refreshKey, setRefreshKey] = useState(0); // Key to force re-render
    const refreshFunction = () => setRefreshKey((prevKey) => prevKey + 1); // Increment key to trigger reload

    return (
        <div className="flex flex-col w-full pb-32">
            <div className="flex flex-col items-start justify-between mb-8 gap-y-4 lg:flex-row lg:items-center">
                <HeaderTitle
               color={true}
                    title={props.page_settings.title}
                    subtitle={props.page_settings.subtitle}
                    icon={IconUsersGroup}
                />
                <Create currencys={convertedCurrency} refreshFunction={refreshFunction} />
            </div>
            {/* <Card>
                <CardContent className="py-4"> */}
                    <DataTable key={refreshKey} refreshFunction={refreshFunction} currencys={convertedCurrency} />
                {/* </CardContent>
            </Card> */}
        </div>
    );
}

Index.layout = (page) => <AppLayout children={page} title="Currency" />;
