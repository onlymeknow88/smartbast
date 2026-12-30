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
import { IconArrowsUpDown, IconChevronLeft, IconChevronRight, IconFileSpreadsheet, IconRefresh, IconSearch, IconTrash } from '@tabler/icons-react';
import {
    createColumnHelper,
    flexRender,
    getCoreRowModel,
    getPaginationRowModel,
    getSortedRowModel,
    useReactTable,
} from '@tanstack/react-table';
import { useCallback, useEffect, useMemo, useState } from 'react';

import Edit from '../edit';
import ImportModal from '../Partials/ImportModal';
import axios from 'axios';
import callAPI from '@/config/callAPI';
import { toast } from 'sonner';
import { usePermission } from '@/hooks/usePermission';

const ROWS_PER_PAGE_OPTIONS = [10, 25, 50, 100];
const columnHelper = createColumnHelper();

export function DataTable({ refreshFunction, checkerOptions = [], companyOptions = [], departmentOptions = [] }) {
    const { canCreate, canEdit, canDelete } = usePermission();
    const [data, setData] = useState([]);
    const [loading, setLoading] = useState(false);
    const [reloading, setReloading] = useState(false);
    const [globalFilter, setGlobalFilter] = useState('');
    const [sorting, setSorting] = useState([]);
    const [pagination, setPagination] = useState({
        pageIndex: 0,
        pageSize: 10,
    });

    const [serverData, setServerData] = useState({
        totalRows: 0,
        totalPages: 0,
        currentPage: 1,
        lastPage: 1,
    });

    const { isOpen, onOpen, onOpenChange } = useDisclosure();
    const [deleteId, setDeleteId] = useState(null);
    const [exporting, setExporting] = useState(false);

    const fetchData = useCallback(async () => {
        try {
            setLoading(true);
            const currentSort = sorting[0];

            const response = await axios.get('/api/admin/orchart-approval', {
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
            console.error('Failed to fetch orchart approval data:', error);
            toast.error('Gagal memuat data Orchart Approval');
        } finally {
            setLoading(false);
            setReloading(false);
        }
    }, [pagination.pageIndex, pagination.pageSize, globalFilter, sorting]);

    const handleReload = () => {
        setReloading(true);
        fetchData();
    };

    const handleDeleteClick = (id) => {
        setDeleteId(id);
        onOpen();
    };

    const handleDelete = async () => {
        try {
            const url = `/api/admin/orchart-approval/${deleteId}/destroy`;
            const res = await callAPI({
                url,
                method: 'DELETE',
                token: true,
            });

            if (res.data.meta.code === 200) {
                toast.success('Data berhasil dihapus');
                setDeleteId(null);
                onOpenChange(false);
                fetchData();
            }
        } catch (error) {
            toast.error('Data gagal dihapus');
        }
    };

    const handleExport = async () => {
        try {
            setExporting(true);
            const response = await axios.get('/api/admin/orchart-approval/export', {
                params: { search: globalFilter || '' },
                headers: { Authorization: `Bearer ${localStorage.getItem('token')}` },
                responseType: 'blob',
            });
            const url = window.URL.createObjectURL(new Blob([response.data]));
            const link = document.createElement('a');
            link.href = url;
            const date = new Date().toISOString().slice(0, 10).replace(/-/g, '');
            link.setAttribute('download', `orchart-approval-${date}.xlsx`);
            document.body.appendChild(link);
            link.click();
            link.remove();
            window.URL.revokeObjectURL(url);
            toast.success('Data berhasil diekspor');
        } catch (error) {
            toast.error('Gagal mengekspor data');
        } finally {
            setExporting(false);
        }
    };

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
            columnHelper.accessor('CompanyId', {
                header: 'Company',
                enableSorting: true,
            }),
            columnHelper.accessor('DeptId', {
                header: 'Dept',
                enableSorting: true,
                cell: ({ row }) => {
                    const deptId = row.original.DeptId;
                    const dept = departmentOptions.find(d => d.value === deptId);
                    return <span>{dept ? dept.label : deptId}</span>;
                }
            }),
            columnHelper.accessor('DeptheadName', {
                header: 'Dept Head',
                enableSorting: true,
                cell: ({ row }) => (
                    <div className="flex flex-col">
                        <span className="font-semibold text-xs">{row.original.DeptheadName}</span>
                        <span className="text-[10px] text-gray-500">{row.original.DeptheadEmail}</span>
                    </div>
                )
            }),
            columnHelper.accessor('CheckerDept', {
                header: 'Checker Dept',
                enableSorting: false,
                cell: ({ row }) => {
                    const checkerStr = row.original.CheckerDept || '';
                    const checkers = checkerStr ? checkerStr.split(';') : [];
                    return (
                        <div className="flex flex-col gap-1">
                            {checkers.map((chk, idx) => (
                                <Chip key={idx} size="sm" variant="flat" color="default" className="text-[10px]">
                                    {chk}
                                </Chip>
                            ))}
                        </div>
                    );
                }
            }),
            columnHelper.accessor('DivheadName', {
                header: 'Div Head',
                enableSorting: true,
                cell: ({ row }) => (
                    <div className="flex flex-col">
                        <span className="font-semibold text-xs">{row.original.DivheadName}</span>
                        <span className="text-[10px] text-gray-500">{row.original.DivheadEmail}</span>
                    </div>
                )
            }),
            columnHelper.accessor('CheckerDiv', {
                header: 'Checker Div',
                enableSorting: false,
                cell: ({ row }) => {
                    const checkerStr = row.original.CheckerDiv || '';
                    const checkers = checkerStr ? checkerStr.split(';') : [];
                    return (
                        <div className="flex flex-col gap-1">
                            {checkers.map((chk, idx) => (
                                <Chip key={idx} size="sm" variant="flat" color="default" className="text-[10px]">
                                    {chk}
                                </Chip>
                            ))}
                        </div>
                    );
                }
            }),
            columnHelper.accessor('DirectorName', {
                header: 'Director',
                enableSorting: true,
                cell: ({ row }) => (
                    <div className="flex flex-col">
                        <span className="font-semibold text-xs">{row.original.DirectorName}</span>
                        <span className="text-[10px] text-gray-500">{row.original.DirectorEmail}</span>
                    </div>
                )
            }),
            columnHelper.display({
                id: 'actions',
                header: 'Actions',
                cell: ({ row }) => (
                    <div className="flex items-center gap-2">
                        {canEdit('demo.orchart-approval') && (row.original.rt1 || row.original.rt2 || row.original.rt3) && (
                            <Edit
                                rt1={row.original.rt1}
                                rt2={row.original.rt2}
                                rt3={row.original.rt3}
                                rowCompanyId={row.original.CompanyId}
                                rowDeptId={row.original.DeptId}
                                refreshFunction={fetchData}
                                handleReload={handleReload}
                                checkerOptions={checkerOptions}
                                companyOptions={companyOptions}
                                departmentOptions={departmentOptions}
                            />
                        )}
                        {canDelete('demo.orchart-approval') && row.original.rt1 && (
                            <Button
                                isIconOnly
                                size="sm"
                                color="danger"
                                variant="flat"
                                onPress={() => handleDeleteClick(row.original.rt1)}
                            >
                                <IconTrash size={16} />
                            </Button>
                        )}
                    </div>
                ),
                enableSorting: false,
            }),
        ];
    }, [pagination.pageIndex, pagination.pageSize, fetchData, handleReload, checkerOptions, companyOptions, departmentOptions]);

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

    useEffect(() => {
        fetchData();
    }, [refreshFunction, fetchData]);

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
                    aria-label="Search Orchart Approval"
                    placeholder="Search..."
                    value={globalFilter ?? ''}
                    onValueChange={(value) => {
                        setGlobalFilter(value);
                        table.setPageIndex(0);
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
                <Button
                    size="md"
                    color="success"
                    variant="flat"
                    onPress={handleExport}
                    isLoading={exporting}
                    disabled={exporting}
                    startContent={!exporting && <IconFileSpreadsheet size={16} />}
                >
                    {exporting ? 'Exporting...' : 'Export Excel'}
                </Button>
                {canCreate('demo.orchart-approval') && (
                    <ImportModal refreshFunction={refreshFunction} />
                )}
            </div>
        );
    }, [globalFilter, reloading, exporting, handleReload, handleExport, table, canCreate, refreshFunction]);

    const bottomContent = useMemo(() => {
        return (
            <div className="flex flex-col lg:flex-row items-center justify-between gap-4">
                <div className="text-sm text-center lg:text-left">
                    Total <span className="text-blue-600 font-semibold">{serverData.totalRows}</span> entries
                </div>

                <div className="flex flex-col lg:flex-row items-center gap-4">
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
            <Table
                isBordered
                isStriped
                aria-label="Orchart Approval Data Table"
                isHeaderSticky
                topContent={topContent}
                bottomContent={bottomContent}
                classNames={{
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
