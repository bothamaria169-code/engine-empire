"""
Engine Empire — Google Ads pack (SEODNA §4).
Run:  python docs/google-ads/build_ads_pack.py
Writes, next to this file:
  ads-pack.md                       every keyword, negative and ad line with its character count
  engine-empire-ads-editor.csv      import into Google Ads Editor (Account → Import → From file)
Stops with an error if any headline > 30, description > 90, path > 15, sitelink > 25, callout > 25.
Every claim used here is also on the landing pages (lp.php). Do not add "warranty", "tested",
"best" or prices here unless they are true and also shown on the landing page.
"""
import csv
import os

SITE = "https://engine-empire.co.za"
SUFFIX = "utm_source=google&utm_medium=cpc&utm_campaign={campaignid}&utm_term={keyword}"
CAMPAIGN = "EE | Search | Engines & Gearboxes | SA"
BUDGET = 300  # rand per day
MAX_CPC = 12  # rand, cap for Maximise clicks (assumed, adjust after day 1)
PHONE = "+27 67 319 2682"

GROUPS = [
    {
        "name": "Engines | Generic",
        "url": f"{SITE}/lp/engines",
        "paths": ("Engines", "For-Sale"),
        "keywords": [
            "engines for sale", "engine for sale", "used engines for sale", "used engine for sale",
            "second hand engines", "second hand engine for sale", "replacement engine",
            "replacement engines for sale", "diesel engines for sale", "petrol engine for sale",
            "bakkie engine for sale", "car engine for sale", "complete engine for sale",
        ],
        "headlines": [
            "Engines For Sale In SA", "Used Engines With Prices", "Replacement Engines Online",
            "Hundreds Of Engines Listed", "Petrol & Diesel Engines", "Car & Bakkie Engines",
            "Delivery To All 9 Provinces", "Fitment Checked Before You Pay", "Free Written Quote",
            "Photos & Prices Online", "WhatsApp Us For A Quote", "Get Your Quote Today",
            "Tax Invoice & EFT Payment", "Second Hand Engines For Sale", "Engine Empire",
        ],
        "descriptions": [
            "Used petrol and diesel engines for cars and bakkies. Photos and prices online.",
            "Send your vehicle and engine code. We confirm fitment in writing before you pay.",
            "Courier delivery to every province, or collect. Written quote and tax invoice.",
            "WhatsApp or call us Mon to Sat for a free quote on a replacement engine.",
        ],
    },
    {
        "name": "Engines | By make",
        "url": f"{SITE}/lp/engines",
        "paths": ("Engines", "By-Make"),
        # (keyword, make on the landing page)
        "keywords": [
            ("toyota engine for sale", "Toyota"), ("toyota engines for sale", "Toyota"),
            ("vw engine for sale", "Volkswagen"), ("volkswagen engine for sale", "Volkswagen"),
            ("nissan engine for sale", "Nissan"), ("hyundai engine for sale", "Hyundai"),
            ("ford engine for sale", "Ford"), ("bmw engine for sale", "BMW"),
            ("audi engine for sale", "Audi"), ("opel engine for sale", "Opel"),
            ("mercedes engine for sale", "Mercedes-Benz"), ("mazda engine for sale", "Mazda"),
        ],
        "headlines": [
            "{KeyWord:Engines For Sale}", "Engines For Your Make", "Used Engines With Prices",
            "Toyota, VW, Nissan & More", "Petrol & Diesel Engines", "Hundreds Of Engines Listed",
            "Delivery To All 9 Provinces", "Fitment Checked Before You Pay", "Free Written Quote",
            "Photos & Prices Online", "WhatsApp Us For A Quote", "Get Your Quote Today",
            "Send Us Your Engine Code", "Tax Invoice & EFT Payment", "Engine Empire",
        ],
        "descriptions": [
            "Used engines for Toyota, VW, Nissan, Ford, BMW and more. Photos and prices online.",
            "Send your vehicle and engine code. We confirm fitment in writing before you pay.",
            "Courier delivery to every province, or collect. Written quote and tax invoice.",
            "WhatsApp or call us Mon to Sat. Free quote on the right engine for your car.",
        ],
    },
    {
        "name": "Gearboxes",
        "url": f"{SITE}/lp/gearboxes",
        "paths": ("Gearboxes", "For-Sale"),
        "keywords": [
            "gearbox for sale", "gearboxes for sale", "used gearbox", "used gearbox for sale",
            "second hand gearbox", "second hand gearbox for sale", "replacement gearbox",
            "manual gearbox for sale", "automatic gearbox for sale", "auto gearbox for sale",
        ],
        "headlines": [
            "Gearboxes For Sale In SA", "Used Gearboxes With Prices", "Manual & Auto Gearboxes",
            "Replacement Gearboxes", "Second Hand Gearboxes", "Large Gearbox Stock Online",
            "Delivery To All 9 Provinces", "Fitment Checked Before You Pay", "Free Written Quote",
            "Photos & Prices Online", "WhatsApp Us For A Quote", "Get Your Quote Today",
            "Send Your Vehicle Details", "Tax Invoice & EFT Payment", "Engine Empire Gearboxes",
        ],
        "descriptions": [
            "Used manual and automatic gearboxes with photos and prices online. Free quotes.",
            "Send your vehicle details. We confirm the right gearbox in writing before you pay.",
            "Courier delivery to every province, or collect. Written quote and tax invoice.",
            "WhatsApp or call us Mon to Sat for a free quote on a replacement gearbox.",
        ],
    },
    {
        "name": "Truck & heavy engines",
        "url": f"{SITE}/lp/truck-engines",
        "paths": ("Truck-Engines", "For-Sale"),
        "keywords": [
            ("truck engines for sale", ""), ("truck engine for sale", ""), ("used truck engines", ""),
            ("second hand truck engines", ""), ("diesel truck engine for sale", ""),
            ("bus engine for sale", ""), ("industrial engine for sale", ""),
            ("volvo truck engine for sale", "Volvo"), ("scania engine for sale", "Scania"),
            ("man truck engine for sale", "MAN"), ("daf engine for sale", "DAF"),
            ("mercedes truck engine for sale", "Mercedes-Benz"), ("cummins engine for sale", "Cummins"),
            ("deutz engine for sale", "Deutz"), ("cat engine for sale", "CAT"), ("iveco engine for sale", "Iveco"),
        ],
        "headlines": [
            "Truck Engines For Sale In SA", "Used Truck Engines", "Heavy-Duty Diesel Engines",
            "Truck, Bus & Industrial", "Volvo, Scania, MAN & DAF", "Mercedes, Cummins & Deutz",
            "Hundreds Of Units Listed", "Delivery To All 9 Provinces", "Fitment Checked Before You Pay",
            "Free Written Quote", "Photos & Prices Online", "WhatsApp Us For A Quote",
            "Send Your Engine Model", "Tax Invoice & EFT Payment", "Engine Empire",
        ],
        "descriptions": [
            "Used diesel engines for trucks, buses and machines. Photos and prices online.",
            "Send the engine model or chassis details. We confirm fitment before you pay.",
            "Courier delivery to every province, or collect. Written quote and tax invoice.",
            "Volvo, Scania, MAN, DAF, Mercedes, Cummins, Deutz and more. WhatsApp for a quote.",
        ],
    },
]

NEGATIVES = [
    # jobs / learning
    "job", "jobs", "vacancy", "vacancies", "salary", "course", "courses", "training", "learnership",
    # free / diy / info
    "free", "diy", "how to", "what is", "how does", "meaning", "diagram", "pdf", "workshop manual",
    "service manual", "owners manual", "youtube", "video", "wallpaper", "drawing",
    # service intent (we sell units, we don't repair)
    "repair", "repairs", "rebuild", "overhaul", "mechanic", "noise", "problems", "check engine light",
    "gearbox oil", "gearbox fluid", "engine oil",
    # wrong kind of engine
    "search engine", "steam engine", "fire engine", "jet engine", "rocket", "model engine", "toy",
    "lego", "game", "games", "simulator", "motorcycle", "motorbike", "lawn mower", "lawnmower",
    "outboard", "go kart", "rc",
]

SITELINKS = [
    ("Engines For Sale", "Petrol & diesel, car & bakkie", "Photos and prices online", f"{SITE}/lp/engines"),
    ("Gearboxes", "Manual and automatic", "Photos and prices online", f"{SITE}/lp/gearboxes"),
    ("Truck Engines", "Truck, bus and industrial", "Volvo, Scania, MAN, DAF", f"{SITE}/lp/truck-engines"),
    ("Get A Free Quote", "Send your vehicle details", "We confirm fitment first", f"{SITE}/contact.php"),
]
CALLOUTS = ["Nationwide Delivery", "Fitment Checked First", "Free Written Quotes", "Tax Invoices",
            "EFT Payment", "Photos And Prices Online", "WhatsApp Quotes", "Courier Or Collect"]
SNIPPETS = {
    "Types": ["Engines", "Gearboxes", "Truck Engines", "Turbos", "Sub-assemblies"],
    "Brands": ["Toyota", "Volkswagen", "Mercedes-Benz", "Nissan", "Volvo", "Scania", "MAN", "DAF"],
}

LIMITS = {"headline": 30, "description": 90, "path": 15, "sitelink": 25, "sitelink_desc": 35, "callout": 25, "snippet": 25}


def shown_len(text: str) -> int:
    """Length Google counts. For keyword insertion it is the default text."""
    if text.startswith("{KeyWord:"):
        return len(text[len("{KeyWord:"):-1])
    return len(text)


def check(kind: str, text: str) -> int:
    n = shown_len(text)
    if n > LIMITS[kind]:
        raise SystemExit(f"TOO LONG ({kind} {n}/{LIMITS[kind]}): {text}")
    return n


def kw_list(group):
    for k in group["keywords"]:
        yield (k, "") if isinstance(k, str) else k


def landing(group, make):
    return f"{group['url']}?make={make.replace(' ', '%20')}" if make else group["url"]


def main():
    here = os.path.dirname(os.path.abspath(__file__))
    for g in GROUPS:
        assert len(g["headlines"]) == 15 and len(g["descriptions"]) == 4, g["name"]
        assert len(set(g["headlines"])) == 15, f"duplicate headline in {g['name']}"
        for h in g["headlines"]:
            check("headline", h)
        for d in g["descriptions"]:
            check("description", d)
        for p in g["paths"]:
            check("path", p)
    for t, d1, d2, _ in SITELINKS:
        check("sitelink", t); check("sitelink_desc", d1); check("sitelink_desc", d2)
    for c in CALLOUTS:
        check("callout", c)
    for vals in SNIPPETS.values():
        for v in vals:
            check("snippet", v)

    # ---- Markdown pack ----
    md = [f"# Google Ads pack: {CAMPAIGN}", "",
          "Generated by `build_ads_pack.py`. The number in brackets is the character count Google checks "
          "(headline max 30, description max 90, path max 15).", "",
          f"- **Budget:** R{BUDGET} a day · **Bidding:** Maximise clicks, max CPC R{MAX_CPC} · **Networks:** Search only "
          "(Search partners OFF, Display OFF)",
          "- **Location:** South Africa, *Presence: people in or regularly in* · **Language:** English",
          "- **Ad schedule:** Mon–Fri 08:00–17:00, Sat 08:00–13:00 (when the phone is answered)",
          f"- **Final URL suffix:** `{SUFFIX}`", ""]
    for g in GROUPS:
        md += [f"## Ad group: {g['name']}", "", f"Landing page: {g['url']}  ·  Display path: /{g['paths'][0]}/{g['paths'][1]}", "",
               "**Keywords** (add each as phrase match *and* exact match):", ""]
        for k, make in kw_list(g):
            url = f" → {landing(g, make)}" if make else ""
            md.append(f"- `\"{k}\"`  `[{k}]`{url}")
        md += ["", "**Headlines**", ""]
        md += [f"{i}. {h}  ({shown_len(h)})" for i, h in enumerate(g["headlines"], 1)]
        md += ["", "**Descriptions**", ""]
        md += [f"{i}. {d}  ({len(d)})" for i, d in enumerate(g["descriptions"], 1)]
        md.append("")
    md += ["## Campaign negative keywords (phrase match)", "", ", ".join(NEGATIVES), "",
           "## Assets (add at campaign level)", "", "**Sitelinks**", ""]
    md += [f"- {t} ({len(t)}) · {d1} ({len(d1)}) · {d2} ({len(d2)}) → {u}" for t, d1, d2, u in SITELINKS]
    md += ["", "**Callouts**", "", ", ".join(f"{c} ({len(c)})" for c in CALLOUTS), "", "**Structured snippets**", ""]
    md += [f"- {h}: {', '.join(v)}" for h, v in SNIPPETS.items()]
    md += ["", f"**Call asset:** {PHONE}, show only during the ad schedule.", "",
           "**Business name:** Engine Empire · **Logo:** square logo (1200×1200).", ""]
    with open(os.path.join(here, "ads-pack.md"), "w", encoding="utf-8", newline="\n") as f:
        f.write("\n".join(md))

    # ---- Google Ads Editor CSV ----
    cols = ["Campaign", "Campaign Type", "Networks", "Budget", "Budget type", "Bid Strategy Type", "Max CPC",
            "Campaign Status", "Language", "Location", "Final URL suffix", "Ad Group", "Ad Group Status",
            "Keyword", "Criterion Type", "Final URL", "Ad type", "Path 1", "Path 2"] \
        + [f"Headline {i}" for i in range(1, 16)] + [f"Description {i}" for i in range(1, 5)] + ["Status"]
    rows = []

    def row(**kw):
        r = {c: "" for c in cols}
        r.update({k.replace("_", " "): v for k, v in kw.items()})
        rows.append(r)

    row(Campaign=CAMPAIGN, Campaign_Type="Search", Networks="Google search", Budget=str(BUDGET), Budget_type="Daily",
        Bid_Strategy_Type="Maximize clicks", Max_CPC=str(MAX_CPC), Campaign_Status="Paused", Language="en",
        Final_URL_suffix=SUFFIX)
    row(Campaign=CAMPAIGN, Location="South Africa")
    for n in NEGATIVES:
        row(Campaign=CAMPAIGN, Keyword=n, Criterion_Type="Negative Phrase")
    for g in GROUPS:
        row(Campaign=CAMPAIGN, Ad_Group=g["name"], Ad_Group_Status="Enabled", Max_CPC=str(MAX_CPC))
        for k, make in kw_list(g):
            for mt in ("Phrase", "Exact"):
                row(Campaign=CAMPAIGN, Ad_Group=g["name"], Keyword=k, Criterion_Type=mt,
                    Final_URL=landing(g, make) if make else "", Status="Enabled")
        ad = dict(Campaign=CAMPAIGN, Ad_Group=g["name"], Ad_type="Responsive search ad", Final_URL=g["url"],
                  Path_1=g["paths"][0], Path_2=g["paths"][1], Status="Enabled")
        for i, h in enumerate(g["headlines"], 1):
            ad[f"Headline_{i}"] = h
        for i, d in enumerate(g["descriptions"], 1):
            ad[f"Description_{i}"] = d
        row(**ad)
    with open(os.path.join(here, "engine-empire-ads-editor.csv"), "w", encoding="utf-8-sig", newline="") as f:
        w = csv.DictWriter(f, fieldnames=cols)
        w.writeheader()
        w.writerows(rows)

    kws = sum(len(list(kw_list(g))) for g in GROUPS)
    print(f"OK: {len(GROUPS)} ad groups, {kws} keywords x2 match types, {len(NEGATIVES)} negatives, all lengths within limits.")


if __name__ == "__main__":
    main()
