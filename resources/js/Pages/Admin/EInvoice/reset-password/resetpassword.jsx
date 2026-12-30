import {
    Button,
    Modal,
    ModalBody,
    ModalContent,
    ModalFooter,
    ModalHeader,
    Spinner,
    useDisclosure,
} from '@heroui/react';
import { showErrorToast, showSuccessToast } from '@/lib/toastUtlis';
import { useEffect, useState } from 'react';

import { IconLock } from '@tabler/icons-react';
import axios from 'axios';

const ResetPassword = ({ row }) => {
    const [resetUrl, setResetUrl] = useState(null);
    const [isResetting, setIsResetting] = useState(false);
    const [isSendingEmail, setIsSendingEmail] = useState(false);

    const { isOpen: isResetModalOpen, onOpen: onResetOpen, onOpenChange: onResetOpenChange } = useDisclosure();

    // Auto-generate URL saat modal dibuka
    useEffect(() => {
        if (isResetModalOpen && row?.Id) {
            const autoGenerateUrl = async () => {
                setIsResetting(true);
                setResetUrl(null);

                try {
                    const response = await axios.get(`/api/demo/einvoice?id=${row.Id}`, {
                        headers: {
                            Authorization: `Bearer ${localStorage.getItem('token')}`,
                        },
                    });

                    const url = response.data?.result?.reset_url;

                    if (url) {
                        setResetUrl(url);
                        showSuccessToast('Reset link generated!');
                    } else {
                        showErrorToast('Gagal generate link reset password');
                    }
                } catch (error) {
                    console.error('Auto-generate URL failed:', error);
                    showErrorToast('Gagal generate link reset password');
                } finally {
                    setIsResetting(false);
                }
            };

            autoGenerateUrl();
        }
    }, [isResetModalOpen, row?.Id]);

    const handleSendEmail = async () => {
        if (!resetUrl) return;

        try {
            setIsSendingEmail(true);

            // Ekstrak email dan token dari URL
            const urlParams = new URLSearchParams(new URL(resetUrl).search);
            const VendorNo = urlParams.get('VendorNo');

            const response = await axios.post(
                `/api/demo/einvoice/send-reset-email`,
                {
                    VendorNo: VendorNo,
                    resetUrl: resetUrl,
                    vendor_id: row.Id,
                },
                {
                    headers: {
                        Authorization: `Bearer ${localStorage.getItem('token')}`,
                    },
                }
            );

            if (response.data?.meta?.code === 200) {
                showSuccessToast('Link reset password berhasil dikirim ke email!');
            } else {
                showErrorToast('Gagal mengirim email');
            }
        } catch (error) {
            console.error('Send email failed:', error);
            showErrorToast('Gagal mengirim email. Silakan coba lagi.');
        } finally {
            setIsSendingEmail(false);
        }
    };

    return (
        <>
            <Button
                isIconOnly
                size="sm"
                color="warning"
                variant="flat"
                onPress={onResetOpen}
                title="Reset Password"
            >
                <IconLock size={16} />
            </Button>

            {/* Reset Password Modal */}
            <Modal
                isOpen={isResetModalOpen}
                onOpenChange={(isOpen) => {
                    onResetOpenChange(isOpen);
                    if (!isOpen) {
                        setResetUrl(null);
                        setIsResetting(false);
                        setIsSendingEmail(false);
                    }
                }}
                placement="center"
                backdrop="blur"
                size="lg"
            >
                <ModalContent>
                    {(onClose) => (
                        <>
                            <ModalHeader>
                                <h3 className="text-lg font-semibold">Reset Password</h3>
                            </ModalHeader>
                            <ModalBody>
                                {isResetting ? (
                                    <div className="flex flex-col items-center py-6">
                                        <Spinner size="lg" />
                                        <p className="mt-2 text-sm text-foreground">Generating reset link...</p>
                                    </div>
                                ) : resetUrl ? (
                                    <div className="space-y-4">
                                        <p className="text-sm text-foreground">
                                            Kirim link berikut ke PIC vendor untuk mereset password:
                                        </p>

                                        {/* Reset Link */}
                                        <div className="p-3 bg-default-100 rounded-lg break-all">
                                            <code className="text-sm font-mono text-blue-600 underline">
                                                {resetUrl}
                                            </code>
                                        </div>
                                    </div>
                                ) : (
                                    <p className="text-sm text-foreground">
                                        Sedang menyiapkan link reset password...
                                    </p>
                                )}
                            </ModalBody>
                            <ModalFooter>
                                <Button
                                    variant="light"
                                    onPress={onClose}
                                    isDisabled={isResetting || isSendingEmail}
                                >
                                    Cancel
                                </Button>

                                {/* PINDAHKAN TOMBOL SEND TO EMAIL KE SINI */}
                                {resetUrl && (
                                    <Button
                                        color="primary"
                                        onPress={handleSendEmail}
                                        isLoading={isSendingEmail}
                                        isDisabled={isSendingEmail}
                                    >
                                        {isSendingEmail ? 'Sending...' : 'Send to Email'}
                                    </Button>
                                )}

                                {/* Optional: Done button after sending? */}
                                {/* Jika ingin tombol "Done" muncul setelah sukses kirim, bisa ditambahkan state `emailSent` */}
                            </ModalFooter>
                        </>
                    )}
                </ModalContent>
            </Modal>
        </>
    );
};

export default ResetPassword;
