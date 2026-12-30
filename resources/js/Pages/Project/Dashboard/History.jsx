import { Button, Chip, Progress, Table, TableBody, TableCell, TableColumn, TableHeader, TableRow } from '@heroui/react';
import { IconChevronLeft, IconChevronRight, IconMinus, IconPlus } from '@tabler/icons-react';
import React, { useState } from 'react';

import { ApproversDialog } from './ApproversDiaolog';

// Fixed import - should be from @heroui/react, not @heroui/table

export function History({
    history,
    vendors,
    perPage,
    currentPage,
    lastPage,
    nextPage,
    prevPage,
    next,
    previous,
    handlePerPage,
    totalPages,
    loading
}) {
    const [expandedRows, setExpandedRows] = useState([]);

    const toggleExpand = (index) => {
        if (expandedRows.includes(index)) {
            setExpandedRows(expandedRows.filter((i) => i !== index));
        } else {
            setExpandedRows([...expandedRows, index]);
        }
    };

    const formatDate = (dateString) => {
        if (!dateString) return '';
        const options = { day: '2-digit', month: 'short', year: 'numeric' };
        const date = new Date(dateString);
        return date.toLocaleDateString('en-GB', options).replace(/,/g, '');
    };

    // Status badge component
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
            <Table
                isStriped={true} // Add this prop to enable striped rows
                removeWrapper
                className="w-full"
                aria-label="Table history"
            >
                <TableHeader>
                    <TableColumn className="text-sm p-2 bg-[#043952] text-white w-10">#</TableColumn>
                    <TableColumn className="text-sm p-2 bg-[#043952] text-white min-w-[200px]">
                        Transaction Name
                    </TableColumn>
                    <TableColumn className="text-sm p-2 bg-[#043952] text-white min-w-[150px]">Vendor Name</TableColumn>
                    <TableColumn className="text-sm p-2 bg-[#043952] text-white min-w-[200px]">
                        Contract Period
                    </TableColumn>
                    <TableColumn className="text-sm p-2 bg-[#043952] text-white min-w-[200px]">
                        Masa Berlaku Jaminan Uang Muka
                    </TableColumn>
                    <TableColumn className="text-sm p-2 bg-[#043952] text-white min-w-[200px]">
                        Masa Berlaku Jaminan Pelaksanaan
                    </TableColumn>
                    <TableColumn className="text-sm p-2 bg-[#043952] text-white min-w-[180px]">
                        Work Progress Transaction
                    </TableColumn>
                </TableHeader>

                <TableBody emptyContent="No data available">
                    {history && history.length > 0
                        ? history.map((item, index) => {
                              const isExpanded = expandedRows.includes(index);

                              return (
                                  <React.Fragment key={`main-${index}`}>
                                      {/* Main Row */}
                                      <TableRow>
                                          <TableCell className="p-2 cursor-pointer">
                                              <Button
                                                  onPress={() => toggleExpand(index)} // Use onPress instead of onClick
                                                  variant="light"
                                                  isIconOnly
                                                  size="sm"
                                                  className="p-1"
                                              >
                                                  {isExpanded ? <IconMinus size={14} /> : <IconPlus size={14} />}
                                              </Button>
                                          </TableCell>
                                          <TableCell className="text-sm p-2">
                                              <div className="max-w-[200px] truncate" title={item.ProjectName}>
                                                  {item.ProjectName || 'N/A'}
                                              </div>
                                          </TableCell>
                                          <TableCell className="text-sm p-2">
                                              <div className="max-w-[150px] truncate" title={item.vendor?.VendorName}>
                                                  {item.vendor?.VendorName || 'N/A'}
                                              </div>
                                          </TableCell>
                                          <TableCell className="text-sm p-2">
                                              <div className="whitespace-nowrap">
                                                  {formatDate(item.ExecutionTimeStart)} -{' '}
                                                  {formatDate(item.ExecutionTimeEnd)}
                                              </div>
                                          </TableCell>
                                          <TableCell className="text-sm p-2">
                                              <div className="whitespace-nowrap">
                                                  {formatDate(item.DpValidityPeriodStart)} -{' '}
                                                  {formatDate(item.DpValidityPeriodEnd)}
                                              </div>
                                          </TableCell>
                                          <TableCell className="text-sm p-2">
                                              <div className="whitespace-nowrap">
                                                  {formatDate(item.ValidityPeriodGuaranteeStart)} -{' '}
                                                  {formatDate(item.ValidityPeriodGuaranteeEnd)}
                                              </div>
                                          </TableCell>
                                          <TableCell className="text-sm p-2">
                                              <div className="flex flex-col gap-1 min-w-[120px]">
                                                  <span className="text-xs font-medium">
                                                      {item.SumWorkProgressPercent || 0}%
                                                  </span>
                                                  <Progress
                                                      value={item.SumWorkProgressPercent || 0}
                                                      className="w-full"
                                                      size="sm"
                                                      color={
                                                          (item.SumWorkProgressPercent || 0) >= 80
                                                              ? 'success'
                                                              : (item.SumWorkProgressPercent || 0) >= 50
                                                                ? 'warning'
                                                                : 'danger'
                                                      }
                                                  />
                                              </div>
                                          </TableCell>
                                      </TableRow>

                                      {/* Expanded Row */}
                                      {isExpanded && (
                                          <TableRow>
                                              <TableCell colSpan={7} className="p-0 bg-gray-50">
                                                  <div className="p-4">
                                                      {item.berita_acara && item.berita_acara.length > 0 ? (
                                                          <div className="overflow-x-auto">
                                                              <Table removeWrapper isStriped className="min-w-full">
                                                                  <TableHeader>
                                                                      <TableColumn className="text-sm p-3 bg-[#DFF4FF] text-black font-semibold">
                                                                          Vendor Name
                                                                      </TableColumn>
                                                                      <TableColumn className="text-sm p-3 bg-[#DFF4FF] text-black font-semibold">
                                                                          Category
                                                                      </TableColumn>
                                                                      <TableColumn className="text-sm p-3 bg-[#DFF4FF] text-black font-semibold">
                                                                          Berita Acara Type
                                                                      </TableColumn>
                                                                      <TableColumn className="text-sm p-3 bg-[#DFF4FF] text-black font-semibold">
                                                                          Document Number
                                                                      </TableColumn>
                                                                      <TableColumn className="text-sm p-3 bg-[#DFF4FF] text-black font-semibold">
                                                                          Work Progress BAST/BAPP
                                                                      </TableColumn>
                                                                      <TableColumn className="text-sm p-3 bg-[#DFF4FF] text-black font-semibold">
                                                                          Approval Status
                                                                      </TableColumn>
                                                                      <TableColumn className="text-sm p-3 bg-[#DFF4FF] text-black font-semibold">
                                                                          Keterangan
                                                                      </TableColumn>
                                                                      <TableColumn className="text-sm p-3 bg-[#DFF4FF] text-black font-semibold">
                                                                          Total Approvers
                                                                      </TableColumn>
                                                                  </TableHeader>
                                                                  <TableBody>
                                                                      {item.berita_acara.map((baItem, baIndex) => (
                                                                          <TableRow key={`ba-${baIndex}`}>
                                                                              <TableCell className="text-sm p-3">
                                                                                  <div
                                                                                      className="max-w-[120px] truncate"
                                                                                      title={item.vendor?.VendorName}
                                                                                  >
                                                                                      {item.vendor?.VendorName || 'N/A'}
                                                                                  </div>
                                                                              </TableCell>
                                                                              <TableCell className="text-sm p-3">
                                                                                  {item.ProjectType || 'N/A'}
                                                                              </TableCell>
                                                                              <TableCell className="text-sm p-3">
                                                                                  {baItem.BAType || 'N/A'}
                                                                              </TableCell>
                                                                              <TableCell className="text-sm p-3">
                                                                                  <div
                                                                                      className="max-w-[150px] truncate"
                                                                                      title={baItem.DocNum}
                                                                                  >
                                                                                      {baItem.DocNum || 'N/A'}
                                                                                  </div>
                                                                              </TableCell>
                                                                              <TableCell className="text-sm p-3">
                                                                                  <div className="flex flex-col gap-1 min-w-[100px]">
                                                                                      <span className="text-xs font-medium">
                                                                                          {baItem.WorkProgressPercent ||
                                                                                              0}
                                                                                          %
                                                                                      </span>
                                                                                      <Progress
                                                                                          value={
                                                                                              baItem.WorkProgressPercent ||
                                                                                              0
                                                                                          }
                                                                                          className="w-full"
                                                                                          size="sm"
                                                                                          color={
                                                                                              (baItem.WorkProgressPercent ||
                                                                                                  0) >= 80
                                                                                                  ? 'success'
                                                                                                  : (baItem.WorkProgressPercent ||
                                                                                                          0) >= 50
                                                                                                    ? 'warning'
                                                                                                    : 'danger'
                                                                                          }
                                                                                      />
                                                                                  </div>
                                                                              </TableCell>
                                                                              <TableCell className="text-sm p-3 text-center">
                                                                                  <StatusBadge
                                                                                      status={
                                                                                          baItem.berita_acara_app
                                                                                              ?.ApprovalStatus
                                                                                      }
                                                                                      type="approval"
                                                                                  />
                                                                              </TableCell>
                                                                              <TableCell className="text-sm p-3 text-center">
                                                                                  <StatusBadge
                                                                                      status={
                                                                                          baItem.berita_acara_app
                                                                                              ?.keterangan
                                                                                      }
                                                                                      type="keterangan"
                                                                                  />
                                                                              </TableCell>
                                                                              <TableCell className="text-sm p-3 text-center">
                                                                                  <ApproversDialog item={baItem} />
                                                                              </TableCell>
                                                                          </TableRow>
                                                                      ))}
                                                                  </TableBody>
                                                              </Table>
                                                          </div>
                                                      ) : (
                                                          <div className="text-center py-8">
                                                              <p className="text-sm text-gray-500">No data available</p>
                                                          </div>
                                                      )}
                                                  </div>
                                              </TableCell>
                                          </TableRow>
                                      )}
                                  </React.Fragment>
                              );
                          })
                        : []}
                </TableBody>
            </Table>

            {/* Pagination & Controls */}
            <div className="flex flex-col lg:flex-row items-center justify-between mt-6 gap-4">
                <div className="flex-1 text-sm text-center lg:text-left">
                    Total <span className="text-[#366175] font-semibold">{totalPages}</span> rows
                </div>

                <div className="flex items-center gap-6 flex-col lg:flex-row">
                    <div className="flex items-center gap-2 min-w-[180px]">
                        <span className="text-sm font-medium w-full">Rows per page:</span>
                        <select
                            className="bg-white outline-none border-default-200 text-default-700 p-2 ml-2 border-1 rounded-xl"
                            value={perPage}
                            onChange={(e) => handlePerPage(e.target.value)}
                        >
                            <option value="10">10</option>
                            <option value="25">25</option>
                            <option value="50">50</option>
                            <option value="100">100</option>
                        </select>
                    </div>

                    <div className="flex items-center justify-center text-sm font-medium">
                        Page {currentPage} of {lastPage}
                    </div>

                    <div className="flex items-center gap-2">
                        <Button
                            variant="flat"
                            size="sm"
                            isIconOnly
                            isDisabled={currentPage === 1}
                            onPress={previous} // Use onPress instead of onClick
                        >
                            <IconChevronLeft size={16} />
                        </Button>
                        <Button
                            variant="flat"
                            size="sm"
                            isIconOnly
                            isDisabled={currentPage === lastPage}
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
