import AppLogoIcon from '@/components/app-logo-icon';
import { type SharedData } from '@/types';
import { Head, Link, usePage } from '@inertiajs/react';
import { ArrowRight, CalendarDays, ClipboardList, UsersRound } from 'lucide-react';

const clinicSections = [
    {
        title: 'Appointments',
        description: 'Keep visits and schedules easy to follow.',
        icon: CalendarDays,
    },
    {
        title: 'Dental team',
        description: 'Get to know the dentists caring for the clinic.',
        icon: UsersRound,
    },
    {
        title: 'Procedure details',
        description: 'Keep treatment information clear and organized.',
        icon: ClipboardList,
    },
];

export default function Welcome() {
    const { auth } = usePage<SharedData>().props;
    const portalHref = auth.user ? route('dashboard') : route('login');
    const portalLabel = auth.user ? 'Open dashboard' : 'Sign in';

    return (
        <>
            <Head title="Andales Dental Clinic">
                <meta
                    name="description"
                    content="Andales Dental Clinic brings patient records, the dental team, procedures, and appointments together in one clear clinic experience."
                />
                <link rel="preconnect" href="https://fonts.bunny.net" />
                <link href="https://fonts.bunny.net/css?family=dm-serif-display:400|instrument-sans:400,500,600,700" rel="stylesheet" />
                <link rel="preconnect" href="https://images.unsplash.com" />
            </Head>

            <div className="min-h-screen bg-[#f7faf9] text-[#173137]">
                <header className="border-b border-[#dce8e6] bg-white">
                    <div className="mx-auto flex min-h-20 max-w-7xl items-center justify-between gap-2 px-3 py-3 sm:gap-5 sm:px-8 lg:px-10">
                        <Link href="/" className="flex min-w-0 shrink items-center gap-2 sm:gap-3" aria-label="Andales Dental Clinic home">
                            <span className="flex size-10 items-center justify-center rounded-lg bg-[#f7e8ea] text-[#a91d2d]">
                                <AppLogoIcon className="size-5" aria-hidden="true" />
                            </span>
                            <span className="leading-tight">
                                <span className="block text-sm font-semibold text-[#173137] sm:text-base">Andales Dental Clinic</span>
                                <span className="mt-1 hidden text-xs text-[#647b7e] sm:block">Dental care, thoughtfully connected</span>
                            </span>
                        </Link>

                        <nav aria-label="Main navigation" className="hidden items-center gap-8 md:flex">
                            <a href="#care" className="text-sm font-medium text-[#496267] transition hover:text-[#176f6b]">
                                Clinic care
                            </a>
                            <a href="#approach" className="text-sm font-medium text-[#496267] transition hover:text-[#176f6b]">
                                Our approach
                            </a>
                        </nav>

                        <div className="flex shrink-0 items-center gap-2 sm:gap-3">
                            {!auth.user && (
                                <Link
                                    href={route('register')}
                                    className="hidden rounded-md px-3 py-2 text-sm font-medium text-[#496267] transition hover:bg-[#f1f7f5] hover:text-[#176f6b] sm:inline-flex"
                                >
                                    Register
                                </Link>
                            )}
                            <Link
                                href={portalHref}
                                className="inline-flex min-h-11 shrink-0 items-center gap-1.5 rounded-md bg-[#176f6b] px-3 py-2.5 text-sm font-semibold text-white transition hover:bg-[#105d5a] sm:gap-2 sm:px-4"
                            >
                                {portalLabel}
                                <ArrowRight className="size-4" aria-hidden="true" />
                            </Link>
                        </div>
                    </div>
                </header>

                <main>
                    <section className="mx-auto grid max-w-7xl items-center gap-10 px-5 py-12 sm:px-8 sm:py-16 lg:grid-cols-[0.95fr_1.05fr] lg:gap-14 lg:px-10 lg:py-20">
                        <div className="max-w-2xl">
                            <p className="mb-5 inline-flex items-center gap-2 text-xs font-semibold tracking-[0.12em] text-[#176f6b] uppercase">
                                <span className="size-2 rounded-full bg-[#d78c67]" />
                                Andales Dental Clinic
                            </p>
                            <h1 className="font-display max-w-xl text-4xl leading-[1.08] text-[#173137] sm:text-5xl lg:text-6xl">
                                Dental care, thoughtfully connected.
                            </h1>
                            <p className="mt-6 max-w-xl text-base leading-7 text-[#526b70] sm:text-lg sm:leading-8">
                                Patient records, the dental team, procedure details, and appointments come together in one clear clinic experience.
                            </p>
                            <div className="mt-8 flex flex-col gap-3 sm:flex-row sm:items-center">
                                <a
                                    href="#care"
                                    className="inline-flex items-center justify-center gap-2 rounded-md bg-[#176f6b] px-5 py-3 text-sm font-semibold text-white transition hover:bg-[#105d5a] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#176f6b]"
                                >
                                    Explore clinic care
                                    <ArrowRight className="size-4" aria-hidden="true" />
                                </a>
                                <Link
                                    href={route('login')}
                                    className="inline-flex items-center justify-center rounded-md border border-[#cbdcda] bg-white px-5 py-3 text-sm font-semibold text-[#31565a] transition hover:border-[#176f6b] hover:bg-[#f1f7f5]"
                                >
                                    Patient portal
                                </Link>
                            </div>
                            <div className="mt-10 flex flex-wrap gap-x-6 gap-y-3 border-t border-[#dce8e6] pt-5 text-xs font-medium text-[#60777a] sm:text-sm">
                                <span>Patient records</span>
                                <span>Dental team</span>
                                <span>Appointments</span>
                            </div>
                        </div>

                        <figure className="relative min-w-0">
                            <div className="overflow-hidden rounded-lg bg-[#d9e8e4]">
                                <img
                                    src="https://images.unsplash.com/photo-1606811841689-23dfddce3e95?auto=format&fit=crop&w=1400&q=85"
                                    alt="A dental professional caring for a patient during a clinic visit"
                                    className="aspect-[4/3] w-full object-cover object-center"
                                    fetchPriority="high"
                                />
                            </div>
                            <figcaption className="mt-3 flex items-center justify-between gap-4 text-xs text-[#60777a]">
                                <span>Care begins with a clear conversation.</span>
                                <span className="hidden font-medium sm:inline">Andales Dental Clinic</span>
                            </figcaption>
                        </figure>
                    </section>

                    <section id="care" className="border-y border-[#dce8e6] bg-white">
                        <div className="mx-auto max-w-7xl px-5 py-16 sm:px-8 sm:py-20 lg:px-10">
                            <div className="max-w-2xl">
                                <p className="text-xs font-semibold tracking-[0.12em] text-[#176f6b] uppercase">Clinic care</p>
                                <h2 className="font-display mt-3 text-4xl leading-tight text-[#173137] sm:text-5xl">
                                    The details around your visit matter.
                                </h2>
                                <p className="mt-4 text-base leading-7 text-[#526b70]">
                                    A connected view of the people, appointments, and procedures that make up each clinic visit.
                                </p>
                            </div>

                            <div className="mt-10 grid gap-4 md:grid-cols-3">
                                {clinicSections.map((section) => {
                                    const Icon = section.icon;

                                    return (
                                        <article key={section.title} className="border-t-2 border-[#b8d5d1] py-6">
                                            <span className="flex size-11 items-center justify-center rounded-md bg-[#e8f3f1] text-[#176f6b]">
                                                <Icon className="size-5" aria-hidden="true" />
                                            </span>
                                            <h3 className="mt-5 text-lg font-semibold text-[#173137]">{section.title}</h3>
                                            <p className="mt-2 max-w-sm text-sm leading-6 text-[#60777a]">{section.description}</p>
                                        </article>
                                    );
                                })}
                            </div>
                        </div>
                    </section>

                    <section
                        id="approach"
                        className="mx-auto grid max-w-7xl gap-10 px-5 py-16 sm:px-8 sm:py-20 lg:grid-cols-[0.8fr_1.2fr] lg:items-start lg:px-10"
                    >
                        <div>
                            <p className="text-xs font-semibold tracking-[0.12em] text-[#176f6b] uppercase">Our approach</p>
                            <h2 className="font-display mt-3 text-4xl leading-tight text-[#173137] sm:text-5xl">One clinic, a clearer picture.</h2>
                        </div>
                        <div className="max-w-2xl">
                            <p className="text-lg leading-8 text-[#496267]">
                                Andales Dental Clinic brings together patient information, dentist profiles, procedure details, and appointment
                                schedules in one place. The aim is simple: make the practical details of clinic care easier to follow.
                            </p>
                            <Link
                                href={portalHref}
                                className="mt-6 inline-flex items-center gap-2 text-sm font-semibold text-[#176f6b] transition hover:text-[#105d5a]"
                            >
                                {auth.user ? 'Go to the dashboard' : 'Sign in to the clinic portal'}
                                <ArrowRight className="size-4" aria-hidden="true" />
                            </Link>
                        </div>
                    </section>
                </main>

                <footer className="border-t border-[#dce8e6] bg-white">
                    <div className="mx-auto flex max-w-7xl flex-col gap-4 px-5 py-7 text-sm sm:flex-row sm:items-center sm:justify-between sm:px-8 lg:px-10">
                        <span className="font-semibold text-[#173137]">Andales Dental Clinic</span>
                        <div className="flex flex-wrap gap-x-5 gap-y-2 text-[#60777a]">
                            <Link href={route('login')} className="transition hover:text-[#176f6b]">
                                Sign in
                            </Link>
                            {!auth.user && (
                                <Link href={route('register')} className="transition hover:text-[#176f6b]">
                                    Register
                                </Link>
                            )}
                            {auth.user && (
                                <Link href={route('dashboard')} className="transition hover:text-[#176f6b]">
                                    Dashboard
                                </Link>
                            )}
                        </div>
                        <span className="text-xs text-[#7b8f91]">© {new Date().getFullYear()} Andales Dental Clinic</span>
                    </div>
                </footer>
            </div>
        </>
    );
}
