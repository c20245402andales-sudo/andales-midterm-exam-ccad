import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, useForm } from '@inertiajs/react';
import { ArrowLeft, ClipboardList, Save } from 'lucide-react';
import { type FormEvent } from 'react';

interface Procedure {
    id: number;
    procedure_name: string;
    procedure_cost: number | string;
}

interface EditProcedureProps {
    procedure: Procedure;
}

export default function EditProcedure({ procedure }: EditProcedureProps) {
    const breadcrumbs: BreadcrumbItem[] = [
        { title: 'Dashboard', href: '/dashboard' },
        { title: 'Procedures', href: '/procedures' },
        { title: 'Edit Procedure', href: `/procedures/${procedure.id}/edit` },
    ];

    const { data, setData, put, processing, errors } = useForm({
        procedure_name: procedure.procedure_name,
        procedure_cost: String(procedure.procedure_cost),
    });

    function submit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        put(`/procedures/${procedure.id}`);
    }

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Edit Procedure" />

            <div className="flex flex-col gap-6 p-4 md:p-8">
                <div>
                    <Link
                        href="/procedures"
                        className="text-muted-foreground hover:text-foreground mb-4 inline-flex items-center gap-2 text-sm transition"
                    >
                        <ArrowLeft size={16} />
                        Back to Procedures
                    </Link>
                    <h1 className="text-2xl font-bold tracking-tight">Edit Procedure</h1>
                    <p className="text-muted-foreground mt-1 text-sm">Update the procedure name or cost.</p>
                </div>

                <div className="bg-card w-full max-w-3xl rounded-xl border">
                    <div className="flex items-center gap-3 border-b p-5">
                        <div className="bg-primary/10 text-primary rounded-lg p-3">
                            <ClipboardList size={22} />
                        </div>
                        <div>
                            <h2 className="font-semibold">Procedure Information</h2>
                            <p className="text-muted-foreground text-sm">Procedure ID: {procedure.id}</p>
                        </div>
                    </div>

                    <form onSubmit={submit} className="space-y-5 p-5">
                        <div className="space-y-2">
                            <label htmlFor="procedure_name" className="text-sm font-medium">
                                Procedure Name
                            </label>
                            <input
                                id="procedure_name"
                                type="text"
                                list="dental-service-suggestions"
                                maxLength={150}
                                required
                                value={data.procedure_name}
                                onChange={(event) => setData('procedure_name', event.target.value)}
                                className="bg-background focus:ring-primary w-full rounded-lg border px-4 py-3 text-sm outline-none focus:ring-2"
                            />
                            <datalist id="dental-service-suggestions">
                                <option value="Dental Consultation" />
                                <option value="Dental Cleaning" />
                                <option value="Tooth Extraction" />
                                <option value="Tooth Filling" />
                                <option value="Root Canal Treatment" />
                                <option value="Dental Crown" />
                                <option value="Dental Veneer" />
                                <option value="Teeth Whitening" />
                                <option value="Dental X-Ray" />
                            </datalist>
                            {errors.procedure_name && <p className="text-sm text-red-500">{errors.procedure_name}</p>}
                        </div>

                        <div className="space-y-2">
                            <label htmlFor="procedure_cost" className="text-sm font-medium">
                                Cost
                            </label>
                            <input
                                id="procedure_cost"
                                type="number"
                                inputMode="decimal"
                                min="0"
                                step="0.01"
                                required
                                value={data.procedure_cost}
                                onChange={(event) => setData('procedure_cost', event.target.value)}
                                className="bg-background focus:ring-primary w-full rounded-lg border px-4 py-3 text-sm outline-none focus:ring-2"
                            />
                            {errors.procedure_cost && <p className="text-sm text-red-500">{errors.procedure_cost}</p>}
                        </div>

                        <div className="flex flex-col-reverse justify-end gap-3 border-t pt-5 sm:flex-row">
                            <Link
                                href="/procedures"
                                className="hover:bg-muted rounded-lg border px-5 py-2.5 text-center text-sm font-medium transition"
                            >
                                Cancel
                            </Link>
                            <button
                                type="submit"
                                disabled={processing}
                                className="bg-primary text-primary-foreground inline-flex items-center justify-center gap-2 rounded-lg px-5 py-2.5 text-sm font-medium transition hover:opacity-90 disabled:cursor-not-allowed disabled:opacity-50"
                            >
                                <Save size={17} />
                                {processing ? 'Updating...' : 'Update Procedure'}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </AppLayout>
    );
}
