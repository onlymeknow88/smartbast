import { DatePicker, Select, SelectItem } from '@heroui/react';

import { CalendarDate } from '@internationalized/date';
import { useState } from 'react';

const CustomDatePicker = ({
    size = "md",
    value,
    onChange,
    isDateUnavailable,
    className = "w-full",
    ariaLabel,
    placeholder,
    isInvalid,
    errorMessage,
    ...props
}) => {
    // State untuk bulan dan tahun yang sedang dilihat di kalender
    const currentDate = new Date();
    const [focusedMonth, setFocusedMonth] = useState(currentDate.getMonth() + 1);
    const [focusedYear, setFocusedYear] = useState(currentDate.getFullYear());

    // Generate options untuk bulan
    const months = [
        { key: "1", label: "January" },
        { key: "2", label: "February" },
        { key: "3", label: "March" },
        { key: "4", label: "April" },
        { key: "5", label: "May" },
        { key: "6", label: "June" },
        { key: "7", label: "July" },
        { key: "8", label: "August" },
        { key: "9", label: "September" },
        { key: "10", label: "October" },
        { key: "11", label: "November" },
        { key: "12", label: "December" },
    ];

    // Generate options untuk tahun (10 tahun ke belakang dan 10 tahun ke depan)
    const currentYear = currentDate.getFullYear();
    const years = [];
    for (let i = currentYear - 10; i <= currentYear + 10; i++) {
        years.push({ key: i.toString(), label: i.toString() });
    }

    // Handler untuk perubahan bulan
    const handleMonthChange = (month) => {
        setFocusedMonth(parseInt(month));
    };

    // Handler untuk perubahan tahun
    const handleYearChange = (year) => {
        setFocusedYear(parseInt(year));
    };

    return (
        <DatePicker
            size={size}
            value={value}
            onChange={onChange}
            isDateUnavailable={isDateUnavailable}
            className={className}
            aria-label={ariaLabel}
            placeholder={placeholder}
            isInvalid={isInvalid}
            errorMessage={errorMessage}
            calendarProps={{
                focusedValue: new CalendarDate(focusedYear, focusedMonth, 1),
                onFocusChange: (date) => {
                    if (date) {
                        setFocusedMonth(date.month);
                        setFocusedYear(date.year);
                    }
                },
            }}
            CalendarTopContent={
                <div className="flex gap-3 px-3 pb-2 pt-3 bg-blue-500">
                    <Select
                        label="Month"
                        size="sm"
                        selectedKeys={[focusedMonth.toString()]}
                        onSelectionChange={(keys) => {
                            const selectedMonth = Array.from(keys)[0];
                            if (selectedMonth) {
                                handleMonthChange(selectedMonth);
                            }
                        }}
                        className="w-32 min-w-32"
                        aria-label="Select month"
                    >
                        {months.map((month) => (
                            <SelectItem key={month.key} value={month.key}>
                                {month.label}
                            </SelectItem>
                        ))}
                    </Select>
                    <Select
                        label="Year"
                        size="sm"
                        selectedKeys={[focusedYear.toString()]}
                        onSelectionChange={(keys) => {
                            const selectedYear = Array.from(keys)[0];
                            if (selectedYear) {
                                handleYearChange(selectedYear);
                            }
                        }}
                        className="w-24 min-w-24"
                        aria-label="Select year"
                    >
                        {years.map((year) => (
                            <SelectItem key={year.key} value={year.key}>
                                {year.label}
                            </SelectItem>
                        ))}
                    </Select>
                </div>
            }
            {...props}
        />
    );
};

export default CustomDatePicker;
