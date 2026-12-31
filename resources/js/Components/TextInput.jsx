import { forwardRef, useEffect, useImperativeHandle, useRef } from 'react';

export default forwardRef(function TextInput(
    { type = 'text', className = '', isFocused = false, ...props },
    ref,
) {
    const localRef = useRef(null);

    useImperativeHandle(ref, () => ({
        focus: () => localRef.current?.focus(),
        getBoundingClientRect: () => localRef.current.getBoundingClientRect(),
        select: () => localRef.current?.select(),
    }));

    useEffect(() => {
        if (isFocused) {
            localRef.current?.focus();
        }
    }, [isFocused]);

    return (
        <input
            {...props}
            type={type}
            className={`rounded-lg border border-texto-400 bg-white px-3 py-2.5 text-base text-texto-900 shadow-sm transition-shadow focus:border-acento-500 focus:outline-none focus:ring-2 focus:ring-acento-500 disabled:bg-superficie-200 ${className}`}
            ref={localRef}
        />
    );
});
