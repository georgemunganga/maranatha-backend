import { ArrowLeft, Archive, RotateCcw, Save } from 'lucide-react';
import { useEffect, useState } from 'react';
import { Link, useParams } from 'react-router-dom';
import { useAdminAuth } from '../auth/AdminAuthProvider';
import { AdminPageHeader } from '../components/AdminPageHeader';
import { AdminSectionCard } from '../components/AdminSectionCard';
import { AdminStatusBadge } from '../components/AdminStatusBadge';
import {
    archiveAdminCatalogProduct,
    archiveAdminCatalogVariant,
    createAdminCatalogVariant,
    extractApiErrorMessage,
    fetchAdminCatalogProduct,
    restoreAdminCatalogProduct,
    restoreAdminCatalogVariant,
    updateAdminCatalogProduct,
    updateAdminCatalogVariant,
} from '../api/adminApiClient';

function Input(props) {
    return <input className="w-full rounded-2xl border border-[color:var(--admin-border)] bg-white px-4 py-3 text-sm outline-none transition focus:border-[color:var(--admin-accent)]" {...props} />;
}

function Select(props) {
    return <select className="w-full rounded-2xl border border-[color:var(--admin-border)] bg-white px-4 py-3 text-sm outline-none transition focus:border-[color:var(--admin-accent)]" {...props} />;
}

const EMPTY_VARIANT = {
    id: null,
    code: '',
    slug: '',
    label: '',
    variantType: 'digital',
    status: 'draft',
    priceCurrency: 'USD',
    basePriceAmount: 0,
    fulfillmentMode: 'digital',
    fulfillmentDescription: '',
    sortOrder: 0,
};

export function AdminProductDetailPage() {
    const { productId } = useParams();
    const { accessToken } = useAdminAuth();
    const [product, setProduct] = useState(null);
    const [form, setForm] = useState(null);
    const [variantForm, setVariantForm] = useState(EMPTY_VARIANT);
    const [errorMessage, setErrorMessage] = useState('');
    const [isLoading, setIsLoading] = useState(true);
    const [isSaving, setIsSaving] = useState(false);

    const loadProduct = async () => {
        setIsLoading(true);
        setErrorMessage('');

        try {
            const response = await fetchAdminCatalogProduct(accessToken, productId);
            setProduct(response.product);
            setForm(response.product);
        } catch (error) {
            setErrorMessage(extractApiErrorMessage(error, 'Unable to load the product.'));
        } finally {
            setIsLoading(false);
        }
    };

    useEffect(() => {
        if (!accessToken || !productId) {
            return;
        }

        loadProduct();
    }, [accessToken, productId]);

    const handleSave = async (event) => {
        event.preventDefault();
        setIsSaving(true);
        setErrorMessage('');

        try {
            const response = await updateAdminCatalogProduct(accessToken, productId, {
                ...form,
                allowedBuyerTypes: form.allowedBuyerTypes ?? [],
            });
            setProduct(response.product);
            setForm(response.product);
        } catch (error) {
            setErrorMessage(extractApiErrorMessage(error, 'Unable to save the product.'));
        } finally {
            setIsSaving(false);
        }
    };

    const handleVariantSave = async (event) => {
        event.preventDefault();
        setIsSaving(true);
        setErrorMessage('');

        try {
            const response = variantForm.id
                ? await updateAdminCatalogVariant(accessToken, productId, variantForm.id, variantForm)
                : await createAdminCatalogVariant(accessToken, productId, variantForm);

            setProduct(response.product);
            setForm(response.product);
            setVariantForm(EMPTY_VARIANT);
        } catch (error) {
            setErrorMessage(extractApiErrorMessage(error, 'Unable to save the variant.'));
        } finally {
            setIsSaving(false);
        }
    };

    const handleProductStatus = async (mode) => {
        try {
            const response = mode === 'archive'
                ? await archiveAdminCatalogProduct(accessToken, productId)
                : await restoreAdminCatalogProduct(accessToken, productId);
            setProduct(response.product);
            setForm(response.product);
        } catch (error) {
            setErrorMessage(extractApiErrorMessage(error, 'Unable to update the product status.'));
        }
    };

    const handleVariantStatus = async (variantId, mode) => {
        try {
            const response = mode === 'archive'
                ? await archiveAdminCatalogVariant(accessToken, productId, variantId)
                : await restoreAdminCatalogVariant(accessToken, productId, variantId);
            setProduct(response.product);
            setForm(response.product);
        } catch (error) {
            setErrorMessage(extractApiErrorMessage(error, 'Unable to update the variant status.'));
        }
    };

    if (isLoading) {
        return <div className="text-sm text-[color:var(--admin-muted)]">Loading product...</div>;
    }

    if (!product || !form) {
        return <div className="text-sm text-rose-700">{errorMessage || 'Product not found.'}</div>;
    }

    return (
        <div className="min-w-0 space-y-6">
            <AdminPageHeader title="Product Detail" />

            <Link className="inline-flex items-center gap-2 text-sm font-semibold text-[color:var(--admin-accent)]" to="/admin/products">
                <ArrowLeft className="h-4 w-4" />
                Back to products
            </Link>

            {errorMessage ? (
                <div className="rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
                    {errorMessage}
                </div>
            ) : null}

            <section className="grid gap-4 xl:grid-cols-[minmax(0,1fr)_420px]">
                <AdminSectionCard eyebrow={product.slug} icon={Save} title={product.title}>
                    <form className="space-y-4" onSubmit={handleSave}>
                        <div className="flex flex-wrap items-center gap-2">
                            <AdminStatusBadge value={product.status} />
                            <span className="rounded-full bg-[color:var(--admin-surface)] px-3 py-1 text-xs font-semibold uppercase tracking-[0.18em] text-[color:var(--admin-muted)]">{product.type}</span>
                        </div>
                        <Input onChange={(event) => setForm((current) => ({ ...current, title: event.target.value }))} value={form.title || ''} />
                        <Input onChange={(event) => setForm((current) => ({ ...current, slug: event.target.value }))} value={form.slug || ''} />
                        <Input onChange={(event) => setForm((current) => ({ ...current, subtitle: event.target.value }))} placeholder="Subtitle" value={form.subtitle || ''} />
                        <textarea className="min-h-24 w-full rounded-2xl border border-[color:var(--admin-border)] bg-white px-4 py-3 text-sm outline-none transition focus:border-[color:var(--admin-accent)]" onChange={(event) => setForm((current) => ({ ...current, summary: event.target.value }))} placeholder="Summary" value={form.summary || ''} />
                        <textarea className="min-h-32 w-full rounded-2xl border border-[color:var(--admin-border)] bg-white px-4 py-3 text-sm outline-none transition focus:border-[color:var(--admin-accent)]" onChange={(event) => setForm((current) => ({ ...current, description: event.target.value }))} placeholder="Description" value={form.description || ''} />
                        <div className="grid gap-4 md:grid-cols-2">
                            <Select onChange={(event) => setForm((current) => ({ ...current, status: event.target.value }))} value={form.status || 'draft'}>
                                <option value="draft">Draft</option>
                                <option value="active">Active</option>
                                <option value="archived">Archived</option>
                            </Select>
                            <Input min="0" onChange={(event) => setForm((current) => ({ ...current, sortOrder: Number(event.target.value) }))} type="number" value={form.sortOrder ?? 0} />
                        </div>
                        <div className="flex flex-wrap gap-2">
                            <button className="inline-flex items-center gap-2 rounded-2xl bg-[color:var(--admin-accent)] px-4 py-3 text-sm font-semibold text-white transition hover:bg-[color:var(--admin-accent-strong)]" disabled={isSaving} type="submit">
                                <Save className="h-4 w-4" />
                                Save product
                            </button>
                            {product.status === 'archived' ? (
                                <button className="inline-flex items-center gap-2 rounded-2xl border border-[color:var(--admin-border)] bg-white px-4 py-3 text-sm font-semibold text-[color:var(--admin-ink)]" onClick={() => handleProductStatus('restore')} type="button">
                                    <RotateCcw className="h-4 w-4" />
                                    Restore
                                </button>
                            ) : (
                                <button className="inline-flex items-center gap-2 rounded-2xl border border-[color:var(--admin-border)] bg-white px-4 py-3 text-sm font-semibold text-[color:var(--admin-ink)]" onClick={() => handleProductStatus('archive')} type="button">
                                    <Archive className="h-4 w-4" />
                                    Archive
                                </button>
                            )}
                        </div>
                    </form>
                </AdminSectionCard>

                <AdminSectionCard eyebrow="Variants" icon={Save} title="Variant Configuration">
                    <form className="space-y-4" onSubmit={handleVariantSave}>
                        <Input onChange={(event) => setVariantForm((current) => ({ ...current, label: event.target.value }))} placeholder="Variant label" value={variantForm.label} />
                        <div className="grid gap-4 md:grid-cols-2">
                            <Input onChange={(event) => setVariantForm((current) => ({ ...current, code: event.target.value }))} placeholder="Code" value={variantForm.code} />
                            <Input onChange={(event) => setVariantForm((current) => ({ ...current, slug: event.target.value }))} placeholder="Slug" value={variantForm.slug} />
                        </div>
                        <div className="grid gap-4 md:grid-cols-2">
                            <Input onChange={(event) => setVariantForm((current) => ({ ...current, variantType: event.target.value }))} placeholder="Variant type" value={variantForm.variantType} />
                            <Select onChange={(event) => setVariantForm((current) => ({ ...current, status: event.target.value }))} value={variantForm.status}>
                                <option value="draft">Draft</option>
                                <option value="active">Active</option>
                                <option value="archived">Archived</option>
                            </Select>
                        </div>
                        <div className="grid gap-4 md:grid-cols-2">
                            <Input min="0" onChange={(event) => setVariantForm((current) => ({ ...current, basePriceAmount: Number(event.target.value) }))} placeholder="Base price" step="0.01" type="number" value={variantForm.basePriceAmount} />
                            <Input onChange={(event) => setVariantForm((current) => ({ ...current, fulfillmentMode: event.target.value }))} placeholder="Fulfillment mode" value={variantForm.fulfillmentMode || ''} />
                        </div>
                        <textarea className="min-h-24 w-full rounded-2xl border border-[color:var(--admin-border)] bg-white px-4 py-3 text-sm outline-none transition focus:border-[color:var(--admin-accent)]" onChange={(event) => setVariantForm((current) => ({ ...current, fulfillmentDescription: event.target.value }))} placeholder="Fulfillment description" value={variantForm.fulfillmentDescription || ''} />
                        <div className="flex gap-2">
                            <button className="inline-flex items-center rounded-2xl bg-[color:var(--admin-accent)] px-4 py-3 text-sm font-semibold text-white" disabled={isSaving} type="submit">
                                {variantForm.id ? 'Update variant' : 'Add variant'}
                            </button>
                            {variantForm.id ? (
                                <button className="inline-flex items-center rounded-2xl border border-[color:var(--admin-border)] bg-white px-4 py-3 text-sm font-semibold text-[color:var(--admin-ink)]" onClick={() => setVariantForm(EMPTY_VARIANT)} type="button">
                                    Cancel edit
                                </button>
                            ) : null}
                        </div>
                    </form>

                    <div className="mt-5 space-y-3">
                        {product.variants.map((variant) => (
                            <div className="rounded-2xl border border-[color:var(--admin-border)] bg-white px-4 py-4" key={variant.id}>
                                <div className="flex flex-wrap items-center justify-between gap-3">
                                    <div>
                                        <p className="text-sm font-semibold text-[color:var(--admin-ink)]">{variant.label}</p>
                                        <p className="mt-1 text-sm text-[color:var(--admin-muted)]">{variant.code} | {variant.slug}</p>
                                    </div>
                                    <AdminStatusBadge value={variant.status} />
                                </div>
                                <p className="mt-2 text-sm text-[color:var(--admin-muted)]">{variant.priceCurrency} {variant.basePriceAmount}</p>
                                <div className="mt-3 flex flex-wrap gap-2">
                                    <button className="rounded-2xl border border-[color:var(--admin-border)] bg-white px-3 py-2 text-sm font-semibold text-[color:var(--admin-ink)]" onClick={() => setVariantForm(variant)} type="button">Edit</button>
                                    {variant.status === 'archived' ? (
                                        <button className="rounded-2xl border border-[color:var(--admin-border)] bg-white px-3 py-2 text-sm font-semibold text-[color:var(--admin-ink)]" onClick={() => handleVariantStatus(variant.id, 'restore')} type="button">Restore</button>
                                    ) : (
                                        <button className="rounded-2xl border border-[color:var(--admin-border)] bg-white px-3 py-2 text-sm font-semibold text-[color:var(--admin-ink)]" onClick={() => handleVariantStatus(variant.id, 'archive')} type="button">Archive</button>
                                    )}
                                </div>
                            </div>
                        ))}
                    </div>
                </AdminSectionCard>
            </section>
        </div>
    );
}
