import {
    BookOpen,
    Building2,
    CalendarDays,
    CircleHelp,
    Database,
    FileText,
    Folder,
    Info,
    Link2,
    MessageSquareText,
    Globe,
    KeyRound,
    Laptop,
    Mail,
    Monitor,
    Package,
    Phone,
    Plus,
    Printer,
    ShieldCheck,
    ShoppingCart,
    Ticket,
    TriangleAlert,
    UserPlus,
    Wifi,
    Wrench,
} from 'lucide-react';
import type { ComponentType } from 'react';

/** Pictogrammen voor diensten in de selfserviceportal (zelfde namen als PortalService::ICONS). */
export const portalIcons: Record<
    string,
    ComponentType<{ className?: string }>
> = {
    ticket: Ticket,
    alert: TriangleAlert,
    laptop: Laptop,
    monitor: Monitor,
    printer: Printer,
    phone: Phone,
    key: KeyRound,
    'user-plus': UserPlus,
    shield: ShieldCheck,
    wifi: Wifi,
    mail: Mail,
    cart: ShoppingCart,
    package: Package,
    wrench: Wrench,
    globe: Globe,
    database: Database,
    file: FileText,
    calendar: CalendarDays,
    building: Building2,
    help: CircleHelp,
    // Ingebouwde en structuurtegels (SSP-designer)
    plus: Plus,
    messages: MessageSquareText,
    book: BookOpen,
    folder: Folder,
    link: Link2,
    info: Info,
};

export function PortalIcon({
    name,
    className,
}: {
    name: string | null | undefined;
    className?: string;
}) {
    const I = portalIcons[name ?? ''] ?? Ticket;
    return <I className={className} />;
}
