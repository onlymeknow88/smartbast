import { Button, Card, CardBody, CardFooter, CardHeader, Image, useDisclosure } from '@heroui/react';
import { Head, router, usePage } from '@inertiajs/react';
import { showErrorToast, showSuccessToast } from '@/lib/toastUtlis';
import { useCallback, useState } from 'react';

import CustomModal from '@/Components/CustomModal';
import callAPI from '@/config/callAPI';

export default function ApprovalActivasi() {
    const { props, url } = usePage();
    const user = props.user;

    const { isOpen, onOpen, onOpenChange } = useDisclosure();

    const urlParams = new URLSearchParams(new URL(url, window.location.origin).search);
    const approval_token = urlParams.get('token');

    const [isLoading, setIsLoading] = useState(false);

    const storeData = useCallback(async (action) => {
        return callAPI({
            url: '/api/user-approval',
            method: 'POST',
            token: true,
            data: { approval_token, action }, // ✅ kirim objek
        });
    }, []);

    const handleSubmit = async (action) => {
        console.log('Submitting:', action); // 🐞 debug

        setIsLoading(true);
        try {
            const response = await storeData(action);

            if (response.error) {
                showErrorToast('Gagal submit. Periksa input.');
            } else if (response.data?.meta?.code === 200) {
                showSuccessToast(response.data.meta.message || 'Berhasil!');
                onOpenChange(true);
            } else {
                showErrorToast('Error tak terduga.');
            }
        } catch (error) {
            console.error('Submit error:', error);
            showErrorToast('Gagal submit data');
        } finally {
            setIsLoading(false);
            // window.location.href = '/login'
        }
    };

    return (
        <>
            <Head title="Approval Activasi" />
            <div className="min-h-screen bg-gradient-to-br from-[#05374D] to-[#13848C] flex items-center justify-center p-4 relative">
                <div className="absolute top-8 right-8 z-10">
                    <img src="/images/Demo Geo Full Monochrome.png" alt="Demo Logo" className="h-20 opacity-90" />
                </div>
                <div className="absolute bottom-0 left-0 z-0">
                    <img src="/images/background-sidebar.png" alt="Background" className="h-80 opacity-30" />
                </div>

                <Card className="w-full max-w-md">
                    <CardHeader className="flex gap-3">
                        <Image alt="demo logo" height={40} radius="sm" src="/images/demo.png" width={40} />
                        <div className="flex flex-col">
                            <p className="text-md font-semibold">Demo</p>
                            <p className="text-small text-default-500">SMARTBAST</p>
                        </div>
                    </CardHeader>

                    <CardBody>
                        <div className="space-y-2">
                            <table className="w-full text-sm md:text-base">
                                <tbody>
                                    <tr>
                                        <td className="font-medium pr-2">Nama</td>
                                        <td>:</td>
                                        <td>{user?.name || '-'}</td>
                                    </tr>
                                    <tr>
                                        <td className="font-medium pr-2">Email</td>
                                        <td>:</td>
                                        <td>{user?.email || '-'}</td>
                                    </tr>
                                    <tr>
                                        <td className="font-medium pr-2">Department</td>
                                        <td>:</td>
                                        <td>{user?.DeptId || '-'}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </CardBody>

                    <CardFooter className="flex justify-end gap-2">
                        <CardFooter className="flex justify-end gap-2">
                            <Button
                                variant="solid"
                                color="success"
                                onClick={() => handleSubmit('approve')}
                                // isLoading={isLoading}
                                // disabled={isLoading}
                            >
                                Approve
                            </Button>
                            <Button
                                variant="solid"
                                color="danger"
                                onClick={() => handleSubmit('reject')}
                                // isLoading={isLoading}
                                // disabled={isLoading}
                            >
                                Reject
                            </Button>
                        </CardFooter>
                    </CardFooter>
                </Card>
            </div>

            <CustomModal
                size="sm"
                isOpen={isOpen}
                onOpenChange={onOpenChange}
                isDismissable={false}
                hideCloseButton
                footerContent={
                    <Button
                        variant="solid"
                        color="success"
                        size="lg"
                        onClick={() => {
                            router.visit('/login', {
                                replace: true,
                            });
                        }}
                    >
                        OK
                    </Button>
                }
                textBlack={true}
            >
                <div className="text-lg">Berhasil Aktivasi.</div>
            </CustomModal>
        </>
    );
}
