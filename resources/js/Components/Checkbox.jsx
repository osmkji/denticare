export default function Checkbox({ className = '', ...props }) {
    return (
        <input
            {...props}
            type="checkbox"
            className={
                'rounded border-gray-300 dark:border-slate-700 dark:bg-slate-800 text-[#0f4c5c] dark:text-[#2a9d8f] shadow-sm focus:ring-[#2a9d8f] ' +
                className
            }
        />
    );
}
