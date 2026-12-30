import axios from 'axios';
import { clsx } from 'clsx';
import { showSuccessToast } from './toastUtlis';
import { twMerge } from 'tailwind-merge';

export function cn(...inputs) {
    return twMerge(clsx(inputs));
}

/**
 * Copy text to clipboard - Simple working version
 * @param {string} text - Text to copy
 * @returns {boolean} - true if successful
 */
export const copyToClipboard = (text) => {
    // Input validation
    if (!text || typeof text !== 'string') {
        console.error('copyToClipboard: text must be a non-empty string');
        return false;
    }

    // Method 1: Modern Clipboard API (works on HTTPS/localhost)
    if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(text)
            .then(() => {
                console.log('Text copied successfully!');
                // You can add your toast notification here
                return true;
            })
            .catch((err) => {
                console.error('Clipboard API failed:', err);
                // Fallback to old method
                return fallbackCopy(text);
            });
        return true;
    } else {
        // Fallback for older browsers or HTTP
        return fallbackCopy(text);
    }
};

/**
 * Fallback copy method using execCommand
 * @param {string} text - Text to copy
 * @returns {boolean} - true if successful
 */
function fallbackCopy(text) {
    const textarea = document.createElement('textarea');
    textarea.value = text;

    // Make it invisible but accessible
    textarea.style.position = 'absolute';
    textarea.style.left = '-9999px';
    textarea.style.top = '-9999px';

    document.body.appendChild(textarea);

    try {
        textarea.select();
        textarea.setSelectionRange(0, 99999); // For mobile

        const success = document.execCommand('copy');

        if (success) {
            console.log('Text copied successfully (fallback)!');
        } else {
            console.error('Copy command failed');
        }

        return success;
    } catch (err) {
        console.error('Copy failed:', err);
        return false;
    } finally {
        document.body.removeChild(textarea);
    }
}

export const checkToken = async () => {
    const token = localStorage.getItem('token');

    if (!token) {
        // Redirect to login if no token is found
        window.location.href = route('login');
        return false;
    }

    try {
        // Validate the token with the server
        await axios.get('/api/validate-token', {
            headers: { Authorization: `Bearer ${token}` },
        });
        return true;
    } catch (error) {
        // Redirect to login if the token is invalid
        localStorage.removeItem('token'); // Clear the token
        window.location.href = route('login');
        return false;
    }
};

export const formatWithoutRupiah = (number) => {
    const formatter = new Intl.NumberFormat('id-ID', {
        minimumFractionDigits: 0,
    });

    return formatter.format(number);
};

export const formatCurrency = (amount, currency) => {
    if (!currency) return amount;

    if (currency.startsWith('IDR')) {
        return formatRupiah(amount);
    }
    if (currency.startsWith('USD')) {
        return formatDollar(amount);
    }

    // Default fallback for USD or other currencies
    return new Intl.NumberFormat('en-US', {
        style: 'currency',
        currency: currency || 'USD',
    }).format(amount);
};

export const formatRupiah = (number) => {
    const formatter = new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        minimumFractionDigits: 0,
    });

    return formatter.format(number);
};

export const formatDollar = (number) => {
    const formatter = new Intl.NumberFormat('en-US', {
        style: 'currency',
        currency: 'USD',
        minimumFractionDigits: 0,
    });

    return formatter.format(number);
};

export const formatCurrencyDynamic = (number, currency) => {
    // Validate input

    // Create a formatter for the given currency
    const formatter = new Intl.NumberFormat('en-US', {
        style: 'currency',
        currency: currency, // Ensure the currency code is uppercase
        minimumFractionDigits: 0, // Default to no decimal places
    });

    // Format and return the number
    return formatter.format(number);
};

// Function to fetch the exchange rate

// export const formatDollar = (rupiahAmount, rateValue = 0) => {
//     // Ensure the rate is valid and greater than 0
//     if (!rateValue || rateValue <= 0) {
//         throw new Error('Invalid or missing exchange rate');
//     }

//     // Convert Rupiah to USD using the exchange rate
//     const usdAmount = rupiahAmount / rateValue;

//     // Format the USD amount as currency
//     const formatter = new Intl.NumberFormat('en-US', {
//         style: 'currency',
//         currency: 'USD',
//         minimumFractionDigits: 2, // Use 2 decimal places for USD
//     });

//     return formatter.format(usdAmount);
// };

export const formatDate = (date) => {
    const parsedDate = new Date(date);

    if (isNaN(parsedDate)) {
        return 'Invalid Date';
    }

    const day = parsedDate.getDate();
    const month = parsedDate.getMonth() + 1;
    const year = parsedDate.getFullYear();

    // Format the date as DD/MM/YYYY
    return `${day < 10 ? `0${day}` : day}/${month < 10 ? `0${month}` : month}/${year}`;
};

export const formatToYYYYMMDD = (date) => {
    const year = date.getFullYear();
    const month = String(date.getMonth() + 1).padStart(2, '0'); // Months are 0-indexed
    const day = String(date.getDate()).padStart(2, '0');
    return `${year}-${month}-${day}`;
};

export const formatDateTime = (date) => {
    const parsedDate = new Date(date);

    if (isNaN(parsedDate)) {
        return 'Invalid Date'; // Return 'Invalid Date' if the date is invalid
    }

    const day = parsedDate.getDate();
    const month = parsedDate.getMonth() + 1;
    const year = parsedDate.getFullYear();

    const hours = parsedDate.getHours();
    const minutes = parsedDate.getMinutes();
    const seconds = parsedDate.getSeconds();

    // Format the date as YYYY-MM-DD and time as HH:mm:ss
    return `${year}-${month < 10 ? `0${month}` : month}-${day < 10 ? `0${day}` : day} ${hours < 10 ? `0${hours}` : hours}:${minutes < 10 ? `0${minutes}` : minutes}:${seconds < 10 ? `0${seconds}` : seconds}`;
};

export function applyDynamicScaling() {
    const idealWidth = 1960; // Ideal width for 1680x1050
    const currentWidth = window.innerWidth; // Current viewport width

    // Calculate the scaleFactor
    const scaleFactor = currentWidth / idealWidth;

    // Apply the scale transformation to the root element
    document.documentElement.style.transform = `scale(${scaleFactor})`;
    document.documentElement.style.transformOrigin = 'top left';
    document.documentElement.style.width = `${idealWidth}px`; // Ensure the content doesn't overflow

    // Disable horizontal scrolling, enable vertical scrolling
    document.documentElement.style.overflowX = 'hidden';
    document.documentElement.style.overflowY = 'auto';
}

export const formatNumber = (input) => {
    if (input === undefined || input === null || input === '') {
        return '';
    }
    // Ensure the input is a string or number
    if (typeof input === 'string') {
        // Remove commas and convert to a number
        input = parseFloat(input.replace(/,/g, ''));
    }

    // Validate the input
    if (typeof input !== 'number' || isNaN(input)) {
        console.error('Invalid input:', input);
        return ''; // Return an empty string or handle the error as needed
    }

    return input.toFixed(5);
};

export const getCurrentDateTime = () => {
    // Define the target timezone and locale
    const timeZone = 'Asia/Jakarta';
    const locale = 'id-ID'; // Indonesian locale
    // const locale = 'en-US'; // English locale

    // Create a formatter for the desired format
    const formatter = new Intl.DateTimeFormat(locale, {
        timeZone,
        weekday: 'long', // Full day name (e.g., "Senin")
        year: 'numeric', // Full year (e.g., "2023")
        month: 'long', // Full month name (e.g., "Oktober")
        day: '2-digit', // Day of the month (e.g., "05")
        hour: '2-digit', // Hour in 24-hour format (e.g., "14")
        minute: '2-digit', // Minutes (e.g., "30")
        hour12: false, // Use 24-hour format
    });

    // Format the current date and time
    const formattedDate = formatter.format(new Date());

    return formattedDate;
};
