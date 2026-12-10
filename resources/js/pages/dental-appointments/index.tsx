import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import AppLayout from '@/layouts/app-layout';
import { formatPeso, sumPrices } from '@/lib/appointment-pricing';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, router } from '@inertiajs/react';
import { Ban, CalendarDays, CheckCircle2, Pencil, Plus, Printer, Trash2 } from 'lucide-react';
import { useState } from 'react';

interface AppointmentEntry {
    id: number;
    tooth_number: number | null;
    unit_cost: number | string;
    procedure?: {
        procedure_name: string;
    } | null;
}

interface Appointment {
    id: number;
    appointment_code?: string | null;
    scheduled_datetime: string;
    status?: 'scheduled' | 'in_progress' | 'completed' | 'cancelled' | 'no_show' | string;
    cancelled_at?: string | null;
    cancellation_reason?: string | null;
    cancellation_comments?: string | null;
    completed_at?: string | null;
    payment_status: 'unpaid' | 'paid' | 'partial' | 'cancelled' | string;
    patient?: { patient_name: string } | null;
    dentist?: { dentist_name: string } | null;
    procedure_entries: AppointmentEntry[];
}

interface PaginationLink {
    url: string | null;
    label: string;
    active: boolean;
}

interface AppointmentsPageProps {
    appointments: {
        data: Appointment[];
        links: PaginationLink[];
        current_page: number;
        last_page: number;
        total: number;
    };
    flash: { success?: string | null };
}

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Appointments', href: '/dental-appointments' },
];

function formatCost(value: number | string): string {
    return formatPeso(value);
}

function formatDateTime(value: string): string {
    return new Date(value).toLocaleString();
}

function paginationLabel(label: string): string {
    return label.replace('&laquo;', '‹').replace('&raquo;', '›');
}

function appointmentTotal(entries: AppointmentEntry[]): string {
    return sumPrices(entries.map((entry) => entry.unit_cost));
}

function updatePaymentStatus(appointment: Appointment, paymentStatus: string) {
    router.patch(`/dental-appointments/${appointment.id}/payment-status`, { payment_status: paymentStatus }, { preserveScroll: true });
}

export default function AppointmentsIndex({ appointments, flash }: AppointmentsPageProps) {
    const [openDialog, setOpenDialog] = useState(false);
    const [deletingAppointment, setDeletingAppointment] = useState<Appointment | null>(null);
    const [cancelTarget, setCancelTarget] = useState<Appointment | null>(null);
    const [cancelReason, setCancelReason] = useState('Patient Requested Cancellation');
    const [cancelComments, setCancelComments] = useState('');

    function deleteAppointment(appointment: Appointment) {
        setDeletingAppointment(appointment);
        setOpenDialog(true);
    }

    function confirmDelete() {
        if (deletingAppointment) {
            router.delete(`/dental-appointments/${deletingAppointment.id}`);
        }
        setOpenDialog(false);
    }

    function cancelDelete() {
        setDeletingAppointment(null);
        setOpenDialog(false);
    }

    function submitCancellation() {
        if (!cancelTarget) return;

        router.patch(
            `/dental-appointments/${cancelTarget.id}/cancel`,
            {
                cancellation_reason: cancelReason,
                cancellation_comments: cancelComments,
            },
            {
                preserveScroll: true,
                onSuccess: () => {
                    setCancelTarget(null);
                    setCancelComments('');
                },
            },
        );
    }

    function completeAppointment(appointment: Appointment) {
        if (confirm('Mark this appointment as finished and save its clinical record?')) {
            router.patch(`/dental-appointments/${appointment.id}/complete`, {}, { preserveScroll: true });
        }
    }

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Appointments" />

            <div className="flex flex-col gap-6 p-4 md:p-8">
                <div className="mb-6 flex items-center justify-between">
                    <h2 className="text-xl font-semibold text-[#176f6b]">Dental Appointments</h2>
                    <Link
                        href="/dental-appointments/create"
                        className="inline-flex items-center gap-2 rounded-md bg-[#176f6b] px-4 py-2 font-medium text-white shadow transition hover:bg-[#145c57]"
                    >
                        <Plus className="h-4 w-4" /> Add Appointment
                    </Link>
                </div>

                {flash.success && (
                    <p role="status" className="rounded-md border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">
                        {flash.success}
                    </p>
                )}

                <div className="grid gap-4 sm:grid-cols-2">
                    <div className="bg-card rounded-xl border p-5">
                        <p className="text-muted-foreground text-sm">Total Appointments</p>
                        <h2 className="mt-2 text-3xl font-bold">{appointments.total}</h2>
                    </div>
                    <div className="bg-card rounded-xl border p-5">
                        <p className="text-muted-foreground text-sm">Appointments on This Page</p>
                        <h2 className="mt-2 text-3xl font-bold">{appointments.data.length}</h2>
                    </div>
                </div>

                <div className="bg-card overflow-hidden rounded-xl border">
                    <div className="border-b p-5">
                        <h2 className="font-semibold">Appointment Records</h2>
                        <p className="text-muted-foreground text-sm">Procedure costs are shown from each appointment's saved unit cost.</p>
                    </div>

                    <div className="overflow-x-auto">
                        <table className="min-w-full divide-y divide-gray-200 overflow-hidden rounded-lg shadow-sm">
                            <thead className="bg-muted/50 text-muted-foreground">
                                <tr>
                                    <th className="px-5 py-4 font-medium">Patient</th>
                                    <th className="px-5 py-4 font-medium">Dentist</th>
                                    <th className="px-5 py-4 font-medium">Scheduled</th>
                                    <th className="px-5 py-4 font-medium">Procedures</th>
                                    <th className="px-5 py-4 font-medium">Total</th>
                                    <th className="px-5 py-4 font-medium">Payment</th>
                                    <th className="px-5 py-4 font-medium">Status</th>
                                    <th className="px-5 py-4 text-right font-medium">Actions</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y">
                                {appointments.data.length > 0 ? (
                                    appointments.data.map((appointment) => (
                                        <tr key={appointment.id} className="hover:bg-muted/30 transition">
                                            <td className="px-5 py-4 font-medium">{appointment.patient?.patient_name ?? 'Unknown patient'}</td>
                                            <td className="px-5 py-4">{appointment.dentist?.dentist_name ?? 'Unknown dentist'}</td>
                                            <td className="px-5 py-4 whitespace-nowrap">{formatDateTime(appointment.scheduled_datetime)}</td>
                                            <td className="min-w-48 px-5 py-4">
                                                {appointment.procedure_entries.length > 0 ? (
                                                    <ul className="space-y-1">
                                                        {appointment.procedure_entries.map((entry) => (
                                                            <li key={entry.id}>
                                                                {entry.procedure?.procedure_name ?? 'Procedure'}
                                                                {entry.tooth_number !== null && (
                                                                    <>
                                                                        {' · Tooth '}
                                                                        {entry.tooth_number}
                                                                    </>
                                                                )}
                                                                {' · '}
                                                                {formatCost(entry.unit_cost)}
                                                            </li>
                                                        ))}
                                                    </ul>
                                                ) : (
                                                    'No procedures'
                                                )}
                                            </td>
                                            <td className="px-5 py-4 font-medium whitespace-nowrap">
                                                {appointmentTotal(appointment.procedure_entries)}
                                            </td>
                                            <td className="px-5 py-4">
                                                <select
                                                    aria-label={`Update payment status for ${appointment.patient?.patient_name ?? 'appointment'}`}
                                                    value={appointment.payment_status}
                                                    onChange={(event) => updatePaymentStatus(appointment, event.target.value)}
                                                    className={`rounded-full border-0 px-3 py-1 text-xs font-medium capitalize ${
                                                        appointment.payment_status === 'paid'
                                                            ? 'bg-green-100 text-green-700'
                                                            : appointment.payment_status === 'partial'
                                                              ? 'bg-amber-100 text-amber-800'
                                                              : 'bg-muted text-muted-foreground'
                                                    }`}
                                                >
                                                    <option value="unpaid">Unpaid</option>
                                                    <option value="partial">Partial</option>
                                                    <option value="paid">Paid</option>
                                                </select>
                                            </td>
                                            <td className="px-5 py-4">
                                                <span
                                                    className={`rounded-full px-3 py-1 text-xs font-medium capitalize ${
                                                        appointment.status === 'completed'
                                                            ? 'bg-blue-100 text-blue-700'
                                                            : appointment.status === 'cancelled'
                                                              ? 'bg-red-100 text-red-700'
                                                              : 'bg-green-100 text-green-700'
                                                    }`}
                                                >
                                                    {appointment.status === 'completed' ? 'Finished' : appointment.status}
                                                </span>
                                            </td>
                                            <td className="px-5 py-4">
                                                <div className="flex items-center justify-end gap-2 whitespace-nowrap">
                                                    <a
                                                        href={`/dental-appointments/${appointment.id}/print`}
                                                        target="_blank"
                                                        rel="noopener noreferrer"
                                                        title="Print appointment slip"
                                                        aria-label={`Print appointment slip for ${appointment.id}`}
                                                        className="hover:bg-muted inline-flex items-center gap-1 rounded-md border px-3 py-2 text-sm font-medium transition"
                                                    >
                                                        <Printer size={16} />
                                                        Print
                                                    </a>
                                                    <Link
                                                        href={`/dental-appointments/${appointment.id}/edit`}
                                                        title="Edit appointment"
                                                        aria-label={`Edit appointment ${appointment.id}`}
                                                        className="text-muted-foreground hover:bg-muted hover:text-foreground rounded-md p-2 transition"
                                                    >
                                                        <Pencil size={17} />
                                                    </Link>
                                                    {appointment.status !== 'completed' && appointment.status !== 'cancelled' && (
                                                        <button
                                                            type="button"
                                                            onClick={() => completeAppointment(appointment)}
                                                            title="Mark appointment as finished"
                                                            aria-label={`Finish appointment ${appointment.id}`}
                                                            className="inline-flex items-center gap-1 rounded-md bg-green-600 px-3 py-2 text-sm font-medium text-white transition hover:bg-green-700"
                                                        >
                                                            <CheckCircle2 size={16} />
                                                            Finish
                                                        </button>
                                                    )}
                                                    {appointment.status !== 'completed' && appointment.status !== 'cancelled' && (
                                                        <button
                                                            type="button"
                                                            onClick={() => setCancelTarget(appointment)}
                                                            title="Cancel appointment"
                                                            aria-label={`Cancel appointment ${appointment.id}`}
                                                            className="inline-flex items-center gap-1 rounded-md border border-amber-600 px-3 py-2 text-sm font-medium text-amber-700 transition hover:bg-amber-500/10"
                                                        >
                                                            <Ban size={17} />
                                                            Cancel
                                                        </button>
                                                    )}
                                                    <button
                                                        type="button"
                                                        onClick={() => deleteAppointment(appointment)}
                                                        title="Delete appointment"
                                                        aria-label={`Delete appointment ${appointment.id}`}
                                                        className="rounded-md p-2 text-red-500 transition hover:bg-red-500/10"
                                                    >
                                                        <Trash2 size={17} />
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    ))
                                ) : (
                                    <tr>
                                        <td colSpan={8} className="text-muted-foreground px-5 py-12 text-center">
                                            <CalendarDays size={32} className="mx-auto mb-3" />
                                            No appointments have been scheduled yet.
                                        </td>
                                    </tr>
                                )}
                            </tbody>
                        </table>
                    </div>

                    <div className="flex flex-col gap-3 border-t p-5 sm:flex-row sm:items-center sm:justify-between">
                        <p className="text-muted-foreground text-sm">
                            Showing {appointments.data.length} of {appointments.total} appointments
                        </p>
                        <div className="flex flex-wrap gap-1">
                            {appointments.links.map((link, index) => (
                                <button
                                    key={`${link.label}-${index}`}
                                    type="button"
                                    disabled={!link.url}
                                    onClick={() => link.url && router.visit(link.url)}
                                    className={`rounded-md border px-3 py-2 text-xs ${
                                        link.active ? 'border-primary bg-primary text-primary-foreground' : 'bg-background hover:bg-muted'
                                    } disabled:cursor-not-allowed disabled:opacity-40`}
                                >
                                    {paginationLabel(link.label)}
                                </button>
                            ))}
                        </div>
                    </div>
                </div>

                {deletingAppointment && (
                    <Dialog open={openDialog} onOpenChange={setOpenDialog}>
                        <DialogContent>
                            <DialogHeader>
                                <DialogTitle>Confirm Deletion</DialogTitle>
                                <DialogDescription>
                                    Are you sure you want to delete the appointment for {deletingAppointment.patient?.patient_name}? This action
                                    cannot be undone.
                                </DialogDescription>
                            </DialogHeader>
                            <DialogFooter>
                                <button
                                    onClick={cancelDelete}
                                    className="border-muted bg-background text-muted-foreground hover:bg-muted/50 inline-flex h-10 items-center justify-center rounded-md border px-4 py-2 text-sm font-medium transition"
                                >
                                    <Ban className="mr-2 h-4 w-4" />
                                    Cancel
                                </button>
                                <button
                                    onClick={confirmDelete}
                                    className="inline-flex h-10 items-center justify-center rounded-md bg-red-500 px-4 py-2 text-sm font-medium text-white transition hover:bg-red-600"
                                >
                                    <CheckCircle2 className="mr-2 h-4 w-4" />
                                    Confirm
                                </button>
                            </DialogFooter>
                        </DialogContent>
                    </Dialog>
                )}

                <Dialog
                    open={!!cancelTarget}
                    onOpenChange={(open) => {
                        if (!open) setCancelTarget(null);
                    }}
                >
                    <DialogContent>
                        <DialogHeader>
                            <DialogTitle>Cancel Appointment</DialogTitle>
                            <DialogDescription>You are about to cancel the appointment for {cancelTarget?.patient?.patient_name}.</DialogDescription>
                        </DialogHeader>
                        <div className="grid gap-4 py-4">
                            <div className="grid gap-2">
                                <label htmlFor="cancel-reason" className="text-sm font-medium">
                                    Cancellation Reason
                                </label>
                                <select
                                    id="cancel-reason"
                                    value={cancelReason}
                                    onChange={(e) => setCancelReason(e.target.value)}
                                    className="rounded-md border p-2 text-sm"
                                >
                                    <option value="Patient Requested Cancellation">Patient Requested Cancellation</option>
                                    <option value="No Show">No Show</option>
                                    <option value="Other">Other</option>
                                </select>
                            </div>
                            <div className="grid gap-2">
                                <label htmlFor="cancel-comments" className="text-sm font-medium">
                                    Additional Comments
                                </label>
                                <textarea
                                    id="cancel-comments"
                                    value={cancelComments}
                                    onChange={(e) => setCancelComments(e.target.value)}
                                    className="rounded-md border p-2 text-sm"
                                    rows={3}
                                />
                            </div>
                        </div>
                        <DialogFooter>
                            <button
                                onClick={() => setCancelTarget(null)}
                                className="border-muted bg-background text-muted-foreground hover:bg-muted/50 inline-flex h-10 items-center justify-center rounded-md border px-4 py-2 text-sm font-medium transition"
                            >
                                <Ban className="mr-2 h-4 w-4" />
                                Nevermind
                            </button>
                            <button
                                onClick={submitCancellation}
                                className="inline-flex h-10 items-center justify-center rounded-md bg-red-500 px-4 py-2 text-sm font-medium text-white transition hover:bg-red-600"
                            >
                                <CheckCircle2 className="mr-2 h-4 w-4" />
                                Confirm Cancellation
                            </button>
                        </DialogFooter>
                    </DialogContent>
                </Dialog>
            </div>
        </AppLayout>
    );
}
