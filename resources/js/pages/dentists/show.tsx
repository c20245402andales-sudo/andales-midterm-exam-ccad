import AppLayout from '@/layouts/app-layout';
import { Head, Link } from '@inertiajs/react';
import { ArrowLeft, CalendarDays, CreditCard, Pencil, Stethoscope, User } from 'lucide-react';

interface Appointment {
    id: number;
    scheduled_datetime: string;
    payment_status: string;
    patient?: {
        patient_name: string;
        patient_code: string;
    };
}

interface Dentist {
    id: number;
    dentist_name: string;
    dentist_license: string;
}

interface AppointmentPaginator {
    data: Appointment[];
    total: number;
    prev_page_url: string | null;
    next_page_url: string | null;
}

interface Props {
    dentist: Dentist;
    appointments: AppointmentPaginator;
}

export default function ShowDentist({ dentist, appointments }: Props) {
    return (
        <AppLayout>
            <Head title="Dentist Details" />

            <div className="mx-auto flex max-w-5xl flex-col gap-6 p-4 md:p-8">
                <div>
                    <Link
                        href="/dentists"
                        className="text-muted-foreground hover:text-foreground mb-4 inline-flex items-center gap-2 text-sm transition"
                    >
                        <ArrowLeft size={16} />
                        Back to Dentists
                    </Link>

                    <div className="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                        <div>
                            <h1 className="text-2xl font-bold tracking-tight">Dentist Details</h1>
                            <p className="text-muted-foreground mt-1 text-sm">View dentist information and appointment history.</p>
                        </div>

                        <Link
                            href={`/dentists/${dentist.id}/edit`}
                            className="bg-primary text-primary-foreground inline-flex items-center justify-center gap-2 rounded-lg px-4 py-2.5 text-sm font-medium transition hover:opacity-90"
                        >
                            <Pencil size={17} />
                            Edit Dentist
                        </Link>
                    </div>
                </div>

                <div className="bg-card rounded-xl border p-6">
                    <div className="flex flex-col gap-6 sm:flex-row sm:items-center">
                        <div className="bg-primary/10 text-primary flex h-20 w-20 items-center justify-center rounded-2xl">
                            <Stethoscope size={36} />
                        </div>

                        <div>
                            <h2 className="text-xl font-bold">{dentist.dentist_name}</h2>

                            <p className="text-muted-foreground mt-1 text-sm">License Number: {dentist.dentist_license}</p>
                        </div>
                    </div>

                    <div className="mt-6 grid gap-4 border-t pt-6 sm:grid-cols-2">
                        <div className="bg-muted/40 rounded-lg p-4">
                            <div className="text-muted-foreground flex items-center gap-2 text-sm">
                                <CreditCard size={17} />
                                License Number
                            </div>
                            <p className="mt-2 font-semibold">{dentist.dentist_license}</p>
                        </div>

                        <div className="bg-muted/40 rounded-lg p-4">
                            <div className="text-muted-foreground flex items-center gap-2 text-sm">
                                <CalendarDays size={17} />
                                Total Appointments
                            </div>
                            <p className="mt-2 text-2xl font-bold">{appointments.total}</p>
                        </div>
                    </div>
                </div>

                <div className="bg-card rounded-xl border">
                    <div className="border-b p-5">
                        <h2 className="font-semibold">Appointment History</h2>
                        <p className="text-muted-foreground mt-1 text-sm">Patients and appointments assigned to this dentist.</p>
                    </div>

                    <div className="overflow-x-auto">
                        <table className="w-full text-left text-sm">
                            <thead className="bg-muted/50 text-muted-foreground">
                                <tr>
                                    <th className="px-5 py-4 font-medium">Patient</th>
                                    <th className="px-5 py-4 font-medium">Date & Time</th>
                                    <th className="px-5 py-4 font-medium">Payment</th>
                                </tr>
                            </thead>

                            <tbody className="divide-y">
                                {appointments.data.length > 0 ? (
                                    appointments.data.map((appointment) => (
                                        <tr key={appointment.id}>
                                            <td className="px-5 py-4">
                                                <div className="flex items-center gap-2">
                                                    <User size={17} className="text-muted-foreground" />
                                                    <div>
                                                        <p className="font-medium">{appointment.patient?.patient_name ?? 'Unknown Patient'}</p>
                                                        <p className="text-muted-foreground text-xs">
                                                            {appointment.patient?.patient_code ?? 'No patient code'}
                                                        </p>
                                                    </div>
                                                </div>
                                            </td>

                                            <td className="px-5 py-4">{appointment.scheduled_datetime}</td>

                                            <td className="px-5 py-4">
                                                <span className="bg-muted rounded-full px-3 py-1 text-xs font-medium capitalize">
                                                    {appointment.payment_status}
                                                </span>
                                            </td>
                                        </tr>
                                    ))
                                ) : (
                                    <tr>
                                        <td colSpan={3} className="text-muted-foreground px-5 py-12 text-center">
                                            This dentist has no appointments yet.
                                        </td>
                                    </tr>
                                )}
                            </tbody>
                        </table>
                    </div>
                    {(appointments.prev_page_url || appointments.next_page_url) && (
                        <div className="flex justify-between border-t px-5 py-4">
                            {appointments.prev_page_url ? (
                                <Link href={appointments.prev_page_url} preserveScroll className="text-primary text-sm hover:underline">
                                    Previous
                                </Link>
                            ) : (
                                <span />
                            )}
                            {appointments.next_page_url && (
                                <Link href={appointments.next_page_url} preserveScroll className="text-primary text-sm hover:underline">
                                    Next
                                </Link>
                            )}
                        </div>
                    )}
                </div>
            </div>
        </AppLayout>
    );
}
