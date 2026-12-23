export default function AdminDate({ value }: { value: string | null }) {
    if (!value) return <>Unavailable</>;

    return (
        <time dateTime={value}>
            {new Intl.DateTimeFormat('en-IN', {
                dateStyle: 'medium',
                timeStyle: 'short',
                timeZone: 'Asia/Kolkata',
            }).format(new Date(value))}
        </time>
    );
}
