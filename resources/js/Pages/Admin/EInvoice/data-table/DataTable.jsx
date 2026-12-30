import {
    Button,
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
import { IconArrowsUpDown, IconChevronLeft, IconChevronRight, IconRefresh, IconSearch, IconTrash } from '@tabler/icons-react';
import {
    createColumnHelper,
    flexRender,
    getCoreRowModel,
    getPaginationRowModel,
    getSortedRowModel,
    useReactTable,
} from '@tanstack/react-table';
import { showErrorToast, showSuccessToast } from '@/lib/toastUtlis';
import { useCallback, useEffect, useMemo, useState } from 'react';

import { Edit } from '../edit';
import ResetPassword from '../reset-password/resetpassword';
// import { Edit } from "../edit/edit"; // Sesuaikan path jika tidak ada
import axios from 'axios';
import { useDebounce } from 'use-debounce';

const ROWS_PER_PAGE_OPTIONS = [10, 25, 50, 100];
const columnHelper = createColumnHelper();

const DataTable = ({ refreshKey, refreshFunction }) => {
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

    const [debounceValue] = useDebounce(globalFilter, 1000);

    // Server-side state
    const [serverData, setServerData] = useState({
        totalRows: 0,
        totalPages: 0,
        currentPage: 1,
        lastPage: 1,
    });

    const { isOpen, onOpen, onOpenChange } = useDisclosure();
    const [deleteId, setDeleteId] = useState(null);
    const [pageInput, setPageInput] = useState('');

    // API: Delete function (jika endpoint delete tersedia)
    const deleteData = async (id) => {
        const url = `/api/demo/einvoice/${id}/destroy`;
        return axios.delete(url, {
            headers: {
                Authorization: `Bearer ${localStorage.getItem('token')}`,
            },
        });
    };

    // Fetch data dari API
    const fetchData = useCallback(async () => {
        try {
            setLoading(true);
            const currentSort = sorting[0];

            const response = await axios.get('/api/demo/einvoice', {
                params: {
                    page: pagination.pageIndex + 1,
                    load: pagination.pageSize,
                    search: debounceValue || '',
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
            console.error('Failed to fetch einvoice data:', error);
            showErrorToast('Gagal memuat data e-Invoice');
        } finally {
            setLoading(false);
            setReloading(false);
        }
    }, [pagination.pageIndex, pagination.pageSize, debounceValue, sorting]);

    // Handle delete
    const handleDelete = async () => {
        if (!deleteId) return;

        try {
            setLoading(true);
            const response = await deleteData(deleteId);

            if (response.data?.meta?.code === 200) {
                showSuccessToast('Data berhasil dihapus');
                await fetchData();
            } else {
                showErrorToast('Gagal menghapus data');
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

    // Definisi kolom (sesuaikan dengan struktur data einvoice)
    const columns = useMemo(() => {
        return [
            columnHelper.display({
                id: 'index',
                header: '#',
                cell: ({ row }) => {
                    const index = row.index + 1 + pagination.pageIndex * pagination.pageSize;
                    return <span className="text-sm font-medium">{index}</span>;
                },
                enableSorting: false,
            }),
            columnHelper.accessor('VendorNo', {
                header: 'VendorNo',
                enableSorting: true,
            }),
            columnHelper.accessor('VendorName', {
                header: 'VendorName',
                enableSorting: true,
            }),
            columnHelper.accessor('Abbreviation', {
                header: 'Abbreviation',
                enableSorting: true,
            }),
            columnHelper.accessor('Email', {
                header: 'Email',
                enableSorting: true,
            }),
            columnHelper.accessor('EmailPIC', {
                header: 'EmailPIC',
                enableSorting: true,
            }),
            columnHelper.display({
                id: 'actions',
                header: 'Actions',
                cell: ({ row }) => (
                    <div className="flex items-center gap-2">
                        {/* Reset Password Button */}
                        <ResetPassword row={row.original} />
                        {/* Edit Button (jika ada komponen Edit) */}
                        <Edit
                            id={row.original.Id}
                            row={row.original}
                            refreshFunction={fetchData}
                            handleReload={handleReload}
                        />
                        <Button
              isIconOnly
              size="sm"
              color="danger"
              variant="flat"
              onPress={() => handleDeleteClick(row.original.Id)}
            >
              <IconTrash size={16} />
            </Button>
                    </div>
                ),
                enableSorting: false,
            }),
        ];
    }, [pagination.pageIndex, pagination.pageSize, fetchData, handleReload]);

    // Konfigurasi TanStack Table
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
        getPaginationRowModel: getPaginationRowModel(),
        manualPagination: true,
        manualSorting: true,
        manualFiltering: true,
        pageCount: serverData.lastPage,
        debugTable: false,
    });

    // Efect: Reload saat refreshFunction atau dependency berubah
    useEffect(() => {
        fetchData();
    }, [refreshKey, fetchData]);

    // Page jump handlers (defined after table)
    const handlePageJump = (e) => {
        if (e.key === 'Enter' && pageInput) {
            const pageNumber = parseInt(pageInput, 10);
            if (!isNaN(pageNumber) && pageNumber >= 1 && pageNumber <= serverData.lastPage) {
                table.setPageIndex(pageNumber - 1);
                setPageInput('');
                e.target?.blur();
            } else {
                showErrorToast(`Please enter a valid page number between 1 and ${serverData.lastPage}`);
                setPageInput('');
            }
        }
    };

    const handlePageInputFocus = () => {
        // Clear input on focus so user can type fresh
        setPageInput('');
    };

    const handlePageInputBlur = () => {
        if (!pageInput) {
            return; // Don't do anything if input is empty
        }
        // Try to jump to the page if user clicks away without pressing Enter
        const pageNumber = parseInt(pageInput, 10);
        if (!isNaN(pageNumber) && pageNumber >= 1 && pageNumber <= serverData.lastPage) {
            table.setPageIndex(pageNumber - 1);
        }
        setPageInput('');
    };

    // Custom Header dengan Sorting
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

    // Top Content: Search & Reload
    const topContent = useMemo(() => {
        return (
            <div className="flex flex-col gap-4 lg:flex-row lg:items-center mb-4">
                <Input
                    aria-label="Search einvoice"
                    placeholder="Search..."
                    value={globalFilter ?? ''}
                    onValueChange={(value) => {
                        setGlobalFilter(value);
                        table.setPageIndex(0); // Reset ke halaman pertama saat search
                    }}
                    className="w-full lg:w-80"
                    size="md"
                    isClearable
                    startContent={<IconSearch size={16} />}
                />
                <Button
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
    }, [globalFilter, reloading, handleReload, table]);

    // Bottom Content: Rows per page & Pagination
    const bottomContent = useMemo(() => {
        return (
            <div className="flex flex-col lg:flex-row items-center justify-between gap-4">
                <div className="text-sm text-center lg:text-left">
                    Total <span className="text-blue-600 font-semibold">{serverData.totalRows}</span> entries
                </div>

                <div className="flex flex-col lg:flex-row items-center gap-4">
                    {/* Rows per page */}
                    <div className="flex items-center gap-2">
                        <span className="text-sm">Rows per page:</span>
                        <select
                            className="bg-white outline-none border-default-200 text-default-700 p-2 ml-2 border-1 rounded-xl"
                            onChange={(e) => {
                                const size = Number(e.target.value);
                                table.setPageSize(size);
                            }}
                            value={pagination.pageSize}
                        >
                            {ROWS_PER_PAGE_OPTIONS.map((size) => (
                                <option key={size} value={size}>
                                    {size}
                                </option>
                            ))}
                        </select>
                    </div>

                    {/* Page navigation */}
                    <div className="flex items-center gap-2">
                        <span className="text-sm">Page</span>
                        <Input
                            type="text"
                            size="sm"
                            className="w-16"
                            classNames={{
                                input: 'text-center',
                                inputWrapper: 'h-8',
                            }}
                            variant='bordered'
                            value={pageInput}
                            placeholder={(pagination.pageIndex + 1).toString()}
                            onValueChange={(val) => {
                                // Only allow numbers
                                if (val === '' || /^\d+$/.test(val)) {
                                    setPageInput(val);
                                }
                            }}
                            onKeyDown={handlePageJump}
                            onFocus={handlePageInputFocus}
                            onBlur={handlePageInputBlur}
                            aria-label="Jump to page"
                        />
                        <span className="text-sm">of {serverData.lastPage || 1}</span>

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
    }, [
        pagination.pageSize,
        pagination.pageIndex,
        serverData.lastPage,
        serverData.totalRows,
        loading,
        table,
        pageInput,
    ]);

    return (
        <>
            {/* Main Table */}
            <Table
                isBordered
                isStriped
                aria-label="E-Invoice Data Table"
                isHeaderSticky
                topContent={topContent}
                bottomContent={bottomContent}
                classNames={{
                    // wrapper: 'min-h-[400px]',
                    thead: '[&>tr]:first:shadow-none',
                    tbody: "before:content-[''] before:block before:h-0",
                }}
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
                    loadingContent={<Spinner label="Loading data..." />}
                    emptyContent="No data found"
                >
                    {!loading &&
                        table.getRowModel().rows.length > 0 &&
                        table.getRowModel().rows.map((row) => (
                            <TableRow key={row.id}>
                                {row.getVisibleCells().map((cell) => (
                                    <TableCell key={cell.id} className="text-sm">
                                        {flexRender(cell.column.columnDef.cell, cell.getContext())}
                                    </TableCell>
                                ))}
                            </TableRow>
                        ))}
                </TableBody>
            </Table>

            {/* Delete Confirmation Modal */}
            <Modal isOpen={isOpen} onOpenChange={onOpenChange} placement="center" backdrop="blur">
                <ModalContent>
                    {(onClose) => (
                        <>
                            <ModalHeader>
                                <h3 className="text-lg font-semibold">Confirm Deletion</h3>
                            </ModalHeader>
                            <ModalBody>
                                <p>
                                    Are you sure you want to delete this record? This action cannot be undone and will
                                    permanently remove the data.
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
