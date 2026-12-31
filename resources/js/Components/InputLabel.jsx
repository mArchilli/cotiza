export default function InputLabel({
    value,
    className = '',
    children,
    ...props
}) {
    return (
        <label
            {...props}
            className={`block text-sm font-semibold text-texto-800 ${className}`}
        >
            {value ? value : children}
        </label>
    );
}
