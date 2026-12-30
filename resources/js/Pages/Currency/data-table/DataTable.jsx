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
import {
    createColumnHelper,
    flexRender,
    getCoreRowModel,
    getFilteredRowModel,
    getPaginationRowModel,
    getSortedRowModel,
    useReactTable,
} from '@tanstack/react-table';
import { showErrorToast, showSuccessToast } from '@/lib/toastUtlis';
import { useCallback, useEffect, useMemo, useState } from 'react';

import { Edit } from '../edit/edit';
import axios from 'axios';
import callAPI from '@/config/callAPI';
import { formatDate } from '@/lib/utils';

const ROWS_PER_PAGE_OPTIONS = [10, 25, 50, 100];
const columnHelper = createColumnHelper();

const DataTable = ({ refreshFunction, currencys }) => {
    // State management
    const [data, setData] = useState([]);
    const [loading, setLoading] = useState(false);
    const [reloading, setReloading] = useState(false);
    const [globalFilter, setGlobalFilter] = useState('');
    const [sorting, setSorting] = useState([]);
    const [pagination, setPagination] = useState({
        pageIndex: 0,
        pageSize: 10,
    });

    // Server-side pagination state
    const [serverData, setServerData] = useState({
        totalRows: 0,
        totalPages: 0,
        currentPage: 1,
        lastPage: 1,
    });

    const { isOpen, onOpen, onOpenChange } = useDisclosure();
    const [deleteId, setDeleteId] = useState(null);

    // API Functions
    const deleteData = async (id) => {
        const url = `/api/demo/currency/${id}/destroy`;
        return callAPI({
            url,
            method: 'DELETE',
            token: true,
        });
    };

    const fetchData = useCallback(async () => {
        try {
            setLoading(true);

            const currentSort = sorting[0];
            const response = await axios.get('/api/demo/currency', {
                params: {
                    page: pagination.pageIndex + 1,
                    load: pagination.pageSize,
                    search: globalFilter || '',
                    filter: currentSort?.id || '',
                    direction: currentSort?.desc ? 'desc' : 'asc',
                },
                headers: {
                    Authorization: `Bearer ${localStorage.getItem('token')}`,
                },
            });

            const { result } = response.data;
            const { total, last_page, current_page, per_page, data: responseData } = result;

            setData(responseData || []);
            setServerData({
                totalRows: total,
                totalPages: Math.ceil(total / per_page),
                currentPage: current_page,
                lastPage: last_page,
            });
        } catch (error) {
            console.error('Failed to fetch data:', error);
            showErrorToast('Failed to fetch data');
        } finally {
            setLoading(false);
            setReloading(false);
        }
    }, [pagination.pageIndex, pagination.pageSize, globalFilter, sorting]);

    // Event Handlers
    const handleDelete = async () => {
        if (!deleteId) return;

        try {
            setLoading(true);
            const response = await deleteData(deleteId);

            if (response.data.meta.code === 200) {
                showSuccessToast('Data berhasil dihapus');
                await fetchData();
            }
        } catch (error) {
            showErrorToast('Data gagal dihapus');
        } finally {
            setDeleteId(null);
            onOpenChange();
            setLoading(false);
        }
    };

    const handleDeleteClick = (id) => {
        setDeleteId(id);
        onOpen();
    };

    const handleReload = () => {
        setReloading(true);
        fetchData();
    };

    // Column definitions
    const columns = useMemo(
        () => [
            columnHelper.display({
                id: 'index',
                header: '#',
                cell: ({ row }) => {
                    const index = row.index + 1 + pagination.pageIndex * pagination.pageSize;
                    return <span className="text-sm font-medium">{index}</span>;
                },
                enableSorting: false,
            }),
            columnHelper.accessor('CursExchange', {
                header: 'CursExchange',
                cell: ({ getValue }) => (
                    <Chip color="primary" variant="flat" size="md">
                        {getValue()}
                    </Chip>
                ),
                enableSorting: true,
            }),
            columnHelper.accessor('Value', {
                header: 'Value',
                cell: ({ getValue }) => (
                    <span className="font-medium">{new Intl.NumberFormat('id-ID').format(getValue())}</span>
                ),
                enableSorting: true,
            }),
            columnHelper.accessor('Datex', {
                header: 'Date',
                cell: ({ getValue }) => <span className="text-sm text-gray-600">{formatDate(getValue())}</span>,
                enableSorting: false,
            }),
            columnHelper.display({
                id: 'actions',
                header: 'Actions',
                cell: ({ row }) => (
                    <div className="flex items-center gap-2">
                        <Edit
                            id={row.original.id}
                            row={row.original}
                            refreshData={fetchData}
                            handleReload={handleReload}
                        />
                        <Button
                            isIconOnly
                            size="sm"
                            color="danger"
                            variant="flat"
                            onPress={() => handleDeleteClick(row.original.id)}
                        >
                            <IconTrash size={16} />
                        </Button>
                    </div>
                ),
                enableSorting: false,
            }),
        ],
        [pagination.pageIndex, pagination.pageSize, fetchData, handleReload],
    );

    // TanStack table instance
    const table = useReactTable({
        data,
        columns,
        state: {
            sorting,
            globalFilter,
            pagination,
        },
        onSortingChange: setSorting,
        onGlobalFilterChange: setGlobalFilter,
        onPaginationChange: setPagination,
        getCoreRowModel: getCoreRowModel(),
        getSortedRowModel: getSortedRowModel(),
        getFilteredRowModel: getFilteredRowModel(),
        getPaginationRowModel: getPaginationRowModel(),
        manualPagination: true,
        manualSorting: true,
        manualFiltering: true,
        pageCount: serverData.totalPages,
        debugTable: false,
    });

    // Effects
    useEffect(() => {
        fetchData();
    }, [refreshFunction]);

    useEffect(() => {
        fetchData();
    }, [fetchData]);

    // Custom header component with sorting
    const renderSortableHeader = (header) => {
        const canSort = header.column.getCanSort();
        const sorted = header.column.getIsSorted();

        return (
            <div className="flex items-center justify-between">
                <span className="font-semibold">{flexRender(header.column.columnDef.header, header.getContext())}</span>
                {canSort && (
                    <Button
                        isIconOnly
                        size="sm"
                        variant="light"
                        onPress={() => header.column.toggleSorting()}
                        className="min-w-unit-8 w-unit-8 h-unit-8"
                    >
                        <IconArrowsUpDown
                            size={14}
                            className={`transition-transform ${sorted === 'desc' ? 'rotate-180' : ''}`}
                            style={{
                                color: sorted ? '#006FEE' : '#71717a',
                            }}
                        />
                    </Button>
                )}
            </div>
        );
    };

    const topContent = useMemo(() => {
        return (
            <div className="flex flex-col gap-4 lg:flex-row lg:items-center mb-4">
                <Input
                    aria-label=""
                    placeholder="Search..."
                    value={globalFilter ?? ''}
                    onValueChange={(value) => {
                        setGlobalFilter(value);
                        // Reset to first page on search
                        table.setPageIndex(0);
                    }}
                    className="w-full lg:w-80"
                    size="md"
                    isClearable
                />
                <Button
                    // color="secondary"
                    // variant="flat"
                    size="md"
                    onPress={handleReload}
                    isLoading={reloading}
                    disabled={reloading}
                    startContent={!reloading && <IconRefresh size={16} />}
                >
                    {reloading ? 'Refreshing...' : 'Reload'}
                </Button>
            </div>
        );
    });

    const bottomContent = useMemo(() => {
        return (
            <div className="flex flex-col lg:flex-row items-center justify-between gap-4">
                <div className="text-sm text-center lg:text-left">
                    Total <span className="text-blue-600 font-semibold">{serverData.totalPages}</span> rows
                </div>

                <div className="flex flex-col lg:flex-row items-center gap-4">
                    {/* Rows per page */}
                    <div className="flex items-center gap-2">
                        <span className="text-sm">Rows per page:</span>
                        <select
                            className="bg-white outline-none border-default-200 text-default-700 p-2 ml-2 border-1 rounded-xl"
                            onChange={(e) => table.setPageSize(e.target.value)}
                        >
                            <option value="10">10</option>
                            <option value="15">15</option>
                            <option value="25">25</option>
                        </select>
                    </div>

                    {/* Page navigation */}
                    <div className="flex items-center gap-2">
                        <span className="text-sm">
                            Page {pagination.pageIndex + 1} of {serverData.totalPages || 1}
                        </span>

                        <div className="flex items-center gap-1">
                            <Button
                                isIconOnly
                                size="sm"
                                variant="flat"
                                isDisabled={!table.getCanPreviousPage() || loading}
                                onPress={() => table.previousPage()}
                            >
                                <IconChevronLeft size={16} />
                            </Button>

                            <Button
                                isIconOnly
                                size="sm"
                                variant="flat"
                                isDisabled={!table.getCanNextPage() || loading}
                                onPress={() => table.nextPage()}
                            >
                                <IconChevronRight size={16} />
                            </Button>
                        </div>
                    </div>
                </div>
            </div>
        );
    });

    return (
        <>
            {/* Table */}
            {/* <div className="rounded-lg border border-gray-200"> */}
                <Table
                    isBordered
                    isStriped
                    topContent={topContent}
                    bottomContent={bottomContent}
                    aria-label="Currency data table"
                    className="min-h-[400px]"
                >
                    <TableHeader>
                        {table.getHeaderGroups().map((headerGroup) =>
                            headerGroup.headers.map((header) => (
                                <TableColumn key={header.id} className="bg-[#063D56] text-white">
                                    {header.isPlaceholder ? null : renderSortableHeader(header)}
                                </TableColumn>
                            )),
                        )}
                    </TableHeader>

                    <TableBody
                        isLoading={loading}
                        loadingContent={<Spinner label="Loading..." />}
                        emptyContent="No data found"
                    >
                        {!loading && table.getRowModel().rows?.length > 0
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

            {/* Table Info */}

            {/* Delete Confirmation Modal */}
            <Modal
                isOpen={isOpen}
                onOpenChange={onOpenChange}
                placement="center"
                backdrop="blur"
                aria-label="Delete Confirmation Modal"
            >
                <ModalContent>
                    {(onClose) => (
                        <>
                            <ModalHeader>
                                <h3>Confirm Deletion</h3>
                            </ModalHeader>
                            <ModalBody>
                                <p>
                                    Are you sure you want to delete this data? This action cannot be undone and will
                                    permanently delete the data from our server.
                                </p>
                            </ModalBody>
                            <ModalFooter>
                                <Button variant="light" onPress={onClose} isDisabled={loading}>
                                    Cancel
                                </Button>
                                <Button color="danger" onPress={handleDelete} isLoading={loading}>
                                    Delete
                                </Button>
                            </ModalFooter>
                        </>
                    )}
                </ModalContent>
            </Modal>
        </>
    );
};

export default DataTable;
