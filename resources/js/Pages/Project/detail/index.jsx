import AppLayout from '../../../Layouts/AppLayout';
import ProjectDetailModal from './ProjectDetailModalcopy';
import { useEffect } from 'react';
import { usePage } from '@inertiajs/react';

export default function ProjectDetail() {
    const { props } = usePage();
    const projectId = props.id || new URLSearchParams(window.location.search).get('id');

    useEffect(() => {
        // If we have a project ID from URL params or props, we can auto-open the modal
        if (projectId) {
            // The modal will handle opening automatically when projectId is provided
        }
    }, [projectId]);

    return (
        // <div className="container mx-auto py-6">
        //     <div className="flex items-center justify-center">
                <ProjectDetailModal
                    projectId={projectId}
                    triggerButton={
                        <div className="text-center">
                            <h1 className="text-2xl font-bold mb-4">Project Detail</h1>
                            <p className="text-gray-600 mb-6">
                                {projectId ? `Loading project details for ID: ${projectId}` : 'No project ID specified'}
                            </p>
                            <button className="bg-primary text-white px-6 py-3 rounded-lg hover:bg-primary/90 transition-colors">
                                View Project Details
                            </button>
                        </div>
                    }
                />
        //     </div>
        // </div>
    );
}

// ProjectDetail.layout = (page) => <AppLayout children={page} title="Project Detail" />;
