import { Autocomplete, AutocompleteItem, Button, Card, CardBody, Spinner } from '@heroui/react';
import { useEffect, useState } from 'react';

import { router } from '@inertiajs/react';
import TokenManager from '@/utils/tokenManager';
import axios from '@/utils/axiosInterceptor';

const AzureCallbackSuccess = (props) => {
    const [departments, setDepartments] = useState([]);
    const [selectedDepartment, setSelectedDepartment] = useState('');
    const [showDialog, setShowDialog] = useState(false);
    const [isLoading, setIsLoading] = useState(false);

    const { token, type, user, deptUser, token_expired, expires_at, uname } = props;

    const saveTokenToStorage = () => {
        localStorage.setItem('type', btoa(type));
        localStorage.setItem('user', btoa(user));
        localStorage.setItem('token', token);
        localStorage.setItem('token_expires_in', token_expired);
        // Remove legacy key
        localStorage.removeItem('isActiveAccess');

        const expiresAtValue = expires_at ||
            (token_expired ? new Date(Date.now() + token_expired * 1000).toISOString() : null);

        if (expiresAtValue) {
            localStorage.setItem('token_expires_at', expiresAtValue);
            TokenManager.setExpirationTimer(expiresAtValue);
        }
    };

    const redirectByType = () => {
        if (type === 'demo' || type === 'system-admin') {
            router.visit(route('demo.dashboard.index'));
        } else if (type === 'vendor') {
            router.visit(route('vendor.dashboard.index'));
        }
    };

   useEffect(() => {
    if (!token || !type || !user) {
        console.error('Missing required parameters in the callback.');
        return;
    }
    // Simpan token dulu sebelum fetch apapun
    saveTokenToStorage();

    // Gunakan truthy check: DeptId kosong dari backend berupa string '' (bukan null),
    // sehingga perbandingan `== null` sebelumnya gagal dan dialog tak pernah muncul.
    if (!deptUser) {
        axios
            .get('/api/department')
            .then((response) => {
                setDepartments(response.data.result);
                setShowDialog(true);
            })
            .catch((err) => {
                console.error('Error fetching departments:', err);
            });
    } else {
        redirectByType();
    }
}, [token, type, user, deptUser, token_expired, expires_at, uname]);

    const handleDepartmentSelection = async () => {
        if (!selectedDepartment) {
            alert('Please select a department.');
            return;
        }

        setIsLoading(true);

        try {
            await axios.post('/api/update-department', {
                user: uname,
                department: selectedDepartment,
            });

            setShowDialog(false);
            saveTokenToStorage();
            router.visit(route('demo.dashboard.index'));
        } catch (err) {
            console.error('Error updating department:', err.response?.data?.message || err.message);
            alert('Error updating department. Please try again.');
        } finally {
            setIsLoading(false);
        }
    };

    return (
        <div className="flex flex-col items-center justify-center min-h-screen bg-gray-50 p-4">
            {showDialog ? (
                <Card className="w-full max-w-md">
                    <CardBody className="flex flex-col items-center gap-6 p-8">
                        <h3 className="text-xl font-semibold text-gray-800 text-center">
                            Select Your Department
                        </h3>

                        <div className="w-full">
                            <Autocomplete
                                label="Department"
                                placeholder="Select Department"
                                selectedKey={selectedDepartment}
                                onSelectionChange={setSelectedDepartment}
                                size="md"
                                variant="bordered"
                                className="w-full"
                                classNames={{
                                    trigger: 'h-12',
                                    listbox: 'max-h-60',
                                }}
                                isDisabled={isLoading}
                            >
                                {departments.map((dept) => (
                                    <AutocompleteItem key={dept.Value} value={dept.Value}>
                                        {dept.Text}
                                    </AutocompleteItem>
                                ))}
                            </Autocomplete>
                        </div>

                        <Button
                            color="primary"
                            size="lg"
                            onClick={handleDepartmentSelection}
                            isLoading={isLoading}
                            isDisabled={!selectedDepartment || isLoading}
                            className="w-full"
                        >
                            {isLoading ? 'Submitting...' : 'Submit'}
                        </Button>
                    </CardBody>
                </Card>
            ) : (
                <div className="flex flex-col items-center gap-4">
                    <Spinner size="lg" color="primary" />
                </div>
            )}
        </div>
    );
};

export default AzureCallbackSuccess;
