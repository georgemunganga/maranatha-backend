import { CalendarDays, Grid3X3, List, PlusCircle, Search } from 'lucide-react';
import { useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import { useAdminAuth } from '../auth/AdminAuthProvider';
import { AdminEmptyState } from '../components/AdminEmptyState';
import { AdminPageHeader } from '../components/AdminPageHeader';
import { AdminSectionCard } from '../components/AdminSectionCard';
import { AdminStatusBadge } from '../components/AdminStatusBadge';
import { createAdminCatalogEvent, extractApiErrorMessage, fetchAdminCatalogEvents } from '../api/adminApiClient';

function Input(props) {
    const { className = '', ...rest } = props;

    return <input className={`w-full rounded-2xl border border-[color:var(--admin-border)] bg-white px-4 py-3 text-sm outline-none transition focus:border-[color:var(--admin-accent)] ${className}`.trim()} {...rest} />;
}

function Select(props) {
    return <select className="w-full rounded-2xl border border-[color:var(--admin-border)] bg-white px-4 py-3 text-sm outline-none transition focus:border-[color:var(--admin-accent)]" {...props} />;
}

const EMPTY_EVENT = {
    slug: '',
    title: '',
    summary: '',
    description: '',
    status: 'draft',
    isDefault: false,
    timezone: 'Africa/Lusaka',
    startDate: '',
    startsAt: '',
    endsAt: '',
    countdownStartsAt: '',
    dateLabel: '',
    timeLabel: '',
    venueName: '',
    venueAddress: '',
    locationLabel: '',
    salesStartAt: '',
    salesEndAt: '',
    aliases: [],
    sortOrder: 0,
};

export function AdminEventsPage() {
    const { accessToken } = useAdminAuth();
    const [items, setItems] = useState([]);
    const [isLoading, setIsLoading] = useState(true);
    const [errorMessage, setErrorMessage] = useState('');
    const [search, setSearch] = useState('');
    const [status, setStatus] = useState('all');
    const [viewMode, setViewMode] = useState('grid');
    const [draft, setDraft] = useState(EMPTY_EVENT);
    const [isSaving, setIsSaving] = useState(false);

    const loadEvents = async () => {
        if (!accessToken) {
            return;
        }

        setIsLoading(true);
        setErrorMessage('');

        try {
            const response = await fetchAdminCatalogEvents(accessToken, {
                search,
                status,
                perPage: 100,
            });

            setItems(response.data ?? []);
        } catch (error) {
            setErrorMessage(extractApiErrorMessage(error, 'Unable to load events right now.'));
        } finally {
            setIsLoading(false);
        }
    };

    useEffect(() => {
        loadEvents();
    }, [accessToken, search, status]);

    const handleCreate = async (event) => {
        event.preventDefault();
        setIsSaving(true);
        setErrorMessage('');

        try {
            await createAdminCatalogEvent(accessToken, draft);
            setDraft(EMPTY_EVENT);
            await loadEvents();
        } catch (error) {
            setErrorMessage(extractApiErrorMessage(error, 'Unable to create the event.'));
        } finally {
            setIsSaving(false);
        }
    };

    return (
        <div className="min-w-0 space-y-6">
            <AdminPageHeader title="Events" />

            {errorMessage ? <div className="rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">{errorMessage}</div> : null}

            <section className="grid gap-4 xl:grid-cols-[minmax(0,1fr)_380px]">
                <AdminSectionCard eyebrow="Events" icon={CalendarDays} title="Event Library">
                    <div className="grid gap-3 md:grid-cols-[minmax(0,1fr)_180px_auto]">
                        <label className="relative block">
                            <Search className="pointer-events-none absolute left-4 top-1/2 h-4 w-4 -translate-y-1/2 text-[color:var(--admin-muted)]" />
                            <Input className="pl-11" onChange={(event) => setSearch(event.target.value)} placeholder="Search by title or slug" value={search} />
                        </label>
                        <Select onChange={(event) => setStatus(event.target.value)} value={status}>
                            <option value="all">All statuses</option>
                            <option value="draft">Draft</option>
                            <option value="active">Active</option>
                            <option value="archived">Archived</option>
                            <option value="upcoming">Upcoming</option>
                            <option value="completed">Completed</option>
                        </Select>
                        <div className="flex gap-2">
                            <button className={['inline-flex h-12 w-12 items-center justify-center rounded-2xl border', viewMode === 'grid' ? 'border-[color:var(--admin-accent)] bg-[color:var(--admin-accent-soft)] text-[color:var(--admin-accent)]' : 'border-[color:var(--admin-border)] bg-white text-[color:var(--admin-muted)]'].join(' ')} onClick={() => setViewMode('grid')} type="button"><Grid3X3 className="h-4.5 w-4.5" /></button>
                            <button className={['inline-flex h-12 w-12 items-center justify-center rounded-2xl border', viewMode === 'list' ? 'border-[color:var(--admin-accent)] bg-[color:var(--admin-accent-soft)] text-[color:var(--admin-accent)]' : 'border-[color:var(--admin-border)] bg-white text-[color:var(--admin-muted)]'].join(' ')} onClick={() => setViewMode('list')} type="button"><List className="h-4.5 w-4.5" /></button>
                        </div>
                    </div>

                    {isLoading ? (
                        <p className="mt-5 text-sm text-[color:var(--admin-muted)]">Loading events...</p>
                    ) : items.length === 0 ? (
                        <div className="mt-5">
                            <AdminEmptyState title="No events found" description="Create an event to manage ticket types and pricing rounds." />
                        </div>
                    ) : (
                        <div className={viewMode === 'grid' ? 'mt-5 grid gap-4 md:grid-cols-2' : 'mt-5 space-y-3'}>
                            {items.map((event) => (
                                <Link className="block rounded-[1.5rem] border border-[color:var(--admin-border)] bg-white px-5 py-5 transition hover:border-[color:var(--admin-accent)] hover:shadow-sm" key={event.id} to={`/admin/events/${event.id}`}>
                                    <div className="flex items-start justify-between gap-3">
                                        <div className="min-w-0">
                                            <p className="truncate text-lg font-semibold text-[color:var(--admin-ink)]">{event.title}</p>
                                            <p className="mt-1 text-sm text-[color:var(--admin-muted)]">{event.slug}</p>
                                        </div>
                                        <AdminStatusBadge value={event.status} />
                                    </div>
                                    <p className="mt-3 text-sm leading-6 text-[color:var(--admin-muted)]">{event.dateLabel || 'No date label'} | {event.venue || 'No venue yet'}</p>
                                    <div className="mt-4 flex flex-wrap gap-2">
                                        {event.isDefault ? <span className="rounded-full bg-[color:var(--admin-accent-soft)] px-3 py-1 text-xs font-semibold uppercase tracking-[0.18em] text-[color:var(--admin-accent)]">Default</span> : null}
                                        <span className="rounded-full bg-[color:var(--admin-surface)] px-3 py-1 text-xs font-semibold text-[color:var(--admin-ink)]">{event.ticketTypeCount} ticket types</span>
                                        <span className="rounded-full bg-[color:var(--admin-surface)] px-3 py-1 text-xs font-semibold text-[color:var(--admin-ink)]">{event.pricingRoundCount} rounds</span>
                                    </div>
                                </Link>
                            ))}
                        </div>
                    )}
                </AdminSectionCard>

                <AdminSectionCard eyebrow="Create" icon={PlusCircle} title="New Event">
                    <form className="space-y-4" onSubmit={handleCreate}>
                        <Input onChange={(event) => setDraft((current) => ({ ...current, title: event.target.value }))} placeholder="Event title" required value={draft.title} />
                        <Input onChange={(event) => setDraft((current) => ({ ...current, slug: event.target.value }))} placeholder="event-slug" required value={draft.slug} />
                        <Input onChange={(event) => setDraft((current) => ({ ...current, dateLabel: event.target.value }))} placeholder="Date label" value={draft.dateLabel} />
                        <Input onChange={(event) => setDraft((current) => ({ ...current, locationLabel: event.target.value }))} placeholder="Venue / location" value={draft.locationLabel} />
                        <Select onChange={(event) => setDraft((current) => ({ ...current, status: event.target.value }))} value={draft.status}>
                            <option value="draft">Draft</option>
                            <option value="active">Active</option>
                            <option value="upcoming">Upcoming</option>
                            <option value="completed">Completed</option>
                            <option value="archived">Archived</option>
                        </Select>
                        <button className="inline-flex w-full items-center justify-center rounded-2xl bg-[color:var(--admin-accent)] px-4 py-3 text-sm font-semibold text-white transition hover:bg-[color:var(--admin-accent-strong)] disabled:opacity-70" disabled={isSaving} type="submit">
                            {isSaving ? 'Creating...' : 'Create event'}
                        </button>
                    </form>
                </AdminSectionCard>
            </section>
        </div>
    );
}
