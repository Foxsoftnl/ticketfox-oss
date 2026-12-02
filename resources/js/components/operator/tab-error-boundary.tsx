import { AlertTriangle, RotateCcw } from 'lucide-react';
import { Component } from 'react';
import type { ReactNode } from 'react';
import { Button } from '@/components/ui/button';

import { t } from '@/lib/i18n';
/** Vangnet per tabblad: een fout in één kaart maakt niet de hele werkruimte wit. */
export class TabErrorBoundary extends Component<
    { children: ReactNode },
    { error: Error | null }
> {
    state = { error: null as Error | null };

    static getDerivedStateFromError(error: Error) {
        return { error };
    }

    componentDidCatch(error: Error) {
        console.error('[TicketFox] fout in tabblad', error);
    }

    render() {
        if (!this.state.error) return this.props.children;
        return (
            <div className="flex h-full items-center justify-center p-10">
                <div className="max-w-md rounded-md border border-gray-300 bg-white p-6 text-center dark:border-slate-700 dark:bg-slate-900">
                    <AlertTriangle className="mx-auto mb-2 size-8 text-amber-500" />
                    <h2 className="mb-1 font-bold">
                        {t('This tab could not be displayed')}
                    </h2>
                    <p className="mb-4 text-[13px] text-gray-600 dark:text-slate-400">
                        {t('Something went wrong. Your other tabs keep working as normal.')}
                    </p>
                    <p className="mb-4 rounded bg-gray-100 px-2 py-1 font-mono text-[11px] text-gray-600 dark:bg-slate-800 dark:text-slate-400">
                        {this.state.error.message}
                    </p>
                    <Button onClick={() => window.location.reload()}>
                        <RotateCcw /> {t('Reload page')}
                    </Button>
                </div>
            </div>
        );
    }
}
