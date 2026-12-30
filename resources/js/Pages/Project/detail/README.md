# Project Detail Modal Documentation

## Overview

This project detail modal provides a comprehensive view of project data including:
- Project information and PIC details
- Purchase Orders (POs)
- Worksheet Projects
- Berita Acara (approved documents with attachments)
- Progress tracking and summary

## Features

### 📋 **Multi-tab Interface**
- **Overview**: Project and vendor information
- **Purchase Orders**: All POs with values and dates
- **Worksheets**: Cost components and progress tracking
- **Berita Acara**: Approved documents with attachments

### 📊 **Progress Summary**
- Total project value visualization
- Progress percentage with visual progress bar
- PO values summary
- Real-time progress tracking

### 📎 **Attachment Viewer**
- PDF viewer for approved documents
- Download functionality
- File size and type information
- SharePoint integration

## Usage Examples

### 1. Basic Usage in Data Table
```jsx
import ProjectDetailModal from '../detail/ProjectDetailModal';

// In your table action column:
<ProjectDetailModal projectId={row.original.id} />
```

### 2. Custom Trigger Button
```jsx
<ProjectDetailModal 
    projectId={31}
    triggerButton={
        <Button color="primary" variant="flat">
            View Project Details
        </Button>
    }
/>
```

### 3. Auto-open with Project ID
```jsx
// In a detail page component
<ProjectDetailModal 
    projectId={projectId}
    triggerButton={
        <div className="project-summary-card">
            <h3>Project: {projectName}</h3>
            <p>Click to view full details</p>
        </div>
    }
/>
```

## API Integration

### Endpoint Used
```
GET /api/demo/transaction?id={projectId}
```

### Expected Response Structure
```json
{
    "meta": {
        "code": 200,
        "status": "success",
        "message": "Berhasil mengambil data"
    },
    "data": {
        "id": 31,
        "PRNum": "1030006550",
        "ProjectName": "Perjanjian Jasa Konstruksi...",
        "ProjectValue": "184283000000.00",
        "Currency": "IDRUSD",
        "SumWorkProgressPercent": 97.27,
        "project_p_os": [...],
        "worksheet_projects": [...],
        "berita_acara": [
            {
                "id": 83,
                "DocNum": "MC/BAPP-3/INDOVICK...",
                "WorkProgressPercent": 12.00,
                "DocStatus": "Completed",
                "attachments": [
                    {
                        "id": 437,
                        "AttchName": "BAPPBAST - ...pdf",
                        "UrlPath": "https://demo.sharepoint.com/...",
                        "NameType": "FullApprove",
                        "SizeKB": 142613
                    }
                ]
            }
        ]
    }
}
```

## Components Architecture

### ProjectDetailModal.jsx
Main modal component with tabs and data fetching

### AttachmentModal.jsx
Specialized component for viewing SharePoint attachments

### Key Functions
- `fetchProjectDetail(id)`: Fetches project data from API
- `formatCurrency()`: Formats currency based on project currency type
- `formatDate()`: Formats dates for display

## Styling Features

### 🎨 **Visual Elements**
- Progress bars with gradient colors
- Status chips with color coding
- Responsive grid layouts
- Smooth animations and transitions

### 📱 **Responsive Design**
- Mobile-optimized layouts
- Collapsible sections
- Adaptive table columns
- Touch-friendly buttons

## Integration with Existing System

### Data Table Integration
Add to your existing data table action column:

```jsx
// In DataTable.jsx
import ProjectDetailModal from '../detail/ProjectDetailModal';

// Update action column cell:
cell: ({ row }) => (
    <div className="flex items-center gap-1">
        <ProjectDetailModal projectId={row.original.id} />
        <EditButton {...props} />
        <DeleteButton {...props} />
    </div>
),
```

### Authentication
The modal automatically handles JWT token authentication from localStorage:
```javascript
headers: {
    Authorization: `Bearer ${localStorage.getItem('token')}`,
}
```

## Error Handling

- Network errors with retry options
- Loading states with spinners
- Fallback UI for missing data
- Toast notifications for user feedback

## SharePoint Integration

The attachment viewer integrates with SharePoint:
- Direct URL viewing when available
- API proxy for secured content
- Download functionality
- File type detection

## Example Data Display

### Project ID 31 Sample Output:
- **Project**: Perjanjian Jasa Konstruksi Camp Demo Site dan Fasilitas Pendukungnya
- **Value**: Rp 184,283,000,000 (IDRUSD)
- **Progress**: 97.27%
- **POs**: 4 purchase orders
- **Documents**: 5 approved berita acara with attachments
- **Vendor**: INDOVICKERS FURNITAMA

This modal provides a complete view of all project-related information in an organized, user-friendly interface.