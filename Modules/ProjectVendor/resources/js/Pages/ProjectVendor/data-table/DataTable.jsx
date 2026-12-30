import {
    Button,
    Input,
    Spinner,
    Table,
    TableBody,
    TableCell,
    TableColumn,
    TableHeader,
    TableRow,
} from '@heroui/react';
import { IconArrowsUpDown, IconChevronLeft, IconChevronRight, IconRefresh } from '@tabler/icons-react';
import { flexRender, getCoreRowModel, getPaginationRowModel, useReactTable } from '@tanstack/react-table';
import { useMemo, useCallback } from 'react';
import { SearchIcon } from 'lucide-react';

import { useProjectVendorTable } from './Hooks/useProjectVendorTable';
import { getProjectVendorColumns } from './Partials/ProjectVendorColumns';
import { ProjectVendorDeleteModal } from './Partials/ProjectVendorDeleteModal';
import { usePermission } from '@/hooks/usePermission';

export function DataTable({ refreshKey, onRefreshed }) {
    const { canEdit, canDelete } = usePermission();
    const {
        data,
        currentPage,
        perPage,
        searchTerm,
        sorting,
        totalPages,
        lastPage,
        isLoading,
        isReloading,
        isOpen,
        deleteId,
        setSorting,
        setDeleteId,
        onOpen,
        onOpenChange,
        handleReload,
        handleDelete,
        handleNext,
        handlePrevious,
        handleSearch,
        handlePerPageChange,
    } = useProjectVendorTable({ externalRefreshKey: refreshKey, onExternalRefresh: onRefreshed });

    // Columns definition — deps dari hook
    const columns = useMemo(
        () =>
            getProjectVendorColumns({
                currentPage,
                perPage,
                fetchVendors: handleReload,
                handleReload,
                onOpen,
                setDeleteId,
                hasEditPerm: canEdit('vendor.transaction'),
                hasDeletePerm: canDelete('vendor.transaction'),
            }),
        [currentPage, perPage, handleReload, onOpen, setDeleteId, canEdit, canDelete],
    );

    // Handle sort
    const handleSort = useCallback(
        (columnId) => {
            const column = columns.find((col) => col.accessorKey === columnId || col.id === columnId);
            if (!column?.enableSorting) return;
            setSorting((prev) => {
                const isDesc = prev.length > 0 && prev[0].id === columnId ? !prev[0].desc : false;
                return [{ id: columnId, desc: isDesc }];
            });
        },
        [columns, setSorting],
    );

    const table = useReactTable({
        data,
        columns,
        state: { sorting },
        getCoreRowModel: getCoreRowModel(),
        getPaginationRowModel: getPaginationRowModel(),
        manualPagination: true,
        manualSorting: true,
        pageCount: lastPage,
        onSortingChange: setSorting,
    });

    const topContent = useMemo(
        () => (
            <div className="flex w-full flex-col gap-4 lg:flex-row lg:items-center">
                <Input
                    className="w-full sm:w-1/4"
                    size="md"
                    isClearable
                    color="primary"
                    variant="bordered"
                    placeholder="Search..."
                    value={searchTerm ?? ''}
                    onClear={() => handleSearch({ target: { value: '' } })}
                    onChange={handleSearch}
                    startContent={<SearchIcon />}
                    classNames={{
                        inputWrapper: 'hover:!border-blue-500 bg-white focus-within:!bg-white text-lg',
                    }}
                />
                <Button
                    size="md"
                    onPress={handleReload}
                    isLoading={isReloading}
                    disabled={isReloading}
                    startContent={!isReloading && <IconRefresh size={16} />}
                >
                    {isReloading ? 'Refreshing...' : 'Reload'}
                </Button>
            </div>
        ),
        [searchTerm, isReloading, handleSearch, handleReload],
    );

    const bottomContent = useMemo(
        () => (
            <div className="flex flex-col lg:flex-row items-center justify-between mt-6 space-y-4 lg:space-y-0">
                <div className="text-sm text-center lg:text-left">
                    Total <span className="text-blue-600 font-semibold">{totalPages}</span> rows
                </div>
                <div className="flex items-center space-y-4 lg:space-y-0 lg:space-x-6 flex-col lg:flex-row">
                    <div className="flex items-center space-x-2">
                        <span className="text-sm font-medium">Rows per page</span>
                        <select
                            className="bg-white outline-none border-default-200 text-default-700 p-2 ml-2 border-1 rounded-xl"
                            value={perPage}
                            onChange={(e) => handlePerPageChange(e.target.value)}
                        >
                            <option value="10">10</option>
                            <option value="15">15</option>
                            <option value="25">25</option>
                        </select>
                    </div>
                    <div className="text-sm font-medium text-center">
                        Page {currentPage} of {lastPage}
                    </div>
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
        ),
        [totalPages, currentPage, lastPage, perPage, isLoading, handlePerPageChange, handlePrevious, handleNext],
    );

    return (
        <>
            <div className="py-4">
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
                                                            sorting.find((s) => s.id === header.column.id)
                                                                ? sorting.find((s) => s.id === header.column.id)?.desc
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
            </div>

            <ProjectVendorDeleteModal
                isOpen={isOpen}
                isLoading={isLoading}
                onCancel={() => {
                    onOpenChange(false);
                    setDeleteId(null);
                }}
                onConfirm={handleDelete}
            />
        </>
    );
}
