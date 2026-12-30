import { Button, Chip, Progress, Table, TableBody, TableCell, TableColumn, TableHeader, TableRow } from '@heroui/react';
import { IconChevronLeft, IconChevronRight } from '@tabler/icons-react';

import { useState } from 'react';

export function History({ history, perPage, currentPage, lastPage, next, previous, handlePerPage, totalPages }) {
    const [isLoading, setIsLoading] = useState(false);

    const StatusBadge = ({ status, type = 'approval' }) => {
        const getStatusConfig = () => {
            if (type === 'approval') {
                switch (status) {
                    case 'Approved':
                        return { color: 'success', text: 'Approved' };
                    case 'Reject':
                        return { color: 'danger', text: 'Rejected' };
                    case 'OnProgress':
                        return { color: 'warning', text: 'OnProgress' };
                    case 'Draft':
                        return { color: 'default', text: 'Draft' };
                    default:
                        return { color: 'primary', text: 'Waiting' };
                }
            } else {
                // keterangan type
                switch (status) {
                    case 'OnTime':
                        return { color: 'success', text: 'OnTime' };
                    case 'Delayed':
                        return { color: 'danger', text: 'Delayed' };
                    case 'Waiting':
                        return { color: 'primary', text: 'Waiting' };
                    case 'NotCompletedSubmit':
                        return { color: 'warning', text: 'NotCompletedSubmit' };
                    default:
                        return { color: 'danger', text: 'Delayed' };
                }
            }
        };

        const config = getStatusConfig();
        return (
            <Chip color={config.color} size="sm" variant="flat">
                {config.text}
            </Chip>
        );
    };
    return (
        <>
            <Table removeWrapper isStriped={true} isBordered className="w-[900px] lg:w-full">
                <TableHeader>
                    <TableColumn className="text-sm p-2 border text-left bg-[#043952] text-white">
                        Transaction Name
                    </TableColumn>
                    <TableColumn className="text-sm p-2 border text-left bg-[#043952] text-white">
                        Berita Acara Type
                    </TableColumn>
                    <TableColumn className="text-sm p-2 border text-left bg-[#043952] text-white">PO No</TableColumn>
                    <TableColumn className="text-sm p-2 border text-left bg-[#043952] text-white">
                        Document Number
                    </TableColumn>
                    <TableColumn className="text-sm p-2 border text-left bg-[#043952] text-white">
                        Work Progress
                    </TableColumn>
                    <TableColumn className="text-sm p-2 border text-left bg-[#043952] text-white">
                        Approval Stastus
                    </TableColumn>
                </TableHeader>
                <TableBody>
                    {history.map((item, index) => (
                        <TableRow key={index}>
                            <TableCell className="text-sm p-2">{item.project?.ProjectName}</TableCell>
                            <TableCell className="text-sm p-2 w-[140px]">{item.BAType}</TableCell>
                            <TableCell className="text-sm p-2">{item.project?.ConcatenatedPONums}</TableCell>
                            <TableCell className="text-sm p-2 w-[260px]">{item.DocNum}</TableCell>
                            <TableCell className="text-sm p-2">
                                <div className="flex flex-col">
                                    <span className="text-[12px]">{item.WorkProgressPercent} %</span>
                                    <Progress
                                        size="sm"
                                        value={item.WorkProgressPercent}
                                        color={
                                            (item.WorkProgressPercent || 0) >= 80
                                                ? 'success'
                                                : (item.WorkProgressPercent || 0) >= 50
                                                  ? 'warning'
                                                  : 'danger'
                                        }
                                        className="w-full"
                                    />
                                </div>
                            </TableCell>
                            <TableCell className="text-sm p-2 text-center w-[180px]">
                                <StatusBadge status={item.berita_acara_app?.ApprovalStatus} type="approval" />
                            </TableCell>
                        </TableRow>
                    ))}
                </TableBody>
            </Table>
            <div className="flex flex-col lg:flex-row items-center justify-between mt-6  space-y-4 lg:space-y-0">
                <div className="flex-1 text-sm text-center lg:text-left">
                    Total <span className="text-[#366175]">{totalPages}</span> rows
                </div>
                <div className="flex items-center space-y-4 lg:space-y-0 lg:space-x-6 flex-col lg:flex-row">
                    <div className="flex items-center space-x-2">
                        <p className="text-sm font-medium">Rows per page</p>
                        {/* <Select value={perPage} onValueChange={handlePerPage}>
                            <SelectTrigger className="h-8 w-[70px]">
                                <SelectValue placeholder="load" />
                            </SelectTrigger>
                            <SelectContent>
                                {[10, 25, 50, 100].map((load) => (
                                    <SelectItem key={load} value={load}>
                                        {load}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select> */}
                        <select
                            className="bg-white outline-none border-default-200 text-default-700 p-2 ml-2 border-1 rounded-xl"
                            onChange={(e) => handlePerPage(e.target.value)}
                        >
                            <option value="10">10</option>
                            <option value="25">25</option>
                            <option value="50">50</option>
                            <option value="100">100</option>
                        </select>
                    </div>
                    <div className="flex w-full lg:w-[100px] items-center justify-center text-sm font-medium">
                        Page {currentPage} of {lastPage}
                    </div>
                    <div className="flex items-center space-x-2">
                        <Button
                            variant="flat"
                            size="sm"
                            isIconOnly
                            isDisabled={currentPage === 1 || isLoading}
                            onPress={previous} // Use onPress instead of onClick
                        >
                            <IconChevronLeft size={16} />
                        </Button>
                        <Button
                            variant="flat"
                            size="sm"
                            isIconOnly
                            isDisabled={currentPage === lastPage || isLoading}
                            onPress={next} // Use onPress instead of onClick
                        >
                            <IconChevronRight size={16} />
                        </Button>
                    </div>
                </div>
            </div>
        </>
    );
}
