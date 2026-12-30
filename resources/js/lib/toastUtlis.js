import { toast } from 'sonner';

// Success Notification
export const showSuccessToast = (message) => {
    toast.success(message, {
        style: {
            background: '#17c964', // Green background
            color: '#FFFFFF', // White text
            border: '1px solid #17c964',
        },
        // className: 'custom-success-toast',
    });
};

// Error Notification
export const showErrorToast = (message) => {
    toast.error(message, {
        style: {
            background: '#f31260', // Red background
            color: '#FFFFFF', // White text
            border: '1px solid #f31260',
        },
        // className: 'custom-error-toast',
    });
};

// Warning Notification
export const showWarningToast = (message) => {
    toast.warning(message, {
        style: {
            background: '#f5a524', // Orange background
            color: '#FFFFFF', // White text
            border: '1px solid #f5a524',
        },
        // className: 'custom-warning-toast',
    });
};
// Info Notification
export const showInfoToast = (message) => {
    toast.warning(message, {
        style: {
            background: '#006FEE', // Orange background
            color: '#FFFFFF', // White text
            border: '1px solid #006FEE',
        },
        // className: 'custom-warning-toast',
    });
};
