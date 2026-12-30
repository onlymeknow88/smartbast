import { Command, CommandEmpty, CommandGroup, CommandInput, CommandItem, CommandList } from '@/components/ui/command';
import { Popover, PopoverContent, PopoverTrigger } from '@/components/ui/popover';
import { CaretSortIcon, CheckIcon } from '@radix-ui/react-icons';
import { useRef, useState } from 'react';

import { Button } from '@/components/ui/button';
import { cn } from '@/lib/utils';

export default function ComboBox({ items, selectedItem, onSelect, placeholder = 'Pilih item...', disabled = false }) {
    const [open, setOpen] = useState(false);
    const [position, setPosition] = useState('bottom');
    const [inputValue, setInputValue] = useState(''); // State to track input value
    const commandListRef = useRef(null);

    // Filter items based on the input value (search by both `value` and `label`)
    const filteredItems = items.filter(
        (item) =>
            item.label.toLowerCase().includes(inputValue.toLowerCase()) ||
            item.value.toString().toLowerCase().includes(inputValue.toLowerCase()),
    );

    // Handle item selection
    const handleSelect = (value) => {
        onSelect(value); // Pass the selected value to the parent component
        setOpen(false); // Close the dropdown
        setInputValue(''); // Reset the input value after selection
    };

    return (
        <Popover open={open} onOpenChange={setOpen}>
            <PopoverTrigger asChild>
                <Button
                    disabled={disabled}
                    variant="outline"
                    role="combobox"
                    aria-expanded={open}
                    className="w-full justify-between h-[40px] text-[12px]"
                >
                    {items.find((item) => item.value === selectedItem)?.label ?? 'Select item...'}
                    <CaretSortIcon className="ml-2 h-4 w-4 shrink-0 opacity-50" />
                </Button>
            </PopoverTrigger>
            <PopoverContent
                asChild
                className="p-0 w-[var(--radix-popover-trigger-width)]"
                align="start"
                side={position}
                sideOffset={4}
                avoidCollisions={true}
                sticky="always"
                forceMount
                style={{ pointerEvents: 'auto' }}
            >
                <Command className="max-h-[300px]">
                    {/* Input field for filtering */}
                    <CommandInput
                        placeholder={placeholder}
                        className="h-9"
                        value={inputValue}
                        onValueChange={(value) => setInputValue(value)} // Update input value
                    />
                    <CommandList ref={commandListRef} className="max-h-[200px]">
                        <CommandEmpty>Item tidak ditemukan</CommandEmpty>
                        <CommandGroup className="overflow-visible">
                            {filteredItems.map((item, index) => (
                                <CommandItem
                                    className="text-[12px]"
                                    key={index}
                                    value={`${item.value} ${item.label}`}
                                    onSelect={() => {
                                        handleSelect(item.value);
                                    }}
                                >
                                    {item.label}
                                    <CheckIcon
                                        className={cn(
                                            'ml-auto h-4 w-4',
                                            selectedItem === item.value ? 'opacity-100' : 'opacity-0',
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
