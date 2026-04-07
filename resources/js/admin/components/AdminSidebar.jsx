import { ArrowRight } from 'lucide-react';
import { NavLink } from 'react-router-dom';
import { adminSections } from '../config/navigation';

function getNavLinkClass(isActive) {
    return [
        'group flex items-start gap-3 rounded-[1.35rem] border px-4 py-3 transition',
        isActive
            ? 'border-[color:var(--admin-accent)] bg-[color:var(--admin-surface-strong)] shadow-sm'
            : 'border-transparent text-[color:var(--admin-muted)] hover:border-[color:var(--admin-border)] hover:bg-white/70',
    ].join(' ');
}

export function AdminSidebar() {
    return (
        <aside className="hidden border-r border-[color:var(--admin-border)] bg-[color:var(--admin-surface)] px-4 py-5 md:flex md:flex-col">
            <div className="inline-flex w-fit items-center rounded-full border border-[color:var(--admin-border)] bg-white px-3 py-2 shadow-sm">
                <img alt="MGI" className="h-8 w-auto" src="/mgi-logo.svg" />
            </div>
            <div className="rounded-[1.9rem] bg-[linear-gradient(145deg,var(--admin-accent)_0%,var(--admin-accent-strong)_68%,var(--admin-secondary)_100%)] px-5 py-5 text-[color:var(--admin-surface-strong)] shadow-[0_24px_48px_rgba(24,0,173,0.28)]">
                <div className="mt-5 flex items-start gap-3">
                    <div className="flex h-12 w-12 items-center justify-center overflow-hidden rounded-[1.2rem] bg-white/14 ring-1 ring-white/18">
                        <img alt="MGI" className="h-8 w-auto" src="/mgi-logo.svg" />
                    </div>
                    <div>
                        <p className="text-[0.68rem] font-semibold uppercase tracking-[0.28em] text-white/72">
                            Operations
                        </p>
                        <h2 className="mt-2 text-2xl font-semibold">MGI Admin</h2>
                    </div>
                </div>
            </div>

            <nav className="mt-6 flex-1 space-y-2">
                {adminSections.map((section) => {
                    const Icon = section.icon;

                    return (
                        <NavLink key={section.key} className={({ isActive }) => getNavLinkClass(isActive)} to={section.href}>
                            {({ isActive }) => (
                                <>
                                    <div
                                        className={[
                                            'flex h-11 w-11 shrink-0 items-center justify-center rounded-[1rem] border transition',
                                            isActive
                                                ? 'border-[color:var(--admin-accent)] bg-[color:var(--admin-accent-soft)] text-[color:var(--admin-accent)]'
                                                : 'border-[color:var(--admin-border)] bg-white text-[color:var(--admin-muted)]',
                                        ].join(' ')}
                                    >
                                        <Icon className="h-5 w-5" />
                                    </div>
                                    <div className="min-w-0 flex-1">
                                        <div className="flex items-center justify-between gap-3">
                                            <span
                                                className={[
                                                    'text-sm font-semibold',
                                                    isActive ? 'text-[color:var(--admin-ink)]' : 'text-[color:var(--admin-muted)]',
                                                ].join(' ')}
                                            >
                                                {section.label}
                                            </span>
                                            <ArrowRight
                                                className={[
                                                    'h-4 w-4 transition',
                                                    isActive
                                                        ? 'translate-x-0 text-[color:var(--admin-accent)]'
                                                        : '-translate-x-1 text-[color:var(--admin-border)] group-hover:translate-x-0 group-hover:text-[color:var(--admin-muted)]',
                                                ].join(' ')}
                                            />
                                        </div>
                                    </div>
                                </>
                            )}
                        </NavLink>
                    );
                })}
            </nav>
        </aside>
    );
}
