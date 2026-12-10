import AppLayout from '@/layouts/app-layout';
import { Head, Link, useForm } from '@inertiajs/react';
import { ArrowLeft, Save, Stethoscope } from 'lucide-react';

interface Dentist {
    id: number;
    dentist_name: string;
    dentist_license: string;
}

interface Props {
    dentist: Dentist;
}

export default function EditDentist({ dentist }: Props) {
    const { data, setData, put, processing, errors } = useForm({
        dentist_name: dentist.dentist_name,
        dentist_license: dentist.dentist_license,
    });

    const handleSubmit = (e: React.FormEvent) => {
        e.preventDefault();
        put(`/dentists/${dentist.id}`);
    };

    return (
        <AppLayout>
            <Head title="Edit Dentist" />

            <div className="mx-auto flex max-w-3xl flex-col gap-6 p-4 md:p-8">
                <div>
                    <Link
                        href="/dentists"
                        className="text-muted-foreground hover:text-foreground mb-4 inline-flex items-center gap-2 text-sm transition"
                    >
                        <ArrowLeft size={16} />
                        Back to Dentists
                    </Link>

                    <h1 className="text-2xl font-bold tracking-tight">Edit Dentist</h1>

                    <p className="text-muted-foreground mt-1 text-sm">Update the dentist's information.</p>
                </div>

                <div className="bg-card rounded-xl border">
                    <div className="flex items-center gap-3 border-b p-5">
                        <div className="bg-primary/10 text-primary rounded-lg p-3">
                            <Stethoscope size={22} />
                        </div>

                        <div>
                            <h2 className="font-semibold">Dentist Information</h2>
                            <p className="text-muted-foreground text-sm">Make changes to the registered dentist.</p>
                        </div>
                    </div>

                    <form onSubmit={handleSubmit} className="space-y-5 p-5">
                        <div className="space-y-2">
                            <label htmlFor="dentist_name" className="text-sm font-medium">
                                Full Name
                            </label>

                            <input
                                id="dentist_name"
                                type="text"
                                maxLength={150}
                                autoComplete="name"
                                value={data.dentist_name}
                                onChange={(e) => setData('dentist_name', e.target.value)}
                                placeholder="e.g. Dr. Maria Santos"
                                className="bg-background focus:ring-primary w-full rounded-lg border px-4 py-3 text-sm transition outline-none focus:ring-2"
                                required
                            />

                            {errors.dentist_name && <p className="text-sm text-red-500">{errors.dentist_name}</p>}
                        </div>

                        <div className="space-y-2">
                            <label htmlFor="dentist_license" className="text-sm font-medium">
                                License Number
                            </label>

                            <input
                                id="dentist_license"
                                type="text"
                                maxLength={50}
                                value={data.dentist_license}
                                onChange={(e) => setData('dentist_license', e.target.value)}
                                placeholder="e.g. DENT-001"
                                className="bg-background focus:ring-primary w-full rounded-lg border px-4 py-3 text-sm transition outline-none focus:ring-2"
                                required
                            />

                            {errors.dentist_license && <p className="text-sm text-red-500">{errors.dentist_license}</p>}
                        </div>

                        <div className="flex flex-col-reverse justify-end gap-3 border-t pt-5 sm:flex-row">
                            <Link
                                href="/dentists"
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
                                {processing ? 'Updating...' : 'Update Dentist'}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </AppLayout>
    );
}
