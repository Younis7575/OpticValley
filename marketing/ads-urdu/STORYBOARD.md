# OpticValley: 3 commercials (English on-screen text, Urdu voiceover)

Each ad is rendered in two formats:
- **16:9** (1920×1080), for YouTube, the website and Facebook feed
- **9:16** (1080×1920), for Reels, TikTok and Shorts

All ads run at 30 fps with AAC stereo audio. Only genuine OpticValley assets are used: the official logo, real Baby Grip and Marie Flower product photos, and screenshots of opticvalley.co. The try-on demo uses a line-art face, not a real person.

| File | Length | Theme |
|---|---|---|
| `OpticValley_Ad1_Collection_{16x9,9x16}.mp4` | 35 s | Style & collection |
| `OpticValley_Ad2_TryOn_{16x9,9x16}.mp4` | 36 s | Virtual Try-On |
| `OpticValley_Ad3_Prescription_{16x9,9x16}.mp4` | 36 s | Prescription glasses & delivery |

Rebuild:
```
python3 render.py <1|2|3> 1920 1080 out/adN_169
python3 audio.py <1|2|3>
```
Then mux the frames and audio with ffmpeg (see `build.sh`).

---

## Ad 1: "Style That Speaks" (35 s)
| Time | Visual | On-screen text | Urdu VO (Roman) |
|---|---|---|---|
| 0–5 | Light beam reveals Baby Grip TR25005 | YOUR STYLE. YOUR IDENTITY. | Aap ka andaaz, aap ki pehchaan. |
| 5–10 | Macro pan, Cherry Red TR25004 | CRAFTED TO STAND OUT. | Har frame, nafasat aur mazbooti ke saath. |
| 10–17 | Four real frames glide in on ivory | A FRAME FOR EVERY FACE. | Mard, khawateen aur bachon ke liye, har chehre ke liye behtareen frame. |
| 17–22 | Amber Round 3021 spotlight | New Designs. New Colours. · MEN · WOMEN · KIDS | Naye design, naye rang. |
| 22–28 | Feature list | WHY OPTICVALLEY · Premium frames · Prescription lenses · Cash on delivery across Pakistan | Premium frame, prescription lens, aur cash on delivery, poore Pakistan mein. |
| 28–31 | Logo reveal | Luxury Meets Technology. | OpticValley. |
| 31–35 | End card | SHOP THE COLLECTION · OPTICVALLEY.CO · SHOP NOW | Aaj hi OpticValley dot co par apna frame chuniye. |

## Ad 2: "Try Before You Buy" (36 s)
| Time | Visual | On-screen text | Urdu VO (Roman) |
|---|---|---|---|
| 0–5 | Blush Pink TR25012 reveal | WHICH FRAME SUITS YOU? | Kaun sa frame aap par jachega? Ab sochiye mat. |
| 5–12 | Face scan; four frames snap on in turn | TRY IT ON. VIRTUALLY. | OpticValley ke Virtual Try-On se, har frame apne chehre par aazmaiye. |
| 12–18 | Real Try-On screen from opticvalley.co | LIVE ON YOUR PHONE CAMERA | Bas apne phone ka camera kholiye, bilkul live. |
| 18–24 | Steps | 3 SIMPLE STEPS · Choose a frame · Tap "Try On" · See it on your face instantly | Frame chuniye, Try On dabaiye, aur foran dekhiye. |
| 24–29 | Frames on ivory | THEN ORDER WITH CONFIDENCE. | Pasand aaye, to itminan se order kijiye. |
| 29–32 | Logo reveal | Luxury Meets Technology. | OpticValley. |
| 32–36 | End card | TRY BEFORE YOU BUY · OPTICVALLEY.CO · TRY ON NOW | Abhi try kijiye, OpticValley dot co par. |

## Ad 3: "Clear Vision, Delivered" (36 s)
| Time | Visual | On-screen text | Urdu VO (Roman) |
|---|---|---|---|
| 0–5 | Blurry eye chart; a lens passes and it turns sharp | SEE EVERY DETAIL CLEARLY. | Har tafseel, bilkul saaf. |
| 5–11 | Frame reveal | YOUR PRESCRIPTION. PERFECTED. | Aap ka nuskha, behtareen lens, aur pasandeeda frame, sab ek jagah. |
| 11–17 | Real product page (frame + lenses) | FRAME + LENSES, ORDERED ONLINE | Online frame chuniye, lens select kijiye, aur prescription upload kijiye. |
| 17–24 | Feature list | EYECARE MADE EASY · Blue-light & anti-glare lenses · Upload your prescription · Cash on delivery nationwide | Blue light aur anti glare lens, aur cash on delivery, poore Pakistan mein. |
| 24–29 | Marie Flower 1802 spotlight | Delivered To Your Door. · ALL OVER PAKISTAN | Aap ka chashma, seedha aap ke ghar. |
| 29–32 | Logo reveal | EyeCare & EyeWear | OpticValley. Eye care aur eye wear. |
| 32–36 | End card | ORDER YOUR GLASSES TODAY · OPTICVALLEY.CO · ORDER NOW | Aaj hi order kijiye. |

No medical claims are made.

## Voiceover note
macOS has no Urdu voice, so the placeholder voice is "Lekha" (Hindustani), reading the Urdu lines phonetically. Before running the ads as paid commercials, record the Roman-Urdu lines above with a Pakistani Urdu voice artist. Then drop the recordings into `audio.py`; the timings and the music ducking stay the same.
