import { CopyText } from '@/components/copy-text';
import { Head } from '@inertiajs/react';
import { Pencil } from 'lucide-react';
import { OperatorIcon } from '@/components/operator/icons';
import { useTab } from '@/components/operator/tabs';
import { RichText } from '@/components/rich-editor';
import { Button } from '@/components/ui/button';
import { t } from '@/lib/i18n';

type Props = {
    item: {
        id: number;
        number: string;
        title: string;
        description: string | null;
        content: string | null;
        created_at: string;
        updated_at: string;
        created_by: string | null;
        updated_by: string | null;
    };
    canEdit: boolean;
};

/** Nieuwsbericht lezen, alleen titel en inhoud. */
export default function NewsView({ item, canEdit }: Props) {
    useTab({
        title: item.title,
        subtitle: t(':number News item', { number: item.number }),
        icon: 'knowledge',
    });

    return (
        <>
            <Head title={item.title} />
            <div className="flex min-h-full flex-col">
                <div className="flex items-center gap-3 px-6 pt-4">
                    <OperatorIcon
                        name="knowledge"
                        className="size-8 text-primary"
                    />
                    <h1 className="text-xl">
                        <CopyText
                            text={item.number}
                            title={t('Click to copy the number')}
                            className="mr-3 text-gray-600 tabular-nums dark:text-slate-300"
                        />
                        <span className="font-bold">{item.title}</span>
                    </h1>
                    {canEdit && (
                        <Button
                            variant="outline"
                            className="ml-auto"
                            onClick={() =>
                                window.dispatchEvent(
                                    new CustomEvent('tf:open', {
                                        detail: `/kennis/${item.id}`,
                                    }),
                                )
                            }
                        >
                            <Pencil /> {t('Edit')}
                        </Button>
                    )}
                </div>
                <div className="max-w-4xl flex-1 space-y-4 px-6 py-5">
                    {item.description && (
                        <RichText
                            html={item.description}
                            className="tf-article text-[14px] text-gray-700 dark:text-slate-300"
                        />
                    )}
                    {item.content && (
                        <RichText
                            html={item.content}
                            className="tf-article text-[14px]"
                        />
                    )}
                </div>
                <footer className="border-t border-gray-200 px-6 py-2 text-center text-xs text-gray-500 dark:border-slate-800">
                    {t('Created on :date (:name)', {
                        date: item.created_at,
                        name: item.created_by,
                    })}{' '}
                    |{' '}
                    {t('Modified on :date (:name)', {
                        date: item.updated_at,
                        name: item.updated_by,
                    })}
                </footer>
            </div>
        </>
    );
}
