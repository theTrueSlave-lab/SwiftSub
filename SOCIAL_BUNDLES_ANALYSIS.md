# SwiftSub - Suspected Social Bundles Investigation

**Date:** 2026-09-18
**Total Pricelist Plans Analyzed:** 806 across 5 files
- alrahuz-pricelist.json
- afrisub-pricelist.json
- bilaldasub-pricelist.json
- maskawa-pricelist.json
- opendatasub-pricelist.json

**Suspected Deceiving Social Plans Found:** 45

## Official Social Bundles Reference

### MTN Nigeria (Source: https://www.mtn.ng/social-bundles/)
- **Daily:** 20MB Facebook/WhatsApp ₦25, 150MB TikTok ₦50, 200MB All Social ₦100, 800MB YouTube Buffet ₦250
- **Weekly:** 40MB ₦50, 470MB All Social ₦200, 2GB TikTok ₦400
- **Monthly:** 120MB ₦150, 1.2GB All Social ₦450
- Official sizes to watch: 20, 40, 120, 150, 200, 470, 800, 1200 MB

### Airtel Nigeria (Source: awajis.com / *141# menu)
- **Daily:** 20MB WhatsApp only ₦25 (*948*4#), 40MB FB/Twitter/WhatsApp ₦50 (*991*4#), 100MB FB+WA ₦25
- **Weekly:** 200MB FB+WA ₦50, 600-700MB ₦100-₦300 2-25 days (*688*3#, *688*1#)
- **Monthly:** 500MB FB+WA ₦100
- Official sizes: 20, 40, 80, 100, 200, 500, 600, 700 MB

### GLO Nigeria (Source: globacom launches + vibena/naijasabi)
- **Classic Social:** 20MB ₦25 1d, 50MB ₦50 1d, 100MB ₦25-₦100 1-5d (FB/WhatsApp/Twitter)
- **My-G:** 300MB ₦100 1d, 1GB ₦300 3d, 1.5GB ₦500 7d, 3.5GB ₦1000 30d (WhatsApp/Instagram/TikTok/Snapchat/BoomPlay)
- **WTF:** 1.8GB ₦500 15d, 135MB variations
- Official sizes: 300, 1000, 1500, 3500 MB + 135MB

## Detection Heuristic

Flagged as suspected if:
1. **Keyword match:** name contains whatsapp/facebook/instagram/tiktok/youtube/social/my-g/wtf
2. **Size match:** matches official social size list AND price < ₦500 for small sizes
3. **Tiny daily:** size <=150MB + validity <=3 days + price <=₦100
4. **Low-cost MTN:** 200MB with ₦120 + 1d (official All Social is ₦100)

This catches plans named SME/GIFTING/AWOOF/CORPORATE that are actually social-only.

## Results by Network

### 9MOBILE - 2 suspected
| ID | Name | Size | Price | Days | Source | Reason |
|----|------|------|-------|------|--------|--------|
| 269 | 9MOBILE GIFTING 25.0MB | 25MB | ₦46 | 1 | alrahuz | tiny daily |
| 414 | 9MOBILE CORPORATE 100.0MB | 100MB | ₦50 | 1 | afrisub | tiny daily |

### AIRTEL - 24 suspected (most polluted)
| ID | Name | Size | Price | Days | Source | Reason |
|----|------|------|-------|------|--------|--------|
| 436 | AIRTEL GIFTING 150MB | 150MB | ₦55 | 1 | alrahuz | tiny daily |
| 437 | AIRTEL SME 150MB | 150MB | ₦55 | 1 | alrahuz | tiny daily |
| 483 | AIRTEL DATA AWOOF 150MB | 150MB | ₦60 | 1 | maskawa | tiny daily |
| 335 | AIRTEL AWOOF GIFTING 150MB | 150MB | ₦65 | 1 | opendatasub | tiny daily |
| 305 | AIRTEL DATA AWOOF 100MB | 100MB | ₦65 | 1 | opendatasub | social size 100MB + tiny |
| 331 | AIRTEL GIFTING 75MB | 75MB | ₦73 | 1 | opendatasub | tiny daily |
| 175 | AIRTEL GIFTING 75MB | 75MB | ₦74 | 1 | bilaldasub | tiny daily |
| 349 | AIRTEL SME 150MB | 150MB | ₦75 | 1 | afrisub | tiny daily |
| 359 | AIRTEL GIFTING 75MB | 75MB | ₦75 | 1 | afrisub | tiny daily |
| 225 | AIRTEL CORPORATE GIFTING 100MB | 100MB | ₦95 | 7 | opendatasub | social size 100MB |
| 176 | AIRTEL GIFTING 110MB | 110MB | ₦98 | 1 | bilaldasub | tiny daily |
| 361 | AIRTEL GIFTING 100MB | 100MB | ₦98 | 1 | opendatasub | social size 100MB + tiny |
| 361 | AIRTEL GIFTING 110MB | 110MB | ₦99 | 1 | afrisub | tiny daily |
| 526 | AIRTEL CORPORATE GIFTING 100MB | 100MB | ₦100 | 1 | alrahuz | social size 100MB + tiny |
| 300 | AIRTEL CORPORATE GIFTING 100MB | 100MB | ₦100 | 1 | maskawa | social size 100MB + tiny |
| 341 | AIRTEL CORPORATE 100MB | 100MB | ₦105 | 1 | afrisub | social size 100MB |
| 527 | AIRTEL CORPORATE GIFTING 200MB | 200MB | ₦200 | 2 | alrahuz | social size 200MB |
| 179 | AIRTEL GIFTING 600MB | 600MB | ₦205 | 2 | bilaldasub | social size 600MB |
| 558 | AIRTEL GIFTING 600MB | 600MB | ₦210 | 2 | alrahuz | social size 600MB |
| 559 | AIRTEL SME 600MB | 600MB | ₦210 | 2 | alrahuz | social size 600MB |
| 485 | AIRTEL DATA AWOOF 600MB | 600MB | ₦220 | 2 | maskawa | social size 600MB |
| 364 | AIRTEL GIFTING 600MB | 600MB | ₦230 | 2 | afrisub | social size 600MB |
| 306 | AIRTEL AWOOF GIFTING 600MB | 600MB | ₦245 | 2 | opendatasub | social size 600MB |

### GLO - 7 suspected
| ID | Name | Size | Price | Days | Source | Reason |
|----|------|------|-------|------|--------|--------|
| 449 | GLO GIFTING 45MB | 45MB | ₦48 | 1 | opendatasub | tiny daily |
| 228 | GLO GIFTING 45MB | 45MB | ₦49 | 1 | bilaldasub | tiny daily |
| 257 | GLO GIFTING 135MB | 135MB | ₦49 | 3 | bilaldasub | tiny daily |
| 229 | GLO GIFTING 100MB | 100MB | ₦98 | 1 | bilaldasub | small social 100MB + tiny |
| 450 | GLO GIFTING 125MB | 125MB | ₦98 | 1 | opendatasub | tiny daily |
| 546 | GLO GIFTING 3.5GB | 3.5GB | ₦1000 | 7 | alrahuz | My-G social 3500MB |
| 547 | GLO SME 3.5GB | 3.5GB | ₦1000 | 7 | alrahuz | My-G social 3500MB |

### MTN - 12 suspected
| ID | Name | Size | Price | Days | Source | Reason |
|----|------|------|-------|------|--------|--------|
| 364 | MTN CORPORATE GIFTING 2 150MB | 150MB | ₦38.1 | 30 | maskawa | social size 150MB low cost |
| 318 | MTN GIFTING 75MB | 75MB | ₦73 | 1 | opendatasub | tiny daily |
| 194 | MTN GIFTING 75MB | 75MB | ₦73.5 | 1 | bilaldasub | tiny daily |
| 326 | MTN GIFTING 75MB | 75MB | ₦75 | 1 | afrisub | tiny daily |
| 296 | MTN CORPORATE 75MB | 75MB | ₦80 | 1 | afrisub | tiny daily |
| 462 | MTN DATA COUPONS 75MB | 75MB | ₦80 | 1 | alrahuz | tiny daily |
| 408 | MTN GIFTING 75MB | 75MB | ₦80 | 1 | alrahuz | tiny daily |
| 444 | MTN DATA COUPONS 110MB | 110MB | ₦96 | 1 | alrahuz | tiny daily |
| 443 | MTN GIFTING 110MB | 110MB | ₦96 | 1 | alrahuz | tiny daily |
| 319 | MTN GIFTING 110MB | 110MB | ₦98 | 1 | opendatasub | tiny daily |
| 328 | MTN GIFTING 100MB | 100MB | ₦99 | 1 | afrisub | tiny daily |
| 297 | MTN CORPORATE 110MB | 110MB | ₦100 | 1 | afrisub | tiny daily |
| 610 | MTN GIFTING 200MB | 200MB | ₦120 | 1 | alrahuz | social size 200MB low cost 1d |

## Why Deceiving?

1. Named as SME/GIFTING/CORPORATE/DATA COUPONS/AWOOF but size/price matches official social bundles
2. Customer sees "75MB for ₦80" thinks general data, but provider delivers WhatsApp-only
3. Results in complaints: "data not browsing"
4. Official social bundles are cheap because they are restricted to social apps only

## Recommendation for SwiftSub Admin

1. **Immediate:** Deactivate these 45 IDs in your live DB or rename to "(Social - WhatsApp/FB only)"
2. **Filter future syncs:** In VendorRouterService sync, exclude:
   - size_mb <=150 AND days <=3 AND cost <=100
   - size_mb in [20,40,100,120,135,150,200,470,600,800,1200,3500] with cost suspiciously low
3. **Add disclosure:** If you keep them, show badge "Social Bundle" and description "Works only on WhatsApp/Facebook/Instagram/TikTok as per network"
4. **Customer support script:** When user complains data not working, check if plan ID in this list

## Files
- Detailed JSON: /home/user/swiftsub/suspected_social.json
- PDF Report: /home/user/swiftsub/SWIFTSUB_SOCIAL_BUNDLES_SUSPECTED.pdf
- This analysis: /home/user/swiftsub/SOCIAL_BUNDLES_ANALYSIS.md

## Official Sources
- MTN: https://www.mtn.ng/social-bundles/ - Daily 20MB ₦25, 200MB All Social ₦100, TikTok 150MB ₦50, Weekly 470MB ₦200, Monthly 1.2GB ₦450 [1](https://www.mtn.ng/social-bundles/)
- Airtel: 20MB WhatsApp ₦25, 40MB FB/Twitter/WA ₦50, 100MB/200MB FB+WA, 500MB ₦100 monthly, 700MB 25d ₦300 [2](https://awajis.com/airtel-whatsapp-plans/)
- Glo: 100MB ₦25/day, 200MB ₦50/7d, 500MB ₦100/30d for WhatsApp/Twitter/Facebook [3](https://www.telecompaper.com/news/globacom-launches-glo-social-bundles--1360734) and My-G 300MB ₦100 1d, 1.5GB ₦500 7d, 3.5GB ₦1000 30d [4](https://vibena.com.ng/glo-data-plans-and-prices-in-nigeria/)
