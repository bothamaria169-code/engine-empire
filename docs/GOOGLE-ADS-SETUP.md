# Engine Empire: Google Ads setup guide

The 2-day test: **R300 a day for 2 days (R600 in total)**, all of South Africa, Search ads only, for car and bakkie engines, gearboxes and truck engines.

**Colour key:** 🟦 ACCOUNT = in Google (Analytics or Ads) · 🟩 ADMIN = in https://engine-empire.co.za/admin · 🟧 CPANEL = in cPanel

**What's already on the website (this update):**

- **3 ad landing pages** with no menu, one form (4 fields), Call and WhatsApp buttons, and real stock and prices:
  - https://engine-empire.co.za/lp/engines (add `?make=Toyota` for one make)
  - https://engine-empire.co.za/lp/gearboxes
  - https://engine-empire.co.za/lp/truck-engines (add `?make=Volvo` for one make)
- **Thank-you page** `/thank-you.php`. The Google Ads lead conversion fires here once per quote request.
- **Phone and WhatsApp taps** count as conversions too.
- **Lead source:** each enquiry saves the Google click ID and the search words. Admin → Enquiries shows a green **Google Ads** tag and "Search: …".
- **Cookie bar:** Google only gets cookies after a visitor clicks **Accept** (POPIA, Consent Mode v2).
- **Admin → Settings → Google Ads conversions:** boxes for your Ads ID and conversion labels.

Every keyword, headline and description is in **`docs/google-ads/ads-pack.md`**. Copy from there. The same campaign is in `docs/google-ads/engine-empire-ads-editor.csv` for Google Ads Editor.

Time needed: about 1 hour. You need a Google account (Gmail) and a bank card for Ads billing.

---

## 1. 🟧 CPANEL: put this update live

1. cPanel → **Git™ Version Control** → engine-empire → **Manage** → **Pull or Deploy** tab.
2. Click **Update from Remote**, then **Deploy HEAD Commit**.

✅ **Test:** open https://engine-empire.co.za/lp/engines on your phone. You see "Replacement engines for sale", a quote form and a Call / WhatsApp / Quote bar at the bottom.

---

## 2. 🟦 ACCOUNT: Google Analytics 4 (about 10 min)

1. Go to https://analytics.google.com → **Start measuring**.
2. Account name: `Engine Empire` → **Next**.
3. Property name: `engine-empire.co.za` · Time zone: **South Africa** · Currency: **South African Rand (ZAR)** → **Next**.
4. Business details: pick your size → **Next** → Objectives: tick **Generate leads** → **Create** → accept the terms.
5. Platform: **Web** → Website URL `engine-empire.co.za` → Stream name `Website` → **Create & continue**.
6. Copy the **Measurement ID** (looks like `G-AB12CD34EF`).

🟩 **ADMIN:** Settings → **Google Analytics 4 ID** → paste → **Save settings**.

✅ **Test:** open the website in an incognito window, click **Accept** on the cookie bar. In Analytics → **Reports** → **Realtime** you see 1 user within a minute.

**Key events (do this the day after):** Analytics → **Admin** → **Data display** → **Events**. Turn on **Mark as key event** for `generate_lead`, `whatsapp_click` and `call_click`. They show in the list after the first form, WhatsApp tap or phone tap.

---

## 3. 🟦 ACCOUNT: create the Google Ads account (about 10 min)

1. Go to https://ads.google.com → **Start now** → sign in with the same Google account.
2. Google starts a "Smart campaign" setup. **Don't follow it.** Click **Switch to Expert Mode** (small link at the bottom).
3. Click **Create an account without a campaign**.
4. Billing country **South Africa** · Time zone **(GMT+02:00) Johannesburg** · Currency **South African Rand (ZAR)**.
   ⚠️ You can't change the currency or time zone later.
5. **Submit** → **Explore your account**.
6. **Billing** (wallet icon) → **Settings** → add your payment method. You enter the card details yourself.

✅ **Test:** the top right shows a Customer ID like `123-456-7890`. Write it down.

---

## 4. 🟦 ACCOUNT: conversions, so Google knows what a lead is (about 15 min)

In Google Ads: **Goals** → **Conversions** → **Summary** → **+ Create conversion action** → **Website** → type `engine-empire.co.za` → **Scan** → scroll down → **+ Add a conversion action manually**.

Make these 3, one at a time:

| Name | Goal category | Value | Count |
|---|---|---|---|
| `Quote form sent` | **Submit lead form** | Same value: **R500** | **One** |
| `WhatsApp tap` | **Contact** | Same value: **R200** | **One** |
| `Phone tap` | **Contact** | Same value: **R200** | **One** |

Keep Click-through window **30 days** and Attribution **Data-driven**. Click **Done**, then **Save and continue**.

**Get the ID and labels:** on the tag setup screen choose **Install the tag yourself** (or open each conversion → **Tag setup** → **Install the tag yourself**). The event snippet shows a line like this:

```
'send_to': 'AW-123456789/AbC-dEfGhIjK'
```

The part before the `/` is your **Google Ads tag ID**. The part after it is that conversion's **label**.
You don't paste any code into the website. The website already has the code; it only needs these numbers.

🟩 **ADMIN:** Settings → **Google Ads conversions**:

- **Google Ads tag ID:** `AW-123456789`
- **Label: quote form sent:** label of *Quote form sent*
- **Label: WhatsApp tap:** label of *WhatsApp tap*
- **Label: phone tap:** label of *Phone tap*
- **Value of one lead (R):** `500` (change this once you know: profit on a sale × how many quotes become sales)

Click **Save settings**.

**Enhanced conversions** (more accurate counting): Google Ads → **Goals** → **Settings** → **Enhanced conversions for web** → tick **Turn on** → method **Google tag** → **Save**. The website already sends the customer's email and phone, scrambled (hashed) by Google, and only for visitors who clicked **Accept**.

**Calls straight from the ad:** **+ Create conversion action** → **Phone calls** → **Calls from ads using call assets** → name `Calls from ads`, category **Phone call lead**, call length **60 seconds**, value **R200**, count **One** → **Done**.

✅ **Test** (do this before the ads start):

1. Open https://tagassistant.google.com → **Add domain** → `https://engine-empire.co.za/lp/engines` → **Connect**.
2. On the site, click **Accept**, fill in the form with your name and "TEST please ignore" → **Send my request**.
3. Tag Assistant shows a **conversion** event **once**, with your *Quote form sent* label. Tap the WhatsApp button: a second **conversion** with the WhatsApp label.
4. 🟩 Admin → **Enquiries** shows the test. Set it to Cancelled.
5. Within 3–24 hours, Google Ads → Goals → Conversions shows the status **Recording conversions** instead of *Unverified*.

---

## 5. 🟦 ACCOUNT: link Analytics and Ads (2 min)

Google Ads → **Tools** → **Data manager** → **Google Analytics (GA4) & Firebase** → **Link** → pick `engine-empire.co.za` → **Link**.
⚠️ Don't import the GA4 key events as **primary** conversions. Google would count every lead twice. If you import them, set them to **Secondary**.

---

## 6. 🟦 ACCOUNT: build the campaign (about 20 min)

Keep **`docs/google-ads/ads-pack.md`** open next to Google Ads, and copy everything from it.

1. **Campaigns** → **+** → **New campaign** → objective **Leads** → under conversion goals, keep only **Submit lead form**, **Contact** and **Phone call lead**. Remove any others.
2. Campaign type: **Search** → tick **Website visits** (`https://engine-empire.co.za`) and **Phone calls** (`+27 67 319 2682`) → Campaign name `EE | Search | Engines & Gearboxes | SA` → **Continue**.
3. **Bidding:** "What do you want to focus on?" → **Clicks** → tick **Set a maximum cost per click bid limit** → **R12**.
4. **Campaign settings:**
   - Networks: **untick** *Include Google search partners* and **untick** *Include Google Display Network*.
   - Locations: **Enter another location** → `South Africa` → **Target**. Open **Location options** → **Presence: People in or regularly in your included locations**.
   - Languages: **English**.
   - **Broad match: off.** **AI Max: off.** Automatically created assets: **off**.
   - **More settings** → **Ad schedule**: Monday–Friday 08:00–17:00 and Saturday 08:00–13:00.
   - **More settings** → **Start and end dates**: start on a **weekday morning**, end the **next day**. Example: start Tue, end Wed. The campaign then stops by itself after 2 days.
   - **More settings** → **Campaign URL options** → **Final URL suffix**: paste
     `utm_source=google&utm_medium=cpc&utm_campaign={campaignid}&utm_term={keyword}`
5. **Keywords and ads:** first ad group `Engines | Generic`:
   - Keywords: paste the list from the pack. Type each one twice: `"used engines for sale"` (phrase) and `[used engines for sale]` (exact).
   - Final URL: `https://engine-empire.co.za/lp/engines` · Display path `Engines` / `For-Sale`.
   - Add all **15 headlines** and **4 descriptions** from the pack. Don't pin anything.
   - Click **New ad group** and repeat for **Engines | By make**, **Gearboxes**, **Truck & heavy engines**. Each one has its own landing page in the pack.
6. **Budget:** **Set custom budget** → **R300** per day.
7. **Assets** (in the same flow or later under **Assets**): add the **4 sitelinks**, **8 callouts**, **2 structured snippets** (Types, Brands) and the **call asset** from the pack. Add your logo and business name **Engine Empire**.
8. **Review campaign** → fix anything red → **Publish campaign**.
9. Negative keywords: campaign → **Keywords** → **Negative keywords** → **+** → **Add negative keywords to: Campaign** → paste all the negatives from the pack, one per line → **Save**.
10. Turn off auto-apply: **Recommendations** → **Auto-apply** → untick everything → **Save**.

**Faster option:** install **Google Ads Editor** → **Get recent account changes** → **Account** → **Import** → **From file** → `docs/google-ads/engine-empire-ads-editor.csv` → **Review** → **Keep** → **Post**. The campaign imports **Paused**. You still need to do steps 4 (ad schedule, dates, Presence), 7 and 10 in the web view, then **Enable** it.

✅ **Test:** **Tools** → **Ad Preview and Diagnosis** → search `used engines for sale`, location South Africa → your ad shows. Don't search for your own ads on Google: it wastes impressions and skews the numbers.

---

## 7. The 2-day test: what to do each day

**What R600 buys** (*assumed* numbers, not measured yet):

| | Day | 2 days | Where the number comes from |
|---|---|---|---|
| Budget | R300 | R600 | your choice |
| Cost per click | ~R8 | ~R8 | assumed, SA motor parts |
| Clicks | ~37 | ~75 | budget ÷ cost per click |
| Leads (5% of clicks) | ~2 | ~4 | assumed conversion rate |
| Cost per lead | ~R160 | ~R160 | budget ÷ leads |

**Break-even cost per lead** = profit on one sale × share of quotes that become sales. Example: R3,000 profit × 30% = **R900**. Any cost per lead below that makes money. Put your real numbers in Admin → Settings → *Value of one lead*.

Be honest about what 2 days can show. Around 75 clicks proves the tracking, the landing pages and which searches bring buyers. It is too little to judge profit. If leads come in, run it for 14 days next.

**Day 1 (noon and end of day)**

- Campaign → **Insights and reports** → **Search terms**: tick any search that is not a buyer (e.g. "engine noise", "gearbox repair") → **Add as negative keyword** → campaign.
- Goals → Conversions: leads recording? Admin → Enquiries: leads have the green **Google Ads** tag?
- Answer every WhatsApp and call fast. Speed wins these sales.

**Day 2**

- Search terms again, add negatives.
- Pause any keyword that spent **R150+** with no lead.
- The campaign stops by itself after the end date.

**After the test:** read the results with me. Which ad group gave leads, at what cost, which searches. Then we decide on the 14-day run, more budget for the best group, or Performance Max once you have 30+ conversions a month.

---

## 8. Rules that keep the ads approved and honest

- The ads say only what the landing pages say: photos and prices online, fitment checked before you pay, written quote and tax invoice, delivery to all 9 provinces, WhatsApp and phone.
- The ads **don't** mention *warranty*, *tested* or prices. The product listings don't show a warranty or test status yet. If every unit really has a warranty, add it to the products and landing pages first, then add a headline such as "Warranty On Every Unit".
- Brand names (Toyota, Volvo…) are fine as keywords. If Google marks the `{KeyWord:Engines For Sale}` headline **Limited (trademarks)**, replace it with "Toyota & VW Engines".
- Don't add competitor names as keywords unless you've decided to.

## 9. Still needed from you

- **Business address** (Admin → Settings → Address), for a Google Business Profile and a location asset. Ads from a business with a real address get more trust and calls.
- Confirm whether units come with a **warranty** and how long. If yes, it should be on the product pages and in the ads.
- Your **profit per sale** and **how many quotes become sales**, so we can set the lead value and the break-even cost per lead.
