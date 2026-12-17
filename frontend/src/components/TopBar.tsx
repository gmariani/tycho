import type { FormEvent } from 'react';
import { boot } from '../api';
import mark from '../images/tycho-white.svg';

/**
 * Each lookup is a fresh page load at <base>/<domain>/, which gives it its own
 * API token. The server cleans up whatever was typed (URLs, paths, case).
 */
export function lookUp(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    const value = new FormData(event.currentTarget).get('q')?.toString().trim() ?? '';
    window.location.assign(boot.base + (value ? `${encodeURI(value)}/` : ''));
}

/**
 * The site's bar, as on the other utilities: the mark at the left, then cells
 * divided by thin rules. On a result, the search fills the bar, its button a
 * solid block at the right edge; the home page has its own, larger one.
 */
export function TopBar({ query }: { query: string | null }) {
    return (
        <header className="bp-nav">
            <div className="bp-nav-inner">
                <a href={boot.base} className="bp-nav-brand text-reset">
                    <span className="brand-mark">
                        <img src={mark} width={24} height={24} alt="" />
                    </span>
                    <span className={query === null ? undefined : 'brand-name'}>.tycho</span>
                </a>
                {query === null ? (
                    <span className="flex-grow-1" />
                ) : (
                    <form method="get" className="bp-nav-search" action={boot.base} role="search" onSubmit={lookUp}>
                        <label htmlFor="bar-search">
                            <i className="bi bi-search" />
                            <span className="visually-hidden">Domain</span>
                        </label>
                        <input
                            id="bar-search"
                            name="q"
                            type="text"
                            placeholder="Look up another domain"
                            defaultValue={query}
                            autoComplete="off"
                            autoCapitalize="off"
                            spellCheck={false}
                        />
                        <button type="submit" className="bp-nav-cell bp-nav-cell--solid">
                            Look up
                        </button>
                    </form>
                )}
            </div>
        </header>
    );
}
