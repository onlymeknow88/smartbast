import { Modal, ModalBody, ModalContent, ModalHeader, Spinner } from '@heroui/react';

export default function LoadingModal({ loading, setLoading }) {
    return (
        <Modal
            isOpen={loading}
            onOpenChange={setLoading}
            isDismissable={false}
            isKeyboardDismissDisabled={false}
            placement="center"
            backdrop="blur"
            hideCloseButton
            size="xs"
        >
            <ModalContent>
                <ModalHeader className="flex flex-col gap-1 items-center">Please wait...</ModalHeader>
                <ModalBody className="py-6">
                    <div className="flex justify-center">
                        <Spinner size="lg" color="primary" />
                    </div>
                    <p className="text-center text-sm text-gray-500 mt-4">Loading data...</p>
                </ModalBody>
            </ModalContent>
        </Modal>
    );
}
