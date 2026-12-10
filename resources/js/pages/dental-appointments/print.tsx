import { Head } from '@inertiajs/react';
import { Printer } from 'lucide-react';

interface PrintableProcedure {
    name: string;
    tooth_number: number | null;
}

interface PrintableAppointment {
    code: string;
    patient_name: string;
    dentist_name: string;
    scheduled_datetime: string;
    status: string;
    procedures: PrintableProcedure[];
}

interface PrintAppointmentProps {
    appointment: PrintableAppointment;
}

function formatStatus(status: string): string {
    return status === 'completed' ? 'Finished' : status.replaceAll('_', ' ');
}

export default function PrintAppointment({ appointment }: PrintAppointmentProps) {
    const scheduledDate = new Date(appointment.scheduled_datetime);

    return (
        <>
            <Head title={`Appointment Slip ${appointment.code}`} />
            <main className="mx-auto min-h-screen max-w-3xl bg-white p-6 text-gray-900 sm:p-10 print:min-h-0 print:max-w-none print:p-0">
                <div className="mb-6 flex items-center justify-between print:hidden">
                    <a href="/dental-appointments" className="text-sm font-medium text-teal-700 hover:underline">
                        Back to appointments
                    </a>
                    <button
                        type="button"
                        onClick={() => window.print()}
                        className="inline-flex items-center gap-2 rounded-md bg-teal-700 px-4 py-2 text-sm font-medium text-white hover:bg-teal-800"
                    >
                        <Printer size={16} />
                        Print slip
                    </button>
                </div>

                <article className="rounded-lg border border-gray-300 p-8 print:rounded-none print:border print:p-8">
                    <header className="border-b border-gray-300 pb-5 text-center">
                        <p className="text-sm font-semibold tracking-widest text-teal-800 uppercase">Dental Clinic</p>
                        <h1 className="mt-2 text-2xl font-bold">Appointment Slip</h1>
                        <p className="mt-2 text-sm text-gray-600">{appointment.code}</p>
                    </header>

                    <section className="grid gap-x-8 gap-y-5 py-6 sm:grid-cols-2">
                        <div>
                            <p className="text-xs font-semibold tracking-wide text-gray-500 uppercase">Patient</p>
                            <p className="mt-1 text-base font-medium">{appointment.patient_name}</p>
                        </div>
                        <div>
                            <p className="text-xs font-semibold tracking-wide text-gray-500 uppercase">Dentist</p>
                            <p className="mt-1 text-base font-medium">{appointment.dentist_name}</p>
                        </div>
                        <div>
                            <p className="text-xs font-semibold tracking-wide text-gray-500 uppercase">Date</p>
                            <p className="mt-1 text-base font-medium">
                                {scheduledDate.toLocaleDateString(undefined, {
                                    year: 'numeric',
                                    month: 'long',
                                    day: 'numeric',
                                })}
                            </p>
                        </div>
                        <div>
                            <p className="text-xs font-semibold tracking-wide text-gray-500 uppercase">Time</p>
                            <p className="mt-1 text-base font-medium">
                                {scheduledDate.toLocaleTimeString(undefined, {
                                    hour: 'numeric',
                                    minute: '2-digit',
                                })}
                            </p>
                        </div>
                        <div>
                            <p className="text-xs font-semibold tracking-wide text-gray-500 uppercase">Status</p>
                            <p className="mt-1 text-base font-medium capitalize">{formatStatus(appointment.status)}</p>
                        </div>
                    </section>

                    {appointment.procedures.length > 0 && (
                        <section className="border-t border-gray-300 pt-5">
                            <h2 className="text-sm font-semibold tracking-wide text-gray-500 uppercase">Scheduled procedures</h2>
                            <ul className="mt-3 space-y-2">
                                {appointment.procedures.map((procedure, index) => (
                                    <li key={`${procedure.name}-${index}`} className="text-sm">
                                        {procedure.name}
                                        {procedure.tooth_number !== null && ` · Tooth ${procedure.tooth_number}`}
                                    </li>
                                ))}
                            </ul>
                        </section>
                    )}

                    <footer className="mt-8 border-t border-gray-300 pt-4 text-center text-xs text-gray-500">
                        Please arrive a few minutes before your scheduled appointment.
                    </footer>
                </article>
            </main>
        </>
    );
}
