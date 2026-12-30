import { forwardRef, useEffect, useImperativeHandle, useRef } from 'react';

import { Input } from '@heroui/react';

export default forwardRef(function TextInput({ type = 'text', className = '', isFocused = false, ...props }, ref) {
    const localRef = useRef(null);

    useImperativeHandle(ref, () => ({
        focus: () => localRef.current?.focus(),
    }));

    useEffect(() => {
        if (isFocused) {
            localRef.current?.focus();
        }
    }, [isFocused]);

    return (
        <Input {...props} type={type} variant="bordered" radius="md" size="lg" className={className} ref={localRef} />
    );
});
