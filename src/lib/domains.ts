/** Domain name parsing and validation shared by client and server. */

const LABEL = /^(?!-)[a-z0-9-]{1,63}(?<!-)$/;

export type ParsedDomain = { sld: string; tld: string | null };

/** Turns user input ("https://www.MyBrand.com.ng/x", "my brand") into an SLD and optional TLD. */
export function parseDomainInput(input: string, knownTlds: string[] = []): ParsedDomain | null {
  let s = input.trim().toLowerCase();
  if (!s) return null;
  s = s.replace(/^[a-z]+:\/\//, "").replace(/^www\./, "").split(/[/?#\s]/)[0] ?? "";
  s = s.replace(/[^a-z0-9.-]/g, "");
  if (!s) return null;

  // Match the longest known TLD first (so "com.ng" beats "ng").
  const sorted = [...knownTlds].sort((a, b) => b.length - a.length);
  for (const tld of sorted) {
    if (s.endsWith(`.${tld}`)) {
      const sld = s.slice(0, -(tld.length + 1));
      return isValidLabel(sld) ? { sld, tld } : null;
    }
  }
  const [first, ...rest] = s.split(".");
  if (!first || !isValidLabel(first)) return null;
  const tld = rest.length ? rest.join(".") : null;
  if (tld !== null && !/^[a-z0-9]+(\.[a-z0-9]+)*$/.test(tld)) return null;
  return { sld: first, tld };
}

export function isValidLabel(label: string) {
  return LABEL.test(label);
}

export function isValidDomain(domain: string) {
  const parts = domain.toLowerCase().split(".");
  return parts.length >= 2 && parts.every((p) => LABEL.test(p)) && /^[a-z]{2,}$/.test(parts[parts.length - 1]!);
}

export function splitDomain(domain: string, knownTlds: string[]) {
  const p = parseDomainInput(domain, knownTlds);
  return p && p.tld ? { sld: p.sld, tld: p.tld } : null;
}
