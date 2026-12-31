# Visits for Paymenter

See who comes to your shop, from where, and what they buy. Without a cookie, without a service of others, and with a proper question when you do use one. Part of Bloxent, by Zrzur.

<!-- cover -->
![Visits for Paymenter: see who comes, and what they buy](art/cover.png)
<!-- /cover -->

## What you see

- **Visitors, pages, time and orders** for today, 7 days, 30 days, 90 days or 12 months, beside the time before.
- **Who is here now**, renewed every half minute.
- **Where they come from**: search engines, AI like ChatGPT and Perplexity, videos, forums, letters, ads, or straight to you.
- **Pages, countries, languages, devices, browsers and systems.** Press a line, and everything counts only for these visitors. Every list comes out as a table too.
- **The way to an order**: how many looked at a product, chose options, opened the cart, ordered and paid.

## What others do not show you

- **What each source is worth.** Not only the first order, but everything these customers have paid since, month after month. For each source, campaign, first page and country, and each currency by itself.
- **Search engines and AI that read your shop**, and what for: to be found, to answer somebody, or to learn.
- **Addresses that lead nowhere**, and the page the wrong link stands on.
- **Links for campaigns**, made in the page, one for each video, ad or letter.

## Services of others, after a yes

- **Ready to switch on**: Google Analytics 4, Google Tag Manager, Matomo, Plausible, Umami, Microsoft Clarity, Google Ads, Google AdSense with `ads.txt`, Microsoft Ads, Meta Pixel and TikTok Pixel. Paste the number, done.
- **Orders are told once**: opened products, begun orders, new accounts and paid orders go to the services your visitor has allowed.
- **Nothing before a yes.** The question has three answers of the same size. "Only needed ones" is one press, like "Allow all". Who changes their mind finds the link at the foot of every page, and the cookies of these services in your shop are removed.
- **It asks again** when you add a service, and after a year.
- **A page about cookies** writes itself from what is switched on, in English, Arabic, German, French, Spanish, Russian and Chinese.
- **Show search engines that the shop is yours**: Google, Bing, Yandex, Baidu, Naver, Pinterest and Meta.
- **Code of your own** for everything else, for one group or always.

## How it counts

- It keeps nothing in the browser. Address and browser become a sign that holds until midnight. Then its key is thrown away, and nobody can turn it back, you neither.
- Addresses of pages with something personal in them, like bills, tickets and new passwords, are written down without it, and never told to services.
- Who asks not to be followed in the browser is not counted. You can change that. Your team and robots are never counted.
- An order remembers where the customer came from. That belongs to their account: with Bloxent Guard it is in the file they ask for, and it goes when they are forgotten.
- After 13 months, or as many as you like, everything goes by itself.

<!-- pictures -->
## In pictures

### Who is here, and what they do

Visitors, pages, time and orders, beside the time before. No cookie is needed for it.

![Visitors of a shop, day by day](art/numbers.webp)

### Press a line to see only that

From where, which pages, which countries, which devices. One press on a line, and everything counts only for these visitors.

![Lists of sources, pages, countries and devices](art/lists.webp)

### What each source is worth

Not only the first order, but everything these customers have paid since.

![Orders and income for each source](art/money.webp)

### Search engines and AI

Who reads your shop, and what for: to be found, to answer somebody, or to learn.

![The programs that read a shop](art/readers.webp)

### Google, Meta and others, after a yes

Paste a number and switch it on. Until a visitor agrees, nothing of it is loaded.

![Services of others, and what visitors answered](art/services.webp)

### Told in plain words

A page of its own in seven languages says what is kept, by whom, and for how long.

![The page about cookies](art/cookies.webp)

### In Arabic and on a phone

<img src="art/arabic.webp" width="66%" alt="The same page in Arabic, from right to left"> <img src="art/phone.webp" width="26%" alt="The same page on a phone">

<!-- /pictures -->

## Put it in

<!-- way -->
The short way is one press on our page [Bloxent](https://github.com/bloxent/paymenter-bloxent), or `blx shop install visits` on the command line. By hand:
<!-- /way -->

1. Put the folder `BloxentVisits` into `extensions/Others` of your Paymenter.
2. Admin area, **Extensions**, install **Visits**. It counts from now on.
3. **Visits** in the menu, **Services and cookies**, for services of others.

The country comes from the time zone of the browser. Behind Cloudflare, with trusted proxies set in Paymenter, it comes from there. A role needs one right to look and another one to change services. Whoever may change them can put code into every page, so give that right to few.

## Good to know

- Who looks today and orders tomorrow is two visits. Without a cookie nobody can know better.
- Programs that block ads block the services of others too. The own numbers mostly go on.
- We are no lawyers. Look at the texts about cookies before you use them, and name the services in your privacy policy.

## Tried, and not tried

Tried in Paymenter 1.6.3 with 194 checks, and 26 more in a real Chrome: what loads before and after each answer, taking it back, going from page to page, a phone, and Arabic from right to left.

Not tried: real accounts at Google, Meta, Microsoft, TikTok and the others. We have seen that their scripts are loaded, and what is handed to them, not what arrives in your reports. A shop with very many visitors was not tried either: ours had 11,594 made up visits.

## Tests

`tests/run.sh <container>` runs them in a local Paymenter in Docker. Never on a shop with customers.

Bloxent by Zrzur. See `LICENSE`.
