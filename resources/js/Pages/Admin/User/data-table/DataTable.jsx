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
import { IconArrowsUpDown, IconChevronLeft, IconChevronRight, IconRefresh, IconSearch, IconTrash } from '@tabler/icons-react';
import {
    createColumnHelper,
    flexRender,
    getCoreRowModel,
    getPaginationRowModel,
    getSortedRowModel,
    useReactTable,
} from '@tanstack/react-table';
import { useCallback, useEffect, useMemo, useState } from 'react';

import { Edit } from '../edit';
import axios from 'axios';
import callAPI from '@/config/callAPI';
import { toast } from 'sonner';
import { usePermission } from '@/hooks/usePermission';

const ROWS_PER_PAGE_OPTIONS = [10, 25, 50, 100];
const columnHelper = createColumnHelper();

// Extracted to avoid useState inside useMemo (hooks violation)
function MfaCell({ row }) {
    const [mfa, setMfa] = useState(row.original.mfa_enabled == 1);
    const handleMfaToggle = async () => {
        const newMfa = !mfa;
        setMfa(newMfa);
        try {
            const res = await axios.patch(`/api/demo/user/${row.original.id}/mfa`, {
                mfa_enabled: newMfa ? 1 : 0,
            }, {
                headers: {
                    Authorization: `Bearer ${localStorage.getItem('token')}`,
                },
            });
            if (res.status === 200) {
                toast.success('MFA status updated successfully');
            }
        } catch (err) {
            setMfa(mfa); // rollback on error
            toast.error('Failed to update MFA status');
        }
    };
    return (
        <button
            onClick={handleMfaToggle}
            className={`px-3 py-1 rounded text-xs font-semibold text-white ${mfa ? 'bg-success' : 'bg-default-400'}`}
        >
            {mfa ? 'MFA ON' : 'MFA OFF'}
        </button>
    );
}

export function DataTable({ refreshFunction }) {
    const { canEdit, canDelete } = usePermission();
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

    // Server-side state
    const [serverData, setServerData] = useState({
        totalRows: 0,
        totalPages: 0,
        currentPage: 1,
        lastPage: 1,
    });

    const { isOpen, onOpen, onOpenChange } = useDisclosure();
    const [deleteId, setDeleteId] = useState(null);

    // Fetch data dari API
    const fetchData = useCallback(async () => {
        try {
            setLoading(true);
            const currentSort = sorting[0];

            const response = await axios.get('/api/demo/user', {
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
            console.error('Failed to fetch einvoice data:', error);
            showErrorToast('Gagal memuat data e-Invoice');
        } finally {
            setLoading(false);
            setReloading(false);
        }
    }, [pagination.pageIndex, pagination.pageSize, globalFilter, sorting]);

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
            columnHelper.accessor('username', {
                header: 'username',
                enableSorting: true,
            }),
            columnHelper.accessor('name', {
                header: 'name',
                enableSorting: true,
            }),
            columnHelper.accessor('email', {
                header: 'email',
                enableSorting: true,

            }),
            columnHelper.display({
                id: 'status',
                header: 'Status',
                enableSorting: false,
                cell: ({ row }) => {
                    const { is_active, is_login } = row.original;
                    const roles = row.original.roles ?? [];
                    return (
                        <div className="flex flex-col gap-1">
                            {roles.length > 0
                                ? roles.map(r => <Chip key={r.id} color="primary" size="sm" variant="flat">{r.name}</Chip>)
                                : <Chip color="default" size="sm" variant="flat">No Role</Chip>
                            }
                            {is_active == 1
                                ? <Chip color="success" size="sm" variant="flat">Active</Chip>
                                : <Chip color="default" size="sm" variant="flat">Inactive</Chip>
                            }
                            {is_login == 1 && (
                                <Chip color="warning" size="sm" variant="dot">Online</Chip>
                            )}
                        </div>
                    );
                }
            }),
            columnHelper.accessor('mfa_enabled', {
                header: 'MFA',
                enableSorting: true,
                cell: ({row}) => <MfaCell row={row} />,
            }),
            columnHelper.display({
                id: 'actions',
                header: 'Actions',
                cell: ({ row }) => (
                    <div className="flex items-center gap-2">
                        {/* Reset Password Button */}
                        {/* <ResetPassword row={row.original} /> */}
                        {canEdit('demo.user-management') && (
                            <Edit
                                id={row.original.id}
                                row={row.original}
                                refreshFunction={fetchData}
                                handleReload={handleReload}
                            />
                        )}
                        {canDelete('demo.user-management') && (
                            <Button
                                isIconOnly
                                size="sm"
                                color="danger"
                                variant="flat"
                                onPress={() => handleDeleteClick(row.original.id)}
                            >
                                <IconTrash size={16} />
                            </Button>
                        )}
                    </div>
                ),
                enableSorting: false,
            }),
        ];
    }, [pagination.pageIndex, pagination.pageSize, fetchData, handleReload]);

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
        }, [refreshFunction, fetchData]);

    function deleteData(id) {
        const url = '/api/demo/user/' + id + '/destroy';

        return callAPI({
            url,
            method: 'DELETE',
            token: true,
        });
    }

    const handleDeleteClick = (id) => {
        setDeleteId(id);
        onOpen();
    };

    const handleDelete = async () => {
        try {
            const res = await deleteData(deleteId);

            if (res.data.meta.code === 200) {
                toast.success('Data berhasil dihapus');
                setDeleteId(null);
                fetchData();
            }
        } catch (error) {
            toast.error('Data gagal dihapus');
        }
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
                        <span className="text-sm">
                            Page {pagination.pageIndex + 1} of {serverData.lastPage || 1}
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
    }, [pagination.pageSize, pagination.pageIndex, serverData.lastPage, loading, table]);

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
}
