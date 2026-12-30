import {
    Button,
    Chip,
    Link,
    Modal,
    ModalBody,
    ModalContent,
    ModalFooter,
    ModalHeader,
    Table,
    TableBody,
    TableCell,
    TableColumn,
    TableHeader,
    TableRow,
} from '@heroui/react';

import { useState } from 'react';

export function ApproversDialog({ item }) {
    const [isOpen, setIsOpen] = useState(false);

    const approvers = item.berita_acara_app?.ba_app_wfs || [];
    const totalApprovers = item.berita_acara_app?.total_approvers || 'N/A';

    const handleOpen = () => {
        setIsOpen(true);
    };

    const handleClose = () => {
        setIsOpen(false);
    };

    return (
        <>
            <Link
                variant="light"
                // isIconOnly
                className="font-normal text-sm"
                onPress={handleOpen} // Use onPress instead of onClick for HeroUI
            >
                <Chip color="primary" size="sm">
                    {totalApprovers}
                </Chip>
            </Link>

            <Modal
                isOpen={isOpen}
                onOpenChange={setIsOpen}
                size="5xl"
                placement="center"
                backdrop="opaque"
                classNames={{
                    backdrop: 'bg-gradient-to-t from-zinc-900 to-zinc-900/10 backdrop-opacity-20 ',
                }}
            >
                <ModalContent>
                    {(onClose) => (
                        <>
                            <ModalHeader className="flex flex-col gap-1 bg-[#517789] text-white">
                                <h2>Approver Details ({totalApprovers} Total)</h2>
                            </ModalHeader>

                            <ModalBody className="p-6">
                                <div className="max-h-[60vh] overflow-auto">
                                    <Table aria-label="Approvers table" removeWrapper isStriped>
                                        <TableHeader>
                                            <TableColumn className="text-sm p-3 bg-[#DFF4FF] text-black font-semibold">
                                                Approver Name
                                            </TableColumn>
                                            <TableColumn className="text-sm p-3 bg-[#DFF4FF] text-black font-semibold">
                                                Action
                                            </TableColumn>
                                            <TableColumn className="text-sm p-3 bg-[#DFF4FF] text-black font-semibold">
                                                Comment
                                            </TableColumn>
                                            <TableColumn className="text-sm p-3 bg-[#DFF4FF] text-black font-semibold">
                                                Action Date
                                            </TableColumn>
                                            <TableColumn className="text-sm p-3 bg-[#DFF4FF] text-black font-semibold">
                                                Keterangan
                                            </TableColumn>
                                        </TableHeader>

                                        <TableBody emptyContent="No approver data available">
                                            {approvers.length > 0
                                                ? approvers.map((approver, index) => (
                                                      <TableRow key={`approver-${index}`}>
                                                          <TableCell className="font-medium text-sm p-3">
                                                              {approver.ApproverName === null
                                                                  ? approver.HasNameApp || approver.Approver || 'N/A'
                                                                  : approver.ApproverName || 'N/A'}
                                                          </TableCell>
                                                          <TableCell className="text-sm p-3">
                                                              <Chip
                                                                  size="sm"
                                                                  color={
                                                                      approver.Action === 'Approved'
                                                                          ? 'success'
                                                                          : approver.Action === 'Rejected'
                                                                            ? 'danger'
                                                                            : approver.Action === 'Pending'
                                                                              ? 'warning'
                                                                              : 'default'
                                                                  }
                                                                  variant="flat"
                                                              >
                                                                  {approver.Action || 'N/A'}
                                                              </Chip>
                                                          </TableCell>
                                                          <TableCell className="text-sm p-3 max-w-xs">
                                                              <div
                                                                  className="truncate"
                                                                  title={approver.Comment || 'N/A'}
                                                              >
                                                                  {approver.Comment || 'N/A'}
                                                              </div>
                                                          </TableCell>
                                                          <TableCell className="text-sm p-3">
                                                              {approver.ActionDate || 'N/A'}
                                                          </TableCell>
                                                          <TableCell className="text-sm p-3">
                                                              {approver.individual_approver_status || 'N/A'}
                                                          </TableCell>
                                                      </TableRow>
                                                  ))
                                                : []}
                                        </TableBody>
                                    </Table>
                                </div>
                            </ModalBody>

                            <ModalFooter>
                                <Button
                                    // color="danger"
                                    variant="light"
                                    onPress={onClose}
                                >
                                    Close
                                </Button>
                                <Button color="primary" onPress={onClose}>
                                    OK
                                </Button>
                            </ModalFooter>
                        </>
                    )}
                </ModalContent>
            </Modal>
        </>
    );
}
