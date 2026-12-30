import { useEffect, useRef, useState } from 'react';

import { Input } from '@heroui/react';

export default function AutocompleteTable({ orchartApp = [], selected, onSelect }) {
    const [isOpen, setIsOpen] = useState(false);
    const [currentPage, setCurrentPage] = useState(1);
    const [itemsPerPage] = useState(5);
    const [dropdownPosition, setDropdownPosition] = useState('bottom');
    const [filters, setFilters] = useState({
        name: '',
        division: '',
        jobRank: '',
        email: '',
        deptId: '', // tambahkan filter DeptId
    });
    const wrapperRef = useRef(null);
    const inputRef = useRef(null);

    const sortedOrchartApp = [...orchartApp].sort((a, b) => {
        const nameA = (a.label || '').toLowerCase();
        const nameB = (b.label || '').toLowerCase();
        if (nameA < nameB) return -1;
        if (nameA > nameB) return 1;
        return 0;
    });

    const filteredPeople = sortedOrchartApp.filter(
        (person) =>
            (person.label || '').toLowerCase().includes(filters.name.toLowerCase()) &&
            (person.deptId || '').toLowerCase().includes(filters.division.toLowerCase()) &&
            (person.jobRank || '').toLowerCase().includes(filters.jobRank.toLowerCase()) &&
            (person.value || '').toLowerCase().includes(filters.email.toLowerCase()) &&
            (person.deptId || '').toLowerCase().includes(filters.deptId.toLowerCase()),
    );

    // Pagination calculations
    const totalPages = Math.ceil(filteredPeople.length / itemsPerPage);
    const indexOfLastItem = currentPage * itemsPerPage;
    const indexOfFirstItem = indexOfLastItem - itemsPerPage;
    const currentItems = filteredPeople.slice(indexOfFirstItem, indexOfLastItem);

    const handleFilterChange = (e, key) => {
        setFilters((prev) => ({
            ...prev,
            [key]: e.target.value,
        }));
        setCurrentPage(1); // Reset to first page when filtering
    };

    const handleSelect = (person) => {
        if (onSelect) onSelect(person);
        setIsOpen(false);
        setFilters({
            name: '',
            division: '',
            jobRank: '',
            email: '',
            deptId: '',
        });
    };

    const handleClear = () => {
        if (onSelect) onSelect(null);
        setFilters({
            name: '',
            division: '',
            jobRank: '',
            email: '',
            deptId: '',
        });
        setCurrentPage(1);
    };

    const goToPage = (page) => {
        setCurrentPage(page);
    };

    const goToNextPage = () => {
        if (currentPage < totalPages) {
            setCurrentPage(currentPage + 1);
        }
    };

    const goToPrevPage = () => {
        if (currentPage > 1) {
            setCurrentPage(currentPage - 1);
        }
    };

    const checkDropdownPosition = () => {
        if (inputRef.current) {
            const rect = inputRef.current.getBoundingClientRect();
            const spaceBelow = window.innerHeight - rect.bottom;
            const spaceAbove = rect.top;
            const dropdownHeight = 500; // max-height of dropdown

            // If not enough space below but more space above, show dropdown on top
            if (spaceBelow < dropdownHeight && spaceAbove > spaceBelow) {
                setDropdownPosition('top');
            } else {
                setDropdownPosition('bottom');
            }
        }
    };

    const handleToggleOpen = () => {
        if (!isOpen) {
            checkDropdownPosition();
        }
        setIsOpen(!isOpen);
    };

    useEffect(() => {
        function handleClickOutside(event) {
            if (wrapperRef.current && !wrapperRef.current.contains(event.target)) {
                setIsOpen(false);
            }
        }

        document.addEventListener('mousedown', handleClickOutside);
        return () => {
            document.removeEventListener('mousedown', handleClickOutside);
        };
    }, []);

    return (
        <>
            <div className="relative" ref={wrapperRef}>
                <div className="relative" ref={inputRef}>
                    <Input
                        value={selected ? `${selected.label}` : ''}
                        isReadOnly
                        onClick={handleToggleOpen}
                        variant="bordered"
                        radius="sm"
                        color="primary"
                        type={selected ? 'text' : 'search'}
                        classNames={{
                            inputWrapper: 'w-full bg-gray-100 border border-gray-300 !cursor-pointer',
                            input: 'bg-transparent hover:bg-transparent focus:bg-transparent !cursor-pointer',
                        }}
                        endContent={
                            selected ? (
                                <button
                                    type="button"
                                    onClick={(e) => {
                                        e.stopPropagation();
                                        handleClear();
                                    }}
                                    className="text-gray-400 hover:text-gray-600 font-bold text-xl px-1"
                                    tabIndex={-1}
                                >
                                    ✕
                                </button>
                            ) : (
                                <svg
                                    className={`w-5 h-5 transition-transform ${isOpen ? 'rotate-180' : ''}`}
                                    fill="none"
                                    stroke="currentColor"
                                    viewBox="0 0 24 24"
                                >
                                    <path
                                        strokeLinecap="round"
                                        strokeLinejoin="round"
                                        strokeWidth={2}
                                        d="M19 9l-7 7-7-7"
                                    />
                                </svg>
                            )
                        }
                    />
                </div>

                {isOpen && (
                    <div
                        className={`absolute left-0 right-0 border border-gray-300 bg-white max-h-[500px] overflow-auto rounded-lg shadow-xl z-50 ${
                            dropdownPosition === 'top' ? 'bottom-full mb-2' : 'top-full mt-2'
                        }`}
                    >
                        <div className="overflow-x-auto">
                            <table className="w-full text-sm">
                                <thead className="sticky top-0 z-10 bg-[#043952] text-white">
                                    <tr>
                                        <th className="px-4 py-3 text-left min-w-[180px]">
                                            <div className="font-semibold mb-2">Employee Name</div>
                                            <input
                                                className="block w-full px-2 py-1.5 text-black rounded border border-gray-300 focus:outline-none focus:ring-2 focus:ring-blue-300"
                                                placeholder="Search name..."
                                                value={filters.name}
                                                onChange={(e) => handleFilterChange(e, 'name')}
                                                onClick={(e) => e.stopPropagation()}
                                            />
                                        </th>
                                        <th className="px-4 py-3 text-left min-w-[200px]">
                                            <div className="font-semibold mb-2">Division (DeptId)</div>
                                            <input
                                                className="block w-full px-2 py-1.5 text-black rounded border border-gray-300 focus:outline-none focus:ring-2 focus:ring-blue-300"
                                                placeholder="Search deptId..."
                                                value={filters.deptId}
                                                onChange={(e) => handleFilterChange(e, 'deptId')}
                                                onClick={(e) => e.stopPropagation()}
                                            />
                                        </th>
                                        <th className="px-4 py-3 text-left min-w-[140px]">
                                            <div className="font-semibold mb-2">Job Rank</div>
                                            <input
                                                className="block w-full px-2 py-1.5 text-black rounded border border-gray-300 focus:outline-none focus:ring-2 focus:ring-blue-300"
                                                placeholder="Search rank..."
                                                value={filters.jobRank}
                                                onChange={(e) => handleFilterChange(e, 'jobRank')}
                                                onClick={(e) => e.stopPropagation()}
                                            />
                                        </th>
                                        <th className="px-4 py-3 text-left min-w-[180px]">
                                            <div className="font-semibold mb-2">Email</div>
                                            <input
                                                className="block w-full px-2 py-1.5 text-black rounded border border-gray-300 focus:outline-none focus:ring-2 focus:ring-blue-300"
                                                placeholder="Search email..."
                                                value={filters.email}
                                                onChange={(e) => handleFilterChange(e, 'email')}
                                                onClick={(e) => e.stopPropagation()}
                                            />
                                        </th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {filteredPeople.length === 0 && (
                                        <tr>
                                            <td colSpan={5} className="px-4 py-8 text-center text-gray-400">
                                                No results found.
                                            </td>
                                        </tr>
                                    )}
                                    {currentItems.map((person, idx) => (
                                        <tr
                                            key={person.value + idx}
                                            onClick={() => handleSelect(person)}
                                            className={`cursor-pointer border-b border-gray-100 transition-colors hover:bg-blue-50 ${
                                                selected?.value === person.value ? 'bg-blue-100 font-semibold' : ''
                                            }`}
                                        >
                                            <td className="px-4 py-3">{person.label}</td>
                                            <td className="px-4 py-3">{person.deptId}</td>
                                            <td className="px-4 py-3">
                                                {(() => {
                                                    switch (person.jobRank) {
                                                        case 'DeptHead':
                                                            return 'Department Head';
                                                        case 'DivHead':
                                                            return 'Division Head';
                                                        case 'Director':
                                                            return 'Director';
                                                        default:
                                                            return person.jobRank || '-';
                                                    }
                                                })()}
                                            </td>
                                            <td className="px-4 py-3">{person.value}</td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>

                        {/* Pagination */}
                        {filteredPeople.length > 0 && (
                            <div className="sticky bottom-0 bg-gray-50 border-t border-gray-300 px-4 py-3 flex items-center justify-between">
                                <div className="text-sm text-gray-600">
                                    Showing {indexOfFirstItem + 1} to {Math.min(indexOfLastItem, filteredPeople.length)}{' '}
                                    of {filteredPeople.length} results
                                </div>
                                <div className="flex items-center gap-2">
                                    <button
                                        onClick={goToPrevPage}
                                        disabled={currentPage === 1}
                                        className="px-3 py-1 border border-gray-300 rounded bg-white hover:bg-gray-100 disabled:opacity-50 disabled:cursor-not-allowed text-sm"
                                    >
                                        Previous
                                    </button>

                                    <div className="flex gap-1">
                                        {Array.from({ length: totalPages }, (_, i) => i + 1).map((page) => (
                                            <button
                                                key={page}
                                                onClick={() => goToPage(page)}
                                                className={`px-3 py-1 border rounded text-sm ${
                                                    currentPage === page
                                                        ? 'bg-blue-600 text-white border-blue-600'
                                                        : 'bg-white border-gray-300 hover:bg-gray-100'
                                                }`}
                                            >
                                                {page}
                                            </button>
                                        ))}
                                    </div>

                                    <button
                                        onClick={goToNextPage}
                                        disabled={currentPage === totalPages}
                                        className="px-3 py-1 border border-gray-300 rounded bg-white hover:bg-gray-100 disabled:opacity-50 disabled:cursor-not-allowed text-sm"
                                    >
                                        Next
                                    </button>
                                </div>
                            </div>
                        )}
                    </div>
                )}
            </div>
        </>
    );
}
