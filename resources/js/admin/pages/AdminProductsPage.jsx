import { Grid3X3, List, PackagePlus, Search } from 'lucide-react';
import { useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import { useAdminAuth } from '../auth/AdminAuthProvider';
import { AdminEmptyState } from '../components/AdminEmptyState';
import { AdminPageHeader } from '../components/AdminPageHeader';
import { AdminSectionCard } from '../components/AdminSectionCard';
import { AdminStatusBadge } from '../components/AdminStatusBadge';
import { createAdminCatalogProduct, extractApiErrorMessage, fetchAdminCatalogProducts } from '../api/adminApiClient';

function Input(props) {
    const { className = '', ...rest } = props;

    return <input className={`w-full rounded-2xl border border-[color:var(--admin-border)] bg-white px-4 py-3 text-sm outline-none transition focus:border-[color:var(--admin-accent)] ${className}`.trim()} {...rest} />;
}

function Select(props) {
    return <select className="w-full rounded-2xl border border-[color:var(--admin-border)] bg-white px-4 py-3 text-sm outline-none transition focus:border-[color:var(--admin-accent)]" {...props} />;
}

const EMPTY_PRODUCT = {
    type: 'book',
    slug: '',
    title: '',
    subtitle: '',
    summary: '',
    description: '',
    status: 'draft',
    allowedBuyerTypes: ['individual'],
    sortOrder: 0,
};

export function AdminProductsPage() {
    const { accessToken } = useAdminAuth();
    const [items, setItems] = useState([]);
    const [isLoading, setIsLoading] = useState(true);
    const [errorMessage, setErrorMessage] = useState('');
    const [search, setSearch] = useState('');
    const [status, setStatus] = useState('all');
    const [viewMode, setViewMode] = useState('grid');
    const [draft, setDraft] = useState(EMPTY_PRODUCT);
    const [isSaving, setIsSaving] = useState(false);

    const loadProducts = async () => {
        if (!accessToken) {
            return;
        }

        setIsLoading(true);
        setErrorMessage('');

        try {
            const response = await fetchAdminCatalogProducts(accessToken, {
                search,
                status,
                type: 'book',
                perPage: 100,
            });

            setItems(response.data ?? []);
        } catch (error) {
            setErrorMessage(extractApiErrorMessage(error, 'Unable to load products right now.'));
        } finally {
            setIsLoading(false);
        }
    };

    useEffect(() => {
        loadProducts();
    }, [accessToken, search, status]);

    const handleCreate = async (event) => {
        event.preventDefault();
        setIsSaving(true);
        setErrorMessage('');

        try {
            await createAdminCatalogProduct(accessToken, draft);
            setDraft(EMPTY_PRODUCT);
            await loadProducts();
        } catch (error) {
            setErrorMessage(extractApiErrorMessage(error, 'Unable to create the product.'));
        } finally {
            setIsSaving(false);
        }
    };

    return (
        <div className="min-w-0 space-y-6">
            <AdminPageHeader title="Products" />

            {errorMessage ? (
                <div className="rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
                    {errorMessage}
                </div>
            ) : null}

            <section className="grid gap-4 xl:grid-cols-[minmax(0,1fr)_380px]">
                <AdminSectionCard eyebrow="Catalog" icon={PackagePlus} title="Product Library">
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
                        </Select>
                        <div className="flex gap-2">
                            <button className={['inline-flex h-12 w-12 items-center justify-center rounded-2xl border', viewMode === 'grid' ? 'border-[color:var(--admin-accent)] bg-[color:var(--admin-accent-soft)] text-[color:var(--admin-accent)]' : 'border-[color:var(--admin-border)] bg-white text-[color:var(--admin-muted)]'].join(' ')} onClick={() => setViewMode('grid')} type="button">
                                <Grid3X3 className="h-4.5 w-4.5" />
                            </button>
                            <button className={['inline-flex h-12 w-12 items-center justify-center rounded-2xl border', viewMode === 'list' ? 'border-[color:var(--admin-accent)] bg-[color:var(--admin-accent-soft)] text-[color:var(--admin-accent)]' : 'border-[color:var(--admin-border)] bg-white text-[color:var(--admin-muted)]'].join(' ')} onClick={() => setViewMode('list')} type="button">
                                <List className="h-4.5 w-4.5" />
                            </button>
                        </div>
                    </div>

                    {isLoading ? (
                        <p className="mt-5 text-sm text-[color:var(--admin-muted)]">Loading products...</p>
                    ) : items.length === 0 ? (
                        <div className="mt-5">
                            <AdminEmptyState title="No products found" description="Create your first catalog product to start managing books and other sellable items." />
                        </div>
                    ) : (
                        <div className={viewMode === 'grid' ? 'mt-5 grid gap-4 md:grid-cols-2' : 'mt-5 space-y-3'}>
                            {items.map((product) => (
                                <Link
                                    className="block rounded-[1.5rem] border border-[color:var(--admin-border)] bg-white px-5 py-5 transition hover:border-[color:var(--admin-accent)] hover:shadow-sm"
                                    key={product.id}
                                    to={`/admin/products/${product.id}`}
                                >
                                    <div className="flex items-start justify-between gap-3">
                                        <div className="min-w-0">
                                            <p className="truncate text-lg font-semibold text-[color:var(--admin-ink)]">{product.title}</p>
                                            <p className="mt-1 text-sm text-[color:var(--admin-muted)]">{product.slug}</p>
                                        </div>
                                        <AdminStatusBadge value={product.status} />
                                    </div>
                                    <p className="mt-3 text-sm leading-6 text-[color:var(--admin-muted)]">{product.summary || 'No summary provided yet.'}</p>
                                    <div className="mt-4 flex flex-wrap gap-2">
                                        <span className="rounded-full bg-[color:var(--admin-surface)] px-3 py-1 text-xs font-semibold uppercase tracking-[0.18em] text-[color:var(--admin-muted)]">{product.type}</span>
                                        <span className="rounded-full bg-[color:var(--admin-surface)] px-3 py-1 text-xs font-semibold text-[color:var(--admin-ink)]">{product.variantCount} variants</span>
                                    </div>
                                </Link>
                            ))}
                        </div>
                    )}
                </AdminSectionCard>

                <AdminSectionCard eyebrow="Create" icon={PackagePlus} title="New Product">
                    <form className="space-y-4" onSubmit={handleCreate}>
                        <Input onChange={(event) => setDraft((current) => ({ ...current, title: event.target.value }))} placeholder="Product title" required value={draft.title} />
                        <Input onChange={(event) => setDraft((current) => ({ ...current, slug: event.target.value }))} placeholder="product-slug" required value={draft.slug} />
                        <Select onChange={(event) => setDraft((current) => ({ ...current, status: event.target.value }))} value={draft.status}>
                            <option value="draft">Draft</option>
                            <option value="active">Active</option>
                            <option value="archived">Archived</option>
                        </Select>
                        <textarea className="min-h-28 w-full rounded-2xl border border-[color:var(--admin-border)] bg-white px-4 py-3 text-sm outline-none transition focus:border-[color:var(--admin-accent)]" onChange={(event) => setDraft((current) => ({ ...current, summary: event.target.value }))} placeholder="Short summary" value={draft.summary} />
                        <button className="inline-flex w-full items-center justify-center rounded-2xl bg-[color:var(--admin-accent)] px-4 py-3 text-sm font-semibold text-white transition hover:bg-[color:var(--admin-accent-strong)] disabled:opacity-70" disabled={isSaving} type="submit">
                            {isSaving ? 'Creating...' : 'Create product'}
                        </button>
                    </form>
                </AdminSectionCard>
            </section>
        </div>
    );
}
