import { Command, CommandEmpty, CommandGroup, CommandInput, CommandItem, CommandList } from '@/components/ui/command';
import { Popover, PopoverContent, PopoverTrigger } from '@/components/ui/popover';
import { CaretSortIcon, CheckIcon } from '@radix-ui/react-icons';

import { Button } from '@/components/ui/button';
import { cn } from '@/lib/utils';
import { useState } from 'react';

export default function ComboBoxProjectPO({
    items = [],
    selectedItem,
    onSelect,
    placeholder = 'Pilih item...',
    disabled = false,
}) {
    const [open, setOpen] = useState(false);

    // Handle item selection
    const handleSelect = (value, project_id) => {
        onSelect(project_id); // Pass the selected project_id to the parent component
        setOpen(false); // Close the dropdown
    };

    return (
        <Popover open={open} onOpenChange={setOpen}>
            <PopoverTrigger asChild>
                <Button
                    disabled={disabled}
                    variant="outline"
                    role="combobox"
                    aria-expanded={open}
                    className="w-full justify-between h-9 text-[12px]"
                >
                    {/* Display selected label or default text */}
                    {items.find((item) => item.project_id == selectedItem)?.pos.label ?? 'Select item...'}
                    <CaretSortIcon className="ml-2 h-4 w-4 shrink-0 opacity-50" />
                </Button>
            </PopoverTrigger>
            <PopoverContent
                className="max-h-[--radix-popover-content-available-height] w-[--radix-popover-trigger-width] p-0"
                align="start"
            >
                <Command>
                    <CommandInput placeholder={placeholder} className="h-9" />
                    <CommandList>
                        <CommandEmpty>Item tidak ditemukan</CommandEmpty>
                        <CommandGroup>
                            {items.map((item, index) => (
                                <CommandItem
                                    className="text-[12px]"
                                    key={index}
                                    onSelect={() => handleSelect(item.pos.value, item.project_id)} // Pass project_id to handleSelect
                                >
                                    {item.pos.label}
                                    <CheckIcon
                                        className={cn(
                                            'ml-auto h-4 w-4',
                                            selectedItem === item.project_id ? 'opacity-100' : 'opacity-0',
                                        )}
                                    />
                                </CommandItem>
                            ))}
                        </CommandGroup>
                    </CommandList>
                </Command>
            </PopoverContent>
        </Popover>
    );
}
