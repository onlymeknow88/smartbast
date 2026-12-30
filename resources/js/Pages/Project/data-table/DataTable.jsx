import {
    Button,
    Chip,
    Input,
    Modal,
    ModalBody,
    ModalContent,
    ModalFooter,
    ModalHeader,
    Spinner,
    Table,
    TableBody,
    TableCell,
    TableColumn,
    TableHeader,
    TableRow,
    useDisclosure,
} from '@heroui/react';
import { IconArrowsUpDown, IconChevronLeft, IconChevronRight, IconRefresh, IconTrash } from '@tabler/icons-react';
import { flexRender, getCoreRowModel, getPaginationRowModel, useReactTable } from '@tanstack/react-table';
import { useEffect, useMemo, useState } from 'react';

import Edit from '../edit/edit';
import ProjectDetailModal from '../detail/ProjectDetailModal';
import { SearchIcon } from 'lucide-react';
import axios from 'axios';
import callAPI from '@/config/callAPI';
import { formatCurrency } from '@/lib/utils';
import { showSuccessToast } from '@/lib/toastUtlis';
import { toast } from 'sonner';
import { usePermission } from '@/hooks/usePermission';

// Add spinner animation styles
if (typeof document !== 'undefined') {
    const styleSheet = document.createElement('style');
    styleSheet.type = 'text/css';
    styleSheet.innerText = `
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        .animate-spin {
            animation: spin 1s linear infinite;
        }
    `;
    document.head.appendChild(styleSheet);
}

export function DataTable({ refreshFunction, vendors, project_types, units, dept_groups, currencys, companies }) {
    const { canEdit, canDelete } = usePermission();
    const [currentPage, setCurrentPage] = useState(1);
    const [perPage, setPerPage] = useState(10);
    const [globalFilter, setGlobalFilter] = useState('');
    const [sorting, setSorting] = useState([]);
    const [data, setData] = useState([]);
    const [totalPages, setTotalPages] = useState(0);
    const [lastPage, setLastPage] = useState(1);
    const [deleteId, setDeleteId] = useState(null);

    const [isLoading, setIsLoading] = useState(false);
    const [isReloading, setIsReloading] = useState(false);

    const { isOpen, onOpen, onOpenChange } = useDisclosure();

    const columns = [
        {
            accessorKey: 'index',
            id: 'index',
            header: '#',
            enableSorting: false,
            cell: ({ row }) => (currentPage - 1) * perPage + row.index + 1,
        },
        {
            accessorKey: 'PRNum',
            id: 'PRNum',
            header: 'PR Number',
            enableSorting: true,
        },
        {
            accessorKey: 'ProjectName',
            id: 'ProjectName',
            header: 'Transaction Name',
            enableSorting: true,
        },
        {
            accessorKey: 'Abbreviation',
            id: 'Abbreviation',
            header: 'Abbreviation',
            enableSorting: false,
        },
        {
            accessorKey: 'ProjectValue',
            id: 'ProjectValue',
            header: 'Transaction Value',
            enableSorting: true,
            cell: ({ row }) => formatCurrency(row.original.ProjectValue, row.original.Currency),
        },
        {
            accessorKey: 'VendorId',
            id: 'VendorId',
            header: 'Vendor ID',
            enableSorting: false,
            cell: ({ row }) => row.original.VendorName || '-',
        },
        {
            accessorKey: 'ProjectType',
            id: 'ProjectType',
            header: 'Transaction Type',
            enableSorting: false,
        },
        {
            accessorKey: 'stsDraft',
            id: 'stsDraft',
            header: 'Status Draft',
            enableSorting: true,
            cell: ({ row }) => (
                <>
                    {row.original.stsDraft == 1 ? (
                        <Chip color="default" variant="flat" size="sm">
                            DRAFT
                        </Chip>
                    ) : (
                        ''
                    )}
                </>
            ),
        },
        {
            accessorKey: 'action',
            id: 'action',
            header: 'Action',
            enableSorting: false,
            cell: ({ row }) => (
                <div className="flex items-center gap-1">
                    <ProjectDetailModal projectId={row.original.id} />
                    {canEdit('demo.transaction') && (
                        <Edit
                            key={row.original.id}
                            id={row.original.id}
                            row={row.original}
                            refreshData={fetchAmi}
                            vendors={vendors}
                            project_types={project_types}
                            dept_groups={dept_groups}
                            units={units}
                            currencys={currencys}
                            companies={companies}
                            handleReload={handleReload}
                        />
                    )}
                    {canDelete('demo.transaction') && (
                        <Button
                            color="danger"
                            size="sm"
                            isIconOnly
                            onPress={() => {
                                setDeleteId(row.original.id);
                                onOpen();
                            }}
                        >
                            <IconTrash size={16} />
                        </Button>
                    )}
                </div>
            ),
        },
    ];

    const deleteData = (id) => {
        const url = '/api/demo/transaction/' + id + '/destroy';
        return callAPI({
            url,
            method: 'DELETE',
            token: true,
        });
    };

    const handleDelete = async () => {
        try {
            setIsLoading(true);
            const res = await deleteData(deleteId);
            if (res.data.meta.code === 200) {
                setTimeout(() => {
                    showSuccessToast('Data berhasil dihapus');
                    handleReload();
                    onOpenChange(false);
                }, 1000);
            }
        } catch (error) {
            toast.error('Data gagal dihapus');
        } finally {
            setIsLoading(false);
        }
    };

    const fetchAmi = async () => {
        try {
            setIsLoading(true);
            const sortingParam = sorting.length > 0 ? sorting[0] : null;

            const response = await axios.get('/api/demo/transaction', {
                params: {
                    page: currentPage,
                    load: perPage,
                    search: globalFilter || '',
                    filter: sortingParam?.id || '',
                    direction: sortingParam?.desc ? 'desc' : 'asc',
                },
                headers: {
                    Authorization: `Bearer ${localStorage.getItem('token')}`,
                },
            });

            const { result } = response.data;
            const { data: tableData, total, last_page, current_page, per_page } = result;

            setData(tableData || []);
            setPerPage(per_page || perPage);
            setTotalPages(total || 0);
            setCurrentPage(current_page || currentPage);
            setLastPage(last_page || 1);
        } catch (error) {
            console.error('Failed to fetch data:', error);
            setData([]);
            setTotalPages(0);
            setLastPage(1);
            toast.error('Gagal memuat data');
        } finally {
            setIsLoading(false);
            setIsReloading(false);
        }
    };

    const table = useReactTable({
        data,
        columns,
        state: {
            globalFilter,
            sorting,
        },
        getCoreRowModel: getCoreRowModel(),
        getPaginationRowModel: getPaginationRowModel(),
        manualPagination: true,
        manualSorting: true,
        pageCount: lastPage,
        onGlobalFilterChange: setGlobalFilter,
        onSortingChange: setSorting,
    });

    useEffect(() => {
        fetchAmi();
    }, [perPage, currentPage, globalFilter, sorting]);

    const handlePerPageChange = (value) => {
        setPerPage(Number(value));
        setCurrentPage(1);
    };

    const handleNext = () => {
        if (currentPage < lastPage) {
            setCurrentPage((prev) => prev + 1);
        }
    };

    const handlePrevious = () => {
        if (currentPage > 1) {
            setCurrentPage((prev) => prev - 1);
        }
    };

    const handleSearch = (e) => {
        setGlobalFilter(e.target.value);
        setCurrentPage(1);
    };

    const handleSort = (columnId) => {
        if (!columns.find((col) => col.id === columnId)?.enableSorting) return;

        const currentSort = sorting.find((sort) => sort.id === columnId);
        let newSorting = [];

        if (currentSort) {
            newSorting = [
                {
                    id: columnId,
                    desc: !currentSort.desc,
                },
            ];
        } else {
            newSorting = [
                {
                    id: columnId,
                    desc: false,
                },
            ];
        }

        setSorting(newSorting);
    };

    const handleReload = () => {
        setIsReloading(true);
        fetchAmi();
    };

    const topContent = useMemo(() => {
        return (
            <div className="flex flex-col gap-4 lg:flex-row lg:items-center mb-4">
                <Input
                    className="w-full sm:w-1/4"
                    size="md"
                    isClearable
                    color="primary"
                    variant="bordered"
                    placeholder="Search..."
                    value={globalFilter ?? ''}
                    onClear={() => setGlobalFilter('')}
                    onChange={handleSearch}
                    startContent={<SearchIcon />}
                    classNames={{
                        inputWrapper: ' hover:!border-blue-500 bg-white focus-within:!bg-white text-lg',
                    }}
                />
                <Button
                    // color="secondary"
                    // variant="flat"
                    size="md"
                    onPress={handleReload}
                    isLoading={isReloading}
                    disabled={isReloading}
                    startContent={!isReloading && <IconRefresh size={16} />}
                >
                    {isReloading ? 'Refreshing...' : 'Reload'}
                </Button>
            </div>
        );
    });

    const bottomContent = useMemo(() => {
        return (
            <div className="flex flex-col lg:flex-row items-center justify-between mt-6 space-y-4 lg:space-y-0">
                <div className="text-sm text-center lg:text-left">
                    Total <span className="text-blue-600 font-semibold">{totalPages}</span> rows
                </div>

                <div className="flex items-center space-y-4 lg:space-y-0 lg:space-x-6 flex-col lg:flex-row">
                    {/* Rows per page selector */}
                    <div className="flex items-center space-x-2">
                        <span className="text-sm font-medium">Rows per page</span>
                        <select
                            className="bg-white outline-none border-default-200 text-default-700 p-2 ml-2 border-1 rounded-xl"
                            onChange={(e) => handlePerPageChange(e.target.value)}
                        >
                            <option value="10">10</option>
                            <option value="15">15</option>
                            <option value="25">25</option>
                        </select>
                    </div>

                    {/* Page info */}
                    <div className="text-sm font-medium text-center">
                        Page {currentPage} of {lastPage}
                    </div>

                    {/* Navigation buttons */}
                    <div className="flex items-center space-x-2">
                        <Button
                            variant="flat"
                            size="sm"
                            isIconOnly
                            onPress={handlePrevious}
                            isDisabled={currentPage === 1 || isLoading}
                        >
                            <IconChevronLeft size={16} />
                        </Button>
                        <Button
                            variant="flat"
                            size="sm"
                            isIconOnly
                            onPress={handleNext}
                            isDisabled={currentPage === lastPage || isLoading}
                        >
                            <IconChevronRight size={16} />
                        </Button>
                    </div>
                </div>
            </div>
        );
    });

    return (
        <>
            {/* Search and Reload Controls */}

            {/* Table */}
            {/* <div className="rounded-lg"> */}
            <Table
                isBordered
                isStriped
                topContent={topContent}
                bottomContent={bottomContent}
                aria-label="Transaction data table"
                className="min-h-[400px]"
            >
                <TableHeader>
                    {table.getHeaderGroups().map((headerGroup) =>
                        headerGroup.headers.map((header) => (
                            <TableColumn key={header.id} className="bg-[#063D56] text-white">
                                {header.isPlaceholder ? null : (
                                    <div className="flex items-center justify-between">
                                        <span className="font-semibold">
                                            {typeof header.column.columnDef.header === 'function'
                                                ? header.column.columnDef.header()
                                                : header.column.columnDef.header}
                                        </span>

                                        {header.column.columnDef.enableSorting && (
                                            <Button
                                                variant="light"
                                                size="sm"
                                                isIconOnly
                                                onPress={() => handleSort(header.column.id)}
                                                className="ml-2 text-white hover:bg-blue-700"
                                            >
                                                <IconArrowsUpDown
                                                    size={14}
                                                    className={`transition-transform duration-200 ${
                                                        sorting.find((sort) => sort.id === header.column.id)
                                                            ? sorting.find((sort) => sort.id === header.column.id)?.desc
                                                                ? 'rotate-180'
                                                                : 'rotate-0'
                                                            : ''
                                                    }`}
                                                />
                                            </Button>
                                        )}
                                    </div>
                                )}
                            </TableColumn>
                        )),
                    )}
                </TableHeader>

                <TableBody
                    emptyContent="No data found"
                    isLoading={isLoading}
                    loadingContent={<Spinner label="Loading..." />}
                >
                    {!isLoading && table.getRowModel().rows?.length > 0
                        ? table.getRowModel().rows.map((row) => (
                              <TableRow key={row.id}>
                                  {row.getVisibleCells().map((cell) => (
                                      <TableCell key={cell.id} className="text-sm">
                                          {flexRender(cell.column.columnDef.cell, cell.getContext())}
                                      </TableCell>
                                  ))}
                              </TableRow>
                          ))
                        : []}
                </TableBody>
            </Table>
            {/* </div> */}

            {/* Pagination Controls */}

            {/* Delete Confirmation Modal */}
            <Modal isOpen={isOpen} onOpenChange={onOpenChange} backdrop="blur">
                <ModalContent>
                    {(onClose) => (
                        <>
                            <ModalHeader className="flex flex-col gap-1">Confirm Delete</ModalHeader>
                            <ModalBody>
                                <p>Are you sure you want to delete this data?</p>
                                <p className="text-sm text-gray-500">
                                    This action cannot be undone. This will permanently delete the data from the server.
                                </p>
                            </ModalBody>
                            <ModalFooter>
                                <Button color="default" variant="light" onPress={onClose} disabled={isLoading}>
                                    Cancel
                                </Button>
                                <Button
                                    color="danger"
                                    onPress={handleDelete}
                                    isLoading={isLoading}
                                    disabled={isLoading}
                                >
                                    Delete
                                </Button>
                            </ModalFooter>
                        </>
                    )}
                </ModalContent>
            </Modal>
        </>
    );
}
