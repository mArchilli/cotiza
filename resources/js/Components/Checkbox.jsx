export default function Checkbox({ className = '', ...props }) {
    return (
        <input
            {...props}
            type="checkbox"
            className={`h-6 w-6 shrink-0 cursor-pointer rounded accent-acento-600 focus:outline-none focus-visible:ring-2 focus-visible:ring-acento-500 focus-visible:ring-offset-2 ${className}`}
        />
    );
}
