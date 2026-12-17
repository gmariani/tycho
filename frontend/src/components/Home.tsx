import { Alert, Button } from 'react-bootstrap';
import { boot } from '../api';
import { lookUp } from './TopBar';
import { SectionBar } from './ui';

const EXAMPLES = ['github.com', 'wikipedia.org', 'bbc.co.uk'];

/** The front page: the name, what it does, and a search. */
export function Home({ initial, error }: { initial: string; error: string | null }) {
    return (
        <main className="frame bd-content">
            <section className="frame-section">
                <SectionBar index="01" title="Look up" />
                <div className="frame-pad">
                    <h1 className="display-4 bd-title mb-3">.tycho</h1>
                    <p className="lead text-body-secondary mb-4">
                        Look up a domain's registration, DNS records, email authentication (SPF, DKIM, DMARC), TLS certificate and
                        configuration, security headers and server locations.
                    </p>

                    {error && <Alert variant="warning">{error}</Alert>}

                    <form method="get" action={boot.base} role="search" onSubmit={lookUp}>
                        <label htmlFor="lookup" className="visually-hidden">
                            Domain
                        </label>
                        <div className="lookup-well">
                            <input
                                id="lookup"
                                name="q"
                                type="text"
                                className="form-control lookup-input"
                                placeholder="example.com"
                                defaultValue={initial}
                                autoComplete="off"
                                autoCapitalize="off"
                                spellCheck={false}
                                autoFocus
                            />
                            <Button type="submit" variant="primary">
                                <i className="bi bi-search me-2" />
                                Look up
                            </Button>
                        </div>
                    </form>
                    <p className="lookup-examples text-body-secondary small mt-3 mb-0">
                        Try{' '}
                        {EXAMPLES.map((domain) => (
                            <a key={domain} className="btn btn-link" href={`${boot.base}${domain}/`}>
                                {domain}
                            </a>
                        ))}
                    </p>
                </div>
            </section>
        </main>
    );
}
