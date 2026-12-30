import { Autocomplete, AutocompleteItem, Button, Card, CardBody, Image, Input } from '@heroui/react';
import { Head, Link, useForm } from '@inertiajs/react';
import { useEffect, useState } from 'react';

import GuestLayout from '@/Layouts/GuestLayout';
import axios from 'axios';
import { cn } from '@/lib/utils';

export default function Register() {
    const { data, setData } = useForm({
        name: '',
        email: '',
        dept_id: '',
    });

    const [isLoading, setIsLoading] = useState(false);

    const [errors, setErrors] = useState({});

    const [departments, setDepartments] = useState([]);

    const submit = (e) => {
        e.preventDefault();
        setIsLoading(true);

        axios
            .post('/api/register', data)
            .then((response) => {
                console.log(response);

                setIsLoading(false);
                setErrors({});
                window.location.href = '/login';
                // Handle success (e.g., redirect to another page)
            })
            .catch((error) => {
                console.error(error);
                setErrors(error.response.data.data);
                setIsLoading(false);
                // Handle error (e.g., display error messages)
            });
    };

    const fetchDepartments = async () => {
        try {
            const response = await axios.get('/api/department');
            const result = response.data.result;
            setDepartments(result);
        } catch (error) {
            console.error('Error fetching departments:', error);
            return [];
        }
    };

    useEffect(() => {
        fetchDepartments();
    }, []);

    const convertedDeptGroup = departments.map((item) => ({
        value: item.Value,
        label: item.Text,
    }));

     const carousels = [
        {
            quote: 'Welcome to Document Approval.',
            author: 'Demo',
        },
    ];

    const [currentCarousel, setCurrentCarousel] = useState(0);


    return (
        <GuestLayout>
            <Head title="Register" />
            <div className="flex min-h-screen">
                <div className="relative hidden w-1/2 bg-black lg:block">
                    <div
                        className="absolute inset-0 bg-center bg-cover overflow-hidden transform scale-100"
                        style={{
                            backgroundImage: `url('images/background2.jpeg')`,
                        }}
                    >
                        <div className="absolute inset-0 bg-black/40"></div>
                    </div>

                    <div className="absolute bottom-0 left-0 right-0 p-8 text-white">
                        <div className="flex flex-row justify-between">
                            <div className="max-w-md">
                                <p className="mb-4 text-2xl font-medium">
                                    <span className="text-white">
                                        {carousels[currentCarousel].quote.split('Document Approval.')[0]}
                                    </span>
                                    {carousels[currentCarousel].quote.includes('Document Approval.') && (
                                        <>
                                            <span className="text-white">
                                                {
                                                    carousels[currentCarousel].quote
                                                        .split('Document Approval.')[1]
                                                        .split('Document Approval.')[0]
                                                }
                                            </span>
                                            <span className="text-white">Document Approval.</span>
                                            <span className="text-white">
                                                {carousels[currentCarousel].quote.split('Document Approval.')[1]}
                                            </span>
                                        </>
                                    )}
                                </p>
                                <p className="text-xl font-bold">{carousels[currentCarousel].author}</p>
                                <p className="text-sm text-gray-300">{carousels[currentCarousel].position}</p>
                            </div>
                            <div>
                                <img src="/images/Demo Geo Full Monochrome.png" alt="logo" className="w-[200px]" />
                            </div>
                        </div>
                    </div>
                </div>
                <div className="flex w-full flex-col justify-center px-4 py-12 sm:px-6 lg:w-1/2 lg:px-8 bg-[#05374D]">
                    <img
                        src="/images/background-sidebar.png"
                        alt="logo"
                        radius="none"
                        className="flex h-[350px] absolute bottom-0 left-0 lg:left-[50%] lg:items-center"
                    />
                    <div className="mx-auto w-full max-w-sm z-10">
                        <Card>
                            <CardBody>
                                <div className="mb-8 flex justify-start">
                                    <Link className="flex items-center gap-4" href="/">
                                        <Image src="/images/Demo Geo Logo - Full Color.png" alt="" width={120} />
                                        <div className="flex flex-col">
                                            <span className={cn('font-bold leading-none text-black')}>
                                                Document Approval
                                            </span>
                                            <span className={cn('text-xs font-medium text-black')}>Demo</span>
                                        </div>
                                    </Link>
                                </div>
                                <h2 className="mb-1 text-left text-2xl font-bold text-gray-900">Register</h2>
                                <form className="flex flex-col gap-4 mt-6">
                                    <Input
                                        isRequired
                                        label="Nama"
                                        labelPlacement="outside"
                                        placeholder=" "
                                        onChange={(e) => setData('name', e.target.value)}
                                        isInvalid={errors.name ? true : false}
                                        errorMessage={errors.name}
                                        className="mt-4"
                                    />
                                    <Input
                                        isRequired
                                        label="Email"
                                        labelPlacement="outside"
                                        placeholder=" "
                                        onChange={(e) => setData('email', e.target.value)}
                                        isInvalid={errors.email ? true : false}
                                        errorMessage={errors.email}
                                    />
                                    <Autocomplete
                                        isRequired
                                        label="Department"
                                        labelPlacement="outside"
                                        placeholder="Pilih"
                                        className="w-full"
                                        onSelectionChange={(value) => setData('dept_id', value)}
                                        isInvalid={errors.dept_id ? true : false}
                                        errorMessage={errors.dept_id}
                                    >
                                        {convertedDeptGroup.map((item) => (
                                            <AutocompleteItem key={item.value} value={item.value}>
                                                {item.label}
                                            </AutocompleteItem>
                                        ))}
                                    </Autocomplete>

                                    <div className="mt-4 gap-2 flex flex-row">
                                        <Button
                                            // type="submit"
                                            isLoading={isLoading}
                                            // isDisabled={isLoading}
                                            color="primary"
                                            className="w-full"
                                            size="lg"
                                            onClick={submit}
                                        >
                                            Submit
                                        </Button>
                                        <Button
                                            // type="submit"
                                            // isDisabled={isLoading}
                                            color="default"
                                            className="w-full"
                                            size="lg"
                                            onClick={() => (window.location.href = '/login')}
                                        >
                                            Cancel
                                        </Button>
                                    </div>
                                </form>
                            </CardBody>
                        </Card>
                    </div>
                </div>
            </div>
        </GuestLayout>
    );
}
