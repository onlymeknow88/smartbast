import { Button, Modal, ModalBody, ModalContent, ModalFooter, ModalHeader } from '@heroui/react';

import { X } from 'lucide-react';

export default function CustomModal({
    children,
    isOpen = false,
    onClose = () => {},
    title = '',
    size = '2xl',
    isDismissable = true,
    hideCloseButton = false,
    placement = 'center',
    backdrop = 'opaque',
    scrollBehavior = 'inside',
    footerContent = null,
    textBlack = false,
    arialabel,
    ...nativeProps
}) {
    return (
        <Modal
            isOpen={isOpen}
            onClose={onClose}
            size={size}
            isDismissable={isDismissable}
            hideCloseButton={hideCloseButton}
            placement={placement}
            backdrop={backdrop}
            scrollBehavior={scrollBehavior}
            aria-label={arialabel}
            classNames={{
                wrapper: 'overflow-hidden',
            }}
            {...nativeProps}
        >
            <ModalContent>
                {(onClose) => (
                    <>
                        {title && (
                            <ModalHeader
                                className={`flex flex-row justify-between items-center gap-1 ${textBlack ? '' : 'bg-[#517789]'} text-white`}
                            >
                                <span className={`font-semibold ${textBlack ? 'text-black' : 'text-white'}`}>
                                    {title}
                                </span>
                                <Button
                                    isIconOnly
                                    variant="light"
                                    onPress={onClose}
                                    className={`${textBlack ? 'text-black' : 'text-white'} hover:bg-white/20 min-w-unit-8 w-8 h-8`}
                                    aria-label="Close modal"
                                    radius="full"
                                    size="sm"
                                >
                                    <X size={16} />
                                </Button>
                            </ModalHeader>
                        )}
                        <ModalBody className='pt-6 pb-6'>{children}</ModalBody>
                        {footerContent && <ModalFooter>{footerContent}</ModalFooter>}
                    </>
                )}
            </ModalContent>
        </Modal>
    );
}
