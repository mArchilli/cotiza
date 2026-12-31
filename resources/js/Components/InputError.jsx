export default function InputError({ message, className = '', ...props }) {
    return message ? (
        <p
            {...props}
            role="alert"
            className={`text-base font-bold text-peligro-700 ${className}`}
        >
            {message}
        </p>
    ) : null;
}
