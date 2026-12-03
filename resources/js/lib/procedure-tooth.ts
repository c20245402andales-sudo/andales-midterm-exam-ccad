export function procedureRequiresTooth(procedureName: string): boolean {
    const name = procedureName.trim().toLowerCase();

    if (!name || name.includes('consult')) {
        return false;
    }

    return [
        'tooth',
        'extraction',
        'filling',
        'root canal',
        'crown',
        'veneer',
        'implant',
    ].some((keyword) => name.includes(keyword));
}
