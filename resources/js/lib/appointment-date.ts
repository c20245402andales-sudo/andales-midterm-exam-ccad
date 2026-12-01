export function formatDateTimeLocal(date: Date): string {
    const pad = (value: number) => String(value).padStart(2, '0');

    return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}T${pad(date.getHours())}:${pad(date.getMinutes())}:${pad(date.getSeconds())}`;
}

export function appointmentDateLimits(now = new Date()) {
    const minimum = new Date(now);
    minimum.setHours(0, 0, 0, 0);

    const maximum = new Date(now);
    maximum.setFullYear(maximum.getFullYear() + 10);

    return {
        minimum: formatDateTimeLocal(minimum),
        maximum: formatDateTimeLocal(maximum),
    };
}
