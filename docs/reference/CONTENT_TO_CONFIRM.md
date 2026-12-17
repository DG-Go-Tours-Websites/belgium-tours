# Content to confirm before launch

Nothing here has been invented as fact. Each item is a visible placeholder or an empty setting.

## Business details (Admin > Settings)
- [ ] Phone number (hidden until set; drives the click-to-call buttons)
- [ ] Contact email and notification email(s)
- [ ] Postal address
- [ ] Legal company name (currently "Go Belgium Tours"; confirm the registered name)
- [ ] Domain / live URL
- [ ] Facebook and Instagram URLs (optional)
- [ ] Logo and favicon (a text wordmark and generic icon are used until uploaded)
- [ ] Google Tag Manager ID, reCAPTCHA keys, GHL token and location ID
- [ ] Quote popup wording: currently "Fill out this form and save on your trip". Only promise a discount you offer.

## Home page (Admin > Pages > Home)
- [ ] Trust badges: "Best price promise [CONFIRM: wording]", "Belgium specialists", "Reviews [CONFIRM: review source]". Do not claim a guarantee, rating or review count that is not true.
- [ ] **"Tailor-made in Belgium" section** (copied from the design reference, so it is NOT verified): "a small Bruges studio of six", "a handful of journeys each month", "country houses we know by name", and "historians, chocolatiers and cyclists who live the route". Keep only what is true for the business (Admin > Pages > Home, why_* fields).
- [ ] Hero headline and subheading match your Google Ads copy
- [ ] Hero trust marquee: four plain service promises (free no-obligation quote, tailor-made itineraries, three ways to travel, hotels/routes/transfers planned) plus the three trust badges above. Remove any promise you cannot keep (Admin > Pages > Home, marquee_1 to marquee_4).

## Home page journeys ("Three Ways to Travel Belgium")
- [ ] The 15 journeys (five per tab), their routes, durations and the three highlights on each card are **invented samples** (the nine named journeys come from the design brief; six more were added to fill the carousels). Confirm, edit or delete in Admin > Packages.
- [ ] Prices are blank, so the cards say "Price on request". Enter a From price per package and the card shows it.
- [ ] Several journeys reuse the same photos. Replace with photos of the real trips.

## Destinations (home page accordion and /destinations)
- [ ] The six one-line descriptions are general, plain statements about each place, not claims about your services. Check they suit how you describe them.
- [ ] Photos: Bruges, Ghent, Brussels and the Ardennes reuse the site's city photos; Antwerp (cathedral tower) and Leuven (Grote Markt) are new. Replace with your own when you have them.
- [ ] Which tours visit which destination was matched automatically from each tour's route. Check it in Admin > Packages.
- [ ] Tour counts are computed from published tours, so they will change as you add or unpublish tours.

## Tour type pages (Admin > Tour types)
- [ ] Headline, description and Google wording for Self Drive, Chauffeur Driven and Coach Tours are plain starter copy describing each service. Check they match what you really offer.
- [ ] The photos (a country road, a river town, a Ghent canal) are generic Belgian scenes, not photos of your tours.

## About page
- [ ] Company story, team, years in business, accreditations or bonding numbers (`[CONFIRM: ...]`)

## Packages (sample data, all editable)
- [ ] The six packages, their names, nights and descriptions are **invented samples**
- [ ] Prices are empty ("Price on request")
- [ ] Itinerary days, inclusions and exclusions are `[SAMPLE]` / `[CONFIRM]` placeholders
- [ ] Hero photos are generic Belgian scenes, not photos of the actual trips

## Testimonials
- [ ] Three `[PLACEHOLDER REVIEW]` entries. Replace with real, permitted reviews or switch them off.

## FAQs
- [ ] "What is included in the price?" contains `[CONFIRM: standard inclusions and exclusions]`
- [ ] Check all FAQ answers are true for your service

## Legal (starter templates only, not legal advice)
- [ ] Terms and Conditions: quote validity, deposit/payment/cancellation terms, liability, force majeure, insurance
- [ ] Privacy Policy: providers and countries data goes to, retention, privacy contact, cookie details
- [ ] SMS wording: confirm it matches how you will actually message customers (carrier/10DLC registration rules for US numbers)
- [ ] Cookie/consent banner for EU/UK traffic (not included)

## Images
- [ ] No Antwerp photo is included (see IMAGE_CREDITS.md); supply or choose one
- [ ] Photos are CC BY licensed and need the credits already shown on the About page
- [ ] Home "Why travel with us" section: the four short benefit lines are generic; confirm they are true. Add real figures (tours designed, years in Belgium, guides, travellers) and the years badge in Admin > Pages > Home (`wcu_stat_*`, `wcu_badge_*`); they stay hidden until filled.
- [ ] Journal: the four sample articles (Admin > Journal) are placeholders with general wording. Write or approve real articles, use only photos you may use, then untick "placeholder" so they can be indexed and appear in the sitemap.
- [ ] Home "Three Ways to Travel" background video (`public/media/ways-loop.*`): supplied by the client from a Canva design. Confirm the clips in it (Canva stock, AI-generated or own footage) are licensed for commercial web use; otherwise replace the video.
- [ ] Meet Our Team page: the three team entries (Admin > Team) are placeholders. Add the real people (name, role, short intro, a photo they have agreed to), untick "placeholder" and, in Admin > Pages > Meet Our Team, untick "hide from Google" so the page can be indexed.
- [ ] About Us menu: the short descriptions and the "Plan with Peace of Mind" intro text in the mega menu are general wording; check they suit the business.

## Rail Tours (added 2026-12-17)
- The Rail Tours tour type (wording, "Best for" line, photo `liege-guillemins`) and its two SAMPLE packages ("Belgium by Rail: Brussels, Bruges & Ghent", "Antwerp & Leuven by Train") are starting points: [CONFIRM: real rail itineraries, inclusions (tickets, hotels, guide), durations, prices]. No prices are set ("Price on request").
- The quiz's travel-style question has no rail answer yet, so the Rail Tours page does not pre-answer it. [CONFIRM: whether to add a "By train" answer.]
