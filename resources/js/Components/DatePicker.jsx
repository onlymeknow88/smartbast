import { Popover, PopoverContent, PopoverTrigger } from '@/components/ui/popover';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { CalendarIcon, ChevronLeft, ChevronRight } from 'lucide-react';

import { Button } from '@/components/ui/button';
import { Calendar } from '@/components/ui/calendar';
import { cn } from '@/lib/utils';
import { useState } from 'react';

export function DatePicker({ onChange, selected, className, disabled }) {
    const [date, setDate] = useState(selected || null);
    const [currentDate, setCurrentDate] = useState(new Date());

    const getCurrentYear = () => new Date().getFullYear();
    const years = Array.from({ length: 21 }, (_, i) => getCurrentYear() - 5 + i);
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

    // Function to format date and time using native JavaScript
    const formatDateTime = (date) => {
        if (!date) {
            return 'Pick a date'; // Return a default placeholder if date is null or undefined
        }
        return date.toLocaleString('en-US', {
            month: 'short', // Short month name
            day: 'numeric', // Day of the month
            year: 'numeric', // Full year
            hour: '2-digit', // Hours
            minute: '2-digit', // Minutes
            second: '2-digit', // Seconds
            hour12: true, // 12-hour format
        });
    };

    const handleDateChange = (newDate) => {
        // Add time to the selected date if needed
        const dateWithTime = newDate ? new Date(newDate) : null;
        if (dateWithTime) {
            const currentTime = new Date();
            dateWithTime.setHours(currentTime.getHours(), currentTime.getMinutes(), currentTime.getSeconds());
        }

        setDate(dateWithTime); // Update the local state
        if (onChange) {
            onChange(dateWithTime); // Pass the selected date and time to the parent handler
        }
    };

    const handleMonthChange = (monthIndex) => {
        const newDate = new Date(currentDate); // Create a copy of currentDate
        newDate.setMonth(parseInt(monthIndex, 10)); // Parse monthIndex as an integer and set the month
        setCurrentDate(newDate); // Update the state immutably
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
        <Popover>
            <PopoverTrigger asChild>
                <Button
                    variant={'outline'}
                    className={cn(
                        'w-[240px] justify-start text-left font-normal',
                        !date && 'text-muted-foreground',
                        className,
                    )}
                >
                    <CalendarIcon />
                    {date ? formatDateTime(date) : <span>Pick a date</span>}
                </Button>
            </PopoverTrigger>
            <PopoverContent className="w-auto p-0" align="start">
                <div className="flex flex-col items-center justify-between p-3 border-b">
                    <div className="flex gap-2">
                        <Select value={currentDate.getMonth().toString()} onValueChange={handleMonthChange}>
                            <SelectTrigger className="w-32 h-10">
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
                            <SelectTrigger className="w-24 h-10">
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

                    {/* Navigation Buttons */}
                    <div className="flex gap-2 w-full mt-2">
                        <Button variant="ghost" className="w-full" size="sm" onClick={() => navigateMonth(-1)}>
                            <ChevronLeft className="h-4 w-4" />
                        </Button>
                        <Button variant="ghost" className="w-full" size="sm" onClick={() => navigateMonth(1)}>
                            <ChevronRight className="h-4 w-4" />
                        </Button>
                    </div>
                </div>
                <Calendar
                    disabled={disabled}
                    mode="single"
                    selected={date}
                    disabledIcon={true}
                    month={currentDate}
                    onSelect={handleDateChange}
                    initialFocus
                />
            </PopoverContent>
        </Popover>
    );
}
