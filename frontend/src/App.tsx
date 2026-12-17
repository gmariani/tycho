import { useEffect, useState, type ReactNode } from 'react';
import { Nav, Spinner, Tab } from 'react-bootstrap';
import { boot } from './api';
import { Home } from './components/Home';
import { TopBar } from './components/TopBar';
import { SectionBar } from './components/ui';
import { DnsTab } from './tabs/DnsTab';
import { EmailTab } from './tabs/EmailTab';
import { GeneralTab } from './tabs/GeneralTab';
import { MapTab } from './tabs/MapTab';
import { RegistrationTab } from './tabs/RegistrationTab';
import { SecurityTab } from './tabs/SecurityTab';
import { isLoading, useSections, type Sections } from './useSections';

export function App() {
    const ready = Boolean(boot.domain && boot.token);
    return (
        <>
            <TopBar query={ready ? boot.query : null} />
            {ready ? <Results domain={boot.domain as string} /> : <Home initial={boot.query} error={boot.error} />}
        </>
    );
}

const TABS = ['general', 'dns', 'security', 'email', 'map', 'whois'] as const;
type TabKey = (typeof TABS)[number];

function initialTab(): TabKey {
    const hash = window.location.hash.slice(1);
    return (TABS as readonly string[]).includes(hash) ? (hash as TabKey) : 'general';
}

function Results({ domain }: { domain: string }) {
    const { sections, retry } = useSections(true);
    const [tab, setTab] = useState<TabKey>(initialTab);

    // Keep the active tab in the URL so it survives reloads and can be shared.
    useEffect(() => {
        const url = new URL(window.location.href);
        url.hash = tab === 'general' ? '' : tab;
        window.history.replaceState(null, '', url);
    }, [tab]);

    const s = sections;
    const tabs: { key: TabKey; title: ReactNode; busy: boolean }[] = [
        { key: 'general', title: 'General', busy: isLoading(s.registration, s.network, s.dns, s.http, s.email) },
        { key: 'dns', title: 'DNS', busy: isLoading(s.dns, s.subdomains) },
        { key: 'security', title: 'Security', busy: isLoading(s.dns, s.http, s.tls) },
        { key: 'email', title: 'Email', busy: isLoading(s.email) },
        { key: 'map', title: 'Map', busy: isLoading(s.locations) },
        { key: 'whois', title: 'WhoIs', busy: isLoading(s.registration) },
    ];

    return (
        <main className="frame bd-content">
            <SectionBar index="01" title="Domain" />
            {/* The title block: the domain and who looks after it. The tab menu under it closes the section. */}
            <section>
                <div className="cell-row">
                    <div className="cell cell--title">
                        <h1 className="display-6 bd-title mb-1 text-break">{domain}</h1>
                        <Byline sections={s} />
                    </div>
                </div>
            </section>

            {/* Tabs mount on first view so maps get a visible container to size against. */}
            <Tab.Container activeKey={tab} onSelect={(key) => key && setTab(key as TabKey)} mountOnEnter>
                <div className="tab-dock frame-section">
                    <Nav variant="pills" className="bar-tabs" role="tablist">
                        {tabs.map(({ key, title, busy }) => (
                            <Nav.Item key={key}>
                                <Nav.Link eventKey={key}>
                                    {title}
                                    {busy && <Spinner animation="border" size="sm" className="ms-2 tab-spinner" aria-label="loading" />}
                                </Nav.Link>
                            </Nav.Item>
                        ))}
                    </Nav>
                </div>
                <Tab.Content className="results">
                    <Tab.Pane eventKey="general">
                        <GeneralTab sections={s} />
                    </Tab.Pane>
                    <Tab.Pane eventKey="dns">
                        <DnsTab sections={s} onRetry={retry} />
                    </Tab.Pane>
                    <Tab.Pane eventKey="security">
                        <SecurityTab sections={s} onRetry={retry} />
                    </Tab.Pane>
                    <Tab.Pane eventKey="email">
                        <EmailTab sections={s} onRetry={() => retry('email')} />
                    </Tab.Pane>
                    <Tab.Pane eventKey="map">
                        <MapTab sections={s} onRetry={() => retry('locations')} />
                    </Tab.Pane>
                    <Tab.Pane eventKey="whois">
                        <RegistrationTab sections={s} onRetry={() => retry('registration')} />
                    </Tab.Pane>
                </Tab.Content>
            </Tab.Container>
        </main>
    );
}

/** Under the domain: who it's registered with and who hosts its DNS, once those are known. */
function Byline({ sections }: { sections: Sections }) {
    const { registration, dns } = sections;
    const parts: string[] = [];
    if (registration.status === 'ready') {
        const r = registration.data;
        const registrar = r.record?.registrar;
        parts.push(!r.registered ? 'Not registered' : registrar ? `Registered with ${registrar.label ?? registrar.name}` : 'Registered');
    }
    if (dns.status === 'ready' && dns.data.delegated && dns.data.dnsHosts.length > 0) {
        parts.push(`DNS by ${dns.data.dnsHosts.join(', ')}`);
    }
    return <p className="text-body-secondary mb-0">{parts.length > 0 ? parts.join(' · ') : '\u00a0'}</p>;
}
