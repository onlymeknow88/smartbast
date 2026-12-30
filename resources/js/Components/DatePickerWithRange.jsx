import { Button, DateRangePicker, Select, SelectItem } from '@heroui/react';
import { CalendarDate, parseDate } from '@internationalized/date';
import { useEffect, useState } from 'react';

export default function DatePickerWithRange({
    className,
    onChange,
    start,
    end,
    data,
    disabledStart,
    disabledEnd,
    setData,
    name,
    arialabel,
}) {
    const stringToDateValue = (dateString) => {
        if (!dateString || dateString === 'null' || dateString === 'undefined') return null;
        try {
            if (typeof dateString === 'object' && 'year' in dateString && 'month' in dateString && 'day' in dateString) {
                return dateString;
            }
            if (dateString instanceof Date) {
                if (isNaN(dateString.getTime())) return null;
                const year = dateString.getFullYear();
                const month = String(dateString.getMonth() + 1).padStart(2, '0');
                const day = String(dateString.getDate()).padStart(2, '0');
                const dateStr = `${year}-${month}-${day}`;
                if (!/^\d{4}-\d{2}-\d{2}$/.test(dateStr)) return null;
                return parseDate(dateStr);
            }
            if (typeof dateString === 'string') {
                const datePart = dateString.split('T')[0].split(' ')[0];
                if (!/^\d{4}-\d{2}-\d{2}$/.test(datePart)) return null;
                const year = parseInt(datePart.split('-')[0]);
                if (year < 1900 || year > 2100) return null;
                return parseDate(datePart);
            }
            return null;
        } catch (error) {
            console.error('Error parsing date:', dateString, error);
            return null;
        }
    };

    const buildRange = (s, e) => {
        const startDate = stringToDateValue(s);
        const endDate = stringToDateValue(e);
        return startDate && endDate ? { start: startDate, end: endDate } : null;
    };

    const [dateRange, setDateRange] = useState(() => buildRange(start, end));

    // Sync internal state when parent props change (edit mode)
    useEffect(() => {
        setDateRange(buildRange(start, end));
    }, [start, end]);

    const [focusedMonth, setFocusedMonth] = useState(new Date().getMonth() + 1);
    const [focusedYear, setFocusedYear] = useState(new Date().getFullYear());

    const months = [
        { key: '1', label: 'January' },   { key: '2', label: 'February' },
        { key: '3', label: 'March' },     { key: '4', label: 'April' },
        { key: '5', label: 'May' },       { key: '6', label: 'June' },
        { key: '7', label: 'July' },      { key: '8', label: 'August' },
        { key: '9', label: 'September' }, { key: '10', label: 'October' },
        { key: '11', label: 'November' }, { key: '12', label: 'December' },
    ];

    const currentYear = new Date().getFullYear();
    const years = [];
    for (let i = currentYear - 10; i <= currentYear + 10; i++) {
        years.push({ key: i.toString(), label: i.toString() });
    }

    const handleDateSelect = (selectedRange) => {
        setDateRange(selectedRange);
        if (onChange && selectedRange?.start && selectedRange?.end) {
            onChange({
                from: new Date(selectedRange.start.year, selectedRange.start.month - 1, selectedRange.start.day),
                to: new Date(selectedRange.end.year, selectedRange.end.month - 1, selectedRange.end.day),
            });
        }
    };

    // Only clear fields relevant to THIS instance using the name prop
    const handleClear = () => {
        setDateRange(null);
        try {
            const project = JSON.parse(localStorage.getItem('Project'));
            if (project) {
                if (name === 'ContractPeriod') {
                    project.ExecutionTimeStart = null;
                    project.ExecutionTimeEnd = null;
                } else if (name === 'JaminanUangMuka') {
                    project.DpValidityPeriodStart = null;
                    project.DpValidityPeriodEnd = null;
                } else if (name === 'JaminanPelaksanaan') {
                    project.ValidityPeriodGuaranteeStart = null;
                    project.ValidityPeriodGuaranteeEnd = null;
                }
                localStorage.setItem('Project', JSON.stringify(project));
            }
        } catch (error) {
            console.error('Error clearing localStorage:', error);
        }
        if (onChange) {
            onChange({ from: undefined, to: undefined });
        }
    };

    return (
        <div className={`space-y-2 ${className ?? ''}`}>
            <DateRangePicker
                visibleMonths={2}
                value={dateRange}
                onChange={handleDateSelect}
                className="w-full"
                aria-label={arialabel}
                calendarProps={{
                    focusedValue: new CalendarDate(focusedYear, focusedMonth, 1),
                    onFocusChange: (date) => {
                        setFocusedMonth(date.month);
                        setFocusedYear(date.year);
                    },
                }}
                CalendarTopContent={
                    <div className="flex gap-2 px-3 pb-2 pt-3 bg-blue-500">
                        <Select
                            label="Month"
                            size="sm"
                            selectedKeys={[focusedMonth.toString()]}
                            onSelectionChange={(keys) => setFocusedMonth(parseInt(Array.from(keys)[0]))}
                            className="flex-1"
                        >
                            {months.map(m => (
                                <SelectItem key={m.key} value={m.key}>{m.label}</SelectItem>
                            ))}
                        </Select>
                        <Select
                            label="Year"
                            size="sm"
                            selectedKeys={[focusedYear.toString()]}
                            onSelectionChange={(keys) => setFocusedYear(parseInt(Array.from(keys)[0]))}
                            className="flex-1"
                        >
                            {years.map(y => (
                                <SelectItem key={y.key} value={y.key}>{y.label}</SelectItem>
                            ))}
                        </Select>
                    </div>
                }
            />
            <div className="flex justify-end">
                <Button variant="flat" size="sm" onPress={handleClear} className="text-sm">
                    Clear Selection
                </Button>
            </div>
        </div>
    );
}
