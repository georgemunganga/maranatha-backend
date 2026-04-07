import { Clock3, KeyRound, ShieldCheck, UserCircle2 } from 'lucide-react';
import { useEffect, useState } from 'react';
import { useAdminAuth } from '../auth/AdminAuthProvider';
import {
    extractApiErrorMessage,
    fetchAdminBusinessSettings,
    updateAdminBusinessSettings,
} from '../api/adminApiClient';
import { AdminPageHeader } from '../components/AdminPageHeader';
import { AdminSectionCard } from '../components/AdminSectionCard';

function Field({ children, label }) {
    return (
        <label className="block">
            <span className="mb-2 block text-xs font-semibold uppercase tracking-[0.2em] text-[color:var(--admin-muted)]">
                {label}
            </span>
            {children}
        </label>
    );
}

function Input(props) {
    return (
        <input
            className="w-full rounded-2xl border border-[color:var(--admin-border)] bg-white px-4 py-3 text-sm outline-none transition focus:border-[color:var(--admin-accent)]"
            {...props}
        />
    );
}

export function AdminSettingsPage() {
    const { accessToken, changePassword, isChangingPassword, user } = useAdminAuth();
    const [passwordForm, setPasswordForm] = useState({
        currentPassword: '',
        nextPassword: '',
        confirmPassword: '',
    });
    const [businessForm, setBusinessForm] = useState({
        buyerTypes: 'individual, corporate, wholesale',
        siteCurrency: 'ZMW',
        usdToSiteRate: '28',
        walkInEmailDomain: 'walkin.mgi.local',
        sellerDepositPhone: '+260972931526',
    });
    const [feedback, setFeedback] = useState(null);
    const [businessFeedback, setBusinessFeedback] = useState(null);
    const [isLoadingBusinessSettings, setIsLoadingBusinessSettings] = useState(true);
    const [isSavingBusinessSettings, setIsSavingBusinessSettings] = useState(false);

    useEffect(() => {
        let cancelled = false;

        fetchAdminBusinessSettings(accessToken)
            .then((response) => {
                if (cancelled) {
                    return;
                }

                const settings = response.settings ?? {};

                setBusinessForm({
                    buyerTypes: Array.isArray(settings.buyerTypes) ? settings.buyerTypes.join(', ') : '',
                    siteCurrency: settings.siteCurrency ?? 'ZMW',
                    usdToSiteRate: String(settings.usdToSiteRate ?? '28'),
                    walkInEmailDomain: settings.walkInEmailDomain ?? 'walkin.mgi.local',
                    sellerDepositPhone: settings.sellerDepositPhone ?? '+260972931526',
                });
            })
            .catch((error) => {
                if (!cancelled) {
                    setBusinessFeedback({
                        tone: 'error',
                        message: extractApiErrorMessage(error, 'Unable to load business settings.'),
                    });
                }
            })
            .finally(() => {
                if (!cancelled) {
                    setIsLoadingBusinessSettings(false);
                }
            });

        return () => {
            cancelled = true;
        };
    }, [accessToken]);

    const handlePasswordSave = async (event) => {
        event.preventDefault();
        setFeedback(null);

        if (!passwordForm.nextPassword || passwordForm.nextPassword !== passwordForm.confirmPassword) {
            setFeedback({
                tone: 'error',
                message: 'Password confirmation does not match.',
            });
            return;
        }

        try {
            const response = await changePassword({
                currentPassword: passwordForm.currentPassword,
                newPassword: passwordForm.nextPassword,
                newPasswordConfirmation: passwordForm.confirmPassword,
            });

            setFeedback({
                tone: 'success',
                message: response.message,
            });
            setPasswordForm({
                currentPassword: '',
                nextPassword: '',
                confirmPassword: '',
            });
        } catch (error) {
            setFeedback({
                tone: 'error',
                message: error.message,
            });
        }
    };

    const handleBusinessSave = async (event) => {
        event.preventDefault();
        setBusinessFeedback(null);
        setIsSavingBusinessSettings(true);

        try {
            const response = await updateAdminBusinessSettings(accessToken, {
                buyerTypes: businessForm.buyerTypes
                    .split(',')
                    .map((value) => value.trim().toLowerCase())
                    .filter(Boolean),
                siteCurrency: businessForm.siteCurrency.trim().toUpperCase(),
                usdToSiteRate: Number(businessForm.usdToSiteRate),
                walkInEmailDomain: businessForm.walkInEmailDomain.trim().toLowerCase(),
                sellerDepositPhone: businessForm.sellerDepositPhone.trim(),
            });

            const settings = response.settings ?? {};

            setBusinessForm({
                buyerTypes: Array.isArray(settings.buyerTypes) ? settings.buyerTypes.join(', ') : '',
                siteCurrency: settings.siteCurrency ?? 'ZMW',
                usdToSiteRate: String(settings.usdToSiteRate ?? '28'),
                walkInEmailDomain: settings.walkInEmailDomain ?? 'walkin.mgi.local',
                sellerDepositPhone: settings.sellerDepositPhone ?? '+260972931526',
            });
            setBusinessFeedback({
                tone: 'success',
                message: response.message ?? 'Business settings updated.',
            });
        } catch (error) {
            setBusinessFeedback({
                tone: 'error',
                message: extractApiErrorMessage(error, 'Unable to update business settings.'),
            });
        } finally {
            setIsSavingBusinessSettings(false);
        }
    };

    const formattedLastLogin = user?.lastLoginAt
        ? new Intl.DateTimeFormat('en-ZA', {
              dateStyle: 'medium',
              timeStyle: 'short',
          }).format(new Date(user.lastLoginAt))
        : 'No login recorded yet';

    return (
        <div className="min-w-0 space-y-6">
            <AdminPageHeader title="Settings" />

            {feedback?.message ? (
                <div
                    className={`rounded-2xl px-4 py-3 text-sm ${
                        feedback.tone === 'error'
                            ? 'border border-rose-200 bg-rose-50 text-rose-700'
                            : 'border border-[color:var(--admin-border)] bg-[color:var(--admin-accent-soft)] text-[color:var(--admin-accent)]'
                    }`}
                >
                    {feedback.message}
                </div>
            ) : null}

            <section className="grid min-w-0 gap-4 xl:grid-cols-[minmax(0,1fr)_420px]">
                <AdminSectionCard eyebrow="Profile" title="Admin identity">
                    <div className="space-y-4">
                        <div className="grid gap-3 md:grid-cols-3">
                            <div className="rounded-2xl bg-stone-50 px-4 py-4">
                                <div className="flex items-center gap-3">
                                    <span className="flex h-10 w-10 items-center justify-center rounded-2xl bg-[color:var(--admin-accent-soft)] text-[color:var(--admin-accent)]">
                                        <UserCircle2 className="h-5 w-5" />
                                    </span>
                                    <div>
                                        <p className="text-sm font-semibold text-[color:var(--admin-ink)]">Session user</p>
                                        <p className="text-sm text-[color:var(--admin-muted)]">{user?.email ?? 'Unavailable'}</p>
                                    </div>
                                </div>
                            </div>
                            <div className="rounded-2xl bg-stone-50 px-4 py-4">
                                <div className="flex items-center gap-3">
                                    <span className="flex h-10 w-10 items-center justify-center rounded-2xl bg-[color:var(--admin-accent-soft)] text-[color:var(--admin-accent)]">
                                        <ShieldCheck className="h-5 w-5" />
                                    </span>
                                    <div>
                                        <p className="text-sm font-semibold text-[color:var(--admin-ink)]">Role</p>
                                        <p className="text-sm capitalize text-[color:var(--admin-muted)]">{user?.role ?? 'Admin'}</p>
                                    </div>
                                </div>
                            </div>
                            <div className="rounded-2xl bg-stone-50 px-4 py-4">
                                <div className="flex items-center gap-3">
                                    <span className="flex h-10 w-10 items-center justify-center rounded-2xl bg-[color:var(--admin-accent-soft)] text-[color:var(--admin-accent)]">
                                        <Clock3 className="h-5 w-5" />
                                    </span>
                                    <div>
                                        <p className="text-sm font-semibold text-[color:var(--admin-ink)]">Last login</p>
                                        <p className="text-sm text-[color:var(--admin-muted)]">{formattedLastLogin}</p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div className="grid gap-4 md:grid-cols-2">
                            <Field label="Name">
                                <Input disabled type="text" value={user?.name ?? ''} />
                            </Field>
                            <Field label="Email">
                                <Input disabled type="email" value={user?.email ?? ''} />
                            </Field>
                        </div>

                        <div className="grid gap-4 md:grid-cols-2">
                            <Field label="Role">
                                <Input disabled type="text" value={user?.role ?? 'admin'} />
                            </Field>
                            <Field label="Last login">
                                <Input disabled type="text" value={formattedLastLogin} />
                            </Field>
                        </div>

                        <div className="rounded-2xl border border-[color:var(--admin-border)] bg-stone-50 px-4 py-3 text-sm text-[color:var(--admin-muted)]">
                            Profile details are read-only.
                        </div>
                    </div>
                </AdminSectionCard>

                <AdminSectionCard eyebrow="Security" title="Change password">
                    <form className="space-y-4" onSubmit={handlePasswordSave}>
                        <Field label="Current password">
                            <Input
                                onChange={(event) =>
                                    setPasswordForm((current) => ({ ...current, currentPassword: event.target.value }))
                                }
                                type="password"
                                value={passwordForm.currentPassword}
                            />
                        </Field>
                        <Field label="New password">
                            <Input
                                onChange={(event) =>
                                    setPasswordForm((current) => ({ ...current, nextPassword: event.target.value }))
                                }
                                type="password"
                                value={passwordForm.nextPassword}
                            />
                        </Field>
                        <Field label="Confirm password">
                            <Input
                                onChange={(event) =>
                                    setPasswordForm((current) => ({ ...current, confirmPassword: event.target.value }))
                                }
                                type="password"
                                value={passwordForm.confirmPassword}
                            />
                        </Field>
                        <button
                            className="inline-flex w-full items-center justify-center gap-2 rounded-2xl bg-[color:var(--admin-accent)] px-4 py-3 text-sm font-semibold text-white transition hover:bg-[color:var(--admin-accent-strong)] disabled:cursor-not-allowed disabled:opacity-70"
                            disabled={isChangingPassword}
                            type="submit"
                        >
                            <KeyRound className="h-4 w-4" />
                            <span>{isChangingPassword ? 'Updating password...' : 'Update password'}</span>
                        </button>
                    </form>
                </AdminSectionCard>
            </section>

            <AdminSectionCard eyebrow="Business" title="Operational settings">
                {businessFeedback?.message ? (
                    <div
                        className={`mb-4 rounded-2xl px-4 py-3 text-sm ${
                            businessFeedback.tone === 'error'
                                ? 'border border-rose-200 bg-rose-50 text-rose-700'
                                : 'border border-[color:var(--admin-border)] bg-[color:var(--admin-accent-soft)] text-[color:var(--admin-accent)]'
                        }`}
                    >
                        {businessFeedback.message}
                    </div>
                ) : null}

                <form className="space-y-4" onSubmit={handleBusinessSave}>
                    <div className="grid gap-4 md:grid-cols-2">
                        <Field label="Buyer types">
                            <Input
                                disabled={isLoadingBusinessSettings || isSavingBusinessSettings}
                                onChange={(event) =>
                                    setBusinessForm((current) => ({ ...current, buyerTypes: event.target.value }))
                                }
                                placeholder="individual, corporate, wholesale"
                                type="text"
                                value={businessForm.buyerTypes}
                            />
                        </Field>
                        <Field label="Site currency">
                            <Input
                                disabled={isLoadingBusinessSettings || isSavingBusinessSettings}
                                maxLength={3}
                                onChange={(event) =>
                                    setBusinessForm((current) => ({ ...current, siteCurrency: event.target.value }))
                                }
                                type="text"
                                value={businessForm.siteCurrency}
                            />
                        </Field>
                    </div>

                    <div className="grid gap-4 md:grid-cols-2">
                        <Field label="USD to site rate">
                            <Input
                                disabled={isLoadingBusinessSettings || isSavingBusinessSettings}
                                min="0.0001"
                                onChange={(event) =>
                                    setBusinessForm((current) => ({ ...current, usdToSiteRate: event.target.value }))
                                }
                                step="0.0001"
                                type="number"
                                value={businessForm.usdToSiteRate}
                            />
                        </Field>
                        <Field label="Seller deposit phone">
                            <Input
                                disabled={isLoadingBusinessSettings || isSavingBusinessSettings}
                                onChange={(event) =>
                                    setBusinessForm((current) => ({ ...current, sellerDepositPhone: event.target.value }))
                                }
                                type="text"
                                value={businessForm.sellerDepositPhone}
                            />
                        </Field>
                    </div>

                    <Field label="Walk-in email domain">
                        <Input
                            disabled={isLoadingBusinessSettings || isSavingBusinessSettings}
                            onChange={(event) =>
                                setBusinessForm((current) => ({ ...current, walkInEmailDomain: event.target.value }))
                            }
                            type="text"
                            value={businessForm.walkInEmailDomain}
                        />
                    </Field>

                    <div className="rounded-2xl border border-[color:var(--admin-border)] bg-stone-50 px-4 py-3 text-sm text-[color:var(--admin-muted)]">
                        These settings now drive checkout validation, catalog pricing conversions, walk-in/manual sale emails, and seller deposit instructions.
                    </div>

                    <button
                        className="inline-flex items-center justify-center rounded-2xl bg-[color:var(--admin-accent)] px-4 py-3 text-sm font-semibold text-white transition hover:bg-[color:var(--admin-accent-strong)] disabled:cursor-not-allowed disabled:opacity-70"
                        disabled={isLoadingBusinessSettings || isSavingBusinessSettings}
                        type="submit"
                    >
                        {isSavingBusinessSettings ? 'Saving settings...' : 'Save business settings'}
                    </button>
                </form>
            </AdminSectionCard>
        </div>
    );
}
