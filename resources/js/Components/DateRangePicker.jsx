import { Calendar as CalendarIcon, ChevronLeft, ChevronRight } from 'lucide-react';
import { Popover, PopoverContent, PopoverTrigger } from '@/components/ui/popover';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';

import { Button } from '@/components/ui/button';
import { Calendar } from '@/components/ui/calendar';
import { cn } from '@/lib/utils';
import { useState } from 'react';

const formatDate = (date) => {
    if (!date || isNaN(new Date(date).getTime())) return '';
    const dateObj = date instanceof Date ? date : new Date(date);

    const months = [
        'January',
        'February',
        'March',
        'April',
        'May',
        'June',
        'July',
        'August',
        'September',
        'October',
        'November',
        'December',
    ];

    const day = dateObj.getDate();
    const month = months[dateObj.getMonth()];
    const year = dateObj.getFullYear();

    const getOrdinalSuffix = (d) => {
        if (d > 3 && d < 21) return 'th';
        switch (d % 10) {
            case 1:
                return 'st';
            case 2:
                return 'nd';
            case 3:
                return 'rd';
            default:
                return 'th';
        }
    };

    return `${month} ${day}${getOrdinalSuffix(day)}, ${year}`;
};

const DateRangePicker = ({ onChange }) => {
    const [dateRange, setDateRange] = useState({ from: undefined, to: undefined });
    const [isOpen, setIsOpen] = useState(false);
    const [currentDate, setCurrentDate] = useState(new Date());

    const getCurrentYear = () => new Date().getFullYear();
    const years = Array.from({ length: 21 }, (_, i) => getCurrentYear() - 10 + i);
    const months = [
        'January',
        'February',
        'March',
        'April',
        'May',
        'June',
        'July',
        'August',
        'September',
        'October',
        'November',
        'December',
    ];

    const handleSelect = (selectedDate) => {
        if (!selectedDate || isNaN(new Date(selectedDate).getTime())) return;

        const newRange = (() => {
            const from = dateRange.from ? new Date(dateRange.from) : undefined;
            const to = dateRange.to ? new Date(dateRange.to) : undefined;
            const newDate = new Date(selectedDate);

            if (!from || (from && to)) {
                return { from: newDate, to: undefined };
            }

            if (from > newDate) {
                return { from: newDate, to: from };
            }

            return { from, to: newDate };
        })();

        setDateRange(newRange);

        if (onChange) {
            onChange(newRange);
        }

        if (newRange.from && !newRange.to) {
            setIsOpen(false);
        }
    };

    const formatDateRange = () => {
        if (dateRange.from && dateRange.to) {
            return `${new Date(dateRange.from).toLocaleDateString()} - ${new Date(dateRange.to).toLocaleDateString()}`;
        }
        if (dateRange.from) {
            return `${new Date(dateRange.from).toLocaleDateString()} - Select end date`;
        }
        return 'Select date range';
    };

    const handleMonthChange = (monthIndex) => {
        const newDate = new Date(currentDate);
        newDate.setMonth(parseInt(monthIndex));
        setCurrentDate(newDate);
    };

    const handleYearChange = (year) => {
        const newDate = new Date(currentDate);
        newDate.setFullYear(parseInt(year));
        setCurrentDate(newDate);
    };

    const navigateMonth = (direction) => {
        const newDate = new Date(currentDate);
        newDate.setMonth(currentDate.getMonth() + direction);
        setCurrentDate(newDate);
    };

    return (
        <div className="flex flex-col gap-2">
            <Popover open={isOpen} onOpenChange={setIsOpen}>
                <PopoverTrigger asChild>
                    <Button
                        variant="outline"
                        className={cn(
                            'w-full justify-start text-left font-normal',
                            !dateRange.from && 'text-muted-foreground',
                        )}
                    >
                        <CalendarIcon className="mr-2 h-4 w-4" />
                        {formatDateRange()}
                    </Button>
                </PopoverTrigger>
                <PopoverContent className="w-auto p-0" align="start">
                    <div className="flex items-center justify-between p-3 border-b">
                        <Button variant="outline" size="icon" className="h-7 w-7" onClick={() => navigateMonth(-1)}>
                            <ChevronLeft className="h-4 w-4" />
                        </Button>

                        <div className="flex gap-2">
                            <Select value={currentDate.getMonth().toString()} onValueChange={handleMonthChange}>
                                <SelectTrigger className="w-32">
                                    <SelectValue>{months[currentDate.getMonth()]}</SelectValue>
                                </SelectTrigger>
                                <SelectContent>
                                    {months.map((month, index) => (
                                        <SelectItem key={month} value={index.toString()}>
                                            {month}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>

                            <Select value={currentDate.getFullYear().toString()} onValueChange={handleYearChange}>
                                <SelectTrigger className="w-24">
                                    <SelectValue>{currentDate.getFullYear()}</SelectValue>
                                </SelectTrigger>
                                <SelectContent>
                                    {years.map((year) => (
                                        <SelectItem key={year} value={year.toString()}>
                                            {year}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                        </div>

                        <Button variant="outline" size="icon" className="h-7 w-7" onClick={() => navigateMonth(1)}>
                            <ChevronRight className="h-4 w-4" />
                        </Button>
                    </div>

                    <Calendar
                        mode="range"
                        selected={{
                            from: dateRange.from,
                            to: dateRange.to,
                        }}
                        onSelect={handleSelect}
                        initialFocus
                        month={currentDate}
                        numberOfMonths={2}
                        fixedWeeks
                    />

                    <div className="p-3 border-t flex justify-between">
                        <Button
                            variant="outline"
                            size="sm"
                            onClick={() => {
                                const newRange = { from: undefined, to: undefined };
                                setDateRange(newRange);
                                if (onChange) onChange(newRange);
                            }}
                        >
                            Clear
                        </Button>
                        <Button size="sm" onClick={() => setIsOpen(false)} disabled={!dateRange.from}>
                            Apply
                        </Button>
                    </div>
                </PopoverContent>
            </Popover>

            {dateRange.from && dateRange.to && (
                <p className="text-sm text-muted-foreground">
                    Selected: {formatDate(dateRange.from)} to {formatDate(dateRange.to)}
                </p>
            )}
        </div>
    );
};

export default DateRangePicker;
