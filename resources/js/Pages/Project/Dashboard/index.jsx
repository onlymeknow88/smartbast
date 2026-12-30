import { Autocomplete, AutocompleteItem, Card, CardBody, CardHeader } from '@heroui/react';
import { useEffect, useState } from 'react';

import AppLayout from '@/Layouts/AppLayout';
import { Charts } from './Charts';
import HeaderTitle from '@/Components/HeaderTitle';
import { History } from './History';
import { IconDashboard } from '@tabler/icons-react';
import { Status } from './Status';
import PermissionGuard from '@/Components/PermissionGuard';
import axios from 'axios';
import { getCurrentDateTime } from '@/lib/utils';

export default function Index(props) {
    const [charts, setCharts] = useState(null);
    const [status, setStatus] = useState({});
    const [history, setHistory] = useState([]);
    const [currentPage, setCurrentPage] = useState(1);
    const [perPage, setPerPage] = useState(10);
    const [totalPages, setTotalPages] = useState(1);
    const [lastPage, setLastPage] = useState(1);
    const [loading, setLoading] = useState(false);
    const [statusFilter, setStatusFilter] = useState('');
    const [sortVendors, setSortVendors] = useState('all');

    const { data: vendors } = props.vendors;

    const convertedDataVendor = [
        { label: 'ALL', value: 'all' }, // Add "Select All" option
        ...vendors.map((vendor) => ({
            label: vendor.VendorName,
            value: vendor.VendorNo,
        })),
    ];

    const fetchHistory = async (label = '') => {
        setLoading(true);
        try {
            const response = await axios.get('/api/demo/dashboard', {
                params: {
                    page: currentPage,
                    load: perPage,
                    status: label,
                    vendor: sortVendors === 'all' ? '' : sortVendors,
                },
                headers: {
                    Authorization: `Bearer ${localStorage.getItem('token')}`,
                },
            });

            const data = response.data.result;

            // Sesuaikan dengan struktur data dari API
            setCharts(data.charts);
            setStatus(data.status);
            setHistory(data.projects?.data || data.projects || []);

            // Pagination info
            if (data.projects && data.projects.meta) {
                setTotalPages(data.projects.meta.total);
                setCurrentPage(data.projects.meta.current_page);
                setLastPage(data.projects.meta.last_page);
            } else if (data.projects && data.projects.last_page) {
                setTotalPages(data.projects.total);
                setCurrentPage(data.projects.current_page);
                setLastPage(data.projects.last_page);
            }
        } catch (error) {
            console.error('Error fetching history:', error);
        } finally {
            setLoading(false);
        }
    };

    const handlePerPage = (value) => {
        setPerPage(parseInt(value));
        setCurrentPage(1);
    };

    const handleNext = () => {
        if (currentPage < lastPage) {
            setCurrentPage(currentPage + 1);
        }
    };

    const handlePrevious = () => {
        if (currentPage > 1) {
            setCurrentPage(currentPage - 1);
        }
    };

    useEffect(() => {
        fetchHistory(statusFilter);
    }, [perPage, currentPage, statusFilter, sortVendors]);

    // Handle ComboBox selection
    const handleCompanySelect = (value) => {
        if (value === 'all' || !value) {
            setSortVendors('all');
        } else {
            setSortVendors(value);
        }
        setCurrentPage(1);
    };

    const [currentDateTime, setCurrentDateTime] = useState('');

    useEffect(() => {
        const updateDateTime = () => {
            setCurrentDateTime(getCurrentDateTime());
        };

        updateDateTime();
        const intervalId = setInterval(updateDateTime, 1000); // Update every second

        return () => clearInterval(intervalId); // Clean up on unmount
    }, []);

    return (
        <PermissionGuard menuName="demo.dashboard">
            <div className="flex flex-col w-full">
            <div className="flex flex-col items-start justify-between mb-8 gap-y-4 lg:flex-row lg:items-center">
                <HeaderTitle
                    color={true}
                    title={props.page_settings.title}
                    subtitle={props.page_settings.subtitle}
                    icon={IconDashboard}
                />
                <div className="flex items-center space-x-2 z-[1]">
                    {/* <DatePickerWithRange /> */}
                    <h5 className="text-md text-white">{currentDateTime}</h5>
                </div>
            </div>
            <div className="space-y-4">
                <div className="gap-4">
                    <Card className="col-span-5 p-4">
                        <CardHeader>
                            {/* <CardTitle> */}
                            <div className="flex flex-row justify-between items-center gap-4">
                                <span className="text-lg font-semibold">Transaction Approval List</span>
                                {/* <Link href={route('vendor.transaction-vendor.index')} className="text-gray-400 text-md">
                                        See All
                                    </Link> */}
                            </div>
                            {/* </CardTitle> */}
                            {/* <CardDescription></CardDescription> */}
                        </CardHeader>
                        <CardBody>
                            {' '}
                            <div className="flex mb-4 gap-4">
                                {/* <label className="w-[px] text-sm ">
                                    Filter by Vendors :{" "}
                                </label> */}
                                {/* <div className="w-full"> */}
                                <Autocomplete
                                    label="Filter by Vendors"
                                    labelPlacement="outside-left"
                                    defaultItems={convertedDataVendor}
                                    variant="bordered"
                                    color="primary"
                                    // className='bg-blue-500'
                                    radius="md"
                                    selectedKey={sortVendors}
                                    onSelectionChange={handleCompanySelect}
                                >
                                    {(item) => <AutocompleteItem key={item.value}>{item.label}</AutocompleteItem>}
                                </Autocomplete>
                                {/* </div> */}
                            </div>
                            <History
                                history={history}
                                vendors={vendors}
                                perPage={perPage}
                                currentPage={currentPage}
                                lastPage={lastPage}
                                next={handleNext}
                                previous={handlePrevious}
                                handlePerPage={handlePerPage}
                                totalPages={totalPages}
                                loading={loading}
                            />
                        </CardBody>
                    </Card>
                </div>
                <div className="grid gap-4 md:grid-cols-2 lg:grid-cols-7">
                    <Card className="col-span-3 p-4">
                        <CardHeader className="font-semibold text-lg">Status Document</CardHeader>
                        <CardBody className="">
                            <div className="flex flex-col justify-center items-center gap-4">
                                <Status status={status} />
                                <div className="flex flex-row justify-between gap-4 w-full">
                                    <div className="flex flex-col">
                                        <div className="flex flex-row items-start lg:items-center gap-2">
                                            <div className="lg:w-3 w-4 lg:h-3 h-4 bg-blue-600 rounded" />
                                            <div className="flex lg:flex-row flex-col lg:gap-2">
                                                <span className="text-sm">{status.wait?.name}</span>
                                                <span className="text-sm text-gray-400">{status.wait?.value}</span>
                                            </div>
                                        </div>
                                        <div className="flex flex-row items-start lg:items-center gap-2">
                                            <div className="lg:w-3 w-4 lg:h-3 h-4 bg-yellow-300 rounded" />
                                            <div className="flex lg:flex-row flex-col lg:gap-2">
                                                <span className="text-sm">{status.onprogres?.name}</span>
                                                <span className="text-sm text-gray-400">{status.onprogres?.value}</span>
                                            </div>
                                        </div>
                                        <div className="flex flex-row items-start lg:items-center gap-2">
                                            <div className="lg:w-3 w-4 lg:h-3 h-4 bg-gray-500 rounded" />
                                            <div className="flex lg:flex-row flex-col lg:gap-2">
                                                <span className="text-sm">{status.draft?.name}</span>
                                                <span className="text-sm text-gray-400">{status.draft?.value}</span>
                                            </div>
                                        </div>
                                    </div>
                                    <div className="flex flex-col">
                                        <div className="flex flex-row items-start lg:items-center gap-2">
                                            <div className="lg:w-3 w-4 lg:h-3 h-4 bg-green-500 rounded" />
                                            <div className="flex lg:flex-row flex-col lg:gap-2">
                                                <span className="text-sm">{status.approve?.name}</span>
                                                <span className="text-sm text-gray-400">{status.approve?.value}</span>
                                            </div>
                                        </div>
                                        <div className="flex flex-row items-start lg:items-center gap-2">
                                            <div className="lg:w-3 w-4 lg:h-3 h-4 bg-red-500 rounded" />
                                            <div className="flex lg:flex-row flex-col lg:gap-2">
                                                <span className="text-sm">{status.reject?.name}</span>
                                                <span className="text-sm text-gray-400">{status.reject?.value}</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </CardBody>
                    </Card>
                    <Card className="col-span-4 p-4">
                        <CardHeader className="font-semibold text-lg">Approval Progress</CardHeader>
                        <CardBody>
                            <Charts charts={charts} fetchHistory={fetchHistory} />
                        </CardBody>
                    </Card>
                </div>
                {/* <div className="gap-4">
                    <Card className="col-span-5">
                        <CardHeader>
                            <CardTitle>
                                <div className="flex flex-row justify-between items-center gap-4">
                                    <span className="text-md font-semibold">Progres Monitoring BAPP/BAST</span>
                                </div>
                            </CardTitle>
                            <CardDescription></CardDescription>
                        </CardHeader>
                        <CardContent>
                           <StatusTable/>
                        </CardContent>
                    </Card>
                </div> */}
            </div>
        </div>
        </PermissionGuard>
    );
}

Index.layout = (page) => <AppLayout children={page} title="Dashboard" />;
