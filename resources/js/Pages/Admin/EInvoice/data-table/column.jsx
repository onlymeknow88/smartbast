// columns.js
import { EyeIcon } from "lucide-react";

export const createColumns = (onView) => [
  {
    accessorKey: "VendorNo",
    header: "Vendor No",
    cell: (info) => info.getValue(),
  },
  {
    accessorKey: "VendorName",
    header: "Vendor Name",
    cell: (info) => info.getValue(),
  },
  {
    accessorKey: "Abbreviation",
    header: "Abbreviation",
    cell: (info) => info.getValue(),
  },
  {
    accessorKey: "EmailPIC",
    header: "Email PIC",
    cell: (info) => info.getValue() || "-",
  },
  {
    accessorKey: "VendorType",
    header: "Type",
    cell: (info) => info.getValue(),
  },
  {
    id: "actions",
    header: "Actions",
    cell: ({ row }) => (
      <div className="flex justify-end gap-2">
        <button
          onClick={() => onView(row.original)}
          className="text-blue-500 hover:text-blue-700"
          aria-label="View details"
        >
          <EyeIcon className="w-4 h-4" />
        </button>
      </div>
    ),
  },
];
