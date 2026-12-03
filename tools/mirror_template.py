# Mirror de la demo de Silva (ZoyoThemes) a ./template para referencia de componentes.
import re, os, sys, time, urllib.request, urllib.parse
from html.parser import HTMLParser

BASE = "https://zoyothemes.com"
START = BASE + "/silva/html/"
ROOT = "C:\\xampp\\htdocs\\ARM\\template"
UA = {"User-Agent": "Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/120 Safari/537.36"}

done, queue = set(), [START]
pages_done = 0

class Links(HTMLParser):
    def __init__(self):
        super().__init__()
        self.urls = []
    def handle_starttag(self, tag, attrs):
        a = dict(attrs)
        for k in ("href", "src", "data-src"):
            if k in a and a[k]:
                self.urls.append(a[k])
        if "srcset" in a and a["srcset"]:
            for part in a["srcset"].split(","):
                self.urls.append(part.strip().split(" ")[0])

def fetch(url):
    req = urllib.request.Request(url, headers=UA)
    with urllib.request.urlopen(req, timeout=30) as r:
        return r.read(), r.headers.get("Content-Type", "")

def save(url, data):
    p = urllib.parse.urlparse(url).path
    if p.endswith("/") or p == "":
        p += "index.html"
    local = os.path.join(ROOT, urllib.parse.unquote(p).lstrip("/").replace("/", os.sep))
    os.makedirs(os.path.dirname(local), exist_ok=True)
    with open(local, "wb") as f:
        f.write(data)
    return local

def enqueue(url):
    url = url.split("#")[0]
    if not url or url in done:
        return
    if not url.startswith(BASE + "/silva/") and not url.startswith(BASE + "/assets"):
        return  # solo assets del propio sitio
    if re.search(r"\.(html?|css|js|png|jpe?g|gif|svg|webp|woff2?|ttf|eot|ico|map|json)(\?|$)", url, re.I) or "." not in urllib.parse.urlparse(url).path.split("/")[-1]:
        queue.append(url)

CSS_URL = re.compile(r"url\((['\"]?)([^)'\"]+)\1\)")

while queue:
    url = queue.pop(0)
    if url in done:
        continue
    done.add(url)
    try:
        data, ctype = fetch(url)
    except Exception as e:
        print("FAIL", url, e)
        continue
    local = save(url, data)
    is_html = b"<html" in data[:2000].lower() or "text/html" in ctype
    is_css = url.split("?")[0].endswith(".css") or "css" in ctype

    if is_html:
        pages_done += 1
        print(f"[{pages_done}] {url}")
        lp = Links()
        lp.feed(data.decode("utf-8", "ignore"))
        for u in lp.urls:
            enqueue(urllib.parse.urljoin(url, u))
    elif is_css:
        text = data.decode("utf-8", "ignore")
        for m in CSS_URL.finditer(text):
            enqueue(urllib.parse.urljoin(url, m.group(2)))
    time.sleep(0.15)

print(f"\nListo: {pages_done} paginas, {len(done)} archivos totales en {ROOT}")
