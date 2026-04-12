import { ArrowLeft, Archive, RotateCcw, Save } from 'lucide-react';
import { useEffect, useState } from 'react';
import { Link, useParams } from 'react-router-dom';
import { useAdminAuth } from '../auth/AdminAuthProvider';
import { AdminPageHeader } from '../components/AdminPageHeader';
import { AdminSectionCard } from '../components/AdminSectionCard';
import { AdminStatusBadge } from '../components/AdminStatusBadge';
import {
    archiveAdminCatalogEvent,
    archiveAdminCatalogPricingRound,
    archiveAdminCatalogTicketType,
    createAdminCatalogPricingRound,
    createAdminCatalogTicketType,
    extractApiErrorMessage,
    fetchAdminCatalogEvent,
    restoreAdminCatalogEvent,
    restoreAdminCatalogPricingRound,
    restoreAdminCatalogTicketType,
    updateAdminCatalogEvent,
    updateAdminCatalogPricingRound,
    updateAdminCatalogTicketType,
} from '../api/adminApiClient';

function Input(props) {
    return <input className="w-full rounded-2xl border border-[color:var(--admin-border)] bg-white px-4 py-3 text-sm outline-none transition focus:border-[color:var(--admin-accent)]" {...props} />;
}

function Select(props) {
    return <select className="w-full rounded-2xl border border-[color:var(--admin-border)] bg-white px-4 py-3 text-sm outline-none transition focus:border-[color:var(--admin-accent)]" {...props} />;
}

const EMPTY_TICKET_TYPE = {
    id: null,
    code: '',
    label: '',
    status: 'active',
    priceStrategy: 'fixed',
    fixedPriceCurrency: 'ZMW',
    fixedPriceAmount: 0,
    deliveryDescription: '',
    sortOrder: 0,
};

const EMPTY_ROUND = {
    id: null,
    code: '',
    label: '',
    publicLabel: '',
    startsAt: '',
    endsAt: '',
    priceCurrency: 'ZMW',
    standardPriceAmount: 0,
    sortOrder: 0,
};

export function AdminEventDetailPage() {
    const { eventId } = useParams();
    const { accessToken } = useAdminAuth();
    const [record, setRecord] = useState(null);
    const [form, setForm] = useState(null);
    const [ticketTypeForm, setTicketTypeForm] = useState(EMPTY_TICKET_TYPE);
    const [roundForm, setRoundForm] = useState(EMPTY_ROUND);
    const [errorMessage, setErrorMessage] = useState('');
    const [isLoading, setIsLoading] = useState(true);
    const [isSaving, setIsSaving] = useState(false);

    const loadEvent = async () => {
        setIsLoading(true);
        setErrorMessage('');

        try {
            const response = await fetchAdminCatalogEvent(accessToken, eventId);
            setRecord(response.event);
            setForm(response.event);
        } catch (error) {
            setErrorMessage(extractApiErrorMessage(error, 'Unable to load the event.'));
        } finally {
            setIsLoading(false);
        }
    };

    useEffect(() => {
        if (!accessToken || !eventId) {
            return;
        }

        loadEvent();
    }, [accessToken, eventId]);

    const handleSave = async (event) => {
        event.preventDefault();
        setIsSaving(true);
        setErrorMessage('');

        try {
            const response = await updateAdminCatalogEvent(accessToken, eventId, form);
            setRecord(response.event);
            setForm(response.event);
        } catch (error) {
            setErrorMessage(extractApiErrorMessage(error, 'Unable to save the event.'));
        } finally {
            setIsSaving(false);
        }
    };

    const handleTicketTypeSave = async (event) => {
        event.preventDefault();
        setIsSaving(true);
        setErrorMessage('');

        try {
            const response = ticketTypeForm.id
                ? await updateAdminCatalogTicketType(accessToken, eventId, ticketTypeForm.id, ticketTypeForm)
                : await createAdminCatalogTicketType(accessToken, eventId, ticketTypeForm);

            setRecord(response.event);
            setForm(response.event);
            setTicketTypeForm(EMPTY_TICKET_TYPE);
        } catch (error) {
            setErrorMessage(extractApiErrorMessage(error, 'Unable to save the ticket type.'));
        } finally {
            setIsSaving(false);
        }
    };

    const handleRoundSave = async (event) => {
        event.preventDefault();
        setIsSaving(true);
        setErrorMessage('');

        try {
            const response = roundForm.id
                ? await updateAdminCatalogPricingRound(accessToken, eventId, roundForm.id, roundForm)
                : await createAdminCatalogPricingRound(accessToken, eventId, roundForm);

            setRecord(response.event);
            setForm(response.event);
            setRoundForm(EMPTY_ROUND);
        } catch (error) {
            setErrorMessage(extractApiErrorMessage(error, 'Unable to save the pricing round.'));
        } finally {
            setIsSaving(false);
        }
    };

    const handleEventStatus = async (mode) => {
        try {
            const response = mode === 'archive'
                ? await archiveAdminCatalogEvent(accessToken, eventId)
                : await restoreAdminCatalogEvent(accessToken, eventId);
            setRecord(response.event);
            setForm(response.event);
        } catch (error) {
            setErrorMessage(extractApiErrorMessage(error, 'Unable to update the event status.'));
        }
    };

    const handleTicketTypeStatus = async (ticketTypeId, mode) => {
        try {
            const response = mode === 'archive'
                ? await archiveAdminCatalogTicketType(accessToken, eventId, ticketTypeId)
                : await restoreAdminCatalogTicketType(accessToken, eventId, ticketTypeId);
            setRecord(response.event);
            setForm(response.event);
        } catch (error) {
            setErrorMessage(extractApiErrorMessage(error, 'Unable to update the ticket type status.'));
        }
    };

    const handleRoundStatus = async (roundId, mode) => {
        try {
            const response = mode === 'archive'
                ? await archiveAdminCatalogPricingRound(accessToken, eventId, roundId)
                : await restoreAdminCatalogPricingRound(accessToken, eventId, roundId);
            setRecord(response.event);
            setForm(response.event);
        } catch (error) {
            setErrorMessage(extractApiErrorMessage(error, 'Unable to update the pricing round status.'));
        }
    };

    if (isLoading) {
        return <div className="text-sm text-[color:var(--admin-muted)]">Loading event...</div>;
    }

    if (!record || !form) {
        return <div className="text-sm text-rose-700">{errorMessage || 'Event not found.'}</div>;
    }

    return (
        <div className="min-w-0 space-y-6">
            <AdminPageHeader title="Event Detail" />

            <Link className="inline-flex items-center gap-2 text-sm font-semibold text-[color:var(--admin-accent)]" to="/admin/events">
                <ArrowLeft className="h-4 w-4" />
                Back to events
            </Link>

            {errorMessage ? <div className="rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">{errorMessage}</div> : null}

            <section className="grid gap-4 xl:grid-cols-[minmax(0,1fr)_420px]">
                <AdminSectionCard eyebrow={record.slug} icon={Save} title={record.title}>
                    <form className="space-y-4" onSubmit={handleSave}>
                        <div className="flex flex-wrap items-center gap-2">
                            <AdminStatusBadge value={record.status} />
                            {record.isDefault ? <span className="rounded-full bg-[color:var(--admin-accent-soft)] px-3 py-1 text-xs font-semibold uppercase tracking-[0.18em] text-[color:var(--admin-accent)]">Default event</span> : null}
                        </div>
                        <Input onChange={(event) => setForm((current) => ({ ...current, title: event.target.value }))} value={form.title || ''} />
                        <Input onChange={(event) => setForm((current) => ({ ...current, slug: event.target.value }))} value={form.slug || ''} />
                        <Input onChange={(event) => setForm((current) => ({ ...current, summary: event.target.value }))} placeholder="Summary" value={form.summary || ''} />
                        <div className="grid gap-4 md:grid-cols-2">
                            <Input onChange={(event) => setForm((current) => ({ ...current, dateLabel: event.target.value }))} placeholder="Date label" value={form.dateLabel || ''} />
                            <Input onChange={(event) => setForm((current) => ({ ...current, timeLabel: event.target.value }))} placeholder="Time label" value={form.timeLabel || ''} />
                        </div>
                        <Input onChange={(event) => setForm((current) => ({ ...current, locationLabel: event.target.value }))} placeholder="Location label" value={form.locationLabel || ''} />
                        <div className="grid gap-4 md:grid-cols-2">
                            <Input onChange={(event) => setForm((current) => ({ ...current, startDate: event.target.value }))} type="date" value={(form.startDate || '').slice(0, 10)} />
                            <Input onChange={(event) => setForm((current) => ({ ...current, timezone: event.target.value }))} value={form.timezone || 'Africa/Lusaka'} />
                        </div>
                        <div className="grid gap-4 md:grid-cols-2">
                            <Select onChange={(event) => setForm((current) => ({ ...current, status: event.target.value }))} value={form.status || 'draft'}>
                                <option value="draft">Draft</option>
                                <option value="active">Active</option>
                                <option value="upcoming">Upcoming</option>
                                <option value="completed">Completed</option>
                                <option value="archived">Archived</option>
                            </Select>
                            <label className="flex items-center gap-3 rounded-2xl border border-[color:var(--admin-border)] bg-white px-4 py-3 text-sm text-[color:var(--admin-ink)]">
                                <input checked={Boolean(form.isDefault)} onChange={(event) => setForm((current) => ({ ...current, isDefault: event.target.checked }))} type="checkbox" />
                                Default event
                            </label>
                        </div>
                        <div className="flex flex-wrap gap-2">
                            <button className="inline-flex items-center gap-2 rounded-2xl bg-[color:var(--admin-accent)] px-4 py-3 text-sm font-semibold text-white transition hover:bg-[color:var(--admin-accent-strong)]" disabled={isSaving} type="submit">
                                <Save className="h-4 w-4" />
                                Save event
                            </button>
                            {record.status === 'archived' ? (
                                <button className="inline-flex items-center gap-2 rounded-2xl border border-[color:var(--admin-border)] bg-white px-4 py-3 text-sm font-semibold text-[color:var(--admin-ink)]" onClick={() => handleEventStatus('restore')} type="button">
                                    <RotateCcw className="h-4 w-4" />
                                    Restore
                                </button>
                            ) : (
                                <button className="inline-flex items-center gap-2 rounded-2xl border border-[color:var(--admin-border)] bg-white px-4 py-3 text-sm font-semibold text-[color:var(--admin-ink)]" onClick={() => handleEventStatus('archive')} type="button">
                                    <Archive className="h-4 w-4" />
                                    Archive
                                </button>
                            )}
                        </div>
                    </form>
                </AdminSectionCard>

                <div className="space-y-4">
                    <AdminSectionCard eyebrow="Ticket Types" icon={Save} title="Ticket Types">
                        <form className="space-y-4" onSubmit={handleTicketTypeSave}>
                            <Input onChange={(event) => setTicketTypeForm((current) => ({ ...current, label: event.target.value }))} placeholder="Label" value={ticketTypeForm.label} />
                            <div className="grid gap-4 md:grid-cols-2">
                                <Input onChange={(event) => setTicketTypeForm((current) => ({ ...current, code: event.target.value }))} placeholder="Code" value={ticketTypeForm.code} />
                                <Select onChange={(event) => setTicketTypeForm((current) => ({ ...current, priceStrategy: event.target.value }))} value={ticketTypeForm.priceStrategy}>
                                    <option value="fixed">Fixed</option>
                                    <option value="rounds">Rounds</option>
                                </Select>
                            </div>
                            <Select onChange={(event) => setTicketTypeForm((current) => ({ ...current, status: event.target.value }))} value={ticketTypeForm.status}>
                                <option value="active">Active</option>
                                <option value="draft">Draft</option>
                                <option value="archived">Archived</option>
                            </Select>
                            <Input min="0" onChange={(event) => setTicketTypeForm((current) => ({ ...current, fixedPriceAmount: Number(event.target.value) }))} placeholder="Fixed price" step="0.01" type="number" value={ticketTypeForm.fixedPriceAmount} />
                            <button className="inline-flex rounded-2xl bg-[color:var(--admin-accent)] px-4 py-3 text-sm font-semibold text-white" disabled={isSaving} type="submit">
                                {ticketTypeForm.id ? 'Update ticket type' : 'Add ticket type'}
                            </button>
                        </form>
                        <div className="mt-5 space-y-3">
                            {record.ticketTypes.map((ticketType) => (
                                <div className="rounded-2xl border border-[color:var(--admin-border)] bg-white px-4 py-4" key={ticketType.id}>
                                    <div className="flex items-start justify-between gap-3">
                                        <div>
                                            <p className="text-sm font-semibold text-[color:var(--admin-ink)]">{ticketType.label}</p>
                                            <p className="mt-1 text-sm text-[color:var(--admin-muted)]">{ticketType.code} | {ticketType.priceStrategy}</p>
                                        </div>
                                        <AdminStatusBadge value={ticketType.status} />
                                    </div>
                                    <div className="mt-3 flex flex-wrap gap-2">
                                        <button className="rounded-2xl border border-[color:var(--admin-border)] bg-white px-3 py-2 text-sm font-semibold text-[color:var(--admin-ink)]" onClick={() => setTicketTypeForm(ticketType)} type="button">Edit</button>
                                        {ticketType.status === 'archived' ? (
                                            <button className="rounded-2xl border border-[color:var(--admin-border)] bg-white px-3 py-2 text-sm font-semibold text-[color:var(--admin-ink)]" onClick={() => handleTicketTypeStatus(ticketType.id, 'restore')} type="button">Restore</button>
                                        ) : (
                                            <button className="rounded-2xl border border-[color:var(--admin-border)] bg-white px-3 py-2 text-sm font-semibold text-[color:var(--admin-ink)]" onClick={() => handleTicketTypeStatus(ticketType.id, 'archive')} type="button">Archive</button>
                                        )}
                                    </div>
                                </div>
                            ))}
                        </div>
                    </AdminSectionCard>

                    <AdminSectionCard eyebrow="Pricing" icon={Save} title="Pricing Rounds">
                        <form className="space-y-4" onSubmit={handleRoundSave}>
                            <Input onChange={(event) => setRoundForm((current) => ({ ...current, label: event.target.value }))} placeholder="Label" value={roundForm.label} />
                            <div className="grid gap-4 md:grid-cols-2">
                                <Input onChange={(event) => setRoundForm((current) => ({ ...current, code: event.target.value }))} placeholder="Code" value={roundForm.code} />
                                <Input onChange={(event) => setRoundForm((current) => ({ ...current, publicLabel: event.target.value }))} placeholder="Public label" value={roundForm.publicLabel} />
                            </div>
                            <div className="grid gap-4 md:grid-cols-2">
                                <Input onChange={(event) => setRoundForm((current) => ({ ...current, startsAt: event.target.value }))} type="datetime-local" value={roundForm.startsAt ? roundForm.startsAt.slice(0, 16) : ''} />
                                <Input onChange={(event) => setRoundForm((current) => ({ ...current, endsAt: event.target.value }))} type="datetime-local" value={roundForm.endsAt ? roundForm.endsAt.slice(0, 16) : ''} />
                            </div>
                            <Input min="0" onChange={(event) => setRoundForm((current) => ({ ...current, standardPriceAmount: Number(event.target.value) }))} placeholder="Standard price" step="0.01" type="number" value={roundForm.standardPriceAmount} />
                            <button className="inline-flex rounded-2xl bg-[color:var(--admin-accent)] px-4 py-3 text-sm font-semibold text-white" disabled={isSaving} type="submit">
                                {roundForm.id ? 'Update round' : 'Add round'}
                            </button>
                        </form>
                        <div className="mt-5 space-y-3">
                            {record.pricingRounds.map((round) => (
                                <div className="rounded-2xl border border-[color:var(--admin-border)] bg-white px-4 py-4" key={round.id}>
                                    <div className="flex items-start justify-between gap-3">
                                        <div>
                                            <p className="text-sm font-semibold text-[color:var(--admin-ink)]">{round.label}</p>
                                            <p className="mt-1 text-sm text-[color:var(--admin-muted)]">{round.startsAt} to {round.endsAt}</p>
                                        </div>
                                        <AdminStatusBadge value={round.status} />
                                    </div>
                                    <div className="mt-3 flex flex-wrap gap-2">
                                        <button className="rounded-2xl border border-[color:var(--admin-border)] bg-white px-3 py-2 text-sm font-semibold text-[color:var(--admin-ink)]" onClick={() => setRoundForm(round)} type="button">Edit</button>
                                        {round.status === 'archived' ? (
                                            <button className="rounded-2xl border border-[color:var(--admin-border)] bg-white px-3 py-2 text-sm font-semibold text-[color:var(--admin-ink)]" onClick={() => handleRoundStatus(round.id, 'restore')} type="button">Restore</button>
                                        ) : (
                                            <button className="rounded-2xl border border-[color:var(--admin-border)] bg-white px-3 py-2 text-sm font-semibold text-[color:var(--admin-ink)]" onClick={() => handleRoundStatus(round.id, 'archive')} type="button">Archive</button>
                                        )}
                                    </div>
                                </div>
                            ))}
                        </div>
                    </AdminSectionCard>
                </div>
            </section>
        </div>
    );
}
