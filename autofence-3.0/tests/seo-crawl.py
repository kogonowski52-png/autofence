#!/usr/bin/env python3
"""Crawl public AutoFence routes through the supplied local or staging server."""
import argparse
import collections
import concurrent.futures
import http.client
import json
import re
import socket
import ssl
from html.parser import HTMLParser
from pathlib import Path
from urllib.error import HTTPError
from urllib.parse import parse_qs, urlsplit
from urllib.request import build_opener, HTTPRedirectHandler, HTTPSHandler, ProxyHandler
import xml.etree.ElementTree as ET

ORIGIN = "https://autofence.pl"
PRIVATE = re.compile(r"^/(?:administracja|instalator|api|media|klient|oferta|reset-hasla|wycena|koszyk-wyceny|porownywarka|prywatnosc)(?:/|$)")


class DoNotFollow(HTTPRedirectHandler):
    def redirect_request(self, *args, **kwargs):
        return None


class LocalTLS(HTTPSHandler):
    def __init__(self, port, cafile):
        super().__init__(context=ssl.create_default_context(cafile=cafile))
        self.port = port

    def https_open(self, request):
        if urlsplit(request.full_url).hostname not in ("autofence.pl", "www.autofence.pl"):
            raise ValueError("Local TLS accepts only the AutoFence hostnames")

        def connection(host, **kwargs):
            transport = http.client.HTTPSConnection(host, **kwargs)
            transport._create_connection = lambda _address, *args: socket.create_connection(
                ("127.0.0.1", self.port), *args
            )
            return transport

        return self.do_open(connection, request, context=self._context)


class Document(HTMLParser):
    def __init__(self):
        super().__init__(convert_charrefs=True)
        self.title = ""
        self.meta = {}
        self.canonical = ""
        self.headings = []
        self.hrefs = set()
        self.images = []
        self.schema = []
        self.current = ""
        self.in_main = False
        self.skipped = []
        self.main_text = []
        self.main_links = set()

    def handle_starttag(self, tag, attributes):
        attr = dict(attributes)
        if tag == "main":
            self.in_main = True
        if self.in_main and tag in {"aside", "nav", "form", "script", "style", "svg", "template", "noscript"}:
            self.skipped.append(tag)
        if self.in_main and not self.skipped and tag in {"p", "li", "section", "article", "dd", "dt", "tr"}:
            self.main_text.append("\n")
        if tag == "title" or re.fullmatch("h[1-6]", tag):
            self.current = tag
            if tag != "title":
                self.headings.append([tag, ""])
        if tag == "a" and (attr.get("href") or "").startswith("/") and not attr["href"].startswith("//"):
            href = attr["href"].split("#", 1)[0]
            self.hrefs.add(href)
            if self.in_main and not self.skipped:
                self.main_links.add(href)
        if tag == "meta" and attr.get("name"):
            self.meta[attr["name"]] = attr.get("content", "")
        if tag == "link" and attr.get("rel") == "canonical":
            self.canonical = attr.get("href", "")
        if tag == "img":
            self.images.append({key: attr.get(key) for key in ["src", "alt", "width", "height"]})
        if tag == "script" and attr.get("type") == "application/ld+json":
            self.current = "jsonld"

    def handle_endtag(self, tag):
        if self.skipped and self.skipped[-1] == tag:
            self.skipped.pop()
        if tag == "main":
            self.in_main = False
        if tag == self.current or (tag == "script" and self.current == "jsonld"):
            self.current = ""

    def handle_data(self, data):
        if self.in_main and not self.skipped:
            self.main_text.append(data)
        if self.current == "title":
            self.title += data
        elif self.current == "jsonld":
            root = json.loads(data)
            self.schema.extend(root.get("@graph", [root]))
        elif self.current.startswith("h"):
            self.headings[-1][1] += data


def visit(base, route, tls=None):
    additional_handlers = [LocalTLS(*tls)] if tls else []
    http = build_opener(ProxyHandler({}), DoNotFollow(), *additional_handlers)
    try:
        response = http.open(base + route, timeout=15)
    except HTTPError as error:
        response = error
    with response:
        payload = response.read()
        document = Document()
        if "text/html" in response.headers.get("Content-Type", ""):
            document.feed(payload.decode("utf-8", "replace"))
        return {
            "route": route, "status": response.code, "location": response.headers.get("Location", ""),
            "robots": response.headers.get("X-Robots-Tag", ""),
            "cache": response.headers.get("Cache-Control", ""),
            "canonical": document.canonical, "title": document.title, "meta": document.meta,
            "headings": document.headings, "links": sorted(document.hrefs), "images": document.images,
            "main_text": "\n".join(filter(None, (" ".join(line.split()) for line in "".join(document.main_text).splitlines()))),
            "main_links": sorted(document.main_links),
            "schema": document.schema, "body": payload if route.endswith(".xml") or route == "/robots.txt" else b"",
        }


def discover(href):
    parsed = urlsplit(href)
    if not parsed.path or parsed.path.startswith("/assets/") or PRIVATE.match(parsed.path):
        return None
    if not parsed.query:
        return parsed.path
    if parsed.path.startswith("/katalog") and set(parse_qs(parsed.query)) == {"strona"}:
        return href
    return None


def run(args):
    base = args.base.rstrip("/")
    tls = (args.local_tls_port, args.tls_ca) if args.local_tls_port else None
    if tls and (urlsplit(base).scheme != "https" or not args.tls_ca):
        raise ValueError("Supply the HTTPS base and certificate for the local TLS virtual host")

    def fetch(route):
        return visit(base, route, tls)

    roots = {"/"}
    sitemap = fetch("/sitemap.xml")
    robots = fetch("/robots.txt")
    groups = {}
    dates = {}
    if sitemap["status"] == 200:
        for location in ET.fromstring(sitemap["body"]).findall(".//{*}loc"):
            child = urlsplit(location.text).path
            child_response = fetch(child)
            if child_response["status"] != 200:
                raise RuntimeError(f"Sitemap child unavailable {child}")
            children = ET.fromstring(child_response["body"]).findall(".//{*}url")
            groups[child] = [node.findtext("{*}loc") for node in children]
            for node in children:
                date = node.findtext("{*}lastmod")
                if date:
                    dates[node.findtext("{*}loc")] = date
    sitemap_urls = set().union(*map(set, groups.values())) if groups else set()
    sitemap_paths = {urlsplit(link).path for link in sitemap_urls}
    if args.known:
        roots.update(path.strip() for path in Path(args.known).read_text().splitlines() if path.startswith("/"))

    rows = {}
    discovered = set(roots)
    with concurrent.futures.ThreadPoolExecutor(max_workers=4) as threads:
        while discovered - rows.keys():
            frontier = sorted(discovered - rows.keys())
            if len(discovered) > 1600:
                raise RuntimeError("Too many public routes during discovery")
            for page in threads.map(fetch, frontier):
                rows[page["route"]] = page
                discovered.update(path for raw in page["links"] if (path := discover(raw)))

        orphaned = sorted(sitemap_paths - rows.keys())
        for page in threads.map(fetch, orphaned):
            rows[page["route"]] = page

    probes = [
        "/index.php", "/katalog/", "/katalog?sort=name", "/konfigurator?length=12",
        "/planer-ogrodzenia?projekt=missing", "/planer-ogrodzenia?pomiar=1",
        "/wycena?typ=contact", "/miejscowosci/zambrow", "/adres-nieistniejacy-test-seo",
        "/oferta/" + "0"*64, "/klient/" + "0"*64, "/reset-hasla/" + "0"*64,
    ]
    tested = {path: fetch(path) for path in probes}
    indexed = [row for row in rows.values() if row["route"] in sitemap_paths]
    public = [row for row in rows.values() if row["status"] == 200 and row["title"] and "?" not in row["route"]]
    duplicate = {}
    for field in ("title", "description"):
        values = collections.defaultdict(list)
        for row in public:
            value = row[field] if field == "title" else row["meta"].get(field)
            if value:
                values[value].append(row["route"])
        duplicate[field] = [sorted(routes) for routes in values.values() if len(routes) > 1]

    summary = {
        "base": base, "requests_crawled": len(rows), "statuses": dict(collections.Counter(row["status"] for row in rows.values())),
        "html_canonical_candidates": len(public), "sitemap_count": len(sitemap_paths), "sitemap_groups": groups,
        "public_noindex": sum("noindex" in row["robots"] for row in public), "robots": robots["body"].decode(),
        "sitemap_status": sitemap["status"], "sitemap_not_reached_from_home": orphaned,
        "sitemap_lastmod": dates,
        "sitemap_errors": [
            row["route"] for row in indexed if
                row["status"] != 200 or "noindex" in (row["robots"] + row["meta"].get("robots","")).lower() or
            row["canonical"] != ORIGIN + row["route"]
        ],
        "broken_links": sorted(row["route"] for row in rows.values() if row["status"] >= 400),
        "invalid_h1": sorted(row["route"] for row in public if sum(level == "h1" for level, _ in row["headings"]) != 1),
        "schema_types": sorted({item["@type"] for row in public for item in row["schema"]}),
        "duplicate_values": duplicate,
        "images_missing_alt": sum(image["alt"] is None for row in public for image in row["images"]),
        "images_missing_dimensions": sum(not image["width"] or not image["height"] for row in public for image in row["images"]),
        "probes": {path: {key: row[key] for key in ("status", "location", "robots", "cache", "canonical")} for path, row in tested.items()},
    }
    out = Path(args.output)
    out.mkdir(parents=True, exist_ok=True)
    (out / "summary.json").write_text(json.dumps(summary, ensure_ascii=False, indent=2) + "\n")
    (out / "pages.json").write_text(json.dumps([
        {key: value for key, value in row.items() if key != "body"} for row in rows.values()
    ], ensure_ascii=False, indent=2) + "\n")
    (out / "indexable.txt").write_text("\n".join(sorted(sitemap_urls)) + ("\n" if sitemap_urls else ""))
    print(json.dumps({key: value for key, value in summary.items() if key not in ("probes", "sitemap_groups", "sitemap_lastmod")}, ensure_ascii=False, indent=2))
    if args.expect == "test":
        assert sitemap["status"] == 404 and "Disallow: /" in summary["robots"]
        assert summary["public_noindex"] == summary["html_canonical_candidates"]
    if args.expect == "production":
        assert sitemap["status"] == 200 and sitemap_urls
    assert not summary["sitemap_errors"] and not summary["invalid_h1"]
    assert tested["/index.php"]["status"] == 301 and tested["/index.php"]["location"] == "/"
    assert tested["/adres-nieistniejacy-test-seo"]["status"] == 404
    for route in ["/wycena?typ=contact", "/planer-ogrodzenia?projekt=missing", "/planer-ogrodzenia?pomiar=1", *probes[-3:]]:
        assert "noindex" in tested[route]["robots"] and "no-store" in tested[route]["cache"], route
        assert tested[route]["canonical"] == "", route


if __name__ == "__main__":
    parser = argparse.ArgumentParser()
    parser.add_argument("--base", required=True)
    parser.add_argument("--output", required=True)
    parser.add_argument("--expect", choices=["test", "production"], required=True)
    parser.add_argument("--known")
    parser.add_argument("--local-tls-port", type=int)
    parser.add_argument("--tls-ca")
    run(parser.parse_args())
