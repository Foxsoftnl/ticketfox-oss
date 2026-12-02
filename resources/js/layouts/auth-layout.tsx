import LoginShell from '@/layouts/auth/login-shell';

/** Alle inlogschermen (wachtwoord vergeten, tweestapsverificatie, …) in de opmaak van het inlogscherm. */
export default function AuthLayout({
    title = '',
    description = '',
    children,
}: {
    title?: string;
    description?: string;
    children: React.ReactNode;
}) {
    return (
        <LoginShell>
            {(title || description) && (
                <div className="mb-7">
                    {title && (
                        <h1 className="text-2xl font-bold tracking-tight">
                            {title}
                        </h1>
                    )}
                    {description && (
                        <p className="mt-1.5 text-[14px] text-muted-foreground">
                            {description}
                        </p>
                    )}
                </div>
            )}
            {children}
        </LoginShell>
    );
}
