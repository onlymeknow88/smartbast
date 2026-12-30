import { Button } from '@heroui/react';
import CustomModal from '@/Components/CustomModal';

/**
 * Modal konfirmasi delete untuk ProjectVendor
 */
export function ProjectVendorDeleteModal({ isOpen, isLoading, onCancel, onConfirm }) {
    return (
        <CustomModal
            isOpen={isOpen}
            onOpenChange={onCancel}
            title="Hapus Data"
            textBlack={true}
        >
            <div className="flex flex-col gap-4">
                <p className="text-lg">Are you sure you want to delete this data?</p>
                <div className="flex justify-end gap-2">
                    <Button variant="flat" onPress={onCancel}>
                        Cancel
                    </Button>
                    <Button color="danger" onPress={onConfirm} isLoading={isLoading}>
                        Delete
                    </Button>
                </div>
            </div>
        </CustomModal>
    );
}
