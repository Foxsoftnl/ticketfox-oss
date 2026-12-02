import { createContext, useContext, useState } from 'react';
import type { ReactNode } from 'react';

/**
 * Laag voor vensters binnen één tabblad: een venster legt zich alleen over dat tabblad, de zijbalk en tabbladenbalk
 * blijven bruikbaar, en bij wisselen van tab blijft het venster in die tab staan tot je terugkomt.
 */
export const TabModalContext = createContext<{
    root: HTMLElement | null;
    active: boolean;
} | null>(null);

export function useTabModalScope() {
    return useContext(TabModalContext);
}

export function TabModalScope({
    active,
    children,
}: {
    active: boolean;
    children: (layer: ReactNode) => ReactNode;
}) {
    const [root, setRoot] = useState<HTMLDivElement | null>(null);
    return (
        <TabModalContext.Provider value={{ root, active }}>
            {children(
                <div
                    ref={setRoot}
                    className="pointer-events-none absolute inset-0 z-40 [&>*]:pointer-events-auto"
                />,
            )}
        </TabModalContext.Provider>
    );
}
