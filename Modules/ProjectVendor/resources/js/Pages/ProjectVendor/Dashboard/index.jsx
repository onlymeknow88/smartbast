import { Card, CardBody, CardHeader } from '@heroui/react';
import { useEffect, useState } from 'react';

import AppLayout from '@/Layouts/AppLayout';
import HeaderTitle from '@/Components/HeaderTitle';
import { History } from './History';
import { IconDashboard } from '@tabler/icons-react';
import { Link } from '@inertiajs/react';
import { Status } from './Status';
import axios from 'axios';
import { useLanguage } from '@/hooks/useLanguage';

export default function Index(props) {
    const { t } = useLanguage();
    const [history, setHistory] = useState([]);
    const [status, setStatus] = useState([]);

    const [currentPage, setCurrentPage] = useState(0);

    const [perPage, setPerPage] = useState(10);
    const [totalPages, setTotalPages] = useState();
    // const [selectStatus, setSelectStatus] = useState('');

    const [lastPage, setLastPage] = useState();
    const [prevPage, setPrevPage] = useState(null);
    const [nextPage, setNextPage] = useState(null);
    const [isLoadingPage, setIsLoadingPage] = useState(false);

    const handlePerPage = (e) => {
        console.log(e);

        setPerPage(e);
        setCurrentPage(1);
    };

    const handleNext = () => {
        if (currentPage < lastPage) {
            setIsLoadingPage(true);
            setTimeout(() => {
                setCurrentPage((prev) => prev + 1);
                setIsLoadingPage(false);
            }, 500);
        }
    };

    const handlePrevious = () => {
        if (currentPage > 1) {
            setIsLoadingPage(true);
            setTimeout(() => {
                setCurrentPage((prev) => prev - 1);
                setIsLoadingPage(false);
            }, 500);
        }
    };

    const fetchHistory = async () => {
        try {
            const response = await axios.get('/api/vendor/dashboard-vendor', {
                headers: {
                    Authorization: `Bearer ${localStorage.getItem('token')}`,
                },
            });

            const {
                beritaAcara,
                beritaAcara: { total, last_page, current_page, prev_page_url, next_page_url, per_page },
            } = response.data.result;

            console.log(beritaAcara);
            setPerPage(per_page);
            setTotalPages(total);
            setCurrentPage(current_page);
            setPrevPage(prev_page_url);
            setNextPage(next_page_url);
            setLastPage(last_page);
            setHistory(response.data.result.beritaAcara.data);
            setStatus(response.data.result.status);
            console.log('tes', response.data.result.beritaAcara);
        } catch (error) {
            console.error('Error fetching history:', error);
        }
    };

    useEffect(() => {
        fetchHistory();
    }, []);

    return (
        <div className="flex flex-col w-full">
            <div className="flex flex-col items-start justify-between mb-8 gap-y-4 lg:flex-row lg:items-center">
                <HeaderTitle
                    color={true}
                    title={props.page_settings.title}
                    subtitle={props.page_settings.subtitle}
                    icon={IconDashboard}
                />

                {/* <div className="flex items-center space-x-2">
                    <DatePickerWithRange />
                </div> */}
            </div>
            <div className="space-y-4">
                <div className="gap-4">
                    <Card className="col-span-5 p-4">
                        <CardHeader>
                            <div className="flex flex-row justify-between items-center gap-4">
                                <span className="text-md font-semibold">{t('progressMonitoring')}</span>
                                <Link href={route('vendor.transaction-vendor.index')} className="text-gray-400 text-md">
                                    See All
                                </Link>
                            </div>
                        </CardHeader>
                        <CardBody>
                            {' '}
                            <History
                                next={handleNext}
                                previous={handlePrevious}
                                currentPage={currentPage}
                                perPage={perPage}
                                totalPages={totalPages}
                                lastPage={lastPage}
                                handlePerPage={handlePerPage}
                                history={history}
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
                                                <span className="text-sm">Waiting for Approval</span>
                                                <span className="text-sm text-gray-400">{status.wait?.value}</span>
                                            </div>
                                        </div>
                                        <div className="flex flex-row items-start lg:items-center gap-2">
                                            <div className="lg:w-3 w-4 lg:h-3 h-4 bg-yellow-300 rounded" />
                                            <div className="flex lg:flex-row flex-col lg:gap-2">
                                                <span className="text-sm">OnProgress</span>
                                                <span className="text-sm text-gray-400">{status.onprogres?.value}</span>
                                            </div>
                                        </div>
                                        <div className="flex flex-row items-start lg:items-center gap-2">
                                            <div className="lg:w-3 w-4 lg:h-3 h-4 bg-gray-500 rounded" />
                                            <div className="flex lg:flex-row flex-col lg:gap-2">
                                                <span className="text-sm">Draft</span>
                                                <span className="text-sm text-gray-400">{status.draft?.value}</span>
                                            </div>
                                        </div>
                                    </div>
                                    <div className="flex flex-col">
                                        <div className="flex flex-row items-start lg:items-center gap-2">
                                            <div className="lg:w-3 w-4 lg:h-3 h-4 bg-green-500 rounded" />
                                            <div className="flex lg:flex-row flex-col lg:gap-2">
                                                <span className="text-sm">Approved</span>
                                                <span className="text-sm text-gray-400">{status.approve?.value}</span>
                                            </div>
                                        </div>
                                        <div className="flex flex-row items-start lg:items-center gap-2">
                                            <div className="lg:w-3 w-4 lg:h-3 h-4 bg-red-500 rounded" />
                                            <div className="flex lg:flex-row flex-col lg:gap-2">
                                                <span className="text-sm">Rejected</span>
                                                <span className="text-sm text-gray-400">{status.reject?.value}</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </CardBody>
                    </Card>
                    {/* <Card className="col-span-4">
                        <CardHeader>
                            <CardTitle>History List</CardTitle>
                            <CardDescription></CardDescription>
                        </CardHeader>
                        <CardContent>
                            <History />
                        </CardContent>
                    </Card> */}
                </div>
            </div>
        </div>
    );
}

Index.layout = (page) => <AppLayout children={page} title="Dashboard" />;
